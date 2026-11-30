#!/usr/bin/env python3
"""RedBox Telemetry /api/stream exporter for Prometheus."""

import argparse
import logging
import math
import re
import threading
import time
from collections import Counter, defaultdict
from dataclasses import dataclass
from typing import Optional

import requests
from prometheus_client import REGISTRY, start_http_server
from prometheus_client.core import CounterMetricFamily, GaugeMetricFamily

LOG = logging.getLogger('redbox_exporter')
DEFAULT_MAX_AGE = 30.0
DEFAULT_CONNECT_TIMEOUT = 3.0
DEFAULT_READ_TIMEOUT = 5.0
MAX_FUTURE_SKEW = 5.0
LABELS = ['description', 'unit', 'pid']
ERROR_REASONS = ('http', 'network', 'json', 'api', 'schema', 'internal')


def sanitize_metric_name(name):
    """Keep legacy ASCII names; produce valid Prometheus metric names."""
    return re.sub(r'_+', '_', re.sub(r'[^a-z0-9_]', '_', name.lower())).strip('_')


@dataclass(frozen=True)
class Sample:
    pid: str
    description: str
    unit: str
    timestamp: float
    value: Optional[float]
    status: Optional[str] = None

    @property
    def name(self):
        return 'api_' + (sanitize_metric_name(self.description) or
                         sanitize_metric_name(self.pid) or 'pid')

    @property
    def labels(self):
        return [self.description, self.unit, self.pid]


def decode_value(pid, value, unit):
    """Return (numeric value, unit, status), without guessing lost raw values."""
    if value is None:
        return None, unit, None
    if isinstance(value, bool) or not isinstance(value, (str, int, float)):
        raise ValueError('unsupported value type')
    if isinstance(value, str):
        value = value.strip()
        if pid == 'k2122' and value in ('OFF', 'ON', 'MAX'):
            # MAX means raw value >= 95, not necessarily 95 or 100.
            return {'OFF': 0.0, 'ON': 1.0, 'MAX': None}[value], unit, value
        if pid == 'k2124' and value == 'N/A':
            # 255 is a protocol sentinel, not an actual gear.
            return None, unit, value
        if pid == 'k21fa' and value == 'OK':
            return 0.0, unit, value
        if pid == 'k1f':
            match = re.fullmatch(r'(\d+):([0-5]\d):([0-5]\d)', value)
            if match:
                h, m, s = map(int, match.groups())
                return float(h * 3600 + m * 60 + s), 's', None
    numeric = float(value)
    if not math.isfinite(numeric):
        raise ValueError('non-finite value')
    return numeric, 's' if pid == 'k1f' else unit, None


def parse_sample(item, now):
    if not isinstance(item, dict):
        raise ValueError('PID entry is not an object')
    pid, description, unit = item['id'], item['description'], item['unit']
    if not isinstance(pid, str) or not pid.strip():
        raise ValueError('invalid PID')
    if not isinstance(description, str) or not description.strip():
        raise ValueError('invalid description')
    if unit is None:
        unit = ''
    if not isinstance(unit, str):
        raise ValueError('invalid unit')
    raw_time = item['time']
    if isinstance(raw_time, bool) or not isinstance(raw_time, (str, int, float)):
        raise ValueError('invalid timestamp')
    timestamp = float(raw_time) / 1000.0
    if not math.isfinite(timestamp) or timestamp <= 0 or timestamp > now + MAX_FUTURE_SKEW:
        raise ValueError('invalid or future timestamp')
    value, unit, status = decode_value(pid, item['value'], unit)
    return Sample(pid, description, unit, timestamp, value, status)


