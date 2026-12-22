<?php /** @var array $groups @var array $defs */
$byGroup = [];
foreach ($defs as $key => $d) {
    $byGroup[$d['g']][$key] = $d;
}
$changed = 0;
foreach ($defs as $key => $d) {
    if (labels_current($key) !== '') {
        $changed++;
    }
}
?>
<div class="page-title"><h1>Texts &amp; labels</h1></div>
<p class="help">Change the headings, button names and short messages that visitors see. Leave a box empty to keep the standard wording. Page titles and menu names are edited in <a href="<?= e(url('admin/c/pages')) ?>">Pages</a>; the school name, tagline and motto in <a href="<?= e(url('admin/settings')) ?>">Site settings</a>.</p>

<div class="lbl-bar">
  <div class="field lbl-search">
    <label for="lbl-q">Find a text</label>
    <input type="search" id="lbl-q" data-lbl-filter placeholder="e.g. gallery, send, notices" autocomplete="off">
  </div>
  <p class="lbl-count" id="lbl-count" aria-live="polite"><?= (int) $changed ?> changed from the default</p>
</div>

<form method="post" class="form lbl-form" novalidate id="lbl-form">
  <?= csrf_field() ?>
  <?php $first = true; foreach ($groups as $gid => [$gtitle, $ghelp]): if (empty($byGroup[$gid])) { continue; }
    $n = 0; foreach ($byGroup[$gid] as $k => $_) { if (labels_current($k) !== '') { $n++; } } ?>
  <details class="lbl-group" data-lbl-group <?= $first ? 'open' : '' ?>>
    <summary><span><?= e($gtitle) ?></span><small><?= count($byGroup[$gid]) ?> texts<?= $n ? ' · ' . $n . ' changed' : '' ?></small></summary>
    <p class="help"><?= e($ghelp) ?></p>
    <?php foreach ($byGroup[$gid] as $key => $d):
        $id = 'lb-' . str_replace('.', '-', $key);
        $cur = labels_current($key);
        $def = (string) $d['d'];
    ?>
    <div class="lbl-row" data-lbl-row data-search="<?= e(mb_strtolower($d['w'] . ' ' . $def . ' ' . $cur)) ?>">
      <label for="<?= e($id) ?>"><?= e($d['w']) ?></label>
      <div class="lbl-in">
        <input type="text" id="<?= e($id) ?>" name="lb[<?= e($key) ?>]" value="<?= e($cur) ?>" placeholder="<?= e($def !== '' ? $def : '(none)') ?>" maxlength="<?= (int) $d['max'] ?>" autocomplete="off" data-lbl-input>
        <button type="button" class="lbl-reset" data-lbl-reset aria-label="Use the default for: <?= e($d['w']) ?>" title="Use the default wording">&#8634;</button>
      </div>
      <p class="help"><?php if ($def !== ''): ?>Default: <b><?= e($def) ?></b><?php else: ?>Default: empty<?php endif; ?><?php if (!empty($d['tok'])): ?> · Keep the placeholders: <?= e($d['tok']) ?><?php endif; ?><?php if (!empty($d['hint'])): ?> · <?= e($d['hint']) ?><?php endif; ?></p>
    </div>
    <?php endforeach; ?>
  </details>
  <?php $first = false; endforeach; ?>
  <p class="help lbl-none" id="lbl-none" hidden>No text matches your search.</p>
  <div class="form-actions"><button class="btn" type="submit">Save texts</button></div>
</form>

<form method="post" class="lbl-resetall" data-confirm="Put every heading, button and message back to the standard wording?">
  <?= csrf_field() ?>
  <button class="btn btn-ghost btn-sm" type="submit" name="reset_all" value="1">Reset all texts to the defaults</button>
</form>
