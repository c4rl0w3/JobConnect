<?php
/** Expects optional $page_title. session.php must already be included. */
$loggedIn = is_logged_in();
$matchBadge = $loggedIn ? standby_match_count() : 0;
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<script>
(function () { var t = 'dark';
  try { var s = localStorage.getItem('jc_theme'); t = s || (window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark'); } catch (e) {}
  document.documentElement.setAttribute('data-theme', t);
  try { if (sessionStorage.getItem('jc_seen')) document.documentElement.classList.add('seen'); else sessionStorage.setItem('jc_seen', '1'); } catch (e) {} })();
</script>
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= isset($page_title) ? clean($page_title) . ' — JobConnect' : 'JobConnect — PDAO Job Endorsement, Pagadian City' ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: time() ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<?php if (!empty($needs_maps)): ?>
<?php /* Google Maps: only on pages that set $needs_maps = true before including this header (address autocomplete + pin picker). */ ?>
<script src="<?= BASE_URL ?>assets/js/places-autocomplete.js?v=<?= @filemtime(__DIR__ . '/../assets/js/places-autocomplete.js') ?: time() ?>" defer></script>
<script src="<?= BASE_URL ?>assets/js/map-picker.js?v=<?= @filemtime(__DIR__ . '/../assets/js/map-picker.js') ?: time() ?>" defer></script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?= urlencode(GOOGLE_MAPS_API_KEY) ?>&amp;libraries=places&amp;callback=initGoogleMapsWidgets&amp;loading=async" defer></script>
<?php endif; ?>
<?php if (!empty($needs_tags)): ?>
<script src="<?= BASE_URL ?>assets/js/tags.js?v=<?= @filemtime(__DIR__ . '/../assets/js/tags.js') ?: time() ?>" defer></script>
<?php endif; ?>
<noscript><style>.reveal,.intro-item{opacity:1!important;transform:none!important;animation:none!important}</style></noscript>
</head>
<body class="<?= $loggedIn ? 'has-sidebar' : 'is-public' ?>">


<?php if ($loggedIn): ?>
<div class="app">
  <aside class="sidebar" id="sidebar" aria-label="Sidebar">
    <a href="<?= BASE_URL ?>pdao/dashboard.php" class="side-brand"><img src="<?= BASE_URL ?>img/logo.png" alt=""> JobConnect</a>
    <div>
      <p class="side-label">Menu</p>
      <nav class="side-nav" aria-label="Main navigation">
        <?php foreach (nav_items() as $i => $it): $on = basename($_SERVER['PHP_SELF']) === basename($it[0]); ?>
          <a class="side-link <?= $on ? 'active' : '' ?>" style="--i:<?= $i ?>" href="<?= BASE_URL . $it[0] ?>" <?= $on ? 'aria-current="page"' : '' ?>>
            <i class="fa-solid <?= $it[1] ?>" aria-hidden="true"></i> <?= clean($it[2]) ?>
            <?php if ($it[0] === 'pdao/match.php' && $matchBadge): ?><span class="side-badge" aria-label="<?= $matchBadge ?> Standby PWDs have a pending match"><?= $matchBadge ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
    </div>
    <div class="side-foot">
      <div class="side-user"><span class="avatar" aria-hidden="true"><?= clean(mb_strtoupper(mb_substr($_SESSION['full_name'] ?? 'P', 0, 1))) ?></span><div><strong><?= clean($_SESSION['full_name'] ?? '') ?></strong><span>PDAO staff</span></div></div>
      <a class="side-out" href="<?= BASE_URL ?>auth/logout.php"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Log out</a>
    </div>
  </aside>
  <div class="app-main">
    <header class="topbar">
      <span class="crumb">PDAO <i class="fa-solid fa-chevron-right" aria-hidden="true"></i> <b><?= clean($page_title ?? 'Dashboard') ?></b></span>
      <button type="button" id="theme-toggle" class="theme-toggle" aria-label="Switch between light and dark mode"><i class="fa-solid fa-sun t-sun" aria-hidden="true"></i><i class="fa-solid fa-moon t-moon" aria-hidden="true"></i></button>
    </header>
    <header class="m-appbar">
      <img class="m-logo" src="<?= BASE_URL ?>img/logo.png" alt="">
      <div class="m-title"><small>JobConnect</small><strong><?= clean($page_title ?? 'Dashboard') ?></strong></div>
      <button type="button" class="m-avatar" data-sheet-open aria-label="Account menu" aria-controls="m-sheet"><?= clean(mb_strtoupper(mb_substr($_SESSION['full_name'] ?? 'P', 0, 1))) ?></button>
    </header>
<?php else: ?>
<header class="site-header">
  <div class="header-inner">
    <a href="<?= BASE_URL ?>index.php" class="brand"><img src="<?= BASE_URL ?>img/logo.png" alt="" class="brand-logo"> JobConnect</a>
    <nav class="main-nav" aria-label="Main navigation">
      <?php foreach (nav_items() as $it): ?>
        <a class="nav-link <?= basename($_SERVER['PHP_SELF']) === basename($it[0]) ? 'active' : '' ?>" href="<?= BASE_URL . $it[0] ?>"><i class="fa-solid <?= $it[1] ?>" aria-hidden="true"></i> <?= clean($it[2]) ?></a>
      <?php endforeach; ?>
    </nav>
    <button type="button" id="theme-toggle" class="theme-toggle" aria-label="Switch between light and dark mode"><i class="fa-solid fa-sun t-sun" aria-hidden="true"></i><i class="fa-solid fa-moon t-moon" aria-hidden="true"></i></button>
  </div>
</header>
<header class="m-appbar">
  <img class="m-logo" src="<?= BASE_URL ?>img/logo.png" alt="">
  <div class="m-title"><small>PDAO Pagadian</small><strong>JobConnect</strong></div>
  <button type="button" class="theme-toggle" aria-label="Switch between light and dark mode"><i class="fa-solid fa-sun t-sun" aria-hidden="true"></i><i class="fa-solid fa-moon t-moon" aria-hidden="true"></i></button>
</header>
<div class="app-main-public">
<?php endif; ?>
<main id="main-content">
<div class="container">
<?php foreach (['success' => ['alert-success','fa-circle-check','status'], 'error' => ['alert-danger','fa-triangle-exclamation','alert']] as $k => [$cls,$ic,$aria]): ?>
  <?php if (!empty($_SESSION['flash_' . $k])): ?>
  <div class="alert <?= $cls ?>" role="<?= $aria ?>"><i class="fa-solid <?= $ic ?>" aria-hidden="true"></i> <div><?= clean($_SESSION['flash_' . $k]) ?></div></div>
  <?php unset($_SESSION['flash_' . $k]); endif; ?>
<?php endforeach; ?>
