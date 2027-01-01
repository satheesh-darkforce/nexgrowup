<?php
if (PHP_SAPI === 'cli-server') { $f = realpath(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)); if ($f && is_file($f) && (str_starts_with($f, __DIR__ . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR) || preg_match('~[\\\\/]uploads[\\\\/][a-f0-9]{20}\.webp$~', $f))) return false; $_SERVER['SCRIPT_NAME'] = '/index.php'; }
require __DIR__ . '/app/helpers.php'; require __DIR__ . '/app/db.php'; require __DIR__ . '/app/market.php'; require __DIR__ . '/app/live.php'; require __DIR__ . '/app/admin.php'; require __DIR__ . '/app/sheet.php'; require __DIR__ . '/app/cms.php'; require __DIR__ . '/app/cms-posts.php'; require __DIR__ . '/app/rich.php';
date_default_timezone_set(cfg()['timezone']);
ini_set('display_errors', '0');
header('X-Frame-Options: SAMEORIGIN'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: strict-origin-when-cross-origin');
$path = trim(substr(rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), strlen(base())), '/');
/* answered before the session starts, so polling never holds up a page */
if ($path === 'api/market') json_out(api_market());
if ($path === 'api/candles') json_out(api_candles((string) (is_string($_GET['s'] ?? null) ? $_GET['s'] : ''), (string) (is_string($_GET['r'] ?? null) ? $_GET['r'] : '')));
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']), 'path' => base() . '/']);
session_name('ngusid'); session_start();

$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post) check_csrf();
$seg = explode('/', $path);

if ($seg[0] === 'nguadmin') admin($seg, $post);

