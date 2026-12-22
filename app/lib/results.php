<?php
declare(strict_types=1);

function res_grade(float $pct): string
{
    // NBSE absolute 9-point key (A1 .. E2) on the percentage; the same key the marking schemes use (RC_SCALE)
    foreach (RC_SCALE as [$min, $g]) {
        if ($pct >= $min) {
            return $g;
        }
    }
    return 'E2';
}

/** Maximum marks printed under the column headings of the marksheet (Internal / External / Practical / Total): editable list, or automatic. */
const RES_HD_DEFAULT = ['internal' => '10/20', 'external' => '40/70/80', 'practical' => '30/50', 'total' => '100'];

/** @return string e.g. "40/70/80"; '' = automatic (the maximums that the subjects of that result really use) */
function res_head_max(string $k): string
{
    if (setting('res_hd_on', '1') === '0') {
        return '';
    }
    $v = (string) setting('res_hd_' . $k, RES_HD_DEFAULT[$k] ?? '');
    return mb_substr(trim((string) preg_replace('~[^0-9./,+ \-]+~u', '', $v)), 0, 24, 'UTF-8');
}

/** A column heading: the label and, on a second line, its maximum marks ("Internal" / "10/20"). Already escaped. */
function res_hd(string $label, string $max): string
{
    return e($label) . ($max === '' ? '' : '<br><small class="hm">' . e($max) . '</small>');
}

function res_max(): array
{
    return [
        'internal' => max(0.0, (float) setting('res_max_internal', 10)),
        'external' => max(0.0, (float) setting('res_max_external', 70)),
        'practical' => max(0.0, (float) setting('res_max_practical', 20)),
    ];
}

function res_clamp($v, float $max): float
{
    $v = is_numeric($v) ? (float) $v : 0.0;
    $v = max(0.0, $v);
    return $max > 0 ? min($v, $max) : $v;
}

/**
 * Internal / Practical marks: null = the subject has none (blank cell, "-", "–", "NA", "N/A"); a number, including 0, is a mark.
 * (0 means the student scored zero; null means there is nothing to score, so it is also left out of the subject's maximum.)
 */
function res_opt($v, float $max): ?float
{
    if ($v === null) {
        return null;
    }
    if (is_string($v)) {
        $t = trim($v);
        if ($t === '' || preg_match('~^(?:[-\x{2010}-\x{2015}\x{2212}]+|n\.?/?a\.?|nil)$~iu', $t)) {
            return null;
        }
    }
    return res_clamp($v, $max);
}

