<?php
/** @var array $designs @var string $current @var array $presets */
$thumb = function (string $id): string {
    $s = '<svg viewBox="0 0 160 100" role="img" aria-hidden="true" focusable="false">';
    $bg = '<rect width="160" height="100" fill="#fbf9f6"/>';
    $bar = '<rect width="160" height="8" fill="#d9d2c6"/><rect x="8" y="2.5" width="30" height="3" rx="1" fill="#8f8577"/><rect x="100" y="2.5" width="52" height="3" rx="1" fill="#b8ae9f"/>';
    switch ($id) {
        case 'heritage':
            $s .= $bg . $bar . '<rect x="8" y="16" width="62" height="6" rx="2" fill="#7a1f2b"/><rect x="8" y="26" width="52" height="4" rx="2" fill="#bba9a9"/><rect x="8" y="34" width="26" height="8" rx="2" fill="#c8962e"/>'
                . '<rect x="82" y="14" width="70" height="38" rx="3" fill="#a77c83"/><rect x="8" y="60" width="144" height="2" fill="#e0d6c8"/>'
                . '<circle cx="14" cy="72" r="3" fill="#7a1f2b"/><rect x="22" y="70" width="60" height="4" rx="1" fill="#cfc5b6"/><circle cx="14" cy="84" r="3" fill="#7a1f2b"/><rect x="22" y="82" width="70" height="4" rx="1" fill="#cfc5b6"/><rect x="104" y="68" width="48" height="22" rx="3" fill="#e8dfd2"/>';
            break;
        case 'campus':
            $s .= $bg . $bar . '<rect y="8" width="160" height="46" fill="#1d4ed8"/><rect x="12" y="22" width="70" height="7" rx="2" fill="#fff"/><rect x="12" y="33" width="46" height="4" rx="2" fill="#a9bdf0"/>'
                . '<rect x="10" y="46" width="32" height="18" rx="3" fill="#fff" stroke="#c9d3ee"/><rect x="46" y="46" width="32" height="18" rx="3" fill="#fff" stroke="#c9d3ee"/><rect x="82" y="46" width="32" height="18" rx="3" fill="#fff" stroke="#c9d3ee"/><rect x="118" y="46" width="32" height="18" rx="3" fill="#fff" stroke="#c9d3ee"/>'
                . '<rect x="10" y="72" width="22" height="5" rx="2" fill="#f59e0b"/><rect x="36" y="72" width="22" height="5" rx="2" fill="#d3dbef"/><rect x="62" y="72" width="22" height="5" rx="2" fill="#d3dbef"/><rect x="10" y="82" width="140" height="12" rx="3" fill="#e5ebfa"/>';
            break;
        case 'noticeboard':
            $s .= $bg . $bar . '<rect y="8" width="160" height="20" fill="#1f5b3f"/><rect x="10" y="14" width="60" height="5" rx="2" fill="#fff"/>'
                . '<rect x="8" y="34" width="68" height="58" rx="3" fill="#fff" stroke="#d6e2db"/><rect x="84" y="34" width="68" height="58" rx="3" fill="#fff" stroke="#d6e2db"/>'
                . '<rect x="14" y="40" width="30" height="4" rx="1" fill="#1f5b3f"/><rect x="14" y="50" width="54" height="3" rx="1" fill="#c8d6cd"/><rect x="14" y="58" width="54" height="3" rx="1" fill="#c8d6cd"/><rect x="14" y="66" width="54" height="3" rx="1" fill="#c8d6cd"/><rect x="14" y="74" width="54" height="3" rx="1" fill="#c8d6cd"/>'
                . '<rect x="90" y="40" width="30" height="4" rx="1" fill="#d4a537"/><rect x="90" y="50" width="54" height="3" rx="1" fill="#e2d8bd"/><rect x="90" y="58" width="54" height="3" rx="1" fill="#e2d8bd"/><rect x="90" y="66" width="54" height="3" rx="1" fill="#e2d8bd"/><rect x="90" y="74" width="54" height="3" rx="1" fill="#e2d8bd"/>';
            break;
        case 'immersive':
            $s .= $bg . $bar . '<rect y="8" width="160" height="46" fill="#1b2542"/><rect x="92" y="14" width="56" height="34" rx="3" fill="#2c3b66" opacity=".8"/><rect x="100" y="20" width="46" height="26" rx="3" fill="#c8962e" opacity=".35"/>'
                . '<rect x="12" y="20" width="64" height="7" rx="2" fill="#fff"/><rect x="12" y="31" width="40" height="4" rx="2" fill="#b9c3e6"/><rect x="12" y="38" width="22" height="4" rx="2" fill="#c8962e"/>'
                . '<g transform="translate(0 1)"><rect x="12" y="46" width="32" height="14" rx="3" fill="#000" opacity=".1"/><rect x="10" y="44" width="32" height="14" rx="3" fill="#fff" stroke="#d9d2c6"/></g>'
                . '<g transform="translate(0 1)"><rect x="50" y="46" width="32" height="14" rx="3" fill="#000" opacity=".1"/><rect x="48" y="44" width="32" height="14" rx="3" fill="#fff" stroke="#d9d2c6"/></g>'
                . '<g transform="translate(0 1)"><rect x="88" y="46" width="32" height="14" rx="3" fill="#000" opacity=".1"/><rect x="86" y="44" width="32" height="14" rx="3" fill="#fff" stroke="#d9d2c6"/></g>'
                . '<g transform="translate(0 1)"><rect x="126" y="46" width="26" height="14" rx="3" fill="#000" opacity=".1"/><rect x="124" y="44" width="26" height="14" rx="3" fill="#fff" stroke="#d9d2c6"/></g>'
                . '<path d="M14 70 54 66 54 92 14 90Z" fill="#e8e2d6"/><rect x="62" y="68" width="42" height="24" rx="3" fill="#fff" stroke="#d9d2c6"/><rect x="110" y="68" width="42" height="24" rx="3" fill="#fff" stroke="#d9d2c6"/>';
            break;
        default: /* classic */
            $s .= $bg . $bar . '<rect y="8" width="160" height="44" fill="#2c3b66"/><path d="M0 46C30 40 60 40 90 46S130 52 160 46V54H0Z" fill="#fbf9f6"/><rect x="12" y="20" width="64" height="6" rx="2" fill="#fff"/><rect x="12" y="30" width="40" height="4" rx="2" fill="#aeb8d6"/>'
                . '<rect x="10" y="58" width="32" height="10" rx="2" fill="#fff" stroke="#d9d2c6"/><rect x="46" y="58" width="32" height="10" rx="2" fill="#fff" stroke="#d9d2c6"/><rect x="82" y="58" width="32" height="10" rx="2" fill="#fff" stroke="#d9d2c6"/><rect x="118" y="58" width="32" height="10" rx="2" fill="#fff" stroke="#d9d2c6"/>'
                . '<rect x="10" y="74" width="43" height="18" rx="2" fill="#e8e2d6"/><rect x="58" y="74" width="43" height="18" rx="2" fill="#e8e2d6"/><rect x="106" y="74" width="44" height="18" rx="2" fill="#e8e2d6"/>';
    }
    return $s . '</svg>';
};
?>
<div class="page-title"><h1>Home page design</h1></div>
<p class="intro">Choose how the <strong>home page</strong> is laid out. Only the arrangement and look of the home page changes. Your pages, news, photos, videos, banners, texts, colours and every other setting stay exactly as they are, and you can switch back to any design at any time. The header, menu, news ticker and footer are still controlled in <a href="<?= e(url('admin/appearance')) ?>">Appearance</a>.</p>

