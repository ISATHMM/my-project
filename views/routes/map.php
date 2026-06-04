<?php 
// Permission checking is already done by RouteController
// Data is passed from controller: $route, $allRoutes

// Sri Lanka location database with coordinates
$sriLankaLocations = [
    'Colombo' => ['lat' => 6.9271, 'lng' => 80.7789],
    'Kandy' => ['lat' => 7.2906, 'lng' => 80.6337],
    'Galle' => ['lat' => 6.0535, 'lng' => 80.2213],
    'Jaffna' => ['lat' => 9.6615, 'lng' => 80.0255],
    'Batticaloa' => ['lat' => 7.7081, 'lng' => 81.6924],
    'Anuradhapura' => ['lat' => 8.3262, 'lng' => 80.4165],
    'Negombo' => ['lat' => 7.2064, 'lng' => 79.8581],
    'Matara' => ['lat' => 5.7485, 'lng' => 80.5353],
    'Nuwara Eliya' => ['lat' => 6.9271, 'lng' => 80.7789],
    'Trincomalee' => ['lat' => 8.5711, 'lng' => 81.2335],
    'Dambulla' => ['lat' => 7.8628, 'lng' => 80.6552],
    'Ratnapura' => ['lat' => 6.6997, 'lng' => 80.3997],
    'Mannar' => ['lat' => 8.9833, 'lng' => 79.9167],
    'Vavuniya' => ['lat' => 8.7547, 'lng' => 80.4976],
    'Ampara' => ['lat' => 7.3000, 'lng' => 81.6833],
    'Maturai' => ['lat' => 6.1667, 'lng' => 81.3333],
    'Kalutara' => ['lat' => 6.5897, 'lng' => 80.3267],
    'Moratuwa' => ['lat' => 6.8065, 'lng' => 80.6426],
    'Kegalle' => ['lat' => 7.2548, 'lng' => 80.8498],
    'Kurunegala' => ['lat' => 7.4863, 'lng' => 80.3635],
    'Avissawella' => ['lat' => 6.8333, 'lng' => 80.5667],
    'Gampaha' => ['lat' => 7.0950, 'lng' => 80.1140],
    'Puttalam' => ['lat' => 8.0281, 'lng' => 79.8347],
    'Chilaw' => ['lat' => 7.5833, 'lng' => 79.8167],
    'Polonnaruwa' => ['lat' => 7.9406, 'lng' => 81.0081],
    'Habarana' => ['lat' => 7.9167, 'lng' => 80.8500],
    'Sigiriya' => ['lat' => 7.9581, 'lng' => 80.7597],
    'Nalla' => ['lat' => 6.5203, 'lng' => 80.3803],
    'Hikkaduwa' => ['lat' => 6.1464, 'lng' => 80.1196],
    'Unawatuna' => ['lat' => 6.0240, 'lng' => 80.2424],
    'Mirissa' => ['lat' => 5.9490, 'lng' => 80.4732],
    'Weligama' => ['lat' => 5.9639, 'lng' => 80.4266],
    'Arasady' => ['lat' => 7.7833, 'lng' => 81.1667],
    'Kallady' => ['lat' => 7.7500, 'lng' => 81.3000],
    'Manchanthoduwai' => ['lat' => 7.6167, 'lng' => 81.8500],
    'Kilinochchi' => ['lat' => 9.3667, 'lng' => 80.4000],
    'Sampoor' => ['lat' => 8.6667, 'lng' => 81.6833],
    'Mullaitivu' => ['lat' => 8.3000, 'lng' => 81.9000],
    'Colombo Fort' => ['lat' => 6.9327, 'lng' => 80.8474],
    'Colombo City Center' => ['lat' => 6.9271, 'lng' => 80.7789],
    'Mount Lavinia' => ['lat' => 6.8408, 'lng' => 80.7647],
    'Dehiwala' => ['lat' => 6.8292, 'lng' => 80.7564],
    'Ratmalana' => ['lat' => 6.8237, 'lng' => 80.7356],
    'Panadura' => ['lat' => 6.7342, 'lng' => 80.5260],
    'Bentota' => ['lat' => 6.4235, 'lng' => 80.2994],
];
?>
<?php include __DIR__ . '/../layout/header.php'; ?>
<?php include __DIR__ . '/../layout/sidebar.php'; ?>

