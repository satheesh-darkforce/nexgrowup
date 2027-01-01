<?php
/* The blog and stock news editors at /nguadmin/blog and /nguadmin/news. */
const POST_KINDS = ['blog' => ['Blog', 'article', 'blogs'], 'news' => ['Stock news', 'news item', 'news']];

/** Re-encodes an uploaded picture, which also drops anything hidden in the file. Returns [file name, error]. */
function post_image(array $f, int $mw = 600, int $mh = 300): array {
  if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE || $f['size'] > 5 * 1048576) return ['', 'Use a picture of 5 MB or less.'];
  if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return ['', 'The picture did not upload. Try again.'];
  if (!function_exists('imagewebp')) return ['', 'This server cannot process pictures. Ask your host to switch on the PHP GD extension.'];
  $i = @getimagesize($f['tmp_name']);
  if (!$i || !in_array($i[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return ['', 'Use a JPG, PNG or WebP picture.'];
  if ($i[0] < $mw || $i[1] < $mh) return ['', "Use a picture at least $mw x $mh pixels. This one is {$i[0]} x {$i[1]}."];
  if ($i[0] * $i[1] > 25000000) return ['', 'This picture has too many pixels. Use one up to 6000 x 4000.'];
  @ini_set('memory_limit', '512M');
  $im = @imagecreatefromstring(file_get_contents($f['tmp_name'])); if (!$im) return ['', 'This picture could not be read. Try another one.'];
  if (!imageistruecolor($im)) imagepalettetotruecolor($im);
  if ($i[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) { $o = @exif_read_data($f['tmp_name'])['Orientation'] ?? 1; if ($r = [3=>180, 6=>-90, 8=>90][$o] ?? 0) $im = imagerotate($im, $r, 0); }
  if (imagesx($im) > 1600) $im = imagescale($im, 1600);
  $dir = __DIR__ . '/../uploads'; $n = bin2hex(random_bytes(10)) . '.webp';
  if (!is_dir($dir) && !@mkdir($dir)) return ['', 'The uploads folder cannot be created. Make the site folder writable.'];
  imagesavealpha($im, true); return @imagewebp($im, "$dir/$n", 82) ? [$n, ''] : ['', 'The picture could not be saved. Make the uploads folder writable.'];
}
/** Pictures placed inside the text. Answers the editor with JSON. */
function media_upload(): never {
  $f = $_FILES['file'] ?? null; [$n, $e] = is_array($f) && is_int($f['error']) ? post_image($f, 40, 40) : ['', 'No picture was received.'];
  http_response_code($e ? 422 : 200); header('Content-Type: application/json'); exit(json_encode($e ? ['error' => $e] : ['location' => url("uploads/$n")]));
}
/** Deletes the given pictures if no post uses them, and uploads from abandoned posts after a day. */
function post_images_tidy(array $names): void {
  $used = []; foreach (rows('SELECT image, body FROM posts') as $r) foreach ([(string) $r['image'], ...rich_images((string) $r['body'])] as $n) $used[$n] = 1;
  foreach (glob(__DIR__ . '/../uploads/*.webp') ?: [] as $f) if (filemtime($f) < time() - 86400) $names[] = basename($f);
  foreach (array_unique(array_filter($names)) as $n) if (!isset($used[$n])) post_image_drop($n);
}
function post_image_drop(string $n): void { if (preg_match('/^[a-f0-9]{20}\.webp$/', $n)) @unlink(__DIR__ . "/../uploads/$n"); }

/** Checks the submitted post. Returns [what was typed, clean row, errors by field]. */
function post_check(string $kind, int $id): array {
  $er = []; $in = [];
  foreach (['title'=>300,'summary'=>500,'tags'=>200,'image_alt'=>300,'source'=>200,'source_url'=>600,'created'=>20,'draft'=>1] as $f => $m) $in[$f] = trim(preg_replace('/\s+/u', ' ', inp($f, $m)));
  $raw = is_string($_POST['body'] ?? null) ? $_POST['body'] : ''; $in['body'] = strlen($raw) > 400000 ? '' : clean_html($raw); $d = $in;
  $len = function (string $f, string $what, int $min, int $max) use ($in, &$er) { $n = mb_strlen($in[$f]); if (!$n) $er[$f] = "Enter $what."; elseif ($n < $min) $er[$f] = "Use at least $min characters. This has $n."; elseif ($n > $max) $er[$f] = "Use $max characters or fewer. This has $n."; };
  $len('title', 'a title', 5, 120); $len('summary', 'a summary', 20, 220);
  $n = mb_strlen(rich_text($in['body']));
  if (strlen($raw) > 400000 || strlen($in['body']) > 60000) $er['body'] = 'This is too long to save. Shorten it, or split it into two posts.'; elseif (!$n) $er['body'] = 'Enter the text.'; elseif ($n < 50) $er['body'] = "Use at least 50 characters of text. This has $n.";
  elseif (str_contains($in['body'], 'assets/cms-picture.svg')) $er['body'] = 'Replace or remove the sample pictures first.';
  $d['html'] = 1;
  if (!isset($er['title'])) foreach (rows('SELECT id,title FROM posts WHERE type=?', [$kind]) as $o) if ((int) $o['id'] !== $id && mb_strtolower($o['title']) === mb_strtolower($in['title'])) $er['title'] = 'Another post already has this title.';
  $tg = array_values(array_unique(array_filter(array_map('trim', explode(',', $in['tags']))))); $d['tags'] = implode(', ', $tg);
  if (count($tg) > 5) $er['tags'] = 'Use 5 tags or fewer.'; elseif (array_filter($tg, fn($t) => mb_strlen($t) > 25)) $er['tags'] = 'Keep each tag to 25 characters or fewer.';
  if (mb_strlen($in['image_alt']) > 150) $er['image_alt'] = 'Use 150 characters or fewer.';
  if ($kind === 'news') {
    if (mb_strlen($in['source']) > 60) $er['source'] = 'Use 60 characters or fewer.';
    if ($in['source_url'] !== '' && (!filter_var($in['source_url'], FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $in['source_url']))) $er['source_url'] = 'Enter a full link that starts with https://';
    elseif ($in['source_url'] !== '' && $in['source'] === '') $er['source'] = 'Enter the source name for this link.';
  } else $d['source'] = $d['source_url'] = $in['source'] = $in['source_url'] = '';
  $t = DateTime::createFromFormat('!Y-m-d\TH:i', $in['created']);
  if (!$t || $t->format('Y-m-d\TH:i') !== $in['created']) $er['created'] = 'Choose a date and time.'; elseif ($t->format('Y') < 2000 || $t > new DateTime('+1 year')) $er['created'] = 'Choose a date within the next year.'; else $d['created'] = $t->format('Y-m-d H:i');
  $in['draft'] = $d['draft'] = (int) ($in['draft'] === '1');
  return [$in, $d, $er];
}
function post_slug(string $title): string {
  $b = trim(substr(trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-'), 0, 80), '-') ?: 'post'; $s = $b;
  for ($i = 2; row('SELECT id FROM posts WHERE slug=?', [$s]); $i++) $s = "$b-$i";
  return $s;
}
function posts_cms(string $kind, array $seg, bool $post, array $T): never {
  [$name, $one] = POST_KINDS[$kind]; $a = $seg[2] ?? ''; $home = "nguadmin/$kind"; $base = ['T' => $T, 'tab' => $kind, 'kind' => $kind, 'one' => $one];
  if ($a === '' && !$post) view('post-list', $base + ['title' => $name, 'R' => rows('SELECT * FROM posts WHERE type=? ORDER BY created DESC, id DESC', [$kind])]);
  $x = $a === 'new' ? ['id'=>0,'slug'=>'','title'=>'','summary'=>'','body'=>'','tags'=>'','image'=>'','image_alt'=>'','source'=>'','source_url'=>'','draft'=>0,'created'=>date('Y-m-d H:i')] : row('SELECT * FROM posts WHERE id=? AND type=?', [(int) $a, $kind]);
  if (!$x) { warn("That $one does not exist. It may have been deleted."); go($home); }
  $id = (int) $x['id'];
  if ($post && $id && ($seg[3] ?? '') === 'delete') { q('DELETE FROM posts WHERE id=?', [$id]); post_images_tidy([(string) $x['image'], ...rich_images($x['body'])]); flash('"' . $x['title'] . '" was deleted.'); go($home); }
  $v = ['created' => date('Y-m-d\TH:i', strtotime($x['created'])), 'body' => $id && !$x['html'] ? md($x['body']) : $x['body']] + $x; $er = [];
  if ($post) {
    [$in, $d, $er] = post_check($kind, $id); $f = $_FILES['image'] ?? null; $new = '';
    if (is_array($f) && is_int($f['error']) && $f['error'] !== UPLOAD_ERR_NO_FILE) {
      if (!$er) { [$new, $e] = post_image($f); if ($e) $er['image'] = $e; } else $er['image'] = 'Choose the picture again after correcting the other fields.';
    }
    if (!$er) {
      $d['image'] = $new ?: (!empty($_POST['image_off']) ? '' : (string) $x['image']); if ($d['image'] === '') $d['image_alt'] = '';
      if ($id) q('UPDATE posts SET ' . implode(',', array_map(fn($k) => "$k=?", array_keys($d))) . ' WHERE id=?', [...array_values($d), $id]);
      else $id = ins('posts', $d + ['slug' => post_slug($d['title']), 'type' => $kind, 'is_sample' => 0]);
      post_images_tidy([(string) $x['image'], ...rich_images($x['body'])]);
      flash('"' . $d['title'] . '" ' . ($d['draft'] ? 'was saved as a draft.' : ($d['created'] > date('Y-m-d H:i') ? 'is scheduled for ' . date('j M Y, g:i A', strtotime($d['created'])) . '.' : 'is published.')));
      go($d['draft'] ? "$home/$id" : $home);
    }
    $v = $in + $v;
  }
  view('post-form', $base + ['title' => ($id ? 'Edit ' : 'Add ') . $one, 'id' => $id, 'v' => $v, 'er' => $er, 'x' => $x], $er ? 422 : 200);
}
