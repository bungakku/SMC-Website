<?php /* Home section: cta. Needs: $contact, $adm */ ?>
<?php if ($contact || $adm): ?>
<section class="cta">
  <div class="container cta-in" data-reveal>
    <div>
      <h2><?= e(lbl('home.cta_title')) ?></h2>
      <p><?= e(lbl('home.cta_text')) ?></p>
    </div>
    <div class="cta-btns">
      <?php if ($adm): ?><a class="btn btn-accent" href="<?= e(page_url($adm)) ?>"><?= e($adm['title']) ?> <?= icon('arrow') ?></a><?php endif; ?>
      <?php if ($contact): ?><a class="btn btn-light" href="<?= e(page_url($contact)) ?>"><?= e($contact['title']) ?></a><?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>
