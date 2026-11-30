<?php
/**
 * VisionDesk Authentication & Session Management
 */

require_once __DIR__ . '/functions.php';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $sec = app_config()['security'];
    session_name($sec['session_name'] ?? 'VISIONDESK_SESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();

    // Enforce session timeout
    $timeout = (int)($sec['session_timeout'] ?? 3600);
    if (!empty($_SESSION['user_id']) && !empty($_SESSION['last_activity'])) {
        if ((time() - (int)$_SESSION['last_activity']) > $timeout) {
            logout_user('Session timed out due to inactivity.');
            redirect('login.php?timeout=1');
        }
    }
    $_SESSION['last_activity'] = time();
}

function current_user(): ?array
{
    static $user = null;
    static $loadedId = null;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $uid = (int)$_SESSION['user_id'];
    if ($user !== null && $loadedId === $uid) {
        return $user;
    }

    $stmt = db()->prepare(
        "SELECT u.*, r.name AS role_name, r.slug AS role_slug, b.branch_name
         FROM users u
         INNER JOIN roles r ON r.id = u.role_id
         LEFT JOIN branches b ON b.id = u.branch_id
         WHERE u.id = ? AND u.status = 'active'
         LIMIT 1"
    );
    $stmt->execute([$uid]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['user_id']);
        return null;
    }
    $user = $row;
    $loadedId = $uid;
    return $user;
}

function require_login(): array
{
    start_secure_session();
    $user = current_user();
    if (!$user) {
        redirect('login.php');
    }
    return $user;
}

function is_login_locked(string $username, string $ip): bool
{
    $sec = app_config()['security'];
    $max = (int)($sec['max_login_attempts'] ?? 5);
    $mins = (int)($sec['lockout_minutes'] ?? 15);

    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE (username = ? OR ip_address = ?)
           AND success = 0
           AND attempted_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)"
    );
    $stmt->execute([$username, $ip, $mins]);
    return ((int)$stmt->fetchColumn()) >= $max;
}

function record_login_attempt(string $username, string $ip, bool $success): void
{
    $stmt = db()->prepare('INSERT INTO login_attempts (username, ip_address, success) VALUES (?, ?, ?)');
    $stmt->execute([$username, $ip, $success ? 1 : 0]);
}

function attempt_login(string $username, string $password): array
{
    $username = trim($username);
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    if ($username === '' || $password === '') {
        return ['ok' => false, 'error' => 'Username and password are required.'];
    }

    if (is_login_locked($username, $ip)) {
        return ['ok' => false, 'error' => 'Too many failed login attempts. Please try again later.'];
    }

    $stmt = db()->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        record_login_attempt($username, $ip, false);
        return ['ok' => false, 'error' => 'Invalid username or password.'];
    }

    if ($user['status'] !== 'active') {
        return ['ok' => false, 'error' => 'Your account is ' . $user['status'] . '. Contact administrator.'];
    }

    record_login_attempt($username, $ip, true);
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['last_activity'] = time();

    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
    log_activity('auth', 'login', 'User logged in: ' . $user['username'], 'user', (int)$user['id']);

    return ['ok' => true, 'user' => $user];
}

function logout_user(?string $reason = null): void
{
    $user = current_user();
    if ($user) {
        log_activity('auth', 'logout', $reason ?? ('User logged out: ' . $user['username']), 'user', (int)$user['id']);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
    }
    session_destroy();
}
