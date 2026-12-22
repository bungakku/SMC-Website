<?php
/** @var array $page @var array $errors @var array $old @var string $curl @var array $crumbs @var array $docs */
view('partials/page_head', ['heading' => $page['title'], 'crumbs' => $crumbs, 'showTitle' => page_shows_title($page)]);
$map = (string) setting('map_url', '');
$mapOk = preg_match('#^https://(www\.)?google\.com/maps/embed\?#i', $map) === 1;
?>
<section class="section">
  <div class="container contact-grid">
    <div class="contact-info" data-reveal>
      <?php if (trim(strip_tags((string) $page['body'])) !== ''): ?><div class="prose"><?= body_html($page["body"]) ?></div><?php endif; ?>
      <ul role="list" class="c-list">
        <?php if (setting('address')): ?><li><?= icon('pin') ?><div><strong><?= e(lbl('contact.address')) ?></strong><span><?= nl2br(e(setting('address'))) ?></span></div></li><?php endif; ?>
        <?php if (setting('phone')): ?><li><?= icon('phone') ?><div><strong><?= e(lbl('contact.phone')) ?></strong><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) setting('phone'))) ?>"><?= e(setting('phone')) ?></a></div></li><?php endif; ?>
        <?php if (setting('email')): ?><li><?= icon('mail') ?><div><strong><?= e(lbl('contact.email')) ?></strong><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></div></li><?php endif; ?>
        <?php if (setting('office_hours')): ?><li><?= icon('clock') ?><div><strong><?= e(lbl('contact.hours')) ?></strong><span><?= nl2br(e(setting('office_hours'))) ?></span></div></li><?php endif; ?>
      </ul>
      <?= social_html("dark") ?>
    </div>
    <form class="card form-card" method="post" action="<?= e($curl) ?>#form" id="form" novalidate>
      <?= csrf_field() ?>
      <h2 class="form-title"><?= e(lbl('contact.form_title')) ?></h2>
      <?php if ($errors): ?><div class="notice err" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <div class="form-grid">
        <div class="field"><label for="c_name"><?= e(lbl('contact.f_name')) ?> *</label><input id="c_name" name="name" value="<?= e($old['name']) ?>" required maxlength="120" autocomplete="name"></div>
        <div class="field"><label for="c_email"><?= e(lbl('contact.f_email')) ?> *</label><input id="c_email" type="email" name="email" value="<?= e($old['email']) ?>" required maxlength="190" autocomplete="email"></div>
        <div class="field"><label for="c_phone"><?= e(lbl('contact.f_phone')) ?></label><input id="c_phone" name="phone" value="<?= e($old['phone']) ?>" maxlength="40" autocomplete="tel"></div>
        <div class="field"><label for="c_subject"><?= e(lbl('contact.f_subject')) ?></label><input id="c_subject" name="subject" value="<?= e($old['subject']) ?>" maxlength="200"></div>
      </div>
      <div class="field"><label for="c_msg"><?= e(lbl('contact.f_message')) ?> *</label><textarea id="c_msg" name="message" rows="6" required maxlength="3000"><?= e($old['message']) ?></textarea></div>
      <div class="hp" aria-hidden="true"><label>Leave empty <input name="website" tabindex="-1" autocomplete="off"></label></div>
      <button class="btn btn-lg" type="submit"><?= e(lbl('contact.send')) ?> <?= icon('arrow') ?></button>
    </form>
  </div>
  <?php if ($mapOk): ?><div class="container map" data-reveal><iframe src="<?= e($map) ?>" title="<?= e(lbl('contact.map_title')) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div><?php endif; ?>
  <div class="container"><?php view('partials/docs', ['docs' => $docs]); ?></div>
</section>
