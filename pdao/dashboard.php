<?php
require_once __DIR__ . '/../includes/session.php';
require_login();

$counts = ['standby' => 0, 'pending' => 0, 'success' => 0];
foreach ($conn->query('SELECT status, COUNT(*) c FROM jobseekers GROUP BY status') as $r) $counts[$r['status']] = (int)$r['c'];
$openJobs = (int)$conn->query("SELECT COUNT(*) c FROM jobs WHERE status='open'")->fetch_assoc()['c'];
$matchable = standby_match_count();
$awaiting = endorsed_count();
$recent = $conn->query('SELECT icon, message, created_at FROM activity_log ORDER BY created_at DESC, id DESC LIMIT 10')->fetch_all(MYSQLI_ASSOC);

$page_title = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="dash-hero">
  <div><h1>Welcome back, <?= clean(explode(' ', $_SESSION['full_name'])[0]) ?></h1><p class="muted">Pagadian City PDAO &middot; <?= date('l, F j') ?></p></div>
  <a class="btn btn-primary" href="match.php"><i class="fa-solid fa-handshake" aria-hidden="true"></i> Start matching</a>
</div>

<?php if ($matchable > 0): ?>
<a href="match.php" class="alert alert-warning">
  <i class="fa-solid fa-bell" aria-hidden="true"></i>
  <div><strong><?= $matchable ?> Standby PWD<?= $matchable === 1 ? ' has' : 's have' ?> a pending match.</strong> Review who fits which job and endorse them.</div>
</a>
<?php endif; ?>

<div class="grid grid-4">
  <?php foreach (['standby', 'pending', 'success'] as $s): [$label, , $icon] = STATUS_META[$s]; ?>
  <a href="jobseekers.php?status=<?= $s ?>" class="stat-card s-<?= $s ?>">
    <span class="stat-ico"><i class="fa-solid <?= $icon ?>" aria-hidden="true"></i></span>
    <div class="stat-num" data-count="<?= $counts[$s] ?>"><?= $counts[$s] ?></div>
    <div class="stat-label"><?= $label ?></div>
  </a>
  <?php endforeach; ?>
  <a href="jobs.php?status=open" class="stat-card s-jobs">
    <span class="stat-ico"><i class="fa-solid fa-briefcase" aria-hidden="true"></i></span>
    <div class="stat-num" data-count="<?= $openJobs ?>"><?= $openJobs ?></div>
    <div class="stat-label">Open jobs</div>
  </a>
</div>

<div class="dash-cols mt-5">
  <div class="card">
    <h3><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Recent activity</h3>
    <?php if (!$recent): ?><p class="muted">No activity yet. Add a job seeker or a job to get started.</p><?php endif; ?>
    <?php foreach ($recent as $a): ?>
      <div class="activity-row">
        <span class="activity-icon"><i class="fa-solid <?= clean($a['icon']) ?>" aria-hidden="true"></i></span>
        <span class="activity-body"><?= clean($a['message']) ?></span>
        <span class="activity-time muted"><?= clean(time_ago($a['created_at'])) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <h3><i class="fa-solid fa-bolt" aria-hidden="true"></i> Quick actions</h3>
    <div class="quick">
      <a class="btn" href="jobseekers.php?new=1"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Add job seeker</a>
      <a class="btn" href="jobs.php?new=1"><i class="fa-solid fa-briefcase" aria-hidden="true"></i> Add job</a>
      <a class="btn" href="match.php"><i class="fa-solid fa-handshake" aria-hidden="true"></i> Match &amp; endorse</a>
      <a class="btn" href="endorsements.php"><i class="fa-solid fa-file-signature" aria-hidden="true"></i> Endorsements<?= $awaiting ? ' (' . $awaiting . ' awaiting)' : '' ?></a>
    </div>
  </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
