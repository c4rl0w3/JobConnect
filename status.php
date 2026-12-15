<?php
// Public lookup. Shows ONLY a masked name, the status and when it last changed -
// no disability, contact details, job or employer information.
require_once __DIR__ . '/includes/session.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect(BASE_URL . 'index.php');
csrf_check();

// Basic throttle: 10 lookups per 10 minutes per session (slows down name-guessing).
$_SESSION['lookups'] = array_filter($_SESSION['lookups'] ?? [], fn($t) => $t > time() - 600);
$throttled = count($_SESSION['lookups']) >= 10;
$_SESSION['lookups'][] = time();

$fn = trim($_POST['first_name'] ?? ''); $ln = trim($_POST['last_name'] ?? '');
$bd = trim($_POST['birthdate'] ?? '');
$rows = []; $needBirthdate = false;
if (!$throttled && $fn !== '' && $ln !== '') {
    $st = $conn->prepare('SELECT id, first_name, middle_name, last_name, birthdate, status, status_changed_at FROM jobseekers WHERE first_name = ? AND last_name = ?');
    $st->bind_param('ss', $fn, $ln); $st->execute();   // utf8mb4_general_ci => case-insensitive
    $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    if (count($rows) > 1) {                              // same name: require birthdate to tell them apart
        if ($bd === '') { $needBirthdate = true; $rows = []; }
        else $rows = array_values(array_filter($rows, fn($r) => $r['birthdate'] === $bd));
    }
}
$page_title = 'Your status';
require_once __DIR__ . '/includes/header.php';
?>
<h1>Your endorsement status</h1>
<?php if ($throttled): ?>
  <div class="alert alert-warning" role="alert"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><div>Too many searches. Please wait a few minutes and try again.</div></div>
<?php elseif ($needBirthdate): ?>
  <div class="card">
    <p>More than one person has that name. Please add your birthdate so we show the right record.</p>
    <form method="post"><?= csrf_field() ?>
      <input type="hidden" name="first_name" value="<?= clean($fn) ?>"><input type="hidden" name="last_name" value="<?= clean($ln) ?>">
      <div class="form-group"><label for="birthdate">Birthdate</label><input class="form-control" type="date" id="birthdate" name="birthdate" required></div>
      <button class="btn btn-primary" type="submit">Check status</button>
    </form>
  </div>
<?php elseif (!$rows): ?>
  <div class="alert alert-info" role="status"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><div>We couldn't find a record for that name. Check the spelling, or visit the PDAO office to be registered.</div></div>
<?php else: foreach ($rows as $r): [$label, , $icon, $msg] = STATUS_META[$r['status']]; ?>
  <div class="card">
    <p class="muted"><?= clean(mask_name($r)) ?></p>
    <h2 class="mb-0"><?= status_badge($r['status']) ?></h2>
    <p><?= clean($msg) ?></p>
    <p class="hint">Last updated <?= clean(date('M j, Y', strtotime($r['status_changed_at']))) ?></p>
  </div>
<?php endforeach; endif; ?>
<p class="mt-5"><a class="btn btn-outline" href="index.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Search again</a></p>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
