<?php /** @var string $err @var string $email */
$siteName = (string) setting('site_name', 'School'); ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>Sign in – <?= e($siteName) ?></title><link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>"></head>
<body class="login-body">
<main class="login-card">
  <?php if (setting('logo')): ?><img src="<?= e(media_url((string) setting('logo'))) ?>" alt="" width="72" height="72"><?php endif; ?>
  <h1><?= e($siteName) ?></h1><p class="muted">Admin sign in</p>
  <?php if ($err): ?><p class="flash err" role="alert"><?= e($err) ?></p><?php endif; ?>
  <form method="post" autocomplete="on">
    <?= csrf_field() ?>
    <div class="field"><label for="login">User ID or email</label><input id="login" type="text" name="login" value="<?= e($email) ?>" required autofocus autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="190"></div>
    <div class="field"><label for="pw">Password</label><input id="pw" type="password" name="password" required autocomplete="current-password"></div>
    <button class="btn block" type="submit">Sign in</button>
  </form>
  <p class="muted small"><a href="<?= e(url('')) ?>">&larr; Back to website</a></p>
</main></body></html>
