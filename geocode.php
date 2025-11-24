<?php
require_once 'database.php';
$link = connectDB();

// ENSURE COLUMN EXISTS (safe to run multiple times)
//executeQuery("ALTER TABLE xposed ADD COLUMN IF NOT EXISTS real_city VARCHAR(255) DEFAULT NULL AFTER real_long", $link);

function getCity($lat, $lng) {
    $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat=$lat&lon=$lng&zoom=10&addressdetails=1&accept-language=en";
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERAGENT      => 'XposedGeocoder/1.0 (your@email.com)',     // CHANGE THIS
        CURLOPT_REFERER        => 'https://yourdomain.com',                 // CHANGE THIS
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_FOLLOWLOCATION => true
    ]);
    
    $json = curl_exec($ch);
    curl_close($ch);
    
    $data = json_decode($json, true);
    if (!$data || !isset($data['address'])) return 'Unknown';

    return $data['address']['city'] ??
           $data['address']['town'] ??
           $data['address']['village'] ??
           $data['address']['county'] ??
           $data['address']['state'] ??
           $data['address']['country'] ??
           'Unknown';
}

// ONLY ROWS WITHOUT real_city
$sql = "SELECT name, real_lat, real_long FROM xposed WHERE real_lat != 0 AND (real_city IS NULL OR real_city = '')";
$result = executeQuery($sql, $link);

$count = 0;
echo "<pre>";
while ($row = mysqli_fetch_assoc($result)) {
    $name = $row['name'];
    $city = getCity($row['real_lat'], $row['real_long']);
    
    $cityEsc = mysqli_real_escape_string($link, $city);
    $nameEsc = mysqli_real_escape_string($link, $name);
    
    executeQuery("UPDATE xposed SET real_city = '$cityEsc' WHERE name = '$nameEsc'", $link);
    
    echo ++$count . ". $name → $city\n";
    sleep(1); // stay under 1 req/sec
}

echo "\nFINISHED. $count rows updated with real_city.\n";
?>
