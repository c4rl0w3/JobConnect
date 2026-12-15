<?php
// Fallbacks so the app still works on hosts without the mbstring extension.
if (!function_exists('mb_substr'))     { function mb_substr($s, $a, $l = null) { preg_match_all('/./us', (string)$s, $m); return implode('', array_slice($m[0], $a, $l)); } }
if (!function_exists('mb_strlen'))     { function mb_strlen($s) { return preg_match_all('/./us', (string)$s); } }
if (!function_exists('mb_strtoupper')) { function mb_strtoupper($s) { return strtoupper((string)$s); } }
const DISABILITIES = ['visual'=>'Visual','hearing'=>'Hearing','speech'=>'Speech','physical'=>'Physical','intellectual'=>'Intellectual','psychosocial'=>'Psychosocial','learning'=>'Learning','chronic_illness'=>'Chronic illness','multiple'=>'Multiple'];
const CATEGORIES = ['Administrative','Customer Service','Education','Food Service','Health','IT / Technical','Manufacturing','Retail / Sales','Agriculture','Other'];
// DB values stay standby / pending / success; only the words shown to people changed.
// PDAO endorses a PWD to a company - the company decides - so "Pending" became "Endorsed" and "Success" became "Hired".
const STATUS_META = [
  'standby' => ['Standby',  'badge-info',    'fa-clock',          'You are registered with PDAO and waiting to be endorsed to a hiring company.'],
  'pending' => ['Endorsed', 'badge-warning', 'fa-file-signature', 'PDAO has endorsed you to a company. The company makes the hiring decision, and PDAO will contact you with any update.'],
  'success' => ['Hired',    'badge-success', 'fa-circle-check',   'You were hired through a PDAO endorsement. Congratulations!'],
];
const MATCH_OUTCOME = ['pending' => 'Awaiting company decision', 'success' => 'Hired', 'declined' => 'Not hired'];

/** Suggestions for the certificate / skill fields (free text is still accepted). */
function certification_suggestions(): array {
    return ['TESDA NC II - Bookkeeping','TESDA NC II - Computer Systems Servicing','TESDA NC II - Food and Beverage Services','TESDA NC II - Bread and Pastry Production','TESDA NC II - Cookery','TESDA NC II - Housekeeping','TESDA NC II - Electrical Installation and Maintenance','TESDA NC II - Dressmaking','TESDA NC II - Caregiving','TESDA NC II - Customer Service (Retail)','TESDA NC II - Contact Center Services','TESDA NC II - Events Management Services','TESDA NC II - Shielded Metal Arc Welding','TESDA NC II - Driving','TESDA NC II - Automotive Servicing','TESDA NC III - Massage Therapy','TESDA NC I - Agricultural Crops Production','TESDA NC I - Housekeeping','Cisco Certified Network Associate (CCNA)','Google IT Support Professional Certificate','Microsoft Office Specialist (MOS)','CompTIA A+','Barista Certificate','Food Handler\'s Certificate','First Aid and CPR'];
}
function skill_suggestions(): array {
    return ['Typing','Data entry','MS Word','MS Excel','MS PowerPoint','Customer service','Cashiering','Sewing','Cooking','Baking','Housekeeping','Bookkeeping','Filing','Phone etiquette','Basic computer','Graphic design','Social media','Sign language','Packing','Sorting','Gardening','Farming','Massage','Basic electrical','Welding','Driving','Inventory','Sales','Tutoring','Cleaning'];
}


function clean($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect($p) { header('Location: ' . $p); exit; }
function is_logged_in() { return !empty($_SESSION['user_id']); }
function require_login() { if (!is_logged_in()) redirect(BASE_URL . 'auth/login.php'); schema_guard(); }
function flash($type, $msg) { $_SESSION['flash_' . $type] = $msg; }

function csrf_token() { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(400); die('Invalid or expired form. Go back and try again.'); }
}

