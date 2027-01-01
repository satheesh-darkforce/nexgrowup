<h1><?= e($title) ?></h1><p class="lede"><?= $setup ? 'Open storage/setup-key.txt on your server and paste the key here. It proves this is your site.' : 'Edit your plan cards, blog, stock news and site settings.' ?></p>
<form class="form" method="post" action="<?= url($setup ? 'nguadmin/setup' : 'nguadmin/login') ?>"><?= csrf() ?>
<?php if ($setup) fd('key', 'Setup key', '', [], ['attr' => 'placeholder="Paste the key from setup-key.txt" required autocomplete="off"']);
fd('user', 'Username', $user ?? '', [], ['attr' => 'placeholder="' . ($setup ? 'Choose a username' : 'Enter your username') . '" required maxlength="100" autocapitalize="none" spellcheck="false" autocomplete="username"']);
fd('pass', 'Password', '', [], ['type' => 'password', 'help' => $setup ? 'At least 10 characters.' : '', 'attr' => 'placeholder="' . ($setup ? 'Choose a password' : 'Enter your password') . '" required maxlength="72" ' . ($setup ? 'minlength="10" autocomplete="new-password"' : 'autocomplete="current-password"')]) ?>
<button class="btn"><?= $setup ? 'Create login' : 'Log in' ?></button></form>
