<?php
/**
 * redis_stats.php — administrator diagnostics page for Redis.
 *
 * Read-only except for a small set of admin actions:
 *   - purge DLQ             (DEL ratel:dead_letters)
 *   - replay DLQ            (XRANGE → XADD into _src_stream → XDEL)
 *   - kill dead consumers   (bulk XGROUP DELCONSUMER, only pending=0 && idle>60s)
 *
 */
require_once __DIR__ . '/src/db.php';

if (!isset($_SESSION['admin'])) {
    header('Location: /');
    exit;
}

/* ────────────────────────────────────────────────────────────
 * Formatting helpers
 * ──────────────────────────────────────────────────────────── */
function rs_human_duration(int $s): string {
    if ($s < 0) return 'n/a';
    if ($s < 60) return $s . 's';
    if ($s < 3600) return intdiv($s, 60) . 'm ' . ($s % 60) . 's';
    if ($s < 86400) return intdiv($s, 3600) . 'h ' . intdiv($s % 3600, 60) . 'm';
    return intdiv($s, 86400) . 'd ' . intdiv($s % 86400, 3600) . 'h';
}
function rs_human_bytes(int $b): string {
    if ($b <= 0) return '0 B';
    if ($b < 1024) return $b . ' B';
    if ($b < 1048576) return round($b / 1024, 2) . ' KB';
    if ($b < 1073741824) return round($b / 1048576, 2) . ' MB';
    return round($b / 1073741824, 2) . ' GB';
}
function rs_age(int $ts): string {
    if ($ts <= 0) return 'n/a';
    return rs_human_duration(time() - $ts) . ' ago';
}
function rs_id_ts(string $id): int {
    $p = explode('-', $id, 2);
    $ms = (int)($p[0] ?? 0);
    return $ms > 0 ? intdiv($ms, 1000) : 0;
}
function rs_h(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function rs_entry_to_assoc(array $fields): array {
    if (empty($fields)) return [];

    // phpredis 6.x возвращает поля уже ассоциативным массивом
    // (field_name => value). phpredis 5.x возвращал плоский список
    // (field_name, value, field_name, value, ...).
    // Определяем формат по первому ключу.
    $firstKey = array_key_first($fields);

    if (is_string($firstKey)) {
        // Уже ассоциативный.
        $out = [];
        foreach ($fields as $k => $v) {
            if (!is_string($k)) continue;
            $out[$k] = is_scalar($v) || $v === null
                ? (string)$v
                : (string)json_encode($v, JSON_UNESCAPED_UNICODE);
        }
        return $out;
    }

    // Плоский список [k1, v1, k2, v2, ...].
    $kv = [];
    $n  = count($fields);
    for ($i = 0; $i < $n; $i += 2) {
        $k = (string)($fields[$i] ?? '');
        if ($k === '') continue;
        $v = $fields[$i + 1] ?? '';
        $kv[$k] = is_scalar($v) || $v === null
            ? (string)$v
            : (string)json_encode($v, JSON_UNESCAPED_UNICODE);
    }
    return $kv;
}

/* ── Safe, bounded Redis key inspection ── */
const RS_EXPLORER_COUNT = 100;
const RS_EXPLORER_VALUE_BYTES = 4096;
const RS_EXPLORER_ITEMS = 25;
const RS_EXPLORER_MAX_STEPS = 40; // Prevent long-running requests even on huge databases
const RS_MEMORY_SAMPLE_LIMIT = 2000;
const RS_MEMORY_MAX_STEPS = 80;

function rs_key_type_name(int $type): string {
    return match ($type) {
        Redis::REDIS_STRING => 'string',
        Redis::REDIS_SET => 'set',
        Redis::REDIS_LIST => 'list',
        Redis::REDIS_ZSET => 'zset',
        Redis::REDIS_HASH => 'hash',
        defined('Redis::REDIS_STREAM') ? constant('Redis::REDIS_STREAM') : 6 => 'stream',
        default => 'unknown',
    };
}

function rs_key_metadata(Redis $redis, string $key): array {
    $type = rs_key_type_name((int)$redis->type($key));
    $ttl = (int)$redis->ttl($key);
    $memory = null;
    try {
        $v = $redis->rawCommand('MEMORY', 'USAGE', $key);
        if (is_numeric($v)) $memory = (int)$v;
    } catch (Throwable $e) { /* MEMORY USAGE is optional */ }
    return ['key' => $key, 'type' => $type, 'ttl' => $ttl, 'memory' => $memory];
}

function rs_clip_value(mixed $value, int $limit = RS_EXPLORER_VALUE_BYTES): string {
    if (!is_string($value)) {
        $value = json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($value === false) return '[unable to encode value]';
    }
    $length = strlen($value);
    if ($length > $limit) $value = substr($value, 0, $limit) . "\n… [truncated; original: {$length} bytes]";
    if (!mb_check_encoding($value, 'UTF-8')) {
        return '[binary data, base64 preview] ' . base64_encode(substr($value, 0, min($limit, 1024)));
    }
    return $value;
}

function rs_read_key_preview(Redis $redis, string $key, string $type): array {
    $limit = RS_EXPLORER_ITEMS;
    switch ($type) {
        case 'string':
            $length = (int)$redis->strLen($key);
            $value = $redis->getRange($key, 0, RS_EXPLORER_VALUE_BYTES - 1);
            return ['total' => $length . ' bytes', 'content' => rs_clip_value((string)$value) .
                ($length > RS_EXPLORER_VALUE_BYTES ? "\n… [value truncated]" : '')];
        case 'hash':
            $cursor = null;
            $data = $redis->hScan($key, $cursor, null, $limit);
            $out = [];
            foreach (is_array($data) ? array_slice($data, 0, $limit, true) : [] as $field => $value) {
                $out[(string)$field] = rs_clip_value($value);
            }
            return ['total' => (int)$redis->hLen($key) . ' fields', 'content' => rs_clip_value($out, 16000)];
        case 'list':
            $data = $redis->lRange($key, 0, $limit - 1);
            return ['total' => (int)$redis->lLen($key) . ' items', 'content' => rs_clip_value(array_map('rs_clip_value', is_array($data) ? $data : []), 16000)];
        case 'set':
            $cursor = null;
            $data = $redis->sScan($key, $cursor, null, $limit);
            return ['total' => (int)$redis->sCard($key) . ' members', 'content' => rs_clip_value(array_map('rs_clip_value', is_array($data) ? array_slice($data, 0, $limit) : []), 16000)];
        case 'zset':
            $data = $redis->zRange($key, 0, $limit - 1, true);
            return ['total' => (int)$redis->zCard($key) . ' members', 'content' => rs_clip_value($data ?: [], 16000)];
        case 'stream':
            $data = $redis->xRevRange($key, '+', '-', $limit);
            return ['total' => (int)$redis->xLen($key) . ' entries', 'content' => rs_clip_value($data ?: [], 16000)];
        default:
            return ['total' => '—', 'content' => 'Unsupported or expired key'];
    }
}

/* ────────────────────────────────────────────────────────────
 * Redis connection + config
 * ──────────────────────────────────────────────────────────── */
$r = get_redis_connection();

global $redis_stream_key, $redis_stream_group,
       $redis_stream_maxlen, $redis_heavy_stream_maxlen,
       $redis_heavy_stream_key, $redis_dlq_key,
       $redis_notifications_stream_key, $redis_notifications_stream_maxlen,
       $db;

$uploadsKey = $redis_stream_key               ?? 'telemetry:uploads';
$heavyKey   = $redis_heavy_stream_key         ?? 'ratel:heavy_tasks';
$dlqKey     = $redis_dlq_key                  ?? 'ratel:dead_letters';
$notifKey   = $redis_notifications_stream_key ?? 'ratel:notifications';
$groupName  = $redis_stream_group             ?? 'telemetry-workers';
// Use the same MAXLEN for DLQ replay as each stream's regular producer.
$replayMaxlens = [
    $uploadsKey => (int)($redis_stream_maxlen ?? 0),
    $heavyKey   => (int)($redis_heavy_stream_maxlen ?? 10000),
    $notifKey   => (int)($redis_notifications_stream_maxlen ?? 0),
];

const RS_DEAD_IDLE_SECONDS  = 60;
const RS_DLQ_ROW_LIMIT      = 500;
const RS_PER_USER_ROW_LIMIT = 500;
const RS_TASK_SCAN_LIMIT    = 5000;

function rs_consumer_is_dead(int $pending, int $idleMs, bool $hasHeartbeat): bool {
    return $pending === 0 && $idleMs > RS_DEAD_IDLE_SECONDS * 1000 && !$hasHeartbeat;
}

/* ────────────────────────────────────────────────────────────
 * Action handling (POST → 303 redirect)
 * ──────────────────────────────────────────────────────────── */
$action = $_POST['action'] ?? null;

if ($action !== null) {

    // CSRF guard
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Invalid CSRF token');
    }

    $ok  = false;
    $msg = '';

    if ($r === null) {
        $msg = 'Redis connection unavailable';
    } else {
        try {
            switch ($action) {

                case 'purge_dlq': {
                    $n = 0;
                    try { $n = (int)$r->xLen($dlqKey); } catch (Throwable $e) {}
                    $r->del($dlqKey);
                    $ok  = true;
                    $msg = "Purged DLQ — {$n} message(s) dropped";
                    break;
                }

                case 'replay_dlq': {
                    $limit   = 1000;
                    $entries = $r->xRange($dlqKey, '-', '+', $limit);
                    if (!is_array($entries)) $entries = [];

                    $skipped  = ['_src_stream', '_src_id', '_error', '_failed_at', '_consumer'];
                    $replayed = 0;
                    $failed   = 0;

                    foreach ($entries as $entryId => $e) {
                         if (is_string($entryId) && is_array($e)) {
                             $id = $entryId;
                             $fields = $e;
                         } else {
                             $id = $e[0] ?? null;
                             $fields = $e[1] ?? null;
                         }
                         if (!$id || !is_array($fields)) { $failed++; continue; }

                        $kv = rs_entry_to_assoc($fields);
                        if (empty($kv)) { $failed++; continue; }

                        $target = !empty($kv['_src_stream']) ? $kv['_src_stream'] : $uploadsKey;

                        $out = [];
                        foreach ($kv as $k => $v) {
                            if (in_array($k, $skipped, true)) continue;
                            $out[$k] = $v;
                        }
                        if (empty($out)) { $failed++; continue; }

                        try {
                            $maxlen = $replayMaxlens[$target] ?? (int)($redis_stream_maxlen ?? 0);
                            $newId  = $r->xAdd($target, '*', $out, $maxlen, true);
                            if ($newId !== false) {
                                $r->xDel($dlqKey, [$id]);
                                $replayed++;
                            } else {
                                $failed++;
                            }
                        } catch (Throwable $e) {
                            $failed++;
                        }
                    }

                    $ok  = true;
                    $msg = "Replayed {$replayed} message(s)";
                    if ($failed > 0) $msg .= ", {$failed} failed";
                    if (count($entries) >= $limit) {
                        $msg .= " (limited to {$limit}; press again for more)";
                    }
                    break;
                }

                case 'replay_one': {
                    $targetId = preg_replace('/[^0-9-]/', '', $_POST['id'] ?? '');
                    if (empty($targetId)) {
                        throw new RuntimeException('Missing message ID');
                    }

                    $entries = $r->xRange($dlqKey, $targetId, $targetId);
                    if (empty($entries)) {
                        throw new RuntimeException("Message {$targetId} not found in DLQ");
                    }

                    // Универсальный парсинг формата phpredis (5.x vs 6.x)
                    $first = reset($entries);
                    $fields = null;

                    if (is_array($first) && isset($first[0]) && isset($first[1]) && is_array($first[1])) {
                        $fields = $first[1]; // Формат: [[id, [fields...]]]
                    } elseif (is_array($first)) {
                        $fields = $first;    // Формат: ['id' => [fields...]]
                    }

                    if (!$fields) {
                        throw new RuntimeException('Malformed DLQ entry: fields not found');
                    }

                    $kv = rs_entry_to_assoc($fields);
                    $target = !empty($kv['_src_stream']) ? $kv['_src_stream'] : $uploadsKey;

                    $skipped = ['_src_stream', '_src_id', '_error', '_failed_at', '_consumer'];
                    $out = [];
                    foreach ($kv as $k => $v) {
                        if (in_array($k, $skipped, true)) continue;
                        $out[$k] = $v;
                    }

                    if (empty($out)) {
                        throw new RuntimeException('Empty payload after stripping metadata');
                    }

                    $maxlen = $replayMaxlens[$target] ?? (int)($redis_stream_maxlen ?? 0);
                    $newId  = $r->xAdd($target, '*', $out, $maxlen, true);

                    if ($newId !== false) {
                        $r->xDel($dlqKey, [$targetId]);
                        $ok  = true;
                        $msg = "Message {$targetId} replayed to {$target}";
                    } else {
                        throw new RuntimeException('XADD failed');
                    }
                    break;
                }

                case 'kill_dead_consumers': {
                    $killed  = 0;
                    $skipped = 0;

                    foreach ([$uploadsKey, $heavyKey, $notifKey] as $stream) {
                        try { $cs = $r->xInfo('CONSUMERS', $stream, $groupName); }
                        catch (Throwable $e) { continue; }
                        if (!is_array($cs)) continue;

                        foreach ($cs as $c) {
                            $name    = (string)($c['name'] ?? '');
                            $pending = (int)($c['pending'] ?? 0);

                            $idleMs = (int)($c['idle'] ?? 0);
                            if ($name === '' || $pending > 0 || $idleMs <= RS_DEAD_IDLE_SECONDS * 1000) {
                                $skipped++;
                                continue;
                            }

                            // Пока heartbeat жив — не трогаем. Даже если процесс уже убит,
                            // TTL (120s) должен истечь: это окно, за которое воркер мог бы
                            // ожить (рестарт-петля) и не потерять PEL.
                            $hasHb = false;
                            try { $hasHb = (bool)$r->exists("worker:hb:{$name}"); }
                            catch (Throwable $e) { $skipped++; continue; }

                            if (!rs_consumer_is_dead($pending, $idleMs, $hasHb)) {
                                $skipped++;
                                continue;
                            }

                            try {
                                $r->xGroup('DELCONSUMER', $stream, $groupName, $name);
                                $killed++;
                            } catch (Throwable $e) { $skipped++; }
                        }
                    }

                    $ok  = true;
                    $msg = "Killed {$killed} dead consumer(s)";
                    if ($skipped > 0) $msg .= ", {$skipped} skipped (alive or pending)";
                    break;
                }

                case 'purge_cache': {
                    // Data cache only. Never delete rate limits, locks, worker coordination,
                    // stream/task metadata or heartbeats from this maintenance action.
                    // НЕ трогает: telemetry:uploads, ratel:heavy_tasks,
                    // ratel:dead_letters, ratel:task:*, ratel:user_tasks:*,
                    // ratel:attempts:*, worker:hb:*, u*_varver
                    $patterns = [
                        'user_data_*',
                        'user_api_data_*',
                        'fav_data_*',
                        'profiles_list_*',
                        'years_list_*',
                        'user_settings_*',
                        'user_status_*',
                        'pids_mapping_*',
                        'stream_conv_*',
                        'stream_pids_s_*',
                        'stream_pids_d_*',
                        'api_conv_*',
                        'api_pids_*',
                        'columns_data_pids_*',
                        'session_count_*',
                        'pids_known_*',
                        'share_data_*',
                        'share_plot_*',
                        // --- Per-user версионированные ключи (session_data, gps_data, session_id) ---
                        // Удаляет u1_vv0_*, u1_vv1_* и т.д. Не трогает u1_varver.
                        'u*_vv*_*',
                    ];

                    $deleted = 0;

                    foreach ($patterns as $pattern) {
                        $it = null;
                        while (true) {
                            $keys = $r->scan($it, $pattern, 500);
                            if ($keys === false) break;
                            if (!empty($keys)) {
                                $deleted += (int)$r->del($keys);
                            }
                            if ((int)$it === 0) break;
                        }
                    }

                    // Bump версий переменных ключей — все `u{uid}_vv{old}_*`
                    // мгновенно становятся недостижимы и истекают по своему TTL.
                    $verBumped = 0;
                    $it = null;
                    while (true) {
                        $keys = $r->scan($it, 'u*_varver', 500);
                        if ($keys === false) break;
                        foreach ($keys as $k) {
                            try { $r->incr($k); $verBumped++; } catch (Throwable $e) {}
                        }
                        if ((int)$it === 0) break;
                    }

                    $ok  = true;
                    $msg = "Cache purged: {$deleted} key(s) deleted, "
                         . "{$verBumped} version counter(s) bumped";
                    break;
                }

                default:
                    throw new RuntimeException('Unknown action: ' . $action);
            }
        } catch (Throwable $e) {
            $ok  = false;
            $msg = $e->getMessage();
        }
    }

    header('Location: /admin/redis?ok=' . ($ok ? '1' : '0')
        . '&msg=' . urlencode($msg));
    exit;
}

