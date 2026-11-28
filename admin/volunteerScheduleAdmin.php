<?php
// Volunteer Schedule JSON editor: create, update, delete entries in volunteerSchedule.json.
// Set ADMIN_PASSWORD to require HTTP Basic auth (empty = no auth; only do that locally).
const ADMIN_PASSWORD = '';
const DATA_FILE = __DIR__ . '/../data/volunteerSchedule.json';
const EVENTS_FILE = __DIR__ . '/../data/upcomingEvents.json';
const SIGNUP_FILE = __DIR__ . '/../data/signup.json';

if (ADMIN_PASSWORD !== '') {
    $pw = $_SERVER['PHP_AUTH_PW'] ?? '';
    if (!hash_equals(ADMIN_PASSWORD, $pw)) {
        header('WWW-Authenticate: Basic realm="Volunteer Schedule Admin"');
        http_response_code(401);
        exit('Authentication required');
    }
}

session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function volunteer_name(array $item) {
    if (isset($item['first name']) || isset($item['last name'])) {
        return trim(($item['first name'] ?? '') . ' ' . ($item['last name'] ?? ''));
    }
    return (string)($item['name'] ?? '');
}

// Displays a stored date as M/D/Y regardless of whether it's ISO (Y-m-d) or
// already month-first (m-d-Y, m/d/Y); leaves unparseable values as-is.
function display_date($date) {
    if ($date === '' || $date === null) {
        return '';
    }
    foreach (['Y-m-d', 'm-d-Y', 'm/d/Y'] as $format) {
        $d = DateTime::createFromFormat($format, $date);
        if ($d && $d->format($format) === $date) {
            return $d->format('m/d/Y');
        }
    }
    return $date;
}

function date_has_passed($date) {
    if ($date === '' || $date === null) {
        return false;
    }
    foreach (['Y-m-d', 'm-d-Y', 'm/d/Y'] as $format) {
        $d = DateTime::createFromFormat('!' . $format, $date);
        if ($d && $d->format($format) === $date) {
            return $d->format('Y-m-d') < (new DateTimeImmutable('today'))->format('Y-m-d');
        }
    }
    return false;
}

// Displays a stored time as standard (12-hour) time with AM/PM, regardless of
// whether it's 24-hour (H:i) or already 12-hour (h:i A); leaves unparseable
// values as-is.
function display_time($time) {
    if ($time === '' || $time === null) {
        return '';
    }
    foreach (['H:i', 'h:i A', 'g:i A'] as $format) {
        $t = DateTime::createFromFormat($format, $time);
        if ($t && $t->format($format) === $time) {
            return $t->format('g:i A');
        }
    }
    return $time;
}

// Displays a stored phone number as (555) 555-5555 when it contains exactly
// 10 digits (ignoring a leading US country code "1"); leaves other values
// (e.g. non-US formats) as-is.
function display_phone($number) {
    if ($number === '' || $number === null) {
        return '';
    }
    $digits = preg_replace('/\D/', '', $number);
    if (strlen($digits) === 11 && $digits[0] === '1') {
        $digits = substr($digits, 1);
    }
    if (strlen($digits) !== 10) {
        return $number;
    }
    return sprintf('(%s) %s-%s', substr($digits, 0, 3), substr($digits, 3, 3), substr($digits, 6));
}

function load_schedule() {
    $raw = @file_get_contents(DATA_FILE);
    $data = json_decode($raw === false ? '[]' : ltrim($raw, "\xEF\xBB\xBF"), true);
    return is_array($data) ? array_values($data) : [];
}

function load_event_titles() {
    $raw = @file_get_contents(EVENTS_FILE);
    $data = json_decode($raw === false ? '[]' : ltrim($raw, "\xEF\xBB\xBF"), true);
    if (!is_array($data)) {
        return [];
    }
    $titles = [];
    foreach ($data as $event) {
        if (!empty($event['title'])) {
            $titles[] = $event['title'];
        }
    }
    return array_values(array_unique($titles));
}

