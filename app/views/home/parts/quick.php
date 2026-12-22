<?php /* Home section: quick. Needs: $quick, $qIcons */ ?>
<?php if ($quick): ?>
<section class="quick container" aria-label="Quick links">
  <ul role="list">
    <?php foreach (array_slice($quick, 0, 6) as $i => $q): ?>
    <li data-reveal>
      <a href="<?= e(media_url($q['url'])) ?>">
        <span class="q-ic"><?= icon($qIcons[$i % count($qIcons)]) ?></span>
        <span class="q-t"><?= e($q['title']) ?></span>
        <?= icon('arrow', 'q-arrow') ?>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