/* ---------- form actions ---------- */
if ($post) switch ($path) {
  case 'lead':
    $kind = in_array($k = inp('kind'), ['updates','callback','consultation','plan','grievance','consent','chat'], true) ? $k : 'callback';
    $json = $kind === 'chat'; $ph = phone_ok(inp('phone', 20)); $msg = inp('message', 2000); $err = '';
    if (!$ph) $err = 'Enter a valid 10-digit Indian mobile number.';
    elseif (empty($_POST['consent'])) $err = 'Tick the consent box so we can contact you.';
    elseif (inp('email') && !filter_var(inp('email'), FILTER_VALIDATE_EMAIL)) $err = 'Check the email address.';
    elseif (in_array($kind, ['grievance','chat'], true) && $msg === '') $err = 'Write your message first.';
    elseif (inp('website')) $err = 'Could not send. Please try again.';
    elseif (!throttle('lead' . ip(), 8, 3600)) $err = 'Too many requests from this connection. Try again in an hour.';
    if (!$err) $id = ins('leads', ['kind'=>$kind,'name'=>inp('name',100),'phone'=>$ph,'email'=>inp('email',190),'message'=>$msg,'consent'=>1,'created'=>date('Y-m-d H:i')]);
    $ok = $kind === 'grievance' ? "Complaint received. Your reference is G-$id. Keep this number." : 'Thank you. Your details are saved and our desk will contact you.';
    if ($json) { header('Content-Type: application/json'); http_response_code($err ? 422 : 200); exit(json_encode(['ok' => !$err, 'message' => $err ?: $ok])); }
    flash($err ?: $ok); $b = inp('back'); go(preg_match('~^[a-z0-9/-]*$~', $b) ? $b : '');
  case 'login': take_details(null, $path);
  case 'client-login':
    $em = strtolower(inp('email', 190)); $ph = phone_ok(inp('phone', 20));
    if (!filter_var($em, FILTER_VALIDATE_EMAIL) || !$ph) { flash('Enter a valid mobile number and email address.'); go('client-login'); }
    if (!throttle('otp' . $em, 5, 3600) || !throttle('otpip' . ip(), 20, 3600)) { flash('Too many codes requested. Try again in an hour.'); go('client-login'); }
    $code = (string) random_int(100000, 999999);
    q('DELETE FROM otps WHERE email=?', [$em]);
    ins('otps', ['email' => $em, 'hash' => password_hash($code, PASSWORD_DEFAULT), 'expires' => time() + 600]);
    $_SESSION['pending'] = ['email' => $em, 'phone' => $ph, 'name' => inp('name', 100)];
    if (is_local()) flash("Local test mode: your code is $code");
    elseif (!@mail($em, 'Your ' . s('brand') . ' login code', "Your login code is $code. It expires in 10 minutes.\n\nWe never ask for this code on a call.", 'From: ' . cfg()['mail_from'])) flash('We could not send the email. Please try again or contact us.');
    go('login/verify');
  case 'login/verify':
    $p = $_SESSION['pending'] ?? null; if (!$p) go('client-login');
    $o = row('SELECT * FROM otps WHERE email=? AND expires>? AND tries<5', [$p['email'], time()]);
    if ($o) q('UPDATE otps SET tries=tries+1 WHERE id=?', [$o['id']]);
    if (!$o || !password_verify(inp('code', 6), $o['hash'])) { flash($o ? 'That code is not right. Try again.' : 'This code has expired. Request a new one.'); go('login/verify'); }
    q('DELETE FROM otps WHERE email=?', [$p['email']]);
    $u = row('SELECT * FROM users WHERE email=?', [$p['email']]);
    $uid = $u ? (int) $u['id'] : ins('users', $p + ['created' => date('Y-m-d H:i')]);
    session_regenerate_id(true); $_SESSION['uid'] = $uid; $n = $_SESSION['next'] ?? 'dashboard'; unset($_SESSION['pending'], $_SESSION['next']); go($n);
  case 'logout': unset($_SESSION['uid']); session_regenerate_id(true); go('');
  case 'pay/verify':
    $u = user() ?? go('client-login'); $oid = inp('razorpay_order_id'); $pid = inp('razorpay_payment_id');
    $o = row("SELECT * FROM orders WHERE gateway_order=? AND user_id=? AND gateway_order<>''", [$oid, $u['id']]);
    if ($o && cfg()['razorpay_secret'] !== '' && hash_equals(hash_hmac('sha256', "$oid|$pid", cfg()['razorpay_secret']), inp('razorpay_signature'))) { mark_paid((int) $o['id'], $pid); flash('Payment received. Your GST invoice is ready below.'); }
    else flash('We could not confirm this payment. If money left your account, contact us with the payment reference.');
    go('dashboard');
  default:
    if ($seg[0] === 'checkout' && ($p = plan($seg[1] ?? ''))) {
      if (!on_sale($p)) take_details($p, $path);
      $u = user() ?? go('client-login'); $fam = max(0, (int) inp('family_fees', 9));
      if (empty($_POST['terms'])) { flash('Read and accept the terms to continue.'); go($path); }
      if (fees_12m((int) $u['id']) + $fam + $p['price'] > 151000) { flash('This order would take your family above the ₹1,51,000 yearly fee limit for research services, so we cannot accept it.'); go($path); }
      $g = gst((int) $p['price']); $live = on_sale($p);
      $oid = ins('orders', ['user_id'=>$u['id'],'plan_id'=>$p['id'],'plan_name'=>$p['name'],'months'=>$p['months'],'base'=>$p['price'],'gst'=>$g,'total'=>$p['price']+$g,'family_fees'=>$fam,'status'=>$live?'awaiting payment':'reserved','gateway_order'=>'','created'=>date('Y-m-d H:i')]);
      sheet_send("O-$oid", 'Order placed, payment pending', $p, $u);
      if (!$live) { flash('Your interest is saved. No payment has been taken.'); go('dashboard'); }
      if (cfg()['razorpay_key'] !== '') {
        $c = curl_init('https://api.razorpay.com/v1/orders');
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>20, CURLOPT_USERPWD=>cfg()['razorpay_key'].':'.cfg()['razorpay_secret'], CURLOPT_HTTPHEADER=>['Content-Type: application/json'], CURLOPT_POSTFIELDS=>json_encode(['amount'=>($p['price']+$g)*100,'currency'=>'INR','receipt'=>"order-$oid"])]);
        $r = json_decode((string) curl_exec($c), true);
        if (!empty($r['id'])) { q('UPDATE orders SET gateway_order=? WHERE id=?', [$r['id'], $oid]); go("pay/$oid"); }
        flash('Online payment is not available right now. Your order is saved and our team will contact you.'); go('dashboard');
      }
      flash('Your order is saved. Pay to the company account shown below.'); go('dashboard');
    }
    http_response_code(404); exit('Not found');
}

