<?php
// Event instructions JSON editor: create, update, and delete entries in instructions.json.
// Set ADMIN_PASSWORD to require HTTP Basic auth (empty = no auth; only do that locally).
const ADMIN_PASSWORD = '';
const DATA_FILE = __DIR__ . '/../data/instructions.json';

if (ADMIN_PASSWORD !== '') {
    $pw = $_SERVER['PHP_AUTH_PW'] ?? '';
    if (!hash_equals(ADMIN_PASSWORD, $pw)) {
        header('WWW-Authenticate: Basic realm="Event Instructions Admin"');
        http_response_code(401);
        exit('Authentication required');
    }
}

session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function load_event_titles() {
    $raw = file_get_contents(__DIR__ . '/../data/upcomingEvents.json');
    if ($raw === false) {
        return false;
    }
    $events = json_decode(ltrim($raw, "\xEF\xBB\xBF"), true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($events)) {
        return false;
    }

    $titles = [];
    foreach ($events as $event) {
        if (is_array($event) && isset($event['title']) && is_scalar($event['title'])) {
            $title = trim((string)$event['title']);
            if ($title !== '') {
                $titles[] = $title;
            }
        }
    }
    return array_values(array_unique($titles));
}

function load_instructions() {
    $raw = file_get_contents(DATA_FILE);
    if ($raw === false) {
        return false;
    }
    $data = json_decode(ltrim($raw, "\xEF\xBB\xBF"), true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
        return false;
    }
    foreach ($data as $entry) {
        if (!is_array($entry)) {
            return false;
        }
        foreach (['event', 'parking', 'setup', 'documents'] as $field) {
            if (isset($entry[$field]) && !is_scalar($entry[$field])) {
                return false;
            }
        }
    }
    return array_values($data);
}

function save_instructions(array $items) {
    $json = json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return false;
    }

    $path = DATA_FILE;
    if (is_file($path) && !copy($path, $path . '.bak')) {
        return false;
    }
    $tmp = $path . '.tmp';
    if (file_put_contents($tmp, $json . "\n", LOCK_EX) === false) {
        return false;
    }
    if (!rename($tmp, $path)) {
        unlink($tmp);
        return false;
    }
    return true;
}

