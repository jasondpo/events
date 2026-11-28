<?php
// Signup JSON editor: create, update, and delete entries in signup.json.
// Set ADMIN_PASSWORD to require HTTP Basic auth (empty = no auth; only do that locally).
const ADMIN_PASSWORD = '';
const DATA_FILE = __DIR__ . '/../data/signup.json';
const FIELDS = ['fname', 'lname', 'department', 'jobTitle', 'wNumber', 'cellNumber', 'notes'];
const SORT_OPTIONS = [
    'file' => 'Signup date',
    'fname' => 'Arrange by first name',
    'lname' => 'Arrange by last name',
    'jobTitle' => 'Job title',
    'department' => 'Department name',
];

if (ADMIN_PASSWORD !== '') {
    $pw = $_SERVER['PHP_AUTH_PW'] ?? '';
    if (!hash_equals(ADMIN_PASSWORD, $pw)) {
        header('WWW-Authenticate: Basic realm="Signup Admin"');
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

// Displays 10-digit numbers (optionally with a leading 1) as (555) 555-5555; other values are left as-is.
function display_phone($number) {
    $digits = preg_replace('/\D/', '', (string)$number);
    if (strlen($digits) === 11 && $digits[0] === '1') {
        $digits = substr($digits, 1);
    }
    if (strlen($digits) !== 10) {
        return $number;
    }
    return sprintf('(%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6));
}

function load_signups() {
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
        foreach (FIELDS as $field) {
            if (isset($entry[$field]) && !is_scalar($entry[$field])) {
                return false;
            }
        }
    }
    return array_values($data);
}

function save_signups(array $items) {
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
$sortInput = $_POST['sort'] ?? $_GET['sort'] ?? 'file';
$sort = (is_string($sortInput) && isset(SORT_OPTIONS[$sortInput])) ? $sortInput : 'file';
$sortQuery = $sort === 'file' ? '' : 'sort=' . $sort;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }

    $items = load_signups();
    $action = $_POST['action'] ?? '';
    $idx = filter_var($_POST['index'] ?? null, FILTER_VALIDATE_INT);

    if ($items === false) {
        $err = 'Could not read valid signup data from signup.json.';
    } elseif ($action === 'create' || $action === 'update') {
        $entry = [];
        foreach (FIELDS as $field) {
            $value = $_POST[$field] ?? '';
            $entry[$field] = is_string($value) ? trim($value) : '';
        }

        if ($entry['fname'] === '' || $entry['lname'] === '') {
            $err = 'First and last name are required.';
        } elseif ($action === 'create') {
            $items[] = $entry;
            $msg = 'Signup added.';
        } elseif ($idx !== false && isset($items[$idx])) {
            $items[$idx] = $entry;
            $msg = 'Signup updated.';
        } else {
            $err = 'Signup entry not found.';
        }
    } elseif ($action === 'delete') {
        if ($idx !== false && isset($items[$idx])) {
            array_splice($items, $idx, 1);
            $msg = 'Signup deleted.';
        } else {
            $err = 'Signup entry not found.';
        }
    } else {
        $err = 'Unknown action.';
    }

    if ($msg !== '' && !save_signups($items)) {
        $msg = '';
        $err = 'Could not write signup.json or create its backup (check permissions).';
    }
    if ($err === '') {
        $_SESSION['flash'] = $msg;
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . ($sortQuery !== '' ? '?' . $sortQuery : ''));
        exit;
    }
}

