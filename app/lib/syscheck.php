<?php
declare(strict_types=1);

/** One HTTP GET against this site (used by the System check). Returns [status, headers, body, error]. */
function syscheck_http(string $url): array
{
    $out = ['status' => 0, 'headers' => [], 'body' => '', 'error' => ''];
    $parse = function (string $raw) use (&$out) {
        foreach (preg_split('/\r?\n/', $raw) as $line) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $line, $m)) {
                $out['status'] = (int) $m[1];
                $out['headers'] = [];
            } elseif (str_contains($line, ':')) {
                [$k, $v] = explode(':', $line, 2);
                $out['headers'][strtolower(trim($k))] = trim($v);
            }
        }
    };
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 6,
            CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_USERAGENT => 'SchoolSite-SystemCheck', CURLOPT_RANGE => '0-4095']);
        $res = curl_exec($ch);
        if ($res === false) {
            $out['error'] = curl_error($ch);
        } else {
            $hs = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $parse(substr((string) $res, 0, $hs));
            $out['body'] = substr((string) $res, $hs, 4096);
        }
        curl_close($ch);
        return $out;
    }
    $ctx = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 6, 'ignore_errors' => true, 'follow_location' => 0, 'user_agent' => 'SchoolSite-SystemCheck']]);
    $body = @file_get_contents($url, false, $ctx, 0, 4096);
    if ($body === false && empty($http_response_header)) {
        $out['error'] = 'request failed';
        return $out;
    }
    $parse(implode("\n", $http_response_header ?? []));
    $out['body'] = (string) $body;
    return $out;
}

