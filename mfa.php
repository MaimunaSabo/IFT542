<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (empty($_SESSION['mfa_pending'])) {
    header('Location: login.php');
    exit;
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_require();
    $code = trim((string) ($_POST['code'] ?? ''));
    if (complete_mfa($code)) {
        header('Location: dashboard.php');
        exit;
    }
    $error = 'Verification failed.';
}

$title = 'Verify';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card app-card">
      <div class="card-body p-4">
        <h1 class="h5 mb-3">Admin verification</h1>
        <p class="text-muted small">Enter the 6-digit code issued to the administrator channel.</p>
        <?php if ($error): ?><div class="alert alert-secondary"><?= e($error) ?></div><?php endif; ?>
        <form method="post" autocomplete="one-time-code">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Code</label>
            <input class="form-control" name="code" inputmode="numeric" maxlength="6" required>
          </div>
          <button class="btn btn-dark w-100">Verify</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>