/* ────────────────────────────────────────────────────────────
 * Collect stats
 * ──────────────────────────────────────────────────────────── */
$stats = [
    'connected'      => false, 'error' => null, 'info' => [],
    'streams'        => [], 'consumers' => [], 'consumers_dead' => 0,
    'workers'        => [],
    'yield_total'    => 0,
    'tasks'          => ['hashes' => 0, 'by_status' => [], 'user_indexes' => 0],
    'attempts'       => 0, 'dlq_exists' => false,
];

if ($r === null) {
    $stats['error'] = 'Redis connection unavailable (see src/creds.php → $redis_enabled)';
} else {
    $stats['connected'] = true;

    /* 1. INFO */
    try {
        $info = $r->info();
        if (is_array($info)) {
            $stats['info'] = [
                'version'          => $info['redis_version']           ?? '?',
                'role'             => $info['role']                    ?? '?',
                'uptime'           => (int)($info['uptime_in_seconds'] ?? 0),
                'used_memory'      => (int)($info['used_memory']       ?? 0),
                'used_memory_peak' => (int)($info['used_memory_peak']  ?? 0),
                'maxmemory'        => (int)($info['maxmemory']         ?? 0),
                'clients'          => (int)($info['connected_clients'] ?? 0),
                'total_commands'   => (int)($info['total_commands_processed'] ?? 0),
                'keyspace_hits' => (int)($info['keyspace_hits'] ?? 0),
                'keyspace_misses' => (int)($info['keyspace_misses'] ?? 0),
                'evicted_keys' => (int)($info['evicted_keys'] ?? 0),
                'expired_keys' => (int)($info['expired_keys'] ?? 0),
                'mem_fragmentation_ratio' => $info['mem_fragmentation_ratio'] ?? null,
            ];
        }
    } catch (Throwable $e) {}

    /* 2. Streams */
    $streamDefs = [
        ['key' => $uploadsKey, 'label' => 'Uploads',       'group' => $groupName],
        ['key' => $heavyKey,   'label' => 'Heavy tasks',   'group' => $groupName],
        ['key' => $notifKey,   'label' => 'Notifications', 'group' => $groupName],
        ['key' => $dlqKey,     'label' => 'Dead letters',  'group' => null],
    ];
    foreach ($streamDefs as $def) {
        $entry = [
            'key' => $def['key'], 'label' => $def['label'],
            'exists' => false, 'length' => 0,
            'entries_added'     => null,   // Redis 7.0+
            'max_deleted_id'    => null,   // Redis 7.0+
            'recorded_first_id' => null,   // Redis 7.0+
            'first_id' => null, 'first_ts' => null,
            'last_id'  => null, 'last_ts'  => null,
            'group' => null, 'lag' => null, 'pending' => null,
            'consumers' => null, 'last_del_id' => null, 'error' => null,
        ];
        try {
            if (!$r->exists($def['key'])) { $stats['streams'][] = $entry; continue; }
            $entry['exists'] = true;
            if ($def['key'] === $dlqKey) $stats['dlq_exists'] = true;

            $si = $r->xInfo('STREAM', $def['key']);
            if (is_array($si)) {
                $entry['length'] = (int)($si['length'] ?? 0);

                $entry['entries_added'] = isset($si['entries-added']) ? (int)$si['entries-added'] : null;
                $entry['max_deleted_id'] = $si['max-deleted-entry-id'] ?? $si['max_deleted_entry_id'] ?? null;

                // 1. Пытаемся взять ID напрямую из готовых полей (Redis 7.0+)
                $firstId = $si['recorded-first-entry-id'] ?? $si['recorded_first_entry_id'] ?? null;
                $lastId  = $si['last-generated-id'] ?? $si['last_generated_id'] ?? null;

                // 2. Фоллбэк для старых версий Redis (парсим массивы)
                if ($firstId === null) {
                    $firstRaw = $si['first-entry'] ?? $si['first_entry'] ?? null;
                    if (is_array($firstRaw)) {
                        if (isset($firstRaw[0]) && is_string($firstRaw[0])) {
                            $firstId = $firstRaw[0];
                        } else {
                            $firstId = array_key_first($firstRaw);
                        }
                    }
                }
                if ($lastId === null) {
                    $lastRaw = $si['last-entry'] ?? $si['last_entry'] ?? null;
                    if (is_array($lastRaw)) {
                        if (isset($lastRaw[0]) && is_string($lastRaw[0])) {
                            $lastId = $lastRaw[0];
                        } else {
                            $lastId = array_key_first($lastRaw);
                        }
                    }
                }

                if (is_string($firstId) && $firstId !== '') {
                    $entry['first_id'] = $firstId;
                    $entry['first_ts'] = rs_id_ts($firstId);
                }
                if (is_string($lastId) && $lastId !== '') {
                    $entry['last_id'] = $lastId;
                    $entry['last_ts'] = rs_id_ts($lastId);
                }
            }
            if ($def['group'] !== null) {
                $groups = $r->xInfo('GROUPS', $def['key']);
                if (is_array($groups)) {
                    foreach ($groups as $g) {
                        if (($g['name'] ?? null) === $def['group']) {
                            $entry['group']       = $def['group'];
                            $entry['lag']         = isset($g['lag']) ? (int)$g['lag'] : null;
                            $entry['pending']     = (int)($g['pending']   ?? 0);
                            $entry['consumers']   = (int)($g['consumers'] ?? 0);
                            $entry['last_del_id'] = $g['last-delivered-id'] ?? null;
                            break;
                        }
                    }
                }
            }
        } catch (Throwable $e) { $entry['error'] = $e->getMessage(); }
        $stats['streams'][] = $entry;
    }

    /* 3. Consumers */
    foreach ([$uploadsKey, $heavyKey, $notifKey] as $sKey) {
        try {
            $cs = $r->xInfo('CONSUMERS', $sKey, $groupName);
            if (is_array($cs)) {
                foreach ($cs as $c) {
                    $name    = (string)($c['name'] ?? '?');
                    $pending = (int)($c['pending'] ?? 0);
                    $idleMs  = (int)($c['idle']    ?? 0);

                    $hasHb = false;
                    $hbTtl = -1;
                    try {
                        if ($r->exists("worker:hb:{$name}")) {
                            $hasHb = true;
                            $hbTtl = (int)$r->ttl("worker:hb:{$name}");
                        }
                    } catch (Throwable $e) {}

                    $busyStream = null;
                    $isBusy     = false;
                    try {
                        if ($hasHb) {
                            $v = $r->get("worker:busy:{$name}");
                            if (is_string($v) && $v !== '') {
                                $busyStream = $v;
                                // busy только на том стриме, который воркер реально обрабатывает.
                                $isBusy     = ($busyStream === $sKey);
                            }
                        }
                    } catch (Throwable $e) {}

                    if ($hasHb && $isBusy) {
                        $state  = 'busy';
                        $isDead = false;
                    } elseif ($hasHb) {
                        $state  = ($idleMs < 30000) ? 'active' : 'waiting';
                        $isDead = false;
                    } elseif ($pending > 0) {
                        $state  = 'stuck';
                        $isDead = false;
                    } else {
                        $isDead = rs_consumer_is_dead($pending, $idleMs, $hasHb);
                        $state  = $isDead ? 'dead' : 'waiting';
                    }

                    $stats['consumers'][] = [
                        'stream'  => $sKey,
                        'name'    => $name,
                        'pending' => $pending,
                        'idle_ms' => $idleMs,
                        'hb_ttl'  => $hbTtl,
                        'busy'    => $isBusy,
                        'state'   => $state,
                        'dead'    => $isDead,
                    ];

                    if ($isDead) $stats['consumers_dead']++;
                }
            }
        } catch (Throwable $e) {}
    }

    /* 4a. Worker yield counters */
    $yieldByConsumer = [];
    try {
        $it = null;
        while (true) {
            $keys = $r->scan($it, 'worker:yield:*', 200);
            if ($keys === false) break;
            foreach ($keys as $k) {
                $consumer = substr($k, strlen('worker:yield:'));
                if ($consumer === '') continue;
                $val = $r->get($k);
                $yieldByConsumer[$consumer] = is_numeric($val) ? (int)$val : 0;
            }
            if ((int)$it === 0) break;
        }
    } catch (Throwable $e) {}

    /* 4. Worker heartbeats */
    try {
        $it = null;
        while (true) {
            $keys = $r->scan($it, 'worker:hb:*', 100);
            if ($keys === false) break;
            foreach ($keys as $k) {
                $ttl      = $r->ttl($k);
                $val      = $r->get($k);
                $consumer = substr($k, strlen('worker:hb:'));
                $yield    = $yieldByConsumer[$consumer] ?? 0;

                $stats['yield_total'] += $yield;

                $stats['workers'][] = [
                    'consumer' => $consumer,
                    'ttl'      => is_int($ttl) ? $ttl : -1,
                    'hb_at'    => ($val !== false) ? (int)$val : null,
                    'yield'    => $yield,
                ];
            }
            if ((int)$it === 0) break;
        }
        usort($stats['workers'], fn($a, $b) => strcmp($a['consumer'], $b['consumer']));
    } catch (Throwable $e) {}

    /* 5. Heavy tasks — hashes */
    $heavyByUid = []; $heavyOrphans = 0;
    try {
        $it = null; $byStatus = []; $hashes = 0;
        while (true) {
            $keys = $r->scan($it, 'ratel:task:*', 500);
            if ($keys === false) break;
            $hashes += count($keys);
            foreach ($keys as $k) {
                $owner  = (int)$r->hGet($k, 'owner_user_id');
                $status = (string)($r->hGet($k, 'status') ?: 'unknown');
                $byStatus[$status] = ($byStatus[$status] ?? 0) + 1;

                if ($owner <= 0) { $heavyOrphans++; continue; }
                if (!isset($heavyByUid[$owner])) {
                    $heavyByUid[$owner] = ['total' => 0, 'by_status' => []];
                }
                $heavyByUid[$owner]['total']++;
                $heavyByUid[$owner]['by_status'][$status] =
                    ($heavyByUid[$owner]['by_status'][$status] ?? 0) + 1;

                if ($hashes >= RS_TASK_SCAN_LIMIT) break 2;
            }
            if ((int)$it === 0) break;
        }
        $stats['tasks']['hashes']    = $hashes;
        $stats['tasks']['by_status'] = $byStatus;
        $stats['tasks']['orphans']   = $heavyOrphans;
    } catch (Throwable $e) {}

    /* 6. Active user task indexes */
    $activeTasksByUid = [];
    try {
        $it = null; $n = 0;
        while (true) {
            $keys = $r->scan($it, 'ratel:user_tasks:*', 500);
            if ($keys === false) break;
            $n += count($keys);
            foreach ($keys as $k) {
                $uid = (int)substr($k, strlen('ratel:user_tasks:'));
                if ($uid <= 0) continue;
                try { $cnt = (int)$r->zCard($k); } catch (Throwable $e) { $cnt = 0; }
                $activeTasksByUid[$uid] = ($activeTasksByUid[$uid] ?? 0) + $cnt;
            }
            if ((int)$it === 0) break;
        }
        $stats['tasks']['user_indexes'] = $n;
    } catch (Throwable $e) {}

    /* 7. Attempt counters */
    try {
        $it = null; $n = 0;
        while (true) {
            $keys = $r->scan($it, 'ratel:attempts:*', 500);
            if ($keys === false) break;
            $n += count($keys);
            if ((int)$it === 0) break;
        }
        $stats['attempts'] = $n;
    } catch (Throwable $e) {}

    /* 8. Fresh per-user counters */
    $freshByUser = [];
    foreach ([
        ['prefix' => 'rate_limit_', 'field' => 'rate_limit'],
        ['prefix' => 'new_session_', 'field' => 'new_session_ttl'],
        ['prefix' => 'worker_user_', 'field' => 'worker_cache_ttl'],
    ] as $p) {
        try {
            $it = null;
            while (true) {
                $keys = $r->scan($it, $p['prefix'] . '*', 200);
                if ($keys === false) break;
                foreach ($keys as $k) {
                    $username = substr($k, strlen($p['prefix']));
                    if ($username === '') continue;
                    if (!isset($freshByUser[$username])) $freshByUser[$username] = [];
                    $ttl = $r->ttl($k);
                    if ($p['field'] === 'rate_limit') {
                        $val = $r->get($k);
                        $freshByUser[$username]['rate_limit'] = [
                            'value' => is_numeric($val) ? (int)$val : 0,
                            'ttl'   => is_int($ttl) ? $ttl : -1,
                        ];
                    } else {
                        $freshByUser[$username][$p['field']] = is_int($ttl) ? $ttl : -1;
                    }
                }
                if ((int)$it === 0) break;
            }
        } catch (Throwable $e) {}
    }

    /* 9. DLQ entries + per-user aggregate */
    $dlqAll = []; $dlqByUser = [];
    if ($stats['dlq_exists']) {
        try {
            $raw = $r->xRange($dlqKey, '-', '+', RS_DLQ_ROW_LIMIT);
            if (is_array($raw)) {
                foreach ($raw as $rk => $rv) {
                    // phpredis xRange возвращает один из двух форматов:
                    //   A) [[id, [field1, value1, ...]], ...]
                    //   B) ['id' => [field1, value1, ...], ...]
                    if (is_int($rk) && is_array($rv)
                        && count($rv) >= 2 && is_array($rv[1])) {
                        $id     = (string)$rv[0];
                        $fields = $rv[1];
                    } elseif (is_string($rk) && $rk !== '' && is_array($rv)) {
                        $id     = $rk;
                        $fields = $rv;
                    } else {
                        continue;
                    }
                    if ($id === '' || !is_array($fields)) continue;
                    $kv = rs_entry_to_assoc($fields);
                    $u  = $kv['user'] ?? '';
                    $preview = $kv['message'] ?? $kv['payload'] ?? $kv['type'] ?? '-';
                    // Обрезаем до 100 символов для превью
                    if (mb_strlen($preview) > 100) {
                        $preview = mb_substr($preview, 0, 100) . '...';
                    }

                    $entry = [
                        'id'         => $id,
                        'user'       => $u !== '' ? $u : '-',
                        'kind'       => $kv['kind'] ?? $kv['type'] ?? '-',
                        'message'    => $preview, // <-- НОВОЕ ПОЛЕ
                        'error'      => $kv['_error']      ?? '-',
                        'failed_at'  => (int)($kv['_failed_at'] ?? 0),
                        'src_stream' => $kv['_src_stream'] ?? '-',
                        'src_id'     => $kv['_src_id']     ?? '-',
                        'consumer'   => $kv['_consumer']   ?? '-',
                    ];
                    $dlqAll[] = $entry;
                    if ($u !== '') {
                        if (!isset($dlqByUser[$u])) $dlqByUser[$u] = ['count' => 0, 'last_ts' => 0];
                        $dlqByUser[$u]['count']++;
                        if ($entry['failed_at'] > $dlqByUser[$u]['last_ts']) {
                            $dlqByUser[$u]['last_ts'] = $entry['failed_at'];
                        }
                    }
                }
            }
        } catch (Throwable $e) {}
    }

    /* 10. uid ↔ username map */
    $userRows = [];
    try {
        $res = $db->query("SELECT id, user FROM users");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $userRows[(int)$row['id']] = ['id' => (int)$row['id'], 'user' => (string)$row['user']];
            }
        }
    } catch (Throwable $e) {}

    /* 11. Assemble per-user aggregate */
    $perUser = [];
    foreach ($userRows as $uid => $row) {
        $perUser[$row['user']] = [
            'uid' => $uid,
            'rate_limit' => null, 'new_session_ttl' => null, 'worker_cache_ttl' => null,
            'dlq_count' => 0, 'dlq_last_ts' => 0,
            'heavy_total' => 0, 'heavy_by_status' => [],
            'user_tasks_active' => 0,
        ];
    }
    foreach ($freshByUser as $username => $data) {
        if (!isset($perUser[$username])) {
            $perUser[$username] = [
                'uid' => null,
                'rate_limit' => null, 'new_session_ttl' => null, 'worker_cache_ttl' => null,
                'dlq_count' => 0, 'dlq_last_ts' => 0,
                'heavy_total' => 0, 'heavy_by_status' => [],
                'user_tasks_active' => 0,
            ];
        }
        if (isset($data['rate_limit']))       $perUser[$username]['rate_limit']       = $data['rate_limit'];
        if (isset($data['new_session_ttl']))  $perUser[$username]['new_session_ttl']  = $data['new_session_ttl'];
        if (isset($data['worker_cache_ttl'])) $perUser[$username]['worker_cache_ttl'] = $data['worker_cache_ttl'];
    }
    foreach ($dlqByUser as $username => $data) {
        if (!isset($perUser[$username])) {
            $perUser[$username] = [
                'uid' => null,
                'rate_limit' => null, 'new_session_ttl' => null, 'worker_cache_ttl' => null,
                'dlq_count' => 0, 'dlq_last_ts' => 0,
                'heavy_total' => 0, 'heavy_by_status' => [],
                'user_tasks_active' => 0,
            ];
        }
        $perUser[$username]['dlq_count']   = $data['count'];
        $perUser[$username]['dlq_last_ts'] = $data['last_ts'];
    }
    foreach ($heavyByUid as $uid => $data) {
        $uname = $userRows[$uid]['user'] ?? null;
        if ($uname === null || !isset($perUser[$uname])) continue;
        $perUser[$uname]['heavy_total']     = $data['total'];
        $perUser[$uname]['heavy_by_status'] = $data['by_status'];
    }
    foreach ($activeTasksByUid as $uid => $cnt) {
        $uname = $userRows[$uid]['user'] ?? null;
        if ($uname === null || !isset($perUser[$uname])) continue;
        $perUser[$uname]['user_tasks_active'] = $cnt;
    }
    $stats['per_user'] = $perUser;
}

