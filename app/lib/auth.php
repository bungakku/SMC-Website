<?php
declare(strict_types=1);

const ROLE_PERMS = [
    'admin'   => ['content', 'results', 'settings', 'users', 'backup'],
    'editor'  => ['content'],
    'results' => ['results'],
];

function password_hash_new(string $pw): string
{
    return password_hash($pw, in_array('argon2id', password_algos(), true) ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
}

function auth_user(): ?array
{
    static $u = false;
    if ($u !== false) {
        return $u;
    }
    session_boot();
    $u = null;
    if (!empty($_SESSION['uid'])) {
        if (time() - (int) ($_SESSION['last'] ?? 0) > 7200) {
            unset($_SESSION['uid']);
        } else {
            $u = DB::one('SELECT id, name, email, username, role FROM users WHERE id = ? AND active = 1', [$_SESSION['uid']]);
            if ($u) {
                $_SESSION['last'] = time();
            } else {
                unset($_SESSION['uid']);
            }
        }
    }
    return $u;
}

function can(string $perm): bool
{
    $u = auth_user();
    return $u && in_array($perm, ROLE_PERMS[$u['role']] ?? [], true);
}

function require_login(): array
{
    $u = auth_user();
    if (!$u) {
        redirect('admin/login');
    }
    return $u;
}

function require_perm(string $perm): array
{
    $u = require_login();
    if (!can($perm)) {
        abort(403, 'You do not have permission to open this section.');
    }
    return $u;
}

/** Sign in with a User ID (username) or an email address. */
function auth_login(string $login, string $pw, ?string &$err = null): bool
{
    $ip = client_ip();
    $email = mb_strtolower(trim($login)); // identifier used for throttling (user ID or email)
    $since = date('Y-m-d H:i:s', time() - 900);
    DB::exec('DELETE FROM login_attempts WHERE at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    $byIp = (int) DB::val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND at > ?', [$ip, $since]);
    $byMail = (int) DB::val('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND at > ?', [$email, $since]);
    if ($byIp >= 10 || $byMail >= 5) {
        $err = 'Too many failed attempts. Please wait 15 minutes and try again.';
        return false;
    }
    // A User ID can never contain "@", so it cannot collide with an email.
    $u = DB::one('SELECT * FROM users WHERE (email = ? OR username = ?) AND active = 1', [$email, $email]);
    // Unknown user: still do one real hash so response time does not reveal whether the ID exists.
    $hash = $u['password_hash'] ?? password_hash_new('timing-equaliser');
    $ok = password_verify($pw, $hash) && $u;
    if (!$ok) {
        DB::insert('login_attempts', ['ip' => $ip, 'email' => $email, 'at' => now()]);
        $err = 'Incorrect User ID / email or password.';
        return false;
    }
    session_boot();
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $u['id'];
    $_SESSION['last'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    DB::exec('DELETE FROM login_attempts WHERE email = ?', [$email]);
    DB::exec('UPDATE users SET last_login = ? WHERE id = ?', [now(), $u['id']]);
    if (password_needs_rehash($u['password_hash'], in_array('argon2id', password_algos(), true) ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT)) {
        DB::exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash_new($pw), $u['id']]);
    }
    audit('login', $email);
    return true;
}

function auth_logout(): void
{
    session_boot();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    }
    session_destroy();
}

function password_problem(string $pw): ?string
{
    if (mb_strlen($pw) < 10) {
        return 'Password must be at least 10 characters.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Password must contain letters and numbers.';
    }
    return null;
}
