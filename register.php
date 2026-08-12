<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_require();
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!validate_name($name) || !validate_email($email) || !validate_password($password)) {
        audit_log('validation_rejected', $email ?: 'anonymous', 'Registration input rejected');
        $error = 'Check name, email format and use a password of 10–128 characters.';
    } else {
        try {
            $hash = password_hash($password, PASSWORD_ALGO);
            $stmt = db()->prepare(
                'INSERT INTO users (email, password_hash, name, role, mfa_enabled)
                 VALUES (:email, :hash, :name, :role, 0)'
            );
            $stmt->execute([
                ':email' => $email,
                ':hash'  => $hash,
                ':name'  => $name,
                ':role'  => 'student',
            ]);
            flash_set('success', 'Account created. You can sign in.');
            header('Location: login.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Unable to create that account.';
            audit_log('register_failed', $email, 'Duplicate or rejected registration');
        }
    }
}

$title = 'Register';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card app-card">
      <div class="card-body p-4">
        <h1 class="h5 mb-3">Create account</h1>
        <?php if ($error): ?><div class="alert alert-secondary"><?= e($error) ?></div><?php endif; ?>
        <form method="post" autocomplete="off">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input class="form-control" name="name" maxlength="100" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input class="form-control" type="email" name="email" maxlength="254" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input class="form-control" type="password" name="password" minlength="10" maxlength="128" required>
          </div>
          <button class="btn btn-dark w-100">Register</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>