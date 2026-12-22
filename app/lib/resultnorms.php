<?php
/**
 * NBSE norms by class (1.12.0). A DISPLAY layer on top of the marking schemes: nothing stored is recalculated.
 * One profile per class group decides (a) the words for the result (Qualified / Needs improvement or Pass / Fail),
 * (b) what a subject that does not meet the pass rule prints (its grade by the key, FAIL, or what the scheme says),
 * (c) whether the last column is the grade or Pass / Fail, and (d) for Classes XI-XII the aggregate pass and the division.
 * Source: NBSE "Management of Examinations" (nbsenl.edu.in): Sec. 4.3-C, 4.5-G (Class IX / HSLC: grades, "qualified" and
 * "needs improvement"), Sec. 4.1-B and 4.2-B (HSSLC / Class XI: marks, pass / fail, 165 out of 500, divisions).
 * #ASSUME: the rule book has no Class VIII rule, so Class VIII follows Class IX; there is no NBSE rule for the classes below VIII.
 */

const RN_WORDS = ['passfail', 'qualified'];
const RN_FAIL_PRINT = ['scheme', 'key', 'fail'];
const RN_GRADE_COL = ['grade', 'passfail'];

/** Built-in profiles (editable in Exam results -> NBSE norms). */
function rn_defaults(): array
{
    $ix = ['words' => 'qualified', 'fail_print' => 'key', 'grade' => 'grade', 'agg' => 0, 'best' => 5, 'pass' => 165, 'd1' => 300, 'd2' => 225];
    return [
        'viii' => ['name' => 'Class VIII', 'classes' => '8', 'src' => 'No Class VIII rule in the rule book: follows Class IX (assumption)'] + $ix,
        'ix' => ['name' => 'Class IX Final Examination', 'classes' => '9', 'src' => 'Sec. 4.3-C, 4.5-G: absolute 9-point grades, qualifying grade D, "qualified" / "needs improvement"'] + $ix,
        'x' => ['name' => 'Class X (HSLC)', 'classes' => '10', 'src' => 'Sec. 4.3: 9-point grades, qualifying grade D, "qualified" / "needs improvement" (the Board grades Class X relatively; the school prints what it enters)'] + $ix,
        'xi_xii' => ['name' => 'Classes XI and XII (HSSLC pattern)', 'classes' => '11, 12', 'words' => 'passfail', 'fail_print' => 'fail', 'grade' => 'passfail', 'agg' => 1, 'best' => 5, 'pass' => 165, 'd1' => 300, 'd2' => 225,
            'src' => 'Sec. 4.1-B, 4.2-B: marks, pass / fail, aggregate 165 out of 500, divisions 165 / 225 / 300'],
    ];
}

function rn_on(): bool
{
    return setting('res_norms_on', '0') === '1';
}

/** Clean one profile from untrusted input (allow-lists everywhere). */
function rn_clean(array $in, array $base): array
{
    $o = $base;
    if (isset($in['classes'])) {
        $c = trim(preg_replace('~[^\p{L}\p{N} ,.\-]+~u', '', (string) $in['classes']) ?? '');
        $o['classes'] = mb_substr($c, 0, 80, 'UTF-8');
    }
    $o['words'] = in_array($in['words'] ?? $base['words'], RN_WORDS, true) ? ($in['words'] ?? $base['words']) : $base['words'];
    $o['fail_print'] = in_array($in['fail_print'] ?? $base['fail_print'], RN_FAIL_PRINT, true) ? ($in['fail_print'] ?? $base['fail_print']) : $base['fail_print'];
    $o['grade'] = in_array($in['grade'] ?? $base['grade'], RN_GRADE_COL, true) ? ($in['grade'] ?? $base['grade']) : $base['grade'];
    $o['agg'] = !empty($in['agg']) ? 1 : (array_key_exists('agg', $in) ? 0 : (int) $base['agg']);
    foreach (['best' => [1, 12], 'pass' => [0, 10000], 'd1' => [0, 10000], 'd2' => [0, 10000]] as $k => [$lo, $hi]) {
        $v = $in[$k] ?? $base[$k];
        $o[$k] = is_numeric($v) ? (int) max($lo, min($hi, (int) $v)) : (int) $base[$k];
    }
    if ($o['d1'] < $o['d2']) {
        [$o['d1'], $o['d2']] = [$o['d2'], $o['d1']];
    }
    return $o;
}

