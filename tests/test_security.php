<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$pass = 0;
$fail = 0;
function check(string $label, bool $ok): void
{
    global $pass, $fail;
    echo ($ok ? 'PASS' : 'FAIL') . '  ' . $label . PHP_EOL;
    $ok ? $pass++ : $fail++;
}

$student = find_user_by_email('student@campus.local');
check('Seed user exists', is_array($student));
check('Stored password is not plaintext', isset($student['password_hash']) && !str_contains($student['password_hash'], 'StudentPass'));
check('Hash uses a slow algorithm prefix', (bool) preg_match('/^\$(argon2id|2y)\$/', (string) ($student['password_hash'] ?? '')));
check('Valid password verifies', password_verify('StudentPass#2026', $student['password_hash']));
check('Invalid password is rejected', !password_verify('wrong-password', $student['password_hash']));

check('Email type/format validated', validate_email('student@campus.local') && !validate_email('not-an-email') && !validate_email(str_repeat('a', 300)));
check('Name length/format validated', validate_name('Alex Student') && !validate_name('x') && !validate_name(str_repeat('A', 140)));

$probe = "x' OR '1'='1";
$stmt = db()->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => $probe]);
check('Unsafe input does not change query meaning (no extra rows)', $stmt->fetch() === false);

$countBefore = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
$stmt->execute([':email' => "admin@campus.local' -- "]);
$countInject = (int) $stmt->fetchColumn();
check('Comment-style input stays data, not SQL', $countInject === 0);
$countAfter = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
check('User table cardinality unchanged by probes', $countBefore === $countAfter);

[$okLoopback, ] = ssrf_host_allowed('http://127.0.0.1/');
[$okMeta, ]     = ssrf_host_allowed('http://169.254.169.254/latest/meta-data/');
[$okPrivate, ]  = ssrf_host_allowed('http://192.168.1.10/');
[$okAllow, ]    = ssrf_host_allowed('https://example.com/');
check('SSRF rejects loopback', $okLoopback === false);
check('SSRF rejects metadata address', $okMeta === false);
check('SSRF rejects private address', $okPrivate === false);
check('SSRF allows allowlisted host', $okAllow === true);

$encoded = e('<em>bio</em>');
check('XSS field is contextually encoded', $encoded === '&lt;em&gt;bio&lt;/em&gt;');

check('CSRF token is 64 hex chars', (bool) preg_match('/^[a-f0-9]{64}$/', csrf_token()));
check('CSRF rejects a different token', csrf_verify('deadbeef') === false);

echo PHP_EOL . "Passed: $pass  Failed: $fail" . PHP_EOL;
exit($fail === 0 ? 0 : 1);