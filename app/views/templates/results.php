<?php
/** @var array $page @var ?array $found @var array $subs @var string $error @var array $old @var array $opts @var array $mx @var string $rurl @var array $crumbs @var array $docs */
view('partials/page_head', ['heading' => $page['title'], 'crumbs' => $crumbs, 'showTitle' => page_shows_title($page)]);
$logo = (string) setting('logo', '');
$inst = plain_name((string) setting('res_institute', '')) ?: school_name('');
$tag = (string) setting('res_tagline', '');
$fmt = fn($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
$sel = function (string $name, string $label, array $values, string $cur) {
    $o = '<div class="field"><label for="r_' . $name . '">' . e($label) . '</label>';
    if ($values) {
        $o .= '<select id="r_' . $name . '" name="' . $name . '" required><option value="">' . e(lbl('results.select')) . '</option>';
        foreach ($values as $v) {
            $o .= '<option value="' . e($v) . '"' . (mb_strtolower($v) === mb_strtolower($cur) ? ' selected' : '') . '>' . e($v) . '</option>';
        }
        return $o . '</select></div>';
    }
    return $o . '<input id="r_' . $name . '" name="' . $name . '" value="' . e($cur) . '" required maxlength="60"></div>';
};
?>
<section class="section">
  <div class="container narrow">
    <?php if (trim(strip_tags((string) $page['body'])) !== ''): ?><div class="prose intro"><?= body_html($page["body"]) ?></div><?php endif; ?>
    <form class="card form-card res-form" method="post" action="<?= e($rurl) ?>#result" autocomplete="off">
      <?= csrf_field() ?>
      <h2 class="form-title"><?= e(lbl('results.form_title')) ?></h2>
      <div class="form-grid">
        <div class="field"><label for="r_roll"><?= e(lbl('results.roll')) ?></label><input id="r_roll" name="roll" value="<?= e($old['roll']) ?>" required maxlength="40" inputmode="text"></div>
        <?= $sel('class', lbl('results.class'), $opts['class'], $old['class']) ?>
        <?= $sel('term', lbl('results.term'), $opts['term'], $old['term']) ?>
        <?= $sel('year', lbl('results.year'), $opts['year'], $old['year']) ?>
      </div>
      <button class="btn btn-lg" type="submit"><?= icon('search') ?> <?= e(lbl('results.view')) ?></button>
    </form>

    <div id="result" tabindex="-1">
    <?php if ($error): ?><p class="notice err" role="alert"><?= e($error) ?></p><?php endif; ?>
    <?php if ($found): ?>
    <article class="card result-card" aria-label="Result of <?= e($found['student_name']) ?>">
      <header class="rc-head">
        <?php if ($logo): ?><img src="<?= e(media_url($logo)) ?>" alt="" width="64" height="64"><?php endif; ?>
        <div><h2><?= e($inst) ?></h2><?php if ($tag): ?><p><?= e($tag) ?></p><?php endif; ?></div>
      </header>
      <p class="rc-title"><?= e(lbl('results.marksheet')) ?> &ndash; <?= e(res_period_label($found['term'])) ?>, <?= e($found['year']) ?></p>
      <dl class="rc-info">
        <div><dt><?= e(lbl('results.name')) ?></dt><dd><?= e($found['student_name']) ?></dd></div>
        <div><dt><?= e(lbl('results.roll')) ?></dt><dd><?= e($found['roll_no']) ?></dd></div>
        <div><dt><?= e(lbl('results.class')) ?></dt><dd><?= e($found['class']) ?><?= $found['section'] ? ' – ' . e($found['section']) : '' ?></dd></div>
      </dl>
<?php $groups = res_group_layouts($subs); if (count($groups) === 1 && $groups[0]['kind'] === 'classic' && !rn_for((string) $found['class'])): ?>
      <div class="table-wrap" tabindex="0" role="region" aria-label="<?= e(lbl('results.marksheet')) ?>">
      <table class="rc-table">
        <thead><tr><th scope="col"><?= e(setting('res_code_label', 'Code')) ?></th><th scope="col"><?= e(lbl('results.subject')) ?></th><th scope="col" class="num"><?= res_hd(lbl('results.internal'), res_head_max('internal') ?: $fmt($mx['internal'])) ?></th><th scope="col" class="num"><?= res_hd(lbl('results.external'), res_head_max('external') ?: $fmt($mx['external'])) ?></th><th scope="col" class="num"><?= res_hd(lbl('results.practical'), res_head_max('practical') ?: $fmt($mx['practical'])) ?></th><th scope="col" class="num"><?= res_hd(lbl('results.total'), res_head_max('total')) ?></th><th scope="col" class="num"><?= e(lbl('results.grade')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($subs as $s): ?>
          <tr><td><?= e($s['code']) ?></td><th scope="row"><?= e($s['name']) ?></th><td class="num"><?= res_cell($s['internal']) ?></td><td class="num"><?= $fmt($s['external']) ?></td><td class="num"><?= res_cell($s['practical']) ?></td><td class="num"><?= $fmt($s['total']) ?></td><td class="num"><span class="grade g-<?= e(strtolower(str_replace('+', 'p', $s['grade']))) ?>"><?= e($s['grade']) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><th colspan="5" scope="row"><?= e(lbl('results.overall')) ?></th><td class="num"><?= $fmt($found['total']) ?> / <?= $fmt($found['max_total']) ?></td><td class="num"><span class="grade g-<?= e(strtolower(str_replace('+', 'p', $found['grade']))) ?>"><?= e($found['grade']) ?></span></td></tr></tfoot>
      </table>
      </div>
      <p class="rc-pct"><?= e(lbl('results.percentage')) ?> <strong><?= $fmt($found['percentage']) ?>%</strong></p>
<?php else: view('partials/result_groups', ['groups' => $groups, 'r' => $found, 'mode' => 'card']); endif; ?>
      <p class="rc-actions"><a class="btn" href="<?= e($rurl . '?marksheet=' . (int) $found['id'] . '&k=' . res_sig((int) $found['id'])) ?>" target="_blank" rel="noopener"><?= icon('print') ?> <?= e(lbl('results.print')) ?></a></p>
    </article>
    <?php endif; ?>
    </div>
    <?php view('partials/docs', ['docs' => $docs]); ?>
  </div>
</section>
