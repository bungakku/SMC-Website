<?php
/** @var array $vals saved overrides @var array $pages [[title,url]] */
$groups = ap_groups();
$all = ap_controls();
$devNames = ['d' => 'Desktop', 't' => 'Tablet', 'm' => 'Mobile'];

$unit = fn(array $c) => (string) ($c['u'] ?? '');
$hintTxt = function (array $c, int $i): string {
    $h = $c['hint'][$i] ?? null;
    return $h === null ? 'Auto' : 'Auto (' . $h . ')';
};

$numInput = function (string $name, string $id, array $c, string $val, string $ph, string $label) {
    ob_start(); ?>
    <input type="number" id="<?= e($id) ?>" name="ap[<?= e($name) ?>]" class="apc-num" value="<?= e($val) ?>" placeholder="<?= e($ph) ?>" min="<?= e($c['min']) ?>" max="<?= e($c['max']) ?>" step="<?= e($c['step']) ?>" inputmode="decimal" aria-label="<?= e($label) ?>">
    <?php return ob_get_clean();
};

$selectInput = function (string $name, string $id, array $c, string $val, bool $blank, string $label) {
    $opts = $c['o'];
    ob_start(); ?>
    <select id="<?= e($id) ?>" name="ap[<?= e($name) ?>]" class="apc-sel" aria-label="<?= e($label) ?>">
      <?php if ($blank): ?><option value="">Auto</option><?php endif; ?>
      <?php foreach ($opts as $k => $lab):
        if (array_is_list($opts)) { $k = $lab; $lab = AP_FONTS[$k][0] ?? ucfirst((string) $k); }
      ?><option value="<?= e((string) $k) ?>" <?= (string) $k === $val ? 'selected' : '' ?>><?= e($lab) ?></option><?php endforeach; ?>
    </select>
    <?php return ob_get_clean();
};
?>
<div class="page-title"><h1>Appearance</h1></div>
<p class="intro">Change colours, fonts, header, menu and layout. The preview on the right updates as you type; nothing goes live until you press <strong>Save changes</strong>. Leave a box empty to keep the school's standard look (&ldquo;Auto&rdquo;).</p>

