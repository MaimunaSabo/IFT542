<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}
$title = 'CampusEnroll';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card app-card">
      <div class="card-body p-4">
        <h1 class="h4 mb-2">Course portal</h1>
        <p class="text-muted mb-4">Sign in to manage your profile and course enrolment.</p>
        <a class="btn btn-dark" href="login.php">Sign in</a>
        <a class="btn btn-outline-secondary" href="register.php">Create account</a>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>