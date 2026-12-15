</div>
</main>
<footer class="site-footer">JobConnect &middot; Persons with Disabilities Affairs Office, Pagadian City</footer>
<?php if (is_logged_in()): ?></div></div><?php else: ?></div><?php endif; ?>
<?php $mTabs = nav_items(); $mBadge = is_logged_in() ? standby_match_count() : 0; ?>
<nav class="m-tabbar" id="m-tabbar" aria-label="Main navigation">
  <span class="m-ind" aria-hidden="true"></span>
  <?php foreach ($mTabs as $it): $on = basename($_SERVER['PHP_SELF']) === basename($it[0]); ?>
    <a class="m-tab <?= $on ? 'active' : '' ?>" href="<?= BASE_URL . $it[0] ?>" <?= $on ? 'aria-current="page"' : '' ?>>
      <i class="fa-solid <?= $it[1] ?>" aria-hidden="true"></i><span><?= clean($it[3]) ?></span>
      <?php if ($it[0] === 'pdao/match.php' && $mBadge): ?><b class="m-badge" aria-label="<?= $mBadge ?> matches"><?= $mBadge ?></b><?php endif; ?>
    </a>
  <?php endforeach; ?>
</nav>
<?php if (is_logged_in()): ?>
<div class="m-sheet-scrim" id="m-scrim"></div>
<div class="m-sheet" id="m-sheet" role="dialog" aria-label="Account menu">
  <div class="m-grab"></div>
  <div class="m-who"><span class="avatar" aria-hidden="true"><?= clean(mb_strtoupper(mb_substr($_SESSION['full_name'] ?? 'P', 0, 1))) ?></span><div><strong><?= clean($_SESSION['full_name'] ?? '') ?></strong><span>PDAO staff</span></div></div>
  <button type="button" class="m-row theme-toggle" aria-label="Switch between light and dark mode"><i class="fa-solid fa-sun t-sun" aria-hidden="true"></i><i class="fa-solid fa-moon t-moon" aria-hidden="true"></i> Switch light / dark</button>
  <a class="m-row danger" href="<?= BASE_URL ?>auth/logout.php"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Log out</a>
</div>
<?php endif; ?>
<script src="<?= BASE_URL ?>assets/js/app.js?v=<?= @filemtime(__DIR__ . '/../assets/js/app.js') ?: time() ?>" defer></script>
</body>
</html>
