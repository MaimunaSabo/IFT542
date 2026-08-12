<?php
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$result = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_require();
    $url = trim((string) ($_POST['url'] ?? ''));
    if (mb_strlen($url) > 200) {
        audit_log('validation_rejected', $user['email'], 'Preview URL too long');
        $result = 'URL rejected.';
    } else {
        [$ok, $reason] = ssrf_host_allowed($url);
        if (!$ok) {
            audit_log('ssrf_blocked', $user['email'], 'Preview destination rejected');
            $result = 'Destination rejected.';
        } else {
            $ctx = stream_context_create([
                'http' => ['timeout' => 3, 'follow_location' => 0, 'user_agent' => 'CampusEnrollPreview/1.0'],
                'https' => ['timeout' => 3, 'follow_location' => 0],
            ]);
            $body = @file_get_contents($url, false, $ctx);
            $snippet = is_string($body) ? mb_substr(strip_tags($body), 0, 180) : '';
            $result = $snippet !== '' ? $snippet : 'No text preview available.';
            audit_log('url_preview', $user['email'], 'Allowlisted host previewed');
        }
    }
}

$title = 'URL preview';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-7">
    <div class="card app-card">
      <div class="card-body p-4">
        <h1 class="h5 mb-2">Resource preview</h1>
        <p class="small text-muted">Only allowlisted public hosts are accepted. Loopback, private and metadata addresses are rejected.</p>
        <form method="post">
          <?= csrf_field() ?>
          <div class="mb-3">
            <label class="form-label">URL</label>
            <input class="form-control" name="url" maxlength="200" placeholder="https://example.com">
          </div>
          <button class="btn btn-dark">Preview</button>
        </form>
        <?php if ($result !== ''): ?>
          <hr>
          <p class="small mb-0"><?= e($result) ?></p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>