function load_signup_names() {
    $raw = @file_get_contents(SIGNUP_FILE);
    $data = json_decode($raw === false ? '[]' : ltrim($raw, "\xEF\xBB\xBF"), true);
    if (!is_array($data)) {
        return [];
    }
    $people = [];
    foreach ($data as $p) {
        $f = trim($p['fname'] ?? '');
        $l = trim($p['lname'] ?? '');
        if ($f !== '' || $l !== '') {
            $people[] = [
                'fname' => $f,
                'lname' => $l,
                'department' => trim($p['department'] ?? ''),
                'cellNumber' => trim($p['cellNumber'] ?? ''),
            ];
        }
    }
    return $people;
}

function save_schedule(array $items) {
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

$msg = $err = '';
$fields = ['date', 'number', 'department', 'shift', 'post', 'event'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }
    $items = load_schedule();
    $action = $_POST['action'] ?? '';
    $idx = filter_var($_POST['index'] ?? null, FILTER_VALIDATE_INT);

    $entry = [];
    foreach ($fields as $f) {
        $entry[$f] = trim($_POST[$f] ?? '');
    }
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $entry['first name'] = $firstName;
    $entry['last name'] = $lastName;

    if ($action === 'create' || $action === 'update') {
        if ($firstName === '' || $lastName === '') {
            $err = 'First and last name are required.';
        } elseif ($action === 'create') {
            $items[] = $entry;
            $msg = 'Entry added.';
        } elseif ($idx !== false && isset($items[$idx])) {
            $items[$idx] = $entry;
            $msg = 'Entry updated.';
        } else {
            $err = 'Entry not found.';
        }
    } elseif ($action === 'delete') {
        if ($idx !== false && isset($items[$idx])) {
            array_splice($items, $idx, 1);
            $msg = 'Entry deleted.';
        } else {
            $err = 'Entry not found.';
        }
    } elseif ($action === 'move') {
        $to = $idx + (($_POST['dir'] ?? '') === 'up' ? -1 : 1);
        if ($idx !== false && isset($items[$idx], $items[$to])) {
            [$items[$idx], $items[$to]] = [$items[$to], $items[$idx]];
            $msg = 'Entry moved.';
        }
    }

    if ($msg !== '' && !save_schedule($items)) {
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
$items = load_schedule();
$editing = isset($_GET['edit']) ? filter_var($_GET['edit'], FILTER_VALIDATE_INT) : false;
$editItem = ($editing !== false && isset($items[$editing])) ? $items[$editing] : null;
$editNameParts = $editItem !== null && (isset($editItem['first name']) || isset($editItem['last name']))
    ? [$editItem['first name'] ?? '', $editItem['last name'] ?? '']
    : (preg_split('/\s+/', trim($editItem !== null ? volunteer_name($editItem) : ''), 2) ?: []);
$eventTitles = load_event_titles();
$signupNames = load_signup_names();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Volunteer Schedule Admin</title>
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
.card label{
    display:block;
    font-weight:600;
    margin:8px 0 4px;
}
.card input[type=text],
.card input[type=date],
.card input[type=time],
.card select,
.card textarea{
    width:100%;
    box-sizing:border-box;
    padding:8px;
    border:1px solid #bbb;
    border-radius:4px;
    font:inherit;
}
.card input[readonly]{
    background-color:#f0f0f0;
    color:#666;
    pointer-events:none;
    cursor:default;
}
.grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:0 12px;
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
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:12px;
}
.saved-info{
    flex:1}
.event-passed{
    color:#b3261e;
    font-weight:600;
    white-space:nowrap;
}
</style>
</head>
<body class="admin-volunteer-page">
<header>
 <h2>Volunteer Schedule Admin</h2>
</header>
<main>
<?php include '../includes/main-nav-admin.php'; ?> 
<?php if ($msg): ?><div class="msg ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg bad"><?= h($err) ?></div><?php endif; ?>

<div class="card">
 <h3 style="margin-top:0"><?= $editItem !== null ? 'Edit volunteer entry' : 'Add volunteer' ?></h3>
 <form method="post">
  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
  <input type="hidden" name="action" value="<?= $editItem !== null ? 'update' : 'create' ?>">
  <?php if ($editItem !== null): ?>
   <input type="hidden" name="index" value="<?= $editing ?>">
  <?php endif; ?>
  <label>Select a Volunteer</label>
  <select id="signupSelect">
   <option value="">-- Select a person --</option>
   <?php foreach ($signupNames as $p): ?>
    <option data-fname="<?= h($p['fname']) ?>" data-lname="<?= h($p['lname']) ?>" data-department="<?= h($p['department']) ?>" data-cell="<?= h($p['cellNumber']) ?>"><?= h(trim($p['fname'] . ' ' . $p['lname'])) ?></option>
   <?php endforeach; ?>
  </select>
  <div class="grid">
   <div>
    <label>First Name</label>
    <input type="text" name="first_name" value="<?= h($editNameParts[0] ?? '') ?>" readonly>
   </div>
   <div>
    <label>Last Name</label>
    <input type="text" name="last_name" value="<?= h($editNameParts[1] ?? '') ?>" readonly>
   </div>
  </div>
  <div class="grid">
   <div>
    <label>Start Date</label>
    <input type="date" name="date" value="<?= h($editItem['date'] ?? '') ?>">
   </div>
   <div>
    <label><i class="fas fa-star-and-crescent    "></i>Start Time</label>
    <input type="time" name="post" value="<?= h($editItem['post'] ?? '') ?>">
   </div>
  </div>
  <label>Cell Number</label>
  <input type="text" name="number" value="<?= h($editItem['number'] ?? '') ?>" readonly>
  <label>Department</label>
  <input type="text" name="department" value="<?= h($editItem['department'] ?? '') ?>" readonly>
  <label>Shift</label>
  <select name="shift">
   <?php $shiftVal = $editItem['shift'] ?? ''; ?>
   <?php foreach (['First', 'Second', 'Third'] as $opt): ?>
    <option value="<?= h($opt) ?>" <?= strcasecmp($shiftVal, $opt) === 0 ? 'selected' : '' ?>><?= h($opt) ?></option>
   <?php endforeach; ?>
  </select>
  <label>Event</label>
  <?php $eventVal = $editItem['event'] ?? ''; ?>
  <select name="event">
   <option value="">-- Select an event --</option>
   <?php foreach ($eventTitles as $title): ?>
    <option value="<?= h($title) ?>" <?= $eventVal === $title ? 'selected' : '' ?>><?= h($title) ?></option>
   <?php endforeach; ?>
   <?php if ($eventVal !== '' && !in_array($eventVal, $eventTitles, true)): ?>
    <option value="<?= h($eventVal) ?>" selected><?= h($eventVal) ?></option>
   <?php endif; ?>
  </select>
  <div class="row">
   <button><?= $editItem !== null ? 'Save' : 'Add' ?></button>
   <?php if ($editItem !== null): ?>
    <a class="btn gray" href="volunteerScheduleAdmin.php">Cancel</a>
   <?php endif; ?>
  </div>
 </form>
</div>

<?php foreach ($items as $i => $it): ?>
 <div class="card">
  <strong><?= $i + 1 ?>. <?= h(volunteer_name($it)) ?></strong>
  <div class="meta">
   <span class="saved-info">
    <?= h(display_date($it['date'] ?? '')) ?><?= !empty($it['post']) ? ' at ' . h(display_time($it['post'])) : '' ?>
    <?php if (!empty($it['department'])): ?> &middot; <?= h($it['department']) ?><?php endif; ?>
    <?php if (!empty($it['shift'])): ?> &middot; Shift: <?= h($it['shift']) ?><?php endif; ?>
    <?php if (!empty($it['event'])): ?> &middot; <?= h($it['event']) ?><?php endif; ?>
    <?php if (!empty($it['number'])): ?> &middot; <?= h(display_phone($it['number'])) ?><?php endif; ?>
   </span>
   <?php if (date_has_passed($it['date'] ?? '')): ?><span class="event-passed">Event has passed</span><?php endif; ?>
  </div>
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
   <form method="post" onsubmit="return confirm('Delete this entry?')">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="index" value="<?= $i ?>">
    <button class="danger">Delete</button>
   </form>
  </div>
 </div>
<?php endforeach; ?>
<?php if (!$items): ?><p>No entries yet.</p><?php endif; ?>
</main>
<script>
document.getElementById('signupSelect').addEventListener('change', function () {
 var o = this.selectedOptions[0];
 if (!o) return;
 document.querySelector('[name=first_name]').value = o.dataset.fname || '';
 document.querySelector('[name=last_name]').value = o.dataset.lname || '';
 document.querySelector('[name=department]').value = o.dataset.department || '';
 document.querySelector('[name=number]').value = o.dataset.cell || '';
});
</script>
</body>
</html>
