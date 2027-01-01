<?php
/* Building blocks shared by every admin page: icons, form fields, switches and empty lists. */

function ic(string $n): string {
  static $d = [
    'cards' => '<rect x="3" y="7.500" width="13.500" height="13" rx="3"/><path d="M7.500 3.500H17A3.500 3.500 0 0 1 20.500 7v9"/>',
    'post' => '<rect x="4" y="3" width="16" height="18" rx="3.500"/><path d="M8 8.200h8M8 12h8M8 15.800h4.500"/>',
    'news' => '<path d="M4 6a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v11.500a2.500 2.500 0 0 0 2.500 2.500H6.500A2.500 2.500 0 0 1 4 17.500z"/><path d="M17 9h1.500a2 2 0 0 1 2 2v6.500a2 2 0 0 1-1 2.500M7.700 8.200h5.600M7.700 12h5.600M7.700 15.800h3"/>',
    'tune' => '<path d="M4 7.500h8.500M18.500 7.500H20M4 16.500h1.500M11.500 16.500H20"/><circle cx="15.500" cy="7.500" r="2.800"/><circle cx="8.500" cy="16.500" r="2.800"/>',
    'lock' => '<rect x="4.500" y="10.500" width="15" height="10" rx="3"/><path d="M8 10.500V8a4 4 0 0 1 8 0v2.500M12 14.500v2"/>',
    'out' => '<path d="M14 4h6v6M20 4l-9 9M18.500 14v3.500a2.500 2.500 0 0 1-2.500 2.500H6.500A2.500 2.500 0 0 1 4 17.500V8a2.500 2.500 0 0 1 2.500-2.500H10"/>',
    'exit' => '<path d="M10 4H7a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h3M15.500 16.500L20 12l-4.500-4.500M20 12H9.500"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'back' => '<path d="M11 5.500L4.500 12l6.500 6.500M5 12h14.500"/>',
    'pen' => '<path d="M4 20l1-4.300L16.200 4.500a1.800 1.800 0 0 1 2.600 0l.7.700a1.800 1.800 0 0 1 0 2.600L8.300 19z"/><path d="M14 6.700l3.300 3.300"/>',
    'eye' => '<path d="M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12z"/><circle cx="12" cy="12" r="3"/>',
    'bin' => '<path d="M4 6.500h16M9 6.500V5a1.500 1.500 0 0 1 1.500-1.500h3A1.500 1.500 0 0 1 15 5v1.500M6 6.500l.8 12a2 2 0 0 0 2 2h6.400a2 2 0 0 0 2-2l.8-12M10 11v5M14 11v5"/>',
    'find' => '<circle cx="11" cy="11" r="6.500"/><path d="M16 16l4.500 4.500"/>',
    'image' => '<rect x="3.500" y="4.500" width="17" height="15" rx="3"/><circle cx="9" cy="10" r="1.600"/><path d="M4 17.500l4.500-4.200 3.500 3.200 3.500-3.500 5 4.500"/>',
    'check' => '<path d="M5 12.500l4.500 4.500L19 7.500"/>',
    'alert' => '<circle cx="12" cy="12" r="9"/><path d="M12 7.500v5.500M12 16.300v.1"/>',
    'x' => '<path d="M6.500 6.500l11 11M17.500 6.500l-11 11"/>',
    'home' => '<rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/>',
    'pulse' => '<path d="M3 12.500h4l3-8 4 15 3-7h4"/>',
    'date' => '<rect x="4" y="5" width="16" height="15.500" rx="3"/><path d="M4 10h16M8.500 3v4M15.500 3v4"/>',
    'up' => '<path d="M3.500 17l6-6 4 4 7-7.500M15 7h5.500v5.500"/>',
    'people' => '<circle cx="9" cy="8.500" r="3.500"/><path d="M3 19.500c0-3.300 2.700-5.500 6-5.500s6 2.200 6 5.500M15.500 5.300a3.500 3.500 0 0 1 0 6.400M17.500 14.500c2.100.7 3.500 2.600 3.500 5"/>',
    'flag' => '<path d="M5.500 21V4M5.500 5c4-2 7 2 13 0v9c-6 2-9-2-13 0"/>',
    'inbox' => '<path d="M4 13.500L6.300 6a2.500 2.500 0 0 1 2.400-1.800h6.600A2.500 2.500 0 0 1 17.700 6L20 13.500v3.500a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3zM4 13.500h4.500l1.500 2.500h4l1.500-2.500H20"/>',
    'bill' => '<path d="M5.500 3.500h13v17l-2.200-1.500-2.100 1.500-2.200-1.500-2.200 1.500-2.100-1.500-2.200 1.500zM9 8.500h6M9 12.500h6"/>',
  ];
  return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">' . ($d[$n] ?? $d['post']) . '</svg>';
}

