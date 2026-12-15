<?php
/**
 * Endorsement-fit engine
 * ----------------------
 * PDAO does not "recommend" a job seeker for a job, it ENDORSES them to the hiring company, vouching that they
 * are qualified. This file scores how well a PWD fits an open job so staff can decide who to endorse. The final
 * decision is always PDAO's, and the company still decides whether to hire.
 *
 *   Gate (not scored):  the job must accept the job seeker's disability type (unless staff explicitly override).
 *   Scored (0-100):     category preference 30 | skills 25 | certifications 25 | location 20
 *
 * A criterion only counts when the job actually specifies it (a job with no required skills isn't marked down for
 * skills), but the fewer criteria a job specifies, the less the score is trusted: final = raw * (0.5 + 0.5 * coverage).
 * That keeps a "category only" match from ever reading as 100%.
 */

const MATCH_WEIGHTS   = ['category' => 30, 'skills' => 25, 'certs' => 25, 'location' => 20];
const MATCH_MIN_SCORE = 50;   // lowest score that is listed under "Pending match" / "Recommended"
const MATCH_STRONG    = 75;
const MATCH_GOOD      = 60;

if (!function_exists('mb_strtolower')) { function mb_strtolower($s) { return strtolower((string)$s); } }

// ---------------------------------------------------------------- text helpers

/** "Typing, MS Word; Excel" -> ['Typing','MS Word','Excel'] (trimmed, de-duplicated, order kept). */
function tag_list($s): array {
    $out = []; $seen = [];
    foreach (preg_split('/[,;\n\r|]+/u', (string)$s) as $p) {
        $p = trim($p);
        if ($p === '') continue;
        $k = mb_strtolower($p);
        if (isset($seen[$k])) continue;
        $seen[$k] = true; $out[] = $p;
    }
    return $out;
}

const MATCH_STOP = ['of','and','the','in','for','to','with','on','at','an','or','can','do','does','good','basic','knowledge','skill','skills','ability','experience','experienced','proficient','proficiency','a','is','are','has','have','able','using','use','work','working'];
const CERT_NOISE = ['tesda','nc','national','certificate','certification','certified','tvet','coc','competency','training','course','passer','holder','program'];
const PLACE_NOISE = ['philippines','city','province','barangay','brgy','street','st','road','rd','purok','zone','avenue','ave','del','sur','norte','de','near','beside','corner','blk','block','lot','phase','unit','bldg','building','poblacion','pob'];

function stem_word(string $w): string {
    $n = mb_strlen($w);
    if ($n > 4 && substr($w, -3) === 'ies') return substr($w, 0, -3) . 'y';
    if ($n > 4 && preg_match('/(ss|x|ch|sh)es$/', $w)) return substr($w, 0, -2);
    if ($n > 3 && substr($w, -1) === 's' && substr($w, -2) !== 'ss') return substr($w, 0, -1);
    return $w;
}

/** Lower-cased, de-noised, singularised word list. */
function match_tokens(string $s, array $extraStop = []): array {
    $s = mb_strtolower($s);
    $s = str_replace(['+', '#'], [' plus ', ' sharp '], $s);
    $s = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $s);
    $out = [];
    foreach (preg_split('/\s+/u', trim($s), -1, PREG_SPLIT_NO_EMPTY) as $w) {
        $st = stem_word($w);
        if (in_array($w, MATCH_STOP, true) || in_array($w, $extraStop, true) || in_array($st, MATCH_STOP, true) || in_array($st, $extraStop, true)) continue;
        $out[$st] = true;
    }
    return array_keys($out);
}

/** Same word, or one is a long-enough prefix of the other (account / accounting, service / servicing). */
function token_eq(string $a, string $b): bool {
    if ($a === $b) return true;
    $la = mb_strlen($a); $lb = mb_strlen($b); $min = min($la, $lb);
    if ($min < 5) return false;
    $i = 0; while ($i < $min && mb_substr($a, $i, 1) === mb_substr($b, $i, 1)) $i++;
    return $i >= max(5, $min - 3);
}

/** Do the $need tokens all appear in $have (or, for 3+ word phrases, at least two thirds of them)? */
function tokens_covered(array $need, array $have): bool {
    if (!$need) return false;
    $hit = 0;
    foreach ($need as $n) foreach ($have as $h) if (token_eq($n, $h)) { $hit++; break; }
    return $hit === count($need) || (count($need) >= 3 && $hit / count($need) >= 0.66);
}

