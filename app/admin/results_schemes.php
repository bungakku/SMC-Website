<?php
declare(strict_types=1);

/** Admin: marking schemes (master switch, schemes, rules, Class 8 & 9 setup) and the class sheet report. */

function res_scheme_taken(string $name, int $except = 0): bool
{
    return (bool) DB::val('SELECT COUNT(*) FROM result_schemes WHERE name = ? AND id <> ?', [$name, $except]);
}

function res_rule_next_order(): int
{
    return (int) DB::val('SELECT COALESCE(MAX(sort_order), 0) FROM result_scheme_rules') + 1;
}

function res_rule_exists(int $sid, string $class, string $subject, string $term, string $year): bool
{
    return (bool) DB::val('SELECT COUNT(*) FROM result_scheme_rules WHERE scheme_id = ? AND class_key = ? AND subject_key = ? AND term = ? AND year = ?', [$sid, $class, $subject, $term, $year]);
}

/** A rule for exactly these keys already exists (any scheme). */
function res_rule_clash(string $class, string $subject, string $term, string $year): bool
{
    return (bool) DB::val('SELECT COUNT(*) FROM result_scheme_rules WHERE class_key = ? AND subject_key = ? AND term = ? AND year = ?', [$class, $subject, $term, $year]);
}

function res_scheme_insert(array $cfg, bool $active = true): int
{
    return DB::insert('result_schemes', ['name' => $cfg['name'], 'kind' => $cfg['kind'], 'config' => json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'active' => $active ? 1 : 0, 'created_at' => now(), 'updated_at' => now()]);
}

function admin_result_schemes(): void
{
    require_perm('results');
    $schemes = res_schemes(true);
    $uses = [];
    foreach (DB::all('SELECT scheme_id, COUNT(*) n FROM result_subjects WHERE scheme_id IS NOT NULL GROUP BY scheme_id') as $u) {
        $uses[(int) $u['scheme_id']] = (int) $u['n'];
    }
    $rules = DB::all('SELECT * FROM result_scheme_rules ORDER BY sort_order, id');
    admin_page('admin/result_schemes', ['schemes' => $schemes, 'uses' => $uses, 'rules' => $rules, 'on' => res_schemes_on(), 'presets' => rc_presets()], 'Marking schemes');
}

function admin_result_schemes_switch(): void
{
    require_perm('results');
    csrf_check();
    $on = ($_POST['on'] ?? '') === '1';
    set_setting('res_schemes_on', $on ? '1' : '0');
    audit('result schemes switch', $on ? 'on' : 'off');
    flash($on ? 'Marking schemes are ON: the rules below apply to new and re-saved results.' : 'Marking schemes are OFF: every class uses the classic marking. Results saved on a scheme keep their marks and totals.');
    redirect('admin/results/schemes');
}

/** One click: the ready-made schemes, a rule for Class 8 and Class 9 (all subjects), and the switch on. Nothing existing is changed. */
function admin_result_schemes_setup(): void
{
    require_perm('results');
    csrf_check();
    $made = 0;
    $rules = 0;
    $ids = [];
    DB::tx(function () use (&$ids, &$made, &$rules) {
        foreach (['phased', 'ext_int_80_20', 'ext_pra_80_20', 'split_50_50'] as $k) {
            $cfg = rc_norm(rc_presets()[$k]);
            $row = DB::one('SELECT id FROM result_schemes WHERE name = ?', [$cfg['name']]);
            if ($row) {
                $ids[$k] = (int) $row['id'];
            } else {
                $ids[$k] = res_scheme_insert($cfg);
                $made++;
            }
        }
        foreach (['8', '9'] as $c) {
            if (!res_rule_clash($c, '', '', '')) {
                DB::insert('result_scheme_rules', ['scheme_id' => $ids['phased'], 'class_key' => $c, 'subject_key' => '', 'term' => '', 'year' => '', 'sort_order' => res_rule_next_order()]);
                $rules++;
            }
        }
    });
    set_setting('res_schemes_on', '1');
    res_schemes(true);
    res_rules(true);
    audit('result schemes setup 8/9', "$made schemes, $rules rules");
    flash('Classes 8 and 9 now use the two-phase pattern for all their subjects, and marking schemes are ON. Give IT/ITeS and other practical subjects their own scheme in the rules below. Existing results are unchanged.');
    redirect('admin/results/schemes');
}

