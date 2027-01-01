<?php
/* Article HTML from the editor. Saved only after clean_html(), so a pasted template cannot bring scripts or break the page. */
const RICH_TAGS = ['p','br','hr','h2','h3','h4','b','strong','i','em','u','s','sub','sup','small','mark','blockquote','ul','ol','li','a','img','figure','figcaption','div','section','article','span','table','thead','tbody','tfoot','tr','th','td','caption','pre','code'];
const RICH_DROP = ['script','style','iframe','object','embed','input','button','select','textarea','svg','math','template','noscript','link','meta','base','title','head','video','audio','canvas'];
const RICH_CLASS = ['cols','cols3','w-l','w-r','box','im-l','im-r','im-c','im-s'];
const RICH_CSS = '/^(color|background(-color)?|text-(align|decoration|transform)|font-(size|weight|style)|line-height|letter-spacing|(margin|padding)(-(top|right|bottom|left))?|border(-(top|right|bottom|left|color|width|style|radius|collapse|spacing))?|(min-|max-)?(width|height)|display|flex(-(wrap|direction|grow|shrink|basis))?|(row-|column-)?gap|grid-template-columns|justify-content|align-(items|self)|vertical-align|float|clear|box-shadow|list-style-type|object-fit|aspect-ratio|white-space)$/';

function clean_css(string $s): string {
  $o = [];
  foreach (explode(';', $s) as $r) {
    [$k, $v] = array_pad(array_map('trim', explode(':', $r, 2)), 2, ''); $k = strtolower($k);
    if ($v === '' || !preg_match(RICH_CSS, $k) || !preg_match('~^[\w\s#%.,()/+*!-]{1,200}$~', $v) || preg_match('~url|expression|script|attr\s*\(|(^|[\s(])-\d~i', $v)) continue;
    $o[] = "$k: $v";
  }
  return implode('; ', $o);
}
function clean_html(string $h): string {
  $h = preg_replace(['~<head\b.*?</head>~is', '~<!doctype[^>]*>|</?(html|body)\b[^>]*>~i'], '', $h) ?? ''; // a whole page was pasted
  $d = new DOMDocument(); $was = libxml_use_internal_errors(true);
  $d->loadHTML('<?xml encoding="utf-8"?><html><body>' . $h . '</body></html>', LIBXML_NONET); libxml_clear_errors(); libxml_use_internal_errors($was);
  $b = $d->getElementsByTagName('body')->item(0); if (!$b) return '';
  $walk = function (DOMNode $n) use (&$walk, $d) {
    foreach (iterator_to_array($n->childNodes) as $c) {
      if ($c instanceof DOMText && !$c instanceof DOMCdataSection) continue;
      if (!$c instanceof DOMElement) { $n->removeChild($c); continue; }
      $t = strtolower($c->tagName);
      if (in_array($t, RICH_DROP, true)) { $n->removeChild($c); continue; }
      $walk($c);
      if ($t === 'h1') { $x = $d->createElement('h2'); while ($c->firstChild) $x->appendChild($c->firstChild); foreach (['style','class'] as $a) if ($c->hasAttribute($a)) $x->setAttribute($a, $c->getAttribute($a)); $n->replaceChild($x, $c); $c = $x; $t = 'h2'; }
      if (!in_array($t, RICH_TAGS, true)) { while ($c->firstChild) $n->insertBefore($c->firstChild, $c); $n->removeChild($c); continue; }
      foreach (iterator_to_array($c->attributes) as $a) {
        $k = strtolower($a->name); $v = trim($a->value); $keep = null;
        if ($k === 'style') $keep = clean_css($v) ?: null;
        elseif ($k === 'class') $keep = implode(' ', array_intersect(preg_split('/\s+/', $v), RICH_CLASS)) ?: null;
        elseif ($t === 'a' && $k === 'href') $keep = preg_match('~^(https?://|mailto:|tel:|#|/(?!/))~i', $v) ? $v : null;
        elseif ($t === 'img' && $k === 'src') $keep = preg_match('~(?:^|/)uploads/([a-f0-9]{20}\.webp)$~', $v, $m) ? 'uploads/' . $m[1] : (preg_match('~(?:^|/)assets/cms-picture\.svg~', $v) ? 'assets/cms-picture.svg' : (preg_match('~^https://~i', $v) ? $v : null));
        elseif ($t === 'img' && $k === 'alt') $keep = $v;
        elseif (($t === 'img' && in_array($k, ['width','height'], true)) || (in_array($t, ['td','th'], true) && in_array($k, ['colspan','rowspan'], true)) || ($t === 'ol' && $k === 'start')) $keep = preg_match('/^\d{1,4}$/', $v) ? $v : null;
        if ($keep === null) $c->removeAttributeNode($a); else $c->setAttribute($a->name, $keep);
      }
      if ($t === 'img') { if (!$c->hasAttribute('src')) { $n->removeChild($c); continue; } if (!$c->hasAttribute('alt')) $c->setAttribute('alt', ''); $c->setAttribute('loading', 'lazy'); }
      if ($t === 'a' && preg_match('~^https?://~i', $c->getAttribute('href'))) $c->setAttribute('rel', 'noopener nofollow');
    }
  };
  $walk($b); $o = ''; foreach ($b->childNodes as $c) $o .= $d->saveHTML($c);
  return trim($o);
}
/** Saved pictures have no site address in them, so posts keep working when the site moves. On the website each table also gets a box that can scroll sideways. */
function rich_html(string $h, bool $site = false): string {
  $h = str_replace(['src="uploads/', 'src="assets/'], ['src="' . url('uploads/'), 'src="' . url('assets/')], $h);
  // reads whole tags, so a word inside a picture description or a link is never changed
  return $site ? preg_replace_callback('~<(/?)([a-z][a-z0-9]*+)(?:[^"\'>]++|"[^"]*+"|\'[^\']*+\')*+>~i', fn($m) => strtolower($m[2]) !== 'table' ? $m[0] : ($m[1] ? '</table></div>' : '<div class="tbl">' . $m[0]), $h) ?? $h : $h;
}
function rich_text(string $h): string { return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $h)), ENT_QUOTES, 'UTF-8'))); }
function rich_images(string $h): array { preg_match_all('~uploads/([a-f0-9]{20}\.webp)~', $h, $m); return array_unique($m[1]); }