<div class="col-md-10 p-4">
    <div class="d-flex justify-content-between mb-3">
        <h2><i class="bi bi-map"></i> Route Map View</h2>
        <a href="index.php?controller=route&action=index" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
    </div>
    
    <div class="card mb-3">
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <label for="route_select" class="form-label"><i class="bi bi-funnel"></i> Select Route:</label>
                    <select class="form-select" id="route_select" onchange="loadRouteMap(this.value)">
                        <option value="">-- Select a Route --</option>
                        <?php if (!empty($allRoutes)): ?>
                            <?php foreach ($allRoutes as $r): ?>
                                <option value="<?= $r['route_id'] ?>" <?= $route && $route['route_id'] == $r['route_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($r['route_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Map Controls</label>
                    <div>
                        <button class="btn btn-sm btn-info" onclick="zoomIn()"><i class="bi bi-zoom-in"></i></button>
                        <button class="btn btn-sm btn-info" onclick="zoomOut()"><i class="bi bi-zoom-out"></i></button>
                        <button class="btn btn-sm btn-outline-info" onclick="fitToRoute()"><i class="bi bi-arrows-fullscreen"></i> Fit Route</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Route Info Panel -->
    <div class="card mb-3">
        <div class="card-header">
            <h5 class="mb-0">Route Information</h5>
        </div>
        <div class="card-body" id="route_info" style="display: none;">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Start Point:</strong> <span id="route_start"></span></p>
                    <p><strong>End Point:</strong> <span id="route_end"></span></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Total Distance:</strong> <span id="route_distance"></span></p>
                    <p><strong>Estimated Duration:</strong> <span id="route_duration"></span></p>
                </div>
            </div>
            <div class="row" id="stops_section" style="display: none;">
                <div class="col-md-12">
                    <p><strong>Intermediate Stops:</strong></p>
                    <div id="route_stops" class="list-group"></div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-body p-0" style="position: relative;">
            <div id="map" style="width: 100%; height: 600px; border-radius: 5px; background: #f0f0f0;"></div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>

<script>
    // Location database from PHP
    const locations = <?= json_encode($sriLankaLocations) ?>;
    let map;
    let markers = [];
    let polyline;
    let routeGroup;

    // Smart location matching function
    function findCoordinates(locationName) {
        if (!locationName) return null;
        
        locationName = locationName.trim();
        
        // Try exact match first
        if (locations[locationName]) {
            return locations[locationName];
        }
        
        // Try case-insensitive match
        for (let loc in locations) {
            if (loc.toLowerCase() === locationName.toLowerCase()) {
                return locations[loc];
            }
        }
        
        // Try partial match
        const nameLower = locationName.toLowerCase();
        for (let loc in locations) {
            if (loc.toLowerCase().includes(nameLower) || nameLower.includes(loc.toLowerCase())) {
                return locations[loc];
            }
        }
        
        return null;
    }

    function initMap() {
        // Initialize Leaflet map centered on Sri Lanka
        map = L.map('map').setView([7.8731, 80.7718], 9);
        
        // Add OpenStreetMap tile layer (no API key needed!)
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19,
            minZoom: 7
        }).addTo(map);

        routeGroup = L.featureGroup().addTo(map);
        console.log('Leaflet map initialized successfully');
    }

    function loadRouteMap(routeId) {
        if (!routeId) {
            document.getElementById('route_info').style.display = 'none';
            clearMap();
            return;
        }

        // Fetch route data from server
        fetch('index.php?controller=route&action=apiGetRouteDetails&id=' + routeId)
            .then(response => response.json())
            .then(data => {
                console.log('Route data received:', data);
                if (data.success || data.route_id) {
                    displayRoute(data);
                } else {
                    alert('Error loading route: ' + (data.error || 'Unknown error'));
                }
            })
            .catch(error => {
                console.error('Error fetching route:', error);
                alert('Failed to load route data');
            });
    }

    function displayRoute(routeData) {
        clearMap();
        
        const waypoints = routeData.waypoints || [];
        if (waypoints.length === 0) {
            alert('No waypoints found for this route');
            return;
        }

        let coordinatesFound = 0;
        const markerArray = [];

        // Process each waypoint
        waypoints.forEach((waypoint, index) => {
            const coords = findCoordinates(waypoint.location);
            
            if (coords) {
                coordinatesFound++;
                const latlng = L.latLng(coords.lat, coords.lng);
                
                // Determine marker color
                let color = '#FFC107'; // Gold for stops
                let label = '';
                
                if (waypoint.type === 'start') {
                    color = '#4CAF50'; // Green
                    label = 'S';
                } else if (waypoint.type === 'end') {
                    color = '#F44336'; // Red
                    label = 'E';
                } else {
                    label = (waypoint.order || index).toString();
                }

                // Create custom marker
                const markerIcon = L.divIcon({
                    html: `<div style="background-color: ${color}; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; border: 3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3); font-size: 14px;">${label}</div>`,
                    iconSize: [40, 40],
                    className: 'custom-marker'
                });

                const marker = L.marker(latlng, { icon: markerIcon })
                    .bindPopup(`<strong>${waypoint.location}</strong><br>Type: ${waypoint.type}<br>Coordinates: ${coords.lat.toFixed(4)}, ${coords.lng.toFixed(4)}`)
                    .addTo(routeGroup);

                markerArray.push({ marker, latlng, order: waypoint.order || index });
            } else {
                console.warn('Could not find coordinates for:', waypoint.location);
            }
        });

        // Sort by order and draw polyline
        markerArray.sort((a, b) => a.order - b.order);
        const latlngs = markerArray.map(m => m.latlng);

        if (latlngs.length > 1) {
            polyline = L.polyline(latlngs, {
                color: '#2196F3',
                weight: 4,
                opacity: 0.8,
                dashArray: '5, 5'
            }).addTo(routeGroup);
        }

        // Fit bounds to show all markers
        if (markerArray.length > 0) {
            const bounds = L.latLngBounds(latlngs);
            map.fitBounds(bounds, { padding: [50, 50] });
        }

        // Update route info
        document.getElementById('route_start').textContent = routeData.start_point || 'N/A';
        document.getElementById('route_end').textContent = routeData.end_point || 'N/A';
        document.getElementById('route_distance').textContent = routeData.total_distance || 'N/A';
        document.getElementById('route_duration').textContent = routeData.estimated_duration || 'N/A';

        if (routeData.intermediate_stops && routeData.intermediate_stops.length > 0) {
            const stopsHtml = routeData.intermediate_stops
                .map((stop, idx) => `<span class="badge bg-warning text-dark me-2 mb-2">${idx + 1}. ${stop}</span>`)
                .join('');
            document.getElementById('route_stops').innerHTML = stopsHtml;
            document.getElementById('stops_section').style.display = 'block';
        } else {
            document.getElementById('stops_section').style.display = 'none';
        }

        document.getElementById('route_info').style.display = 'block';

        console.log(`Route displayed successfully. ${coordinatesFound}/${waypoints.length} waypoints found`);
    }

    function clearMap() {
        routeGroup.clearLayers();
        markers = [];
    }

    function zoomIn() {
        map.zoomIn();
    }

    function zoomOut() {
        map.zoomOut();
    }

    function fitToRoute() {
        if (routeGroup.getLayers().length === 0) return;
        map.fitBounds(routeGroup.getBounds(), { padding: [50, 50] });
    }

    // Initialize map when page loads
    document.addEventListener('DOMContentLoaded', function() {
        initMap();
        
        <?php if ($route): ?>
            document.getElementById('route_select').value = <?= $route['route_id'] ?>;
            loadRouteMap(<?= $route['route_id'] ?>);
        <?php endif; ?>
    });
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>