/* ── A SCAN result can be empty while its cursor is nonzero. ── */
function rs_scan_page(Redis $redis, string $pattern, string $startCursor, int $limit, int $maxSteps): array {
    // A SCAN batch may contain MORE than COUNT keys. Resume inside that batch
    // by replaying its preceding cursor and skipping already displayed entries.
    // This avoids silently losing the overflow without storing server-side state.
    [$cursorPart, $offsetPart] = array_pad(explode(':', $startCursor, 2), 2, '0');
    $cursor = (int)$cursorPart === 0 ? null : (int)$cursorPart;
    $offset = (int)$offsetPart;
    $found = [];
    $steps = 0;
    $error = null;

    do {
        $previous = $cursor;
        $batch = $redis->scan($cursor, $pattern, min(500, max(100, $limit * 2)));
        $steps++;
        if ($batch === false && $cursor === $previous && $cursor !== 0) {
            $error = 'SCAN returned no data without advancing the cursor.';
            break;
        }
        if (is_array($batch)) {
            $values = array_values($batch);
            $n = count($values);
            if ($offset > $n) {
                $error = 'Redis keys changed during SCAN pagination; restart the search.';
                break;
            }
            for ($i = $offset; $i < $n; $i++) {
                $key = (string)$values[$i];
                $found[$key] = $key;
                if (count($found) >= $limit) {
                    // An overflow token (cursor:offset) replays exactly this SCAN
                    // batch on the next HTTP request, instead of dropping its tail.
                    $next = ($i + 1 < $n)
                        ? (string)(int)($previous ?? 0) . ':' . ($i + 1)
                        : (string)(int)$cursor;
                    return ['keys' => array_values($found), 'cursor' => $next,
                        'more' => $i + 1 < $n || $cursor !== 0,
                        'steps' => $steps, 'error' => null];
                }
            }
        }
        $offset = 0;
    } while ($cursor !== 0 && $steps < $maxSteps);

    if ($steps === 1 && !$found && $cursor === null) {
        $error = 'SCAN did not start: Redis extension or connection may have rejected the request.';
    }
    return ['keys' => array_values($found), 'cursor' => (string)(int)$cursor,
        'more' => $cursor !== 0 && $cursor !== null,
        'steps' => $steps, 'error' => $error];
}

