<?php
// Upcoming Events JSON editor: create, update, delete entries in upcomingEvents.json.
// Set ADMIN_PASSWORD to require HTTP Basic auth (empty = no auth; only do that locally).
const ADMIN_PASSWORD = '';
const DATA_FILE = __DIR__ . '/../data/upcomingEvents.json';
const UPLOAD_DIR = __DIR__ . '/../downloads';
const MAX_IMAGE_BYTES = 1 * 1024 * 1024; // 1MB
const ALLOWED_IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'webp'];

if (ADMIN_PASSWORD !== '') {
    $pw = $_SERVER['PHP_AUTH_PW'] ?? '';
    if (!hash_equals(ADMIN_PASSWORD, $pw)) {
        header('WWW-Authenticate: Basic realm="Events Admin"');
        http_response_code(401);
        exit('Authentication required');
    }
}

session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function format_event_date($value) {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$value);
    if ($date === false || $date->format('Y-m-d') !== (string)$value) {
        return $value;
    }
    return $date->format('F j, Y');
}

function format_event_time($value) {
    $time = DateTimeImmutable::createFromFormat('!H:i', (string)$value);
    if ($time === false || $time->format('H:i') !== (string)$value) {
        return $value;
    }
    return $time->format('g:i A');
}

function load_events() {
    $raw = @file_get_contents(DATA_FILE);
    $data = json_decode($raw === false ? '[]' : ltrim($raw, "\xEF\xBB\xBF"), true);
    return is_array($data) ? array_values($data) : [];
}

function save_events(array $items) {
    $path = DATA_FILE;
    if (is_file($path)) {
        copy($path, $path . '.bak');
    }
    $json = json_encode(array_values($items), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }
    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, $json . "\n", LOCK_EX) === false) {
        return false;
    }
    return rename($tmp, $path);
}

function handle_image_upload($eventId) {
    if (!isset($_FILES['event_image']) || $_FILES['event_image']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES['event_image'];
    $err = $file['error'];

    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || (int)$file['size'] > MAX_IMAGE_BYTES) {
        return 'Image exceeds the 1MB limit.';
    }

    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'Image upload failed.';
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_TYPES, true)) {
        return 'Only .jpg, .jpeg, .png, and .webp images are allowed.';
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed_mimes = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp']
    ];
    if (!isset($allowed_mimes[$ext]) || !in_array($mime, $allowed_mimes[$ext], true)) {
        return 'File content does not match its extension.';
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        return 'Could not create downloads directory.';
    }

    // Prepend event ID to filename
    $filename = $eventId . '.' . $ext;
    $filepath = UPLOAD_DIR . '/' . $filename;

    // Remove any existing image for this event
    foreach (glob(UPLOAD_DIR . '/' . $eventId . '.*') as $oldFile) {
        if (is_file($oldFile)) {
            unlink($oldFile);
        }
    }

    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        return 'Could not save image file.';
    }

    return '../downloads/' . $filename;
}

