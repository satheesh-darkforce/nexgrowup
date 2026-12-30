<?php
/* Live prices. Used when 'live_feed' in config.php is 'yahoo' and there is no storage/market.json.
   Visitors never reach the source: the server fetches once, saves to storage/live.json and everyone reads that copy.
   The source is Yahoo Finance's public endpoint. It is unofficial and not licensed for redistribution, see README.md. */
const LIVE_INDICES = [['NIFTY','Nifty 50','^NSEI'],['BANKNIFTY','Bank Nifty','^NSEBANK'],['SENSEX','Sensex','^BSESN'],['NIFTYIT','Nifty IT','^CNXIT'],['MIDCAP50','Nifty Midcap 50','^NSEMDCP50'],['FINNIFTY','Nifty Financial','NIFTY_FIN_SERVICE.NS']];
/* chart ranges: source range, candle size */
const LIVE_RANGES = ['1D' => ['1d','5m'], '5D' => ['5d','15m'], '1M' => ['1mo','60m'], '1Y' => ['1y','1d'], '5Y' => ['5y','1wk']];

function live_on(): bool { return (cfg()['live_feed'] ?? '') === 'yahoo' && !is_file(__DIR__ . '/../storage/market.json'); }
function live_file(string $n): string { return __DIR__ . "/../storage/$n.json"; }
function live_read(string $n): array { $f = live_file($n); return is_file($f) ? (json_decode((string) @file_get_contents($f), true) ?: []) : []; }
function live_write(string $n, array $d): void { $f = live_file($n); $t = $f . '.' . getmypid() . '.tmp'; $j = json_encode($d); if (@file_put_contents($t, $j) === false || !@rename($t, $f)) { @file_put_contents($f, $j, LOCK_EX); @unlink($t); } }
/** Weekday 9:00 to 15:45 IST. Only decides how often to ask; the open or closed label comes from the source. */
function live_hours(): bool { $h = (int) date('Gi'); return date('N') < 6 && $h >= 900 && $h <= 1545; }
/** symbol => source symbol */
function live_map(): array { static $m; if (!$m) { foreach (LIVE_INDICES as $x) $m[$x[0]] = $x[2]; foreach (stock_list() as $x) $m[$x[0]] = $x[0] . '.NS'; } return $m; }
function live_get(array $paths): array {
  $mh = curl_multi_init(); curl_multi_setopt($mh, CURLMOPT_MAX_HOST_CONNECTIONS, 8); $hs = $out = [];
  foreach ($paths as $k => $p) { $c = curl_init('https://query1.finance.yahoo.com/' . $p); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 9, CURLOPT_ENCODING => '', CURLOPT_USERAGENT => 'Mozilla/5.0']); curl_multi_add_handle($mh, $c); $hs[$k] = $c; }
  do { $st = curl_multi_exec($mh, $run); if ($run) curl_multi_select($mh, .5); } while ($run && $st === CURLM_OK);
  foreach ($hs as $k => $c) { $j = curl_getinfo($c, CURLINFO_HTTP_CODE) === 200 ? json_decode((string) curl_multi_getcontent($c), true) : null; if ($j) $out[$k] = $j; curl_multi_remove_handle($mh, $c); }
  return $out;
}
/** Source chart to [[open, high, low, close, volume, time], ...], skipping gaps. */
function live_candles(array $r, int $dp = 2): array {
  $q = $r['indicators']['quote'][0] ?? []; $o = [];
  foreach ($r['timestamp'] ?? [] as $i => $t) { if (!isset($q['open'][$i], $q['high'][$i], $q['low'][$i], $q['close'][$i])) continue; $o[] = [round($q['open'][$i], $dp), round($q['high'][$i], $dp), round($q['low'][$i], $dp), round($q['close'][$i], $dp), (int) ($q['volume'][$i] ?? 0), $t]; }
  return $o;
}
/** Current data, refreshed when the saved copy is older than $max seconds. On failure the last good copy is kept with its own time. */
function live_data(int $max): array {
  $d = live_read('live'); $fresh = fn($d) => $d && time() - max($d['at'], $d['tried'] ?? 0) < $max;
  if ($fresh($d)) return $d;
  $lk = @fopen(__DIR__ . '/../storage/live.lock', 'c'); if (!$lk) return $d;
  if (!flock($lk, $d ? LOCK_EX | LOCK_NB : LOCK_EX)) return $d; // someone else is already refreshing
  $d = live_read('live'); if ($fresh($d)) return $d;
  if (!$d && time() - (int) @filemtime(__DIR__ . '/../storage/live.fail') < 60) return [];
  $map = live_map(); $rev = array_flip($map); $Q = $d['q'] ?? []; $K = $d['k'] ?? []; $got = 0; $old = array_map(fn($x) => $x['t'], $Q);
  $u = []; foreach (array_chunk($map, 20) as $c) $u[] = 'v7/finance/spark?symbols=' . implode(',', array_map('rawurlencode', $c)) . '&range=1d&interval=5m';
  foreach (live_get($u) as $j) foreach ($j['spark']['result'] ?? [] as $r) {
    $x = $r['response'][0] ?? null; $m = $x['meta'] ?? []; $s = $rev[$r['symbol']] ?? null; $pv = $m['previousClose'] ?? 0; if (!$s || !$pv || empty($m['regularMarketPrice'])) continue;
    $p = $m['regularMarketPrice']; $g = $m['currentTradingPeriod']['regular'] ?? []; $got++;
    $Q[$s] = ['p' => round($p, 2), 'pv' => round($pv, 2), 'c' => round(($p / $pv - 1) * 100, 2), 'h' => round($m['regularMarketDayHigh'] ?? $p, 2), 'l' => round($m['regularMarketDayLow'] ?? $p, 2), 'v' => (int) ($m['regularMarketVolume'] ?? 0), 'yh' => round($m['fiftyTwoWeekHigh'] ?? $p, 2), 'yl' => round($m['fiftyTwoWeekLow'] ?? $p, 2), 't' => (int) $m['regularMarketTime'], 'a' => $g['start'] ?? 0, 'b' => $g['end'] ?? 0,
      'i' => array_values(array_map(fn($v) => round($v, 2), array_filter($x['indicators']['quote'][0]['close'] ?? [], 'is_numeric')))];
  }
  if (!$got) { if ($d) { $d['tried'] = time(); live_write('live', $d); } else @touch(__DIR__ . '/../storage/live.fail'); return $d; }
  /* daily candles change slowly: every 30 minutes in market hours, else every 6 hours, and always when a new session starts */
  $day = fn($t) => date('Y-m-d', $t); $need = [];
  foreach ($map as $s => $y) { $e = $K[$s] ?? null; if (!$e || time() - $e['at'] > (live_hours() ? 1800 : 21600) || (isset($Q[$s]) && $day(end($e['k'])[5]) !== $day($Q[$s]['t']) && time() - $e['at'] > 300)) $need[$s] = 'v8/finance/chart/' . rawurlencode($y) . '?range=6mo&interval=1d'; }
  if ($need) foreach (live_get($need) as $s => $j) { $k = live_candles($j['chart']['result'][0] ?? []); if (count($k) >= 60) $K[$s] = ['at' => time(), 'k' => array_slice($k, -90)]; }
  $d = ['at' => time(), 'q' => $Q, 'k' => $K]; live_write('live', $d); return $d;
}
function live_market(int $max): ?array {
  $d = live_data($max); if (!$d) return null;
  $mk = function ($s, $n) use ($d) { $q = $d['q'][$s] ?? null; $k = $d['k'][$s]['k'] ?? null; if (!$q || !$k) return null;
    /* put the latest price into today's candle */
    $l = &$k[count($k) - 1]; if (date('Y-m-d', $l[5]) === date('Y-m-d', $q['t'])) { $l[1] = max($l[1], $q['h']); $l[2] = min($l[2], $q['l']); $l[3] = $q['p']; if ($q['v']) $l[4] = $q['v']; } elseif ($q['t'] > $l[5]) { unset($l); $k[] = [$q['i'][0] ?? $q['pv'], $q['h'], $q['l'], $q['p'], $q['v'], $q['t']]; $k = array_slice($k, -90); }
    return ['s' => $s, 'n' => $n] + $q + ['k' => $k]; };
  $ix = array_values(array_filter(array_map(fn($x) => $mk($x[0], $x[1]), LIVE_INDICES)));
  $st = []; foreach (stock_list() as $x) if ($r = $mk($x[0], $x[1])) $st[] = $r + ['sec' => $x[2], 'w' => $x[3]];
  if (!$ix || !$st) return null;
  $t = max(array_column($ix, 't')); $n = time(); $open = $n >= $ix[0]['a'] && $n < $ix[0]['b'];
  $when = date(date('Y-m-d', $t) === date('Y-m-d') ? 'g:i A' : 'j M, g:i A', $t);
  $state = !$open ? 'closed' : ($n - $t < 300 ? 'live' : 'delayed');
  return ['sample' => false, 'state' => $state, 'asof' => $when, 'label' => ['closed' => 'Market closed, prices from ', 'live' => 'Live, ', 'delayed' => 'Delayed, last price '][$state] . $when, 'stocks' => $st, 'indices' => $ix];
}
/** GET api/market: what the pages poll. */
function api_market(): array {
  $m = market(live_hours() ? 30 : 900); $q = [];
  foreach (['indices','stocks'] as $g) foreach ($m[$g] as $x) { $r = array_intersect_key($x, array_flip(['p','pv','c','h','l','v','yh','yl'])); if ($g === 'indices') $r += ['n' => $x['n'], 'i' => $x['i'] ?? array_slice(array_column($x['k'], 3), -40)]; $r['o'] = end($x['k'])[0]; $q[$x['s']] = $r; }
  return ['sample' => $m['sample'], 'state' => $m['state'] ?? 'closed', 'label' => $m['label'], 'asof' => $m['asof'] ?? '', 'every' => !live_on() ? 0 : (live_hours() ? 30 : 300), 'q' => $q];
}
/** GET api/candles?s=NIFTY&r=1D */
function api_candles(string $s, string $r): ?array {
  if (!live_on() || !isset(live_map()[$s], LIVE_RANGES[$r])) return null;
  $f = 'live-' . substr(md5("$s|$r"), 0, 12); $d = live_read($f); [$rg, $iv] = LIVE_RANGES[$r]; $ttl = live_hours() ? (in_array($r, ['1D','5D']) ? 60 : 600) : 3600;
  if ($d && time() - $d['at'] < $ttl) return $d;
  $j = live_get(['v8/finance/chart/' . rawurlencode(live_map()[$s]) . "?range=$rg&interval=$iv"]); $x = $j[0]['chart']['result'][0] ?? [];
  $k = live_candles($x); if (!str_ends_with($iv, 'd') && $iv !== '1wk') $k = array_values(array_filter($k, fn($c) => date('Gi', $c[5]) < 1530));
  if (count($k) < 2) return $d ?: null;
  $d = ['at' => time(), 'k' => $k]; live_write($f, $d); return $d;
}
function json_out(?array $d): never { http_response_code($d ? 200 : 404); header('Content-Type: application/json'); header('Cache-Control: no-store'); exit(json_encode($d ?? ['error' => 'No data'])); }
