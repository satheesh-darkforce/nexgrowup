<?php
function cfg(): array { static $c; return $c ??= require __DIR__ . '/config.php'; }
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function base(): string { return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'); }
function url(string $p = ''): string { return base() . '/' . ltrim($p, '/'); }
function asset(string $f): string { return url('assets/' . $f) . '?v=' . @filemtime(__DIR__ . '/../assets/' . $f); }
function go(string $p): never { header('Location: ' . url($p), true, 303); run_later(); exit; }
function s(string $k): string { static $a; if ($a === null || !empty($GLOBALS['__settings_dirty'])) { $a = array_column(rows('SELECT k,v FROM settings'), 'v', 'k'); $GLOBALS['__settings_dirty'] = false; } return (string) ($a[$k] ?? ''); }
/** The site sells research only when a SEBI number is saved AND an admin switches it live. */
function is_live(): bool { return s('sebi_no') !== '' && s('legal_name') !== '' && s('site_live') === '1'; }
/** Real price and a live site. Until then the plan can only be reserved. */
function on_sale(array $p): bool { return is_live() && !$p['price_sample']; }
function note(string $t): void { if (!is_live()) echo '<p class="setup"><b>Before launch:</b> ' . e($t) . '</p>'; }
function inr($n): string {
  $neg = $n < 0; $x = (string) abs((int) round((float) $n));
  if (strlen($x) > 3) { $h = substr($x, 0, -3); $x = preg_replace('/\B(?=(\d{2})+$)/', ',', $h) . ',' . substr($x, -3); }
  return ($neg ? '−' : '') . '₹' . $x;
}
function gst(int $b): int { return (int) round($b * 0.18); }
function token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf(): string { return '<input type="hidden" name="csrf" value="' . token() . '">'; }
function check_csrf(): void {
  if (is_string($_POST['csrf'] ?? null) && hash_equals(token(), $_POST['csrf'])) return;
  if (str_starts_with($GLOBALS['path'] ?? '', 'nguadmin')) { warn(empty($_SESSION['aid']) ? 'Your login ran out. Log in again.' : 'That page was open too long. Nothing was changed, please try again.'); go('nguadmin'); }
  http_response_code(403); exit('This form expired. Go back, reload the page and try again.');
}
function flash(?string $m = null): ?string { if ($m !== null) { $_SESSION['flash'] = $m; return null; } $x = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $x; }
/** A flash message shown as a problem in the admin area. */
function warn(string $m): void { flash($m); $_SESSION['flash_bad'] = 1; }
function flash_bad(): bool { $b = !empty($_SESSION['flash_bad']); unset($_SESSION['flash_bad']); return $b; }
function inp(string $k, int $max = 200): string { $v = $_POST[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, $max) : ''; }
function phone_ok(string $p): ?string { $d = preg_replace('/\D/', '', $p); if (strlen($d) === 12 && str_starts_with($d, '91')) $d = substr($d, 2); return preg_match('/^[6-9]\d{9}$/', $d) ? $d : null; }
function throttle(string $k, int $max, int $secs): bool {
  q('DELETE FROM throttle WHERE at < ?', [time() - 86400]);
  $k = hash('sha256', $k);
  if ((int) row('SELECT COUNT(*) c FROM throttle WHERE k=? AND at>?', [$k, time() - $secs])['c'] >= $max) return false;
  ins('throttle', ['k' => $k, 'at' => time()]); return true;
}
function ip(): string { return $_SERVER['REMOTE_ADDR'] ?? ''; }
function is_local(): bool { return PHP_SAPI === 'cli-server' && in_array(ip(), ['127.0.0.1', '::1'], true); }
function user(): ?array { static $u = false; if ($u === false) $u = isset($_SESSION['uid']) ? row('SELECT * FROM users WHERE id=?', [$_SESSION['uid']]) : null; return $u; }
function plans(): array { return rows('SELECT * FROM plans WHERE hidden=0 ORDER BY ord,id'); }
function all_plans(): array { return rows('SELECT * FROM plans ORDER BY ord,id'); }
/** Card pictures, drawn by art(). */
function arts(): array { return ['candles'=>'Candles','rise'=>'Rising bars','tower'=>'Building','target'=>'Target','coins'=>'Coins','gem'=>'Diamond','safe'=>'Safe','barrel'=>'Oil and gold']; }
function art_key(array $p): string { return isset(arts()[$p['art'] ?? '']) ? $p['art'] : (['nifty'=>'rise','commodities'=>'barrel','index-option'=>'candles','sensex'=>'tower','stock-option'=>'target','cash'=>'coins','premium'=>'gem','hni'=>'safe'][$p['slug'] ?? ''] ?? ['options'=>'candles','cash'=>'coins','all'=>'gem','commodity'=>'barrel'][$p['grp'] ?? ''] ?? 'candles'); }
/** Validity in words. months is the total and free_months is the part of it that is free. */
function validity(array $p, bool $total = false): string {
  $m = (int) $p['months']; $f = max(0, min($m - 1, (int) $p['free_months'])); $w = fn($n) => $n . ($n === 1 ? ' month' : ' months');
  return !$f ? $w($m) : ($total ? $w($m) . ' (' . ($m - $f) . " paid + $f free)" : $w($m - $f) . ' + ' . $w($f) . ' free');
}
/** Suggested capital, or a fallback when none has been set for the plan. */
function cap_text(array $p, string $to = ' – '): string { return (int) $p['cap_max'] ? inr($p['cap_min']) . $to . inr($p['cap_max']) : 'Ask our desk'; }
function plan(string $slug): ?array { return row('SELECT * FROM plans WHERE slug=? AND hidden=0', [$slug]); }
function lines(string $t): array { return array_values(array_filter(array_map('trim', preg_split('/\R/', $t)))); }
/** Post text: ## heading, - list, **bold**, [words](https://link). Everything else is escaped. */
function md(string $t): string {
  $o = ''; $pa = []; $li = [];
  $in = fn($s) => preg_replace(['/\*\*(.+?)\*\*/u', '~\[([^\]]+)\]\((https?://[^\s)]+)\)~u'], ['<b>$1</b>', '<a href="$2" rel="noopener nofollow">$1</a>'], e($s));
  $end = function () use (&$o, &$pa, &$li, $in) { if ($pa) $o .= '<p>' . implode("<br>\n", array_map($in, $pa)) . '</p>'; if ($li) $o .= '<ul><li>' . implode('</li><li>', array_map($in, $li)) . '</li></ul>'; $pa = $li = []; };
  foreach (preg_split('/\R/', trim($t)) as $l) {
    if (trim($l) === '') $end();
    elseif (str_starts_with($l, '## ')) { $end(); $o .= '<h2>' . $in(substr($l, 3)) . '</h2>'; }
    elseif (str_starts_with($l, '- ')) { if ($pa) $end(); $li[] = substr($l, 2); }
    else { if ($li) $end(); $pa[] = $l; }
  }
  $end(); return $o;
}
function dt(string $d): string { return $d ? date('j M Y', strtotime($d)) : ''; }
function next_session(): string { $t = strtotime('+1 day'); $h = preg_split('/[\s,]+/', s('holidays')); while (date('N', $t) > 5 || in_array(date('Y-m-d', $t), $h, true)) $t = strtotime('+1 day', $t); return date('Y-m-d', $t); }
/** Starts paid subscriptions once KYC and the signed agreement are both marked complete. */
function activate(int $uid): void {
  $u = row('SELECT * FROM users WHERE id=?', [$uid]); if (!$u || !$u['kyc'] || !$u['esign']) return;
  foreach (rows("SELECT * FROM orders WHERE user_id=? AND status='paid' AND (start_date IS NULL OR start_date='')", [$uid]) as $o) {
    $s = next_session();
    q('UPDATE orders SET start_date=?, end_date=? WHERE id=?', [$s, date('Y-m-d', strtotime("$s +{$o['months']} months -1 day")), $o['id']]);
  }
}
function mark_paid(int $oid, string $payment): void {
  $o = row('SELECT * FROM orders WHERE id=?', [$oid]); if (!$o || $o['status'] === 'paid') return;
  $y = (int) date('n') >= 4 ? (int) date('Y') : (int) date('Y') - 1;
  q("UPDATE orders SET status='paid', gateway_payment=?, paid_at=?, invoice_no=? WHERE id=?", [$payment, date('Y-m-d H:i'), sprintf('%d-%02d/%05d', $y, ($y + 1) % 100, $oid), $oid]);
  activate((int) $o['user_id']);
}
function fees_12m(int $uid): int { return (int) row("SELECT COALESCE(SUM(base),0) t FROM orders WHERE user_id=? AND status='paid' AND paid_at>=?", [$uid, date('Y-m-d', strtotime('-1 year'))])['t']; }
function view(string $f, array $d = [], int $code = 200): never {
  http_response_code($code); extract($d); $title = $title ?? ''; $desc = $desc ?? ''; $hero = $hero ?? false; $bare = $f === 'admin-login'; // read before the view runs, because views reuse $f
  $cms = in_array($f, ['admin','admin-login','cards','card-form','account','post-list','post-form'], true); $layout = $cms ? '/views/_cms.php' : '/views/_layout.php';
  require_once __DIR__ . '/views/_bits.php'; if ($cms) require_once __DIR__ . '/views/_cms-bits.php'; ob_start(); require __DIR__ . "/views/$f.php"; $body = ob_get_clean();
  require __DIR__ . $layout; exit;
}
