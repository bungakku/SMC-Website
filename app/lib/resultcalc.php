<?php
declare(strict_types=1);

/**
 * Exam-result calculation engine. Pure functions: no database, no settings, no globals, so it can be unit-tested
 * and mirrored by the admin form's live preview (assets/js/admin.js, "rc" section).
 *
 * All arithmetic is done in cents (marks x 100, integers). A mark is null when it has not been entered, which is
 * never the same as a confirmed zero.
 *
 * Two kinds of marking scheme (both stored as JSON, see rc_norm()):
 *   phased  NBSE two-phase pattern (Classes VIII and IX): Phase I and Phase II, each External + Internal.
 *   simple  one exam: any of External / Practical / Internal, each with its own maximum (e.g. 80 + 20, 50 + 50).
 * Rows that use no scheme ("Classic") are still calculated by results.php, exactly as before.
 *
 * Outcome: 'PASS', 'FAIL', 'AWAIT' (an External mark that decides pass / fail is still to be entered) or '' (the scheme has no pass rule).
 *
 * Internal and Practical marks are "applicable" only when they are entered: a blank one means that component is not allotted to
 * the subject (or student), so it is shown as a dash, is left out of the subject's maximum and NEVER makes a result "Awaited".
 * (A typed 0 is a real zero and is counted.) Only an External mark that is still blank can hold a result as Awaited.
 */

/** Scholastic grade key: lowest percentage of the subject maximum (= G.T out of 100) for each grade. */
const RC_SCALE = [[91, 'A1'], [81, 'A2'], [71, 'B1'], [61, 'B2'], [51, 'C1'], [41, 'C2'], [40, 'D'], [31, 'E1'], [0, 'E2']];

/** The only grades a scheme may print instead of the word FAIL (the failing grades of the key). */
const RC_FAIL_GRADES = ['E1', 'E2'];

/** Phase statuses */
const RC_ST_OK = 'ok', RC_ST_PENDING = 'pending', RC_ST_BELOW = 'below', RC_ST_ABSENT = 'absent';

/** Marks -> cents. null for blank/non-numeric. */
function rc_c($v): ?int
{
    if ($v === null || $v === '' || is_bool($v)) {
        return null;
    }
    if (is_int($v)) {
        return $v * 100;
    }
    if (is_string($v)) {
        $v = str_replace(',', '.', trim($v));
        if (!is_numeric($v)) {
            return null;
        }
    }
    return is_numeric($v) ? (int) round(((float) $v) * 100) : null;
}

/** Cents -> display text ("17", "17.5", "17.25"); '' for null. */
function rc_f(?int $c): string
{
    if ($c === null) {
        return '';
    }
    $s = number_format($c / 100, 2, '.', '');
    return rtrim(rtrim($s, '0'), '.');
}

/** Cents -> marks as a float (for DECIMAL columns). */
function rc_m(?int $c): ?float
{
    return $c === null ? null : $c / 100;
}

/**
 * Parse one marks cell: ['v' => ?cents, 'abs' => bool, 'err' => ?string].
 * Blank, "-", "NA", "N/A", "nil" = not entered; "AB", "ABS", "absent" = absent; otherwise a number >= 0.
 */
function rc_parse($raw): array
{
    if ($raw === null) {
        return ['v' => null, 'abs' => false, 'err' => null];
    }
    if (is_int($raw) || is_float($raw)) {
        return $raw < 0 ? ['v' => null, 'abs' => false, 'err' => 'negative'] : ['v' => rc_c($raw), 'abs' => false, 'err' => null];
    }
    $t = trim((string) $raw);
    if ($t === '' || preg_match('~^(?:[-\x{2010}-\x{2015}\x{2212}]+|n\.?/?a\.?|nil)$~iu', $t)) {
        return ['v' => null, 'abs' => false, 'err' => null];
    }
    if (preg_match('~^(?:ab|abs|absent)\.?$~i', $t)) {
        return ['v' => null, 'abs' => true, 'err' => null];
    }
    $n = str_replace(',', '.', $t);
    if (!preg_match('~^\d+(?:\.\d+)?$~', $n)) {
        return ['v' => null, 'abs' => false, 'err' => 'not a number'];
    }
    return ['v' => rc_c($n), 'abs' => false, 'err' => null];
}

