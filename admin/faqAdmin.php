
<?php
// FAQ JSON editor: create, update, delete entries in each whitelisted file.
// Set ADMIN_PASSWORD to require HTTP Basic auth (empty = no auth; only do that locally).
const ADMIN_PASSWORD = '';
const FILES = [
    '../data/electionsfaq' => 'Elections FAQ',
    '../data/mvfaq'        => 'Motor Vehicle FAQ',
    '../data/legalRecordsfaq' => 'Legal Records FAQ',
    '../data/otherfaq'     => 'Other FAQ',
];

if (ADMIN_PASSWORD !== '') {
    $pw = $_SERVER['PHP_AUTH_PW'] ?? '';
    if (!hash_equals(ADMIN_PASSWORD, $pw)) {
        header('WWW-Authenticate: Basic realm="FAQ Admin"');
        http_response_code(401);
        exit('Authentication required');
    }
}

session_start();
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Answers are stored as HTML by the rich text editor; the list shows a plain-text preview.
function answer_preview($html) {
    $text = preg_replace('/<\/(p|li|h[1-6]|blockquote)>|<br\s*\/?>/i', "\n", (string)$html);
    return trim(html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8'));
}

function path_for($key) { return __DIR__ . '/' . $key . '.json'; }

function load_items($key) {
    $raw = @file_get_contents(path_for($key));
    $data = json_decode($raw === false ? '[]' : ltrim($raw, "\xEF\xBB\xBF"), true);
    return is_array($data) ? array_values($data) : [];
}

function save_items($key, array $items) {
    $path = path_for($key);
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

$key = $_GET['file'] ?? array_key_first(FILES);
if (!isset(FILES[$key])) {
    $key = array_key_first(FILES);
}
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }
    $pkey = $_POST['file'] ?? '';
    if (!isset(FILES[$pkey])) {
        http_response_code(400);
        exit('Unknown file');
    }
    $key = $pkey;
    $items = load_items($key);
    $action = $_POST['action'] ?? '';
    $idx = filter_var($_POST['index'] ?? null, FILTER_VALIDATE_INT);
    $q = trim($_POST['question'] ?? '');
    $a = trim($_POST['answer'] ?? '');
    if ($a === '<p><br></p>') {
        $a = '';
    }

    if ($action === 'create' || $action === 'update') {
        if ($q === '') {
            $err = 'Question is required.';
        } elseif ($action === 'create') {
            $items[] = ['question' => $q, 'answer' => $a];
            $msg = 'Entry added.';
        } elseif ($idx !== false && isset($items[$idx])) {
            $items[$idx] = ['question' => $q, 'answer' => $a];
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

    if ($msg !== '' && !save_items($key, $items)) {
        $msg = '';
        $err = 'Could not write file (check permissions).';
    }
    if ($err === '') {
        $_SESSION['flash'] = $msg;
        header('Location: ?file=' . urlencode($key));
        exit;
    }
}

if (!empty($_SESSION['flash'])) {
    $msg = $_SESSION['flash'];
    unset($_SESSION['flash']);
}
$items = load_items($key);
$editing = isset($_GET['edit']) ? filter_var($_GET['edit'], FILTER_VALIDATE_INT) : false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>FAQ Admin</title>
<link rel="stylesheet" type="text/css" href="../assets/style/color.css">
<link rel="stylesheet" type="text/css" href="../assets/style/faqAdmin.css"> 
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
</head>
<body class="admin-faq-page">
 <?php include '../includes/main-nav-admin.php'; ?>
<header>
 <h2 style="margin:0 0 8px">FAQ Admin</h2>
 <nav>
 <?php foreach (FILES as $k => $label): ?>
  <a href="?file=<?= h($k) ?>" class="<?= $k === $key ? 'active' : '' ?>"><?= h($label) ?> (<?= count(load_items($k)) ?>)</a>
 <?php endforeach; ?>
 </nav>
</header>
<main>
<?php if ($msg): ?><div class="msg ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg bad"><?= h($err) ?></div><?php endif; ?>

<div class="card">
 <h3 style="margin-top:0">Add entry to <?= h(FILES[$key]) ?></h3>
 <form method="post">
  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
  <input type="hidden" name="file" value="<?= h($key) ?>">
  <input type="hidden" name="action" value="create">
  <label>Question</label><input type="text" name="question" required>
  <label>Answer</label>
  <input type="hidden" name="answer">
  <div class="rt-editor"></div>
  <div class="row"><button>Add</button></div>
 </form>
</div>

<?php foreach ($items as $i => $it): ?>
 <div class="card">
 <?php if ($editing === $i): ?>
  <form method="post">
   <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
   <input type="hidden" name="file" value="<?= h($key) ?>">
   <input type="hidden" name="action" value="update">
   <input type="hidden" name="index" value="<?= $i ?>">
   <label>Question</label><input type="text" name="question" value="<?= h($it['question'] ?? '') ?>" required>
   <label>Answer</label>
   <input type="hidden" name="answer" value="<?= h($it['answer'] ?? '') ?>">
   <div class="rt-editor"></div>
   <div class="row"><button>Save</button><a class="btn gray" href="?file=<?= h($key) ?>">Cancel</a></div>
  </form>
 <?php else: ?>
  <strong><?= $i + 1 ?>. <?= h($it['question'] ?? '') ?></strong>
  <div class="ans"><?= h(answer_preview($it['answer'] ?? '')) ?></div>
  <div class="row">
   <a class="btn" href="?file=<?= h($key) ?>&edit=<?= $i ?>">Edit</a>
   <?php foreach (['up' => '↑', 'down' => '↓'] as $dir => $sym): ?>
   <form method="post">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <input type="hidden" name="file" value="<?= h($key) ?>">
    <input type="hidden" name="action" value="move">
    <input type="hidden" name="dir" value="<?= $dir ?>">
    <input type="hidden" name="index" value="<?= $i ?>">
    <button class="gray"><?= $sym ?></button>
   </form>
   <?php endforeach; ?>
   <form method="post" onsubmit="return confirm('Delete this entry?')">
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <input type="hidden" name="file" value="<?= h($key) ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="index" value="<?= $i ?>">
    <button class="danger">Delete</button>
   </form>
  </div>
 <?php endif; ?>
 </div>
<?php endforeach; ?>
<?php if (!$items): ?><p>No entries yet.</p><?php endif; ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script>
// Each form pairs a hidden "answer" input with an editor; the input carries the HTML to and from the server.
document.querySelectorAll('.rt-editor').forEach(el => {
    const form = el.closest('form');
    const input = form.querySelector('input[name="answer"]');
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
        // Older entries are plain text with newlines, not HTML.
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