function rs_key_category(string $key): string {
    if (str_starts_with($key, 'worker:')) return 'Workers / locks';
    if (str_starts_with($key, 'rate_limit') || str_starts_with($key, 'api_rate_limit') || str_starts_with($key, 'rate_backoff:')) return 'Rate limiting';
    if (str_starts_with($key, 'ratel:') || str_starts_with($key, 'telemetry:')) return 'Streams / tasks';
    if (str_starts_with($key, 'share_plot_') || str_starts_with($key, 'share_data_') || preg_match('/^u\d+_vv\d+_/', $key)) return 'Sessions / plots';
    if (preg_match('/^u\d+_varver$/', $key)) return 'Version counters';
    if (str_starts_with($key, 'user_') || str_starts_with($key, 'fav_') || str_starts_with($key, 'profiles_')) return 'User cache';
    return 'Other';
}

/* Strictly bounded, on-demand approximate inventory. Never run on auto refresh. */
function rs_memory_breakdown(Redis $redis): array {
    // NULL is required for the first phpredis SCAN request.
    $cursor = null; $steps = 0; $sampled = 0; $groups = [];
    $limitedMidBatch = false;
    do {
        $batch = $redis->scan($cursor, '*', 100);
        $steps++;
        if (is_array($batch)) {
            $batch = array_values($batch);
            foreach ($batch as $index => $key) {
                $key = (string)$key;
                $group = rs_key_category($key);
                if (!isset($groups[$group])) $groups[$group] = ['keys' => 0, 'bytes' => 0, 'unknown' => 0];
                $groups[$group]['keys']++;
                try {
                    $bytes = $redis->rawCommand('MEMORY', 'USAGE', $key, 'SAMPLES', '5');
                    if (is_numeric($bytes)) $groups[$group]['bytes'] += (int)$bytes;
                    else $groups[$group]['unknown']++;
                } catch (Throwable $e) { $groups[$group]['unknown']++; }
                $sampled++;
                if ($sampled >= RS_MEMORY_SAMPLE_LIMIT) {
                    $limitedMidBatch = $index + 1 < count($batch);
                    break;
                }
            }
        }
    } while ($cursor !== 0 && $steps < RS_MEMORY_MAX_STEPS && $sampled < RS_MEMORY_SAMPLE_LIMIT);
    uasort($groups, fn($a, $b) => $b['bytes'] <=> $a['bytes']);
    return ['groups' => $groups, 'sampled' => $sampled,
            'complete' => $cursor === 0 && !$limitedMidBatch,
            'steps' => $steps, 'error' => ($sampled === 0 && $cursor === null) ? 'SCAN returned no data; check Redis permissions and connection.' : null];
}

/* Decompress only when explicitly requested, with a strict output ceiling.
   No unserialize() or arbitrary JSON conversion of binary values. */
function rs_decode_cache_preview(Redis $redis, string $key): array {
    if (rs_key_type_name((int)$redis->type($key)) !== 'string') {
        return ['type' => 'unsupported', 'content' => 'Decoding is available only for string keys.'];
    }
    $length = (int)$redis->strLen($key);
    if ($length > 65536) {
        return ['type' => 'too large', 'content' => 'Stored value exceeds 64 KiB. Decoding is disabled for large objects to protect PHP memory.'];
    }
    $data = $redis->get($key);
    if (!is_string($data)) return ['type' => 'unavailable', 'content' => 'Value not available'];
    $kind = 'plain';
    // RatelCache encoding: NUL + Z/L/D + compressed PHP serialize() bytes.
    if (strlen($data) >= 3 && $data[0] === "\x00") {
        $algo = $data[1];
        $body = substr($data, 2);
        $kind = match ($algo) { 'Z' => 'RatelCache / zstd', 'L' => 'RatelCache / lz4', 'D' => 'RatelCache / deflate', default => 'RatelCache / unknown' };
        // The external zstd/lz4 decoders have no reliable output-size bound.
        // We deliberately do not call them on untrusted compressed data here.
        if ($algo === 'D') {
            $decoded = @gzinflate($body, 1048576);
            if (!is_string($decoded)) return ['type' => $kind, 'content' => 'Deflate decode failed or exceeded 1 MiB.'];
            $data = $decoded;
        } else {
            return ['type' => $kind, 'content' => 'Compressed payload identified. zstd/lz4 decompression is disabled in the admin page because the available functions have no output-size limit.'];
        }
    } elseif (str_starts_with($data, "\x1f\x8b")) {
        $kind = 'gzip';
        $decoded = @gzdecode($data, 1048576);
        if (!is_string($decoded)) return ['type' => $kind, 'content' => 'Decompression failed or exceeded 1 MiB.'];
        $data = $decoded;
    }
    if (strlen($data) > 1048576) return ['type' => $kind, 'content' => 'Output exceeds 1 MiB.'];
    if (preg_match('/^(?:a|s|i|d|b|N|O|C|R|r):|^N;/', $data)) {
        $kind .= ' / PHP serialized';
        // Return textual serialize representation, avoiding unserialize() entirely.
    }
    return ['type' => $kind, 'content' => rs_clip_value($data, 16384)];
}

$explorer = ['enabled' => false, 'pattern' => '*', 'keys' => [], 'cursor' => '0',
             'more' => false, 'steps' => 0, 'error' => null, 'selected' => null,
             'preview' => null, 'decoded' => null, 'dbsize' => null];
$memoryBreakdown = null;
if ($r !== null && (isset($_GET['redis_browse']) || isset($_GET['redis_key']))) {
    $explorer['enabled'] = true;
    $pattern = trim((string)($_GET['redis_pattern'] ?? '*'));
    $explorer['pattern'] = substr($pattern !== '' ? $pattern : '*', 0, 200);
    try {
        $explorer['dbsize'] = (int)$r->dbSize();
        if (isset($_GET['redis_browse'])) {
            $cursorInput = (string)($_GET['redis_cursor'] ?? '0');
            // Offset is bounded; the preceding SCAN cursor and search pattern are
            // reused only for the next batch, never persisted in the application.
            $cursor = preg_match('/^\d{1,20}(?::[1-9]\d{0,5})?$/D', $cursorInput)
                ? $cursorInput : '0';
            $page = rs_scan_page($r, $explorer['pattern'], $cursor, RS_EXPLORER_COUNT, RS_EXPLORER_MAX_STEPS);
            $explorer['cursor'] = (string)$page['cursor'];
            $explorer['more'] = $page['more'];
            $explorer['steps'] = $page['steps'];
            $explorer['error'] = $page['error'];
            sort($page['keys'], SORT_STRING);
            foreach ($page['keys'] as $key) {
                try { $explorer['keys'][] = rs_key_metadata($r, $key); }
                catch (Throwable $e) { /* expired between SCAN and TYPE */ }
            }
        }
        if (isset($_GET['redis_key'])) {
            $key = (string)$_GET['redis_key'];
            if (strlen($key) > 1024 || $key === '') throw new RuntimeException('Invalid Redis key');
            $meta = rs_key_metadata($r, $key);
            if ($meta['type'] === 'unknown') throw new RuntimeException('Key does not exist or expired');
            $explorer['selected'] = $meta;
            $explorer['preview'] = rs_read_key_preview($r, $key, $meta['type']);
            if (isset($_GET['redis_decode'])) $explorer['decoded'] = rs_decode_cache_preview($r, $key);
        }
    } catch (Throwable $e) { $explorer['error'] = $e->getMessage(); }
}
if ($r !== null && isset($_GET['redis_memory'])) {
    try { $memoryBreakdown = rs_memory_breakdown($r); }
    catch (Throwable $e) { $memoryBreakdown = ['error' => $e->getMessage()]; }
}

/* ────────────────────────────────────────────────────────────
 * DLQ filtered view (GET ?user=...)
 * ──────────────────────────────────────────────────────────── */
$dlqFilter  = trim((string)($_GET['user'] ?? ''));
$dlqEntries = [];
foreach (($dlqAll ?? []) as $e) {
    if ($dlqFilter !== '' && $e['user'] !== $dlqFilter) continue;
    $dlqEntries[] = $e;
}
$dlqUsers = [];
foreach (($dlqAll ?? []) as $e) {
    if ($e['user'] !== '-') $dlqUsers[$e['user']] = true;
}
$dlqUsers = array_keys($dlqUsers); sort($dlqUsers);

/* ────────────────────────────────────────────────────────────
 * Per-user list
 * ──────────────────────────────────────────────────────────── */
$perUserWithActivity = [];
$perUserTotal        = count($stats['per_user'] ?? []);
foreach (($stats['per_user'] ?? []) as $username => $u) {
    $hasFresh      = $u['rate_limit'] !== null
                  || $u['new_session_ttl'] !== null
                  || $u['worker_cache_ttl'] !== null;
    $hasHistorical = $u['dlq_count'] > 0
                  || $u['heavy_total'] > 0
                  || $u['user_tasks_active'] > 0;
    if (!$hasFresh && !$hasHistorical) continue;
    $u['username'] = $username;
    $u['score']    = ($u['rate_limit']       !== null ? 1 : 0)
                   + ($u['new_session_ttl']  !== null ? 1 : 0)
                   + ($u['worker_cache_ttl'] !== null ? 1 : 0)
                   + ($u['dlq_count'] > 0 ? 2 : 0)
                   + ($u['heavy_total'] > 0 ? 2 : 0)
                   + ($u['user_tasks_active'] > 0 ? 2 : 0);
    $perUserWithActivity[] = $u;
}
usort($perUserWithActivity, function ($a, $b) {
    if ($a['score'] !== $b['score']) return $b['score'] <=> $a['score'];
    return strcmp($a['username'], $b['username']);
});
$perUserShown  = array_slice($perUserWithActivity, 0, RS_PER_USER_ROW_LIMIT);
$perUserCapped = count($perUserWithActivity) > RS_PER_USER_ROW_LIMIT;

/* ────────────────────────────────────────────────────────────
 * Badge helper
 * ──────────────────────────────────────────────────────────── */
