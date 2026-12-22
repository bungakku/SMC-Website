<?php /** @var array $docs */ if (!empty($docs)): ?>
<section class="docs" aria-labelledby="docs-h">
  <h2 id="docs-h"><?= e(lbl('docs.title')) ?></h2>
  <ul role="list" class="doc-list">
    <?php foreach ($docs as $d): $ext = file_ext_label($d['url']); $isFile = $ext !== 'LINK'; ?>
    <li>
      <a href="<?= e(media_url($d['url'])) ?>" target="_blank" rel="noopener noreferrer"<?= $isFile ? ' download' : '' ?>>
        <span class="doc-badge"><?= e($ext) ?></span>
        <span class="doc-title"><?= e($d['title']) ?></span>
        <?= icon($isFile ? 'file' : 'link') ?>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