/* ---------- pages ---------- */
$tools = ['heatmap','option-chain','scanners','strategy-builder','portfolio-health','calculators'];
$doc = require __DIR__ . '/app/pages.php';
switch (true) {
  case $path === '': view('home', ['title' => 'Stock and F&O research with defined risk', 'desc' => 'Research plans for index options, stock F&O and the cash market, with free trading tools and daily market updates.', 'hero' => true]);
  case $path === 'plans': view('plans', ['title' => 'Research plans and pricing']);
  case $seg[0] === 'plans' && count($seg) === 2 && ($p = plan($seg[1])): view('plan', ['p' => $p, 'title' => $p['name'], 'desc' => $p['tagline']]);
  case $seg[0] === 'checkout' && ($p = plan($seg[1] ?? '')): if (!on_sale($p)) details_page($p);
    if (!user()) { $_SESSION['next'] = $path; go('client-login'); } view('checkout', ['p' => $p, 'title' => 'Checkout']);
  case $seg[0] === 'pay' && ($u = user()) && ($o = row("SELECT * FROM orders WHERE id=? AND user_id=? AND gateway_order<>''", [(int) ($seg[1] ?? 0), $u['id']])): view('pay', ['o' => $o, 'u' => $u, 'title' => 'Pay']);
  case $path === 'tools': view('tools', ['title' => 'Free trading tools']);
  case $seg[0] === 'tools' && count($seg) === 2 && in_array($seg[1], $tools, true): view('tool-' . $seg[1], ['title' => ['heatmap'=>'Market heat map','option-chain'=>'Option chain','scanners'=>'Stock screeners','strategy-builder'=>'Option strategy builder','portfolio-health'=>'Portfolio health check','calculators'=>'Trading calculators'][$seg[1]], 'tool' => $seg[1]]);
  case $path === 'charts': view('charts', ['title' => 'Stock charts']);
  case $path === 'stock-market': view('stock-market', ['title' => 'Stock market overview']);
  case in_array($path, ['shark-stocks','results','ipo','intraday-stocks','stocks-to-buy-today'], true): view('markets', ['title' => ['shark-stocks'=>'Shark stocks','results'=>'Company results','ipo'=>'IPO calendar','intraday-stocks'=>'Intraday stocks','stocks-to-buy-today'=>'Stocks to buy today'][$path], 'page' => $path]);
  case in_array($path, ['market-updates','blogs','web-stories','news'], true): view('posts', ['title' => ['market-updates'=>'Market updates','blogs'=>'Blog','web-stories'=>'Web stories','news'=>'Stock news'][$path], 'page' => $path]);
  case $seg[0] === 'read' && ($x = row('SELECT * FROM posts WHERE slug=?', [$seg[1] ?? ''])) && (($up = !$x['draft'] && $x['created'] <= date('Y-m-d H:i')) || !empty($_SESSION['aid'])): view('post', ['x' => $x, 'up' => $up, 'title' => $x['title'], 'desc' => $x['summary']]);
  case $path === 'about': view('about', ['title' => 'About us']);
  case $path === 'contact': view('contact', ['title' => 'Contact us']);
  case $path === 'faqs': view('faqs', ['title' => 'Frequently asked questions']);
  case $path === 'help': view('help', ['title' => 'Help and support']);
  case $path === 'consent-form': view('consent', ['title' => 'Consent form']);
  case $path === 'grievance-report': view('complaints', ['title' => 'Grievance report']);
  case isset($doc[$path]): view('doc', ['title' => $doc[$path][0], 'intro' => $doc[$path][1], 'secs' => $doc[$path][2], 'page' => $path]);
  case $path === 'login': if (user()) go('dashboard'); details_page(null);
  case $path === 'client-login': if (user()) go('dashboard'); view('login', ['title' => 'Client login']);
  case $path === 'login/verify': view('verify', ['title' => 'Enter your code']);
  case $path === 'dashboard': $u = user() ?? go('client-login'); activate((int) $u['id']); view('dashboard', ['u' => $u, 'title' => 'Your dashboard']);
  case $seg[0] === 'invoice' && ($u = user()) && ($o = row("SELECT * FROM orders WHERE id=? AND user_id=? AND status='paid'", [(int) ($seg[1] ?? 0), $u['id']])): view('invoice', ['o' => $o, 'u' => $u, 'title' => 'Invoice ' . $o['invoice_no']]);
  case $path === 'sitemap.xml': header('Content-Type: application/xml'); $h = (empty($_SERVER['HTTPS']) ? 'http://' : 'https://') . $_SERVER['HTTP_HOST'];
    echo '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'; foreach (array_merge(['','plans','tools','charts','stock-market','market-updates','blogs','about','contact','faqs'], array_map(fn($t) => "tools/$t", $tools), array_map(fn($p) => 'plans/' . $p['slug'], plans()), array_map(fn($p) => 'read/' . $p['slug'], rows('SELECT slug FROM posts WHERE draft=0 AND is_sample=0 AND created<=?', [date('Y-m-d H:i')]))) as $x) echo '<url><loc>' . e($h . url($x)) . '</loc></url>'; exit('</urlset>');
  default: view('404', ['title' => 'Page not found'], 404);
}