/** Grade from a total and maximum (both cents). '' when there is no maximum. */
function rc_grade(int $total, int $max): string
{
    if ($max <= 0) {
        return '';
    }
    foreach (RC_SCALE as [$min, $g]) {
        if ($total * 100 >= $min * $max) {
            return $g;
        }
    }
    return 'E2';
}

// ----------------------------------------------------------------------------------------------- scheme config

function rc_num($v, float $def, float $min = 0.0, float $max = 1000.0): float
{
    $c = rc_c($v);
    $x = $c === null ? $def : $c / 100;
    return max($min, min($max, $x));
}

function rc_str($v, int $len, string $def = ''): string
{
    $s = is_string($v) ? trim(preg_replace('~[\x00-\x1F\x7F]+~u', ' ', $v) ?? '') : '';
    $s = mb_substr($s, 0, $len, 'UTF-8');
    return $s === '' ? $def : $s;
}

/** The two component families a "simple" scheme may have, in display order (same order as the classic table). */
function rc_components(): array
{
    return ['internal', 'external', 'practical'];
}

/**
 * Normalise a scheme config (decoded JSON or form data) into the canonical shape; unknown keys are dropped.
 * @return array<string,mixed>
 * @throws InvalidArgumentException when the config cannot be made sense of
 */
function rc_norm(array $in): array
{
    $kind = ($in['kind'] ?? '') === 'phased' ? 'phased' : (($in['kind'] ?? '') === 'simple' ? 'simple' : '');
    if ($kind === '') {
        throw new InvalidArgumentException('Unknown scheme type.');
    }
    $out = ['v' => 1, 'kind' => $kind, 'name' => rc_str($in['name'] ?? '', 80, 'Marking scheme'), 'scale' => 'scholastic'];
    // grade printed instead of the word FAIL when the pass rule is not met: '' = FAIL, or one of the failing grades E1 / E2
    // (E2 = the NBSE way, which has no per-subject "Fail"). Passing grades (A1..D) are refused, so a failed subject can never print a good grade.
    $fg = strtoupper(trim((string) ($in['fail_grade'] ?? '')));
    $out['fail_grade'] = in_array($fg, RC_FAIL_GRADES, true) ? $fg : '';
    if ($kind === 'phased') {
        foreach (['p1' => 'Phase I', 'p2' => 'Phase II'] as $k => $_) {
            $p = is_array($in[$k] ?? null) ? $in[$k] : [];
            $ext = rc_num($p['ext'] ?? null, 40, 0.01);
            $int = rc_num($p['int'] ?? null, 10, 0);
            $minRaw = $p['min'] ?? null;
            $min = ($minRaw === null || $minRaw === '') ? null : min(rc_num($minRaw, 0, 0), $ext);
            $out[$k] = ['ext' => $ext, 'int' => $int, 'min' => $min];
        }
        $out['int_on'] = !empty($in['int_on']) && ($out['p1']['int'] > 0 || $out['p2']['int'] > 0);
        if (!$out['int_on']) {
            $out['p1']['int'] = 0.0;
            $out['p2']['int'] = 0.0;
        }
        return $out;
    }
    $out['c'] = [];
    $any = false;
    foreach (rc_components() as $k) {
        $c = is_array($in['c'][$k] ?? null) ? $in['c'][$k] : [];
        $on = !empty($c['on']);
        $max = rc_num($c['max'] ?? null, 0, 0);
        $on = $on && $max > 0;
        $minRaw = $c['min'] ?? null;
        $out['c'][$k] = [
            'label' => rc_str($c['label'] ?? '', 40, ucfirst($k)), 'on' => $on, 'max' => $on ? $max : 0.0,
            'show' => $on && (!isset($c['show']) || !empty($c['show'])),
            // only the External (theory) mark can be compulsory; Internal and Practical are counted when entered
            'req' => $on && $k === 'external' && (!isset($c['req']) || !empty($c['req'])),
            'min' => ($on && $minRaw !== null && $minRaw !== '') ? min(rc_num($minRaw, 0, 0), $max) : null,
        ];
        $any = $any || $on;
    }
    if (!$any) {
        throw new InvalidArgumentException('Switch on at least one component with a maximum above zero.');
    }
    $pp = $in['pass_pct'] ?? null;
    $out['pass_pct'] = ($pp === null || $pp === '') ? null : rc_num($pp, 0, 0, 100);
    return $out;
}