// ---------------------------------------------------------------- certificates

/** "TESDA NC II – Bookkeeping" -> ['label'=>..., 'level'=>2, 'tokens'=>['bookkeeping']] */
function parse_cert(string $c): array {
    $level = 0; $rest = $c;
    $map = ['i' => 1, 'ii' => 2, 'iii' => 3, 'iv' => 4, '1' => 1, '2' => 2, '3' => 3, '4' => 4];
    if (preg_match('/\b(?:nc|national\s+cert(?:ificate)?)\s*[-:.]?\s*(iv|iii|ii|i|[1-4])\b/iu', $c, $m)) {
        $level = $map[mb_strtolower($m[1])] ?? 0;
        $rest = str_replace($m[0], ' ', $c);
    }
    return ['label' => trim($c), 'level' => $level, 'tokens' => match_tokens($rest, CERT_NOISE)];
}

/** Credit 0..1 for one required certificate given everything the seeker holds. */
function cert_credit(array $req, array $have): array {
    $best = 0.0; $why = '';
    foreach ($have as $h) {
        $baseOk = $req['tokens'] ? tokens_covered($req['tokens'], $h['tokens']) : ($h['level'] > 0 || $h['tokens']);
        if (!$baseOk) continue;
        if ($req['level'] === 0 || $h['level'] >= $req['level']) { $c = 1.0; $w = ''; }
        elseif ($h['level'] === 0) { $c = 0.7; $w = 'level not stated'; }
        else { $c = 0.5; $w = 'has NC ' . str_repeat('I', $h['level']) . ', needs NC ' . str_repeat('I', $req['level']); }
        if ($c > $best) { $best = $c; $why = $w; }
    }
    return [$best, $why];
}

// ---------------------------------------------------------------- geography

function parse_geo(?string $s): ?array {
    if (!$s || !preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', $s, $m)) return null;
    $lat = (float)$m[1]; $lng = (float)$m[2];
    return ($lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180 && ($lat || $lng)) ? [$lat, $lng] : null;
}
function geo_string($lat, $lng): ?string {
    if ($lat === null || $lng === null || $lat === '' || $lng === '' || !is_numeric($lat) || !is_numeric($lng)) return null;
    $lat = (float)$lat; $lng = (float)$lng;
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) return null;
    return round($lat, 7) . ',' . round($lng, 7);
}
function haversine_km(array $a, array $b): float {
    $r = 6371.0; $dLat = deg2rad($b[0] - $a[0]); $dLng = deg2rad($b[1] - $a[1]);
    $h = sin($dLat / 2) ** 2 + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin($dLng / 2) ** 2;
    return 2 * $r * asin(min(1, sqrt($h)));
}
function distance_label(float $km): string { return $km < 1 ? round($km * 1000 / 10) * 10 . ' m' : number_format($km, $km < 10 ? 1 : 0) . ' km'; }

// ---------------------------------------------------------------- preparing rows

/** $row: a jobseekers row (geo/address still encrypted). */
function match_prepare_seeker(array $row): array {
    $skills = tag_list($row['skills'] ?? '');
    $certs  = array_map('parse_cert', tag_list($row['certifications'] ?? ''));
    $skillTags = [];
    foreach ($skills as $s) $skillTags[] = match_tokens($s);
    foreach ($certs as $c) if ($c['tokens']) $skillTags[] = $c['tokens'];      // a certificate also proves its skill
    $pool = [];
    foreach ($skillTags as $t) foreach ($t as $w) $pool[$w] = true;
    $address = (string)Crypto::decrypt($row['address'] ?? null);
    return [
        'id' => (int)$row['id'], 'name' => full_name($row), 'disability' => $row['disability_type'], 'category' => $row['preferred_category'],
        'status' => $row['status'], 'skills_raw' => $skills, 'certs' => $certs, 'skill_tags' => $skillTags, 'pool' => array_keys($pool),
        'geo' => parse_geo(Crypto::decrypt($row['geo'] ?? null)), 'place' => array_values(array_diff(match_tokens($address), PLACE_NOISE)),
        'education' => $row['education'] ?? '',
    ];
}

