<?php /** @var array $errors @var array $u */ ?>
<div class="page-title"><h1>My account</h1></div>
<p class="intro">Signed in as <strong><?= e($u['name']) ?></strong> (<?= e(($u['username'] ?? '') !== '' ? 'User ID: ' . $u['username'] . ' · ' : '') . $u['email'] ?>).</p>
<?php if ($errors): ?><div class="flash err" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="form narrow" autocomplete="off">
  <?= csrf_field() ?>
  <h2>Change password</h2>
  <div class="field"><label for="cur">Current password</label><input id="cur" type="password" name="current" required autocomplete="current-password"></div>
  <div class="field"><label for="new">New password</label><input id="new" type="password" name="new" required autocomplete="new-password"><small class="help">At least 10 characters, with letters and numbers.</small></div>
  <div class="field"><label for="conf">Repeat new password</label><input id="conf" type="password" name="confirm" required autocomplete="new-password"></div>
  <div class="form-actions"><button class="btn" type="submit">Update password</button></div>
</form>