$msg = $err = '';
$fields = ['title', 'date', 'time', 'website', 'address', 'description'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }
    $items = load_events();
    $action = $_POST['action'] ?? '';
    $idx = filter_var($_POST['index'] ?? null, FILTER_VALIDATE_INT);

    $event = [];
    foreach ($fields as $f) {
        $event[$f] = trim($_POST[$f] ?? '');
    }
    if (($_POST['time_option'] ?? '') === 'all_day') {
        $event['time'] = 'All day';
    } elseif (($_POST['time_option'] ?? '') === 'all_weekend') {
        $event['time'] = 'All weekend';
    }

    if ($action === 'create') {
        // For new events, generate ID and set default eventImage
        if ($event['title'] === '') {
            $err = 'Title is required.';
        } else {
            $ids = array_map(fn($e) => (int)($e['id'] ?? 0), $items);
            $newId = (count($ids) > 0 ? max($ids) : 0) + 1;
            $event['id'] = str_pad((string)$newId, 3, '0', STR_PAD_LEFT);
            $event['eventImage'] = '../downloads/default-bkg.png';

            // Handle image upload if provided
            $imageUploadResult = handle_image_upload($event['id']);
            if (is_string($imageUploadResult) && strpos($imageUploadResult, 'Error') !== false) {
                $err = $imageUploadResult;
            } elseif ($imageUploadResult !== null) {
                $event['eventImage'] = $imageUploadResult;
            }

            if (!$err) {
                $items[] = $event;
                $msg = 'Event added.';
            }
        }
    } elseif ($action === 'update') {
        // For existing events, preserve ID and handle image upload
        if ($event['title'] === '') {
            $err = 'Title is required.';
        } elseif ($idx !== false && isset($items[$idx])) {
            $event['id'] = $items[$idx]['id'];
            $event['eventImage'] = $items[$idx]['eventImage'] ?? '../downloads/default-bkg.png';

            // Handle image upload if provided
            $imageUploadResult = handle_image_upload($event['id']);
            if (is_string($imageUploadResult) && strpos($imageUploadResult, 'Error') !== false) {
                $err = $imageUploadResult;
            } elseif ($imageUploadResult !== null) {
                $event['eventImage'] = $imageUploadResult;
            }

            if (!$err) {
                $items[$idx] = $event;
                $msg = 'Event updated.';
            }
        } else {
            $err = 'Event not found.';
        }
    } elseif ($action === 'delete') {
        if ($idx !== false && isset($items[$idx])) {
            array_splice($items, $idx, 1);
            $msg = 'Event deleted.';
        } else {
            $err = 'Event not found.';
        }
    } elseif ($action === 'move') {
        $to = $idx + (($_POST['dir'] ?? '') === 'up' ? -1 : 1);
        if ($idx !== false && isset($items[$idx], $items[$to])) {
            [$items[$idx], $items[$to]] = [$items[$to], $items[$idx]];
            $msg = 'Event moved.';
        }
    }

    if ($msg !== '' && !save_events($items)) {
        $msg = '';
        $err = 'Could not write file (check permissions).';
    }
    if ($err === '') {
        $_SESSION['flash'] = $msg;
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
        exit;
    }
}

if (!empty($_SESSION['flash'])) {
    $msg = $_SESSION['flash'];
    unset($_SESSION['flash']);
}
$items = load_events();
$sortInput = $_GET['sort'] ?? 'date';
$sort = (in_array($sortInput, ['date', 'title'], true)) ? $sortInput : 'date';
$sortQuery = $sort === 'date' ? '' : 'sort=' . $sort;

// Sort the display order; keep original indices for edit/delete
$order = array_keys($items);
if ($sort === 'title') {
    usort($order, function ($a, $b) use ($items) {
        return strcasecmp($items[$a]['title'] ?? '', $items[$b]['title'] ?? '');
    });
} else {
    // Sort by date (chronological)
    usort($order, function ($a, $b) use ($items) {
        $dateA = $items[$a]['date'] ?? '9999-12-31';
        $dateB = $items[$b]['date'] ?? '9999-12-31';
        return $dateA <=> $dateB;
    });
}
$editing = isset($_GET['edit']) ? filter_var($_GET['edit'], FILTER_VALIDATE_INT) : false;
$editItem = ($editing !== false && isset($items[$editing])) ? $items[$editing] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Upcoming Events Admin</title>
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
<style>
body{
    font-family:system-ui,sans-serif;
    margin:0;
    background:#f4f5f7;
    color:#222
}
header{
    background:#1f3a5f;
    color:#fff;
    padding:12px 20px
}
header h2{
    margin:0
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
label{
    display:block;
    font-weight:600;
    margin:8px 0 4px;
}
input[type=text],input[type=date],input[type=time],input[type=file],textarea{
    width:100%;
    box-sizing:border-box;
    padding:8px;
    border:1px solid #bbb;
    border-radius:4px;
    font:inherit;
}
input[type=radio]{
    width:auto
}
textarea{
    min-height:90px
}
.rt-editor{
    background:#fff;
    min-height:140px;
    font:inherit;
    border:1px solid #bbb;
    border-radius:4px;
}
.ql-toolbar.ql-snow{
    border-top-left-radius:4px;
    border-top-right-radius:4px;
    border-color:#bbb;
}
.ql-container.ql-snow{
    border-bottom-left-radius:4px;
    border-bottom-right-radius:4px;
    border-color:#bbb;
}
.time-option{
    display:flex;
    align-items:center;
    gap:6px;
    font-weight:400;
    margin:8px 0 4px;
}
.grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:0 12px;
}
.button,.btn{
    padding:6px 12px;
    border:0;
    border-radius:4px;
    background:#1f3a5f;
    color:#fff;
    cursor:pointer;
    text-decoration:none;
    font-size:14px;
    display:inline-block;
}
.danger{
    background:#b3261e;
}
.gray{
    background:#6b7280;
}
.row{
    display:flex;
    gap:6px;
    flex-wrap:wrap;
    margin-top:10px;
}
.row form{
    margin:0;
}
.msg{
    padding:10px;
    border-radius:4px;
    margin-bottom:12px;
}
.ok{
    background:#d9f2dd;
}
.bad{
    background:#f8d7da;
}
.meta{
    color:#555;
    font-size:14px;
    margin:4px 0;
}
.desc{
    white-space:pre-wrap;
    color:#444;
    margin-top:6px;
}
.form-toggle-btn{
    padding:6px 12px;
    border:0;
    border-radius:4px;
    background:#1f3a5f;
    color:#fff;
    cursor:pointer;
    font-size:14px;
    margin-bottom:12px;
}
#add-event-form{
    display:none;
}
#add-event-form.visible{
    display:block;
}
.image-preview {
    margin-top: 8px;
    max-width: 200px;
}
.image-preview img {
    max-width: 100%;
    height: auto;
    border-radius: 4px;
}
.upload-hint {
    font-size: 13px;
    color: #666;
    margin-top: 4px;
}
</style>
</head>
<body class="admin-events-page">
<?php include '../includes/main-nav-admin.php'; ?> 
<header>
 <h2 style="margin:0 0 8px">Upcoming Events Admin</h2>
