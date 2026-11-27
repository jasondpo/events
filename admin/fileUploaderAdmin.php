<?php
// File uploader: accepts .pdf, .jpg, .jpeg, .png up to 8MB into ../downloads.
// Set ADMIN_PASSWORD to require HTTP Basic auth (empty = no auth; only do that locally).
const ADMIN_PASSWORD = '';
const MAX_BYTES = 4 * 1024 * 1024;
const UPLOAD_DIR = __DIR__ . '/../downloads';
const ALLOWED = [
    'pdf'  => ['application/pdf'],
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
];

if (ADMIN_PASSWORD !== '') {
    $pw = $_SERVER['PHP_AUTH_PW'] ?? '';
    if (!hash_equals(ADMIN_PASSWORD, $pw)) {
        header('WWW-Authenticate: Basic realm="File Uploader Admin"');
        http_response_code(401);
        exit('Authentication required');
    }
}

session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$raw = @file_get_contents(__DIR__ . '/../data/upcomingEvents.json');
$events = json_decode($raw === false ? '[]' : ltrim($raw, "\xEF\xBB\xBF"), true);
$eventTitles = [];
foreach (is_array($events) ? $events : [] as $ev) {
    if (!empty($ev['title'])) {
        $eventTitles[] = (string)$ev['title'];
    }
}

$messages = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors[] = 'Upload exceeds the server post size limit.';
    } elseif (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $errors[] = 'Invalid CSRF token.';
    } elseif (!isset($_FILES['files'])) {
        $errors[] = 'No file selected.';
    } elseif (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        $errors[] = 'Could not create images directory.';
    } else {
        $f = $_FILES['files'];
        foreach ((array)$f['name'] as $i => $orig) {
            $err = $f['error'][$i];
            if ($err === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $label = h($orig);
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || (int)$f['size'][$i] > MAX_BYTES) {
                $errors[] = "$label: exceeds the 4MB limit.";
                continue;
            }
            if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'][$i])) {
                $errors[] = "$label: upload failed.";
                continue;
            }
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if (!isset(ALLOWED[$ext])) {
                $errors[] = "$label: only .pdf, .jpg, .jpeg, .png allowed.";
                continue;
            }
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name'][$i]);
            if (!in_array($mime, ALLOWED[$ext], true)) {
                $errors[] = "$label: file content does not match its extension.";
                continue;
            }
            $base = preg_replace('/[^A-Za-z0-9._-]+/', '_', pathinfo($orig, PATHINFO_FILENAME));
            $base = trim(substr($base, 0, 100), '._-');
            if ($base === '') {
                $base = 'file';
            }
            $name = "$base.$ext";
            $n = 1;
            while (file_exists(UPLOAD_DIR . '/' . $name)) {
                $name = $base . '-' . $n++ . '.' . $ext;
            }
            if (move_uploaded_file($f['tmp_name'][$i], UPLOAD_DIR . '/' . $name)) {
                $messages[] = 'Uploaded as images/' . h($name);
            } else {
                $errors[] = "$label: could not save file.";
            }
        }
        if (!$messages && !$errors) {
            $errors[] = 'No file selected.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>File Uploader</title>
<style>
    body{
        font-family:system-ui,sans-serif;
        margin:0;
        background:#f4f5f7;
        color:#222;
    }
    header{
        background:#1f3a5f;
        color:#fff;
        padding:12px 20px;
    }
    header h2{
        margin:0;
    }
    main{
        max-width:900px;
        margin:20px auto;
        padding:0 16px;
    }
    .card{
        background:#fff;
        border-radius:6px;
        padding:14px;
        margin-bottom:12px;
        box-shadow:0 1px 3px #0002;
    }
    .ok{
        color:#146c2e;
    }
    .err{
        color:#b00020;
    }
    button{
        background:#1f3a5f;
        color:#fff;
        border:0;
        border-radius:4px;
        padding:8px 16px;
        cursor:pointer;
    }
</style>
</head>
<body class="admin-file-uploader-page">
<?php include '../includes/main-nav-admin.php'; ?> 
<header><h2>File Uploader</h2></header>
<main>
<?php foreach ($messages as $m): ?><div class="card ok"><?= $m ?></div><?php endforeach; ?>
<?php foreach ($errors as $e): ?><div class="card err"><?= $e ?></div><?php endforeach; ?>
<form class="card" method="post" enctype="multipart/form-data" id="f">
  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
  <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_BYTES ?>">
  <p>
    <label for="event">What event is this for?</label><br>
    <select name="event" id="event" required>
    <option value="">Select an event</option>
<?php foreach ($eventTitles as $t): ?>
    <option value="<?= h($t) ?>"><?= h($t) ?></option>
<?php endforeach; ?>
    </select>
  </p>
  <p><input type="file" name="files[]" id="files" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" multiple required></p>
  <p><small>Allowed: .pdf, .jpg, .jpeg, .png. Max 4MB per file. Saved to the images folder.</small></p>
  <button type="submit">Upload</button>
</form>
</main>
<script>
document.getElementById('f').addEventListener('submit', function (e) {
  for (const file of document.getElementById('files').files) {
    if (file.size > <?= MAX_BYTES ?>) {
      alert(file.name + ' exceeds the 4MB limit.');
      e.preventDefault();
      return;
    }
  }
});
</script>
</body>
</html>