/** All profiles: built-ins with the school's saved changes (setting res_norms, JSON keyed by profile key). */
function rn_profiles(bool $fresh = false): array
{
    static $cache = null;
    if ($cache === null || $fresh) {
        $saved = json_decode((string) setting('res_norms', ''), true);
        $saved = is_array($saved) ? $saved : [];
        $cache = [];
        foreach (rn_defaults() as $k => $d) {
            $p = is_array($saved[$k] ?? null) ? rn_clean($saved[$k], $d) : $d;
            $cache[$k] = ['key' => $k, 'name' => $d['name'], 'src' => $d['src']] + $p;
        }
    }
    return $cache;
}

/** The profile that applies to a class, or null (switch off, or no profile names the class). */
function rn_for(string $class): ?array
{
    if (!rn_on() || trim($class) === '') {
        return null;
    }
    $ck = rc_class_key($class);
    foreach (rn_profiles() as $p) {
        foreach (explode(',', (string) $p['classes']) as $tok) {
            $tk = rc_class_key(trim($tok));
            if ($tk !== '' && rc_class_match($tk, $ck)) {
                return $p;
            }
        }
    }
    return null;
}

/** Display words of a profile: ['pass' => ..., 'fail' => ...] (editable labels). */
function rn_words(?array $n): array
{
    if ($n && $n['words'] === 'qualified') {
        return ['pass' => lbl('results.qualified'), 'fail' => lbl('results.needs_improvement')];
    }
    return ['pass' => lbl('results.pass'), 'fail' => lbl('results.fail')];
}

/**
 * The text in the last cell of a subject row. Returns null when the profile leaves the stored text alone.
 * @param int $total,$max hundredths of a mark (0 when unknown)
 */
function rn_subject_cell(?array $n, string $outcome, int $total, int $max): ?array
{
    if (!$n || !in_array($outcome, ['PASS', 'FAIL'], true)) {
        return null;
    }
    $w = rn_words($n);
    if ($n['grade'] === 'passfail') {
        return $outcome === 'PASS' ? ['t' => $w['pass'], 'c' => ''] : ['t' => $w['fail'], 'c' => 'rs-fail'];
    }
    if ($outcome === 'FAIL') {
        if ($n['fail_print'] === 'key' && $max > 0) {
            $g = rc_grade($total, $max);
            return ['t' => in_array($g, RC_FAIL_GRADES, true) ? $g : 'E1', 'c' => 'rs-fail'];   // #ASSUME: a subject that fails on a component minimum although its total earns D or better prints E1 (the best failing grade)
        }
        if ($n['fail_print'] === 'fail') {
            return ['t' => $w['fail'], 'c' => 'rs-fail'];
        }
    }
    return null;
}

/**
 * Overall result under a profile. $rows: [['total' => cents, 'max' => cents, 'outcome' => PASS|FAIL|AWAIT], ...] (scheme subjects).
 * Without the aggregate rule the outcome is the one given. With it (Classes XI-XII): PASS needs at least `best` subjects passed
 * (all subjects when fewer than `best` were entered), and the best `best` passed subjects must add up to at least `pass`
 * (the aggregate is out of best x 100). Any Awaited subject keeps the result Awaited.
 * #ASSUME: the optional / additional subject is not flagged in the entry form, so a failed 6th subject does not fail a student who passed five.
 * @return array{outcome:string,agg:?float,agg_max:?float,division:string}
 */