/** Maximum marks of a scheme in cents. phased: p1_ext,p2_ext,p1_int,p2_int,tot,in,gt. simple: per component + gt (enabled ones, optional included). */
function rc_max(array $g): array
{
    if ($g['kind'] === 'phased') {
        $m = ['p1_ext' => rc_c($g['p1']['ext']), 'p2_ext' => rc_c($g['p2']['ext']), 'p1_int' => $g['int_on'] ? rc_c($g['p1']['int']) : 0, 'p2_int' => $g['int_on'] ? rc_c($g['p2']['int']) : 0];
        $m['tot'] = $m['p1_ext'] + $m['p2_ext'];
        $m['in'] = $m['p1_int'] + $m['p2_int'];
        $m['gt'] = $m['tot'] + $m['in'];
        return $m;
    }
    $m = ['gt' => 0];
    foreach (rc_components() as $k) {
        $m[$k] = $g['c'][$k]['on'] ? rc_c($g['c'][$k]['max']) : 0;
        $m['gt'] += $m[$k];
    }
    return $m;
}

/** Problems with one set of inputs (values above a maximum). $in: cents / null as for rc_calc(). */
function rc_check(array $g, array $in): array
{
    $err = [];
    $m = rc_max($g);
    if ($g['kind'] === 'phased') {
        $lab = ['p1_ext' => 'Phase I External', 'p1_int' => 'Phase I Internal', 'p2_ext' => 'Phase II External', 'p2_int' => 'Phase II Internal'];
        foreach ($lab as $k => $l) {
            $v = $in[$k] ?? null;
            if ($v !== null && ($m[$k] ?? 0) > 0 && $v > $m[$k]) {
                $err[] = "$l: " . rc_f($v) . ' is above the maximum ' . rc_f($m[$k]) . '.';
            }
        }
        return $err;
    }
    foreach (rc_components() as $k) {
        $v = $in[$k] ?? null;
        if ($g['c'][$k]['on'] && $v !== null && $v > $m[$k]) {
            $err[] = $g['c'][$k]['label'] . ': ' . rc_f($v) . ' is above the maximum ' . rc_f($m[$k]) . '.';
        }
    }
    return $err;
}

// ----------------------------------------------------------------------------------------------- calculation

/**
 * Calculate one subject.
 * $in phased: p1_ext,p1_int,p2_ext,p2_int (cents|null), absent (bit 1 = Phase I external, bit 2 = Phase II external).
 * $in simple: internal,external,practical (cents|null), absent (bit 1 = external).
 *
 * @return array{kind:string,total:int,max:int,outcome:string,grade:string,complete:bool,reasons:string[],...}
 */
function rc_calc(array $g, array $in): array
{
    return $g['kind'] === 'phased' ? rc_calc_phased($g, $in) : rc_calc_simple($g, $in);
}

function rc_phase_status(?int $ext, bool $absent, ?int $min): string
{
    if ($absent) {
        return RC_ST_ABSENT;
    }
    if ($ext === null) {
        return RC_ST_PENDING;
    }
    return ($min !== null && $ext < $min) ? RC_ST_BELOW : RC_ST_OK;
}

