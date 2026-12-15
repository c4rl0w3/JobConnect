<?php
// ONE-TIME, safe to re-run: adds the columns the endorsement matching needs. DELETE THIS FILE afterwards.
require_once __DIR__ . '/includes/session.php';
if (!is_logged_in()) redirect(BASE_URL . 'auth/login.php');

$changes = [
    // table, column, definition
    ['jobseekers', 'certifications',          "TEXT NULL"],                 // TESDA / other certificates, comma separated
    ['jobseekers', 'geo',                     "TEXT NULL"],                 // "lat,lng" of the home address, encrypted like address/phone
    ['jobs',       'required_skills',         "TEXT NULL"],
    ['jobs',       'required_certifications', "TEXT NULL"],
    ['jobs',       'latitude',                "DECIMAL(10,7) NULL"],
    ['jobs',       'longitude',               "DECIMAL(10,7) NULL"],
    ['matches',    'score',                   "TINYINT UNSIGNED NULL"],     // fit score at the moment of endorsement
    ['matches',    'note',                    "VARCHAR(500) NULL"],         // PDAO's note to the company
];
$log = [];
foreach ($changes as [$t, $c, $def]) {
    $has = $conn->query("SHOW COLUMNS FROM `$t` LIKE '$c'")->num_rows > 0;
    if ($has) { $log[] = ["$t.$c", 'already there']; continue; }
    $conn->query("ALTER TABLE `$t` ADD COLUMN `$c` $def");
    $log[] = ["$t.$c", 'added'];
}
$_SESSION['schema_ok'] = 1;

$page_title = 'Update database';
require_once __DIR__ . '/includes/header.php';
?>
<h1>Database updated</h1>
<div class="card">
  <table><thead><tr><th>Column</th><th>Result</th></tr></thead><tbody>
  <?php foreach ($log as [$col, $res]): ?><tr><td data-label="Column"><?= clean($col) ?></td><td data-label="Result"><?= clean($res) ?></td></tr><?php endforeach; ?>
  </tbody></table>
  <p class="hint">Nothing was deleted or changed in existing rows. Delete <code>migrate.php</code> from the server now.</p>
  <a class="btn btn-primary" href="pdao/dashboard.php">Go to dashboard</a>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
