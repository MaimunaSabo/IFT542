<?php
declare(strict_types=1);

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

function find_user_by_email(string $email): ?array
{
    $stmt = db()->prepare(
        'SELECT id, email, password_hash, name, role, failed_attempts, locked_until, mfa_enabled
         FROM users WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function account_locked(?array $user): bool
{
    if (!$user || empty($user['locked_until'])) {
        return false;
    }
    return strtotime((string) $user['locked_until']) > time();
}

function too_many_ip_attempts(string $ip): bool
{
    $stmt = db()->prepare(
        'SELECT COUNT(*) AS n FROM login_attempts
         WHERE ip_address = :ip AND attempted_at > (NOW() - INTERVAL :mins MINUTE)'
    );
    $stmt->bindValue(':ip', $ip);
    $stmt->bindValue(':mins', RATE_WINDOW_MINUTES, PDO::PARAM_INT);
    $stmt->execute();
    $n = (int) $stmt->fetchColumn();
    return $n >= MAX_ATTEMPTS_PER_IP;
}

function record_attempt(string $email, bool $success): void
{
    $stmt = db()->prepare(
        'INSERT INTO login_attempts (email, ip_address, success) VALUES (:email, :ip, :ok)'
    );
    $stmt->execute([
        ':email' => mb_substr($email, 0, 254),
        ':ip'    => client_ip(),
        ':ok'    => $success ? 1 : 0,
    ]);
}

function register_failure(array $user): void
{
    $attempts = (int) $user['failed_attempts'] + 1;
    if ($attempts >= MAX_LOGIN_ATTEMPTS) {
        $stmt = db()->prepare(
            'UPDATE users
             SET failed_attempts = :n, locked_until = DATE_ADD(NOW(), INTERVAL :mins MINUTE)
             WHERE id = :id'
        );
        $stmt->bindValue(':n', $attempts, PDO::PARAM_INT);
        $stmt->bindValue(':mins', LOCKOUT_MINUTES, PDO::PARAM_INT);
        $stmt->bindValue(':id', (int) $user['id'], PDO::PARAM_INT);
        $stmt->execute();
        return;
    }

    $stmt = db()->prepare('UPDATE users SET failed_attempts = :n WHERE id = :id');
    $stmt->execute([':n' => $attempts, ':id' => (int) $user['id']]);
}

function clear_failures(int $userId): void
{
    $stmt = db()->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = :id');
    $stmt->execute([':id' => $userId]);
}

function generic_login_error(): string
{
    return 'Invalid email or password.';
}

/**
 * BEFORE (unsafe — do not use):
 *   $sql = "SELECT * FROM users WHERE email = '$email' AND password = '$password'";
 *   $row = $mysqli->query($sql)->fetch_assoc();
 *
 * Why unsafe: raw input is concatenated into SQL text, so the input can change
 * the meaning of the query (data becomes code). Affected flow:
 *   POST login.php → $email/$password → interpolated SQL → users table.
 *
 * AFTER: identifier lookup with a bound parameter, then password_verify().
 */
function attempt_password_login(string $email, string $password): array
{
    if (!validate_email($email) || $password === '' || strlen($password) > 128) {
        audit_log('validation_rejected', $email, 'Login field format/length rejected');
        return [false, generic_login_error()];
    }

    if (too_many_ip_attempts(client_ip())) {
        audit_log('login_rate_limited', $email, 'IP exceeded attempt window');
        return [false, generic_login_error()];
    }

    $user = find_user_by_email($email);
    if (!$user) {
        record_attempt($email, false);
        audit_log('login_failed', $email, 'Unknown account or bad credentials');
        return [false, generic_login_error()];
    }

    if (account_locked($user)) {
        record_attempt($email, false);
        audit_log('login_locked', $email, 'Account temporarily locked');
        return [false, generic_login_error()];
    }

    if (!password_verify($password, $user['password_hash'])) {
        record_attempt($email, false);
        register_failure($user);
        audit_log('login_failed', $email, 'Unknown account or bad credentials');
        return [false, generic_login_error()];
    }

    if (password_needs_rehash($user['password_hash'], PASSWORD_ALGO)) {
        $newHash = password_hash($password, PASSWORD_ALGO);
        $upd = db()->prepare('UPDATE users SET password_hash = :h WHERE id = :id');
        $upd->execute([':h' => $newHash, ':id' => (int) $user['id']]);
    }

    record_attempt($email, true);
    clear_failures((int) $user['id']);

    if ((int) $user['mfa_enabled'] === 1 && $user['role'] === 'admin') {
        $_SESSION['mfa_pending'] = [
            'user_id'    => (int) $user['id'],
            'expires'    => time() + 300,
            'code_hash'  => '',
        ];
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $_SESSION['mfa_pending']['code_hash'] = password_hash($code, PASSWORD_BCRYPT);
        // Isolated demo only: write one-time code to a local file, never to the HTTP response.
        $dir = dirname(__DIR__) . '/storage';
        if (!is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        file_put_contents($dir . '/mfa_demo.txt', $code, LOCK_EX);
        audit_log('mfa_challenge', $email, 'Admin second factor issued');
        return [true, 'mfa'];
    }

    establish_session($user);
    return [true, 'ok'];
}

function establish_session(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'email' => $user['email'],
        'name'  => $user['name'],
        'role'  => $user['role'],
    ];
    unset($_SESSION['mfa_pending']);
    audit_log('login_success', $user['email'], 'Session established');
}

function complete_mfa(string $code): bool
{
    $pending = $_SESSION['mfa_pending'] ?? null;
    if (!$pending || time() > (int) $pending['expires']) {
        unset($_SESSION['mfa_pending']);
        return false;
    }
    if (!preg_match('/^\d{6}$/', $code)) {
        audit_log('validation_rejected', 'mfa', 'MFA code format rejected');
        return false;
    }
    if (!password_verify($code, $pending['code_hash'])) {
        audit_log('login_failed', 'mfa', 'Admin MFA rejected');
        return false;
    }
    $stmt = db()->prepare('SELECT id, email, password_hash, name, role, failed_attempts, locked_until, mfa_enabled FROM users WHERE id = :id');
    $stmt->execute([':id' => (int) $pending['user_id']]);
    $user = $stmt->fetch();
    if (!$user) {
        return false;
    }
    establish_session($user);
    return true;
}

function logout_user(): void
{
    $email = current_user()['email'] ?? 'anonymous';
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
    }
    session_destroy();
    audit_log('logout', $email, 'Session destroyed');
}