/** One click: the three Classes XI-XII (NBSE HSSLC) schemes. No rules (the subject lists are the school's to enter) and the switch is not touched. */
function admin_result_schemes_setup_xi(): void
{
    require_perm('results');
    csrf_check();
    $made = 0;
    foreach (['xi_70_30', 'xi_50_50', 'xi_80_20'] as $k) {
        $cfg = rc_norm(rc_presets()[$k]);
        if (!DB::one('SELECT id FROM result_schemes WHERE name = ?', [$cfg['name']])) {
            res_scheme_insert($cfg);
            $made++;
        }
    }
    res_schemes(true);
    audit('result schemes setup XI/XII', "$made schemes");
    flash($made ? "$made scheme(s) added for Classes XI and XII. Now add rules below, for example class 11, 12 with subject Physics (70 + 30), and class 11 arts, 12 arts for all subjects (80 + 20). Nothing existing was changed." : 'The Classes XI and XII schemes already exist.');
    redirect('admin/results/schemes');
}

/** Scheme config array from the scheme form. */
function res_scheme_post(array $p, string $kind): array
{
    $o = ['kind' => $kind, 'name' => (string) ($p['name'] ?? ''), 'fail_grade' => (string) ($p['fail_grade'] ?? '')];
    if ($kind === 'phased') {
        foreach (['p1', 'p2'] as $k) {
            $o[$k] = ['ext' => $p[$k . '_ext'] ?? '', 'int' => $p[$k . '_int'] ?? '', 'min' => $p[$k . '_min'] ?? ''];
        }
        $o['int_on'] = !empty($p['int_on']);
        return $o;
    }
    $o['c'] = [];
    foreach (rc_components() as $k) {
        $o['c'][$k] = ['on' => !empty($p["c_{$k}_on"]), 'label' => $p["c_{$k}_label"] ?? '', 'max' => $p["c_{$k}_max"] ?? '', 'req' => !empty($p["c_{$k}_req"]), 'show' => !empty($p["c_{$k}_show"]), 'min' => $p["c_{$k}_min"] ?? ''];
    }
    $o['pass_pct'] = $p['pass_pct'] ?? '';
    return $o;
}

