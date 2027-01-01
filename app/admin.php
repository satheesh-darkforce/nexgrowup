<?php
function admin_tables(): array { return [
  'plans' => ['Plans and prices', ['name'=>'text','price'=>'number','price_sample'=>'bool:This is still a sample price','months'=>'number','free_months'=>'number','segment'=>'text','grp'=>'select:options,cash,all,commodity','cap_min'=>'number','cap_max'=>'number','featured'=>'bool:Highlight this plan','tagline'=>'text','features'=>'area','types'=>'text','ideal'=>'text','slug'=>'text','ord'=>'number'], ['name','price','months','price_sample']],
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
function admin(array $seg, bool $post): never {
  $T = admin_tables(); $has = row('SELECT id FROM admins LIMIT 1'); $a = $seg[1] ?? '';
  if (!$has) { // First run. Needs the key file so a stranger cannot claim a new installation.
    $kf = __DIR__ . '/../storage/setup-key.txt'; if (!is_file($kf)) file_put_contents($kf, bin2hex(random_bytes(8)));
    if ($post && $a === 'setup') {
      if (!throttle('setup' . ip(), 10, 3600) || !hash_equals(trim(file_get_contents($kf)), inp('key'))) { flash('The setup key is not right.'); go('admin'); }
      if (!filter_var(inp('email'), FILTER_VALIDATE_EMAIL) || strlen($_POST['pass'] ?? '') < 10) { flash('Use a valid email and a password of at least 10 characters.'); go('admin'); }
      $_SESSION['aid'] = ins('admins', ['email'=>strtolower(inp('email')),'pass'=>password_hash($_POST['pass'], PASSWORD_DEFAULT)]); @unlink($kf); session_regenerate_id(true); go('admin/settings');
    }
    view('admin-login', ['title' => 'Create the admin account', 'setup' => true]);
  }
  if (empty($_SESSION['aid'])) {
    if ($post && $a === 'login') {
      $u = throttle('adm' . ip(), 8, 900) ? row('SELECT * FROM admins WHERE email=?', [strtolower(inp('email'))]) : null;
      if ($u && password_verify((string) ($_POST['pass'] ?? ''), $u['pass'])) { session_regenerate_id(true); $_SESSION['aid'] = $u['id']; go('admin'); }
      flash('Email or password is not right, or there were too many tries.'); go('admin');
    }
    view('admin-login', ['title' => 'Admin login', 'setup' => false]);
  }
  if ($post && $a === 'logout') { unset($_SESSION['aid']); go('admin'); }
  $keys = ['brand'=>'Brand name','legal_name'=>'Registered company name','sebi_no'=>'SEBI Research Analyst number (INH…)','bse_no'=>'BSE enlistment number','cin'=>'CIN','gstin'=>'GSTIN','phone'=>'Phone','whatsapp'=>'WhatsApp number, with 91','email'=>'Email','compliance_name'=>'Compliance officer','compliance_email'=>'Compliance email','address'=>'Office address','hours'=>'Office hours','instagram'=>'Instagram link','youtube'=>'YouTube link','linkedin'=>'LinkedIn link','holidays'=>'Market holidays, as 2026-12-25, one per line (add each year\'s exchange list)','bank_details'=>'Company bank details for payments','sheet_url'=>'Google Sheet link (Apps Script web app URL, ends in /exec)'];
  if ($a === 'settings') {
    if ($post) {
      $live = !empty($_POST['site_live']); 
      foreach ($keys as $k => $_) { $v = inp($k, 1000); if (in_array($k, ['instagram','youtube','linkedin'], true) && $v !== '' && !str_starts_with($v, 'https://')) $v = ''; if ($k === 'sheet_url' && $v !== '' && !sheet_url_ok($v)) { $v = ''; $bad = true; } set_s($k, $v); }
      $ok = !$live || (preg_match('/^INH\d{9}$/', inp('sebi_no')) && inp('legal_name') !== '');
      q("UPDATE settings SET v=? WHERE k='site_live'", [$live && $ok ? '1' : '0']); $GLOBALS['__settings_dirty'] = true;
      flash(!empty($bad) ? 'Saved, except the Google Sheet link. It must start with https://script.google.com/ and end in /exec.' : ($ok ? 'Settings saved.' : 'Saved, but not switched live: enter the company name and a SEBI number in the form INH followed by 9 digits.')); go('admin/settings');
    }
    view('admin', ['title' => 'Site settings', 'T' => $T, 'tab' => 'settings', 'keys' => $keys]);
  }
  if (isset($T[$a])) {
    [$label, $fields, $cols] = $T[$a]; $id = $seg[2] ?? ''; $fixed = in_array($a, ['leads','orders','users'], true);
    if ($post) {
      if (($seg[3] ?? '') === 'delete' && !$fixed) { q("DELETE FROM $a WHERE id=?", [(int) $id]); flash('Deleted.'); go("admin/$a"); }
      $d = []; foreach ($fields as $f => $t) $d[$f] = str_starts_with($t, 'bool') ? (int) !empty($_POST[$f]) : ($t === 'number' ? (int) inp($f) : (str_starts_with($t, 'select:') ? (in_array(inp($f), explode(',', substr($t, 7)), true) ? inp($f) : explode(',', substr($t, 7))[0]) : inp($f, 20000)));
      if (isset($d['slug'])) $d['slug'] = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($d['slug'] ?: ($d['title'] ?? $d['name']))), '-');
      try {
        if ($id === 'new' && !$fixed) { if (in_array($a, ['calls','posts'], true)) $d['created'] = date('Y-m-d H:i'); ins($a, $d); }
        elseif ($a === 'orders' && $d['status'] === 'paid') mark_paid((int) $id, 'recorded by admin');
        else { q("UPDATE $a SET " . implode(',', array_map(fn($k) => "$k=?", array_keys($d))) . ' WHERE id=?', [...array_values($d), (int) $id]); if ($a === 'users') activate((int) $id); }
        flash('Saved.');
      } catch (PDOException $x) { flash('Could not save. The page address (slug) is probably already used.'); }
      go("admin/$a");
    }
    $item = $id === 'new' && !$fixed ? [] : ($id !== '' ? row("SELECT * FROM $a WHERE id=?", [(int) $id]) : null);
    view('admin', ['title' => $label, 'T' => $T, 'tab' => $a, 'fields' => $fields, 'cols' => $cols, 'item' => $item, 'id' => $id, 'fixed' => $fixed]);
  }
  view('admin', ['title' => 'Overview', 'T' => $T, 'tab' => '']);
}
