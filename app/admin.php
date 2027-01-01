<?php
function admin_tables(): array { return [
  'calls' => ['Research calls', ['instrument'=>'text','side'=>'select:BUY,SELL','segment'=>'select:options,cash,commodity','style'=>'select:intraday,swing,long term','entry'=>'text','stop_loss'=>'text','target1'=>'text','target2'=>'text','reason'=>'area','follow_up'=>'area','status'=>'select:open,closed','is_public'=>'bool:Also show on the public research pages'], ['instrument','side','entry','stop_loss','status']],
  'posts' => ['Updates, blog, stories', ['title'=>'text','slug'=>'text','type'=>'select:premarket,closing,alert,news,blog,story','summary'=>'text','body'=>'area','tags'=>'text','is_sample'=>'bool:Mark as sample'], ['title','type','created']],
  'events' => ['Results and IPOs', ['kind'=>'select:result,ipo','company'=>'text','event_date'=>'date','detail'=>'text','is_sample'=>'bool:Mark as sample'], ['company','kind','event_date']],
  'sharks' => ['Shark stocks', ['investor'=>'text','company'=>'text','stake'=>'text','quarter'=>'text','is_sample'=>'bool:Mark as sample'], ['investor','company','stake','quarter']],
  'team' => ['Research team', ['name'=>'text','role'=>'text','nism'=>'text','bio'=>'area'], ['name','role','nism']],
  'complaints' => ['Complaint data', ['month_label'=>'text','carried'=>'number','received'=>'number','resolved'=>'number','pending'=>'number'], ['month_label','received','resolved','pending']],
  'leads' => ['Leads', ['status'=>'select:new,contacted,won,closed'], ['created','kind','name','phone','email','message','status']],
  'orders' => ['Orders', ['status'=>'select:reserved,awaiting payment,paid,cancelled,refunded'], ['created','plan_name','user_id','total','status','start_date','end_date']],
  'users' => ['Clients', ['name'=>'text','phone'=>'text','kyc'=>'bool:KYC complete','esign'=>'bool:Agreement signed'], ['name','email','phone','kyc','esign']],
]; }
function username_ok(string $u): bool { return (bool) preg_match('/^[a-z0-9._@-]{3,30}$/', $u); }
function admin(array $seg, bool $post): never {
  $T = array_intersect_key(admin_tables(), array_flip(cfg()['admin_sections'])); $has = row('SELECT id FROM admins LIMIT 1'); $a = $seg[1] ?? '';
  if (!$has) { // First run. Needs the key file so a stranger cannot claim a new installation.
    $kf = __DIR__ . '/../storage/setup-key.txt'; if (!is_file($kf)) file_put_contents($kf, bin2hex(random_bytes(8)));
    if ($post && $a === 'setup') {
      if (!throttle('setup' . ip(), 10, 3600) || !hash_equals(trim(file_get_contents($kf)), inp('key'))) { flash('The setup key is not right.'); go('nguadmin'); }
      if (!username_ok($un = strtolower(inp('user'))) || strlen($_POST['pass'] ?? '') < 10) { flash('Use a username of 3 to 30 letters or numbers and a password of at least 10 characters.'); go('nguadmin'); }
      $_SESSION['aid'] = ins('admins', ['email'=>$un,'pass'=>password_hash($_POST['pass'], PASSWORD_DEFAULT)]); @unlink($kf); session_regenerate_id(true); go('nguadmin/cards');
    }
    view('admin-login', ['title' => 'Create your login', 'setup' => true]);
  }
  $me = isset($_SESSION['aid']) ? row('SELECT * FROM admins WHERE id=?', [$_SESSION['aid']]) : null;
  if (!$me) {
    unset($_SESSION['aid']); $un = '';
    if ($post && $a === 'login') {
      $un = strtolower(inp('user')); $ok = throttle('adm' . ip(), 8, 900);
      $u = $ok ? row('SELECT * FROM admins WHERE email=?', [$un]) : null; // the column is called email, it holds the username
      if (password_verify((string) ($_POST['pass'] ?? ''), $u['pass'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG') && $u) { session_regenerate_id(true); $_SESSION['aid'] = $u['id']; go('nguadmin/cards'); }
      flash($ok ? 'Username or password is not right.' : 'Too many tries. Wait 15 minutes, then try again.');
    } elseif ($post) go('nguadmin');
    view('admin-login', ['title' => 'Admin login', 'setup' => false, 'user' => $un]);
  }
  if ($post && $a === 'logout') { unset($_SESSION['aid']); go('nguadmin'); }
  if ($a === '') go('nguadmin/cards');
  if ($a === 'cards') cards($seg, $post, $T);
  if ($post && $a === 'media') media_upload();
  if (isset(POST_KINDS[$a])) posts_cms($a, $seg, $post, $T);
  if ($a === 'account') {
    $er = []; $un = $post ? strtolower(inp('user')) : $me['email'];
    if ($post) {
      $nw = (string) ($_POST['new'] ?? '');
      if (!username_ok($un)) $er['user'] = 'Use 3 to 30 letters, numbers, dot, dash or underscore.'; elseif (row('SELECT id FROM admins WHERE email=? AND id<>?', [$un, $me['id']])) $er['user'] = 'This username is taken.';
      if ($nw !== '' && (strlen($nw) < 10 || strlen($nw) > 72)) $er['new'] = 'Use 10 to 72 characters.'; if ($nw !== (string) ($_POST['again'] ?? '')) $er['again'] = 'The two passwords do not match.';
      if (!throttle('acc' . ip(), 10, 900)) $er['pass'] = 'Too many tries. Wait 15 minutes.'; elseif (!password_verify((string) ($_POST['pass'] ?? ''), $me['pass'])) $er['pass'] = 'The current password is not right.';
      if (!$er) { q('UPDATE admins SET email=?, pass=? WHERE id=?', [$un, $nw !== '' ? password_hash($nw, PASSWORD_DEFAULT) : $me['pass'], $me['id']]); session_regenerate_id(true); flash('Login details saved.'); go('nguadmin/account'); }
    }
    view('account', ['title' => 'Login details', 'T' => $T, 'tab' => 'account', 'user' => $un, 'er' => $er], $er ? 422 : 200);
  }
  $groups = [
    'company' => ['Company', 'The brand name is used across the website. The other details go on invoices and, once the site is live, in the footer.', ['brand'=>'Brand name','legal_name'=>'Registered company name','cin'=>'CIN','gstin'=>'GSTIN']],
    'sebi' => ['SEBI and compliance', 'Your registration numbers, and the person clients can complain to.', ['sebi_no'=>'SEBI Research Analyst number','bse_no'=>'BSE enlistment number','compliance_name'=>'Compliance officer','compliance_email'=>'Compliance email']],
    'contact' => ['Contact', 'Shown on the Contact page and in the footer.', ['phone'=>'Phone','whatsapp'=>'WhatsApp number, with 91','email'=>'Email','hours'=>'Office hours','address'=>'Office address']],
    'social' => ['Social links', 'Full links that start with https://', ['instagram'=>'Instagram','youtube'=>'YouTube','linkedin'=>'LinkedIn']],
    'sheet' => ['Google Sheet', 'Every reservation is added to your sheet as a row.', ['sheet_url'=>'Apps Script web app link, ends in /exec']],
    'pay' => ['Payments and holidays', 'Clients see the bank details on their dashboard. Holidays are skipped when working out the day a plan starts.', ['bank_details'=>'Company bank details','holidays'=>'Market holidays, one date per line']],
  ]; $keys = array_merge(...array_column($groups, 2));
  if ($a === 'settings') {
    if ($post) {
      $live = !empty($_POST['site_live']); $not = []; // a value that cannot be used is not saved, and the old one stays
      foreach ($keys as $k => $l) {
        $v = inp($k, 1000);
        if ($k === 'brand' && $v === '') $not[] = 'the brand name, which cannot be empty';
        elseif (in_array($k, ['instagram','youtube','linkedin'], true) && $v !== '' && !preg_match('~^https://[^\s/]+\.\S+$~', $v)) $not[] = "the $l link, which must start with https://";
        elseif ($k === 'sheet_url' && $v !== '' && !sheet_url_ok($v)) $not[] = 'the Google Sheet link, which must start with https://script.google.com/ and end in /exec';
        else set_s($k, $v);
      }
      $ok = !$live || (preg_match('/^INH\d{9}$/', inp('sebi_no')) && inp('legal_name') !== '');
      q("UPDATE settings SET v=? WHERE k='site_live'", [$live && $ok ? '1' : '0']); $GLOBALS['__settings_dirty'] = true;
      $no = $ok ? '' : 'not switched live: enter the company name and a SEBI number in the form INH followed by 9 digits.';
      if ($not) warn('Saved, except ' . implode(', and ', $not) . '.' . ($no ? " The site was $no" : '')); elseif ($no) warn("Saved, but $no"); else flash('Settings saved.');
      go('nguadmin/settings');
    }
    view('admin', ['title' => 'Site settings', 'T' => $T, 'tab' => 'settings', 'groups' => $groups]);
  }
  if (isset($T[$a])) {
    [$label, $fields, $cols] = $T[$a]; $id = $seg[2] ?? ''; $fixed = in_array($a, ['leads','orders','users'], true);
    if ($post) {
      if (($seg[3] ?? '') === 'delete' && !$fixed) { q("DELETE FROM $a WHERE id=?", [(int) $id]); flash('Deleted.'); go("nguadmin/$a"); }
      $d = []; foreach ($fields as $f => $t) $d[$f] = str_starts_with($t, 'bool') ? (int) !empty($_POST[$f]) : ($t === 'number' ? (int) inp($f) : (str_starts_with($t, 'select:') ? (in_array(inp($f), explode(',', substr($t, 7)), true) ? inp($f) : explode(',', substr($t, 7))[0]) : inp($f, 20000)));
      if (isset($d['slug'])) $d['slug'] = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($d['slug'] ?: ($d['title'] ?? $d['name']))), '-');
      try {
        if ($id === 'new' && !$fixed) { if (in_array($a, ['calls','posts'], true)) $d['created'] = date('Y-m-d H:i'); ins($a, $d); }
        elseif ($a === 'orders' && $d['status'] === 'paid') mark_paid((int) $id, 'recorded by admin');
        else { q("UPDATE $a SET " . implode(',', array_map(fn($k) => "$k=?", array_keys($d))) . ' WHERE id=?', [...array_values($d), (int) $id]); if ($a === 'users') activate((int) $id); }
        flash('Saved.');
      } catch (PDOException $x) { warn('Could not save. The page address (slug) is probably already used.'); }
      go("nguadmin/$a");
    }
    $item = $id === 'new' && !$fixed ? [] : ($id !== '' ? row("SELECT * FROM $a WHERE id=?", [(int) $id]) : null);
    view('admin', ['title' => $label, 'T' => $T, 'tab' => $a, 'fields' => $fields, 'cols' => $cols, 'item' => $item, 'id' => $id, 'fixed' => $fixed]);
  }
  if ($a !== 'overview' || !in_array('overview', cfg()['admin_sections'], true)) go('nguadmin/cards');
  view('admin', ['title' => 'Overview', 'T' => $T, 'tab' => 'overview']);
}