function match_prepare_job(array $row): array {
    $reqSkills = tag_list($row['required_skills'] ?? '');
    $reqCerts  = array_map('parse_cert', tag_list($row['required_certifications'] ?? ''));
    $acc = $row['accepted_disabilities'] ?? 'any';
    return [
        'id' => (int)$row['id'], 'title' => $row['title'], 'company' => $row['company'], 'category' => $row['category'], 'location' => (string)($row['location'] ?? ''),
        'accepts' => $acc === 'any' ? null : explode(',', $acc), 'req_skills' => $reqSkills, 'req_skill_tokens' => array_map('match_tokens', $reqSkills),
        'req_certs' => $reqCerts, 'geo' => ($row['latitude'] ?? null) !== null && ($row['longitude'] ?? null) !== null ? [(float)$row['latitude'], (float)$row['longitude']] : null,
        'place' => array_values(array_diff(match_tokens((string)($row['location'] ?? '')), PLACE_NOISE)), 'vacancies' => (int)$row['vacancies'],
    ];
}

// ---------------------------------------------------------------- scoring one pair

function match_level(int $score): string { return $score >= MATCH_STRONG ? 'strong' : ($score >= MATCH_GOOD ? 'good' : ($score >= MATCH_MIN_SCORE ? 'fair' : 'low')); }
const MATCH_LEVEL_LABEL = ['strong' => 'Strong match', 'good' => 'Good match', 'fair' => 'Fair match', 'low' => 'Weak match'];

/**
 * @return array score(0-100), level, disability_ok, chips[], gaps{skills[],certs[]}, km, criteria (how many were checked)
 *   chip = [label, state ok|part|no, detail]
 */
function match_score(array $s, array $j): array {
    $ratios = []; $chips = []; $gaps = ['skills' => [], 'certs' => []]; $km = null;
    $disOk = $j['accepts'] === null || in_array($s['disability'], $j['accepts'], true);

    // 1. preference
    $same = $s['category'] === $j['category'];
    $ratios['category'] = $same ? 1.0 : 0.0;
    $chips[] = [$same ? 'Preferred category' : 'Not preferred category', $same ? 'ok' : 'no', $same ? $j['category'] : 'Prefers ' . $s['category'] . '; job is ' . $j['category']];

    // 2. skills
    if ($j['req_skills']) {
        $hit = 0;
        foreach ($j['req_skills'] as $i => $label) {
            $need = $j['req_skill_tokens'][$i]; $found = false;
            if (count($need) === 1) $found = tokens_covered($need, $s['pool']);
            else foreach ($s['skill_tags'] as $have) if (tokens_covered($need, $have)) { $found = true; break; }
            if ($found) $hit++; else $gaps['skills'][] = $label;
        }
        $ratios['skills'] = $hit / count($j['req_skills']);
        $chips[] = ['Skills ' . $hit . '/' . count($j['req_skills']), $hit === count($j['req_skills']) ? 'ok' : ($hit ? 'part' : 'no'), $gaps['skills'] ? 'Missing: ' . implode(', ', $gaps['skills']) : 'Has every required skill'];
    }

    // 3. certifications
    if ($j['req_certs']) {
        $sum = 0.0; $full = 0;
        foreach ($j['req_certs'] as $rc) {
            [$c, $why] = cert_credit($rc, $s['certs']);
            $sum += $c; if ($c >= 1) $full++;
            if ($c < 1) $gaps['certs'][] = $rc['label'] . ($why ? " ($why)" : '');
        }
        $ratios['certs'] = $sum / count($j['req_certs']);
        $chips[] = ['Certificates ' . $full . '/' . count($j['req_certs']), $full === count($j['req_certs']) ? 'ok' : ($sum > 0 ? 'part' : 'no'), $gaps['certs'] ? 'Missing: ' . implode('; ', $gaps['certs']) : 'Holds every required certificate'];
    }

    // 4. location
    if ($s['geo'] && $j['geo']) {
        $km = haversine_km($s['geo'], $j['geo']);
        $r = $km <= 3 ? 1.0 : ($km <= 10 ? 0.8 : ($km <= 25 ? 0.5 : ($km <= 50 ? 0.2 : 0.0)));
        $ratios['location'] = $r;
        $chips[] = [distance_label($km) . ' away', $r >= 0.8 ? 'ok' : ($r > 0 ? 'part' : 'no'), $r >= 0.8 ? 'Close to the workplace' : 'Commute may be a concern'];
    } elseif ($s['place'] && $j['place']) {
        $shared = 0; foreach ($j['place'] as $w) foreach ($s['place'] as $x) if (token_eq($w, $x)) { $shared++; break; }
        $r = $shared >= 2 ? 1.0 : ($shared === 1 ? 0.7 : 0.2);
        $ratios['location'] = $r;
        $chips[] = [$shared ? 'Same area' : 'Different area', $shared ? 'ok' : 'no', 'Compared by address text (no map pin on one side)'];
    }

    $num = 0.0; $den = 0.0;
    foreach ($ratios as $k => $r) { $num += MATCH_WEIGHTS[$k] * $r; $den += MATCH_WEIGHTS[$k]; }
    $coverage = $den / array_sum(MATCH_WEIGHTS);
    $score = (int)round(100 * ($num / $den) * (0.5 + 0.5 * $coverage));
    return ['score' => $score, 'level' => match_level($score), 'disability_ok' => $disOk, 'chips' => $chips, 'gaps' => $gaps, 'km' => $km, 'criteria' => count($ratios)];
}

