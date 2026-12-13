<?php
// Run from Hostinger Cron Jobs (CLI only):  php /home/USER/public_html/cron-backup.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/app/bootstrap.php';
echo 'Backup written: ' . basename(backup_create()) . PHP_EOL;
