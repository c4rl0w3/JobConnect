<?php
require_once __DIR__ . '/../includes/session.php';
if (is_logged_in()) redirect(BASE_URL . 'pdao/dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $_SESSION['login_fails'] = array_filter($_SESSION['login_fails'] ?? [], fn($t) => $t > time() - 900);
    if (count($_SESSION['login_fails']) >= 5) {
        $error = 'Too many failed attempts. Please wait 15 minutes.';
    } else {
        $st = $conn->prepare('SELECT id, full_name, password_hash FROM users WHERE username = ?');
        $u = trim($_POST['username'] ?? ''); $st->bind_param('s', $u); $st->execute();
        $row = $st->get_result()->fetch_assoc();
        if ($row && password_verify($_POST['password'] ?? '', $row['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$row['id']; $_SESSION['full_name'] = $row['full_name'];
            unset($_SESSION['login_fails']);
            redirect(BASE_URL . 'pdao/dashboard.php');
        }
        $_SESSION['login_fails'][] = time();
        $error = 'Incorrect username or password.';
    }
}
$page_title = 'Log In';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="auth-wrap">
  <h1>PDAO log in</h1>
  <?php if ($error): ?><div class="alert alert-danger" role="alert"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><div><?= clean($error) ?></div></div><?php endif; ?>
  <form method="post" class="card"><?= csrf_field() ?>
    <div class="form-group"><label for="username">Username</label><input class="form-control" id="username" name="username" required autocomplete="username"></div>
    <div class="form-group"><label for="password">Password</label><input class="form-control" type="password" id="password" name="password" required autocomplete="current-password"></div>
    <button class="btn btn-primary btn-block" type="submit">Log in</button>
  </form>
  <p class="hint mt-3">Job seeker? <a href="<?= BASE_URL ?>index.php">Check your status here</a>.</p>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