/** HTML for an Internal / Practical cell: the mark, or the "no marks" sign (dash or blank, see Results settings). */
function res_cell($v): string
{
    if ($v === null) {
        $sign = setting('res_na_display', 'dash') === 'blank' ? '' : '–';
        return ($sign !== '' ? '<span aria-hidden="true">' . $sign . '</span>' : '') . '<span class="sr-only">' . e(lbl('results.na')) . '</span>';
    }
    return e(rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'));
}

/** Neutralise spreadsheet formula injection and control chars. */
function res_text(?string $s, int $max = 150): string
{
    $s = clean_text($s, $max);
    return preg_match('/^[=+\-@\t\r]/', $s) ? "'" . $s : $s;
}

function res_key(string $roll, string $class, string $term, string $year): string
{
    $p = array_map(fn($x) => mb_strtolower(trim($x), 'UTF-8'), [$roll, $class, $term, $year]);
    return implode('|', $p);
}

function res_sig(int $id): string
{
    global $CONFIG;
    return substr(hash_hmac('sha256', 'ms:' . $id, (string) ($CONFIG['secret'] ?? 'x')), 0, 24);
}

function res_period_label(string $v): string
{
    if (setting('res_period_mode', 'auto') === 'auto' && preg_match('/^\d+(st|nd|rd|th)?$/i', trim($v))) {
        return trim($v) . ' Semester';
    }
    return $v;
}

// ----------------------------------------------------------------------------------------------- marking schemes

/** Master switch (Results > Marking schemes). Off = every class uses the classic marking, whatever rules exist. */
function res_schemes_on(): bool
{
    return setting('res_schemes_on', '0') === '1';
}

/** Saved schemes keyed by id: [id => [id, name, kind, active, cfg]]. Cached per request. */
function res_schemes(bool $fresh = false): array
{
    static $cache = null;
    if ($cache === null || $fresh) {
        $cache = [];
        try {
            foreach (DB::all('SELECT id, name, kind, config, active FROM result_schemes ORDER BY name') as $r) {
                $cfg = res_cfg((string) $r['config']);
                if ($cfg) {
                    $cache[(int) $r['id']] = ['id' => (int) $r['id'], 'name' => (string) $r['name'], 'kind' => (string) $r['kind'], 'active' => (int) $r['active'] === 1, 'cfg' => $cfg];
                }
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return $cache;
}

/** Decode and normalise a stored scheme config; null when it is missing or unreadable. */
function res_cfg(?string $json): ?array
{
    if ($json === null || $json === '') {
        return null;
    }
    $a = json_decode($json, true);
    try {
        return is_array($a) ? rc_norm($a) : null;
    } catch (InvalidArgumentException $e) {
        return null;
    }
}

/** Rules in force: none while the switch is off; rules of inactive or deleted schemes are skipped (scheme 0 = explicit Classic). */
function res_rules(bool $fresh = false): array
{
    static $cache = null;
    if ($cache === null || $fresh) {
        $cache = [];
        try {
            $sc = res_schemes($fresh);
            foreach (DB::all('SELECT * FROM result_scheme_rules ORDER BY sort_order, id') as $r) {
                $sid = (int) $r['scheme_id'];
                if ($sid === 0 || (isset($sc[$sid]) && $sc[$sid]['active'])) {
                    $cache[] = $r;
                }
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return res_schemes_on() ? $cache : [];
}

/** The scheme a subject would be marked with right now ('auto'), or null = classic marking. @return ?array{id:int,cfg:array,name:string} */
function res_resolve(string $class, string $code, string $name, string $term, string $year): ?array
{
    if (!res_schemes_on()) {
        return null;
    }
    $rule = rc_pick(res_rules(), $class, $code, $name, $term, $year);
    $sc = $rule && (int) $rule['scheme_id'] > 0 ? (res_schemes()[(int) $rule['scheme_id']] ?? null) : null;
    return $sc ? ['id' => $sc['id'], 'cfg' => $sc['cfg'], 'name' => $sc['name']] : null;
}

/**
 * Which scheme to mark one submitted subject row with. $s['scheme']: 'auto' (default; follow the rules), 'keep' (the row's saved
 * scheme, frozen as saved), '0' (classic) or a scheme id. null = classic marking.
 * @return ?array{id:?int,cfg:array}
 */
function res_select_scheme(array $s, array $h, string $code, string $name, ?int $resultId): ?array
{
    $mode = (string) ($s['scheme'] ?? 'auto');
    if ($mode === 'keep') {
        $rid = (int) ($s['rs_id'] ?? 0);
        $r = ($rid > 0 && $resultId) ? DB::one('SELECT scheme_id, cfg FROM result_subjects WHERE id = ? AND result_id = ?', [$rid, $resultId]) : null;
        $cfg = $r ? res_cfg($r['cfg']) : null;
        return $cfg ? ['id' => $r['scheme_id'] !== null ? (int) $r['scheme_id'] : null, 'cfg' => $cfg] : null;
    }
    if (!res_schemes_on() || $mode === '0') {
        return null;
    }
    if (ctype_digit($mode) && (int) $mode > 0) {
        $sc = res_schemes()[(int) $mode] ?? null;
        if (!$sc || !$sc['active']) {
            throw new RuntimeException("$name: the chosen marking scheme is not available.");
        }
        return ['id' => $sc['id'], 'cfg' => $sc['cfg']];
    }
    $r = res_resolve($h['class'], $code, $name, $h['term'], $h['year']);
    return $r ? ['id' => $r['id'], 'cfg' => $r['cfg']] : null;
}

/** Inputs of a stored scheme row, in cents, ready for rc_calc(). */
function res_row_input(array $r, array $cfg): array
{
    $c = fn($v) => $v === null ? null : rc_c($v);
    if ($cfg['kind'] === 'phased') {
        return ['p1_ext' => $c($r['p1_ext'] ?? null), 'p1_int' => $c($r['p1_int'] ?? null), 'p2_ext' => $c($r['p2_ext'] ?? null), 'p2_int' => $c($r['p2_int'] ?? null), 'absent' => (int) ($r['absent'] ?? 0)];
    }
    return ['internal' => $c($r['internal'] ?? null), 'external' => $c($r['external'] ?? null), 'practical' => $c($r['practical'] ?? null), 'absent' => (int) ($r['absent'] ?? 0)];
}

/** A stored subject row seen through its frozen scheme: ['cfg' => ..., 'calc' => ...], or null for classic rows. */
function res_row_view(array $r): ?array
{
    $cfg = res_cfg($r['cfg'] ?? null);
    return $cfg ? ['cfg' => $cfg, 'calc' => rc_calc($cfg, res_row_input($r, $cfg))] : null;
}

/** Build the database row of one scheme-marked subject from the submitted values. @throws RuntimeException on bad or over-maximum marks */
function res_scheme_row(array $sel, array $s, string $code, string $name): array
{
    $cfg = $sel['cfg'];
    $fields = $cfg['kind'] === 'phased'
        ? ['p1_ext' => 'Phase I External', 'p1_int' => 'Phase I Internal', 'p2_ext' => 'Phase II External', 'p2_int' => 'Phase II Internal']
        : ['internal' => $cfg['c']['internal']['label'], 'external' => $cfg['c']['external']['label'], 'practical' => $cfg['c']['practical']['label']];
    $in = [];
    $absent = 0;
    foreach ($fields as $k => $label) {
        $p = rc_parse($s[$k] ?? null);
        if ($p['err'] !== null) {
            throw new RuntimeException("$name: $label must be a number (0 or more), AB for absent, or empty.");
        }
        if ($p['abs']) {
            if ($k !== 'p1_ext' && $k !== 'p2_ext' && $k !== 'external') {
                throw new RuntimeException("$name: AB (absent) can only be used for the External / Phase External marks.");
            }
            $absent |= $k === 'p2_ext' ? 2 : 1;
        }
        $in[$k] = $p['v'];
    }
    $in['absent'] = $absent;
    if ($cfg['kind'] === 'simple') {
        foreach (rc_components() as $k) {
            if (!$cfg['c'][$k]['on']) {
                $in[$k] = null;
            }
        }
        if (($absent & 1) && !$cfg['c']['external']['on']) {
            $absent = 0;
            $in['absent'] = 0;
        }
    }
    $err = rc_check($cfg, $in);
    if ($err) {
        throw new RuntimeException($name . ' – ' . implode(' ', $err));
    }
    $x = rc_calc($cfg, $in);
    $row = ['code' => $code, 'name' => $name, 'internal' => null, 'external' => null, 'practical' => null, 'p1_ext' => null, 'p1_int' => null, 'p2_ext' => null, 'p2_int' => null];
    if ($cfg['kind'] === 'phased') {
        $row['internal'] = $x['in'] === null ? null : rc_m($x['in']);
        $row['external'] = rc_m($x['tot']);
        foreach (['p1_ext', 'p1_int', 'p2_ext', 'p2_int'] as $k) {
            $row[$k] = $in[$k] === null ? null : rc_m($in[$k]);
        }
    } else {
        foreach (rc_components() as $k) {
            $row[$k] = $in[$k] === null ? null : rc_m($in[$k]);
        }
    }
    return $row + [
        'total' => rc_m($x['total']), 'grade' => $x['grade'], 'absent' => $absent, 'scheme_id' => $sel['id'],
        'cfg' => json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'outcome' => $x['outcome'], '_max' => $x['max'] / 100,
    ];
}

/** Header totals, percentage, grade and outcome from finished subject rows (each with total, grade, _max, outcome, cfg). */
function res_header(array $h, array $rows): array
{
    $sum = 0.0;
    $maxTotal = 0.0;
    $scheme = false;
    foreach ($rows as $r) {
        $sum += $r['total'];
        $maxTotal += $r['_max'];
        $scheme = $scheme || !empty($r['cfg']);
    }
    $norm = rn_for((string) ($h['class'] ?? ''));   // NBSE norms by class (display layer; null when switched off or no profile matches the class)
    $nin = fn() => array_map(fn($r) => rn_row_in($norm, rc_c($r['total']) ?? 0, rc_c($r['_max']) ?? 0, (string) ($r['outcome'] ?? ''), !empty($r['cfg'])), array_values($rows));
    if (!$scheme) {
        $pct = $maxTotal > 0 ? round($sum / $maxTotal * 100, 2) : 0;
        return $h + ['total' => round($sum, 2), 'max_total' => $maxTotal, 'percentage' => $pct, 'grade' => res_grade((float) $pct), 'outcome' => $norm ? rn_overall($norm, $nin(), '')['outcome'] : ''];
    }
    $o = rc_overall(array_map(fn($r) => ['total' => rc_c($r['total']) ?? 0, 'max' => rc_c($r['_max']) ?? 0, 'outcome' => (string) ($r['outcome'] ?? ''),
        'fail_grade' => (string) ((!empty($r['cfg']) ? res_cfg((string) $r['cfg']) : null)['fail_grade'] ?? '')], $rows));
    if ($norm) {
        $o['outcome'] = rn_overall($norm, $nin(), $o['outcome'])['outcome'];
    }
    return $h + ['total' => $o['total'] / 100, 'max_total' => $o['max'] / 100, 'percentage' => $o['pct'], 'grade' => rc_overall_grade($o), 'outcome' => $o['outcome']];
}

/** Classic marking of one subject (Internal / External / Practical against the maximums in Results settings). */
function res_classic_row(array $s, string $code, string $name, array $mx): array
{
    // Internal and Practical are judged per subject: no marks (null) means the component does not exist for this subject,
    // so it is not counted in that subject's maximum either.
    $i = res_opt($s['internal'] ?? null, $mx['internal']);
    $x = res_clamp($s['external'] ?? 0, $mx['external']);
    $p = res_opt($s['practical'] ?? null, $mx['practical']);
    $t = round(($i ?? 0) + $x + ($p ?? 0), 2);
    $subMax = $mx['external'] + ($i !== null ? $mx['internal'] : 0) + ($p !== null ? $mx['practical'] : 0);
    return ['code' => $code, 'name' => $name, 'internal' => $i, 'external' => $x, 'practical' => $p,
        'total' => $t, 'grade' => res_grade($subMax > 0 ? $t / $subMax * 100 : 0), '_max' => $subMax];
}

/** Create/update a result with its subjects. $subjects: [[code,name,internal,external,practical, scheme?, rs_id?, p1_ext?, p1_int?, p2_ext?, p2_int?], ...]
 * $opt['keep_scheme_rows']: subjects on a marking scheme that are not in $subjects are kept (used by the classic CSV import).
 * @throws RuntimeException on validation/duplicate problems
 */
function res_save(array $h, array $subjects, ?int $id = null, array $opt = []): array
{
    $h = [
        'roll_no' => res_text($h['roll_no'] ?? '', 40), 'student_name' => res_text($h['student_name'] ?? '', 150),
        'class' => res_text($h['class'] ?? '', 40), 'section' => res_text($h['section'] ?? '', 20),
        'term' => res_text($h['term'] ?? '', 60), 'year' => res_text($h['year'] ?? '', 20), 'status' => !empty($h['status']) ? 1 : 0,
    ];
    foreach (['roll_no' => 'Roll No', 'student_name' => 'Name', 'class' => 'Class', 'term' => 'Semester/Term', 'year' => 'Year'] as $k => $l) {
        if ($h[$k] === '') {
            throw new RuntimeException("$l is required.");
        }
    }
    $mx = res_max();
    $rows = [];
    foreach ($subjects as $s) {
        $name = res_text($s['name'] ?? '', 150);
        if ($name === '') {
            continue;
        }
        $code = res_text($s['code'] ?? '', 30);
        $sel = res_select_scheme($s, $h, $code, $name, $id);
        if ($sel !== null) {
            $rows[] = res_scheme_row($sel, $s, $code, $name);
            continue;
        }
        $rows[] = res_classic_row($s, $code, $name, $mx);
    }
    if (!$rows) {
        throw new RuntimeException('Add at least one subject.');
    }
    $h['lookup_key'] = res_key($h['roll_no'], $h['class'], $h['term'], $h['year']);

    return DB::tx(function () use ($h, $rows, $id, $opt) {
        $dup = DB::one('SELECT id FROM results WHERE lookup_key = ?', [$h['lookup_key']]);
        if ($id !== null && $dup && (int) $dup['id'] !== $id) {
            throw new RuntimeException('A result with the same Roll No, Class, Term and Year already exists.');
        }
        $rid = $id ?? ($dup ? (int) $dup['id'] : null);
        $keepIds = [];
        if ($rid !== null && !empty($opt['keep_scheme_rows'])) {
            $have = [];
            foreach ($rows as $r) {
                $have[rc_subject_key($r['name'])] = true;
            }
            foreach (DB::all('SELECT * FROM result_subjects WHERE result_id = ? AND cfg IS NOT NULL ORDER BY sort_order', [$rid]) as $old) {
                $view = res_row_view($old);
                if ($view && !isset($have[rc_subject_key((string) $old['name'])])) {
                    $keepIds[] = (int) $old['id'];
                    $rows[] = ['total' => (float) $old['total'], '_max' => $view['calc']['max'] / 100, 'outcome' => $old['outcome'], 'cfg' => $old['cfg'], '_keep' => (int) $old['id']];
                }
            }
        }
        $head = res_header($h, $rows);
        $created = false;
        if ($rid !== null) {
            DB::update('results', $head + ['updated_at' => now()], 'id = ?', [$rid]);
        } else {
            $rid = DB::insert('results', $head + ['created_at' => now(), 'updated_at' => now()]);
            $created = true;
        }
        if ($keepIds) {
            DB::exec('DELETE FROM result_subjects WHERE result_id = ? AND id NOT IN (' . implode(',', $keepIds) . ')', [$rid]);
        } else {
            DB::exec('DELETE FROM result_subjects WHERE result_id = ?', [$rid]);
        }
        $n = 0;
        foreach ($rows as $r) {
            if (isset($r['_keep'])) {
                continue;
            }
            $n++;
            DB::insert('result_subjects', array_diff_key($r, ['_max' => 1]) + ['result_id' => $rid, 'sort_order' => $n]);
        }
        if ($keepIds) {
            foreach ($keepIds as $kid) {
                DB::exec('UPDATE result_subjects SET sort_order = ? WHERE id = ?', [++$n, $kid]);
            }
        }
        return ['id' => $rid, 'created' => $created];
    });
}

// ----------------------------------------------------------------------------------------------- display helpers

/** Columns a simple scheme shows (on + shown on the marksheet), in the classic order. @return list<array{key:string,label:string,max:int}> */
function res_simple_cols(array $cfg): array
{
    $o = [];
    foreach (rc_components() as $k) {
        $c = $cfg['c'][$k];
        if ($c['on'] && $c['show']) {
            $o[] = ['key' => $k, 'label' => $c['label'], 'max' => rc_c($c['max'])];
        }
    }
    return $o;
}

/** Layout signature of a stored subject row: rows with the same signature share one table. */
function res_layout_sig(?array $view): string
{
    if ($view === null) {
        return 'classic';
    }
    $c = $view['cfg'];
    if ($c['kind'] === 'phased') {
        return 'phased:' . substr(md5(json_encode([$c['p1'], $c['p2'], $c['int_on']])), 0, 10);
    }
    return 'simple:' . substr(md5(json_encode(res_simple_cols($c))), 0, 10);
}

/**
 * Split a result's subject rows into tables, one per layout, in order of first appearance.
 * @return list<array{sig:string,kind:string,cfg:?array,rows:list<array>}> each row = ['row' => db row, 'view' => ?array]
 */
function res_group_layouts(array $subs): array
{
    $g = [];
    foreach (array_values($subs) as $i => $s) {
        $view = res_row_view($s);
        $sig = res_layout_sig($view);
        $g[$sig] ??= ['sig' => $sig, 'kind' => $view ? $view['cfg']['kind'] : 'classic', 'cfg' => $view['cfg'] ?? null, 'rows' => []];
        $g[$sig]['rows'][] = ['row' => $s, 'view' => $view, 'i' => $i];
    }
    return array_values($g);
}

/**
 * ONE table for all the subjects of a result, whatever their layouts (classic / simple scheme / two-phase).
 * Columns = union of what the layouts show; a subject without a given mark gets a dash. Rows keep the saved subject order.
 * Layouts that mix two-phase with the others share the Internal / External / Total columns (IN = Internal, Tot = External, G.T = Total)
 * and the phase columns P-I / P-II come first; with only two-phase subjects the usual P-I, P-II, Tot, IN, G.T header is kept.
 * A column's maximum goes into the header when every subject agrees on it; otherwise each cell carries its own "/max".
 * Presentation only: marks, totals and grades come untouched from res_row_cells() / the stored rows.
 * @param array $groups from res_group_layouts()
 * @return array{cols:list<array{key:string,label:string,max:string,multi:bool,cell_max:bool,grade:bool}>,rows:list<array{row:array,cells:array<string,array>,max:array<string,string>}>,wide:bool} wide = 7+ mark columns (scrolls on phones)
 */
function res_table_model(array $groups, ?array $norm = null): array
{
    $phased = false;
    $flat = false;
    foreach ($groups as $g) {
        $g['kind'] === 'phased' ? $phased = true : $flat = true;
    }
    $mixed = $phased && $flat;
    $n = fn($x) => rtrim(rtrim(number_format((float) $x, 2, '.', ''), '0'), '.');
    $dl = ['internal' => lbl('results.internal'), 'external' => lbl('results.external'), 'practical' => lbl('results.practical'), 'total' => lbl('results.total'), 'grade' => ($norm && $norm['grade'] === 'passfail') ? lbl('results.subject_result') : lbl('results.grade'),
        'p1' => lbl('results.p1'), 'p2' => lbl('results.p2'), 'tot' => lbl('results.tot'), 'in' => lbl('results.in'), 'gt' => lbl('results.gt')];
    $defs = [];     // slot key => ['labels' => [...], 'maxes' => [... ?string]] over the layouts that have the slot
    $rows = [];
    foreach ($groups as $g) {
        $cfg = $g['cfg'];
        // slots of this layout, in cell order (res_row_cells): key, label, max
        $slots = [];
        if ($g['kind'] === 'phased') {
            $m = rc_max($cfg);
            $slots[] = ['p1', $dl['p1'], rc_f($m['p1_ext'])];
            $slots[] = ['p2', $dl['p2'], rc_f($m['p2_ext'])];
            $slots[] = $mixed ? ['external', $dl['external'], rc_f($m['tot'])] : ['tot', $dl['tot'], rc_f($m['tot'])];
            if ($cfg['int_on']) {
                $slots[] = $mixed ? ['internal', $dl['internal'], rc_f($m['in'])] : ['in', $dl['in'], rc_f($m['in'])];
            }
            $slots[] = $mixed ? ['total', $dl['total'], null] : ['gt', $dl['gt'], rc_f($m['gt'])];
        } elseif ($g['kind'] === 'simple') {
            foreach (res_simple_cols($cfg) as $col) {
                $slots[] = [$col['key'], $col['label'], rc_f($col['max'])];
            }
            $slots[] = ['total', $dl['total'], null];
        } else {
            $mx = res_max();
            foreach (['internal', 'external', 'practical'] as $k) {
                $slots[] = [$k, $dl[$k], $n($mx[$k])];
            }
            $slots[] = ['total', $dl['total'], null];
        }
        $slots[] = ['grade', $dl['grade'], null];
        foreach ($slots as [$k, $label, $max]) {
            $defs[$k]['labels'][] = $label;
            $defs[$k]['maxes'][] = $max;
        }
        foreach ($g['rows'] as $x) {
            $cells = res_row_cells($g['kind'], $cfg, $x['row'], $x['view'], $norm);
            $keyed = [];
            $maxes = [];
            foreach ($slots as $i => [$k, , $max]) {
                $keyed[$k] = $cells[$i];
                if ($max !== null) {
                    $maxes[$k] = $max;
                }
            }
            $rows[] = ['i' => $x['i'] ?? count($rows), 'row' => $x['row'], 'cells' => $keyed, 'max' => $maxes];
        }
    }
    usort($rows, fn($a, $b) => $a['i'] <=> $b['i']);
    $order = $phased && !$flat ? ['p1', 'p2', 'tot', 'in', 'gt', 'grade'] : ($mixed ? ['p1', 'p2', 'internal', 'external', 'practical', 'total', 'grade'] : ['internal', 'external', 'practical', 'total', 'grade']);
    $cols = [];
    foreach ($order as $k) {
        if (!isset($defs[$k])) {
            continue;
        }
        $d = $defs[$k];
        $labels = array_values(array_unique($d['labels']));
        $all = !in_array(null, $d['maxes'], true);
        $u = array_values(array_unique($d['maxes']));
        if ($all) {
            usort($u, fn($a, $b) => (float) $a <=> (float) $b);   // 20/30/50
        }
        // subjects that name a column differently (Theory / External) share the header: every name, once
        $cols[] = ['key' => $k, 'label' => implode(' / ', $labels), 'max' => $all ? implode('/', $u) : '', 'multi' => $all && count($u) > 1, 'cell_max' => $all && count($u) > 1, 'grade' => $k === 'grade'];
    }
    foreach ($cols as &$c) {
        // the editable heading list (Results settings) replaces the automatic maximums; the marks in the cells then stay clean
        if (in_array($c['key'], ['internal', 'external', 'practical', 'total'], true) && ($hm = res_head_max($c['key'])) !== '') {
            $c['max'] = $hm;
            $c['multi'] = false;
            $c['cell_max'] = false;
        }
    }
    unset($c);
    return ['cols' => $cols, 'rows' => $rows, 'wide' => count($cols) >= 7];
}

/**
 * The mark cells of one subject row (after Code/Subject, before Remarks): ['t' => text, 'c' => css tokens, 'n' => note for screen readers].
 * Tokens: rs-na (no such mark), rs-withheld (Phase II not counted), rs-pending (not entered yet), rs-low, rs-fail, rs-await.
 * The last cell is the grade ("FAIL" / grade / "Awaited"); the one before it is the total.
 * @param string $kind classic|phased|simple
 */
function res_row_cells(string $kind, ?array $cfg, array $s, ?array $v, ?array $norm = null): array
{
    $n = fn($x) => rtrim(rtrim(number_format((float) $x, 2, '.', ''), '0'), '.');
    $row = [];
    if ($kind === 'phased' && $v) {
        $c = $v['calc'];
        $abs = (int) $s['absent'];
        $row[] = ($abs & 1) ? ['t' => 'AB', 'c' => 'rs-low'] : (($c['p1_ext'] ?? null) === null ? ['t' => '', 'c' => 'rs-pending', 'n' => 'Not entered yet'] : ['t' => rc_f($c['p1_ext']), 'c' => ($c['s1'] === RC_ST_BELOW ? 'rs-low' : '')]);
        if ($c['p2_counted']) {
            $row[] = ['t' => rc_f($c['p2_ext']), 'c' => ''];
        } elseif ($abs & 2) {
            $row[] = ['t' => '', 'c' => 'rs-withheld', 'n' => 'Absent'];
        } elseif ($c['s2'] === RC_ST_BELOW) {
            $row[] = ['t' => '', 'c' => 'rs-withheld', 'n' => 'Not counted (below the pass mark)'];
        } else {
            $row[] = ['t' => '', 'c' => 'rs-pending', 'n' => 'Not entered yet'];
        }
        $row[] = ['t' => rc_f($c['tot']), 'c' => ''];
        if ($cfg['int_on']) {
            $row[] = $c['in'] === null ? ['t' => '', 'c' => 'rs-na'] : ['t' => rc_f($c['in']), 'c' => ''];
        }
        $row[] = ['t' => rc_f($c['gt']), 'c' => ''];
    } elseif ($kind === 'simple' && $v) {
        $c = $v['calc'];
        foreach (res_simple_cols($cfg) as $col) {
            $val = $c['vals'][$col['key']] ?? null;
            if ($col['key'] === 'external' && ((int) $s['absent'] & 1)) {
                $row[] = ['t' => 'AB', 'c' => 'rs-low'];
            } elseif ($val === null) {
                // only a blank External can be "not entered yet"; a blank Internal / Practical is simply not allotted (dash)
                $row[] = $cfg['c'][$col['key']]['req'] ? ['t' => '', 'c' => 'rs-pending', 'n' => 'Not entered yet'] : ['t' => '', 'c' => 'rs-na'];
            } else {
                $row[] = ['t' => rc_f($val), 'c' => ''];
            }
        }
        $row[] = ['t' => rc_f($c['total']), 'c' => ''];
    } else {
        foreach (['internal', 'external', 'practical'] as $k) {
            $row[] = $s[$k] === null ? ['t' => '', 'c' => 'rs-na'] : ['t' => $n($s[$k]), 'c' => ''];
        }
        $row[] = ['t' => $n($s['total']), 'c' => ''];
    }
    $o = (string) $s['outcome'];
    $last = ['t' => $o === 'AWAIT' ? 'Awaited' : (string) $s['grade'], 'c' => $o === 'FAIL' ? 'rs-fail' : ($o === 'AWAIT' ? 'rs-await' : '')];
    if ($norm && $v) {
        // NBSE norms by class (display only): the words / grade the profile prints for this subject
        $last = rn_subject_cell($norm, $o, (int) ($v['calc']['total'] ?? 0), (int) ($v['calc']['max'] ?? 0)) ?? $last;
    } elseif ($norm) {
        [$tc, $mc] = res_classic_cents($s);
        $last = rn_subject_cell($norm, rn_classic_outcome($norm, $tc, $mc), $tc, $mc) ?? $last;
    }
    $row[] = $last;
    return $row;
}

/** Total and maximum (cents) of a classic row, from the stored marks and the CURRENT Results-settings maxima. @return int[] [total, max] */
function res_classic_cents(array $s): array
{
    $mx = res_max();
    $m = $mx['external'] + ($s['internal'] !== null ? $mx['internal'] : 0) + ($s['practical'] !== null ? $mx['practical'] : 0);
    return [rc_c((float) $s['total']) ?? 0, rc_c((float) $m) ?? 0];
}

/**
 * Notes under the marksheet: which maximum marks each subject of THIS result really uses, per component.
 * @param array $groups from res_group_layouts()  @param array $mx global classic maximums (res_max())
 * @return string[] e.g. ["Internal: 20 – English, Alt. English", "External: 80 – English · 70 – Physics, Chemistry"]
 */
function res_max_notes(array $groups, array $mx): array
{
    $by = ['internal' => [], 'external' => [], 'practical' => []];
    $all = 0;
    $n = fn($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    foreach ($groups as $g) {
        foreach ($g['rows'] as $x) {
            $s = $x['row'];
            $nm = trim((string) $s['name']);
            $all++;
            if ($g['kind'] === 'classic' || !$x['view']) {
                $by['external'][$n($mx['external'])][] = $nm;
                if ($s['internal'] !== null) {
                    $by['internal'][$n($mx['internal'])][] = $nm;
                }
                if ($s['practical'] !== null) {
                    $by['practical'][$n($mx['practical'])][] = $nm;
                }
            } elseif ($g['kind'] === 'phased') {
                $c = $x['view']['calc'];
                $by['external'][rc_f((int) $c['max_tot'])][] = $nm;
                if ((int) $c['max_in'] > 0) {
                    $by['internal'][rc_f((int) $c['max_in'])][] = $nm;
                }
            } else {
                $m = rc_max($g['cfg']);
                foreach (['internal', 'external', 'practical'] as $k) {
                    if ((int) ($m[$k] ?? 0) > 0) {
                        $by[$k][rc_f((int) $m[$k])][] = $nm;
                    }
                }
            }
        }
    }
    $out = [];
    foreach (['internal' => 'results.internal', 'external' => 'results.external', 'practical' => 'results.practical'] as $k => $lb) {
        if (!$by[$k]) {
            continue;
        }
        krsort($by[$k], SORT_NUMERIC);
        $parts = [];
        foreach ($by[$k] as $max => $names) {
            $parts[] = $max . ' – ' . (count($names) === $all ? lbl('results.all_subjects') : implode(', ', array_unique($names)));
        }
        $out[] = lbl($lb) . ': ' . implode(' · ', $parts);
    }
    return $out;
}

/** The three components of the maximum-mark notes (label keys), up to RES_MN_ROWS "maximum + subjects" lines each. Presentation only. */
const RES_MN_COMPONENTS = ['internal' => 'results.internal', 'external' => 'results.external', 'practical' => 'results.practical'];
const RES_MN_ROWS = 3;

/** Subject names from a comma / semicolon / new-line separated text: trimmed, control characters removed, 60 characters each. @return string[] */
function res_mn_names(string $s): array
{
    $out = [];
    foreach (preg_split('~[,;\r\n]+~u', $s) ?: [] as $p) {
        $p = trim((string) preg_replace('~\s+~u', ' ', (string) preg_replace('~[\x00-\x1F\x7F]~u', '', $p)));
        if ($p !== '') {
            $out[] = mb_substr($p, 0, 60, 'UTF-8');
        }
    }
    return array_slice($out, 0, 30);
}

/**
 * Cleans the posted (or stored) note lines. A line needs a maximum; empty subjects mean "all subjects".
 * @param mixed $in ['internal' => [['max' => '50', 'sub' => 'English, Alt. English'], …], …]
 * @return array{0:array<string,array<int,array{max:string,sub:string}>>,1:string[]} lines, errors
 */
function res_mn_clean($in): array
{
    $out = [];
    $err = [];
    foreach (RES_MN_COMPONENTS as $k => $lb) {
        $rows = [];
        $src = is_array($in) && is_array($in[$k] ?? null) ? array_values($in[$k]) : [];
        foreach (array_slice($src, 0, RES_MN_ROWS) as $i => $r) {
            if (!is_array($r)) {
                continue;
            }
            $raw = trim((string) ($r['max'] ?? ''));
            $max = mb_substr(trim((string) preg_replace('~[^0-9./,+ \-]+~u', '', $raw)), 0, 12, 'UTF-8');
            $sub = implode(', ', res_mn_names((string) ($r['sub'] ?? '')));
            if ($max === '') {
                if ($raw !== '' || $sub !== '') {
                    $err[] = lbl($lb) . ' line ' . ($i + 1) . ': type the maximum marks as a number (for example 50), or clear the line.';
                }
                continue;
            }
            $rows[] = ['max' => $max, 'sub' => $sub];
        }
        $out[$k] = $rows;
    }
    return [$out, $err];
}

/** The saved note lines (setting res_mnotes, JSON), cleaned again on every read. */
function res_mn_load(): array
{
    $j = json_decode((string) setting('res_mnotes', ''), true);
    return res_mn_clean(is_array($j) ? $j : [])[0];
}

/** Lowercase, single-spaced subject name for matching the list against the subjects of one sheet. */
function res_mn_key(string $n): string
{
    return mb_strtolower(trim((string) preg_replace('~\s+~u', ' ', $n)), 'UTF-8');
}

/**
 * Notes from the administrator's own list (Exam results → Settings). With res_mn_filter on, subject names that this student's sheet does not have are left out
 * (and a line without any subject left is not printed); a line with no subjects typed means "all subjects".
 * @param array $groups from res_group_layouts()  @return string[]
 */
function res_max_notes_list(array $groups): array
{
    $cfg = res_mn_load();
    $filter = setting('res_mn_filter', '0') === '1';
    $on = [];
    if ($filter) {
        foreach ($groups as $g) {
            foreach ($g['rows'] as $x) {
                $on[res_mn_key((string) $x['row']['name'])] = true;
            }
        }
    }
    $out = [];
    foreach (RES_MN_COMPONENTS as $k => $lb) {
        $parts = [];
        foreach ($cfg[$k] ?? [] as $r) {
            if ($r['sub'] === '') {
                $parts[] = $r['max'] . ' – ' . lbl('results.all_subjects');
                continue;
            }
            $names = res_mn_names($r['sub']);
            if ($filter) {
                $names = array_values(array_filter($names, fn($n) => isset($on[res_mn_key($n)])));
            }
            if ($names) {
                $parts[] = $r['max'] . ' – ' . implode(', ', $names);
            }
        }
        if ($parts) {
            $out[] = lbl($lb) . ': ' . implode(' · ', $parts);
        }
    }
    return $out;
}

/** Lines of the maximum-marks notes at the bottom of the marksheet, by the Results setting: automatic (default), the administrator's list, or none. @return string[] */
function res_marksheet_notes(array $groups, array $mx): array
{
    $m = (string) setting('res_mn_mode', 'auto');
    if ($m === 'off') {
        return [];
    }
    return $m === 'list' ? res_max_notes_list($groups) : res_max_notes($groups, $mx);
}

/** Grade key as text lines for marksheets, for the table kinds present in $groups. @return string[] */
function res_legend(array $groups, ?array $norm = null): array
{
    $out = [];
    $any = false;
    $pass = [];
    $fg = [];
    foreach ($groups as $g) {
        $any = true;
        if ($g['kind'] === 'classic') {
            continue;
        }
        $fgl = ($g['cfg']['fail_grade'] ?? '') ?: 'FAIL';
        $fg[$fgl] = true;
        if ($g['kind'] === 'phased') {
            $c = $g['cfg'];
            if ($c['p1']['min'] !== null || $c['p2']['min'] !== null) {
                $pass[] = 'Pass: at least ' . ($c['p1']['min'] === null ? '–' : rc_f(rc_c($c['p1']['min']))) . ' in the External marks of Phase I and at least ' . ($c['p2']['min'] === null ? '–' : rc_f(rc_c($c['p2']['min']))) . ' in Phase II (Internal marks are not counted for pass or fail).' . (($norm && $norm['fail_print'] !== 'scheme') ? '' : ' ' . $fgl . ' replaces the grade.');
            }
        } elseif (($t = res_simple_pass_text($g['cfg'])) !== '') {
            $pass[] = $t;
        }
    }
    if ($any) {
        $parts = [];
        foreach (RC_SCALE as $i => [$min, $g]) {
            $hi = $i === 0 ? 100 : RC_SCALE[$i - 1][0] - 1;
            $parts[] = $min === 0 ? "$g $hi and below" : ($min === $hi ? "$g $min" : "$g {$min}–{$hi}");
        }
        if (!$norm || $norm['grade'] !== 'passfail') {
            $out[] = 'Grades (total out of 100): ' . implode(' · ', $parts);
        }
        $out = array_merge($out, array_values(array_unique($pass)));
        if (!$norm || $norm['fail_print'] === 'scheme') {
            foreach (array_keys($fg) as $f) {
                if ($f !== 'FAIL') {
                    $out[] = 'Where the pass rule is not met the grade shown is ' . $f . '.';
                }
            }
        }
        $out = array_merge($out, rn_legend($norm));
    }
    return $out;
}

/** "Pass (External 70 + Practical 30): at least 21 in External and 12 in Practical." for a simple scheme with pass rules; '' when it has none. */
function res_simple_pass_text(array $cfg): string
{
    $parts = [];
    $sum = [];
    foreach (rc_components() as $k) {
        $c = $cfg['c'][$k];
        if (!$c['on']) {
            continue;
        }
        $sum[] = $c['label'] . ' ' . rc_f(rc_c($c['max']));
        if ($c['min'] !== null) {
            $parts[] = rc_f(rc_c($c['min'])) . ' in ' . $c['label'];
        }
    }
    if ($cfg['pass_pct'] !== null) {
        $parts[] = rc_f(rc_c($cfg['pass_pct'])) . '% of the total';
    }
    return $parts ? 'Pass (' . implode(' + ', $sum) . '): at least ' . implode(' and ', $parts) . '.' : '';
}

/** Plain-words remark for one reason code of rc_calc(). */
function res_reason_text(string $code, array $cfg): string
{
    if ($cfg['kind'] === 'phased') {
        $min = fn(string $p) => $cfg[$p]['min'] === null ? '' : ' (' . rc_f(rc_c($cfg[$p]['min'])) . ')';
        return match ($code) {
            'p1_below' => 'Phase I below the pass mark' . $min('p1'),
            'p2_below' => 'Phase II below the pass mark' . $min('p2') . ' – not counted',
            'p1_absent' => 'Absent in Phase I',
            'p2_absent' => 'Absent in Phase II – not counted',
            'p1_pending' => 'Phase I not entered yet',
            'p2_pending' => 'Phase II not entered yet',
            default => '',
        };
    }
    foreach (rc_components() as $k) {
        $l = $cfg['c'][$k]['label'];
        if ($code === $k . '_pending') {
            return "$l not entered yet";
        }
        if ($code === $k . '_below') {
            return "$l below the pass mark" . ($cfg['c'][$k]['min'] === null ? '' : ' (' . rc_f(rc_c($cfg['c'][$k]['min'])) . ')');
        }
    }
    return match ($code) {
        'external_absent' => 'Absent',
        'nothing_pending' => 'No marks entered yet',
        'total_below' => 'Below the overall pass mark (' . rc_f(rc_c($cfg['pass_pct'] ?? 0)) . '%)',
        default => '',
    };
}

/** Text for a stored outcome: PASS / FAIL / Awaited / ''. */
function res_outcome_label(string $o): string
{
    return ['PASS' => 'Pass', 'FAIL' => 'Fail', 'AWAIT' => 'Awaited'][$o] ?? '';
}

/** Data the entry form's live preview needs (the same rules and scale the server uses). */
function res_form_js(): array
{
    $schemes = [];
    foreach (res_schemes() as $id => $s) {
        if ($s['active']) {
            $schemes[$id] = ['name' => $s['name'], 'cfg' => $s['cfg']];
        }
    }
    $rules = [];
    foreach (res_rules() as $r) {
        $rules[] = ['id' => (int) $r['id'], 'scheme_id' => (int) $r['scheme_id'], 'class_key' => (string) $r['class_key'], 'subject_key' => (string) $r['subject_key'], 'term' => (string) $r['term'], 'year' => (string) $r['year'], 'sort_order' => (int) $r['sort_order']];
    }
    return ['on' => res_schemes_on(), 'schemes' => (object) $schemes, 'rules' => $rules, 'scale' => RC_SCALE];
}

/** The marks of a stored subject row as the strings a form/CSV would hold (AB for absent), keyed by input name. */
function res_row_raw(array $row): array
{
    $cfg = res_cfg($row['cfg'] ?? null);
    $fm = fn($v) => $v === null ? '' : rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $ab = (int) ($row['absent'] ?? 0);
    if ($cfg && $cfg['kind'] === 'phased') {
        return ['p1_ext' => ($ab & 1) ? 'AB' : $fm($row['p1_ext']), 'p1_int' => $fm($row['p1_int']), 'p2_ext' => ($ab & 2) ? 'AB' : $fm($row['p2_ext']), 'p2_int' => $fm($row['p2_int'])];
    }
    return ['internal' => $fm($row['internal']), 'external' => ($ab & 1) && $row['external'] === null ? 'AB' : $fm($row['external']), 'practical' => $fm($row['practical'])];
}

/**
 * Update ONE subject of one student (created with $head when the student is new), merging only the cells that were given:
 * an empty cell never overwrites a saved mark, so Phase I and Phase II can be imported on different days. The student's other
 * subjects are left exactly as saved; the saved scheme of an existing subject is kept (a new subject follows the rules).
 * @param array $given raw cells by input name (p1_ext, p1_int, p2_ext, p2_int, internal, external, practical)
 * @return array{id:int,created:bool,row:array}
 * @throws RuntimeException
 */
function res_merge_subject(array $head, string $code, string $name, array $given, bool $createStudent = false): array
{
    $h = [
        'roll_no' => res_text($head['roll_no'] ?? '', 40), 'student_name' => res_text($head['student_name'] ?? '', 150), 'class' => res_text($head['class'] ?? '', 40),
        'section' => res_text($head['section'] ?? '', 20), 'term' => res_text($head['term'] ?? '', 60), 'year' => res_text($head['year'] ?? '', 20),
    ];
    $name = res_text($name, 150);
    $code = res_text($code, 30);
    if ($h['roll_no'] === '' || $name === '') {
        throw new RuntimeException('Roll No and Subject are required.');
    }
    $key = res_key($h['roll_no'], $h['class'], $h['term'], $h['year']);
    return DB::tx(function () use ($h, $key, $code, $name, $given, $createStudent) {
        $res = DB::one('SELECT * FROM results WHERE lookup_key = ?', [$key]);
        if (!$res) {
            if (!$createStudent || $h['student_name'] === '') {
                throw new RuntimeException('no result for this student yet (add a Name column to create them).');
            }
            $rid = DB::insert('results', $h + ['status' => 1, 'total' => 0, 'max_total' => 0, 'percentage' => 0, 'grade' => '', 'outcome' => '', 'lookup_key' => $key, 'created_at' => now(), 'updated_at' => now()]);
        } else {
            $rid = (int) $res['id'];
        }
        $existing = null;
        $all = DB::all('SELECT * FROM result_subjects WHERE result_id = ? ORDER BY sort_order', [$rid]);
        foreach ($all as $a) {
            if (rc_subject_key((string) $a['name']) === rc_subject_key($name)) {
                $existing = $a;
                break;
            }
        }
        $sel = null;
        $raw = [];
        if ($existing) {
            $sel = res_cfg($existing['cfg'] ?? null);
            $sel = $sel ? ['id' => $existing['scheme_id'] !== null ? (int) $existing['scheme_id'] : null, 'cfg' => $sel] : null;
            $raw = res_row_raw($existing);
        } else {
            $r = res_resolve($h['class'], $code, $name, $h['term'], $h['year']);
            $sel = $r ? ['id' => $r['id'], 'cfg' => $r['cfg']] : null;
        }
        $kind = $sel ? $sel['cfg']['kind'] : 'classic';
        $phaseKeys = ['p1_ext', 'p1_int', 'p2_ext', 'p2_int'];
        $plainKeys = ['internal', 'external', 'practical'];
        $use = array_intersect_key($given, array_flip($kind === 'phased' ? $phaseKeys : $plainKeys));
        $wrong = array_diff_key($given, array_flip($kind === 'phased' ? $phaseKeys : $plainKeys));
        foreach ($wrong as $v) {
            if (trim((string) $v) !== '') {
                throw new RuntimeException($kind === 'phased' ? 'this subject is marked in two phases for this class: use the P-I / P-II columns.' : 'this subject does not use phases for this class: use the Internal / External / Practical columns.');
            }
        }
        foreach ($use as $k => $v) {
            if (trim((string) $v) !== '') {
                $raw[$k] = trim((string) $v);
            }
        }
        $in = $raw + ['code' => $code, 'name' => $name];
        $row = $sel ? res_scheme_row($sel, $in, $code, $name) : res_classic_row($in + ['external' => $raw['external'] ?? 0], $code, $name, res_max());
        $db = array_diff_key($row, ['_max' => 1]);
        if ($existing) {
            DB::update('result_subjects', $db + ['scheme_id' => $sel['id'] ?? null, 'cfg' => $row['cfg'] ?? null, 'outcome' => $row['outcome'] ?? '', 'absent' => $row['absent'] ?? 0] + ['p1_ext' => null, 'p1_int' => null, 'p2_ext' => null, 'p2_int' => null], 'id = ?', [(int) $existing['id']]);
        } else {
            DB::insert('result_subjects', $db + ['result_id' => $rid, 'sort_order' => count($all) + 1]);
        }
        res_refresh_header($rid);
        return ['id' => $rid, 'created' => !$res, 'row' => $row];
    });
}

/** Recompute a result's header (total, maximum, percentage, grade, outcome) from its stored subject rows. */
function res_refresh_header(int $rid): void
{
    $rows = [];
    foreach (DB::all('SELECT * FROM result_subjects WHERE result_id = ? ORDER BY sort_order', [$rid]) as $a) {
        $v = res_row_view($a);
        if ($v) {
            $rows[] = ['total' => (float) $a['total'], '_max' => $v['calc']['max'] / 100, 'outcome' => $a['outcome'], 'cfg' => $a['cfg']];
        } else {
            $mx = res_max();
            $m = $mx['external'] + ($a['internal'] !== null ? $mx['internal'] : 0) + ($a['practical'] !== null ? $mx['practical'] : 0);
            $rows[] = ['total' => (float) $a['total'], '_max' => $m, 'outcome' => '', 'cfg' => null];
        }
    }
    $hd = res_header(['class' => (string) DB::val('SELECT class FROM results WHERE id = ?', [$rid])], $rows);
    DB::update('results', ['total' => $hd['total'], 'max_total' => $hd['max_total'], 'percentage' => $hd['percentage'], 'grade' => $hd['grade'], 'outcome' => $hd['outcome'], 'updated_at' => now()], 'id = ?', [$rid]);
}

/**
 * Re-evaluate every saved scheme-marked subject with the current rules (used once by migration 9, when a blank Internal / Practical
 * stopped making a subject "Awaited"). Only rows whose stored total, grade, outcome or IN actually change are written, and the
 * header of each touched result is refreshed. Classic rows and the raw marks are never touched. @return int rows changed
 */
function res_recalc_scheme_rows(): int
{
    $changed = 0;
    foreach (DB::all('SELECT DISTINCT result_id FROM result_subjects WHERE cfg IS NOT NULL') as $x) {
        $rid = (int) $x['result_id'];
        try {
            $n = DB::tx(function () use ($rid) {
                $n = 0;
                foreach (DB::all('SELECT * FROM result_subjects WHERE result_id = ? AND cfg IS NOT NULL', [$rid]) as $a) {
                    $v = res_row_view($a);
                    if (!$v) {
                        continue;
                    }
                    $c = $v['calc'];
                    $upd = ['total' => rc_m($c['total']), 'grade' => $c['grade'], 'outcome' => $c['outcome']];
                    if ($v['cfg']['kind'] === 'phased') {
                        $upd['internal'] = $c['in'] === null ? null : rc_m($c['in']);
                    }
                    $same = abs((float) $a['total'] - $upd['total']) < 0.005 && (string) $a['grade'] === $upd['grade'] && (string) $a['outcome'] === $upd['outcome']
                        && (!array_key_exists('internal', $upd) || (($a['internal'] === null) === ($upd['internal'] === null) && ($upd['internal'] === null || abs((float) $a['internal'] - $upd['internal']) < 0.005)));
                    if (!$same) {
                        DB::update('result_subjects', $upd, 'id = ?', [(int) $a['id']]);
                        $n++;
                    }
                }
                if ($n > 0) {
                    res_refresh_header($rid);
                }
                return $n;
            });
            $changed += (int) $n;
        } catch (Throwable $e) {
            error_log(date('c') . ' res_recalc_scheme_rows result ' . $rid . ': ' . $e->getMessage());
        }
    }
    return $changed;
}

/**
 * 1.12.0 (migration 10): classic subjects and classic-only results now use the NBSE key (A1 .. E2) like the marking schemes.
 * Only the grade LABEL of classic rows is rewritten, from the stored marks and the current maximums; marks, totals, schemes and
 * pass / fail are never touched. Safe to run again. @return int rows relabelled
 */
function res_relabel_classic_grades(): int
{
    $mx = res_max();
    $n = 0;
    foreach (DB::all('SELECT id, internal, external, practical, total, grade FROM result_subjects WHERE cfg IS NULL OR cfg = ""') as $a) {
        $sub = (float) $mx['external'] + ($a['internal'] !== null ? (float) $mx['internal'] : 0) + ($a['practical'] !== null ? (float) $mx['practical'] : 0);
        if ($sub <= 0) {
            continue;
        }
        $g = res_grade((float) $a['total'] / $sub * 100);
        if ((string) $a['grade'] !== $g) {
            DB::update('result_subjects', ['grade' => $g], 'id = ?', [(int) $a['id']]);
            $n++;
        }
    }
    foreach (DB::all('SELECT id, percentage, grade FROM results WHERE (outcome IS NULL OR outcome = "") AND id NOT IN (SELECT result_id FROM result_subjects WHERE cfg IS NOT NULL AND cfg <> "")') as $h) {
        $g = res_grade((float) $h['percentage']);
        if ((string) $h['grade'] !== $g) {
            DB::update('results', ['grade' => $g], 'id = ?', [(int) $h['id']]);
        }
    }
    return $n;
}

/** CSV import in the plugin's format. @return array{added:int,updated:int,skipped:int,errors:string[]} */
function res_import(string $path): array
{
    $out = ['added' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
    $fh = fopen($path, 'rb');
    if (!$fh) {
        throw new RuntimeException('Cannot read the uploaded file.');
    }
    $line = 0;
    while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
        $line++;
        if ($line > 5001) {
            $out['errors'][] = 'Stopped at 5000 rows (limit per import).';
            break;
        }
        if ($line === 1) {
            $r[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($r[0] ?? ''));
            if (preg_match('/roll/i', (string) $r[0])) {
                continue;
            }
        }
        if (count($r) === 1 && trim((string) $r[0]) === '') {
            continue;
        }
        $r = array_map(fn($x) => trim((string) $x), $r);
        if (count($r) < 11) {
            $out['skipped']++;
            $out['errors'][] = "Row $line: not enough columns.";
            continue;
        }
        $subs = [];
        for ($c = 6; $c + 1 < count($r); $c += 5) {
            if (($r[$c + 1] ?? '') === '') {
                continue;
            }
            $subs[] = ['code' => $r[$c] ?? '', 'name' => $r[$c + 1] ?? '', 'internal' => $r[$c + 2] ?? '', 'external' => $r[$c + 3] ?? 0, 'practical' => $r[$c + 4] ?? ''];
        }
        try {
            foreach ($subs as $sb) {
                $sc = res_resolve($r[2], $sb['code'], $sb['name'], $r[4], $r[5]);
                if ($sc && $sc['cfg']['kind'] === 'phased') {
                    throw new RuntimeException('“' . $sb['name'] . '” is marked in two phases for this class: import it with “Subject sheet import” instead.');
                }
            }
            $res = res_save(['roll_no' => $r[0], 'student_name' => $r[1], 'class' => $r[2], 'section' => $r[3], 'term' => $r[4], 'year' => $r[5], 'status' => 1], $subs, null, ['keep_scheme_rows' => true]);
            $res['created'] ? $out['added']++ : $out['updated']++;
        } catch (RuntimeException $e) {
            $out['skipped']++;
            $out['errors'][] = "Row $line: " . $e->getMessage();
        }
    }
    fclose($fh);
    return $out;
}

/** Canonical column for a header cell of a subject sheet, or '' when unknown. */
function res_sheet_col(string $h): string
{
    $k = preg_replace('~\(.*?\)~u', '', mb_strtolower($h, 'UTF-8'));
    $k = preg_replace('~[^a-z0-9]+~', '', $k);
    return match (true) {
        (bool) preg_match('~^(roll|rollno|rn|rollnumber)$~', $k) => 'roll',
        (bool) preg_match('~^(name|studentname|student)$~', $k) => 'name',
        (bool) preg_match('~^(section|sec)$~', $k) => 'section',
        (bool) preg_match('~^(p1|pi|phase1|phasei)(ext|external)?$~', $k) => 'p1_ext',
        (bool) preg_match('~^(p1|pi|phase1|phasei)(int|internal)$~', $k) => 'p1_int',
        (bool) preg_match('~^(p2|pii|phase2|phaseii)(ext|external)?$~', $k) => 'p2_ext',
        (bool) preg_match('~^(p2|pii|phase2|phaseii)(int|internal)$~', $k) => 'p2_int',
        (bool) preg_match('~^(internal|int|in)$~', $k) => 'internal',
        (bool) preg_match('~^(external|ext)$~', $k) => 'external',
        (bool) preg_match('~^(practical|prac)$~', $k) => 'practical',
        (bool) preg_match('~^(tot|total)$~', $k) => 'chk_tot',
        (bool) preg_match('~^(gt|grandtotal)$~', $k) => 'chk_gt',
        (bool) preg_match('~^grade$~', $k) => 'chk_grade',
        default => '',
    };
}

/**
 * Import the marks of ONE subject for a whole class (one row per student). Only the cells present are merged, so Phase I and
 * Phase II can be loaded separately. Tot / IN / G.T / Grade columns are only checked against the calculation, never stored.
 * $ctx: class, term, year, subject, code. @return array{updated:int,created:int,skipped:int,errors:string[],warnings:string[]}
 */
function res_import_sheet(string $path, array $ctx): array
{
    $out = ['updated' => 0, 'created' => 0, 'skipped' => 0, 'errors' => [], 'warnings' => []];
    $fh = fopen($path, 'rb');
    if (!$fh) {
        throw new RuntimeException('Cannot read the uploaded file.');
    }
    $first = fgetcsv($fh, 0, ',', '"', '');
    if ($first === false) {
        throw new RuntimeException('The file is empty.');
    }
    $first[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) ($first[0] ?? ''));
    $cols = [];
    foreach ($first as $i => $hcell) {
        $c = res_sheet_col((string) $hcell);
        if ($c !== '' && !isset($cols[$c])) {
            $cols[$c] = $i;
        } elseif ($c === '' && trim((string) $hcell) !== '') {
            $out['warnings'][] = 'Column “' . res_text((string) $hcell, 40) . '” is not used.';
        }
    }
    if (!isset($cols['roll'])) {
        throw new RuntimeException('The first row must be the column names, including “Roll No” (or “R.N”).');
    }
    $mark = array_values(array_intersect(['p1_ext', 'p1_int', 'p2_ext', 'p2_int', 'internal', 'external', 'practical'], array_keys($cols)));
    if (!$mark) {
        throw new RuntimeException('No marks columns found. Use P-I Ext, P-I Int, P-II Ext, P-II Int (two-phase) or Internal, External, Practical.');
    }
    $seen = [];
    $line = 1;
    while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
        $line++;
        if ($line > 5001) {
            $out['errors'][] = 'Stopped at 5000 rows (limit per import).';
            break;
        }
        $get = fn(string $c) => isset($cols[$c]) ? trim((string) ($r[$cols[$c]] ?? '')) : '';
        $roll = $get('roll');
        if ($roll === '') {
            continue;
        }
        if (isset($seen[mb_strtolower($roll)])) {
            $out['warnings'][] = "Row $line: Roll $roll appears more than once in the file; the later row is applied on top.";
        }
        $seen[mb_strtolower($roll)] = true;
        $given = [];
        foreach ($mark as $c) {
            $given[$c] = $get($c);
        }
        try {
            $x = res_merge_subject(
                ['roll_no' => $roll, 'student_name' => $get('name'), 'class' => $ctx['class'], 'section' => $get('section'), 'term' => $ctx['term'], 'year' => $ctx['year']],
                (string) ($ctx['code'] ?? ''), (string) $ctx['subject'], $given, isset($cols['name'])
            );
            $x['created'] ? $out['created']++ : $out['updated']++;
            $row = $x['row'];
            $v = res_cfg($row['cfg'] ?? null);
            if ($v && isset($cols['chk_gt']) && $get('chk_gt') !== '' && is_numeric($get('chk_gt')) && abs((float) $get('chk_gt') - (float) $row['total']) > 0.001) {
                $out['warnings'][] = "Row $line (Roll $roll): the sheet says G.T " . $get('chk_gt') . ' but the calculation gives ' . rc_f(rc_c($row['total'])) . '.';
            }
            if ($v && $v['kind'] === 'phased' && isset($cols['chk_tot']) && is_numeric($get('chk_tot')) && abs((float) $get('chk_tot') - (float) $row['external']) > 0.001) {
                $out['warnings'][] = "Row $line (Roll $roll): the sheet says Tot " . $get('chk_tot') . ' but the calculation gives ' . rc_f(rc_c($row['external'])) . '.';
            }
            if ($v && isset($cols['chk_grade']) && $get('chk_grade') !== '' && $row['grade'] !== '' && strcasecmp($get('chk_grade'), (string) $row['grade']) !== 0) {
                $out['warnings'][] = "Row $line (Roll $roll): the sheet says grade " . res_text($get('chk_grade'), 10) . ' but the calculation gives ' . $row['grade'] . '.';
            }
        } catch (RuntimeException $e) {
            $out['skipped']++;
            $out['errors'][] = "Row $line (Roll " . res_text($roll, 40) . '): ' . $e->getMessage();
        }
    }
    fclose($fh);
    return $out;
}

function res_csv_header(int $n): array
{
    $h = ['Roll No', 'Name', 'Class', 'Section', 'Semester/Term/Unit/Monthly', 'Year'];
    for ($i = 1; $i <= $n; $i++) {
        array_push($h, "Code$i", "Subject$i", "Internal$i", "External$i", "Practical$i");
    }
    return $h;
}

function res_export_csv(): never
{
    $rows = DB::all('SELECT * FROM results ORDER BY class, year, term, roll_no');
    $subs = [];
    $max = 8;
    foreach (DB::all('SELECT * FROM result_subjects ORDER BY result_id, sort_order') as $s) {
        if ($s['cfg'] !== null && (res_cfg($s['cfg'])['kind'] ?? '') === 'phased') {
            continue;   // two-phase subjects are exported per subject (Class sheet > marks CSV)
        }
        $subs[$s['result_id']][] = $s;
        $max = max($max, count($subs[$s['result_id']]));
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="exam-results-' . date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'wb');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, res_csv_header($max), ',', '"', '');
    foreach ($rows as $r) {
        $line = [$r['roll_no'], $r['student_name'], $r['class'], $r['section'], $r['term'], $r['year']];
        foreach ($subs[$r['id']] ?? [] as $s) {
            array_push($line, $s['code'], $s['name'], $s['internal'] === null ? '' : $s['internal'] + 0, $s['external'] === null ? '' : $s['external'] + 0, $s['practical'] === null ? '' : $s['practical'] + 0);
        }
        fputcsv($o, $line, ',', '"', '');
    }
    fclose($o);
    exit;
}

function res_template_csv(): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="exam-results-template.csv"');
    $o = fopen('php://output', 'wb');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, res_csv_header(8), ',', '"', '');
    // empty Internal / Practical = this subject has none (shown as a dash); 0 = the student scored zero
    fputcsv($o, ['1001', 'Sample Student One', '10', 'A', 'Term 1', '2026-2027', 'ENG', 'English', 8, 60, '', 'MAT', 'Mathematics', 9, 66, '', 'SCI', 'Science', 8, 52, 17, 'CMP', 'Computer Applications', '', 48, 20], ',', '"', '');
    fclose($o);
    exit;
}

function res_options(): array
{
    $o = [];
    foreach (['class', 'term', 'year'] as $c) {
        $o[$c] = array_column(DB::all("SELECT DISTINCT `$c` AS v FROM results WHERE status = 1 ORDER BY `$c`"), 'v');
    }
    natsort($o['class']);
    $o['year'] = array_reverse($o['year']);
    return $o;
}
