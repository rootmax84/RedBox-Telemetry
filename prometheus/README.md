# RedBox Telemetry Prometheus exporter

Both standalone and Docker versions use `GET /api/stream` with Bearer authentication.
The existing `api_<sanitized_description>` metric names and `description` / `unit`
labels are retained for ordinary ASCII descriptions. Each series now also includes
`pid`, so distinct PIDs never overwrite one another. Prometheus will create new
series for the new label set; existing historical samples are not migrated.
Queries filtering only by metric name or existing labels continue to work, but
joins, aggregations and panels expecting a single series may need adjustment.

## Configuration

Standalone: `python api_exporter.py --host https://example.com --token TOKEN`

| Setting | CLI | Docker environment | Default |
|---|---|---|---|
| API base URL | `--host` | `API_HOST` | required |
| Bearer token | `--token` | `BEARER_TOKEN` | required |
| Port | `--port` | fixed | 7979 |
| Poll interval (s) | `--interval` | `POLL_INTERVAL` | 15 in CLI and supplied compose file |
| Maximum source age (s) | `--max-age` | `MAX_TIME_DIFF` | 30 |
| Connect timeout (s) | `--connect-timeout` | `CONNECT_TIMEOUT` | 3 |
| Read timeout (s) | `--read-timeout` | `READ_TIMEOUT` | 5 |

The previous age limit of 10 seconds can be restored via configuration. The
Docker scrape interval and polling interval remain 15 seconds. Set shorter
intervals together if faster monitoring is required. HTTP timeouts are requests
connect/read timeouts, not an absolute end-to-end deadline. Source freshness is
checked independently at every scrape, even while the HTTP request is blocked.
System clocks should be synchronized; timestamps over 5 seconds in the future
are rejected.

## Values and freshness

- Null, invalid, stale, and omitted PIDs have no numeric series in the current
  scrape; a failed poll clears the snapshot. No synthetic zero is published.
- Numeric values including negative values and zero are preserved.
- `k1f` (engine runtime): `HH:MM:SS` becomes seconds, with `unit="s"`.
- `k2122` (fan): OFF -> 0, ON -> 1; MAX is exposed only as a textual status
  because the API collapses all raw values >= 95 into MAX.
- `k21fa` (rollback): OK -> 0. `k2124` (gear): N/A is status-only, not gear 255.
- Known textual states are exposed as `redbox_api_pid_status{pid="...",description="...",unit="...",status="..."} 1`.
  This is a current-state series, not an event counter. Old states disappear.
- Other unsupported values and duplicate PID entries are omitted and counted.
- The API itself returns only enabled Stream PIDs from the last log record;
  the exporter cannot recover a PID value absent from that record or infer the
  original value of a lossy text conversion. The PHP API is unchanged.

## Diagnostics / PromQL

- `redbox_api_up` — 1 if latest poll returned a JSON list, 0 on failure; a
  successful list may still contain invalid, null or stale values.
- `time() - redbox_api_last_success_timestamp_seconds` — seconds since last
  successful list response; timestamp is 0 until the first success.
- `redbox_api_metrics_received`, `redbox_api_metrics_exported`,
  `redbox_api_metrics_missing`, `redbox_api_metrics_stale`,
  `redbox_api_metrics_invalid`, `redbox_api_metrics_status_only` — snapshot
  counts. Received equals exported + missing + stale + invalid + status_only.
- `redbox_api_metrics_status` — number of active text states (may overlap
  numeric series); `redbox_api_pid_status{pid="k2122",status="MAX"}` is a
  sample query. Grafana should display missing samples as gaps, not zeros.
- `redbox_api_errors_total{reason="..."}`, `redbox_api_conversion_errors_total`,
  `redbox_api_polls_total`, `redbox_api_request_duration_seconds` — poll health.
- `up{job="api-exporter"}` measures Prometheus scrape availability, not API health.
