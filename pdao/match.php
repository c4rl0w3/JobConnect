<?php
require_once __DIR__ . '/../includes/session.php';
if (isset($_GET['ajax']) && !is_logged_in()) { http_response_code(401); header('Content-Type: application/json'); die('{"error":"login"}'); }
require_login();

function json_out($d) { header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store'); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function job_json(array $m): array {
    $j = $m['job'];
    return ['id' => $j['id'], 'title' => $j['title'], 'company' => $j['company'], 'location' => $j['location'], 'score' => $m['score'], 'level' => $m['level'],
        'level_label' => MATCH_LEVEL_LABEL[$m['level']], 'disability_ok' => $m['disability_ok'], 'tried' => $m['tried'] ?? false, 'chips' => $m['chips'], 'gaps' => $m['gaps'],
        'km' => $m['km'] === null ? null : distance_label($m['km']), 'job_geo' => $j['geo'], 'criteria' => $m['criteria']];
}

// ---------------------------------------------------------------- AJAX (read-only)
if (($_GET['ajax'] ?? '') === 'seekers') {
    $q = trim($_GET['q'] ?? '');
    $sql = "SELECT id, first_name, middle_name, last_name, disability_type, preferred_category, status FROM jobseekers";
    if ($q !== '') {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $st = $conn->prepare($sql . " WHERE CONCAT_WS(' ', first_name, middle_name, last_name) LIKE ? OR CONCAT(last_name, ' ', first_name) LIKE ? ORDER BY (status='standby') DESC, last_name, first_name LIMIT 8");
        $st->bind_param('ss', $like, $like);
    } else {
        $st = $conn->prepare($sql . " WHERE status='standby' ORDER BY last_name, first_name LIMIT 8");
    }
    $st->execute();
    json_out(array_map(fn($r) => ['id' => (int)$r['id'], 'name' => full_name($r), 'disability' => DISABILITIES[$r['disability_type']] ?? $r['disability_type'],
        'prefers' => $r['preferred_category'], 'status' => $r['status'], 'status_label' => STATUS_META[$r['status']][0]], $st->get_result()->fetch_all(MYSQLI_ASSOC)));
}
if (($_GET['ajax'] ?? '') === 'jobs') {
    $st = $conn->prepare('SELECT * FROM jobseekers WHERE id=?'); $id = (int)($_GET['js'] ?? 0); $st->bind_param('i', $id); $st->execute();
    $row = $st->get_result()->fetch_assoc();
    if (!$row) json_out(['error' => 'notfound']);
    $rank = match_rank_for($row);
    json_out(['seeker' => ['id' => $rank['seeker']['id'], 'name' => $rank['seeker']['name'], 'status' => $row['status'], 'geo' => $rank['seeker']['geo'],
                'disability' => DISABILITIES[$row['disability_type']] ?? $row['disability_type']],
        'recommended' => array_map('job_json', $rank['recommended']), 'others' => array_map('job_json', $rank['others'])]);
}