function rs_badge(int|string $v, int $warnAt, int $errAt, string $suffix = ''): string {
    if (!is_numeric($v)) return '<span class="rs-badge neutral">' . rs_h((string)$v) . '</span>';
    $n = (int)$v;
    $cls = 'ok';
    if ($n >= $errAt)      $cls = 'err';
    elseif ($n >= $warnAt) $cls = 'warn';
    return '<span class="rs-badge ' . $cls . '">' . $n . rs_h($suffix) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<link rel="icon" type="image/png" sizes="16x16" href="/static/img/redis.png">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=0.8">
<title>Redis statistics</title>

<script>
(function () {
    var choice;
    try { choice = localStorage.getItem('rs_theme') || 'auto'; }
    catch (e) { choice = 'auto'; }

    var resolved;
    if (choice === 'light' || choice === 'dark') {
        resolved = choice;
    } else {
        resolved = (window.matchMedia
            && window.matchMedia('(prefers-color-scheme: dark)').matches)
            ? 'dark' : 'light';
    }
    document.documentElement.setAttribute('data-theme', resolved);
})();
</script>

<style>
* { box-sizing: border-box; }

:root {
    --bg: #f5f5f7;
    --fg: #1d1d1f;
    --sub: #6e6e73;
    --dim: #86868b;
    --link: #0a84ff;

    --card-bg: #fff;
    --card-border: #e2e2e7;
    --card-shadow: 0 1px 2px rgba(0,0,0,.03);
    --card-err-bg: #fdecea;
    --card-err-border: #e74c3c;

    --toast-ok-bg: #d1f5d6;
    --toast-ok-fg: #0a6928;
    --toast-ok-border: #a3e0ae;
    --toast-err-bg: #f8d7da;
    --toast-err-fg: #842029;
    --toast-err-border: #f0aeb2;

    --err-inline: #c0392b;
    --error-cell: #842029;

    --table-th-bg: #fafafc;
    --table-th-fg: #6e6e73;
    --table-border: #ececf0;
    --table-hover: #fafafc;

    --badge-ok-bg: #d1f5d6;       --badge-ok-fg: #0a6928;
    --badge-warn-bg: #fff3cd;     --badge-warn-fg: #8a6100;
    --badge-err-bg: #f8d7da;      --badge-err-fg: #842029;
    --badge-neutral-bg: #e9ecef;  --badge-neutral-fg: #495057;

    --btn-bg: #fff;               --btn-fg: #1d1d1f;        --btn-border: #d1d1d6;
    --btn-hover-bg: #f5f5f7;
    --btn-danger-bg: #fdf2f3;     --btn-danger-fg: #842029; --btn-danger-border: #f0aeb2;
    --btn-danger-hover-bg: #f8d7da;

    --input-bg: #fff;             --input-fg: #1d1d1f;      --input-border: #d1d1d6;
}

[data-theme="dark"] {
    color-scheme: dark;
    --bg: #17191a;
    --fg: #d2d4d6;
    --sub: #aeb0b2;
    --dim: #909294;
    --link: #cf7770;

    --card-bg: #1e2021;
    --card-border: #333536;
    --card-shadow: none;
    --card-err-bg: #3a1f1f;
    --card-err-border: #843029;

    --toast-ok-bg: #0a3a1a;   --toast-ok-fg: #7dffa0;  --toast-ok-border: #0a6928;
    --toast-err-bg: #3a0a0a;  --toast-err-fg: #ff9d9d; --toast-err-border: #843029;

    --err-inline: #ff9d9d;
    --error-cell: #ff9d9d;

    --table-th-bg: #252728;
    --table-th-fg: #aeb0b2;
    --table-border: #36383a;
    --table-hover: #2f3132;

    --badge-ok-bg: #0a3a1a;       --badge-ok-fg: #7dffa0;
    --badge-warn-bg: #3a2e0a;     --badge-warn-fg: #ffd76e;
    --badge-err-bg: #3a0a0a;      --badge-err-fg: #ff9d9d;
    --badge-neutral-bg: #292b2c;  --badge-neutral-fg: #aeb0b2;

    --btn-bg: #252728;            --btn-fg: #d2d4d6;        --btn-border: #565859;
    --btn-hover-bg: #2f3132;
    --btn-danger-bg: #3a1a1d;     --btn-danger-fg: #ff9d9d; --btn-danger-border: #843029;
    --btn-danger-hover-bg: #4a2020;

    --input-bg: #131517;          --input-fg: #d2d4d6;      --input-border: #565859;
}

body {
    margin: 0;
    padding: 24px 16px;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    background: var(--bg);
    color: var(--fg);
    line-height: 1.5;
    font-size: 14px;
}
.rs-wrap { max-width: 1200px; margin: 0 auto; }
.rs-title { margin-bottom: 16px; }
.rs-title h1 { font-size: 22px; margin: 0 0 4px; font-weight: 600; }
.rs-sub {
    color: var(--sub); font-size: 13px;
    display: flex; align-items: center;
    gap: 6px; flex-wrap: wrap;
}
.rs-sub a { color: var(--link); text-decoration: none; }
.rs-sub a:hover { text-decoration: underline; }
.rs-autorefresh { user-select: none; cursor: pointer; }

.rs-theme-select {
    padding: 3px 6px;
    border: 1px solid var(--input-border);
    background: var(--input-bg);
    color: var(--input-fg);
    border-radius: 6px;
    font-size: 12px;
    font-family: inherit;
    cursor: pointer;
}

.rs-card {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 10px;
    padding: 18px 20px;
    margin-bottom: 14px;
    box-shadow: var(--card-shadow);
}
.rs-card h2 {
    margin: 0 0 12px;
    font-size: 15px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .04em;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
}
.rs-card h2 form { margin: 0; }
.rs-card.rs-err { border-color: var(--card-err-border); background: var(--card-err-bg); }

.rs-toast {
    padding: 10px 14px;
    border-radius: 8px;
    margin-bottom: 14px;
    font-weight: 500;
    word-break: break-word;
}
.rs-toast.ok  { background: var(--toast-ok-bg);  color: var(--toast-ok-fg);  border: 1px solid var(--toast-ok-border); }
.rs-toast.err { background: var(--toast-err-bg); color: var(--toast-err-fg); border: 1px solid var(--toast-err-border); }

.rs-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 8px 24px;
}
.rs-grid > div {
    display: flex; align-items: center;
    gap: 8px; flex-wrap: wrap;
    min-width: 0;
}
.rs-lbl { color: var(--sub); min-width: 120px; font-size: 13px; }
.rs-dim { color: var(--dim); font-size: 12px; }
.rs-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; }
.rs-name { font-weight: 600; }
.rs-err-inline { color: var(--err-inline); font-size: 12px; margin-top: 4px; }
.rs-error-cell { max-width: 480px; word-break: break-word; font-size: 12px; color: var(--error-cell); }

/* ── Table wrapper — fixes horizontal overflow on narrow screens ── */
.rs-table-wrap {
    width: 100%;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    /* Небольшой негативный margin, чтобы скролл-бар не «съедал» padding карточки */
    margin: 0 -4px;
    padding: 0 4px;
}
.rs-table {
    width: 100%;
    min-width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.rs-table th, .rs-table td {
    text-align: left;
    padding: 8px 10px;
    border-bottom: 1px solid var(--table-border);
    vertical-align: top;
}
.rs-table th {
    font-weight: 600;
    color: var(--table-th-fg);
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: .03em;
    background: var(--table-th-bg);
    white-space: nowrap;       /* заголовки не переносятся по буквам */
}
.rs-table tr:last-child td { border-bottom: none; }
.rs-table tr:hover td { background: var(--table-hover); }

.rs-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 600;
    line-height: 1.4;
    white-space: nowrap;
}
.rs-badge.ok      { background: var(--badge-ok-bg);      color: var(--badge-ok-fg); }
.rs-badge.warn    { background: var(--badge-warn-bg);    color: var(--badge-warn-fg); }
.rs-badge.err     { background: var(--badge-err-bg);     color: var(--badge-err-fg); }
.rs-badge.neutral { background: var(--badge-neutral-bg); color: var(--badge-neutral-fg); }

.rs-btn {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 6px;
    border: 1px solid var(--btn-border);
    background: var(--btn-bg);
    color: var(--btn-fg);
    font-size: 13px;
    font-weight: 500;
    cursor: pointer;
    text-decoration: none;
    line-height: 1.3;
    text-transform: none;
    letter-spacing: 0;
    white-space: nowrap;
}
.rs-btn:hover { background: var(--btn-hover-bg); }
.rs-btn-danger { color: var(--btn-danger-fg); border-color: var(--btn-danger-border); background: var(--btn-danger-bg); }
.rs-btn-danger:hover { background: var(--btn-danger-hover-bg); }
.rs-btn-small { padding: 3px 8px; font-size: 12px; }
.rs-btn-ghost { border-color: transparent; background: transparent; color: var(--link); }
.rs-btn-ghost:hover { text-decoration: underline; background: transparent; }

.rs-actions {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 8px;
}
.rs-filter { display: flex; gap: 6px; margin-left: auto; }
.rs-filter input[type=text] {
    padding: 5px 10px;
    border: 1px solid var(--input-border);
    background: var(--input-bg);
    color: var(--input-fg);
    border-radius: 6px;
    font-size: 13px;
    min-width: 160px;
}

.rs-statuses { display: inline-flex; gap: 4px; flex-wrap: wrap; }

/* ── Grouped Consumers Accordion ────────────────────────── */
.rs-details {
    background: var(--bg);
    border: 1px solid var(--table-border);
    border-radius: 6px;
    margin-bottom: 8px;
    overflow: hidden;
}
.rs-details[open] {
    border-color: var(--link);
}
.rs-summary {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 16px;
    cursor: pointer;
    user-select: none;
    font-weight: 500;
    background: var(--table-th-bg);
    list-style: none;
}
.rs-summary::-webkit-details-marker {
    display: none;
}
.rs-summary:hover {
    background: var(--table-hover);
}
.rs-summary::before {
    content: "▶";
    font-size: 10px;
    margin-right: 10px;
    color: var(--dim);
    transition: transform 0.2s;
}
.rs-details[open] .rs-summary::before {
    transform: rotate(90deg);
}
.rs-summary-content {
    display: flex;
    gap: 16px;
    align-items: center;
    flex-wrap: wrap;
    flex: 1;
}
.rs-details-inner {
    padding: 0;
    border-top: 1px solid var(--table-border);
}
.rs-details-inner .rs-table th,
.rs-details-inner .rs-table td {
    padding: 8px 16px;
}

.rs-explorer-form { display:flex; gap:8px; flex-wrap:wrap; align-items:center; margin-bottom:12px; }
.rs-explorer-form input { flex:1; min-width:180px; padding:7px 10px; border:1px solid var(--input-border); background:var(--input-bg); color:var(--input-fg); border-radius:6px; }
.rs-explorer-preview { white-space:pre-wrap; overflow-wrap:anywhere; max-height:350px; overflow:auto; padding:12px; background:var(--table-th-bg); border:1px solid var(--table-border); border-radius:6px; font-size:12px; }
.rs-explorer-key { overflow-wrap:anywhere; }