/** @return array<string, list<array{0:string,1:string,2:string}>>  group => [[status ok|warn|bad|info, label, detail]] */
function syscheck_run(bool $probe): array
{
    global $CONFIG;
    $g = [];
    $add = function (string $grp, string $st, string $label, string $detail = '') use (&$g) { $g[$grp][] = [$st, $label, $detail]; };

    // ---- server
    $g['Server'] = [];
    $add('Server', version_compare(PHP_VERSION, '8.1.0', '>=') ? 'ok' : 'bad', 'PHP version', PHP_VERSION . ' (8.1 or newer required)');
    foreach (['pdo_mysql' => 'required', 'mbstring' => 'required', 'gd' => 'required', 'dom' => 'required', 'fileinfo' => 'required', 'exif' => 'optional (photo rotation)', 'zlib' => 'optional (compressed backups)', 'curl' => 'optional (this check)'] as $ext => $need) {
        $has = extension_loaded($ext);
        $add('Server', $has ? 'ok' : (str_starts_with($need, 'required') ? 'bad' : 'warn'), "Extension $ext", $has ? 'loaded' : "missing – $need");
    }
    $add('Server', function_exists('imagewebp') ? 'ok' : 'warn', 'WebP image support', function_exists('imagewebp') ? 'available' : 'missing – photos are saved as JPEG/PNG instead');
    $add('Server', 'info', 'Limits', 'memory ' . ini_get('memory_limit') . ' · upload ' . ini_get('upload_max_filesize') . ' · post ' . ini_get('post_max_size') . ' · time ' . ini_get('max_execution_time') . 's');
    foreach (['uploads' => UPLOAD_DIR, 'storage/logs' => STORAGE . '/logs', 'storage/backups' => STORAGE . '/backups', 'storage/sessions' => STORAGE . '/sessions'] as $l => $d) {
        $add('Server', is_dir($d) && is_writable($d) ? 'ok' : 'bad', "Folder $l writable", is_dir($d) ? (is_writable($d) ? 'yes' : 'no – set permissions to 755') : 'missing');
    }

    // ---- configuration
    $g['Configuration'] = [];
    $cfg = ROOT . '/config.php';
    $perm = is_file($cfg) ? (fileperms($cfg) & 0777) : 0;
    $add('Configuration', ($perm & 0007) === 0 ? 'ok' : 'warn', 'config.php permissions', sprintf('%04o', $perm) . (($perm & 0007) === 0 ? ' (not world-readable)' : ' – set to 640 or 600 in File Manager'));
    $add('Configuration', empty($CONFIG['debug']) ? 'ok' : 'bad', 'Debug mode', empty($CONFIG['debug']) ? 'off' : "ON – set 'debug' => false in config.php");
    $add('Configuration', strlen((string) ($CONFIG['secret'] ?? '')) >= 32 ? 'ok' : 'bad', 'Secret key', strlen((string) ($CONFIG['secret'] ?? '')) >= 32 ? 'set' : 'missing or short');
    $add('Configuration', is_https() ? 'ok' : 'warn', 'HTTPS', is_https() ? 'this page was loaded over HTTPS' : 'this page was loaded over plain HTTP – enable SSL in Hostinger and force HTTPS');
    $add('Configuration', is_dir(ROOT . '/install') ? 'bad' : 'ok', 'install/ folder', is_dir(ROOT . '/install') ? 'still present – delete it in File Manager' : 'removed');
    $add('Configuration', !empty($CONFIG['site_url']) ? 'ok' : 'info', 'Fixed site address', !empty($CONFIG['site_url']) ? (string) $CONFIG['site_url'] : "optional: add 'site_url' => 'https://yourdomain' to config.php once the domain is final");
    $add('Configuration', (int) setting('db_version', 0) === DB_VERSION ? 'ok' : 'warn', 'Database version', (string) setting('db_version', '?') . ' / ' . DB_VERSION);
    $admins = (int) DB::val("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1");
    $add('Configuration', $admins >= 1 ? 'ok' : 'bad', 'Active admin accounts', (string) $admins);
    $last = backup_list()[0]['time'] ?? 0;
    $add('Configuration', $last && time() - $last < 35 * 86400 ? 'ok' : 'warn', 'Latest database backup', $last ? date('d M Y, H:i', $last) : 'none yet – Admin → Backups');
    $log = STORAGE . '/logs/error.log';
    $add('Configuration', !is_file($log) || filesize($log) < 524288 ? 'ok' : 'warn', 'Error log size', is_file($log) ? round(filesize($log) / 1024) . ' KB' . (filesize($log) >= 524288 ? ' – review and delete storage/logs/error.log' : '') : 'no errors logged');

    if (!$probe) {
        return $g;
    }

    // ---- live exposure probes
    $base = rtrim(abs_url(''), '/');
    $g['Public exposure (tested live)'] = [];
    $grp = 'Public exposure (tested live)';
    $paths = ['config.php' => 'config.php', 'app/bootstrap.php' => 'app/ source code', 'storage/logs/error.log' => 'error log', 'storage/backups/' => 'backups folder',
        'docs/INSTALL.md' => 'docs/ folder', 'cron-backup.php' => 'cron-backup.php', 'config.sample.php' => 'config.sample.php', '.htaccess' => '.htaccess', 'uploads/' => 'uploads/ directory listing'];
    if (is_dir(ROOT . '/install')) {
        $paths['install/'] = 'installer';
    }
    $unreachable = false;
    foreach ($paths as $p => $label) {
        $r = syscheck_http($base . '/' . $p);
        if ($r['status'] === 0) {
            $unreachable = true;
            $add($grp, 'info', $label, 'could not test: ' . ($r['error'] ?: 'no response'));
            continue;
        }
        $b = $r['body'];
        $leak = $r['status'] === 200 && (str_contains($b, '<?php') || str_contains($b, "'secret'") || str_contains($b, 'Index of') || preg_match('/^(# |-- |RewriteEngine|Options )/m', $b) || str_contains($b, '[20'));
        if ($leak) {
            $add($grp, 'bad', $label, 'EXPOSED (HTTP 200 with readable content) – check .htaccess is active');
        } elseif ($r['status'] === 200 && $p === 'install/') {
            $add($grp, 'warn', $label, 'still reachable – delete the install/ folder');
        } elseif ($r['status'] === 200 && $p !== 'uploads/') {
            $add($grp, 'warn', $label, 'HTTP 200 – reachable; should be blocked (403/404). Make sure .htaccess is uploaded.');
        } else {
            $add($grp, 'ok', $label, 'blocked (HTTP ' . $r['status'] . ')');
        }
    }
    // PHP must never run inside uploads/
    $t = 'selftest-' . bin2hex(random_bytes(6)) . '.php';
    $f = UPLOAD_DIR . '/' . $t;
    if (@file_put_contents($f, "<?php echo 'EXEC_' . 'OK';") !== false) {
        $r = syscheck_http($base . '/uploads/' . $t);
        @unlink($f);
        if ($r['status'] === 0) {
            $add($grp, 'info', 'PHP execution inside uploads/', 'could not test: ' . ($r['error'] ?: 'no response'));
        } else {
            $add($grp, str_contains($r['body'], 'EXEC_OK') ? 'bad' : 'ok', 'PHP execution inside uploads/', str_contains($r['body'], 'EXEC_OK') ? 'PHP RUNS in uploads/ – dangerous, contact hosting support / check uploads/.htaccess' : 'not executed (HTTP ' . $r['status'] . ')');
        }
    }
    // response headers
    $r = syscheck_http($base . '/');
    if ($r['status'] > 0) {
        $h = $r['headers'];
        foreach (['content-security-policy' => 'Content-Security-Policy', 'x-content-type-options' => 'X-Content-Type-Options', 'x-frame-options' => 'X-Frame-Options', 'referrer-policy' => 'Referrer-Policy'] as $k => $l) {
            $add($grp, isset($h[$k]) ? 'ok' : 'warn', "Header $l", isset($h[$k]) ? 'present' : 'missing (a CDN or proxy may be removing it)');
        }
        if (is_https()) {
            $add($grp, isset($h['strict-transport-security']) ? 'ok' : 'warn', 'Header Strict-Transport-Security', isset($h['strict-transport-security']) ? 'present' : 'missing');
        }
    }
    if ($unreachable) {
        $add($grp, 'info', 'Note', 'Some requests from the server to itself were blocked by the host, so those could not be tested. Test them from your own computer: open each URL above in a browser; they must show an error page.');
    }
    return $g;
}
