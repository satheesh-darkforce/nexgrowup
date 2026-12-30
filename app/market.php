<?php
/* Market data source.
   If storage/market.json exists (written by your licensed data vendor's job) it is used.
   Next, live prices from app/live.php if 'live_feed' is set in config.php.
   Otherwise clearly labelled sample numbers are generated. Format is described in README.md. */
/* symbol, name, sector, approximate index weight, sample price */
function stock_list(): array { return [['RELIANCE','Reliance Industries','Energy',9,1510],['HDFCBANK','HDFC Bank','Financials',12,990],['ICICIBANK','ICICI Bank','Financials',8,1420],['INFY','Infosys','IT',6,1480],['TCS','Tata Consultancy','IT',4,3050],['BHARTIARTL','Bharti Airtel','Telecom',5,2010],['ITC','ITC','Consumer',4,410],['LT','Larsen & Toubro','Industrials',4,3950],['SBIN','State Bank of India','Financials',3.4,960],['AXISBANK','Axis Bank','Financials',3,1240],['KOTAKBANK','Kotak Mahindra Bank','Financials',2.6,2110],['HINDUNILVR','Hindustan Unilever','Consumer',2.2,2420],['BAJFINANCE','Bajaj Finance','Financials',2.3,1010],['M&M','Mahindra & Mahindra','Auto',2.6,3620],['MARUTI','Maruti Suzuki','Auto',1.8,15600],['NTPC','NTPC','Energy',1.6,335],['TITAN','Titan','Consumer',1.4,3820],['SUNPHARMA','Sun Pharma','Healthcare',1.7,1690],['TATASTEEL','Tata Steel','Metals',1.3,176],['HINDALCO','Hindalco','Metals',1,815],['CIPLA','Cipla','Healthcare',.8,1530],['HCLTECH','HCL Technologies','IT',1.5,1600],['POWERGRID','Power Grid','Energy',1.2,282],['ULTRACEMCO','UltraTech Cement','Industrials',1.2,11900]]; }
function market(int $max = 0): array {
  static $m; if ($m) return $m;
  $f = __DIR__ . '/../storage/market.json';
  if (is_file($f) && ($j = json_decode(file_get_contents($f), true)) && isset($j['stocks'])) return $m = $j + ['sample' => false, 'state' => 'delayed', 'label' => 'Delayed data' . (empty($j['asof']) ? '' : ', ' . $j['asof'])];
  if (live_on() && ($l = live_market($max ?: (live_hours() ? 120 : 3600)))) return $m = $l;
  mt_srand(4207); $r = fn() => mt_rand() / mt_getrandmax();
  $S = stock_list();
  $mk = function ($n, $px, $vol) use ($r) { $c = []; $p = $px * (.86 + $r() * .2); $dr = ($r() - .42) * .004;
    for ($i = 0; $i < $n; $i++) { $o = $p; $p = max(1, $p * (1 + $dr + ($r() - .5) * $vol)); if ($i === $n - 1 && $r() > .55) $p *= 1 + $r() * .025;
      $c[] = [round($o, 1), round(max($o, $p) * (1 + $r() * $vol / 4), 1), round(min($o, $p) * (1 - $r() * $vol / 4), 1), round($p, 1), (int) (1e6 * (.5 + $r()) * ($i === $n - 1 ? 1 + 2 * $r() : 1))]; }
    $f = $px / $p; foreach ($c as &$k) for ($j = 0; $j < 4; $j++) $k[$j] = round($k[$j] * $f, 1); return $c; };
  $st = []; foreach ($S as $x) { $c = $mk(90, $x[4], .026); $l = $c[89][3]; $st[] = ['s'=>$x[0],'n'=>$x[1],'sec'=>$x[2],'w'=>$x[3],'p'=>$l,'c'=>round(($l / $c[88][3] - 1) * 100, 2),'k'=>$c]; }
  $ix = []; foreach ([['NIFTY','Nifty 50',25900],['BANKNIFTY','Bank Nifty',59000],['SENSEX','Sensex',84500],['NIFTYIT','Nifty IT',38200],['MIDCAP','Nifty Midcap 100',60400]] as $x) { $c = $mk(90, $x[2], .011); $l = $c[89][3]; $ix[] = ['s'=>$x[0],'n'=>$x[1],'p'=>$l,'c'=>round(($l / $c[88][3] - 1) * 100, 2),'k'=>$c]; }
  mt_srand();
  return $m = ['sample' => true, 'state' => 'sample', 'label' => 'Sample data', 'asof' => '', 'stocks' => $st, 'indices' => $ix];
}
function rsi(array $k, int $n = 14): float { $g = $l = 0; $c = array_column($k, 3); $m = count($c); for ($i = $m - $n; $i < $m; $i++) { $d = $c[$i] - $c[$i - 1]; $d > 0 ? $g += $d : $l -= $d; } return $l == 0 ? 100 : 100 - 100 / (1 + $g / $l); }
function sma(array $k, int $n, int $back = 0): float { $c = array_slice(array_column($k, 3), -$n - $back, $n); return array_sum($c) / $n; }
function scans(): array {
  $out = [];
  $def = ['20-day breakout' => fn($k) => end($k)[3] > max(array_column(array_slice($k, -21, 20), 1)),
    'Near 90-day high' => fn($k) => end($k)[3] >= .98 * max(array_column($k, 1)),
    'Volume over 1.8× average' => fn($k) => end($k)[4] > 1.8 * array_sum(array_column(array_slice($k, -21, 20), 4)) / 20,
    'RSI above 65' => fn($k) => rsi($k) > 65, 'RSI below 35' => fn($k) => rsi($k) < 35,
    'Above 50-day average' => fn($k) => end($k)[3] > sma($k, 50),
    'Bullish engulfing' => function ($k) { [$a, $b] = array_slice($k, -2); return $a[3] < $a[0] && $b[3] > $b[0] && $b[3] >= $a[0] && $b[0] <= $a[3]; }];
  foreach ($def as $n => $f) foreach (market()['stocks'] as $x) { $out[$n] ??= []; if ($f($x['k'])) $out[$n][] = ['s'=>$x['s'],'n'=>$x['n'],'p'=>$x['p'],'c'=>$x['c'],'r'=>round(rsi($x['k'])),'v'=>round(end($x['k'])[4] / (array_sum(array_column(array_slice($x['k'], -21, 20), 4)) / 20), 1)]; }
  return $out;
}
function slim(): array { $m = market(); foreach (['stocks','indices'] as $g) foreach ($m[$g] as &$x) unset($x['k']); return $m; }
function sample_tag(): string { $m = market(); return '<span class="tag lv" data-state="' . e($m['state']) . '"><i></i><span data-lbl>' . e($m['label']) . '</span></span>'; }