function rn_overall(?array $n, array $rows, string $stored): array
{
    $r = ['outcome' => $stored, 'agg' => null, 'agg_max' => null, 'division' => ''];
    if (!$n || !$rows) {
        return $r;
    }
    foreach ($rows as $x) {
        if (($x['outcome'] ?? '') === 'AWAIT') {
            $r['outcome'] = 'AWAIT';
            return $r;
        }
    }
    if ($stored === 'AWAIT') {
        return $r;
    }
    if (empty($n['agg'])) {
        // no aggregate rule (Classes VIII-X): the overall result is Pass / Qualified only when no subject fell short
        $bad = $stored === 'FAIL' || array_filter($rows, fn($x) => ($x['outcome'] ?? '') === 'FAIL');
        $r['outcome'] = $bad ? 'FAIL' : 'PASS';
        return $r;
    }
    $best = max(1, (int) $n['best']);
    $passed = array_values(array_filter($rows, fn($x) => ($x['outcome'] ?? '') === 'PASS'));
    usort($passed, fn($a, $b) => $b['total'] <=> $a['total']);
    $need = min($best, count($rows));
    $top = array_slice($passed, 0, $best);
    $agg = array_sum(array_column($top, 'total')) / 100;
    $max = array_sum(array_column($top, 'max')) / 100;
    $r['agg'] = $agg;
    $r['agg_max'] = $max;
    $f = $max > 0 ? $max / ($best * 100) : 1;   // the Board's figures are out of best x 100; a subject whose maximum is not 100 scales them (pass, divisions) pro rata
    $ok = count($passed) >= $need && $agg >= (float) $n['pass'] * $f;
    $r['outcome'] = $ok ? 'PASS' : 'FAIL';
    if ($ok) {
        $r['division'] = $agg >= $n['d1'] * $f ? 'first' : ($agg >= $n['d2'] * $f ? 'second' : 'third');
    }
    return $r;
}

/**
 * Pass / fail of a CLASSIC row (no marking scheme, so no stored outcome) under a profile.
 * #ASSUME: Classes XI-XII pass a subject at 33% of its maximum (NBSE: 33 marks in a 100-mark subject); Classes VIII-X at grade D (40%).
 * Marks in cents. A scheme row keeps the outcome its scheme calculated.
 */
function rn_classic_outcome(?array $n, int $totalC, int $maxC): string
{
    if (!$n || $maxC <= 0) {
        return '';
    }
    return $totalC * 100 >= ($n['grade'] === 'passfail' ? 33 : 40) * $maxC ? 'PASS' : 'FAIL';
}

/** One subject as rn_overall() wants it. $scheme false = classic row, whose outcome is derived. Marks in cents. */
function rn_row_in(?array $n, int $totalC, int $maxC, string $outcome, bool $scheme): array
{
    return ['total' => $totalC, 'max' => $maxC, 'outcome' => $scheme ? $outcome : rn_classic_outcome($n, $totalC, $maxC)];
}

/** Division name from the editable labels. */
function rn_division_label(string $d): string
{
    return ['first' => lbl('results.div_first'), 'second' => lbl('results.div_second'), 'third' => lbl('results.div_third')][$d] ?? '';
}

/** Legend lines for the printed marksheet under a profile (English text; the marks tables use the editable labels). @return string[] */
function rn_legend(?array $n): array
{
    if (!$n) {
        return [];
    }
    $w = rn_words($n);
    if ($n['grade'] === 'passfail') {
        $o = [];
        if (!empty($n['agg'])) {
            $o[] = 'Aggregate: the best ' . (int) $n['best'] . ' passed subjects, at least ' . (int) $n['pass'] . ' out of ' . ((int) $n['best'] * 100) . ' to ' . mb_strtolower($w['pass'], 'UTF-8') . '. Division: First ' . (int) $n['d1'] . ' and above · Second ' . (int) $n['d2'] . '–' . ((int) $n['d1'] - 1) . ' · Third ' . (int) $n['pass'] . '–' . ((int) $n['d2'] - 1) . '.';
        }
        return $o;
    }
    return [$w['pass'] . ': grade D (40) or above in every subject. ' . $w['fail'] . ': below D (E1 31–39, E2 30 and below).'];
}
