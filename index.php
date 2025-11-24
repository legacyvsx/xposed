<?php
require_once __DIR__ . '/database.php';
$link = connectDB();

$sql = "SELECT name, real_lat, real_long, fake_lat, fake_long, exp_date, type, followers, real_city 
        FROM xposed 
        WHERE real_lat != 0 AND real_long != 0 
        ORDER BY followers DESC";

$result = executeQuery($sql, $link);
$accounts = [];
while ($row = mysqli_fetch_assoc($result)) {
    $accounts[] = $row;
}
mysqli_free_result($result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>XPOSED – Fake Location Map</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css"/>
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css"/>
    <script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
    <style>
        body{margin:0;padding:0;background:#111;font-family:system-ui,sans-serif;color:#fff}
        #map{height:100vh}
        
        .page-title{
            position:absolute;top:0;left:0;right:0;
            background:rgba(20,20,30,0.95);
            backdrop-filter:blur(12px);
            border-bottom:1px solid rgba(255,255,255,0.1);
            padding:16px 20px;
            text-align:center;
            z-index:1000;
            box-shadow:0 4px 20px rgba(0,0,0,0.4);
        }
        .page-title h1{
            margin:0;
            font-size:22px;
            font-weight:800;
            color:#ff3366;
            letter-spacing:-0.5px;
        }
        .page-title .subtitle{
            font-size:13px;
            color:#aaa;
            margin-top:4px;
        }
        
        .control-panel{
            position:absolute;bottom:15px;right:15px;background:rgba(20,20,30,0.95);
            backdrop-filter:blur(12px);border:1px solid rgba(255,255,255,0.1);
            padding:16px 18px;border-radius:16px;box-shadow:0 8px 40px rgba(0,0,0,0.6);
            z-index:1000;font-size:14px;line-height:1.6;max-width:280px;text-align:center;
            transition:all 0.3s ease;
        }
        .control-panel.hidden{
            padding:12px 16px;
        }
        .control-panel.hidden .panel-content{
            display:none;
        }
        .control-panel b{color:#ff3366;font-size:18px;font-weight:800}
        .toggle-btn{margin:9px 0;padding:11px 16px;border:none;border-radius:12px;
            font-weight:bold;cursor:pointer;width:100%;transition:all .3s;font-size:14px;
            box-sizing:border-box;}
        .btn-real{background:#d32f2f;color:white}
        .btn-fake{background:#1976d2;color:white}
        .btn-lines{background:#444;color:white}
        .btn-active{box-shadow:0 0 0 3px #fff,0 0 15px rgba(255,51,102,0.6)!important;transform:scale(1.05);}
        .info-text{font-size:13px;color:#aaa;margin:14px 0 10px;line-height:1.6;}
        .search-box{
            width:100%;padding:11px 14px;margin:10px 0;
            border:1px solid #444;border-radius:12px;background:#222;color:#fff;
            font-size:14px;outline:none;transition:border 0.3s;
            box-sizing:border-box;
        }
        .search-box:focus{border-color:#4fc3f7;}
        .footer-links{margin-top:12px;}
        .footer-links a{color:#4fc3f7;text-decoration:none;margin:0 10px;font-weight:500;font-size:13px;}
        .footer-links a:hover{text-decoration:underline;}
        .hide-toggle{
            color:#888;font-size:12px;cursor:pointer;font-weight:600;
            text-decoration:none;display:inline-block;margin-top:8px;
        }
        .hide-toggle:hover{color:#fff;}
        .modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.8);
                z-index:2000;align-items:center;justify-content:center;padding:20px;}
        .modal-content{background:#111;border:1px solid #333;padding:30px;border-radius:16px;max-width:500px;width:100%;
                        box-shadow:0 10px 50px rgba(0,0,0,0.7);color:#ddd;line-height:1.7;font-size:15px;}
        .close-modal{position:absolute;top:15px;right:25px;font-size:32px;color:#666;cursor:pointer;}
        .close-modal:hover{color:#fff;}

        @media (max-width: 768px) {
            .page-title{
                padding:12px 15px;
            }
            .page-title h1{
                font-size:18px;
            }
            .page-title .subtitle{
                font-size:11px;
            }
            .control-panel {
                bottom:10px;right:10px;left:10px;
                max-width:none;
                padding:12px 14px;font-size:13px;
            }
            .control-panel b{font-size:16px;}
            .toggle-btn{padding:10px 14px;font-size:13px;margin:8px 0;}
            .search-box{padding:10px 12px;font-size:13px;}
            .info-text{font-size:12px;margin:12px 0 8px;}
            .footer-links{font-size:12px;}
            .footer-links a{margin:0 8px;}
            .modal-content{padding:20px;font-size:14px;}
        }
    </style>
</head>
<body>

<div class="page-title">
    <h1>XPOSED</h1>
    <div class="subtitle">X Accounts Faking Their Location</div>
</div>

<div class="control-panel">
    <div><b>LEGEND</b> – <?= count($accounts) ?> accounts</div>
    <a href="#" class="hide-toggle" id="toggleLegend">Hide Legend</a>
    
    <div class="panel-content">
        <button id="showReal"  class="toggle-btn btn-real">Real Locations (Red)</button>
        <button id="showFake"  class="toggle-btn btn-fake">Fake Locations (Blue)</button>
        <button id="showLines" class="toggle-btn btn-lines">Connection Lines</button>

        <input type="text" id="searchBox" class="search-box" placeholder="Search by city, country, @username, or followers..." autocomplete="off">

        <div class="info-text">
            <strong>Real locations shown by default</strong><br>
            Type to instantly filter pins
        </div>

        <div class="footer-links">
            <a href="#" id="openAbout">About</a> • 
            <a href="#" id="openFilter">Filter</a> • 
            <a href="https://github.com/yourusername/xposed" target="_blank">Source</a>
        </div>
    </div>
</div>

<!-- About Modal -->
<div class="modal" id="aboutModal">
    <div class="modal-content">
        <span class="close-modal" id="closeModal">×</span>
        <h2 style="color:#ff3366;margin-top:0">XPOSED</h2>
	<p>This map tracks X (Twitter) accounts exposed for faking their location using the Nov 2025 country flag feature. It is open source and automatically updated daily.</p>
        <p>Data updated daily from public exposure threads. All data (incl coordinates) from X itself (via Grok). If you think you've been mistakenly included, complain to Grok, not us.</p>
        <p>Created by <a href="https://x.com/h45hb4ng">@h45hb4ng</a> and <a href="https://x.com/aleph2zed">@aleph2zed</a></p>
    </div>
</div>

<div id="map"></div>

<script>
const accounts = <?= json_encode($accounts, JSON_NUMERIC_CHECK) ?>;

const map = L.map('map').setView([25, 0], 3);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

const realMarkers = L.layerGroup();
const fakeCluster = L.markerClusterGroup({ maxClusterRadius: 60 });
const connectionLines = L.layerGroup();

// Store references for filtering
const allRealMarkers = [];
const allBlueMarkers = [];
const allLines = [];

map.addLayer(realMarkers);

accounts.forEach(acc => {
    const realCity = acc.real_city && acc.real_city !== 'Unknown' ? acc.real_city : 'Unknown Location';
    const searchText = `${acc.name} ${realCity} ${acc.followers} ${acc.type}`.toLowerCase();

    const popup = `
        <div style="min-width:250px;font-size:15px;">
            <b style="font-size:19px;color:#d32f2f;">${acc.name}</b><br>
            <strong>Real Location:</strong> ${realCity}<br>
            <strong>Fake Claimed:</strong> Gaza Strip / USA<br>
            <small>${parseFloat(acc.real_lat).toFixed(4)}, ${parseFloat(acc.real_long).toFixed(4)}</small><br>
            Exposed: ${acc.exp_date}<br>
            Type: ${acc.type}<br>
            Followers: <b>${acc.followers}</b>
        </div>`;

    // Red marker
    const red = L.circleMarker([acc.real_lat, acc.real_long], {
        radius: 9, color: '#000', weight: 2, fillColor: '#d32f2f', fillOpacity: 0.9
    }).bindPopup(popup);
    red.searchText = searchText;
    red.addTo(realMarkers);
    allRealMarkers.push(red);

    // Blue marker
    const blue = L.circleMarker([acc.fake_lat, acc.fake_long], {
        radius: 9, color: '#000', weight: 2, fillColor: '#1976d2', fillOpacity: 0.9
    }).bindPopup(popup);
    blue.searchText = searchText;
    fakeCluster.addLayer(blue);
    allBlueMarkers.push(blue);

    // Line
    const line = L.polyline([[acc.real_lat, acc.real_long], [acc.fake_lat, acc.fake_long]], {
        color: '#ff9800', weight: 2, opacity: 0.6, dashArray: '12,8'
    });
    line.searchText = searchText;
    line.addTo(connectionLines);
    allLines.push(line);
});

// Live Search
document.getElementById('searchBox').addEventListener('input', function(e) {
    const term = e.target.value.toLowerCase().trim();
    
    // Filter real markers
    allRealMarkers.forEach(m => {
        if (term === '' || m.searchText.includes(term)) {
            if (!realMarkers.hasLayer(m)) realMarkers.addLayer(m);
        } else {
            if (realMarkers.hasLayer(m)) realMarkers.removeLayer(m);
        }
    });

    // Filter blue markers (rebuild cluster)
    fakeCluster.clearLayers();
    allBlueMarkers.forEach(m => {
        if (term === '' || m.searchText.includes(term)) {
            fakeCluster.addLayer(m);
        }
    });

    // Filter lines
    connectionLines.clearLayers();
    allLines.forEach(l => {
        if (term === '' || l.searchText.includes(term)) {
            connectionLines.addLayer(l);
        }
    });
});

// Toggle buttons
document.getElementById('showReal').onclick = function() {
    map.hasLayer(realMarkers) ? map.removeLayer(realMarkers) : map.addLayer(realMarkers);
    this.classList.toggle('btn-active');
};
document.getElementById('showFake').onclick = function() {
    map.hasLayer(fakeCluster) ? map.removeLayer(fakeCluster) : map.addLayer(fakeCluster);
    this.classList.toggle('btn-active');
};
document.getElementById('showLines').onclick = function() {
    map.hasLayer(connectionLines) ? map.removeLayer(connectionLines) : map.addLayer(connectionLines);
    this.classList.toggle('btn-active');
};

// Toggle legend visibility
document.getElementById('toggleLegend').onclick = function(e) {
    e.preventDefault();
    const panel = document.querySelector('.control-panel');
    panel.classList.toggle('hidden');
    this.textContent = panel.classList.contains('hidden') ? 'Show Legend' : 'Hide Legend';
};

// Modal
document.getElementById('openAbout').onclick = e => { e.preventDefault(); document.getElementById('aboutModal').style.display = 'flex'; };
document.getElementById('closeModal').onclick = () => document.getElementById('aboutModal').style.display = 'none';
window.onclick = e => { if (e.target === document.getElementById('aboutModal')) document.getElementById('aboutModal').style.display = 'none'; };

// Filter link opens the box
document.getElementById('openFilter').onclick = e => { e.preventDefault(); document.getElementById('searchBox').focus(); };

// Fit map
if (accounts.length) {
    const bounds = L.latLngBounds(accounts.flatMap(a => [[a.real_lat,a.real_long],[a.fake_lat,a.fake_long]]));
    const isMobile = window.innerWidth <= 768;
    
    if (isMobile) {
        // For mobile, set a specific zoom level instead of fitBounds
        const center = bounds.getCenter();
        map.setView(center, 2); // Start at zoom level 4 on mobile
    } else {
        map.fitBounds(bounds, {padding: [80, 80], maxZoom: 10});
    }
}
</script>
</body>
</html>