</header>
<main>
<?php if ($msg): ?><div class="msg ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg bad"><?= h($err) ?></div><?php endif; ?>

<button class="form-toggle-btn" onclick="document.getElementById('add-event-form').classList.toggle('visible'); this.textContent = document.getElementById('add-event-form').classList.contains('visible') ? 'Hide form' : 'Add new event'">Add new event</button>

<div class="card" id="add-event-form" <?= $editItem !== null ? 'class="visible"' : '' ?>>
 <h3 style="margin-top:0">Add new event</h3>
 <form method="post" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
  <input type="hidden" name="action" value="<?= $editItem !== null ? 'update' : 'create' ?>">
  <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_IMAGE_BYTES ?>">
  <?php if ($editItem !== null): ?>
   <input type="hidden" name="index" value="<?= $editing ?>">
  <?php endif; ?>
  <label>Title</label>
  <input type="text" name="title" value="<?= h($editItem['title'] ?? '') ?>" required>
  <div class="grid">
   <div>
    <label>Date</label>
    <input type="date" name="date" value="<?= h($editItem['date'] ?? '') ?>">
   </div>
   <div>
    <label>Time</label>
    <?php $timeOption = ($editItem['time'] ?? '') === 'All day' ? 'all_day' : ((($editItem['time'] ?? '') === 'All weekend') ? 'all_weekend' : 'time'); ?>
    <input type="time" id="eventTime" name="time" value="<?= h(in_array($timeOption, ['all_day', 'all_weekend'], true) ? '' : ($editItem['time'] ?? '')) ?>" <?= $timeOption !== 'time' ? 'disabled' : '' ?>>
    <label class="time-option" for="regularTime">
     <input type="radio" id="regularTime" name="time_option" value="time" <?= $timeOption === 'time' ? 'checked' : '' ?>>
     Specific start time
    </label>
    <label class="time-option" for="allDay">
     <input type="radio" id="allDay" name="time_option" value="all_day" <?= $timeOption === 'all_day' ? 'checked' : '' ?>>
     All day
    </label>
    <label class="time-option" for="allWeekend">
     <input type="radio" id="allWeekend" name="time_option" value="all_weekend" <?= $timeOption === 'all_weekend' ? 'checked' : '' ?>>
     All weekend
    </label>
   </div>
  </div>

  <label>Address</label>
  <input type="text" name="address" value="<?= h($editItem['address'] ?? '') ?>">

  <label>Description</label>
  <input type="hidden" name="description" value="<?= h($editItem['description'] ?? '') ?>">
  <div class="rt-editor" data-field="description"></div>

  <label>Website</label>
  <input type="text" name="website" value="<?= h($editItem['website'] ?? '') ?>">

  <label>Event Image</label>
  <input type="file" name="event_image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
  <div class="upload-hint">Accepted formats: .jpg, .jpeg, .png, .webp. Max 1MB. File will be named with event ID.</div>
  <?php if ($editItem !== null && !empty($editItem['eventImage'])): ?>
   <div class="image-preview">
    <strong>Current image:</strong>
    <img src="<?= h($editItem['eventImage']) ?>" alt="Event image">
   </div>
  <?php endif; ?>

  <div class="row">
   <button><?= $editItem !== null ? 'Save' : 'Add' ?></button>
   <?php if ($editItem !== null): ?>
    <a class="btn gray" href="eventsAdmin.php">Cancel</a>
   <?php endif; ?>
  </div>
 </form>