class ApiCollector:
    """Publish one immutable snapshot; enforce freshness on every scrape."""

    def __init__(self, max_age=DEFAULT_MAX_AGE, clock=time.time):
        self.max_age = max_age
        self.clock = clock
        self.lock = threading.Lock()
        self.samples = ()
        self.up = 0
        self.last_success = 0.0
        self.duration = 0.0
        self.received = 0
        self.invalid = 0
        self.errors = Counter()
        self.conversion_errors = 0
        self.polls = 0
        self.last_summary = None

    def describe(self):
        # Dynamic PID metric names are not known at registration time.
        return []

    def fail(self, reason, duration, detail=''):
        with self.lock:
            previous = self.last_summary
            self.samples = ()
            self.up = 0
            self.received = self.invalid = 0
            self.duration = duration
            self.errors[reason] += 1
            self.polls += 1
            self.last_summary = ('error', reason, detail)
        if previous != ('error', reason, detail):
            LOG.warning('API poll failed: %s %s', reason, detail)

    def update(self, data, duration):
        now = self.clock()
        samples = []
        invalid = 0
        invalid_ids = []
        # A duplicated PID is ambiguous: omit all copies, not just the later one.
        counts = Counter(item.get('id') for item in data
                         if isinstance(item, dict) and isinstance(item.get('id'), str))
        for item in data:
            try:
                if isinstance(item, dict) and isinstance(item.get('id'), str) and counts[item['id']] > 1:
                    raise ValueError('duplicate PID')
                samples.append(parse_sample(item, now))
            except (KeyError, TypeError, ValueError, OverflowError):
                invalid += 1
                if len(invalid_ids) < 10:
                    pid = item.get('id') if isinstance(item, dict) else None
                    invalid_ids.append(repr(pid)[:80] if isinstance(pid, str) else '<invalid PID>')
        summary = ('ok', len(data), invalid)
        with self.lock:
            previous = self.last_summary
            self.samples = tuple(samples)
            self.up = 1  # Valid API list, even if some individual entries are invalid.
            self.last_success = now
            self.duration = duration
            self.received = len(data)
            self.invalid = invalid
            self.conversion_errors += invalid
            self.polls += 1
            self.last_summary = summary
        if summary != previous:
            LOG.info('API poll OK: received=%d valid=%d invalid=%d', len(data), len(samples), invalid)
            if invalid:
                LOG.warning('Invalid/duplicate PID entries omitted: %s', ', '.join(invalid_ids))

    def collect(self):
        with self.lock:
            samples, up, last_success = self.samples, self.up, self.last_success
            duration, received, invalid = self.duration, self.received, self.invalid
            errors, conversion_errors, polls = dict(self.errors), self.conversion_errors, self.polls
        now = self.clock()
        families = defaultdict(list)
        statuses = []
        stale = missing = status_only = exported = 0
        for sample in samples:
            age = now - sample.timestamp
            if age > self.max_age or age < -MAX_FUTURE_SKEW:
                stale += 1
                continue
            if sample.status is not None:
                statuses.append(sample)
            if sample.value is None:
                if sample.status is None:
                    missing += 1
                else:
                    status_only += 1
                continue
            families[sample.name].append(sample)
            exported += 1
        for name, entries in sorted(families.items()):
            family = GaugeMetricFamily(name, 'RedBox Telemetry PID value', labels=LABELS)
            for sample in entries:
                family.add_metric(sample.labels, sample.value)
            yield family
        status_family = GaugeMetricFamily('redbox_api_pid_status', 'Current textual PID status (1 = active)',
                                          labels=LABELS + ['status'])
        for sample in statuses:
            status_family.add_metric(sample.labels + [sample.status], 1)
        yield status_family
        for name, help_text, value in (
            ('up', 'Last API poll succeeded (1 = yes)', up),
            ('last_success_timestamp_seconds', 'Unix time of last successful API list response', last_success),
            ('request_duration_seconds', 'Duration of last API request', duration),
            ('metrics_received', 'PID entries in the latest successful snapshot (0 on failure)', received),
            ('metrics_exported', 'Fresh numeric PID series exposed at scrape time', exported),
            ('metrics_missing', 'Fresh PID entries with null values', missing),
            ('metrics_stale', 'PID entries outside the allowed age at scrape time', stale),
            ('metrics_invalid', 'Malformed or duplicate entries in the latest snapshot', invalid),
            ('metrics_status_only', 'Fresh PID entries with text status but no exact numeric value', status_only),
            ('metrics_status', 'Fresh PID status series exposed at scrape time', len(statuses)),
        ):
            yield GaugeMetricFamily('redbox_api_' + name, help_text, value=value)
        error_family = CounterMetricFamily('redbox_api_errors', 'Failed API polls by reason', labels=['reason'])
        for reason in ERROR_REASONS:
            error_family.add_metric([reason], errors.get(reason, 0))
        yield error_family
        yield CounterMetricFamily('redbox_api_conversion_errors', 'Invalid or duplicate PID entries since start', value=conversion_errors)
        yield CounterMetricFamily('redbox_api_polls', 'API poll attempts completed since start', value=polls)


