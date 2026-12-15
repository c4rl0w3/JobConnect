<?php
require_once __DIR__ . '/../includes/session.php';
require_login();

// Outcome of an endorsement: the company hired the person, or did not.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = $_POST['action'] ?? ''; $mid = (int)($_POST['match_id'] ?? 0);
    if (in_array($act, ['success', 'declined'], true) && $mid) {
        $st = $conn->prepare("UPDATE matches SET status=?, resolved_at=NOW() WHERE id=? AND status='pending'"); $st->bind_param('si', $act, $mid); $st->execute();
        if ($st->affected_rows) {
            $q = $conn->prepare('SELECT m.jobseeker_id, m.job_id, js.first_name, js.last_name, j.title, j.company FROM matches m JOIN jobseekers js ON js.id=m.jobseeker_id JOIN jobs j ON j.id=m.job_id WHERE m.id=?');
            $q->bind_param('i', $mid); $q->execute(); $m = $q->get_result()->fetch_assoc();
            sync_jobseeker_status((int)$m['jobseeker_id']); sync_job_status((int)$m['job_id']);
            $ok = $act === 'success';
            log_activity($ok ? 'fa-circle-check' : 'fa-rotate-left', "{$m['first_name']} {$m['last_name']} / {$m['company']} ({$m['title']}): " . ($ok ? 'hired (Hired)' : 'not hired, back to Standby'));
            flash('success', $ok ? 'Marked as Hired.' : 'Marked as Not hired. The job seeker is back on Standby.');
        }
    }
    redirect('endorsements.php');
}

$new = (int)($_GET['new'] ?? 0);
$base = "SELECT m.id, m.status, m.score, m.note, m.matched_at, m.resolved_at, js.first_name, js.last_name, j.title, j.company, u.full_name staff
         FROM matches m JOIN jobseekers js ON js.id=m.jobseeker_id JOIN jobs j ON j.id=m.job_id LEFT JOIN users u ON u.id=m.matched_by";
$waiting = $conn->query($base . " WHERE m.status='pending' ORDER BY m.matched_at DESC")->fetch_all(MYSQLI_ASSOC);
$history = $conn->query($base . " WHERE m.status<>'pending' ORDER BY m.resolved_at DESC, m.id DESC LIMIT 50")->fetch_all(MYSQLI_ASSOC);

$page_title = 'Endorsements';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="flex-between"><h1><i class="fa-solid fa-file-signature" aria-hidden="true"></i> Endorsements</h1><a class="btn btn-primary" href="match.php"><i class="fa-solid fa-handshake" aria-hidden="true"></i> Find more matches</a></div>
<p class="muted lead-note">PDAO endorses; the company decides. Record the company's answer here once you hear back.</p>

<?php if ($new): ?>
<div class="alert alert-info" role="status"><i class="fa-solid fa-print" aria-hidden="true"></i><div><strong>Next step:</strong> give the company the endorsement letter. <a href="endorsement_letter.php?id=<?= $new ?>" target="_blank" rel="noopener">Open and print the letter</a>.</div></div>
<?php endif; ?>

<section class="card" aria-labelledby="wait-title">
  <h3 id="wait-title" class="section-caps">Awaiting company decision <span class="badge badge-warning"><?= count($waiting) ?></span></h3>
  <table><thead><tr><th>Job seeker</th><th>Endorsed to</th><th>Fit</th><th>Since</th><th>Company's answer</th></tr></thead><tbody>
  <?php foreach ($waiting as $p): ?>
    <tr><td data-label="Job seeker"><?= clean($p['first_name'] . ' ' . $p['last_name']) ?><?php if ($p['note']): ?><br><span class="muted">Note: <?= clean($p['note']) ?></span><?php endif; ?></td>
    <td data-label="Endorsed to"><?= clean($p['company']) ?><br><span class="muted"><?= clean($p['title']) ?></span></td>
    <td data-label="Fit"><?php if ($p['score'] !== null): ?><span class="fit fit-<?= match_level((int)$p['score']) ?>"><?= (int)$p['score'] ?>%</span><?php else: ?><span class="muted">n/a</span><?php endif; ?></td>
    <td data-label="Since"><?= clean(time_ago($p['matched_at'])) ?></td>
    <td class="flex gap-2">
      <a class="btn btn-outline btn-sm" href="endorsement_letter.php?id=<?= (int)$p['id'] ?>" target="_blank" rel="noopener"><i class="fa-solid fa-print" aria-hidden="true"></i> Letter</a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="match_id" value="<?= (int)$p['id'] ?>"><button class="btn btn-primary btn-sm" name="action" value="success"><i class="fa-solid fa-check" aria-hidden="true"></i> Hired</button></form>
      <form method="post" onsubmit="return confirm('The company did not hire this person. Return them to Standby?');"><?= csrf_field() ?><input type="hidden" name="match_id" value="<?= (int)$p['id'] ?>"><button class="btn btn-outline btn-sm" name="action" value="declined">Not hired</button></form>
    </td></tr>
  <?php endforeach; if (!$waiting): ?><tr><td colspan="5" class="muted">No endorsement is waiting on a company right now.</td></tr><?php endif; ?>
  </tbody></table>
</section>

<section class="card" aria-labelledby="hist-title">
  <h3 id="hist-title" class="section-caps">History <span class="badge badge-info"><?= count($history) ?></span></h3>
  <table><thead><tr><th>Job seeker</th><th>Endorsed to</th><th>Fit</th><th>Outcome</th><th>Decided</th></tr></thead><tbody>
  <?php foreach ($history as $p): $hired = $p['status'] === 'success'; ?>
    <tr><td data-label="Job seeker"><?= clean($p['first_name'] . ' ' . $p['last_name']) ?></td>
    <td data-label="Endorsed to"><?= clean($p['company']) ?><br><span class="muted"><?= clean($p['title']) ?></span></td>
    <td data-label="Fit"><?= $p['score'] !== null ? '<span class="fit fit-' . match_level((int)$p['score']) . '">' . (int)$p['score'] . '%</span>' : '<span class="muted">n/a</span>' ?></td>
    <td data-label="Outcome"><span class="badge <?= $hired ? 'badge-success' : 'badge-info' ?>"><i class="fa-solid <?= $hired ? 'fa-circle-check' : 'fa-rotate-left' ?>" aria-hidden="true"></i> <?= clean(MATCH_OUTCOME[$p['status']] ?? $p['status']) ?></span></td>
    <td data-label="Decided"><?= $p['resolved_at'] ? clean(time_ago($p['resolved_at'])) : '' ?></td></tr>
  <?php endforeach; if (!$history): ?><tr><td colspan="5" class="muted">Nothing decided yet.</td></tr><?php endif; ?>
  </tbody></table>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