<ul class="hd-grid" role="list">
<?php foreach ($designs as $id => $d): $live = $id === $current; $pal = $d['palette'] !== '' && isset($presets[$d['palette']]) ? $presets[$d['palette']] : null; ?>
  <li class="hd-card<?= $live ? ' is-live' : '' ?>" id="design-<?= e($id) ?>">
    <div class="hd-thumb"><?= $thumb($id) ?></div>
    <div class="hd-body">
      <h2><?= e($d['label']) ?><?php if ($live): ?> <span class="badge ok">In use</span><?php endif; ?></h2>
      <p><?= e($d['blurb']) ?></p>
      <?php if ($pal): $pv = $pal['v']; ?>
      <p class="hd-pal muted small"><span class="ap-sw" aria-hidden="true"><i style="background:<?= e($pv['primary'] ?? '#2c3b66') ?>"></i><i style="background:<?= e($pv['accent'] ?? '#c8962e') ?>"></i></span>
        Looks best with <strong><?= e($pal['label']) ?></strong>. Optional: <a href="<?= e(url('admin/appearance')) ?>#colours-<?= e($d['palette']) ?>">fill in these colours in Appearance</a> (nothing changes until you press Save there).</p>
      <?php endif; ?>
      <div class="hd-act">
        <a class="btn small ghost" href="<?= e(url('') . '?design=' . $id) ?>" target="_blank" rel="noopener"><?= $live ? 'View' : 'Preview' ?><span class="sr-only"> <?= e($d['label']) ?> design (opens in a new tab)</span></a>
        <?php if (!$live): ?>
        <form method="post" action="<?= e(url('admin/home-design')) ?>"><?= csrf_field() ?><input type="hidden" name="design" value="<?= e($id) ?>"><button class="btn small" type="submit">Use this design<span class="sr-only">: <?= e($d['label']) ?></span></button></form>
        <?php endif; ?>
      </div>
    </div>
  </li>
<?php endforeach; ?>
</ul>
<p class="muted small">Preview opens the real home page with your own content, visible only to you. Visitors keep seeing the design marked &ldquo;In use&rdquo; until you press <strong>Use this design</strong>.</p>
