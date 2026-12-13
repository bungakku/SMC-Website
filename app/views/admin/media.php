<?php /** @var array $items @var string $kind */ ?>
<div class="page-title"><h1>Media library</h1></div>
<nav class="filters"><a href="<?= e(url('admin/media')) ?>" class="<?= $kind === 'image' ? 'on' : '' ?>">Images</a><a href="<?= e(url('admin/media?kind=doc')) ?>" class="<?= $kind === 'doc' ? 'on' : '' ?>">Documents</a></nav>
<div class="upload-box" data-media-upload><label class="btn">Upload files<input type="file" multiple hidden accept="<?= $kind === 'doc' ? '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt' : 'image/*' ?>"></label> <span class="muted small" data-status>JPG, PNG, WebP, GIF images are optimised automatically.</span></div>
<?php if (!$items): ?><p class="empty">No files yet.</p><?php else: ?>
<ul class="media-grid">
<?php foreach ($items as $m): $u = url($m['path']); ?>
  <li>
    <?php if ($kind === 'image'): ?><img src="<?= e(url($m['thumb'] ?: $m['path'])) ?>" alt="" loading="lazy"><?php else: ?><span class="docico"><?= e(file_ext_label($m['path'])) ?></span><?php endif; ?>
    <p title="<?= e($m['title']) ?>"><?= e(mb_strimwidth($m['title'], 0, 28, '…')) ?></p>
    <div class="m-actions"><button type="button" class="btn small ghost" data-copy="<?= e($u) ?>">Copy link</button>
    <form method="post" action="<?= e(url('admin/media/' . $m['id'] . '/delete')) ?>" data-confirm="Delete this file? Pages that use it will show a broken link."><?= csrf_field() ?><button class="btn small danger">Delete</button></form></div>
  </li>
<?php endforeach; ?>
</ul><?php endif; ?>