function admin_result_scheme_form(?string $id = null): void
{
    require_perm('results');
    $row = $id !== null ? (DB::one('SELECT * FROM result_schemes WHERE id = ?', [(int) $id]) ?? abort(404)) : null;
    $cfg = $row ? (res_cfg((string) $row['config']) ?? abort(404)) : rc_norm(rc_presets()[$_GET['preset'] ?? 'phased'] ?? rc_presets()['phased']);
    $active = $row ? (int) $row['active'] === 1 : true;
    $errors = [];
    if (is_post()) {
        csrf_check();
        $kind = $row ? (string) $row['kind'] : (($_POST['kind'] ?? '') === 'simple' ? 'simple' : 'phased');
        $in = res_scheme_post($_POST, $kind);
        $name = rc_str($_POST['name'] ?? '', 80);
        $active = !empty($_POST['active']);
        if ($name === '') {
            $errors[] = 'Give the scheme a name.';
        } elseif (res_scheme_taken($name, $row ? (int) $row['id'] : 0)) {
            $errors[] = 'Another scheme already uses this name.';
        }
        try {
            $new = rc_norm($in);
            $cfg = $new;
        } catch (InvalidArgumentException $e) {
            $errors[] = $e->getMessage();
        }
        if (!$errors) {
            $new['name'] = $name;
            if ($row) {
                DB::update('result_schemes', ['name' => $name, 'config' => json_encode($new, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'active' => $active ? 1 : 0, 'updated_at' => now()], 'id = ?', [(int) $row['id']]);
                audit('result scheme edit', '#' . $row['id']);
            } else {
                audit('result scheme add', '#' . res_scheme_insert($new, $active));
            }
            res_schemes(true);
            res_rules(true);
            flash('Scheme saved. Results already saved keep the settings they were saved with; re-save a result and choose “Automatic” to apply the new settings.');
            redirect('admin/results/schemes');
        }
        $cfg['name'] = $name;
    }
    $uses = $row ? (int) DB::val('SELECT COUNT(*) FROM result_subjects WHERE scheme_id = ?', [(int) $row['id']]) : 0;
    admin_page('admin/result_scheme_form', ['row' => $row, 'cfg' => $cfg, 'active' => $active, 'errors' => $errors, 'uses' => $uses, 'presets' => rc_presets()], $row ? 'Edit marking scheme' : 'Add marking scheme');
}

function admin_result_scheme_delete(string $id): void
{
    require_perm('results');
    csrf_check();
    $id = (int) $id;
    DB::tx(function () use ($id) {
        DB::exec('DELETE FROM result_scheme_rules WHERE scheme_id = ?', [$id]);
        DB::exec('DELETE FROM result_schemes WHERE id = ?', [$id]);
    });
    res_schemes(true);
    res_rules(true);
    audit('result scheme delete', '#' . $id);
    flash('Scheme deleted with its rules. Results saved on it keep their marks and totals.');
    redirect('admin/results/schemes');
}

function admin_result_rule_add(): void
{
    require_perm('results');
    csrf_check();
    $sid = (string) ($_POST['scheme'] ?? '');
    $classes = array_values(array_unique(array_filter(array_map('rc_class_key', explode(',', (string) ($_POST['class'] ?? ''))), fn($x) => $x !== '')));
    $subjects = array_values(array_unique(array_filter(array_map('rc_subject_key', explode(',', (string) ($_POST['subject'] ?? ''))), fn($x) => $x !== '')));
    $term = rc_str($_POST['term'] ?? '', 60);
    $year = rc_str($_POST['year'] ?? '', 20);
    $ok = $sid === '0' || (ctype_digit($sid) && isset(res_schemes(true)[(int) $sid]));
    if (!$ok) {
        flash('Choose a scheme (or Classic).', 'err');
    } elseif (!$classes) {
        flash('Enter the class (for example 8 or VIII). A rule always names the class, so no other class is affected.', 'err');
    } else {
        $subjects = $subjects ?: [''];
        $added = 0;
        $skipped = 0;
        foreach ($classes as $c) {
            foreach ($subjects as $s) {
                if (res_rule_clash($c, $s, $term, $year)) {
                    $skipped++;
                    continue;
                }
                DB::insert('result_scheme_rules', ['scheme_id' => (int) $sid, 'class_key' => mb_substr($c, 0, 40), 'subject_key' => mb_substr($s, 0, 80), 'term' => $term, 'year' => $year, 'sort_order' => res_rule_next_order()]);
                $added++;
            }
        }
        res_rules(true);
        audit('result rule add', "$added rules");
        flash($added . ' rule(s) added.' . ($skipped ? " $skipped skipped because a rule for the same class and subject already exists (delete it first to replace it)." : ''), $added ? 'ok' : 'err');
    }
    redirect('admin/results/schemes');
}

function admin_result_rule_delete(string $id): void
{
    require_perm('results');
    csrf_check();
    DB::exec('DELETE FROM result_scheme_rules WHERE id = ?', [(int) $id]);
    res_rules(true);
    audit('result rule delete', '#' . $id);
    flash('Rule removed.');
    redirect('admin/results/schemes');
}

// ----------------------------------------------------------------------------------------------- class sheet

/** "8" -> "Class 8" style label for a rule's class key. */
function res_rule_label(array $r, array $schemes): string
{
    $sid = (int) $r['scheme_id'];
    $to = $sid === 0 ? 'Classic marking' : ($schemes[$sid]['name'] ?? 'Missing scheme');
    $what = ($r['class_key'] !== '' ? 'Class ' . $r['class_key'] : 'All classes') . ' · ' . ($r['subject_key'] !== '' ? 'subject “' . $r['subject_key'] . '”' : 'all subjects');
    $when = trim(($r['term'] !== '' ? $r['term'] : '') . ' ' . ($r['year'] !== '' ? $r['year'] : ''));
    return $what . ($when !== '' ? ' · ' . $when : '') . ' → ' . $to;
}

/**
 * Rows for the class sheet: one entry per student, sorted by roll number, each with its subject row and frozen scheme view.
 * @return list<array{r:array,s:array,view:?array}>
 */
function res_sheet_rows(string $class, string $term, string $year, string $subject): array
{
    $rows = DB::all('SELECT r.id AS rid, r.roll_no, r.student_name, r.section, rs.* FROM results r JOIN result_subjects rs ON rs.result_id = r.id WHERE r.class = ? AND r.term = ? AND r.year = ? AND rs.name = ?', [$class, $term, $year, $subject]);
    usort($rows, fn($a, $b) => strnatcasecmp((string) $a['roll_no'], (string) $b['roll_no']));
    return array_map(fn($x) => ['r' => ['id' => $x['rid'], 'roll_no' => $x['roll_no'], 'student_name' => $x['student_name'], 'section' => $x['section']], 's' => $x, 'view' => res_row_view($x)], $rows);
}

/** Group sheet rows by layout. @return list<array{sig:string,kind:string,cfg:?array,rows:array}> */
function res_sheet_groups(array $rows): array
{
    $g = [];
    foreach ($rows as $x) {
        $sig = res_layout_sig($x['view']);
        $g[$sig] ??= ['sig' => $sig, 'kind' => $x['view'] ? $x['view']['cfg']['kind'] : 'classic', 'cfg' => $x['view']['cfg'] ?? null, 'rows' => []];
        $g[$sig]['rows'][] = $x;
    }
    return array_values($g);
}

/** Header cells and per-row cells of one sheet group. @return array{head:list<string>,rows:list<array>} each row cell = ['t' => text, 'c' => css class] */
function res_sheet_table(array $grp, bool $names): array
{
    $head = ['R.N'];
    if ($names) {
        $head[] = 'Name';
    }
    $out = [];
    $kind = $grp['kind'];
    $cfg = $grp['cfg'];
    if ($kind === 'phased') {
        $m = rc_max($cfg);
        array_push($head, 'P-I (' . rc_f($m['p1_ext']) . ')', 'P-II (' . rc_f($m['p2_ext']) . ')', 'Tot (' . rc_f($m['tot']) . ')');
        if ($cfg['int_on']) {
            $head[] = 'IN (' . rc_f($m['in']) . ')';
        }
        array_push($head, 'G.T (' . rc_f($m['gt']) . ')', 'Grade', 'Remarks');
    } elseif ($kind === 'simple') {
        foreach (res_simple_cols($cfg) as $c) {
            $head[] = $c['label'] . ' (' . rc_f($c['max']) . ')';
        }
        array_push($head, 'Total', 'Grade', 'Remarks');
    } else {
        array_push($head, 'Internal', 'External', 'Practical', 'Total', 'Grade', 'Remarks');
    }
    foreach ($grp['rows'] as $x) {
        $row = [['t' => (string) $x['r']['roll_no'], 'c' => '']];
        if ($names) {
            $row[] = ['t' => (string) $x['r']['student_name'], 'c' => 'l'];
        }
        $s = $x['s'];
        $v = $x['view'];
        foreach (res_row_cells($kind, $cfg, $s, $v) as $c) {
            if (str_contains($c['c'], 'rs-na')) {
                $c['t'] = '–';
            }
            $row[] = $c;
        }
        $rem = $v ? array_values(array_filter(array_map(fn($code) => res_reason_text($code, $v['cfg']), $v['calc']['reasons']))) : [];
        $row[] = ['t' => implode('; ', $rem), 'c' => 'l rs-rem'];
        $out[] = $row;
    }
    return ['head' => $head, 'rows' => $out];
}

function admin_result_sheet(bool $csv = false): void
{
    require_perm('results');
    $f = ['class' => trim((string) ($_GET['class'] ?? '')), 'term' => trim((string) ($_GET['term'] ?? '')), 'year' => trim((string) ($_GET['year'] ?? '')), 'subject' => trim((string) ($_GET['subject'] ?? ''))];
    $names = !empty($_GET['names']);
    $opts = [];
    foreach (['class', 'term', 'year'] as $c) {
        $opts[$c] = array_column(DB::all("SELECT DISTINCT `$c` v FROM results ORDER BY `$c`"), 'v');
    }
    natsort($opts['class']);
    $opts['subject'] = [];
    if ($f['class'] !== '' && $f['term'] !== '' && $f['year'] !== '') {
        $opts['subject'] = array_column(DB::all('SELECT DISTINCT rs.name v FROM result_subjects rs JOIN results r ON r.id = rs.result_id WHERE r.class = ? AND r.term = ? AND r.year = ? ORDER BY rs.name', [$f['class'], $f['term'], $f['year']]), 'v');
    }
    $groups = [];
    $ready = $f['class'] !== '' && $f['term'] !== '' && $f['year'] !== '' && $f['subject'] !== '';
    if ($ready) {
        $groups = res_sheet_groups(res_sheet_rows($f['class'], $f['term'], $f['year'], $f['subject']));
    }
    if ($csv) {
        if (!$ready) {
            abort(404);
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="class-sheet-' . preg_replace('~[^A-Za-z0-9._-]+~', '-', $f['class'] . '-' . $f['subject'] . '-' . $f['term'] . '-' . $f['year']) . '.csv"');
        $o = fopen('php://output', 'wb');
        fwrite($o, "\xEF\xBB\xBF");
        foreach ($groups as $i => $g) {
            $t = res_sheet_table($g, $names);
            if ($i > 0) {
                fputcsv($o, [], ',', '"', '');
            }
            fputcsv($o, array_map('res_text', $t['head']), ',', '"', '');
            foreach ($t['rows'] as $r) {
                fputcsv($o, array_map(fn($c) => $c['t'] === '–' ? '' : res_text($c['t']), $r), ',', '"', '');
            }
        }
        fclose($o);
        exit;
    }
    $tables = array_map(fn($g) => ['g' => $g, 't' => res_sheet_table($g, $names)], $groups);
    $stat = ['PASS' => 0, 'FAIL' => 0, 'AWAIT' => 0, 'none' => 0, 'n' => 0];
    foreach ($groups as $g) {
        foreach ($g['rows'] as $x) {
            $stat['n']++;
            $k = (string) $x['s']['outcome'];
            $stat[$k === '' ? 'none' : $k]++;
        }
    }
    admin_page('admin/result_sheet', ['f' => $f, 'opts' => $opts, 'tables' => $tables, 'ready' => $ready, 'names' => $names, 'stat' => $stat], 'Class sheet', true);
}

function admin_result_sheet_csv(): void
{
    admin_result_sheet(true);
}

// ----------------------------------------------------------------------------------------------- subject sheet import / marks csv

function admin_results_import_sheet(): void
{
    require_perm('results');
    $old = ['class' => '', 'term' => '', 'year' => '', 'subject' => '', 'code' => ''];
    $sheet = null;
    if (is_post()) {
        csrf_check();
        foreach ($old as $k => $_) {
            $old[$k] = clean_text((string) ($_POST[$k] ?? ''), $k === 'term' ? 60 : ($k === 'subject' ? 150 : 40));
        }
        $f = $_FILES['csv'] ?? null;
        try {
            foreach (['class' => 'Class', 'term' => 'Term', 'year' => 'Year', 'subject' => 'Subject'] as $k => $l) {
                if ($old[$k] === '') {
                    throw new RuntimeException("$l is required.");
                }
            }
            if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
                throw new RuntimeException('Please choose a CSV file.');
            }
            if ($f['size'] > 5 * 1048576) {
                throw new RuntimeException('File is too large (max 5 MB).');
            }
            if (strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION)) !== 'csv') {
                throw new RuntimeException('Only .csv files are accepted.');
            }
            @set_time_limit(180);
            $sheet = res_import_sheet($f['tmp_name'], $old);
            audit('result sheet import', $old['class'] . ' ' . $old['subject'] . " +{$sheet['created']} ~{$sheet['updated']} !{$sheet['skipped']}");
        } catch (RuntimeException $e) {
            flash($e->getMessage(), 'err');
        }
    }
    admin_page('admin/results_import', ['report' => null, 'sheet' => $sheet, 'sheetOld' => $old], 'Import results');
}

