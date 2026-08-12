<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_require();
    $name = trim((string) ($_POST['name'] ?? ''));
    $bio  = trim((string) ($_POST['bio'] ?? ''));

    if (!validate_name($name) || mb_strlen($bio) > 300) {
        audit_log('validation_rejected', $user['email'], 'Profile update rejected');
        flash_set('error', 'Name or bio is not valid.');
    } else {
        $stmt = db()->prepare('UPDATE users SET name = :name, bio = :bio WHERE id = :id');
        $stmt->execute([':name' => $name, ':bio' => $bio, ':id' => $user['id']]);
        $_SESSION['user']['name'] = $name;
        audit_log('profile_updated', $user['email'], 'Profile saved');
        flash_set('success', 'Profile updated.');
    }
    header('Location: profile.php');
    exit;
}

$stmt = db()->prepare('SELECT name, bio FROM users WHERE id = :id');
$stmt->execute([':id' => $user['id']]);
$profile = $stmt->fetch() ?: ['name' => $user['name'], 'bio' => ''];

$title = 'Profile';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card app-card mb-3">
      <div class="card-body p-4">
        <h1 class="h5 mb-3">Public preview</h1>
        <p class="mb-1"><strong><?= e($profile['name']) ?></strong></p>
        <p class="text-muted mb-0"><?= e($profile['bio'] ?: 'No bio yet.') ?></p>
      </div>
    </div>
    <div class="card app-card">
      <div class="card-body p-4">
        <h2 class="h6 mb-3">Update profile</h2>
        <form method="post">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input class="form-control" name="name" maxlength="100" value="<?= e($profile['name']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Bio</label>
            <textarea class="form-control" name="bio" maxlength="300" rows="3"><?= e((string) $profile['bio']) ?></textarea>
          </div>
          <button class="btn btn-dark">Save</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>