<?php /** @var array $files */ ?>
<div class="page-title"><h1>Database backups</h1></div>
<p class="intro">A backup contains all pages, posts, ticker items, settings, users and exam results. Uploaded photos and documents are stored in the <code>uploads/</code> folder – download that folder separately from Hostinger File Manager.</p>
<form method="post"><?= csrf_field() ?><button class="btn" type="submit">Create backup now</button></form>
<h2>Saved backups</h2>
<?php if (!$files): ?><p class="empty">No backups yet.</p><?php else: ?>
<div class="tbl-wrap"><table class="tbl"><thead><tr><th>File</th><th>Created</th><th>Size</th><th class="r">Download</th></tr></thead><tbody>
<?php foreach ($files as $f): ?><tr><td><code><?= e($f['name']) ?></code></td><td><?= e(date('d M Y, H:i', $f['time'])) ?></td><td><?= e(number_format($f['size'] / 1024, 1)) ?> KB</td><td class="r"><a class="btn small" href="<?= e(url('admin/backup/download/' . $f['name'])) ?>">Download</a></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<p class="muted small">The last 20 backups are kept on the server. For automatic daily backups see docs/DATABASE.md (Hostinger Cron Job).</p>