function rc_calc_phased(array $g, array $in): array
{
    $m = rc_max($g);
    $abs = (int) ($in['absent'] ?? 0);
    $e1 = ($abs & 1) ? null : ($in['p1_ext'] ?? null);
    $e2 = ($abs & 2) ? null : ($in['p2_ext'] ?? null);
    $intOn = (bool) $g['int_on'];
    $i1 = $intOn ? ($in['p1_int'] ?? null) : null;
    $i2 = $intOn ? ($in['p2_int'] ?? null) : null;
    $min1 = $g['p1']['min'] === null ? null : rc_c($g['p1']['min']);
    $min2 = $g['p2']['min'] === null ? null : rc_c($g['p2']['min']);
    $s1 = rc_phase_status($e1, (bool) ($abs & 1), $min1);
    $s2 = rc_phase_status($e2, (bool) ($abs & 2), $min2);

    // Phase I is always counted. Phase II (external and internal) is counted only when its external reaches the pass mark;
    // otherwise it stays blank in the final report and only Phase I is carried forward.
    $count2 = $s2 === RC_ST_OK;
    $tot = ($e1 ?? 0) + ($count2 ? (int) $e2 : 0);
    // Internal marks not entered = not allotted: a dash, not counted in IN and not counted in the maximum
    $inn = ($intOn && ($i1 !== null || ($count2 && $i2 !== null))) ? ($i1 ?? 0) + ($count2 ? ($i2 ?? 0) : 0) : null;
    $gt = $tot + ($inn ?? 0);
    $maxGt = $m['p1_ext'] + $m['p2_ext'] + ($i1 !== null ? $m['p1_int'] : 0) + ($i2 !== null ? $m['p2_int'] : 0);

    $reasons = [];
    foreach (['1' => $s1, '2' => $s2] as $n => $s) {
        if ($s === RC_ST_BELOW || $s === RC_ST_ABSENT) {
            $reasons[] = "p{$n}_" . ($s === RC_ST_BELOW ? 'below' : 'absent');
        } elseif ($s === RC_ST_PENDING) {
            $reasons[] = "p{$n}_pending";
        }
    }
    $fail = in_array($s1, [RC_ST_BELOW, RC_ST_ABSENT], true) || in_array($s2, [RC_ST_BELOW, RC_ST_ABSENT], true);
    $await = $s1 === RC_ST_PENDING || $s2 === RC_ST_PENDING;
    $outcome = $fail ? 'FAIL' : ($await ? 'AWAIT' : 'PASS');
    return [
        'kind' => 'phased', 'total' => $gt, 'max' => $maxGt, 'outcome' => $outcome,
        'grade' => $fail ? (($g['fail_grade'] ?? '') ?: 'FAIL') : ($await ? '' : rc_grade($gt, $maxGt)),
        'complete' => !$fail && !$await, 'reasons' => $reasons,
        'p1_ext' => $e1, 'p1_int' => $i1, 'p2_ext' => $count2 ? $e2 : null, 'p2_int' => $count2 ? $i2 : null,
        'p2_raw_ext' => $e2, 'p2_raw_int' => $i2, 's1' => $s1, 's2' => $s2, 'p2_counted' => $count2,
        'tot' => $tot, 'in' => $inn, 'gt' => $gt, 'max_tot' => $m['tot'], 'max_in' => $m['in'],
    ];
}

function rc_calc_simple(array $g, array $in): array
{
    $abs = (int) ($in['absent'] ?? 0);
    $total = 0;
    $max = 0;
    $fail = false;
    $await = false;
    $rule = $g['pass_pct'] !== null;
    $reasons = [];
    $vals = [];
    foreach (rc_components() as $k) {
        $c = $g['c'][$k];
        $vals[$k] = null;
        if (!$c['on']) {
            continue;
        }
        $v = ($k === 'external' && ($abs & 1)) ? null : ($in[$k] ?? null);
        $vals[$k] = $v;
        if ($k === 'external' && ($abs & 1)) {
            $fail = true;
            $reasons[] = 'external_absent';
        }
        $cm = rc_c($c['max']);
        if ($v === null) {
            if ($c['req']) {
                $max += $cm;
                if (!($k === 'external' && ($abs & 1))) {
                    $await = true;
                    $reasons[] = $k . '_pending';
                }
            }
            if ($c['min'] !== null) {
                $rule = true;
            }
            continue;
        }
        $total += $v;
        $max += $cm;
        if ($c['min'] !== null) {
            $rule = true;
            if ($v < rc_c($c['min'])) {
                $fail = true;
                $reasons[] = $k . '_below';
            }
        }
    }
    // a subject with no applicable mark entered at all (for example a Practical-only scheme with Practical still blank) has no result yet
    if (!$fail && !$await && $max === 0) {
        $await = true;
        $reasons[] = 'nothing_pending';
    }
    if (!$fail && !$await && $g['pass_pct'] !== null && $max > 0 && $total * 100 < (int) round($g['pass_pct'] * 100) * $max / 100) {
        $fail = true;
        $reasons[] = 'total_below';
    }
    $outcome = $fail ? 'FAIL' : ($await ? 'AWAIT' : ($rule ? 'PASS' : ''));
    return [
        'kind' => 'simple', 'total' => $total, 'max' => $max, 'outcome' => $outcome,
        'grade' => $fail ? (($g['fail_grade'] ?? '') ?: 'FAIL') : ($await ? '' : rc_grade($total, $max)),
        'complete' => !$fail && !$await, 'reasons' => $reasons, 'vals' => $vals, 'gt' => $total,
    ];
}