// ---------------------------------------------------------------- POST: endorse
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $js = (int)($_POST['jobseeker_id'] ?? 0); $job = (int)($_POST['job_id'] ?? 0);
    $note = trim($_POST['note'] ?? ''); $note = $note === '' ? null : mb_substr($note, 0, 500);
    $st = $conn->prepare("SELECT * FROM jobseekers WHERE id=? AND status='standby'"); $st->bind_param('i', $js); $st->execute();
    $seeker = $st->get_result()->fetch_assoc();
    $st = $conn->prepare("SELECT * FROM jobs WHERE id=? AND status='open'"); $st->bind_param('i', $job); $st->execute();
    $jobRow = $st->get_result()->fetch_assoc();
    $dup = $conn->prepare('SELECT 1 FROM matches WHERE jobseeker_id=? AND job_id=?'); $dup->bind_param('ii', $js, $job); $dup->execute();

    if (!$seeker || !$jobRow) flash('error', 'That job seeker is no longer on Standby or the job is no longer open.');
    elseif ($dup->get_result()->num_rows) flash('error', 'This job seeker was already endorsed to that job.');
    else {
        $fit = match_score(match_prepare_seeker($seeker), match_prepare_job($jobRow));   // recomputed here, never trusted from the browser
        if (!$fit['disability_ok'] && empty($_POST['override'])) flash('error', 'That job does not list this disability type. Tick the confirmation box if you have checked with the company.');
        else {
            $uid = $_SESSION['user_id']; $score = $fit['score'];
            $ins = $conn->prepare('INSERT INTO matches (jobseeker_id, job_id, matched_by, score, note) VALUES (?,?,?,?,?)');
            $ins->bind_param('iiiis', $js, $job, $uid, $score, $note); $ins->execute();
            $mid = $conn->insert_id;
            sync_jobseeker_status($js);
            log_activity('fa-file-signature', "Endorsed {$seeker['first_name']} {$seeker['last_name']} to {$jobRow['company']} for {$jobRow['title']} ({$score}% fit)");
            flash('success', "Endorsement recorded. {$seeker['first_name']} is now Endorsed. Track the company's decision under Endorsements.");
            redirect('endorsements.php?new=' . $mid);
        }
    }
    redirect('match.php' . ($js ? '?js=' . $js : ''));
}

$pending = match_pending();
$totalPairs = array_sum(array_map(fn($p) => count($p['matches']), $pending));
$pre = (int)($_GET['js'] ?? 0);
$page_title = 'Matching';
require_once __DIR__ . '/../includes/header.php';
?>
<h1><i class="fa-solid fa-handshake" aria-hidden="true"></i> Matching</h1>
<p class="muted lead-note">PDAO <strong>endorses</strong> a job seeker to a company, vouching that they are qualified. The company still decides whether to hire.</p>

<section class="card" aria-labelledby="pm-title">
  <h3 id="pm-title" class="section-caps">Pending match <span class="badge badge-info"><?= count($pending) ?> job seeker<?= count($pending) === 1 ? '' : 's' ?> &middot; <?= $totalPairs ?> match<?= $totalPairs === 1 ? '' : 'es' ?></span></h3>
  <p class="hint">Standby job seekers who currently fit an open job: the job accepts their disability type, and the combined fit of preferred category, skills, certificates and distance is at least <?= MATCH_MIN_SCORE ?>%. Nobody is endorsed until you press <strong>Endorse</strong>.</p>

  <?php if (!$pending): ?>
    <p class="muted">No job seeker and job match right now. Add jobs with their required skills and certificates, or complete a job seeker's skills, certificates and address, then check again.</p>
  <?php else: ?>
  <div class="pm-filter"><label class="sr-only" for="pm-q">Filter pending matches by name</label><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input class="form-control" id="pm-q" type="search" placeholder="Filter this list by name" autocomplete="off"></div>
  <div class="pm-list" id="pm-list">
  <?php foreach ($pending as $p): $s = $p['seeker']; $shown = array_slice($p['matches'], 0, 3); $more = count($p['matches']) - count($shown); ?>
    <article class="pm-person" data-name="<?= clean(mb_strtolower($s['name'])) ?>">
      <header class="pm-head">
        <div><strong><?= clean($s['name']) ?></strong><br><span class="muted"><?= clean(DISABILITIES[$s['disability']] ?? $s['disability']) ?> &middot; prefers <?= clean($s['category']) ?></span></div>
        <a class="btn btn-outline btn-sm" href="?js=<?= (int)$s['id'] ?>#endorse"><?= $more > 0 ? 'See all ' . count($p['matches']) . ' jobs' : 'Open in form' ?></a>
      </header>
      <ul class="pm-jobs">
      <?php foreach ($shown as $m): $j = $m['job']; ?>
        <li class="pm-job">
          <div class="pm-job-main">
            <span class="fit fit-<?= $m['level'] ?>" title="<?= clean(MATCH_LEVEL_LABEL[$m['level']]) ?>"><?= (int)$m['score'] ?>%</span>
            <div class="pm-job-text"><strong><?= clean($j['title']) ?></strong> <span class="muted">at <?= clean($j['company']) ?></span>
              <?php if ($j['location']): ?><br><span class="muted"><?= render_address_with_photo($j['location'], null, '', $j['geo'][0] ?? null, $j['geo'][1] ?? null) ?></span><?php endif; ?>
              <div class="chips"><?php foreach ($m['chips'] as [$label, $state, $detail]): ?><span class="chip chip-<?= $state ?>" title="<?= clean($detail) ?>"><?= clean($label) ?></span><?php endforeach; ?></div>
            </div>
          </div>
          <form method="post" class="pm-act"><?= csrf_field() ?><input type="hidden" name="jobseeker_id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="job_id" value="<?= (int)$j['id'] ?>">
            <button class="btn btn-primary btn-sm" type="submit"><i class="fa-solid fa-file-signature" aria-hidden="true"></i> Endorse<span class="sr-only"> <?= clean($s['name']) ?> to <?= clean($j['company']) ?></span></button></form>
        </li>
      <?php endforeach; ?>
      </ul>
      <?php if ($more > 0): ?><p class="muted pm-more">+ <?= $more ?> more fitting job<?= $more === 1 ? '' : 's' ?></p><?php endif; ?>
    </article>
  <?php endforeach; ?>
  </div>
  <p class="muted" id="pm-none" hidden>No pending match for that name.</p>
  <?php endif; ?>
