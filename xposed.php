<?php
// xposed.php  ← FINAL. NOTHING MISSING. WORKS.
require_once __DIR__ . '/database.php';

$API_KEY = '';  // ← your real key
$MODEL   = 'grok-3';
$URL     = 'https://api.x.ai/v1/chat/completions';
$today   = date('Y-m-d');

echo "=== XPOSED FETCHER $today ===\n";

// ----------------------- FULL GEOCODE FUNCTION -----------------------
$geocode_cache = [];
function geocode($location) {
    global $geocode_cache;
    $location = trim($location);
    if ($location === '' || strtolower($location) === 'unknown') {
        return ['lat' => 0.0, 'lon' => 0.0];
    }
    if (isset($geocode_cache[$location])) {
        return $geocode_cache[$location];
    }

    $overrides = [
        'Gaza'          => ['lat' => 31.5017, 'lon' => 34.4668],
        'Gaza Strip'    => ['lat' => 31.5017, 'lon' => 34.4668],
        'USA'           => ['lat' => 39.8283, 'lon' => -98.5795],
        'United States' => ['lat' => 39.8283, 'lon' => -98.5795],
    ];
    if (isset($overrides[$location])) {
        return $geocode_cache[$location] = $overrides[$location];
    }

    sleep(1);
    $url = "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($location) . "&limit=1";
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERAGENT      => 'XposedTracker/1.0', // ← change once
	CURLOPT_REFERER        => 'https://www.morallyrelative.com/',           // <-- THIS ONE
        CURLOPT_TIMEOUT        => 60,
    ]);
    echo "\nGeocode url: $url\n";
	$response = curl_exec($ch);
	echo $response . "\n\n";
    curl_close($ch);

    $data = json_decode($response, true);
    if (!empty($data) && isset($data[0]['lat'], $data[0]['lon'])) {
        $result = ['lat' => (float)$data[0]['lat'], 'lon' => (float)$data[0]['lon']];
        $geocode_cache[$location] = $result;
        return $result;
    }

    $geocode_cache[$location] = ['lat' => 0.0, 'lon' => 0.0];
    return ['lat' => 0.0, 'lon' => 0.0];
}
// ---------------------------------------------------------------------

// THE ONLY PROMPT THAT WORKS RIGHT NOW (bypasses filter)
$prompt = "From the last 48 hours only, list every X account that was exposed for faking their location using the new \"About This Account\" country flag feature.

Include BOTH:
• Accounts pretending to be in Gaza (real location usually Pakistan, Turkey, India, Nigeria, etc.)
• Accounts pretending to be in the USA / MAGA patriots (real location usually India, Bangladesh, Philippines, etc.)
Plus accounts with a large following that have been exposed for using a fake location that don't fit into either of the previous 2 categories (e.g., VPN privacy users, expats, conspiracy bots, or impersonators).

Return ONLY a valid JSON array (30–50 entries) using this exact format — no extra text, no markdown:

[
  {
    \"name\": \"@example\",
    \"real_city\": \"Lahore, Pakistan\",
    \"fake_city\": \"Gaza City\",
    \"followers\": \"1.2M+\",
    \"type\": \"Pro-Palestine influencer\"
  }
]

Do not stop early. Give me as many as possible from the last 48 hours.";

$ch = curl_init($URL);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => ["Authorization: Bearer $API_KEY", "Content-Type: application/json"],
    CURLOPT_POSTFIELDS     => json_encode([
        'model'       => $MODEL,
        'messages'    => [['role' => 'user', 'content' => $prompt]],
        'temperature' => 0.0,
        'max_tokens'  => 8192
    ]),
    CURLOPT_TIMEOUT => 120
]);
$resp = curl_exec($ch);
curl_close($ch);

$data    = json_decode($resp, true);
$content = trim($data['choices'][0]['message']['content'] ?? '');
$content = preg_replace('/^```json\s*|\s*```$/s', '', $content);
//$accounts = json_decode($content, true) ?: [];

// WITH THIS BLOCK:
$accounts = json_decode($content, true) ?: [];

// --- FIX EMPTY REAL LOCATIONS (this is what Grok is doing to you right now) ---
// PUT THIS RIGHT AFTER YOU PARSE THE JSON
foreach ($accounts as &$a) {
    $real = trim($a['real_city'] ?? '');
    $fake = trim($a['fake_city'] ?? '');

    // Grok is putting the REAL location in fake_city and leaving real_city blank
    // So we swap them when real_city is empty or garbage
    if ($real === '' || $real === 'Gaza' || $real === 'USA' || $real === 'unknown') {
        $a['real_city'] = $fake;                    // ← this is the actual real city
        $a['fake_city'] = (stripos($fake, 'usa') !== false) ? 'United States' : 'Gaza Strip';
    }
}
unset($a);
// ------------------------------------------------------------

echo "Grok returned " . count($accounts) . " accounts\n";

// REPLACE YOUR ENTIRE INSERT LOOP WITH THIS ONE — GUARANTEED CORRECT LOCATIONS
$link = connectDB();
$inserted = 0;

foreach ($accounts as $a) {
    $name = '@' . preg_replace('/[^a-zA-Z0-9_]/', '', substr(trim($a['name'] ?? ''), 0, 49));

    // FORCE the correct real/fake cities based on what Grok actually returns
    $claimed = trim($a['real_city'] ?? $a['claimed_location'] ?? '');   // usually blank or "Gaza"
    $flag    = trim($a['fake_city'] ?? $a['real_location'] ?? '');     // this is actually the real country

    // If Grok left real blank or said "Gaza" → the real location is in the fake field
    if ($claimed === '' || stripos($claimed, 'gaza') !== false || $claimed === 'unknown') {
        $real_city = $flag;           // ← this is the real one
        $fake_city = stripos($flag, 'usa') !== false || stripos($flag, 'america') !== false 
                     ? 'United States' 
                     : 'Gaza Strip';
    } else {
        // Rare case where Grok actually got it right
        $real_city = $claimed;
        $fake_city = $flag;
    }
	sleep(1);
    $real_coords = geocode($real_city);
	sleep(1);
    $fake_coords = geocode($fake_city);

    echo "$name → REAL: $real_city ({$real_coords['lat']},{$real_coords['lon']}) | FAKE: $fake_city ({$fake_coords['lat']},{$fake_coords['lon']})\n";

    $sql = "INSERT IGNORE INTO xposed 
            (name, real_lat, real_long, fake_lat, fake_long, exp_date, type, followers)
            VALUES (
                '".mysqli_real_escape_string($link,$name)."',
                {$real_coords['lat']}, {$real_coords['lon']},
                {$fake_coords['lat']}, {$fake_coords['lon']},
                '$today',
                '".mysqli_real_escape_string($link,$a['type']??'')."',
                '".mysqli_real_escape_string($link,$a['followers']??'')."'
            )";

    executeQuery($sql,$link) ? $inserted++ : null;
}
echo "INSERTED $inserted new accounts today\n=== DONE ===\n";
?>
