<?php
/** @var string $title */
$user = current_user();
$flash = flash_get();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'CampusEnroll') ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f6f7f9; }
    .app-card { border: 0; box-shadow: 0 8px 24px rgba(16,24,40,.06); }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white border-bottom mb-4">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="index.php">CampusEnroll</a>
    <div class="d-flex gap-3 align-items-center">
      <?php if ($user): ?>
        <a class="small text-decoration-none" href="dashboard.php">Dashboard</a>
        <a class="small text-decoration-none" href="courses.php">Courses</a>
        <a class="small text-decoration-none" href="profile.php">Profile</a>
        <a class="small text-decoration-none" href="preview.php">Preview</a>
        <span class="small text-muted"><?= e($user['name']) ?></span>
        <a class="btn btn-sm btn-outline-dark" href="logout.php">Sign out</a>
      <?php else: ?>
        <a class="btn btn-sm btn-dark" href="login.php">Sign in</a>
      <?php endif; ?>
    </div>
  </div>
</nav>
<main class="container pb-5">
<?php if ($flash): ?>
  <div class="alert alert-<?= e($flash['type'] === 'success' ? 'success' : 'secondary') ?>">
    <?= e($flash['message']) ?>
  </div>
<?php endif; ?>