<?php
// ONE-TIME: creates the first PDAO account, only while the users table is empty.
// DELETE THIS FILE from the server right after use.
require_once __DIR__ . '/includes/session.php';
if ((int)$conn->query('SELECT COUNT(*) c FROM users')->fetch_assoc()['c'] > 0) { http_response_code(403); die('Setup already done. Delete setup.php.'); }
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['full_name'] ?? ''); $user = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? '';
    if ($name === '' || $user === '' || strlen($pw) < 10) $msg = 'Fill every field. Password must be at least 10 characters.';
    else {
        $h = password_hash($pw, PASSWORD_DEFAULT);
        $st = $conn->prepare('INSERT INTO users (full_name, username, password_hash) VALUES (?,?,?)');
        $st->bind_param('sss', $name, $user, $h); $st->execute();
        flash('success', 'PDAO account created. Now delete setup.php and log in.');
        redirect(BASE_URL . 'auth/login.php');
    }
}
$page_title = 'Setup'; require_once __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap"><h1>Create the first PDAO account</h1>
<?php if ($msg): ?><div class="alert alert-danger" role="alert"><div><?= clean($msg) ?></div></div><?php endif; ?>
<form method="post" class="card"><?= csrf_field() ?>
  <div class="form-group"><label for="full_name">Full name</label><input class="form-control" id="full_name" name="full_name" required></div>
  <div class="form-group"><label for="username">Username</label><input class="form-control" id="username" name="username" required></div>
  <div class="form-group"><label for="password">Password (10+ characters)</label><input class="form-control" type="password" id="password" name="password" required minlength="10"></div>
  <button class="btn btn-primary btn-block" type="submit">Create account</button>
</form></div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