/**
 * A student's overall result from their subjects. Each subject: total, max (cents), outcome. $scholastic = grade the overall % on
 * the scholastic key (otherwise the caller keeps its own grade).
 * @return array{total:int,max:int,pct:float,outcome:string,fail_grade:string}
 */
function rc_overall(array $subjects): array
{
    $t = 0;
    $m = 0;
    $fail = false;
    $await = false;
    $pass = false;
    $fg = [];
    foreach ($subjects as $s) {
        $t += (int) $s['total'];
        $m += (int) $s['max'];
        $o = (string) ($s['outcome'] ?? '');
        $fail = $fail || $o === 'FAIL';
        $await = $await || $o === 'AWAIT';
        $pass = $pass || $o === 'PASS';
        if ($o === 'FAIL') {
            $fg[(string) ($s['fail_grade'] ?? '')] = true;
        }
    }
    // the grade shown for a failed overall result: the subjects' own fail grade when they all use the same one (e.g. E2), otherwise FAIL
    return ['total' => $t, 'max' => $m, 'pct' => $m > 0 ? round($t / $m * 100, 2) : 0.0, 'outcome' => $fail ? 'FAIL' : ($await ? 'AWAIT' : ($pass ? 'PASS' : '')),
        'fail_grade' => count($fg) === 1 ? (string) array_key_first($fg) : ''];
}

/** Overall grade text for an overall result from rc_overall(). */
function rc_overall_grade(array $o): string
{
    if ($o['outcome'] === 'FAIL') {
        return ($o['fail_grade'] ?? '') ?: 'FAIL';
    }
    return $o['outcome'] === 'AWAIT' ? '' : rc_grade($o['total'], $o['max']);
}

// ----------------------------------------------------------------------------------------------- which scheme applies

const RC_ROMAN = ['i' => 1, 'ii' => 2, 'iii' => 3, 'iv' => 4, 'v' => 5, 'vi' => 6, 'vii' => 7, 'viii' => 8, 'ix' => 9, 'x' => 10, 'xi' => 11, 'xii' => 12];

