<?php
require_once __DIR__ . '/../includes/session.php';
require_login();
$id = (int)($_GET['edit'] ?? 0); $adding = isset($_GET['new']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if (isset($_POST['set_status'])) {                       // close / reopen
        $to = $_POST['set_status'] === 'closed' ? 'closed' : 'open';
        $st = $conn->prepare('UPDATE jobs SET status=? WHERE id=?'); $st->bind_param('si', $to, $id); $st->execute();
        if ($to === 'open') sync_job_status($id);
        log_activity('fa-briefcase', 'Job #' . $id . ' ' . ($to === 'open' ? 'reopened' : 'closed'));
        flash('success', 'Job ' . ($to === 'open' ? 'reopened.' : 'closed.')); redirect('jobs.php');
    }
    $title = trim($_POST['title'] ?? ''); $co = trim($_POST['company'] ?? ''); $cat = $_POST['category'] ?? '';
    $loc = trim($_POST['location'] ?? '') ?: null; $desc = trim($_POST['description'] ?? '') ?: null; $req = trim($_POST['requirements'] ?? '') ?: null;
    $vac = max(1, (int)($_POST['vacancies'] ?? 1));
    $rskills = implode(', ', tag_list($_POST['required_skills'] ?? '')) ?: null;
    $rcerts  = implode(', ', tag_list($_POST['required_certifications'] ?? '')) ?: null;
    $geo = geo_string($_POST['loc_lat'] ?? null, $_POST['loc_lng'] ?? null);
    $lat = $geo ? (float)explode(',', $geo)[0] : null; $lng = $geo ? (float)explode(',', $geo)[1] : null;
    $acc = array_values(array_intersect(array_keys(DISABILITIES), (array)($_POST['accepted'] ?? [])));
    $accepted = (!empty($_POST['any']) || !$acc) ? 'any' : implode(',', $acc);
    if ($title === '' || $co === '' || !in_array($cat, CATEGORIES, true)) { flash('error', 'Title, company and category are required.'); redirect($_SERVER['REQUEST_URI']); }
    if ($id) {
        $st = $conn->prepare('UPDATE jobs SET title=?,company=?,category=?,location=?,latitude=?,longitude=?,description=?,requirements=?,required_skills=?,required_certifications=?,accepted_disabilities=?,vacancies=? WHERE id=?');
        $st->bind_param('ssssddsssssii', $title, $co, $cat, $loc, $lat, $lng, $desc, $req, $rskills, $rcerts, $accepted, $vac, $id); $st->execute();
        sync_job_status($id); log_activity('fa-pen', "Updated job: $title at $co");
    } else {
        $uid = $_SESSION['user_id'];
        $st = $conn->prepare('INSERT INTO jobs (title,company,category,location,latitude,longitude,description,requirements,required_skills,required_certifications,accepted_disabilities,vacancies,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $st->bind_param('ssssddsssssii', $title, $co, $cat, $loc, $lat, $lng, $desc, $req, $rskills, $rcerts, $accepted, $vac, $uid); $st->execute();
        log_activity('fa-briefcase', "Posted job: $title at $co");
    }
    flash('success', 'Job saved.'); redirect('jobs.php');
}

$page_title = 'Jobs';
if ($adding || $id) { $needs_maps = true; $needs_tags = true; }
require_once __DIR__ . '/../includes/header.php';
if ($adding || $id):
    $r = ['title'=>'','company'=>'','category'=>'','location'=>'','latitude'=>'','longitude'=>'','description'=>'','requirements'=>'','required_skills'=>'','required_certifications'=>'','accepted_disabilities'=>'any','vacancies'=>1];
    if ($id) { $st = $conn->prepare('SELECT * FROM jobs WHERE id=?'); $st->bind_param('i', $id); $st->execute(); $r = $st->get_result()->fetch_assoc() ?: redirect('jobs.php'); }
    $sel = $r['accepted_disabilities'] === 'any' ? [] : explode(',', $r['accepted_disabilities']);
?>
<h1><?= $id ? 'Edit' : 'Add' ?> job</h1>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="form-row">
    <div class="form-group"><label for="title">Job title *</label><input class="form-control" id="title" name="title" required value="<?= clean($r['title']) ?>"></div>
    <div class="form-group"><label for="company">Company *</label><input class="form-control" id="company" name="company" required value="<?= clean($r['company']) ?>"></div>
  </div>
  <div class="form-row">
    <div class="form-group"><label for="category">Category *</label><select class="form-control" id="category" name="category" required><option value="">Select…</option><?php foreach (CATEGORIES as $c): ?><option <?= $r['category'] === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="vacancies">Vacancies</label><input class="form-control" type="number" min="1" id="vacancies" name="vacancies" value="<?= (int)$r['vacancies'] ?>"></div>
  </div>
  <div class="form-group"><label for="location">Workplace address</label>
    <input class="form-control" id="location" name="location" value="<?= clean($r['location']) ?>" autocomplete="off" data-places-autocomplete data-lat-input="loc_lat" data-lng-input="loc_lng">
    <input type="hidden" id="loc_lat" name="loc_lat" value="<?= clean($r['latitude']) ?>"><input type="hidden" id="loc_lng" name="loc_lng" value="<?= clean($r['longitude']) ?>">
    <p class="hint">Start typing and pick the address from the suggestions, then drag the pin to the exact entrance. Matching uses this to measure how far each job seeker lives from the job.</p>
    <div class="map-picker" data-map-picker data-lat-input="loc_lat" data-lng-input="loc_lng" data-address-input="location" role="application" aria-label="Map: drag the pin to the workplace"></div>
    <span class="map-picker-status" aria-live="polite"></span>
  </div>
  <fieldset class="form-group"><legend>What the job needs <span class="hint">(used to match job seekers)</span></legend>
    <div class="form-group"><label for="required_skills">Required skills</label><input class="form-control" id="required_skills" name="required_skills" data-tags data-suggest="skill-list" data-placeholder="e.g. Typing, Customer service" value="<?= clean($r['required_skills']) ?>"></div>
    <div class="form-group mb-0"><label for="required_certifications">Required certificates (TESDA and others)</label><input class="form-control" id="required_certifications" name="required_certifications" data-tags data-suggest="cert-list" data-placeholder="e.g. TESDA NC II - Cookery" value="<?= clean($r['required_certifications']) ?>">
      <p class="hint">Leave a box empty if the job doesn't need it, and it won't count against anyone. An &ldquo;NC II&rdquo; requirement is also met by NC III or NC IV in the same course.</p></div>
  </fieldset>
  <datalist id="skill-list"><?php foreach (skill_suggestions() as $o): ?><option value="<?= clean($o) ?>"><?php endforeach; ?></datalist>
  <datalist id="cert-list"><?php foreach (certification_suggestions() as $o): ?><option value="<?= clean($o) ?>"><?php endforeach; ?></datalist>
  <fieldset class="form-group"><legend>Disability types this job can accommodate</legend>
    <label class="checkbox-row"><input type="checkbox" name="any" value="1" <?= !$sel ? 'checked' : '' ?>> Any / all types</label>
    <?php foreach (DISABILITIES as $k => $l): ?><label class="checkbox-row"><input type="checkbox" name="accepted[]" value="<?= $k ?>" <?= in_array($k, $sel, true) ? 'checked' : '' ?>> <?= $l ?></label><?php endforeach; ?>
    <p class="hint">Tick "Any" or leave the specific boxes empty to accept all types.</p>
  </fieldset>
  <div class="form-group"><label for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3"><?= clean($r['description']) ?></textarea></div>
  <div class="form-group"><label for="requirements">Requirements</label><textarea class="form-control" id="requirements" name="requirements" rows="3"><?= clean($r['requirements']) ?></textarea></div>
  <div class="flex gap-2"><button class="btn btn-primary" type="submit">Save</button><a class="btn btn-outline" href="jobs.php">Cancel</a></div>
</form>
<?php else:
    $status = $_GET['status'] ?? '';
    $sql = "SELECT j.*, (SELECT COUNT(*) FROM matches m WHERE m.job_id=j.id AND m.status='success') filled FROM jobs j";
    if (in_array($status, ['open','closed','filled'], true)) { $st = $conn->prepare($sql . ' WHERE j.status=? ORDER BY j.created_at DESC'); $st->bind_param('s', $status); $st->execute(); $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC); }
    else $rows = $conn->query($sql . ' ORDER BY j.created_at DESC')->fetch_all(MYSQLI_ASSOC);