if (!empty($_SESSION['flash'])) {
    $msg = $_SESSION['flash'];
    unset($_SESSION['flash']);
}
$items = load_signups();
if ($items === false) {
    $items = [];
    if ($err === '') {
        $err = 'Could not read valid signup data from signup.json.';
    }
}
// Sort only the display order; keys remain the original file positions used by edit and delete.
$order = array_keys($items);
if ($sort !== 'file') {
    usort($order, function ($a, $b) use ($items, $sort) {
        $cmp = strcasecmp(trim((string)($items[$a][$sort] ?? '')), trim((string)($items[$b][$sort] ?? '')));
        return $cmp !== 0 ? $cmp : $a <=> $b;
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
<title>Signup Admin</title>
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
    box-shadow:0 1px 3px #0002
}
label{
    display:block;
    font-weight:600;
    margin:8px 0 4px;
}
input[type=text],input[type=tel],select,textarea{
    width:100%;
    box-sizing:border-box;
    padding:8px;
    border:1px solid #bbb;
    border-radius:4px;
    font:inherit;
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
.grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:0 12px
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
    margin:4px 0;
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
#add-signup-form{
    display:none;
}
#add-signup-form.visible{
    display:block;
}
</style>
</head>
<body class="admin-signup-page">
<?php include '../includes/main-nav-admin.php'; ?> 
<header><h2>Signup Admin</h2></header>
<main>
<?php if ($msg): ?><div class="msg ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg bad"><?= h($err) ?></div><?php endif; ?>

<button class="form-toggle-btn" onclick="document.getElementById('add-signup-form').classList.toggle('visible'); this.textContent = document.getElementById('add-signup-form').classList.contains('visible') ? 'Hide form' : 'Add signup'">Add signup</button>

<div class="card" id="add-signup-form" <?= $editItem !== null ? 'class="visible"' : '' ?>>
 <h3 style="margin-top:0">Add signup</h3>
 <form method="post">
  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
  <input type="hidden" name="action" value="<?= $editItem !== null ? 'update' : 'create' ?>">
  <input type="hidden" name="sort" value="<?= h($sort) ?>">
  <?php if ($editItem !== null): ?>
   <input type="hidden" name="index" value="<?= $editing ?>">
  <?php endif; ?>
  <div class="grid">
   <div>
    <label>First name</label>
    <input type="text" name="fname" value="<?= h($editItem['fname'] ?? '') ?>" required>
   </div>
   <div>
    <label>Last name</label>
    <input type="text" name="lname" value="<?= h($editItem['lname'] ?? '') ?>" required>
   </div>
   <div>
    <label>Department</label>
    <select name="department">
     <option value="">-- Select a Department --</option>
     <option value="Deed Room" <?= ($editItem['department'] ?? '') === 'Deed Room' ? 'selected' : '' ?>>Deed Room</option>
     <option value="Legal Records" <?= ($editItem['department'] ?? '') === 'Legal Records' ? 'selected' : '' ?>>Legal Records</option>
     <option value="Finance" <?= ($editItem['department'] ?? '') === 'Finance' ? 'selected' : '' ?>>Finance</option>
     <option value="Human Resources" <?= ($editItem['department'] ?? '') === 'Human Resources' ? 'selected' : '' ?>>Human Resources</option>
     <option value="IT" <?= ($editItem['department'] ?? '') === 'IT' ? 'selected' : '' ?>>IT</option>
     <option value="Warehouse" <?= ($editItem['department'] ?? '') === 'Warehouse' ? 'selected' : '' ?>>Warehouse</option>
     <option value="Logistics" <?= ($editItem['department'] ?? '') === 'Logistics' ? 'selected' : '' ?>>Logistics</option>
     <option value="Call Center" <?= ($editItem['department'] ?? '') === 'Call Center' ? 'selected' : '' ?>>Call Center</option>
     <option value="Duplications" <?= ($editItem['department'] ?? '') === 'Duplications' ? 'selected' : '' ?>>Duplications</option>
     <option value="Processing" <?= ($editItem['department'] ?? '') === 'Processing' ? 'selected' : '' ?>>Processing</option>
     <option value="Public Relations" <?= ($editItem['department'] ?? '') === 'Public Relations' ? 'selected' : '' ?>>Public Relations</option>
     <option value="West Branch" <?= ($editItem['department'] ?? '') === 'West Branch' ? 'selected' : '' ?>>West Branch</option>
     <option value="Dixie Branch" <?= ($editItem['department'] ?? '') === 'Dixie Branch' ? 'selected' : '' ?>>Dixie Branch</option>
     <option value="East Branch" <?= ($editItem['department'] ?? '') === 'East Branch' ? 'selected' : '' ?>>East Branch</option>
     <option value="Westport Branch" <?= ($editItem['department'] ?? '') === 'Westport Branch' ? 'selected' : '' ?>>Westport Branch</option>
     <option value="Highview Branch" <?= ($editItem['department'] ?? '') === 'Highview Branch' ? 'selected' : '' ?>>Highview Branch</option>
     <option value="Jeffersontown Branch" <?= ($editItem['department'] ?? '') === 'Jeffersontown Branch' ? 'selected' : '' ?>>Jeffersontown Branch</option>
     <option value="Downtown Branch" <?= ($editItem['department'] ?? '') === 'Downtown Branch' ? 'selected' : '' ?>>Downtown Branch</option>
     <option value="Fairdale Branch" <?= ($editItem['department'] ?? '') === 'Fairdale Branch' ? 'selected' : '' ?>>Fairdale Branch</option>
     <option value="Election Center" <?= ($editItem['department'] ?? '') === 'Election Center' ? 'selected' : '' ?>>Election Center</option>
    </select>
   </div>
   <div>
    <label>Job title</label>
    <input type="text" name="jobTitle" value="<?= h($editItem['jobTitle'] ?? '') ?>">
   </div>
   <div>
    <label>Work number</label>
    <input type="tel" name="wNumber" value="<?= h($editItem['wNumber'] ?? '') ?>">
   </div>
   <div>
    <label>Cell number</label>
    <input type="tel" name="cellNumber" value="<?= h($editItem['cellNumber'] ?? '') ?>">
   </div>
  </div>
  <div>
   <label>Notes</label>
   <input type="hidden" name="notes" value="<?= h($editItem['notes'] ?? '') ?>">
   <div class="rt-editor" data-field="notes"></div>
  </div>
  <div class="row">
   <button><?= $editItem !== null ? 'Save' : 'Add' ?></button>
   <?php if ($editItem !== null): ?>
    <a class="btn gray" href="signupAdmin.php<?= $sortQuery !== '' ? '?' . h($sortQuery) : '' ?>">Cancel</a>
   <?php endif; ?>
  </div>
 </form>
</div>

<form method="get" class="card">
 <label for="sort">Arrange by</label>
 <select id="sort" name="sort" onchange="this.form.submit()">
  <?php foreach (SORT_OPTIONS as $value => $label): ?>
   <option value="<?= h($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= h($label) ?></option>
  <?php endforeach; ?>
 </select>
 <noscript><div class="row"><button>Apply</button></div></noscript>
</form>

<?php foreach ($order as $position => $i): $it = $items[$i]; ?>
 <div class="card">
  <strong><?= h(trim(($it['fname'] ?? '') . ' ' . ($it['lname'] ?? ''))) ?></strong>
  <div class="meta">
   <?php if (!empty($it['jobTitle'])): ?><?= h($it['jobTitle']) ?><?php endif; ?>
   <?php if (!empty($it['department'])): ?> &middot; <?= h($it['department']) ?><?php endif; ?>
  </div>
  <div class="meta">
   Work: <?= h(display_phone($it['wNumber'] ?? '')) ?>
   <br>
   Cell: <?= h(display_phone($it['cellNumber'] ?? '')) ?>
  </div>
  <?php if (!empty($it['notes'])): ?>
  <div class="meta" style="margin-top:8px; padding-top:8px; border-top:1px solid #ddd; white-space:pre-wrap;">
   <?= h($it['notes']) ?>
  </div>
  <?php endif; ?>
  <div class="row">
   <a class="btn" href="?edit=<?= $i ?><?= $sortQuery !== '' ? '&amp;' . h($sortQuery) : '' ?>">Edit</a>
   <form method="post" onsubmit="return confirm('Delete this signup?')">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <input type="hidden" name="sort" value="<?= h($sort) ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="index" value="<?= $i ?>">
    <button class="danger">Delete</button>
   </form>
  </div>
 </div>
<?php endforeach; ?>
<?php if (!$items): ?><p>No signups yet.</p><?php endif; ?>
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
