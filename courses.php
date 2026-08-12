<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_require();
    $courseId = filter_var($_POST['course_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$courseId) {
        audit_log('validation_rejected', $user['email'], 'Course id rejected');
        flash_set('error', 'That course could not be registered.');
    } else {
        $check = db()->prepare('SELECT id FROM courses WHERE id = :id');
        $check->execute([':id' => $courseId]);
        if (!$check->fetch()) {
            audit_log('authz_denied', $user['email'], 'Unknown course enrolment denied');
            flash_set('error', 'That course could not be registered.');
        } else {
            $ins = db()->prepare(
                'INSERT IGNORE INTO enrollments (user_id, course_id) VALUES (:uid, :cid)'
            );
            $ins->execute([':uid' => $user['id'], ':cid' => $courseId]);
            audit_log('course_enrolled', $user['email'], 'Course ' . $courseId);
            flash_set('success', 'Enrolment saved.');
        }
    }
    header('Location: courses.php');
    exit;
}

$courses = db()->query('SELECT id, code, title FROM courses ORDER BY code')->fetchAll();
$title = 'Courses';
require __DIR__ . '/includes/header.php';
?>
<div class="card app-card">
  <div class="card-body p-4">
    <h1 class="h5 mb-3">Available courses</h1>
    <?php foreach ($courses as $course): ?>
      <form method="post" class="d-flex justify-content-between align-items-center border-bottom py-2">
        <?= csrf_field() ?>
        <input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">
        <div>
          <strong><?= e($course['code']) ?></strong>
          <span class="text-muted">— <?= e($course['title']) ?></span>
        </div>
        <button class="btn btn-sm btn-outline-dark">Enrol</button>
      </form>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>