<div class="ap" data-ap data-draft="<?= e(url('admin/appearance/draft')) ?>">
  <form method="post" class="ap-form" id="ap-form" novalidate>
    <?= csrf_field() ?>
    <div class="ap-scroll">
      <section class="ap-presets" aria-labelledby="ap-pre-h">
        <h2 id="ap-pre-h">Quick colour sets</h2>
        <div class="ap-pre-row">
          <?php foreach (ap_presets() as $pid => $p): $pv = $p['v']; ?>
            <button type="button" class="ap-pre" data-preset="<?= e($pid) ?>"><span class="ap-sw" aria-hidden="true"><i style="background:<?= e($pv['primary'] ?? '#2c3b66') ?>"></i><i style="background:<?= e($pv['accent'] ?? '#c8962e') ?>"></i></span><?= e($p['label']) ?></button>
          <?php endforeach; ?>
        </div>
        <p class="muted small">Fills in the colours below. You can still adjust each one.</p>
      </section>

      <?php $first = true; foreach ($groups as $gid => $gname): ?>
      <details class="ap-group" data-group="<?= e($gid) ?>" <?= $first ? 'open' : '' ?>>
        <summary><span><?= e($gname) ?></span></summary>
        <div class="ap-body">
          <?php foreach ($all as $id => $c): if ($c['g'] !== $gid) { continue; }
            $label = $c['l'];
            $devs = ap_devs($c);
          ?>
            <?php if ($devs): /* ---------- per-device row ---------- */ ?>
              <div class="apc apc-dev" data-id="<?= e($id) ?>" role="group" aria-labelledby="ap-lg-<?= e($id) ?>">
                <div class="apc-head">
                  <span class="apc-lg" id="ap-lg-<?= e($id) ?>"><?= e($label) ?><?php if ($unit($c)): ?> <small>(<?= e($unit($c)) ?>)</small><?php endif; ?></span>
                  <button type="button" class="apc-reset" data-reset aria-label="Reset <?= e($label) ?> to Auto" title="Reset to Auto">&#8634;</button>
                </div>
                <div class="apc-devs cols-<?= count($devs) ?>">
                  <?php foreach ($devs as $i => $d): $key = $id . '_' . $d; $fid = 'ap-' . $key; $v = $vals[$key] ?? ''; ?>
                    <div class="apc-d">
                      <label for="<?= e($fid) ?>"><?= e($devNames[$d]) ?></label>
                      <?php if ($c['t'] === 'num'): ?>
                        <?= $numInput($key, $fid, $c, $v, $hintTxt($c, $i), $label . ' – ' . $devNames[$d]) ?>
                      <?php else: ?>
                        <?= $selectInput($key, $fid, $c, $v, true, $label . ' – ' . $devNames[$d]) ?>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>

            <?php elseif ($c['t'] === 'color'): /* ---------- colour ---------- */
              $fid = 'ap-' . $id; $v = $vals[$id] ?? ''; $res = ap_resolve($id, $vals); ?>
              <div class="apc apc-color" data-id="<?= e($id) ?>" data-def="<?= e((string) ($c['def'] ?? '')) ?>">
                <label for="<?= e($fid) ?>"><?= e($label) ?></label>
                <div class="apc-in">
                  <input type="color" class="apc-pick" value="<?= e($v ?: ($res ?: '#ffffff')) ?>" aria-label="Choose colour for <?= e($label) ?>">
                  <input type="text" id="<?= e($fid) ?>" name="ap[<?= e($id) ?>]" class="apc-hex" value="<?= e($v) ?>" placeholder="<?= e($res ?: 'Default') ?>" maxlength="7" spellcheck="false" autocomplete="off">
                  <button type="button" class="apc-reset" data-reset aria-label="Reset <?= e($label) ?> to default" title="Reset to default">&#8634;</button>
                </div>
                <?php if (!empty($c['h'])): ?><p class="apc-help"><?= e($c['h']) ?></p><?php endif; ?>
                <?php if (!empty($c['k']) && $c['k'][0] === $id): ?><p class="apc-ct" data-ct hidden></p><?php endif; ?>
              </div>

            <?php elseif ($c['t'] === 'num'): /* ---------- single number ---------- */
              $fid = 'ap-' . $id; $v = $vals[$id] ?? ''; ?>
              <div class="apc apc-numrow" data-id="<?= e($id) ?>" data-hint="<?= e((string) ($c['hint'][0] ?? '')) ?>">
                <label for="<?= e($fid) ?>"><?= e($label) ?></label>
                <div class="apc-in">
                  <input type="range" class="apc-range" min="<?= e($c['min']) ?>" max="<?= e($c['max']) ?>" step="<?= e($c['step']) ?>" value="<?= e($v !== '' ? $v : (string) ($c['hint'][0] ?? $c['min'])) ?>" aria-label="<?= e($label) ?> slider" tabindex="-1">
                  <?= $numInput($id, $fid, $c, $v, $hintTxt($c, 0), $label) ?>
                  <span class="apc-unit"><?= e($unit($c)) ?></span>
                  <button type="button" class="apc-reset" data-reset aria-label="Reset <?= e($label) ?> to Auto" title="Reset to Auto">&#8634;</button>
                </div>
                <?php if (!empty($c['h'])): ?><p class="apc-help"><?= e($c['h']) ?></p><?php endif; ?>
              </div>

            <?php elseif ($c['t'] === 'select'): /* ---------- single select ---------- */
              $fid = 'ap-' . $id; $v = $vals[$id] ?? (string) ap_default($c); ?>
              <div class="apc apc-selrow" data-id="<?= e($id) ?>" data-def="<?= e((string) ap_default($c)) ?>">
                <label for="<?= e($fid) ?>"><?= e($label) ?></label>
                <div class="apc-in">
                  <?= $selectInput($id, $fid, $c, $v, false, $label) ?>
                  <button type="button" class="apc-reset" data-reset aria-label="Reset <?= e($label) ?> to default" title="Reset to default">&#8634;</button>
                </div>
                <?php if (!empty($c['h'])): ?><p class="apc-help"><?= e($c['h']) ?></p><?php endif; ?>
              </div>

            <?php elseif ($c['t'] === 'bool'): /* ---------- switch ---------- */
              $fid = 'ap-' . $id; $on = ($vals[$id] ?? (string) ap_default($c)) === '1'; ?>
              <div class="apc apc-bool" data-id="<?= e($id) ?>" data-def="<?= e((string) ap_default($c)) ?>">
                <input type="hidden" name="ap[<?= e($id) ?>]" value="0">
                <label class="apc-check"><input type="checkbox" id="<?= e($fid) ?>" name="ap[<?= e($id) ?>]" value="1" <?= $on ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
                <?php if (!empty($c['h'])): ?><p class="apc-help"><?= e($c['h']) ?></p><?php endif; ?>
              </div>

            <?php elseif ($c['t'] === 'text'): /* ---------- text ---------- */
              $fid = 'ap-' . $id; $v = $vals[$id] ?? ''; ?>
              <div class="apc apc-textrow" data-id="<?= e($id) ?>">
                <label for="<?= e($fid) ?>"><?= e($label) ?></label>
                <div class="apc-in">
                  <input type="text" id="<?= e($fid) ?>" name="ap[<?= e($id) ?>]" class="apc-txt" value="<?= e($v) ?>" maxlength="<?= (int) ($c['max'] ?? 60) ?>" autocomplete="off">
                  <button type="button" class="apc-reset" data-reset aria-label="Clear <?= e($label) ?>" title="Clear">&#8634;</button>
                </div>
                <?php if (!empty($c['h'])): ?><p class="apc-help"><?= e($c['h']) ?></p><?php endif; ?>
              </div>
            <?php endif; ?>
          <?php endforeach; ?>
          <button type="button" class="btn btn-ghost btn-sm ap-reset-group" data-reset-group>Reset this section</button>
        </div>
      </details>
      <?php $first = false; endforeach; ?>
    </div>

    <div class="ap-actions">
      <button class="btn" type="submit">Save changes</button>
      <button class="btn btn-ghost" type="submit" name="reset_all" value="1" data-confirm="Reset every appearance setting to the school's standard look?">Reset all</button>
      <span class="ap-dirty" id="ap-dirty" hidden>Unsaved changes</span>
    </div>
  </form>

  <div class="ap-stage">
    <div class="ap-toolbar" role="toolbar" aria-label="Preview options">
      <div class="ap-devbtns" role="group" aria-label="Preview size">
        <button type="button" class="on" data-dev="1366" aria-pressed="true">Desktop</button>
        <button type="button" data-dev="820" aria-pressed="false">Tablet</button>
        <button type="button" data-dev="390" aria-pressed="false">Mobile</button>
      </div>
      <label class="ap-pagesel"><span class="sr-only">Page to preview</span>
        <select id="ap-page" aria-label="Page to preview">
          <?php foreach ($pages as [$t, $u]): ?><option value="<?= e($u) ?>"><?= e($t) ?></option><?php endforeach; ?>
        </select>
      </label>
      <span class="ap-status" id="ap-status" role="status" aria-live="polite"></span>
    </div>
    <div class="ap-viewport" id="ap-viewport">
      <iframe id="ap-frame" title="Live preview of the website" src="<?= e(url('')) ?>?ap_preview=1" data-base="<?= e(url('')) ?>"></iframe>
    </div>
  </div>
</div>

<script type="application/json" id="ap-meta"><?= json_encode(ap_meta(), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= e(asset('js/appearance.js')) ?>" defer></script>
