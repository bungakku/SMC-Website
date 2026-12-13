<?php
declare(strict_types=1);

function res_grade(float $pct): string
{
    return match (true) {
        $pct >= 90 => 'A+', $pct >= 80 => 'A', $pct >= 70 => 'B+', $pct >= 60 => 'B',
        $pct >= 50 => 'C', $pct >= 40 => 'D', default => 'F',
    };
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

/**
 * Create/update a result with its subjects. $subjects: [[code,name,internal,external,practical], ...]
 * @throws RuntimeException on validation/duplicate problems
 */
function res_save(array $h, array $subjects, ?int $id = null): array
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
    $perSubject = $mx['internal'] + $mx['external'] + $mx['practical'];
    $rows = [];
    $sum = 0.0;
    foreach ($subjects as $s) {
        $name = res_text($s['name'] ?? '', 150);
        if ($name === '') {
            continue;
        }
        $i = res_clamp($s['internal'] ?? 0, $mx['internal']);
        $x = res_clamp($s['external'] ?? 0, $mx['external']);
        $p = res_clamp($s['practical'] ?? 0, $mx['practical']);
        $t = round($i + $x + $p, 2);
        $sum += $t;
        $rows[] = ['code' => res_text($s['code'] ?? '', 30), 'name' => $name, 'internal' => $i, 'external' => $x, 'practical' => $p,
            'total' => $t, 'grade' => res_grade($perSubject > 0 ? $t / $perSubject * 100 : 0)];
    }
    if (!$rows) {
        throw new RuntimeException('Add at least one subject.');
    }
    $maxTotal = count($rows) * $perSubject;
    $pct = $maxTotal > 0 ? round($sum / $maxTotal * 100, 2) : 0;
    $h += ['total' => round($sum, 2), 'max_total' => $maxTotal, 'percentage' => $pct, 'grade' => res_grade((float) $pct),
        'lookup_key' => res_key($h['roll_no'], $h['class'], $h['term'], $h['year'])];

    return DB::tx(function () use ($h, $rows, $id) {
        $dup = DB::one('SELECT id FROM results WHERE lookup_key = ?', [$h['lookup_key']]);
        $created = false;
        if ($id !== null) {
            if ($dup && (int) $dup['id'] !== $id) {
                throw new RuntimeException('A result with the same Roll No, Class, Term and Year already exists.');
            }
            DB::update('results', $h + ['updated_at' => now()], 'id = ?', [$id]);
        } elseif ($dup) {
            $id = (int) $dup['id'];
            DB::update('results', $h + ['updated_at' => now()], 'id = ?', [$id]);
        } else {
            $id = DB::insert('results', $h + ['created_at' => now(), 'updated_at' => now()]);
            $created = true;
        }
        DB::exec('DELETE FROM result_subjects WHERE result_id = ?', [$id]);
        foreach ($rows as $n => $r) {
            DB::insert('result_subjects', $r + ['result_id' => $id, 'sort_order' => $n + 1]);
        }
        return ['id' => $id, 'created' => $created];
    });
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
            $subs[] = ['code' => $r[$c] ?? '', 'name' => $r[$c + 1] ?? '', 'internal' => $r[$c + 2] ?? 0, 'external' => $r[$c + 3] ?? 0, 'practical' => $r[$c + 4] ?? 0];
        }
        try {
            $res = res_save(['roll_no' => $r[0], 'student_name' => $r[1], 'class' => $r[2], 'section' => $r[3], 'term' => $r[4], 'year' => $r[5], 'status' => 1], $subs);
            $res['created'] ? $out['added']++ : $out['updated']++;
        } catch (RuntimeException $e) {
            $out['skipped']++;
            $out['errors'][] = "Row $line: " . $e->getMessage();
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
            array_push($line, $s['code'], $s['name'], $s['internal'] + 0, $s['external'] + 0, $s['practical'] + 0);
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
    fputcsv($o, ['1001', 'Sample Student One', '10', 'A', 'Term 1', '2026-2027', 'ENG', 'English', 8, 60, 0, 'MAT', 'Mathematics', 9, 66, 0, 'SCI', 'Science', 8, 52, 17], ',', '"', '');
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
