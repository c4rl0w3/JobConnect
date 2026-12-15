<?php
require_once __DIR__ . '/../includes/session.php';
require_login();
$id = (int)($_GET['edit'] ?? 0); $adding = isset($_GET['new']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $p = fn($k) => trim($_POST[$k] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $d = $p('disability_type'); $cat = $p('preferred_category'); $sex = $p('sex') ?: null;
    if ($p('first_name') === '' || $p('last_name') === '' || !$p('birthdate') || !isset(DISABILITIES[$d]) || !in_array($cat, CATEGORIES, true)) {
        flash('error', 'Please fill in name, birthdate, disability type and preferred job category.'); redirect($_SERVER['REQUEST_URI']);
    }
    $pwd = Crypto::encrypt($p('pwd_id_no') ?: null); $ph = Crypto::encrypt($p('phone') ?: null); $ad = Crypto::encrypt($p('address') ?: null);
    $mid = $p('middle_name') ?: null; $edu = $p('education') ?: null; $nt = $p('notes') ?: null;
    $sk = implode(', ', tag_list($_POST['skills'] ?? '')) ?: null;
    $cert = implode(', ', tag_list($_POST['certifications'] ?? '')) ?: null;
    $geo = Crypto::encrypt(geo_string($_POST['address_lat'] ?? null, $_POST['address_lng'] ?? null));   // home pin is as private as the address
    $fn = $p('first_name'); $ln = $p('last_name'); $bd = $p('birthdate');
    if ($id) {
        $st = $conn->prepare('UPDATE jobseekers SET first_name=?,middle_name=?,last_name=?,birthdate=?,sex=?,disability_type=?,pwd_id_no=?,phone=?,address=?,geo=?,education=?,skills=?,certifications=?,preferred_category=?,notes=? WHERE id=?');
        $st->bind_param('sssssssssssssssi', $fn, $mid, $ln, $bd, $sex, $d, $pwd, $ph, $ad, $geo, $edu, $sk, $cert, $cat, $nt, $id);
        $st->execute(); log_activity('fa-user-pen', "Updated job seeker $fn $ln");
    } else {
        $uid = $_SESSION['user_id'];
        $st = $conn->prepare('INSERT INTO jobseekers (first_name,middle_name,last_name,birthdate,sex,disability_type,pwd_id_no,phone,address,geo,education,skills,certifications,preferred_category,notes,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $st->bind_param('sssssssssssssssi', $fn, $mid, $ln, $bd, $sex, $d, $pwd, $ph, $ad, $geo, $edu, $sk, $cert, $cat, $nt, $uid);
        $st->execute(); log_activity('fa-user-plus', "Added job seeker $fn $ln (Standby)");
    }
    flash('success', 'Job seeker saved.'); redirect('jobseekers.php');
}

$page_title = 'Job Seekers';
if ($adding || $id) { $needs_maps = true; $needs_tags = true; }
require_once __DIR__ . '/../includes/header.php';

if ($adding || $id):
    $r = array_fill_keys(['first_name','middle_name','last_name','birthdate','sex','disability_type','education','skills','certifications','preferred_category','notes','pwd_id_no','phone','address','geo'], '');
    if ($id) {
        $st = $conn->prepare('SELECT * FROM jobseekers WHERE id=?'); $st->bind_param('i', $id); $st->execute();
        $r = $st->get_result()->fetch_assoc() ?: redirect('jobseekers.php');
        foreach (['pwd_id_no','phone','address','geo'] as $k) $r[$k] = Crypto::decrypt($r[$k]);
    }
    $g = parse_geo($r['geo']);
?>
<h1><?= $id ? 'Edit' : 'Add' ?> job seeker</h1>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
  <div class="form-row">
    <div class="form-group"><label for="first_name">First name *</label><input class="form-control" id="first_name" name="first_name" required value="<?= clean($r['first_name']) ?>"></div>
    <div class="form-group"><label for="middle_name">Middle name</label><input class="form-control" id="middle_name" name="middle_name" value="<?= clean($r['middle_name']) ?>"></div>
    <div class="form-group"><label for="last_name">Last name *</label><input class="form-control" id="last_name" name="last_name" required value="<?= clean($r['last_name']) ?>"></div>
  </div>
  <div class="form-row">
    <div class="form-group"><label for="birthdate">Birthdate *</label><input class="form-control" type="date" id="birthdate" name="birthdate" required value="<?= clean($r['birthdate']) ?>"></div>
    <div class="form-group"><label for="sex">Sex</label><select class="form-control" id="sex" name="sex"><option value="">—</option><?php foreach (['male','female'] as $s): ?><option value="<?= $s ?>" <?= $r['sex'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="disability_type">Disability type *</label><select class="form-control" id="disability_type" name="disability_type" required><option value="">Select…</option><?php foreach (DISABILITIES as $k => $l): ?><option value="<?= $k ?>" <?= $r['disability_type'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  </div>
  <div class="form-row">
    <div class="form-group"><label for="pwd_id_no">PWD ID number</label><input class="form-control" id="pwd_id_no" name="pwd_id_no" value="<?= clean($r['pwd_id_no']) ?>"></div>
    <div class="form-group"><label for="phone">Phone</label><input class="form-control" id="phone" name="phone" inputmode="tel" value="<?= clean($r['phone']) ?>"></div>
  </div>
  <div class="form-group"><label for="address">Home address</label>
    <input class="form-control" id="address" name="address" value="<?= clean($r['address']) ?>" autocomplete="off" data-places-autocomplete data-lat-input="address_lat" data-lng-input="address_lng">
    <input type="hidden" id="address_lat" name="address_lat" value="<?= $g ? clean($g[0]) : '' ?>"><input type="hidden" id="address_lng" name="address_lng" value="<?= $g ? clean($g[1]) : '' ?>">
    <p class="hint">Pick the address from the suggestions and adjust the pin. It is stored encrypted and only used to measure the distance to jobs when matching.</p>
    <div class="map-picker" data-map-picker data-lat-input="address_lat" data-lng-input="address_lng" data-address-input="address" role="application" aria-label="Map: drag the pin to the home address"></div>
    <span class="map-picker-status" aria-live="polite"></span>
  </div>
  <div class="form-row">
    <div class="form-group"><label for="education">Education</label><input class="form-control" id="education" name="education" value="<?= clean($r['education']) ?>"></div>
    <div class="form-group"><label for="preferred_category">Preferred job category *</label><select class="form-control" id="preferred_category" name="preferred_category" required><option value="">Select…</option><?php foreach (CATEGORIES as $c): ?><option <?= $r['preferred_category'] === $c ? 'selected' : '' ?>><?= $c ?></option><?php endforeach; ?></select></div>
  </div>
  <fieldset class="form-group"><legend>Skills &amp; certificates <span class="hint">(matched against what each job asks for)</span></legend>
    <div class="form-group"><label for="skills">Skills</label><input class="form-control" id="skills" name="skills" data-tags data-suggest="skill-list" data-placeholder="e.g. Typing, Cooking, Sewing" value="<?= clean($r['skills']) ?>"></div>
    <div class="form-group mb-0"><label for="certifications">Certificates (TESDA and others)</label><input class="form-control" id="certifications" name="certifications" data-tags data-suggest="cert-list" data-placeholder="e.g. TESDA NC II - Bookkeeping" value="<?= clean($r['certifications']) ?>">
      <p class="hint">Write the level too (NC I to NC IV). A higher level counts for a job that asks for a lower one.</p></div>
  </fieldset>
  <datalist id="skill-list"><?php foreach (skill_suggestions() as $o): ?><option value="<?= clean($o) ?>"><?php endforeach; ?></datalist>
  <datalist id="cert-list"><?php foreach (certification_suggestions() as $o): ?><option value="<?= clean($o) ?>"><?php endforeach; ?></datalist>
  <div class="form-group"><label for="notes">PDAO notes</label><textarea class="form-control" id="notes" name="notes" rows="3"><?= clean($r['notes']) ?></textarea></div>
  <p class="hint">Status is set automatically: new records start as Standby, become Endorsed when you endorse them to a company, and Hired once the company takes them.</p>
  <div class="flex gap-2"><button class="btn btn-primary" type="submit">Save</button><a class="btn btn-outline" href="jobseekers.php">Cancel</a></div>
</form>
<?php else:
    $status = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? '');
    $sql = 'SELECT id, first_name, middle_name, last_name, disability_type, preferred_category, status, status_changed_at FROM jobseekers WHERE 1=1';
    $types = ''; $args = [];
    if (isset(STATUS_META[$status])) { $sql .= ' AND status=?'; $types .= 's'; $args[] = $status; }
    if ($q !== '') { $sql .= ' AND CONCAT(first_name," ",last_name) LIKE ?'; $types .= 's'; $args[] = "%$q%"; }
    $st = $conn->prepare($sql . ' ORDER BY last_name, first_name');
    if ($args) $st->bind_param($types, ...$args);
    $st->execute(); $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<div class="flex-between"><h1>Job seekers</h1><a class="btn btn-primary" href="?new=1"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add job seeker</a></div>
<form method="get" class="filter-bar">
  <input class="form-control" name="q" placeholder="Search name" value="<?= clean($q) ?>" aria-label="Search name">
  <select class="form-control" name="status" aria-label="Status"><option value="">All statuses</option><?php foreach (STATUS_META as $k => $m): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $m[0] ?></option><?php endforeach; ?></select>
  <button class="btn btn-outline" type="submit">Filter</button>
</form>
<p class="results-count"><?= count($rows) ?> found</p>
<table><thead><tr><th>Name</th><th>Disability</th><th>Prefers</th><th>Status</th><th>Updated</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td data-label="Name"><?= clean(full_name($r)) ?></td><td data-label="Disability"><?= clean(DISABILITIES[$r['disability_type']]) ?></td><td data-label="Prefers"><?= clean($r['preferred_category']) ?></td><td data-label="Status"><?= status_badge($r['status']) ?></td><td data-label="Updated"><?= clean(time_ago($r['status_changed_at'])) ?></td><td><a class="btn btn-outline btn-sm" href="?edit=<?= (int)$r['id'] ?>">Edit</a></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="muted">No job seekers found.</td></tr><?php endif; ?>
</tbody></table>
<?php endif; require_once __DIR__ . '/../includes/footer.php'; ?>
