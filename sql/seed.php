<?php
declare(strict_types=1);
require __DIR__ . '/../includes/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}


$studentHash = password_hash('StudentPass#2026', PASSWORD_ALGO);
$adminHash   = password_hash('AdminPass#2026xy', PASSWORD_ALGO);

$sql = 'INSERT INTO users (email, password_hash, name, role, mfa_enabled)
        VALUES (:email, :hash, :name, :role, :mfa)
        ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), mfa_enabled = VALUES(mfa_enabled)';
$stmt = db()->prepare($sql);


$stmt->execute([
    ':email' => 'student@campus.local',
    ':hash'  => $studentHash,
    ':name'  => 'Alex Student',
    ':role'  => 'student',
    ':mfa'   => 0,
]);
$stmt->execute([
    ':email' => 'admin@campus.local',
    ':hash'  => $adminHash,
    ':name'  => 'Jordan Admin',
    ':role'  => 'admin',
    ':mfa'   => 1,
]);

echo "Seeded demo users with Argon2id/bcrypt hashes.\n";
$rows = db()->query('SELECT email, LEFT(password_hash, 28) AS hash_prefix, role FROM users')->fetchAll();
foreach ($rows as $row) {
    echo $row['email'] . ' | ' . $row['hash_prefix'] . '... | ' . $row['role'] . PHP_EOL;
}