</div>

<form method="get" class="card">
 <label for="sort">Arrange by</label>
 <select id="sort" name="sort" onchange="this.form.submit()">
  <option value="date" <?= $sort === 'date' ? 'selected' : '' ?>>Date</option>
  <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Title</option>
 </select>
 <noscript><div class="row"><button>Apply</button></div></noscript>
</form>

<?php foreach ($order as $i): $it = $items[$i]; ?>
 <div class="card">
  <strong><?= h($it['title'] ?? '') ?></strong>
  <div class="meta">
   Date: <?= h(format_event_date($it['date'] ?? '')) ?>
   <br>
   Time: <?= !empty($it['time']) ? h(format_event_time($it['time'])) : '' ?>
   <br>
   address: <?php if (!empty($it['address'])): ?> <?= h($it['address']) ?><?php endif; ?>
    <br>
   Website: <?php if (!empty($it['website'])): ?> <?= h($it['website']) ?><?php endif; ?>
  </div>
  <?php if (!empty($it['description'])): ?><div class="desc"><?= h($it['description']) ?></div><?php endif; ?>
  <?php if (!empty($it['eventImage'])): ?><div class="image-preview"><img src="<?= h($it['eventImage']) ?>" alt="Event image"></div><?php endif; ?>
  <div class="row">
   <a class="btn" href="?edit=<?= $i ?>">Edit</a>
   <?php foreach (['up' => '&uarr;', 'down' => '&darr;'] as $dir => $sym): ?>
   <form method="post">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="move">
    <input type="hidden" name="dir" value="<?= $dir ?>">
    <input type="hidden" name="index" value="<?= $i ?>">
    <button class="gray"><?= $sym ?></button>
   </form>
   <?php endforeach; ?>
   <form method="post" onsubmit="return confirm('Delete this event?')">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="index" value="<?= $i ?>">
    <button class="danger">Delete</button>
   </form>
  </div>
 </div>
<?php endforeach; ?>
<?php if (!$items): ?><p>No events yet.</p><?php endif; ?>
</main>
<script>
const eventTime = document.getElementById('eventTime');
document.querySelectorAll('input[name="time_option"]').forEach(option => {
    option.addEventListener('change', () => {
        eventTime.disabled = option.value !== 'time';
        if (option.value !== 'time') {
            eventTime.value = '';
        }
    });
});

// Client-side file validation
document.querySelector('input[name="event_image"]')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;

    const maxSize = <?= MAX_IMAGE_BYTES ?>;
    const allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
    const fileExt = file.name.split('.').pop().toLowerCase();

    if (file.size > maxSize) {
        alert('File exceeds 1MB limit.');
        e.target.value = '';
        return;
    }

    if (!allowedExts.includes(fileExt)) {
        alert('Only .jpg, .jpeg, .png, and .webp files are allowed.');
        e.target.value = '';
        return;
    }
});

function loadEventForEdit(index) {
    const form = document.querySelector('#add-event-form form');
    const indexInput = form.querySelector('input[name="index"]');
    if (!indexInput) {
        const newInput = document.createElement('input');
        newInput.type = 'hidden';
        newInput.name = 'index';
        newInput.value = index;
        form.appendChild(newInput);
    } else {
        indexInput.value = index;
    }
    document.getElementById('add-event-form').classList.toggle('visible');
}
</script>
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
document.querySelectorAll('.rt-editor').forEach(el => {
    const form = el.closest('form');
    const field = el.dataset.field;
    const input = form.querySelector('input[name="' + field + '"]');
    const quill = new Quill(el, {
        theme: 'snow',
        modules: {
            toolbar: [
                [{ header: [1, 2, 3, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ list: 'ordered' }, { list: 'bullet' }],
                ['link', 'blockquote'],
                ['clean']
            ]
        }
    });

    const initial = input.value;
    if (initial) {
        const html = /<[a-z][\s\S]*>/i.test(initial)
            ? initial
            : '<p>' + initial.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/\n/g, '<br>') + '</p>';
        quill.clipboard.dangerouslyPasteHTML(html);
    }

    form.addEventListener('submit', () => {
        input.value = quill.getText().trim() === '' ? '' : quill.root.innerHTML;
    });
});
</script>
</body>
</html>
