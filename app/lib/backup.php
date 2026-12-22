<?php
declare(strict_types=1);

/** Writes a full SQL dump (gzip when available) into storage/backups and returns its path. */
function backup_create(): string
{
    $dir = STORAGE . '/backups';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $gz = function_exists('gzopen');
    $path = $dir . '/backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.sql' . ($gz ? '.gz' : '');
    $fh = $gz ? gzopen($path, 'wb9') : fopen($path, 'wb');
    if (!$fh) {
        throw new RuntimeException('Cannot write the backup file.');
    }
    $w = fn(string $s) => $gz ? gzwrite($fh, $s) : fwrite($fh, $s);
    $pdo = DB::pdo();
    $w("-- School website backup " . date('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
    foreach ($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM) as [$t]) {
        $create = $pdo->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1];
        $w("DROP TABLE IF EXISTS `$t`;\n$create;\n\n");
        $st = $pdo->query("SELECT * FROM `$t`");
        $batch = [];
        $cols = null;
        while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
            $cols ??= '`' . implode('`,`', array_keys($r)) . '`';
            $batch[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $r)) . ')';
            if (count($batch) >= 200) {
                $w("INSERT INTO `$t` ($cols) VALUES\n" . implode(",\n", $batch) . ";\n");
                $batch = [];
            }
        }
        if ($batch) {
            $w("INSERT INTO `$t` ($cols) VALUES\n" . implode(",\n", $batch) . ";\n");
        }
        $w("\n");
    }
    $w("SET FOREIGN_KEY_CHECKS=1;\n");
    $gz ? gzclose($fh) : fclose($fh);
    backup_prune(20);
    return $path;
}

function backup_list(): array
{
    $files = glob(STORAGE . '/backups/backup-*.sql*') ?: [];
    rsort($files);
    return array_map(fn($f) => ['name' => basename($f), 'size' => filesize($f), 'time' => filemtime($f)], $files);
}

function backup_prune(int $keep): void
{
    foreach (array_slice(backup_list(), $keep) as $b) {
        @unlink(STORAGE . '/backups/' . $b['name']);
    }
}