</section>

<section class="card" id="endorse" aria-labelledby="en-title" data-endpoint="match.php" data-preselect="<?= $pre ?>" data-maps-key="<?= clean(GOOGLE_MAPS_API_KEY) ?>">
  <h3 id="en-title" class="section-caps">Endorse a job seeker</h3>
  <noscript><p class="alert alert-warning">This form needs JavaScript. You can still endorse from the Pending match list above.</p></noscript>
  <form method="post" id="endorse-form"><?= csrf_field() ?>
    <input type="hidden" name="jobseeker_id" id="js_id" value="">
    <div class="form-group combo">
      <label for="js_search">1. Job seeker</label>
      <div class="search-field"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input class="form-control" id="js_search" type="search" placeholder="Search by first, middle or last name" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="js_list" aria-autocomplete="list">
      </div>
      <ul class="combo-list" id="js_list" role="listbox" aria-label="Matching job seekers" hidden></ul>
      <div class="chosen" id="js_chosen" hidden><span id="js_chosen_text"></span> <button type="button" class="btn btn-outline btn-sm" id="js_change">Change</button></div>
      <p class="hint">Only Standby job seekers can be endorsed.</p>
    </div>
    <div class="form-group">
      <label for="job_id">2. Job</label>
      <select class="form-control" id="job_id" name="job_id" required disabled><option value="">Search for a job seeker first</option></select>
      <p class="hint" id="job_hint" aria-live="polite">Jobs that fit the person are listed first under their name, followed by every other open job.</p>
    </div>
    <div class="fit-panel" id="fit" hidden aria-live="polite"></div>
    <div class="form-group">
      <label for="note">3. Note to the company <span class="muted">(optional)</span></label>
      <textarea class="form-control" id="note" name="note" rows="3" maxlength="500" placeholder="Anything the company should know, such as helpful workplace adjustments."></textarea>
    </div>
    <button class="btn btn-primary" type="submit" id="endorse_btn" disabled><i class="fa-solid fa-file-signature" aria-hidden="true"></i> Endorse to company</button>
  </form>
</section>
<script src="<?= BASE_URL ?>assets/js/match.js?v=<?= @filemtime(__DIR__ . '/../assets/js/match.js') ?: time() ?>" defer></script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
