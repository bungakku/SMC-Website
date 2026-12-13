<?php /** @var array $m */ ?>
<div class="page-title"><h1>Message</h1><a class="btn ghost" href="<?= e(url('admin/messages')) ?>">&larr; All messages</a></div>
<div class="panel">
  <dl class="kv"><dt>Name</dt><dd><?= e($m['name']) ?></dd><dt>Email</dt><dd><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></dd>
  <?php if ($m['phone']): ?><dt>Phone</dt><dd><?= e($m['phone']) ?></dd><?php endif; ?>
  <dt>Subject</dt><dd><?= e($m['subject'] ?: '—') ?></dd><dt>Received</dt><dd><?= e(fmt_date($m['created_at'], 'd M Y, H:i')) ?></dd></dl>
  <p class="msg-body"><?= nl2br(e($m['message'])) ?></p>
  <p><a class="btn" href="mailto:<?= e($m['email']) ?>?subject=<?= e(rawurlencode('Re: ' . ($m['subject'] ?: 'Your message'))) ?>">Reply by email</a></p>
</div>