function status_badge($s) {
    [$label, $cls, $icon] = STATUS_META[$s] ?? [$s, 'badge-info', 'fa-circle'];
    return '<span class="badge ' . $cls . '"><i class="fa-solid ' . $icon . '" aria-hidden="true"></i> ' . clean($label) . '</span>';
}
function full_name($r) { return trim($r['first_name'] . ' ' . ($r['middle_name'] ? $r['middle_name'] . ' ' : '') . $r['last_name']); }
function mask_name($r) { return mb_substr($r['first_name'], 0, 1) . str_repeat('*', max(2, mb_strlen($r['first_name']) - 1)) . ' ' . mb_substr($r['last_name'], 0, 1) . str_repeat('*', max(2, mb_strlen($r['last_name']) - 1)); }

function time_ago($dt) {
    $d = time() - strtotime($dt);
    if ($d < 60) return 'just now';
    if ($d < 3600) return floor($d / 60) . ' min ago';
    if ($d < 86400) return floor($d / 3600) . ' hr ago';
    return date('M j, Y', strtotime($dt));
}

function log_activity($icon, $message) {
    global $conn;
    $uid = $_SESSION['user_id'] ?? null;
    $st = $conn->prepare('INSERT INTO activity_log (user_id, icon, message) VALUES (?,?,?)');
    $st->bind_param('iss', $uid, $icon, $message);
    $st->execute();
}

/** How many Standby PWDs currently have at least one job that fits (see includes/matching.php). */
function standby_match_count() { return empty($_SESSION['schema_ok']) ? 0 : count(match_pending()); }
function endorsed_count() {
    global $conn;
    return (int)$conn->query("SELECT COUNT(*) c FROM matches WHERE status='pending'")->fetch_assoc()['c'];
}

/** Recompute a job seeker's overall status from their matches. success > pending > standby. */
function sync_jobseeker_status($id) {
    global $conn;
    $st = $conn->prepare("SELECT CASE WHEN SUM(status='success')>0 THEN 'success' WHEN SUM(status='pending')>0 THEN 'pending' ELSE 'standby' END s FROM matches WHERE jobseeker_id=?");
    $st->bind_param('i', $id); $st->execute();
    $s = $st->get_result()->fetch_assoc()['s'] ?? 'standby';
    $up = $conn->prepare('UPDATE jobseekers SET status=?, status_changed_at=NOW() WHERE id=? AND status<>?');
    $up->bind_param('sis', $s, $id, $s); $up->execute();
}
/** Mark a job 'filled' once successful placements reach its vacancies (and reopen if it drops below). */
function sync_job_status($id) {
    global $conn;
    $st = $conn->prepare("UPDATE jobs j SET status = CASE WHEN (SELECT COUNT(*) FROM matches m WHERE m.job_id=j.id AND m.status='success') >= j.vacancies THEN 'filled' ELSE 'open' END WHERE j.id=? AND j.status IN ('open','filled')");
    $st->bind_param('i', $id); $st->execute();
}

function nav_items() {
    if (!is_logged_in()) return [
        ['index.php', 'fa-house', 'Home', 'Home'], ['auth/login.php', 'fa-right-to-bracket', 'Log In', 'Log In']];
    return [
        ['pdao/dashboard.php', 'fa-gauge', 'Dashboard', 'Home'],
        ['pdao/jobseekers.php', 'fa-users', 'Job Seekers', 'Seekers'],
        ['pdao/jobs.php', 'fa-briefcase', 'Jobs', 'Jobs'],
        ['pdao/match.php', 'fa-handshake', 'Matching', 'Match'],
        ['pdao/endorsements.php', 'fa-file-signature', 'Endorsements', 'Endorsed']];
}

/** Google Maps helpers (key lives in config/db.php). */
function maps_view_url($lat, $lng) { return 'https://www.google.com/maps/search/?api=1&query=' . urlencode($lat . ',' . $lng); }
function maps_route_url(array $from, array $to) { return 'https://www.google.com/maps/dir/?api=1&origin=' . urlencode($from[0] . ',' . $from[1]) . '&destination=' . urlencode($to[0] . ',' . $to[1]); }

/** Make sure the one-time migration has been run; otherwise send staff to it instead of throwing SQL errors. */
function schema_guard() {
    global $conn;
    if (!empty($_SESSION['schema_ok'])) return;
    $need = ['jobs' => 'required_skills', 'jobseekers' => 'geo', 'matches' => 'score'];
    $ok = true;
    foreach ($need as $t => $c) if (!$conn->query("SHOW COLUMNS FROM `$t` LIKE '$c'")->num_rows) $ok = false;
    if ($ok) { $_SESSION['schema_ok'] = 1; return; }
    if (basename($_SERVER['PHP_SELF']) !== 'migrate.php') redirect(BASE_URL . 'migrate.php');
}

