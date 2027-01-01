<?php
/* The plan card editor at /nguadmin/cards. */
const CARD_GROUPS = ['options' => 'Options and F&O', 'cash' => 'Cash', 'all' => 'All segments', 'commodity' => 'Commodities'];
const MAX_FEE = 151000; // yearly SEBI limit per family before GST, also enforced at checkout

function card_blank(): array {
  return ['id'=>0,'slug'=>'','name'=>'','segment'=>'','grp'=>'options','art'=>'candles','tagline'=>'','price'=>'','months'=>1,'free_months'=>0,'cap_min'=>'','cap_max'=>'','features'=>'','types'=>'','ideal'=>'','featured'=>0,'hidden'=>0,'price_sample'=>0,'pos'=>count(all_plans()) + 1,'paid'=>1];
}
/** Database row to form values. */
function card_form(array $p): array {
  $free = max(0, min((int) $p['months'] - 1, (int) $p['free_months'])); $ids = array_column(all_plans(), 'id');
  return ['paid' => (int) $p['months'] - $free, 'free_months' => $free, 'art' => art_key($p), 'pos' => (int) array_search($p['id'], $ids) + 1,
    'cap_min' => (int) $p['cap_max'] ? $p['cap_min'] : '', 'cap_max' => (int) $p['cap_max'] ?: ''] + $p;
}
/** Checks the submitted card. Returns [what was typed, clean row, errors by field]. */
function card_check(int $id): array {
  $in = []; $er = []; $d = [];
  foreach (['name','segment','grp','art','tagline','price','paid','free_months','cap_min','cap_max','types','ideal','pos'] as $f) $in[$f] = inp($f, 1000);
  $in['features'] = inp('features', 5000);
  foreach (['featured','price_sample'] as $f) $in[$f] = $d[$f] = (int) !empty($_POST[$f]); $in['hidden'] = $d['hidden'] = (int) empty($_POST['shown']);
  $text = function (string $f, string $what, int $min, int $max) use (&$in, &$er, &$d) {
    $v = $d[$f] = trim(preg_replace('/\s+/u', ' ', $in[$f])); $n = mb_strlen($v);
    if ($n === 0) $er[$f] = "Enter $what."; elseif ($n < $min) $er[$f] = "Use at least $min characters."; elseif ($n > $max) $er[$f] = "Use $max characters or fewer. This has $n.";
  };
  $num = function (string $f) use ($in): ?int { $v = str_replace([',', ' ', '₹'], '', $in[$f]); return preg_match('/^\d{1,9}$/', $v) ? (int) $v : null; };
  $text('name', 'the plan name', 2, 40); $text('segment', 'the label', 2, 50); $text('tagline', 'a short description', 10, 200); $text('types', 'the trade types', 3, 250); $text('ideal', 'who the plan suits', 3, 120);
  if (!isset($er['name'])) foreach (all_plans() as $o) if ((int) $o['id'] !== $id && mb_strtolower($o['name']) === mb_strtolower($d['name'])) $er['name'] = 'Another card already uses this name.';
  $d['grp'] = $in['grp']; if (!isset(CARD_GROUPS[$in['grp']])) $er['grp'] = 'Choose a group.';
  $d['art'] = $in['art']; if (!isset(arts()[$in['art']])) $er['art'] = 'Choose a picture.';
  $pr = $num('price'); $d['price'] = (int) $pr;
  if ($in['price'] === '') $er['price'] = 'Enter the price before GST.'; elseif ($pr === null) $er['price'] = 'Use whole rupees, numbers only.'; elseif ($pr < 1) $er['price'] = 'The price must be more than 0.';
  elseif ($pr > MAX_FEE) $er['price'] = 'The most you can charge is ' . inr(MAX_FEE) . ' before GST. Checkout stops anything higher because of the SEBI yearly limit.';
  $pd = $num('paid'); $fr = $num('free_months');
  if ($pd === null || $pd < 1 || $pd > 12) $er['paid'] = 'Use 1 to 12 months.'; if ($fr === null || $fr > 12) $er['free_months'] = 'Use 0 to 12 months.';
  $d['months'] = (int) $pd + (int) $fr; $d['free_months'] = (int) $fr;
  $lo = $num('cap_min'); $hi = $num('cap_max'); $d['cap_min'] = (int) $lo; $d['cap_max'] = (int) $hi;
  if ($in['cap_min'] !== '' || $in['cap_max'] !== '') {
    if (!$lo) $er['cap_min'] = $in['cap_min'] === '' ? 'Enter the lowest amount, or leave both empty.' : 'Use whole rupees, more than 0.';
    if (!$hi) $er['cap_max'] = $in['cap_max'] === '' ? 'Enter the highest amount, or leave both empty.' : 'Use whole rupees, more than 0.';
    if ($lo && $hi && $hi <= $lo) $er['cap_max'] = 'This must be more than the lowest amount.';
  }
  $L = lines($in['features']); $d['features'] = implode("\n", $L);
  if (!$L) $er['features'] = 'Enter at least one point.'; elseif (count($L) > 10) $er['features'] = 'Use 10 points or fewer. This has ' . count($L) . '.';
  else foreach ($L as $i => $l) if (mb_strlen($l) > 110) { $er['features'] = 'Point ' . ($i + 1) . ' is too long. Use 110 characters or fewer.'; break; }
  $n = count(all_plans()) + ($id ? 0 : 1); $po = $num('pos'); if (!$po || $po > $n) $er['pos'] = "Choose a position from 1 to $n.";
  return [$in, $d, $er];
}
function card_slug(string $name): string {
  $b = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-') ?: 'plan'; $s = $b;
  for ($i = 2; row('SELECT id FROM plans WHERE slug=?', [$s]); $i++) $s = "$b-$i";
  return $s;
}
function card_save(int $id, array $d, int $pos): int {
  db()->beginTransaction();
  try {
    if ($id) q('UPDATE plans SET ' . implode(',', array_map(fn($k) => "$k=?", array_keys($d))) . ' WHERE id=?', [...array_values($d), $id]);
    else $id = ins('plans', $d + ['slug' => card_slug($d['name']), 'ord' => 9999]);
    if ($d['featured']) q('UPDATE plans SET featured=0 WHERE id<>?', [$id]);
    $ids = array_values(array_filter(array_map('intval', array_column(all_plans(), 'id')), fn($x) => $x !== $id)); array_splice($ids, $pos - 1, 0, [$id]);
    foreach ($ids as $i => $x) q('UPDATE plans SET ord=? WHERE id=?', [$i, $x]);
    db()->commit();
  } catch (Throwable $x) { db()->rollBack(); throw $x; }
  return $id;
}
function cards(array $seg, bool $post, array $T): never {
  $a = $seg[2] ?? ''; $do = $seg[3] ?? ''; $base = ['T' => $T, 'tab' => 'cards'];
  if ($a === '' && !$post) view('cards', $base + ['title' => 'Plan cards', 'P' => all_plans()]);
  $p = $a === 'new' ? card_blank() : row('SELECT * FROM plans WHERE id=?', [(int) $a]);
  if (!$p) { warn('That card does not exist. It may have been deleted.'); go('nguadmin/cards'); }
  $id = (int) $p['id'];
  if ($post && $id && $do === 'delete') {
    if (row('SELECT id FROM orders WHERE plan_id=? LIMIT 1', [$id])) warn($p['name'] . ' has orders, so it cannot be deleted. Hide it instead.');
    else { q('DELETE FROM plans WHERE id=?', [$id]); flash($p['name'] . ' was deleted.'); }
    go('nguadmin/cards');
  }
  if ($post && $id && $do === 'show') { $h = (int) !$p['hidden']; q('UPDATE plans SET hidden=? WHERE id=?', [$h, $id]); flash($p['name'] . ($h ? ' is now hidden from the website.' : ' is now shown on the website.')); go('nguadmin/cards'); }
  $v = $id ? card_form($p) : $p; $er = [];
  if ($post) {
    [$in, $d, $er] = card_check($id);
    if (!$er) { card_save($id, $d, (int) $in['pos']); flash($d['name'] . ($id ? ' was saved.' : ' was added.')); go('nguadmin/cards'); }
    $v = $in + $v;
  }
  view('card-form', $base + ['title' => $id ? 'Edit ' . $p['name'] : 'Add a card', 'id' => $id, 'v' => $v, 'er' => $er, 'slug' => $p['slug'], 'n' => count(all_plans()) + ($id ? 0 : 1)], $er ? 422 : 200);
}
