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
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    [$ok, $status] = attempt_password_login($email, $password);
    if ($ok && $status === 'mfa') {
        header('Location: mfa.php');
        exit;
    }
    if ($ok) {
        header('Location: dashboard.php');
        exit;
    }
    $error = $status;
}

$title = 'Sign in';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card app-card">
      <div class="card-body p-4">
        <h1 class="h5 mb-3">Sign in</h1>
        <?php if ($error): ?><div class="alert alert-secondary"><?= e($error) ?></div><?php endif; ?>
        <form method="post" autocomplete="off">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input class="form-control" type="email" name="email" maxlength="254" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input class="form-control" type="password" name="password" maxlength="128" required>
          </div>
          <button class="btn btn-dark w-100">Continue</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>