/** "Class VIII", "8th", "8" -> "8"; "XI Science" -> "11 science"; '' stays ''. */
function rc_class_key(string $c): string
{
    $t = preg_split('~[^\p{L}\p{N}]+~u', mb_strtolower($c, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $t = array_values(array_filter($t, fn($w) => !in_array($w, ['class', 'std', 'standard', 'grade', 'cl'], true)));
    if ($t) {
        $f = preg_replace('~^(\d+)(?:st|nd|rd|th)$~', '$1', $t[0]);
        $t[0] = isset(RC_ROMAN[$f]) ? (string) RC_ROMAN[$f] : $f;
    }
    return implode(' ', $t);
}

/** Lower-case words of a subject name or code, for matching. */
function rc_subject_key(string $s): string
{
    return implode(' ', preg_split('~[^\p{L}\p{N}]+~u', mb_strtolower($s, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: []);
}

/** Does the rule's class key (token prefix) cover this class? */
function rc_class_match(string $ruleKey, string $classKey): bool
{
    if ($ruleKey === '') {
        return true;
    }
    return $classKey === $ruleKey || str_starts_with($classKey . ' ', $ruleKey . ' ');
}

/**
 * Pick the scheme for a subject. $rules: rows with scheme_id, class_key, subject_key, term, year, sort_order, id ('' = any).
 * Most specific rule wins (subject > class > year > term); a tie goes to the lower sort_order, then id.
 * @return ?array the winning rule, or null (= Classic marking)
 */
function rc_pick(array $rules, string $class, string $code, string $name, string $term, string $year): ?array
{
    $ck = rc_class_key($class);
    $keys = array_filter([rc_subject_key($name), rc_subject_key($code)], fn($x) => $x !== '');
    $term = mb_strtolower(trim($term), 'UTF-8');
    $year = mb_strtolower(trim($year), 'UTF-8');
    $best = null;
    $bestScore = -1.0;
    foreach ($rules as $r) {
        $rk = (string) ($r['class_key'] ?? '');
        $sk = (string) ($r['subject_key'] ?? '');
        $rt = mb_strtolower(trim((string) ($r['term'] ?? '')), 'UTF-8');
        $ry = mb_strtolower(trim((string) ($r['year'] ?? '')), 'UTF-8');
        if (!rc_class_match($rk, $ck) || ($sk !== '' && !in_array($sk, $keys, true)) || ($rt !== '' && $rt !== $term) || ($ry !== '' && $ry !== $year)) {
            continue;
        }
        $score = ($sk !== '' ? 8 : 0) + ($rk !== '' ? 4 : 0) + ($ry !== '' ? 2 : 0) + ($rt !== '' ? 1 : 0) + ($rk !== '' ? count(explode(' ', $rk)) / 100 : 0);
        if ($score > $bestScore
            || ($score === $bestScore && ((int) $r['sort_order'] < (int) $best['sort_order'] || ((int) $r['sort_order'] === (int) $best['sort_order'] && (int) $r['id'] < (int) $best['id'])))) {
            $best = $r;
            $bestScore = $score;
        }
    }
    return $best;
}

// ----------------------------------------------------------------------------------------------- presets

/** Ready-made scheme configs (the admin starts from one of these). */
function rc_presets(): array
{
    $c = fn(string $label, float $max, bool $on = true, ?float $min = null) => ['label' => $label, 'on' => $on, 'max' => $max, 'show' => true, 'req' => $label === 'External', 'min' => $min];
    return [
        'phased' => ['kind' => 'phased', 'name' => 'Two-phase 40+10 / 40+10 (NBSE Classes VIII and IX)', 'p1' => ['ext' => 40, 'int' => 10, 'min' => 16], 'p2' => ['ext' => 40, 'int' => 10, 'min' => 16], 'int_on' => true],
        'ext_int_80_20' => ['kind' => 'simple', 'name' => 'External 80 + Internal 20', 'c' => ['internal' => $c('Internal', 20), 'external' => $c('External', 80), 'practical' => $c('Practical', 0, false)], 'pass_pct' => null],
        'ext_pra_80_20' => ['kind' => 'simple', 'name' => 'External 80 + Practical 20', 'c' => ['internal' => $c('Internal', 0, false), 'external' => $c('External', 80), 'practical' => $c('Practical', 20)], 'pass_pct' => null],
        'split_50_50' => ['kind' => 'simple', 'name' => 'External 50 + Practical 50', 'c' => ['internal' => $c('Internal', 0, false), 'external' => $c('External', 50), 'practical' => $c('Practical', 50)], 'pass_pct' => null],
        // Classes XI and XII (HSSLC pattern): marks with pass / fail (the rule book uses E2 and "needs improvement" only for Class IX and X). #ASSUME pass marks (33 % of a 100-mark subject; Science practical subjects 21 External + 12 Practical, each separately) were read from the Nagaland Board "Management of Examinations" booklet (Sec. 4.1-B) through a summarising tool and are NOT yet confirmed against the current circular; the aggregate (165 out of 500) and divisions come from Exam results -> NBSE norms
        'xi_70_30' => ['kind' => 'simple', 'name' => 'Classes XI-XII Science: External 70 + Practical 30', 'c' => ['internal' => $c('Internal', 0, false), 'external' => $c('External', 70, true, 21), 'practical' => $c('Practical', 30, true, 12)], 'pass_pct' => null],
        'xi_50_50' => ['kind' => 'simple', 'name' => 'Classes XI-XII: External 50 + Practical 50 (IP / ITeS)', 'c' => ['internal' => $c('Internal', 0, false), 'external' => $c('External', 50), 'practical' => $c('Practical', 50)], 'pass_pct' => 33],
        'xi_80_20' => ['kind' => 'simple', 'name' => 'Classes XI-XII Arts: External 80 + Internal 20', 'c' => ['internal' => $c('Internal', 20), 'external' => $c('External', 80), 'practical' => $c('Practical', 0, false)], 'pass_pct' => 33],
    ];
}