def fetch_data(collector, api_host, bearer_token, connect_timeout=DEFAULT_CONNECT_TIMEOUT,
               read_timeout=DEFAULT_READ_TIMEOUT, http=requests):
    start = time.monotonic()
    elapsed = lambda: time.monotonic() - start
    try:
        response = http.get(api_host.rstrip('/') + '/api/stream',
                            headers={'Authorization': 'Bearer ' + bearer_token,
                                     'Accept': 'application/json'},
                            timeout=(connect_timeout, read_timeout))
        response.raise_for_status()
    except requests.exceptions.HTTPError as exc:
        code = exc.response.status_code if exc.response is not None else 'unknown'
        collector.fail('http', elapsed(), str(code))
        return
    except requests.exceptions.RequestException as exc:
        collector.fail('network', elapsed(), type(exc).__name__)
        return
    duration = elapsed()
    try:
        data = response.json()
    except ValueError:
        collector.fail('json', duration)
        return
    if isinstance(data, dict) and 'error' in data:
        # Do not log arbitrary response content (it could contain secrets).
        error = data['error']
        detail = error if isinstance(error, str) and error in (
            'No data available', 'Select PIDs to show in Functions', 'Access denied',
            'Server under maintenance', 'Too many requests', 'User settings not found') else ''
        collector.fail('api', duration, detail)
        return
    if not isinstance(data, list):
        collector.fail('schema', duration, 'expected a JSON array')
        return
    collector.update(data, duration)


def positive_number(value):
    try:
        number = float(value)
    except (TypeError, ValueError):
        raise argparse.ArgumentTypeError('expected a positive number')
    if not math.isfinite(number) or number <= 0:
        raise argparse.ArgumentTypeError('expected a positive finite number')
    return number


def run(host, token, port, interval, max_age, connect_timeout, read_timeout):
    logging.basicConfig(level=logging.INFO, format='%(asctime)s %(levelname)s %(message)s')
    collector = ApiCollector(max_age)
    REGISTRY.register(collector)
    start_http_server(port)
    LOG.info('RedBox exporter started: port=%d interval=%gs max_age=%gs', port, interval, max_age)
    if interval > max_age:
        LOG.warning('Polling interval exceeds max age; gaps between polls are expected')
    with requests.Session() as session:
        while True:
            started = time.monotonic()
            try:
                fetch_data(collector, host, token, connect_timeout, read_timeout, session)
            except Exception:
                # Unexpected faults must also clear the old snapshot, but not kill polling.
                collector.fail('internal', time.monotonic() - started)
                LOG.error('Unexpected polling error; snapshot cleared')
            time.sleep(max(0.0, interval - (time.monotonic() - started)))


def parse_args():
    parser = argparse.ArgumentParser(description='RedBox Telemetry API exporter for Prometheus')
    parser.add_argument('--host', required=True, help='API host URL')
    parser.add_argument('--token', required=True, help='User token for authentication')
    parser.add_argument('--port', type=int, default=7979, help='Metrics HTTP port (default: 7979)')
    parser.add_argument('--interval', type=positive_number, default=15, help='Polling interval in seconds (default: 15)')
    parser.add_argument('--max-age', type=positive_number, default=DEFAULT_MAX_AGE, help='Maximum source age in seconds (default: 30)')
    parser.add_argument('--connect-timeout', type=positive_number, default=DEFAULT_CONNECT_TIMEOUT)
    parser.add_argument('--read-timeout', type=positive_number, default=DEFAULT_READ_TIMEOUT)
    args = parser.parse_args()
    if not 1 <= args.port <= 65535 or not args.host.strip() or not args.token.strip():
        parser.error('valid port, host and token are required')
    return args


if __name__ == '__main__':
    args = parse_args()
    run(args.host, args.token, args.port, args.interval, args.max_age,
        args.connect_timeout, args.read_timeout)
