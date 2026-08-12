<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$stmt = db()->prepare(
    'SELECT c.code, c.title, e.enrolled_at
     FROM enrollments e
     JOIN courses c ON c.id = e.course_id
     WHERE e.user_id = :uid
     ORDER BY e.enrolled_at DESC'
);
$stmt->execute([':uid' => $user['id']]);
$enrolled = $stmt->fetchAll();

$title = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-md-8">
    <div class="card app-card">
      <div class="card-body p-4">
        <h1 class="h5">Welcome, <?= e($user['name']) ?></h1>
        <p class="text-muted small mb-0">Role: <?= e($user['role']) ?></p>
        <hr>
        <h2 class="h6">Your courses</h2>
        <?php if (!$enrolled): ?>
          <p class="text-muted">No enrolments yet.</p>
        <?php else: ?>
          <ul class="list-group list-group-flush">
            <?php foreach ($enrolled as $row): ?>
              <li class="list-group-item px-0">
                <strong><?= e($row['code']) ?></strong> — <?= e($row['title']) ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>