/**
 * Render an address line that, when there's an uploaded location photo
 * and/or geocoded coordinates, shows a hover/focus popover with an
 * embedded Google Map (Maps Embed API) and/or that photo — so job seekers
 * aren't relying on the text address alone to find the place. Works with
 * mouse hover, keyboard focus (Tab), and tap (touch), and is announced
 * properly for TTS/screen readers.
 *
 * $lat/$lng come from the employer's geocoded address (set via Google
 * Places Autocomplete on sign-up / company profile — see
 * assets/js/places-autocomplete.js). They're null for employers who
 * registered before that field existed or haven't re-saved their address
 * since, in which case we just skip the map.
 */
function render_address_with_photo($address, $photo, $label_prefix = '', $lat = null, $lng = null) {
    $address = clean($address);
    $safeLabel = $label_prefix !== '' ? clean($label_prefix) . ' ' : '';
    $hasPhoto = !empty($photo);
    $hasMap = $lat !== null && $lng !== null && $lat !== '' && $lng !== '';

    if (!$hasPhoto && !$hasMap) {
        return '<span class="address-hover no-photo" data-tts="' . $safeLabel . 'Address, ' . $address . '. No location details are available.">'
             . '<i class="fa-solid fa-location-dot" aria-hidden="true"></i> ' . $address . '</span>';
    }

    if ($hasMap && $hasPhoto) {
        $ttsExtra = 'A map and a photo of this employer\'s establishment are available — activate to view them.';
    } elseif ($hasMap) {
        $ttsExtra = 'A map to this location is available — activate to view it.';
    } else {
        $ttsExtra = 'This employer has uploaded a photo of their establishment — activate to view it.';
    }

    // Side-by-side when there's both a map and a photo (map left, photo
    // right) so neither is squeezed underneath the other — a single
    // "-single" panel (full width) when there's only one of the two.
    $panelClass = ($hasMap && $hasPhoto) ? 'address-photo-popover-panels' : 'address-photo-popover-panels address-photo-popover-panels-single';

    $popoverContent = '<span class="' . $panelClass . '">';
    if ($hasMap) {
        $mapSrc = 'https://www.google.com/maps/embed/v1/place?key=' . urlencode(GOOGLE_MAPS_API_KEY)
            . '&q=' . urlencode($lat . ',' . $lng) . '&zoom=16';
        $popoverContent .= '<iframe class="address-map-embed" src="' . clean($mapSrc) . '" width="100%" height="100%" '
            . 'style="border:0;" loading="lazy" referrerpolicy="no-referrer-when-downgrade" '
            . 'title="Map showing the location of ' . $address . '"></iframe>';
    }
    if ($hasPhoto) {
        $src = clean(BASE_URL . 'uploads/' . $photo);
        // js-lightbox (assets/js/lightbox.js, loaded site-wide) makes this
        // click/tap-to-enlarge to full size — helpful for anyone who needs
        // a bigger, clearer look at the building than a thumbnail-sized
        // popover photo allows. onclick stopPropagation keeps a click on
        // the photo from also toggling the popover closed underneath it
        // (see wireAddressPhotoToggle() in assets/js/accessibility.js).
        $popoverContent .= '<img class="address-popover-photo js-lightbox" src="' . $src . '" '
            . 'alt="Photo of the ' . $address . ' establishment, uploaded by the employer to help you locate it. Click or tap to view it enlarged." '
            . 'onclick="event.stopPropagation()">';
    }
    $popoverContent .= '</span>';

    return '<span class="address-hover" tabindex="0" role="button" '
         . 'data-tts="' . $safeLabel . 'Address, ' . $address . '. ' . $ttsExtra . '">'
         . '<i class="fa-solid fa-location-dot" aria-hidden="true"></i> ' . $address
         . ' <i class="fa-solid fa-image address-photo-icon" aria-hidden="true" title="Location details available"></i>'
         . '<span class="address-photo-popover">'
         . $popoverContent
         . '<span class="address-photo-caption"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> ' . $address . '</span>'
         . '</span></span>';
}