/* ── Mobile / narrow viewports ──────────────────────────── */
@media (max-width: 700px) {
    body {
        padding: 12px 8px;
        font-size: 13px;
    }
    .rs-wrap { max-width: 100%; }

    .rs-title h1 { font-size: 18px; }
    .rs-sub { font-size: 12px; gap: 4px 6px; }
    .rs-sub > span:not(.rs-autorefresh) { display: inline; }

    .rs-card {
        padding: 12px 12px;
        border-radius: 8px;
        margin-bottom: 10px;
    }
    .rs-card h2 {
        font-size: 13px;
        margin-bottom: 10px;
        gap: 8px;
    }

    .rs-grid {
        grid-template-columns: 1fr;
        gap: 6px 12px;
    }
    .rs-grid > div { gap: 4px 8px; }
    .rs-lbl { min-width: 90px; font-size: 12px; }

    .rs-table th, .rs-table td {
        padding: 6px 8px;
        font-size: 12px;
    }
    .rs-table th {
        font-size: 11px;
        letter-spacing: .02em;
    }

    .rs-btn { padding: 7px 12px; }
    .rs-btn-small { padding: 5px 9px; font-size: 12px; }

    .rs-actions { gap: 8px; }
    .rs-filter {
        margin-left: 0;
        width: 100%;
    }
    .rs-filter input[type=text] {
        flex: 1 1 auto;
        min-width: 0;
        width: auto;
    }

    .rs-error-cell { max-width: none; }
}
</style>
</head>
<body>
<div class="rs-wrap">

    <div class="rs-title">
        <h1>Redis statistics</h1>
        <div class="rs-sub">
            <span>fetched at <?= date('Y-m-d H:i:s') ?></span>
            <span>·</span>
            <a href="">↻ refresh</a>
            <span>·</span>
            <a href="/">← admin</a>
            <span>·</span>
            <label class="rs-autorefresh">
                <input type="checkbox" id="autoRefresh"> auto-refresh 10s
            </label>
            <span>·</span>
            <select id="themeSelect" class="rs-theme-select" title="Theme">
                <option value="auto">🌗 Auto</option>
                <option value="light">☀ Light</option>
                <option value="dark">🌙 Dark</option>
            </select>
        </div>
    </div>

    <?php if (isset($_GET['msg'])): ?>
        <?php $ok = ($_GET['ok'] ?? '0') === '1'; ?>
        <div class="rs-toast <?= $ok ? 'ok' : 'err' ?>">
            <?= $ok ? '✔' : '✖' ?> <?= rs_h((string)$_GET['msg']) ?>
        </div>
    <?php endif; ?>

    <?php if (!$stats['connected']): ?>
        <div class="rs-card rs-err">
            <b>Connection failed.</b>
            <div><?= rs_h($stats['error']) ?></div>
        </div>
    <?php else: ?>

    <?php /* 1. Connection */ ?>
    <div class="rs-card">
        <h2>Connection</h2>
        <div class="rs-grid">
            <div><span class="rs-lbl">Status</span><span class="rs-badge ok">✔ connected</span></div>
            <div><span class="rs-lbl">Version</span><span><?= rs_h($stats['info']['version'] ?? '?') ?></span></div>
            <div><span class="rs-lbl">Role</span><span><?= rs_h($stats['info']['role'] ?? '?') ?></span></div>
            <div><span class="rs-lbl">Uptime</span><span><?= rs_h(rs_human_duration((int)($stats['info']['uptime'] ?? 0))) ?></span></div>
            <div><span class="rs-lbl">Used memory</span>
                <span><?= rs_h(rs_human_bytes((int)($stats['info']['used_memory'] ?? 0))) ?></span>
                <span class="rs-dim">(peak <?= rs_h(rs_human_bytes((int)($stats['info']['used_memory_peak'] ?? 0))) ?>)</span></div>
            <div><span class="rs-lbl">Maxmemory</span>
                <span><?= (int)($stats['info']['maxmemory'] ?? 0) > 0
                        ? rs_h(rs_human_bytes((int)$stats['info']['maxmemory']))
                        : '<span class="rs-dim">unlimited</span>' ?></span></div>
            <div><span class="rs-lbl">Clients</span><span><?= (int)($stats['info']['clients'] ?? 0) ?></span></div>
            <div><span class="rs-lbl">Total commands</span><span><?= number_format((int)($stats['info']['total_commands'] ?? 0)) ?></span></div>
            <?php $hits = (int)($stats['info']['keyspace_hits'] ?? 0); $misses = (int)($stats['info']['keyspace_misses'] ?? 0); ?>
            <div><span class="rs-lbl">Cache hit rate</span><span><?= ($hits + $misses) > 0 ? number_format(100 * $hits / ($hits + $misses), 1) . '%' : 'n/a' ?></span></div>
            <div><span class="rs-lbl">Cache hits / misses</span><span><?= number_format($hits) ?> / <?= number_format($misses) ?></span></div>
            <div><span class="rs-lbl">Evicted / expired</span><span><?= number_format((int)($stats['info']['evicted_keys'] ?? 0)) ?> / <?= number_format((int)($stats['info']['expired_keys'] ?? 0)) ?></span></div>
            <div><span class="rs-lbl">Memory fragmentation</span><span><?= rs_h((string)($stats['info']['mem_fragmentation_ratio'] ?? 'n/a')) ?></span></div>
        </div>
    </div>

    <?php /* 1b. Cache */ 
    $compressionEnabled = $redis_cache_compression_enabled ?? true;
    $activeAlgo = null;
    
    if ($compressionEnabled) {
        if (function_exists('zstd_compress') && function_exists('zstd_uncompress')) {
            $activeAlgo = 'zstd';
        } elseif (function_exists('lz4_compress') && function_exists('lz4_uncompress')) {
            $activeAlgo = 'lz4';
        } elseif (function_exists('gzdeflate') && function_exists('gzinflate')) {
            $activeAlgo = 'gzdeflate';
        } else {
            $activeAlgo = 'none';
        }
    }
    ?>
    <div class="rs-card">
        <h2>
            <span>Application cache</span>
            <span class="rs-dim" style="display:flex; align-items:center; gap:8px;">
                <?php if (!$compressionEnabled): ?>
                    <span class="rs-badge neutral" title="Disabled in src/creds.php">Compression: OFF</span>
                <?php elseif ($activeAlgo === 'none'): ?>
                    <span class="rs-badge err" title="No compression extensions found in PHP">Compression: ERR (no ext)</span>
                <?php else: ?>
                    <span class="rs-badge ok" title="Compression is active">Compression: <?= rs_h($activeAlgo) ?></span>
                <?php endif; ?>
            </span>
        </h2>
        <div class="rs-actions">
            <form method="post"
                  onsubmit="return confirm('Purge application cache? Streams, tasks, DLQ, attempt counters and worker heartbeats are preserved. Variable per-session caches are invalidated via version bump.');">
                <input type="hidden" name="action" value="purge_cache">
                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="rs-btn rs-btn-danger">
                    ✖ Purge application cache
                </button>
            </form>
        </div>
        <div class="rs-dim" style="margin-top:8px">
            Removes cached user rows, session/GPS data, PID mappings, favorites,
            settings and session data caches. Rate limits, locks and worker state are preserved.
            <br>
            Preserved:
            <code><?= rs_h($uploadsKey) ?></code>,
            <code><?= rs_h($heavyKey) ?></code>,
            <code><?= rs_h($dlqKey) ?></code>,
            <code>ratel:task:*</code>,
            <code>ratel:user_tasks:*</code>,
            <code>ratel:attempts:*</code>,
            <code>worker:hb:*</code>,
            <code>rate_limit_*</code>, <code>worker_user_*</code>.
        </div>
    </div>

    <?php /* 1c. On-demand key explorer */ ?>
    <div class="rs-card" id="redis-explorer">
        <h2><span>Redis Key Explorer</span><span class="rs-dim">read-only · SCAN · bounded previews</span></h2>
        <form method="get" action="/admin/redis#redis-explorer" class="rs-explorer-form">
            <input type="hidden" name="redis_browse" value="1">
            <input type="text" name="redis_pattern" value="<?= rs_h($explorer['pattern']) ?>"
                   placeholder="Key pattern, e.g. share_plot_*" maxlength="200" aria-label="Redis key pattern">
            <button type="submit" class="rs-btn">Search keys</button>
            <?php if ($explorer['enabled']): ?><a href="/admin/redis#redis-explorer" class="rs-btn rs-btn-ghost">Reset</a><?php endif; ?>
        </form>
        <div class="rs-dim" style="margin-bottom:10px">Search uses Redis SCAN; SCAN returns variable-size batches; results are collected over multiple iterations (bounded).
            Contents are fetched only when you select a key. TTL: ∞ &mdash; no expiration; expired &mdash; key no longer exists.</div>
        <?php if ($explorer['enabled']): ?>
            <div class="rs-dim" style="margin-bottom:10px">Redis DB: <?= $explorer['dbsize'] === null ? 'n/a' : number_format($explorer['dbsize']) ?> keys;
                <?= (int)$explorer['steps'] ?> SCAN iterations in this request.
                <?php if ($explorer['more']): ?>More keys may remain; use Next batch.<?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($explorer['error']): ?>
            <div class="rs-err-inline"><?= rs_h($explorer['error']) ?></div>
        <?php endif; ?>
        <?php if ($explorer['selected'] !== null): ?>
            <?php $item = $explorer['selected']; ?>
            <div class="rs-details-inner" style="margin-bottom:12px">
                <div class="rs-grid" style="margin-bottom:8px">
                    <div><span class="rs-lbl">Key</span><code class="rs-explorer-key"><?= rs_h($item['key']) ?></code></div>
                    <div><span class="rs-lbl">Type</span><span class="rs-badge neutral"><?= rs_h($item['type']) ?></span></div>
                    <div><span class="rs-lbl">TTL</span><?= $item['ttl'] === -1 ? 'no expiry' : ($item['ttl'] >= 0 ? (int)$item['ttl'] . 's' : 'expired') ?></div>
                    <div><span class="rs-lbl">Memory</span><?= $item['memory'] === null ? 'n/a' : rs_h(rs_human_bytes($item['memory'])) ?></div>
                </div>
                <div class="rs-dim">Preview: <?= rs_h($explorer['preview']['total']) ?> (limited to <?= RS_EXPLORER_ITEMS ?> items or <?= RS_EXPLORER_VALUE_BYTES ?> bytes per value)</div>
                <pre class="rs-explorer-preview"><?= rs_h($explorer['preview']['content']) ?></pre>
                <?php if ($item['type'] === 'string'): ?>
                    <a class="rs-btn rs-btn-small" href="?<?= rs_h(http_build_query(['redis_key' => $item['key'], 'redis_pattern' => $explorer['pattern'], 'redis_decode' => 1])) ?>#redis-explorer">Try decoding</a>
                    <?php if ($explorer['decoded'] !== null): ?>
                        <div class="rs-dim" style="margin-top:10px">Decoded preview (<?= rs_h($explorer['decoded']['type']) ?>):</div>
                        <pre class="rs-explorer-preview"><?= rs_h($explorer['decoded']['content']) ?></pre>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['redis_browse'])): ?>
            <?php if (empty($explorer['keys'])): ?>
                <div class="rs-dim">No matching keys found in this search<?= $explorer['more'] ? ' segment; try Next batch' : '' ?>.</div>
            <?php else: ?>
                <div class="rs-table-wrap"><table class="rs-table"><thead><tr>
                    <th>Key</th><th>Type</th><th>TTL</th><th>Memory usage</th><th>Contents</th>
                </tr></thead><tbody>
                <?php foreach ($explorer['keys'] as $item): ?>
                    <tr>
                        <td class="rs-mono rs-explorer-key"><?= rs_h($item['key']) ?></td>
                        <td><?= rs_h($item['type']) ?></td>
                        <td><?= $item['ttl'] === -1 ? '∞' : ($item['ttl'] >= 0 ? (int)$item['ttl'] . 's' : 'expired') ?></td>
                        <td><?= $item['memory'] === null ? 'n/a' : rs_h(rs_human_bytes($item['memory'])) ?></td>
                        <td><a class="rs-btn rs-btn-small" href="?<?= rs_h(http_build_query(['redis_key' => $item['key'], 'redis_pattern' => $explorer['pattern']])) ?>#redis-explorer">Inspect</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table></div>
            <?php endif; ?>
            <?php if ($explorer['more']): ?>
                <div style="margin-top:10px"><a class="rs-btn" href="?<?= rs_h(http_build_query(['redis_browse' => 1, 'redis_pattern' => $explorer['pattern'], 'redis_cursor' => $explorer['cursor']])) ?>#redis-explorer">Next batch →</a></div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php /* 1d. Memory categories, opt-in due to MEMORY USAGE costs */ ?>
    <div class="rs-card" id="redis-memory">
        <h2>Cache Memory Breakdown <span class="rs-dim">on-demand · sampled</span></h2>
        <p class="rs-dim">Groups Redis keys by name prefix and estimates their memory usage using MEMORY USAGE.
            Samples at most <?= RS_MEMORY_SAMPLE_LIMIT ?> keys per request. Values are not read.</p>
        <a class="rs-btn" href="?redis_memory=1#redis-memory">Analyze memory</a>
        <?php if (isset($memoryBreakdown['error'])): ?>
            <div class="rs-err-inline"><?= rs_h($memoryBreakdown['error']) ?></div>
        <?php elseif ($memoryBreakdown !== null): ?>
            <p class="rs-dim">Inspected <?= number_format($memoryBreakdown['sampled']) ?> keys
                in <?= (int)$memoryBreakdown['steps'] ?> SCAN steps.
                <?= $memoryBreakdown['complete'] ? 'Full scan completed.' : 'Partial sample — not a full database total.' ?>
            </p>
            <?php if (!empty($memoryBreakdown['error'])): ?><div class="rs-err-inline"><?= rs_h($memoryBreakdown['error']) ?></div><?php endif; ?>
            <div class="rs-table-wrap"><table class="rs-table"><thead><tr>
                <th>Category</th><th>Keys in sample</th><th>Memory in sample</th><th>Unknown sizes</th>
            </tr></thead><tbody>
            <?php foreach ($memoryBreakdown['groups'] as $label => $group): ?>
                <tr><td><?= rs_h($label) ?></td><td><?= number_format($group['keys']) ?></td>
                    <td><?= rs_h(rs_human_bytes($group['bytes'])) ?></td><td><?= $group['unknown'] ?></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        <?php endif; ?>
    </div>

    <?php /* 2. Streams */ ?>
    <div class="rs-card">
        <h2>Streams</h2>
        <div class="rs-table-wrap">
            <table class="rs-table">
                <thead>
                    <tr>
                        <th>Stream</th><th>Length</th><th>Added</th><th>Lag</th><th>Pending</th>
                        <th>Consumers</th><th>First entry</th><th>Last entry</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($stats['streams'] as $s): ?>
                    <tr>
                        <td>
                            <div class="rs-name"><?= rs_h($s['label']) ?></div>
                            <div class="rs-mono rs-dim"><?= rs_h($s['key']) ?></div>
                            <?php if ($s['error']): ?>
                                <div class="rs-err-inline"><?= rs_h($s['error']) ?></div>
                            <?php endif; ?>
                        </td>
                        <?php if (!$s['exists']): ?>
                            <?php $noExistMsg = $s['key'] === $dlqKey
                                ? 'no dead letters yet (good)'
                                : 'stream does not exist'; ?>
                            <td colspan="7" class="rs-dim"><?= rs_h($noExistMsg) ?></td>
                        <?php else: ?>
                            <td><?= (int)$s['length'] ?></td>
                            <td>
                                <?php if ($s['entries_added'] !== null): ?>
                                    <?= number_format($s['entries_added']) ?>
                                    <?php if ($s['max_deleted_id'] && $s['max_deleted_id'] !== '0-0'): ?>
                                        <div class="rs-dim" style="font-size:11px"
                                            title="Trimmed due to MAXLEN">
                                            trimmed → <?= rs_h($s['max_deleted_id']) ?>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="rs-dim" title="Redis 7.0+ required">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($s['group'] === null): ?><span class="rs-dim">—</span>
                                <?php elseif ($s['lag'] === null): ?><span class="rs-dim">?</span>
                                <?php else: ?><?= rs_badge($s['lag'], 1, 100) ?><?php endif; ?>
                            </td>
                            <td>
                                <?php if ($s['pending'] === null): ?><span class="rs-dim">—</span>
                                <?php else: ?><?= rs_badge($s['pending'], 1, 50) ?><?php endif; ?>
                            </td>
                            <td>
                                <?php if ($s['consumers'] === null): ?><span class="rs-dim">—</span>
                                <?php else: ?><?= (int)$s['consumers'] ?><?php endif; ?>
                            </td>
                            <td>
                                <?php if ($s['first_id']): ?>
                                    <div class="rs-mono rs-dim"><?= rs_h($s['first_id']) ?></div>
                                    <div class="rs-dim"><?= rs_h(rs_age((int)$s['first_ts'])) ?></div>
                                <?php else: ?><span class="rs-dim">—</span><?php endif; ?>
                            </td>
                            <td>
                                <?php if ($s['last_id']): ?>
                                    <div class="rs-mono rs-dim"><?= rs_h($s['last_id']) ?></div>
                                    <div class="rs-dim"><?= rs_h(rs_age((int)$s['last_ts'])) ?></div>
                                <?php else: ?><span class="rs-dim">—</span><?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php /* 3. Dead letters */ ?>
    <div class="rs-card">
        <h2>
            <span>Dead letters <span class="rs-dim">(<?= rs_h($dlqKey) ?>)</span></span>
        </h2>

        <?php if (!$stats['dlq_exists']): ?>
            <div class="rs-dim">DLQ is empty — no failures recorded yet.</div>
        <?php else: ?>
            <div class="rs-actions">
                <form method="post" style="display:inline"
                      onsubmit="return confirm('Replay all DLQ messages back to their source streams?');">
                    <input type="hidden" name="action" value="replay_dlq">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="rs-btn">↻ Replay all</button>
                </form>
                <form method="post" style="display:inline"
                      onsubmit="return confirm('Permanently DELETE all DLQ messages? This cannot be undone.');">
                    <input type="hidden" name="action" value="purge_dlq">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="rs-btn rs-btn-danger">✖ Purge DLQ</button>
                </form>
                <form method="get" class="rs-filter">
                    <input type="text" name="user" list="dlq-users"
                           placeholder="filter by user" value="<?= rs_h($dlqFilter) ?>">
                    <datalist id="dlq-users">
                        <?php foreach ($dlqUsers as $u): ?>
                            <option value="<?= rs_h($u) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                    <button type="submit" class="rs-btn rs-btn-small">Filter</button>
                    <?php if ($dlqFilter !== ''): ?>
                        <a href="/admin/redis" class="rs-btn rs-btn-small rs-btn-ghost">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (empty($dlqEntries)): ?>
                <div class="rs-dim" style="margin-top:10px">
                    <?= $dlqFilter !== '' ? 'No messages match filter.' : 'DLQ is empty.' ?>
                </div>
            <?php else: ?>
                <div class="rs-table-wrap" style="margin-top:12px">
                    <table class="rs-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User</th>
                                <th>Kind</th>
                                <th>Message / Payload</th>
                                <th>Failed</th>
                                <th>Error</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($dlqEntries as $e): ?>
                            <tr>
                                <td class="rs-mono rs-dim"><?= rs_h($e['id']) ?></td>
                                <td><?= rs_h($e['user']) ?></td>
                                <td><?= rs_h($e['kind']) ?></td>
                                <td>
                                    <div class="rs-mono" title="<?= rs_h($e['message']) ?>" style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?= rs_h($e['message']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div><?= rs_h(rs_age($e['failed_at'])) ?></div>
                                    <div class="rs-dim rs-mono">
                                        src: <?= rs_h($e['src_stream']) ?> / <?= rs_h($e['src_id']) ?>
                                    </div>
                                </td>
                                <td class="rs-error-cell"><?= rs_h($e['error']) ?></td>
                                <td>
                                    <form method="post" style="display:inline" onsubmit="return confirm('Replay this message?');">
                                        <input type="hidden" name="action" value="replay_one">
                                        <input type="hidden" name="id" value="<?= rs_h($e['id']) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <button type="submit" class="rs-btn rs-btn-small">↻ Replay</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (count($dlqEntries) >= RS_DLQ_ROW_LIMIT): ?>
                    <div class="rs-dim" style="margin-top:6px">
                        Showing first <?= RS_DLQ_ROW_LIMIT ?> entries<?= $dlqFilter !== '' ? ' (filtered)' : '' ?>.
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php /* 4. Consumers */ ?>
    <div class="rs-card">
        <h2>
            <span>Workers <span class="rs-dim">(Grouped by Consumer)</span></span>
            <?php if ($stats['consumers_dead'] > 0): ?>
                <form method="post"
                      onsubmit="return confirm('Delete <?= (int)$stats['consumers_dead'] ?> dead consumer(s)? Only consumers with pending=0 and idle > <?= RS_DEAD_IDLE_SECONDS ?>s will be removed.');">
                    <input type="hidden" name="action" value="kill_dead_consumers">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="rs-btn rs-btn-small rs-btn-danger">
                        ✖ Kill dead consumers (<?= (int)$stats['consumers_dead'] ?>)
                    </button>
                </form>
            <?php endif; ?>
        </h2>

        <?php if (empty($stats['consumers'])): ?>
            <div class="rs-dim">no consumers registered yet</div>
        <?php else: ?>
            <?php
            $groupedConsumers = [];
            foreach ($stats['consumers'] as $c) {
                $name = $c['name'];
                if (!isset($groupedConsumers[$name])) {
                    $groupedConsumers[$name] = [
                        'name'    => $name,
                        'hb_ttl'  => $c['hb_ttl'],
                        'streams' => [],
                        'total_pending' => 0,
                        'has_busy' => false,
                        'has_dead' => false,
                    ];
                }
                $groupedConsumers[$name]['streams'][] = $c;
                $groupedConsumers[$name]['total_pending'] += $c['pending'];
                if ($c['state'] === 'busy') $groupedConsumers[$name]['has_busy'] = true;
                if ($c['state'] === 'dead') $groupedConsumers[$name]['has_dead'] = true;
            }
            
            ksort($groupedConsumers);
            ?>

            <div class="rs-consumers-grouped">
                <?php foreach ($groupedConsumers as $worker): ?>
                    <?php 
                        $overallState = 'active';
                        $overallCls   = 'ok';
                        if ($worker['has_busy']) {
                            $overallState = 'busy';
                        } elseif ($worker['has_dead']) {
                            $overallState = 'dead';
                            $overallCls   = 'err';
                        } elseif ($worker['total_pending'] > 0) {
                            $overallState = 'processing';
                            $overallCls   = 'warn';
                        }
                    ?>
                    <details class="rs-details" data-worker-name="<?= rs_h($worker['name']) ?>">
                        <summary class="rs-summary">
                            <div class="rs-summary-content">
                                <span class="rs-mono rs-name" style="min-width: 200px;"><?= rs_h($worker['name']) ?></span>
                                <span class="rs-badge <?= $overallCls ?>"><?= rs_h($overallState) ?></span>
                                
                                <?php if ($worker['hb_ttl'] > 0): ?>
                                    <span class="rs-dim" style="font-size:12px;">HB: <?= (int)$worker['hb_ttl'] ?>s left</span>
                                <?php endif; ?>
                                
                                <span class="rs-dim" style="font-size:12px;">
                                    Total Pending: <b><?= (int)$worker['total_pending'] ?></b>
                                </span>
                                <span class="rs-dim" style="font-size:12px;">
                                    Streams: <b><?= count($worker['streams']) ?></b>
                                </span>
                            </div>
                        </summary>
                        
                        <div class="rs-details-inner">
                            <table class="rs-table">
                                <thead>
                                    <tr>
                                        <th>Stream</th><th>Pending</th>
                                        <th>Idle</th><th>State</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($worker['streams'] as $c): ?>
                                    <?php
                                        $idleSec = intdiv($c['idle_ms'], 1000);
                                        $idleCls = $idleSec < 30 ? 'ok' : ($idleSec < 300 ? 'warn' : 'neutral');

                                        [$stateText, $stateCls] = match ($c['state']) {
                                            'busy'    => ['busy',    'ok'],
                                            'active'  => ['active',  'ok'],
                                            'waiting' => ['waiting', 'neutral'],
                                            'stuck'   => ['stuck',   'err'],
                                            'dead'    => ['dead',    'err'],
                                            default   => [$c['state'], 'neutral'],
                                        };
                                    ?>
                                    <tr>
                                        <td class="rs-mono"><?= rs_h($c['stream']) ?></td>
                                        <td><?= rs_badge($c['pending'], 1, 10) ?></td>
                                        <td><span class="rs-badge <?= $idleCls ?>"><?= rs_h(rs_human_duration($idleSec)) ?></span></td>
                                        <td><span class="rs-badge <?= $stateCls ?>"><?= rs_h($stateText) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>

            <div class="rs-dim" style="margin-top:16px">
                <b>busy</b> — heartbeat is fresh and the worker is currently processing a heavy task.<br>
                <b>active</b> — heartbeat is fresh and the worker is alive.<br>
                <b>waiting</b> — heartbeat is fresh, but the worker has nothing to do right now.<br>
                <b>dead</b> — heartbeat expired, pending = 0, idle &gt; <?= RS_DEAD_IDLE_SECONDS ?>s; safe to remove.<br>
                <b>stuck</b> — heartbeat expired, but PEL still holds messages; XAUTOCLAIM should pick them up.
            </div>
        <?php endif; ?>
    </div>

    <?php /* 5. Workers */ ?>
    <div class="rs-card">
        <h2>
            <span>Workers <span class="rs-dim">(worker:hb:*)</span></span>
            <?php if ($stats['yield_total'] > 0): ?>
                <span class="rs-dim"
                      title="Uploads drained between heavy-task chunks via cooperative yield">
                    Yield drained:
                    <span class="rs-badge ok"><?= (int)$stats['yield_total'] ?></span>
                </span>
            <?php endif; ?>
        </h2>
        <?php if (empty($stats['workers'])): ?>
            <div><span class="rs-badge err">✖ 0 alive</span>
                <span class="rs-dim"> — no worker registered</span></div>
        <?php else: ?>
            <div style="margin-bottom:8px">
                <span class="rs-badge ok">✔ <?= count($stats['workers']) ?> alive</span>
            </div>
            <div class="rs-table-wrap">
                <table class="rs-table">
                    <thead>
                        <tr>
                            <th>Consumer</th>
                            <th>TTL</th>
                            <th>Last beat</th>
                            <th title="Uploads drained between heavy-task chunks (cooperative yield)">
                                Yield
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($stats['workers'] as $w): ?>
                        <tr>
                            <td class="rs-mono"><?= rs_h($w['consumer']) ?></td>
                            <td>
                                <?php if ($w['ttl'] < 0): ?>
                                    <span class="rs-badge neutral">no TTL</span>
                                <?php else: ?>
                                    <?= rs_badge($w['ttl'], 0, 99999, ' s') ?>
                                <?php endif; ?>
                            </td>
                            <td><?= $w['hb_at'] ? rs_h(rs_age($w['hb_at'])) : '<span class="rs-dim">?</span>' ?></td>
                            <td>
                                <?php if (($w['yield'] ?? 0) > 0): ?>
                                    <span class="rs-badge ok"><?= (int)$w['yield'] ?></span>
                                <?php else: ?>
                                    <span class="rs-dim">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="rs-dim" style="margin-top:6px">
                <b>Yield</b> — how many upload messages this worker drained
                between heavy-task chunks. Non-zero values mean cooperative
                yield is active; growing numbers confirm telemetry is not
                starving while a long delete/merge runs.
            </div>
        <?php endif; ?>
    </div>

    <?php /* 6. Heavy tasks */ ?>
    <div class="rs-card">
        <h2>Heavy tasks</h2>
        <div class="rs-grid">
            <div><span class="rs-lbl">Total hashes</span>
                <span><?= (int)$stats['tasks']['hashes'] ?></span>
                <span class="rs-dim">(ratel:task:*)</span></div>
            <div><span class="rs-lbl">User indexes</span>
                <span><?= (int)$stats['tasks']['user_indexes'] ?></span>
                <span class="rs-dim">(ratel:user_tasks:*)</span></div>
            <div><span class="rs-lbl">Attempt counters</span>
                <span><?= (int)$stats['attempts'] ?></span>
                <span class="rs-dim">(ratel:attempts:*)</span></div>
            <?php if (!empty($stats['tasks']['orphans'])): ?>
                <div><span class="rs-lbl">Orphan tasks</span>
                    <span class="rs-badge warn"><?= (int)$stats['tasks']['orphans'] ?></span>
                    <span class="rs-dim">owner not in DB</span></div>
            <?php endif; ?>
        </div>
        <?php if (!empty($stats['tasks']['by_status'])): ?>
            <div class="rs-table-wrap" style="margin-top:12px">
                <table class="rs-table">
                    <thead><tr><th>Status</th><th>Count</th></tr></thead>
                    <tbody>
                    <?php foreach ($stats['tasks']['by_status'] as $st => $cnt): ?>
                        <?php $cls = match ($st) {
                            'done'    => 'ok',
                            'running' => 'warn',
                            'failed'  => 'err',
                            default   => 'neutral',
                        }; ?>
                        <tr>
                            <td><span class="rs-badge <?= $cls ?>"><?= rs_h($st) ?></span></td>
                            <td><?= (int)$cnt ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php /* 7. Per-user statistics */ ?>
    <div class="rs-card">
        <h2>
            <span>Per-user statistics</span>
            <span class="rs-dim">
                <?= count($perUserWithActivity) ?> active / <?= (int)$perUserTotal ?> total
            </span>
        </h2>

        <?php if (empty($perUserShown)): ?>
            <div class="rs-dim">No per-user activity in Redis right now.</div>
        <?php else: ?>
            <div class="rs-table-wrap">
                <table class="rs-table">
                    <thead>
                        <tr>
                            <th>User</th><th>UID</th>
                            <th title="rate_limit_<user> — upload counter, TTL ≤ 1s">rate_limit</th>
                            <th title="new_session_<user> — flag, TTL 300s">new_session</th>
                            <th title="worker_user_<user> — cached user row in worker">worker_cache</th>
                            <th title="DLQ messages for this user">DLQ</th>
                            <th title="Heavy task hashes owned by this user (ratel:task:*)">Heavy</th>
                            <th title="Active task IDs in ratel:user_tasks:<uid>">Active tasks</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($perUserShown as $u): ?>
                        <tr>
                            <td>
                                <span class="rs-name"><?= rs_h($u['username']) ?></span>
                                <?php if ($u['uid'] === null): ?>
                                    <span class="rs-badge warn">no DB row</span>
                                <?php endif; ?>
                            </td>
                            <td class="rs-mono rs-dim"><?= $u['uid'] !== null ? (int)$u['uid'] : '—' ?></td>
                            <td>
                                <?php if ($u['rate_limit'] === null): ?><span class="rs-dim">—</span>
                                <?php else: ?>
                                    <span class="rs-badge <?= $u['rate_limit']['value'] > 100 ? 'err' : ($u['rate_limit']['value'] > 50 ? 'warn' : 'neutral') ?>">
                                        <?= (int)$u['rate_limit']['value'] ?>
                                    </span>
                                    <span class="rs-dim"> (ttl <?= (int)$u['rate_limit']['ttl'] ?>s)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['new_session_ttl'] === null): ?><span class="rs-dim">—</span>
                                <?php else: ?><span class="rs-badge warn"><?= (int)$u['new_session_ttl'] ?>s left</span><?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['worker_cache_ttl'] === null): ?><span class="rs-dim">—</span>
                                <?php else: ?><span class="rs-badge neutral"><?= (int)$u['worker_cache_ttl'] ?>s left</span><?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['dlq_count'] === 0): ?><span class="rs-dim">—</span>
                                <?php else: ?>
                                    <span class="rs-badge err"><?= (int)$u['dlq_count'] ?></span>
                                    <?php if ($u['dlq_last_ts']): ?>
                                        <div class="rs-dim">last <?= rs_h(rs_age((int)$u['dlq_last_ts'])) ?></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['heavy_total'] === 0): ?><span class="rs-dim">—</span>
                                <?php else: ?>
                                    <span class="rs-badge neutral"><?= (int)$u['heavy_total'] ?></span>
                                    <div class="rs-statuses">
                                        <?php foreach ($u['heavy_by_status'] as $st => $cnt): ?>
                                            <?php $cls = match ($st) {
                                                'done'    => 'ok',
                                                'running' => 'warn',
                                                'failed'  => 'err',
                                                default   => 'neutral',
                                            }; ?>
                                            <span class="rs-badge <?= $cls ?>" style="font-size:10px">
                                                <?= rs_h($st) ?>:<?= (int)$cnt ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['user_tasks_active'] === 0): ?><span class="rs-dim">—</span>
                                <?php else: ?><span class="rs-badge warn"><?= (int)$u['user_tasks_active'] ?></span><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($perUserCapped): ?>
                <div class="rs-dim" style="margin-top:6px">
                    Showing top <?= RS_PER_USER_ROW_LIMIT ?> of <?= count($perUserWithActivity) ?> active users.
                </div>
            <?php endif; ?>

            <div class="rs-dim" style="margin-top:8px">
                <b>Fresh columns</b> reflect ephemeral Redis keys (with TTL).
                <b>Historical columns</b> aggregate over DLQ entries and heavy-task hashes.
                Users with no activity anywhere are not shown.
            </div>
        <?php endif; ?>
    </div>

    <?php endif; ?>