function admin_result_sheet_template(): void
{
    require_perm('results');
    $kind = ($_GET['kind'] ?? '') === 'simple' ? 'simple' : 'phased';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="subject-sheet-' . $kind . '.csv"');
    $o = fopen('php://output', 'wb');
    fwrite($o, "\xEF\xBB\xBF");
    if ($kind === 'phased') {
        fputcsv($o, ['Roll No', 'Name', 'P-I Ext', 'P-I Int', 'P-II Ext', 'P-II Int'], ',', '"', '');
        fputcsv($o, ['1', 'Sample Student One', 32, 9, 28, 8], ',', '"', '');
        fputcsv($o, ['2', 'Sample Student Two', 'AB', 6, '', ''], ',', '"', '');
    } else {
        fputcsv($o, ['Roll No', 'Name', 'Internal', 'External', 'Practical'], ',', '"', '');
        fputcsv($o, ['1', 'Sample Student One', 18, 70, ''], ',', '"', '');
        fputcsv($o, ['2', 'Sample Student Two', 15, 'AB', ''], ',', '"', '');
    }
    fclose($o);
    exit;
}

/** Re-importable marks of one subject (raw entered marks, AB for absent): Class sheet > "Marks CSV". */
function admin_result_sheet_marks(): void
{
    require_perm('results');
    $f = ['class' => trim((string) ($_GET['class'] ?? '')), 'term' => trim((string) ($_GET['term'] ?? '')), 'year' => trim((string) ($_GET['year'] ?? '')), 'subject' => trim((string) ($_GET['subject'] ?? ''))];
    if (in_array('', $f, true)) {
        abort(404);
    }
    $rows = res_sheet_rows($f['class'], $f['term'], $f['year'], $f['subject']);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="marks-' . preg_replace('~[^A-Za-z0-9._-]+~', '-', $f['class'] . '-' . $f['subject'] . '-' . $f['term'] . '-' . $f['year']) . '.csv"');
    $o = fopen('php://output', 'wb');
    fwrite($o, "\xEF\xBB\xBF");
    $groups = res_sheet_groups($rows);
    foreach ($groups as $i => $g) {
        if ($i > 0) {
            fputcsv($o, [], ',', '"', '');
        }
        $keys = $g['kind'] === 'phased' ? ['p1_ext', 'p1_int', 'p2_ext', 'p2_int'] : ['internal', 'external', 'practical'];
        $lab = ['p1_ext' => 'P-I Ext', 'p1_int' => 'P-I Int', 'p2_ext' => 'P-II Ext', 'p2_int' => 'P-II Int', 'internal' => 'Internal', 'external' => 'External', 'practical' => 'Practical'];
        fputcsv($o, array_merge(['Roll No', 'Name'], array_map(fn($k) => $lab[$k], $keys)), ',', '"', '');
        foreach ($g['rows'] as $x) {
            $raw = res_row_raw($x['s']);
            fputcsv($o, array_merge([res_text((string) $x['r']['roll_no'], 40), res_text((string) $x['r']['student_name'], 150)], array_map(fn($k) => $raw[$k] ?? '', $keys)), ',', '"', '');
        }
    }
    fclose($o);
    exit;
}

