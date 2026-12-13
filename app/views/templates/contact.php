<?php
/** @var array $page @var array $errors @var array $old @var string $curl @var array $crumbs @var array $docs */
view('partials/page_head', ['heading' => $page['title'], 'crumbs' => $crumbs]);
$map = (string) setting('map_url', '');
$mapOk = preg_match('#^https://(www\.)?google\.com/maps/embed\?#i', $map) === 1;
$soc = ['facebook' => 'fb', 'instagram' => 'ig', 'youtube' => 'yt'];
?>
<section class="section">
  <div class="container contact-grid">
    <div class="contact-info" data-reveal>
      <?php if (trim(strip_tags((string) $page['body'])) !== ''): ?><div class="prose"><?= $page['body'] ?></div><?php endif; ?>
      <ul role="list" class="c-list">
        <?php if (setting('address')): ?><li><?= icon('pin') ?><div><strong>Address</strong><span><?= nl2br(e(setting('address'))) ?></span></div></li><?php endif; ?>
        <?php if (setting('phone')): ?><li><?= icon('phone') ?><div><strong>Phone</strong><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) setting('phone'))) ?>"><?= e(setting('phone')) ?></a></div></li><?php endif; ?>
        <?php if (setting('email')): ?><li><?= icon('mail') ?><div><strong>Email</strong><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></div></li><?php endif; ?>
        <?php if (setting('office_hours')): ?><li><?= icon('clock') ?><div><strong>Office hours</strong><span><?= nl2br(e(setting('office_hours'))) ?></span></div></li><?php endif; ?>
      </ul>
      <div class="social dark"><?php foreach ($soc as $k => $ic): if (setting($k)): ?><a href="<?= e(setting($k)) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e(ucfirst($k)) ?>"><?= icon($ic) ?></a><?php endif; endforeach; ?></div>
    </div>
    <form class="card form-card" method="post" action="<?= e($curl) ?>#form" id="form" novalidate>
      <?= csrf_field() ?>
      <h2 class="form-title">Send us a message</h2>
      <?php if ($errors): ?><div class="notice err" role="alert"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
      <div class="form-grid">
        <div class="field"><label for="c_name">Your name *</label><input id="c_name" name="name" value="<?= e($old['name']) ?>" required maxlength="120" autocomplete="name"></div>
        <div class="field"><label for="c_email">Email *</label><input id="c_email" type="email" name="email" value="<?= e($old['email']) ?>" required maxlength="190" autocomplete="email"></div>
        <div class="field"><label for="c_phone">Phone</label><input id="c_phone" name="phone" value="<?= e($old['phone']) ?>" maxlength="40" autocomplete="tel"></div>
        <div class="field"><label for="c_subject">Subject</label><input id="c_subject" name="subject" value="<?= e($old['subject']) ?>" maxlength="200"></div>
      </div>
      <div class="field"><label for="c_msg">Message *</label><textarea id="c_msg" name="message" rows="6" required maxlength="3000"><?= e($old['message']) ?></textarea></div>
      <div class="hp" aria-hidden="true"><label>Leave empty <input name="website" tabindex="-1" autocomplete="off"></label></div>
      <button class="btn btn-lg" type="submit">Send message <?= icon('arrow') ?></button>
    </form>
  </div>
  <?php if ($mapOk): ?><div class="container map" data-reveal><iframe src="<?= e($map) ?>" title="School location map" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div><?php endif; ?>
  <div class="container"><?php view('partials/docs', ['docs' => $docs]); ?></div>
</section>
