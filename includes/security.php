<?php
declare(strict_types=1);

function sec_bootstrap(): void
{
    if (APP_ENV === 'production') {
        ini_set('display_errors', '0');
        error_reporting(0);
    } else {
        ini_set('display_errors', '0');
        error_reporting(E_ALL);
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Strict');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', '1');
    }

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' https://cdn.jsdelivr.net; script-src 'self' https://cdn.jsdelivr.net; img-src 'self' data:; font-src 'self' https://cdn.jsdelivr.net; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function validate_email(string $email): bool
{
    $email = trim($email);
    if ($email === '' || strlen($email) > 254) {
        return false;
    }
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validate_name(string $name): bool
{
    $name = trim($name);
    return $name !== '' && mb_strlen($name) <= 100 && preg_match('/^[\p{L}\p{N} .\'-]{2,100}$/u', $name);
}

function validate_password(string $password): bool
{
    return strlen($password) >= 10 && strlen($password) <= 128;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        exit('Method not allowed');
    }
}

function is_private_or_forbidden_ip(string $ip): bool
{
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return true;
    }
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
}

function ssrf_host_allowed(string $url): array
{
    $parts = parse_url($url);
    if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
        return [false, 'Invalid URL'];
    }

    $scheme = strtolower($parts['scheme']);
    if (!in_array($scheme, ['http', 'https'], true)) {
        return [false, 'Scheme not allowed'];
    }

    $host = strtolower($parts['host']);
    if (in_array($host, ['localhost', 'metadata.google.internal'], true)) {
        return [false, 'Destination not allowed'];
    }

    if (preg_match('/\.local$|\.internal$|\.localhost$/', $host)) {
        return [false, 'Destination not allowed'];
    }

    $ips = [];
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $ips[] = $host;
    } else {
        $records = @dns_get_record($host, DNS_A + DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $rec) {
                if (!empty($rec['ip'])) {
                    $ips[] = $rec['ip'];
                }
                if (!empty($rec['ipv6'])) {
                    $ips[] = $rec['ipv6'];
                }
            }
        }
        $resolved = @gethostbyname($host);
        if ($resolved && $resolved !== $host) {
            $ips[] = $resolved;
        }
    }

    foreach ($ips as $ip) {
        if (is_private_or_forbidden_ip($ip)) {
            return [false, 'Private, loopback or metadata address rejected'];
        }
    }

    $allowed = array_map('strtolower', SSRF_ALLOWLIST);
    if (!in_array($host, $allowed, true)) {
        return [false, 'Host is not on the allowlist'];
    }

    return [true, $host];
}