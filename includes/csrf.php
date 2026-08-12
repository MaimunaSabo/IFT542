<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || empty($_SESSION['csrf_issued'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_issued'] = time();
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrf_require(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!csrf_verify(is_string($token) ? $token : '')) {
        audit_log('csrf_rejected', current_user()['email'] ?? 'anonymous', 'Invalid or missing CSRF token');
        http_response_code(403);
        exit('Request blocked');
    }
}