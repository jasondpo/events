<?php
// Upcoming Events JSON editor: create, update, delete entries in upcomingEvents.json.
// Set ADMIN_PASSWORD to require HTTP Basic auth (empty = no auth; only do that locally).
const ADMIN_PASSWORD = '';
const DATA_FILE = __DIR__ . '/../data/upcomingEvents.json';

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

$msg = $err = '';
$fields = ['title', 'date', 'time', 'website', 'location', 'description'];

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

    if ($action === 'create' || $action === 'update') {
        if ($event['title'] === '') {
            $err = 'Title is required.';
        } elseif ($action === 'create') {
            $items[] = $event;
            $msg = 'Event added.';
        } elseif ($idx !== false && isset($items[$idx])) {
            $items[$idx] = $event;
            $msg = 'Event updated.';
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
$editing = isset($_GET['edit']) ? filter_var($_GET['edit'], FILTER_VALIDATE_INT) : false;
$editItem = ($editing !== false && isset($items[$editing])) ? $items[$editing] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Upcoming Events Admin</title>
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
input[type=text],input[type=date],input[type=time],textarea{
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
</style>
</head>
<body>
<header>
 <h2>Upcoming Events Admin</h2>
 <a href="instructionsAdmin.php" style="color:#fff">Event Instructions Admin</a>
</header>
<main>
<?php if ($msg): ?><div class="msg ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg bad"><?= h($err) ?></div><?php endif; ?>

<div class="card">
 <h3 style="margin-top:0"><?= $editItem !== null ? 'Edit event' : 'Add new event' ?></h3>
 <form method="post">
  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
  <input type="hidden" name="action" value="<?= $editItem !== null ? 'update' : 'create' ?>">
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

  <label>Location</label>
  <input type="text" name="location" value="<?= h($editItem['location'] ?? '') ?>">

  <label>Description</label>
  <textarea name="description"><?= h($editItem['description'] ?? '') ?></textarea>

  <label>Website</label>
  <input type="text" name="website" value="<?= h($editItem['website'] ?? '') ?>">

  <div class="row">
   <button><?= $editItem !== null ? 'Save' : 'Add' ?></button>
   <?php if ($editItem !== null): ?>
    <a class="btn gray" href="eventsAdmin.php">Cancel</a>
   <?php endif; ?>
  </div>
 </form>
</div>

<?php foreach ($items as $i => $it): ?>
 <div class="card">
  <strong><?= $i + 1 ?>. <?= h($it['title'] ?? '') ?></strong>
  <div class="meta">
   Date: <?= h(format_event_date($it['date'] ?? '')) ?>
   <br>
   Time: <?= !empty($it['time']) ? h(format_event_time($it['time'])) : '' ?>
   <br>
   Location: <?php if (!empty($it['location'])): ?> <?= h($it['location']) ?><?php endif; ?>
    <br>
   Website: <?php if (!empty($it['website'])): ?> <?= h($it['website']) ?><?php endif; ?>
  </div>
  <?php if (!empty($it['description'])): ?><div class="desc"><?= h($it['description']) ?></div><?php endif; ?>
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
</script>
</body>
</html>