/**
 * One form field: label, control, help text and error.
 * $o: type (text, area, select or any input type), attr, help, pre, suf, opts, class, opt (true shows "optional").
 */
function fd(string $f, string $label, $v, array $er = [], array $o = []): void {
  $t = $o['type'] ?? 'text'; $bad = $er[$f] ?? ''; $id = $o['id'] ?? $f;
  $a = 'id="' . $id . '" name="' . $f . '" aria-describedby="' . (empty($o['help']) ? '' : "h_$id ") . "e_$id\"" . ($bad ? ' aria-invalid="true"' : '') . ' ' . ($o['attr'] ?? ''); ?>
<div class="fd <?= $o['class'] ?? '' ?>"><label for="<?= $id ?>"><?= e($label) ?><?php if (!empty($o['opt'])): ?> <i>optional</i><?php endif ?></label>
<?php if ($t === 'area'): ?><textarea <?= $a ?>><?= e($v) ?></textarea>
<?php elseif ($t === 'select'): ?><select <?= $a ?>><?php foreach ($o['opts'] as $k => $l): ?><option value="<?= e($k) ?>" <?= (string) $k === (string) $v ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach ?></select>
<?php elseif (isset($o['pre']) || isset($o['suf'])): ?><span class="aff"><?php if (isset($o['pre'])): ?><span aria-hidden="true"><?= e($o['pre']) ?></span><?php endif ?><input type="<?= $t ?>" value="<?= e($v) ?>" <?= $a ?>><?php if (isset($o['suf'])): ?><span aria-hidden="true"><?= e($o['suf']) ?></span><?php endif ?></span>
<?php elseif ($t === 'password'): ?><span class="aff"><input type="password" <?= $a ?>><button type="button" class="see" aria-label="Show password" aria-pressed="false"><?= ic('eye') ?></button></span>
<?php else: ?><input type="<?= $t ?>" value="<?= e($v) ?>" <?= $a ?>>
<?php endif; if (!empty($o['help'])): ?><small class="help" id="h_<?= $id ?>"><?= e($o['help']) ?></small><?php endif ?><span class="er" id="e_<?= $id ?>"><?= e($bad) ?></span></div><?php }

/** An on and off switch with a title and a line of help. */
function sw(string $f, string $label, string $help, bool $on): void { ?>
<label class="sw" for="<?= $f ?>"><span><b><?= e($label) ?></b><small><?= e($help) ?></small></span><input type="checkbox" role="switch" id="<?= $f ?>" name="<?= $f ?>" value="1" <?= $on ? 'checked' : '' ?>><i aria-hidden="true"></i></label><?php }

function none(string $icon, string $h, string $p, string $href, string $btn): void { ?>
<div class="none"><span class="tile"><?= ic($icon) ?></span><h2><?= e($h) ?></h2><p><?= e($p) ?></p><a class="btn" href="<?= $href ?>"><?= ic('plus') ?><?= e($btn) ?></a></div><?php }

/** Shown above a form that was sent back. */
function not_saved(array $er): void { if ($er): ?><p class="oops" role="alert"><?= ic('alert') ?><span><b>Not saved.</b> <?= count($er) === 1 ? '1 field needs' : count($er) . ' fields need' ?> a correction.</span></p><?php endif; }