// ---------------------------------------------------------------- loading + ranking

function match_open_jobs(): array {
    static $jobs = null;
    if ($jobs === null) {
        global $conn; $jobs = [];
        foreach ($conn->query("SELECT * FROM jobs WHERE status='open' ORDER BY title") as $r) $jobs[(int)$r['id']] = match_prepare_job($r);
    }
    return $jobs;
}

/** Set of "seekerId:jobId" pairs PDAO has already endorsed (any outcome). */
function match_tried(?int $seekerId = null): array {
    global $conn; $out = [];
    $res = $seekerId === null ? $conn->query('SELECT jobseeker_id, job_id FROM matches') : $conn->query('SELECT jobseeker_id, job_id FROM matches WHERE jobseeker_id=' . (int)$seekerId);
    foreach ($res as $r) $out[$r['jobseeker_id'] . ':' . $r['job_id']] = true;
    return $out;
}

/** One job seeker against every open job, best first. Adds 'tried' (already endorsed to that job). */
function match_rank_for(array $seekerRow): array {
    $s = match_prepare_seeker($seekerRow); $tried = match_tried($s['id']); $rows = [];
    foreach (match_open_jobs() as $j) {
        $m = match_score($s, $j);
        $rows[] = $m + ['job' => $j, 'tried' => isset($tried[$s['id'] . ':' . $j['id']])];
    }
    usort($rows, fn($a, $b) => [$b['disability_ok'], $b['score']] <=> [$a['disability_ok'], $a['score']] ?: strcmp($a['job']['title'], $b['job']['title']));
    $rec = array_values(array_filter($rows, fn($r) => $r['disability_ok'] && !$r['tried'] && $r['score'] >= MATCH_MIN_SCORE));
    $recIds = array_flip(array_map(fn($r) => $r['job']['id'], $rec));
    $other = array_values(array_filter($rows, fn($r) => !isset($recIds[$r['job']['id']])));
    usort($other, fn($a, $b) => [$a['tried'], !$a['disability_ok'], -$a['score']] <=> [$b['tried'], !$b['disability_ok'], -$b['score']]);
    return ['seeker' => $s, 'recommended' => $rec, 'others' => $other];
}

/**
 * Everyone on Standby who currently has at least one job that fits. Each entry: seeker + matches[] (best first).
 * Cached for the request because the sidebar badge, the page and the dashboard may all ask.
 */
function match_pending(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    global $conn;
    $jobs = match_open_jobs(); $cache = [];
    if (!$jobs) return $cache;
    $tried = match_tried();
    foreach ($conn->query("SELECT * FROM jobseekers WHERE status='standby' ORDER BY last_name, first_name") as $row) {
        $s = match_prepare_seeker($row); $list = [];
        foreach ($jobs as $j) {
            if (isset($tried[$s['id'] . ':' . $j['id']])) continue;
            $m = match_score($s, $j);
            if ($m['disability_ok'] && $m['score'] >= MATCH_MIN_SCORE) $list[] = $m + ['job' => $j];
        }
        if (!$list) continue;
        usort($list, fn($a, $b) => $b['score'] <=> $a['score'] ?: strcmp($a['job']['title'], $b['job']['title']));
        $cache[] = ['seeker' => $s, 'matches' => $list, 'best' => $list[0]['score']];
    }
    usort($cache, fn($a, $b) => $b['best'] <=> $a['best'] ?: strcmp($a['seeker']['name'], $b['seeker']['name']));
    return $cache;
}
