<?php
/* Sends plan reservations to a Google Sheet through an Apps Script web app.
   The script is in docs/google-sheet.gs. Its address is saved in Admin, Site settings. */
function sheet_url_ok(string $u): bool { return (bool) preg_match('~^https://script\.google\.com/[\w./-]+/exec$~', $u); }
function set_s(string $k, string $v): void { q('DELETE FROM settings WHERE k=?', [$k]); ins('settings', ['k' => $k, 'v' => $v]); $GLOBALS['__settings_dirty'] = true; }
/** Queue work for after the visitor has been sent to the next page. go() runs it. */
function later(callable $f): void { $GLOBALS['__later'][] = $f; }
function run_later(): void {
  if (!$q = $GLOBALS['__later'] ?? []) return;
  $GLOBALS['__later'] = []; ignore_user_abort(true); session_write_close();
  header('Connection: close'); header('Content-Length: 0');
  while (ob_get_level()) ob_end_clean();
  flush(); if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
  foreach ($q as $f) try { $f(); } catch (Throwable $x) { error_log('After-page work failed: ' . $x->getMessage()); }
}
/** One row per reservation. The script updates the row when the same ref is sent again. */
function sheet_send(string $ref, string $status, ?array $p, array $who): void {
  if (!sheet_url_ok($to = s('sheet_url'))) return;
  $g = $p ? gst((int) $p['price']) : '';
  $row = ['ref'=>$ref,'date'=>date('Y-m-d H:i:s'),'status'=>$status,'plan'=>$p['name'] ?? 'Sign up, no plan chosen','price'=>$p ? (int) $p['price'] : '','gst'=>$g,'total'=>$p ? $p['price'] + $g : '','validity'=>$p ? validity($p) : '','name'=>$who['name'],'phone'=>$who['phone'],'email'=>$who['email']];
  later(function () use ($to, $row) {
    $c = curl_init($to);
    curl_setopt_array($c, [CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>json_encode($row, JSON_UNESCAPED_UNICODE), CURLOPT_HTTPHEADER=>['Content-Type: application/json'], CURLOPT_RETURNTRANSFER=>true, CURLOPT_FOLLOWLOCATION=>true, CURLOPT_MAXREDIRS=>4, CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_CONNECTTIMEOUT=>6, CURLOPT_TIMEOUT=>20]);
    $b = (string) curl_exec($c); $r = json_decode($b, true); $ok = !empty($r['ok']);
    $why = curl_error($c) ?: (is_string($r['error'] ?? null) ? $r['error'] : 'no valid reply, code ' . curl_getinfo($c, CURLINFO_RESPONSE_CODE) . '. Check that access is set to Anyone');
    set_s('sheet_last', ($ok ? 'ok|' : 'fail|') . date('j M, H:i') . ($ok ? '' : ': ' . mb_substr($why, 0, 160)));
    if (!$ok) error_log("Google Sheet row {$row['ref']} failed: $why");
  });
}
/** Saves the name and mobile form. $p is the plan whose Reserve button was clicked, or null for a plain sign up. */
function take_details(?array $p, string $path): never {
  $slug = $p['slug'] ?? ''; $nm = inp('name', 100); $ph = phone_ok(inp('phone', 20)); $was = $_SESSION['resv'] ?? null;
  $err = $nm === '' ? 'Enter your name.' : (!$ph ? 'Enter a valid 10-digit Indian mobile number.' : (empty($_POST['consent']) ? 'Tick the consent box so we can contact you.' : (inp('website') ? 'Could not send. Please try again.' : '')));
  $again = $was && $was['slug'] === $slug && $was['phone'] === $ph && $was['at'] > time() - 600; // a double click is one submission
  if (!$err && !$again && !throttle('lead' . ip(), 8, 3600)) $err = 'Too many requests from this connection. Try again in an hour.';
  if ($err) { $_SESSION['old'] = ['name' => $nm, 'phone' => inp('phone', 20)]; flash($err); go($path); }
  if (!$again) {
    $who = ['name' => $nm, 'phone' => $ph, 'email' => user()['email'] ?? ''];
    $ref = 'R-' . ins('leads', ['kind' => $p ? 'plan' : 'signup'] + $who + ['message' => $p ? 'Clicked Reserve: ' . $p['name'] . ', ' . inr($p['price']) . ' + 18% GST' : 'Signed up without choosing a plan', 'consent' => 1, 'created' => date('Y-m-d H:i')]);
    sheet_send($ref, 'Submitted', $p, $who);
  }
  $_SESSION['resv'] = ['slug' => $slug, 'phone' => $ph, 'at' => time()]; $_SESSION['done'] = $slug; go($path);
}
function details_page(?array $p): never {
  $done = ($_SESSION['done'] ?? null) === ($p['slug'] ?? '') ? $_SESSION['resv'] : null; $u = user();
  $old = $_SESSION['old'] ?? ['name' => $u['name'] ?? '', 'phone' => $u['phone'] ?? '']; unset($_SESSION['done'], $_SESSION['old']);
  view('reserve', ['p' => $p, 'done' => $done, 'old' => $old, 'title' => $done ? 'Submitted' : ($p ? 'Reserve ' . $p['name'] : 'Sign up')]);
}
