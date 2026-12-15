<?php
require_once __DIR__ . '/includes/session.php';
if (is_logged_in()) redirect(BASE_URL . 'pdao/dashboard.php');
$page_title = 'Home';
require_once __DIR__ . '/includes/header.php';
?>
<section class="home-hero" aria-labelledby="home-title">
  <div class="home-hero-copy">
    <p class="home-eyebrow"><i class="fa-solid fa-shield-heart" aria-hidden="true"></i> Pagadian City PDAO</p>
    <h1 id="home-title">Where is your <em>job endorsement</em> right now?</h1>
    <p class="home-lead">The PDAO endorses Persons with Disabilities to local companies. Enter your name to see whether you are on Standby, Endorsed or Hired.</p>
    <form method="post" action="status.php" class="card home-lookup">
      <?= csrf_field() ?>
      <div class="form-row">
        <div class="form-group"><label for="first_name">First name</label><input class="form-control" id="first_name" name="first_name" required maxlength="80" autocomplete="given-name"></div>
        <div class="form-group"><label for="last_name">Last name</label><input class="form-control" id="last_name" name="last_name" required maxlength="80" autocomplete="family-name"></div>
      </div>
      <button class="btn btn-primary btn-block" type="submit"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Check my status</button>
    </form>
  </div>
  <div class="hero-visual" aria-hidden="true">
    <div class="hero-chip s-standby"><span class="stat-ico"><i class="fa-solid fa-clock"></i></span><div><strong>Standby</strong><span>Registered, waiting to be endorsed</span></div></div>
    <div class="hero-chip s-pending"><span class="stat-ico"><i class="fa-solid fa-file-signature"></i></span><div><strong>Endorsed</strong><span>PDAO endorsed you to a company</span></div></div>
    <div class="hero-chip s-success"><span class="stat-ico"><i class="fa-solid fa-circle-check"></i></span><div><strong>Hired</strong><span>A company hired you</span></div></div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