</div>

<script>
(function () {
    const ms  = 10000;
    const cb  = document.getElementById('autoRefresh');
    if (!cb) return;
    const KEY = 'rs_auto_refresh';
    let timer = null;

    function stop()  { if (timer) { clearTimeout(timer); timer = null; } }
    function start() {
        stop();
        if (!cb.checked) return;
        timer = setTimeout(() => location.reload(), ms);
    }

    cb.checked = localStorage.getItem(KEY) === '1';
    if (new URLSearchParams(location.search).has('redis_key') || new URLSearchParams(location.search).has('redis_browse') || new URLSearchParams(location.search).has('redis_memory')) {
        cb.checked = false; // Inspection results should not reload underneath the admin.
    }
    cb.addEventListener('change', () => {
        localStorage.setItem(KEY, cb.checked ? '1' : '0');
        start();
    });
    window.addEventListener('beforeunload', stop);
    start();
})();

(function () {
    const sel = document.getElementById('themeSelect');
    if (!sel) return;

    const KEY = 'rs_theme';

    let stored = 'auto';
    try { stored = localStorage.getItem(KEY) || 'auto'; } catch (e) {}
    sel.value = stored;

    function apply(choice) {
        let resolved = choice;
        if (choice !== 'light' && choice !== 'dark') {
            resolved = (window.matchMedia
                && window.matchMedia('(prefers-color-scheme: dark)').matches)
                ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-theme', resolved);
    }

    sel.addEventListener('change', () => {
        const choice = sel.value;
        try { localStorage.setItem(KEY, choice); } catch (e) {}
        apply(choice);
    });

    if (window.matchMedia) {
        window.matchMedia('(prefers-color-scheme: dark)')
            .addEventListener('change', () => {
                if (sel.value === 'auto') apply('auto');
            });
    }
})();

(function () {
    const url = new URL(window.location.href);
    if (url.searchParams.has('msg') || url.searchParams.has('ok')) {
        url.searchParams.delete('msg');
        url.searchParams.delete('ok');
        history.replaceState(null, '', url.pathname + (url.search || '') + url.hash);
    }
})();

(function () {
    const toast = document.querySelector('.rs-toast');
    if (!toast) return;

    const HIDE_AFTER = 5000;
    const FADE_MS    = 300;

    const t = setTimeout(() => {
        toast.style.transition = `opacity ${FADE_MS}ms ease, transform ${FADE_MS}ms ease`;
        toast.style.opacity    = '0';
        toast.style.transform  = 'translateY(-8px)';
        setTimeout(() => toast.remove(), FADE_MS);
    }, HIDE_AFTER);

    toast.addEventListener('click', () => {
        clearTimeout(t);
        toast.remove();
    });
})();

(function () {
    const STORAGE_PREFIX = 'rs_worker_open_';
    const detailsElements = document.querySelectorAll('details.rs-details[data-worker-name]');

    detailsElements.forEach(details => {
        const workerName = details.getAttribute('data-worker-name');
        if (!workerName) return;

        const storageKey = STORAGE_PREFIX + workerName;

        // Восстанавливаем состояние при загрузке страницы
        try {
            if (sessionStorage.getItem(storageKey) === '1') {
                details.open = true;
            }
        } catch (e) {}

        // Сохраняем состояние при клике (открытии/закрытии)
        details.addEventListener('toggle', () => {
            try {
                sessionStorage.setItem(storageKey, details.open ? '1' : '0');
            } catch (e) {}
        });
    });
})();
</script>

</body>
</html>