?>
<div class="flex-between"><h1>Jobs</h1><a class="btn btn-primary" href="?new=1"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add job</a></div>
<p class="muted"><a href="jobs.php">All</a> &middot; <a href="?status=open">Open</a> &middot; <a href="?status=filled">Filled</a> &middot; <a href="?status=closed">Closed</a></p>
<table><thead><tr><th>Job</th><th>Company</th><th>Category</th><th>Filled</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): $hasGeo = $r['latitude'] !== null && $r['longitude'] !== null; ?>
  <tr><td data-label="Job"><?= clean($r['title']) ?><?php if ($r['required_skills'] || $r['required_certifications']): ?><br><span class="muted"><?= clean(implode(' · ', array_filter([$r['required_skills'], $r['required_certifications']]))) ?></span><?php endif; ?></td>
  <td data-label="Company"><?= clean($r['company']) ?><?php if ($r['location']): ?><br><span class="muted"><?= render_address_with_photo($r['location'], null, '', $r['latitude'], $r['longitude']) ?></span><?php endif; ?></td><td data-label="Category"><?= clean($r['category']) ?></td>
  <td data-label="Filled"><?= (int)$r['filled'] ?> / <?= (int)$r['vacancies'] ?></td>
  <td data-label="Status"><span class="badge <?= $r['status'] === 'open' ? 'badge-success' : 'badge-info' ?>"><?= ucfirst($r['status']) ?></span></td>
  <td class="flex gap-2"><a class="btn btn-outline btn-sm" href="?edit=<?= (int)$r['id'] ?>">Edit</a>
    <?php if ($r['status'] !== 'filled'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-outline btn-sm" name="set_status" value="<?= $r['status'] === 'open' ? 'closed' : 'open' ?>"><?= $r['status'] === 'open' ? 'Close' : 'Reopen' ?></button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="muted">No jobs yet.</td></tr><?php endif; ?>
</tbody></table>
<?php endif; require_once __DIR__ . '/../includes/footer.php'; ?>
