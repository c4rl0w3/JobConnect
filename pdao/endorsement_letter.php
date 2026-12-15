<?php
// Printable letter PDAO hands to the company. Staff only. ?hide=1 leaves out disability type and PWD ID.
require_once __DIR__ . '/../includes/session.php';
require_login();
$id = (int)($_GET['id'] ?? 0); $hide = !empty($_GET['hide']);
$st = $conn->prepare('SELECT m.id, m.score, m.note, m.matched_at, js.*, j.title, j.company, j.location, j.required_skills, j.required_certifications, j.latitude, j.longitude, j.accepted_disabilities, j.category job_category, u.full_name staff
    FROM matches m JOIN jobseekers js ON js.id=m.jobseeker_id JOIN jobs j ON j.id=m.job_id LEFT JOIN users u ON u.id=m.matched_by WHERE m.id=?');
$st->bind_param('i', $id); $st->execute();
$r = $st->get_result()->fetch_assoc() ?: redirect('endorsements.php');

// What the person actually satisfies, from the same engine (so the letter never claims more than the match screen showed)
$s = match_prepare_seeker($r);
$j = match_prepare_job(['id' => 0, 'title' => $r['title'], 'company' => $r['company'], 'category' => $r['job_category'], 'location' => $r['location'], 'accepted_disabilities' => $r['accepted_disabilities'],
    'required_skills' => $r['required_skills'], 'required_certifications' => $r['required_certifications'], 'latitude' => $r['latitude'], 'longitude' => $r['longitude'], 'vacancies' => 1]);
$fit = match_score($s, $j);
$metSkills = array_values(array_diff($j['req_skills'], $fit['gaps']['skills']));
$gapCerts = $fit['gaps']['certs'];
$metCerts = []; foreach ($j['req_certs'] as $rc) { [$c] = cert_credit($rc, $s['certs']); if ($c >= 1) $metCerts[] = $rc['label']; }
$name = full_name($r);
$qs = '?id=' . $id . ($hide ? '' : '&hide=1');
?><!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Endorsement — <?= clean($name) ?></title>
<style>
  body{font:16px/1.6 Georgia,'Times New Roman',serif;color:#111;background:#eef0f6;margin:0;padding:24px}
  .page{max-width:780px;margin:0 auto;background:#fff;padding:48px 56px;box-shadow:0 2px 14px rgba(0,0,0,.15)}
  .bar{max-width:780px;margin:0 auto 14px;display:flex;gap:10px;flex-wrap:wrap;font-family:system-ui,sans-serif}
  .bar a,.bar button{padding:.55rem 1rem;border-radius:8px;border:1px solid #1229b5;background:#1229b5;color:#fff;font:600 .9rem system-ui,sans-serif;cursor:pointer;text-decoration:none}
  .bar a.alt{background:#fff;color:#1229b5}
  .head{display:flex;align-items:center;gap:14px;border-bottom:3px solid #1229b5;padding-bottom:12px;margin-bottom:22px}
  .head img{width:64px;height:64px;border-radius:50%}.head h1{font:700 1.15rem system-ui,sans-serif;margin:0}.head p{margin:0;font:.85rem system-ui,sans-serif;color:#444}
  h2{font:700 .8rem system-ui,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#1229b5;margin:22px 0 6px}
  table{border-collapse:collapse;width:100%}td,th{border:1px solid #ccd;padding:6px 10px;text-align:left;vertical-align:top;font-size:.95rem}th{background:#f1f3fb;width:30%}
  ul{margin:4px 0 0 1.2rem;padding:0}.sig{margin-top:48px}.fine{font-size:.82rem;color:#444;border-top:1px solid #ccd;margin-top:28px;padding-top:10px}
  @media print{body{background:#fff;padding:0}.page{box-shadow:none;padding:0}.bar{display:none}}
</style></head><body>
<div class="bar"><button type="button" onclick="window.print()">Print letter</button><a class="alt" href="<?= clean($qs) ?>"><?= $hide ? 'Show disability details' : 'Hide disability details' ?></a><a class="alt" href="endorsements.php">Back</a></div>
<div class="page">
  <div class="head"><img src="<?= BASE_URL ?>img/logo.png" alt=""><div><h1>Persons with Disabilities Affairs Office</h1><p>Pagadian City &middot; JobConnect</p></div></div>
  <p><?= clean(date('F j, Y', strtotime($r['matched_at']))) ?></p>
  <p><strong>The Hiring Manager</strong><br><?= clean($r['company']) ?><?= $r['location'] ? '<br>' . clean($r['location']) : '' ?></p>
  <p><strong>Re: Endorsement of <?= clean($name) ?> for <?= clean($r['title']) ?></strong></p>
  <p>Dear Hiring Manager,</p>
  <p>The Pagadian City PDAO respectfully endorses <strong><?= clean($name) ?></strong>, a registered Person with Disability, for the position of <strong><?= clean($r['title']) ?></strong> at your company. Based on the information on file with our office, we find the applicant qualified and capable for this role, as summarized below.</p>

  <h2>Applicant profile</h2>
  <table>
    <tr><th>Name</th><td><?= clean($name) ?></td></tr>
    <?php if (!$hide): ?><tr><th>Disability type</th><td><?= clean(DISABILITIES[$r['disability_type']] ?? $r['disability_type']) ?></td></tr>
    <?php $pid = Crypto::decrypt($r['pwd_id_no']); if ($pid): ?><tr><th>PWD ID no.</th><td><?= clean($pid) ?></td></tr><?php endif; endif; ?>
    <?php if ($r['education']): ?><tr><th>Education</th><td><?= clean($r['education']) ?></td></tr><?php endif; ?>
    <tr><th>Preferred field</th><td><?= clean($r['preferred_category']) ?></td></tr>
    <?php if ($r['skills']): ?><tr><th>Skills</th><td><?= clean($r['skills']) ?></td></tr><?php endif; ?>
    <?php if ($r['certifications']): ?><tr><th>Certificates</th><td><?= clean($r['certifications']) ?></td></tr><?php endif; ?>
  </table>

  <h2>How the applicant meets your requirements</h2>
  <ul>
    <?php if ($r['preferred_category'] === $r['job_category']): ?><li>Seeks work in <?= clean($r['job_category']) ?>, the field of this position.</li><?php endif; ?>
    <?php if ($metSkills): ?><li>Required skills held: <?= clean(implode(', ', $metSkills)) ?>.</li><?php endif; ?>
    <?php if ($metCerts): ?><li>Required certificates held: <?= clean(implode(', ', $metCerts)) ?>.</li><?php endif; ?>
    <?php if ($fit['km'] !== null): ?><li>Lives about <?= clean(distance_label($fit['km'])) ?> from the workplace.</li><?php endif; ?>
    <?php if (!$metSkills && !$metCerts && $r['preferred_category'] !== $r['job_category'] && $fit['km'] === null): ?><li>Please see the profile above.</li><?php endif; ?>
  </ul>
  <?php if ($r['note']): ?><h2>Note from PDAO</h2><p><?= nl2br(clean($r['note'])) ?></p><?php endif; ?>

  <p>To arrange an interview or ask about workplace adjustments, please contact our office. We will connect you with the applicant.</p>
  <p class="sig">Respectfully,<br><br><strong><?= clean($r['staff'] ?: 'PDAO Staff') ?></strong><br>Pagadian City PDAO</p>
  <p class="fine">This is an endorsement, not a guarantee of employment. The decision to hire rests entirely with your company.</p>
</div></body></html>