$msg = '';
$err = '';
$eventTitles = load_event_titles();
$fields = ['event', 'parking', 'setup', 'documents'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }

    $items = load_instructions();
    $action = $_POST['action'] ?? '';
    $idx = filter_var($_POST['index'] ?? null, FILTER_VALIDATE_INT);

    if ($items === false) {
        $err = 'Could not read valid instructions data from instructions.json.';
    } elseif ($eventTitles === false) {
        $err = 'Could not read valid event titles from upcomingEvents.json.';
    } elseif ($action === 'create' || $action === 'update') {
        $entry = [];
        foreach ($fields as $field) {
            $entry[$field] = trim($_POST[$field] ?? '');
        }

        if (!in_array($entry['event'], $eventTitles, true)) {
            $err = 'Select an event from the list.';
        } elseif ($action === 'create') {
            $items[] = $entry;
            $msg = 'Instructions added.';
        } elseif ($idx !== false && isset($items[$idx])) {
            $items[$idx] = $entry;
            $msg = 'Instructions updated.';
        } else {
            $err = 'Instructions entry not found.';
        }
    } elseif ($action === 'delete') {
        if ($idx !== false && isset($items[$idx])) {
            array_splice($items, $idx, 1);
            $msg = 'Instructions deleted.';
        } else {
            $err = 'Instructions entry not found.';
        }
    } else {
        $err = 'Unknown action.';
    }

    if ($msg !== '' && !save_instructions($items)) {
        $msg = '';
        $err = 'Could not write instructions.json or create its backup (check permissions).';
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
$items = load_instructions();
if ($items === false) {
    $items = [];
    if ($err === '') {
        $err = 'Could not read valid instructions data from instructions.json.';
    }
}
if ($eventTitles === false && $err === '') {
    $err = 'Could not read valid event titles from upcomingEvents.json.';
    $eventTitles = [];
} elseif ($eventTitles === false) {
    $eventTitles = [];
}
$editing = isset($_GET['edit']) ? filter_var($_GET['edit'], FILTER_VALIDATE_INT) : false;
$editItem = ($editing !== false && isset($items[$editing])) ? $items[$editing] : null;
?>
<?php include '../includes/main-nav-admin.php'; ?> 
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Event Instructions Admin</title>
<link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet">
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
label{
    display:block;
    font-weight:600;
    margin:8px 0 4px;
}
input[type=text],select,textarea{
    width:100%;
    box-sizing:border-box;
    padding:8px;
    border:1px solid #bbb;
    border-radius:4px;
    font:inherit;
}
textarea{
    min-height:90px;
    resize:vertical;
}
.rt-editor{
    background:#fff;
    max-height:340px;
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
button,.btn{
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
    margin:8px 0;
    white-space:pre-wrap;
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
#add-instructions-form{
    display:none;
}
#add-instructions-form.visible{
    display:block;
}
</style>
</head>
<body class="admin-instructions-page">
<?php include '../includes/main-nav-admin.php'; ?> 
<header><h2>Event Instructions Admin</h2></header>
<main>
<?php if ($msg): ?><div class="msg ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg bad"><?= h($err) ?></div><?php endif; ?>

<button class="form-toggle-btn" onclick="document.getElementById('add-instructions-form').classList.toggle('visible'); this.textContent = document.getElementById('add-instructions-form').classList.contains('visible') ? 'Hide form' : 'Add event instructions'">Add event instructions</button>

<div class="card" id="add-instructions-form" <?= $editItem !== null ? 'class="visible"' : '' ?>>
 <h3 style="margin-top:0">Add event instructions</h3>
 <form method="post">
  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
  <input type="hidden" name="action" value="<?= $editItem !== null ? 'update' : 'create' ?>">
  <?php if ($editItem !== null): ?>
   <input type="hidden" name="index" value="<?= $editing ?>">
  <?php endif; ?>
  <label>Select an Event to pend instructions to</label>
  <select name="event" required>
   <option value="">-- Select an event --</option>
   <?php foreach ($eventTitles as $title): ?>
    <option value="<?= h($title) ?>" <?= ($editItem['event'] ?? '') === $title ? 'selected' : '' ?>><?= h($title) ?></option>
   <?php endforeach; ?>
  </select>
  <label>Parking instructions</label>
  <input type="hidden" name="parking" value="<?= h($editItem['parking'] ?? '') ?>">
  <div class="rt-editor" data-field="parking"></div>
  <label>Setup instructions</label>
  <input type="hidden" name="setup" value="<?= h($editItem['setup'] ?? '') ?>">
  <div class="rt-editor" data-field="setup"></div>
  <label>Documents or links</label>
  <textarea name="documents"><?= h($editItem['documents'] ?? '') ?></textarea>
  <div class="row">
   <button><?= $editItem !== null ? 'Save' : 'Add' ?></button>
   <?php if ($editItem !== null): ?>
    <a class="btn gray" href="instructionsAdmin.php">Cancel</a>
   <?php endif; ?>
  </div>
 </form>
</div>

<?php foreach ($items as $i => $it): ?>
 <div class="card">
  <strong><?= h($it['event'] ?? '') ?></strong>
  <?php foreach (['parking' => 'Parking', 'setup' => 'Setup', 'documents' => 'Documents or links'] as $field => $label): ?>
   <?php if (!empty($it[$field])): ?><div class="meta"><strong><?= h($label) ?>:</strong><br><?= h($it[$field]) ?></div><?php endif; ?>
  <?php endforeach; ?>
  <div class="row">
   <a class="btn" href="?edit=<?= $i ?>">Edit</a>
   <form method="post" onsubmit="return confirm('Delete instructions for this event?')">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="index" value="<?= $i ?>">
    <button class="danger">Delete</button>
   </form>
  </div>
 </div>
<?php endforeach; ?>
<?php if (!$items): ?><p>No instructions yet.</p><?php endif; ?>
</main>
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