/** Exam results -> NBSE norms by class: the switch and the profile table (words, failing-subject grade, grade column, aggregate / division). */
function admin_result_norms(): void
{
    require_perm('results');
    if (is_post()) {
        csrf_check();
        if (isset($_POST['reset'])) {
            set_setting('res_norms', '');
            rn_profiles(true);
            audit('result norms reset', 'defaults');
            flash('The profiles are back to the NBSE defaults.');
            redirect('admin/results/norms');
        }
        $saved = [];
        foreach (rn_defaults() as $k => $d) {
            $in = $_POST['n'][$k] ?? [];
            if (is_array($in)) {
                $in['agg'] = !empty($in['agg']) ? 1 : 0;
                $saved[$k] = rn_clean($in, $d);
            }
        }
        set_setting('res_norms', json_encode($saved, JSON_UNESCAPED_UNICODE));
        set_setting('res_norms_on', !empty($_POST['on']) ? '1' : '0');
        rn_profiles(true);
        audit('result norms saved', !empty($_POST['on']) ? 'on' : 'off');
        flash(!empty($_POST['on']) ? 'NBSE norms are ON for the classes listed. Results already saved are shown by the new rules; nothing is recalculated or changed in the database.' : 'NBSE norms are OFF: results look exactly as before.');
        redirect('admin/results/norms');
    }
    admin_page('admin/result_norms', ['on' => rn_on(), 'profiles' => rn_profiles(true)], 'NBSE norms by class');
}
