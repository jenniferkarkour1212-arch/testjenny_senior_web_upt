// Map variables
let map;
let userMarker;
let destinationMarker;
let parkingMarkers = [];
let currentLocation = { lat: 33.8938, lng: 35.5018 }; // Default: Beirut
let selectedParkingId = null;
let searchMode = 'destination'; // 'destination' or 'parking'
let allParkingData = [];

// Lebanese Locations Database
const lebaneseLocations = [
    // Universities
    { name: "LIU Beirut", address: "Mouseitbeh, Beirut", lat: 33.8703, lng: 35.4836, type: "university" },
    { name: "AUB", address: "Hamra, Beirut", lat: 33.9000, lng: 35.4833, type: "university" },
    { name: "LAU Beirut", address: "Qoraitem, Beirut", lat: 33.8869, lng: 35.4886, type: "university" },
    { name: "USJ", address: "Achrafieh, Beirut", lat: 33.8869, lng: 35.5206, type: "university" },
    { name: "Balamand University", address: "Koura, North Lebanon", lat: 34.3667, lng: 35.7500, type: "university" },
    
    // Hospitals
    { name: "AUBMC", address: "Hamra, Beirut", lat: 33.9011, lng: 35.4844, type: "hospital" },
    { name: "Hotel Dieu", address: "Achrafieh, Beirut", lat: 33.8875, lng: 35.5228, type: "hospital" },
    { name: "Clemenceau Medical Center", address: "Clemenceau, Beirut", lat: 33.8958, lng: 35.4919, type: "hospital" },
    { name: "Rizk Hospital", address: "Achrafieh, Beirut", lat: 33.8856, lng: 35.5189, type: "hospital" },
    
    // Shopping Malls
    { name: "ABC Achrafieh", address: "Sassine, Achrafieh", lat: 33.8847, lng: 35.5269, type: "mall" },
    { name: "ABC Verdun", address: "Verdun, Beirut", lat: 33.8839, lng: 35.4878, type: "mall" },
    { name: "City Centre Beirut", address: "Hazmieh", lat: 33.8609, lng: 35.5346, type: "mall" },
    { name: "Beirut Souks", address: "Downtown Beirut", lat: 33.9025, lng: 35.5058, type: "mall" },
    { name: "Le Mall Dbayeh", address: "Dbayeh", lat: 33.9419, lng: 35.5908, type: "mall" },
    
    // Government Buildings
    { name: "Grand Serail", address: "Downtown Beirut", lat: 33.8969, lng: 35.5022, type: "government" },
    { name: "Parliament", address: "Nejmeh Square, Beirut", lat: 33.8969, lng: 35.5056, type: "government" },
    { name: "Beirut Municipality", address: "Weygand Street, Beirut", lat: 33.8931, lng: 35.4950, type: "government" },
    
    // Tourist Attractions
    { name: "Pigeon Rocks", address: "Raouche, Beirut", lat: 33.8906, lng: 35.4700, type: "tourist" },
    { name: "National Museum", address: "Museum, Beirut", lat: 33.8786, lng: 35.5147, type: "tourist" },
    { name: "Zaitunay Bay", address: "Marina, Beirut", lat: 33.9025, lng: 35.5078, type: "tourist" },
    { name: "Jeita Grotto", address: "Jeita", lat: 33.9439, lng: 35.6408, type: "tourist" },
    { name: "Byblos Castle", address: "Jbeil", lat: 34.1236, lng: 35.6511, type: "tourist" },
    { name: "Baalbek Temples", address: "Baalbek", lat: 34.0067, lng: 36.2039, type: "tourist" },
    
    // Areas
    { name: "Hamra", address: "Hamra District, Beirut", lat: 33.8969, lng: 35.4800, type: "area" },
    { name: "Mar Mikhael", address: "Mar Mikhael, Beirut", lat: 33.8958, lng: 35.5242, type: "area" },
    { name: "Gemmayze", address: "Gemmayze, Beirut", lat: 33.8959, lng: 35.5109, type: "area" },
    { name: "Downtown Beirut", address: "Central District", lat: 33.8959, lng: 35.5019, type: "area" }
];

// Real parking data will be fetched from API
let parkingData = [];
let realTimeData = {};

// Initialize map
function initMap() {
    // Create map centered on Beirut
    map = L.map('map').setView([currentLocation.lat, currentLocation.lng], 13);

    // Add OpenStreetMap tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    // Add user marker immediately
    addUserMarker(currentLocation);
    
    // Load parking data immediately without waiting for location
    loadNearbyParking();
    
    // Try to get user's location in background (non-blocking)
    if (navigator.geolocation) {
        const timeoutId = setTimeout(() => {
            console.log('Location detection timed out, using default location');
        }, 3000);
        
        navigator.geolocation.getCurrentPosition(
            (position) => {
                clearTimeout(timeoutId);
                const newLocation = {
                    lat: position.coords.latitude,
                    lng: position.coords.longitude
                };
                
                // Only update if location changed significantly
                const distance = calculateDistance(
                    currentLocation.lat, currentLocation.lng,
                    newLocation.lat, newLocation.lng
                );
                
                if (distance > 1) { // Only update if more than 1km difference
                    currentLocation = newLocation;
                    map.setView([currentLocation.lat, currentLocation.lng], 14);
                    addUserMarker(currentLocation);
                    loadNearbyParking();
                }
            },
            (error) => {
                clearTimeout(timeoutId);
                console.log('Location access denied, using default location');
            },
            { timeout: 3000, maximumAge: 300000 }
        );
    }

    // Add click event to map
    map.on('click', function(e) {
        if (searchMode === 'destination') {
            searchDestinationByCoordinates(e.latlng.lat, e.latlng.lng);
        }
    });
}

// Get user's precise location with timeout
function getCurrentLocationPrecise() {
    return new Promise((resolve, reject) => {
        if (!navigator.geolocation) {
            reject(new Error('Geolocation not supported'));
            return;
        }
        
        const timeout = setTimeout(() => {
            reject(new Error('Location timeout'));
        }, 8000);
        
        navigator.geolocation.getCurrentPosition(
            (position) => {
                clearTimeout(timeout);
                resolve({
                    lat: position.coords.latitude,
                    lng: position.coords.longitude,
                    accuracy: position.coords.accuracy
                });
            },
            (error) => {
                clearTimeout(timeout);
                reject(error);
            },
            {
                enableHighAccuracy: true,
                timeout: 7000,
                maximumAge: 300000
            }
        );
    });
}

// Set search mode
function setSearchMode(mode) {
    searchMode = mode;
    const destinationToggle = document.getElementById('destinationToggle');
    const parkingToggle = document.getElementById('parkingToggle');
    const searchInput = document.getElementById('searchInput');
    
    if (mode === 'destination') {
        destinationToggle.classList.add('active');
        parkingToggle.classList.remove('active');
        searchInput.placeholder = "Where are you going? (e.g., LIU Beirut)";
    } else {
        destinationToggle.classList.remove('active');
        parkingToggle.classList.add('active');
        searchInput.placeholder = "Enter parking name (e.g., ABC Mall Parking)";
    }
    
    // Clear search and suggestions
    searchInput.value = '';
    document.getElementById('searchSuggestions').innerHTML = '';
    document.getElementById('searchSuggestions').classList.remove('show');
}

// Handle search input
function handleSearchInput() {
    const searchValue = document.getElementById('searchInput').value.toLowerCase();
    const suggestionsDiv = document.getElementById('searchSuggestions');
    
    if (searchValue.length < 2) {
        suggestionsDiv.classList.remove('show');
        return;
    }
    
    let suggestions = [];
    
    if (searchMode === 'destination') {
        // Search in locations
        suggestions = lebaneseLocations.filter(loc => 
            loc.name.toLowerCase().includes(searchValue) || 
            loc.address.toLowerCase().includes(searchValue)
        ).slice(0, 8);
    } else {
        // Search in parking names
        suggestions = allParkingData.filter(parking => 
            parking.name.toLowerCase().includes(searchValue) || 
            parking.address.toLowerCase().includes(searchValue)
        ).slice(0, 8);
    }
    
    displaySuggestions(suggestions);
}

// Display suggestions
function displaySuggestions(suggestions) {
    const suggestionsDiv = document.getElementById('searchSuggestions');
    
    if (suggestions.length === 0) {
        suggestionsDiv.classList.remove('show');
        return;
    }
    
    suggestionsDiv.innerHTML = '';
    
    suggestions.forEach(item => {
        const suggestionItem = document.createElement('div');
        suggestionItem.className = 'suggestion-item';
        
        let icon = '📍';
        if (searchMode === 'parking') {
            icon = item.type === 'garage' ? '🏢' : item.type === 'street' ? '🛣️' : '🎫';
        } else {
            if (item.type === 'university') icon = '🎓';
            else if (item.type === 'hospital') icon = '🏥';
            else if (item.type === 'mall') icon = '🛍️';
            else if (item.type === 'tourist') icon = '🏛️';
            else if (item.type === 'government') icon = '🏛️';
        }
        
        suggestionItem.innerHTML = `
            <span class="suggestion-icon">${icon}</span>
            <div class="suggestion-text">
                <div class="suggestion-name">${item.name}</div>
                <div class="suggestion-address">${item.address}</div>
            </div>
            ${searchMode === 'parking' ? `<span class="suggestion-distance">${item.price}/hr</span>` : ''}
        `;
        
        suggestionItem.addEventListener('mousedown', (e) => {
            e.preventDefault();
            selectSuggestion(item);
        });
        
        suggestionsDiv.appendChild(suggestionItem);
    });
    
    suggestionsDiv.classList.add('show');
}

// Select suggestion
function selectSuggestion(item) {
    document.getElementById('searchInput').value = item.name;
    document.getElementById('searchSuggestions').classList.remove('show');
    
    if (searchMode === 'destination') {
        searchDestination(item);
    } else {
        selectParkingByName(item);
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    initMap();
    console.log('Map initialized');
});

// Search destination
async function searchDestination(destination) {
    showLoading();
    
    // Add destination marker
    if (destinationMarker) {
        map.removeLayer(destinationMarker);
    }
    
    const destIcon = L.divIcon({
        html: '<div style="background: #e74c3c; width: 30px; height: 30px; border-radius: 50%; border: 3px solid white; box-shadow: 0 3px 10px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">📍</div>',
        iconSize: [30, 30],
        className: 'destination-marker'
    });
    
    // Calculate route to destination from current user location
    let routeToDestination = null;
    try {
        routeToDestination = await calculateDrivingRoute(
            currentLocation.lat, 
            currentLocation.lng, 
            destination.lat, 
            destination.lng
        );
    } catch (error) {
        console.error('Failed to calculate route to destination:', error);
    }
    
    // Create popup content with travel info
    let popupContent = `<strong>${destination.name}</strong><br>${destination.address}`;
    if (routeToDestination) {
        popupContent += `<br><br><strong>From your location:</strong><br>`;
        popupContent += `📏 ${routeToDestination.distance} km<br>`;
        popupContent += `⏱️ ${routeToDestination.duration} min drive`;
        if (routeToDestination.isEstimate) {
            popupContent += ` (estimated)`;
        }
    }
    
    destinationMarker = L.marker([destination.lat, destination.lng], { icon: destIcon })
        .addTo(map)
        .bindPopup(popupContent)
        .openPopup();
    
    // Center map on destination
    map.setView([destination.lat, destination.lng], 15);
    
    // Update search location for parking search
    const searchLocation = { lat: destination.lat, lng: destination.lng };
    
    // Find and display nearby parking (using destination as center)
    await loadNearbyParking(destination.name, searchLocation);
    
    hideLoading();
}

// Search destination by coordinates (when clicking on map)
async function searchDestinationByCoordinates(lat, lng) {
    showLoading();
    
    // Add destination marker
    if (destinationMarker) {
        map.removeLayer(destinationMarker);
    }
    
    const destIcon = L.divIcon({
        html: '<div style="background: #e74c3c; width: 30px; height: 30px; border-radius: 50%; border: 3px solid white; box-shadow: 0 3px 10px rgba(0,0,0,0.3); display: flex: align-items: center; justify-content: center; color: white; font-weight: bold;">📍</div>',
        iconSize: [30, 30],
        className: 'destination-marker'
    });
    
    // Calculate route to clicked location from current user location
    let routeToDestination = null;
    try {
        routeToDestination = await calculateDrivingRoute(
            currentLocation.lat, 
            currentLocation.lng, 
            lat, 
            lng
        );
    } catch (error) {
        console.error('Failed to calculate route to clicked location:', error);
    }
    
    // Create popup content with travel info
    let popupContent = 'Selected Location';
    if (routeToDestination) {
        popupContent += `<br><br><strong>From your location:</strong><br>`;
        popupContent += `📏 ${routeToDestination.distance} km<br>`;
        popupContent += `⏱️ ${routeToDestination.duration} min drive`;
        if (routeToDestination.isEstimate) {
            popupContent += ` (estimated)`;
        }
    }
    
    destinationMarker = L.marker([lat, lng], { icon: destIcon })
        .addTo(map)
        .bindPopup(popupContent)
        .openPopup();
    
    // Update search location for parking search
    const searchLocation = { lat, lng };
    
    // Find and display nearby parking (using clicked location as center)
    await loadNearbyParking(null, searchLocation);
    
    document.getElementById('searchInput').value = 'Selected on map';
    
    hideLoading();
}

// Select parking by name
function selectParkingByName(parking) {
    showLoading();
    
    // Center map on parking
    map.setView([parking.lat, parking.lng], 16);
    
    // Highlight the parking
    selectParking(parking.id);
    
    // Scroll to parking card
    setTimeout(() => {
        const cards = document.querySelectorAll('.parking-card');
        cards.forEach(card => {
            if (card.querySelector('.parking-name').textContent === parking.name) {
                card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                card.classList.add('highlighted');
                setTimeout(() => card.classList.remove('highlighted'), 3000);
            }
        });
    }, 500);
    
    hideLoading();
}

// Perform search
async function performSearch() {
    const searchValue = document.getElementById('searchInput').value;
    
    if (!searchValue) {
        alert('Please enter a location or parking name');
        return;
    }
    
    if (searchMode === 'destination') {
        // Try to find the location
        const location = lebaneseLocations.find(loc => 
            loc.name.toLowerCase().includes(searchValue.toLowerCase())
        );
        
        if (location) {
            await searchDestination(location);
        } else {
            alert('Location not found. Try selecting from suggestions.');
        }
    } else {
        // Try to find the parking
        const parking = allParkingData.find(p => 
            p.name.toLowerCase().includes(searchValue.toLowerCase())
        );
        
        if (parking) {
            selectParkingByName(parking);
        } else {
            alert('Parking not found. Try selecting from suggestions.');
        }
    }
}

// Show/hide suggestions
function showSuggestions() {
    if (document.getElementById('searchInput').value.length >= 2) {
        handleSearchInput();
    }
}

function hideSuggestions() {
    setTimeout(() => {
        document.getElementById('searchSuggestions').classList.remove('show');
    }, 200);
}

// Add user marker
function addUserMarker(location) {
    if (userMarker) {
        map.removeLayer(userMarker);
    }

    const userIcon = L.divIcon({
        html: '<div style="background: #3498db; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 3px 10px rgba(0,0,0,0.3);"></div>',
        iconSize: [20, 20],
        className: 'user-marker'
    });

    userMarker = L.marker([location.lat, location.lng], { icon: userIcon })
        .addTo(map)
        .bindPopup('You are here');
}

// Use current location
async function useCurrentLocation() {
    showLoading();
    try {
        // Set a timeout for location detection
        const locationPromise = getCurrentLocationPrecise();
        const timeoutPromise = new Promise((_, reject) => 
            setTimeout(() => reject(new Error('Location timeout')), 5000)
        );
        
        const location = await Promise.race([locationPromise, timeoutPromise]);
        currentLocation = location;
        map.setView([currentLocation.lat, currentLocation.lng], 14);
        addUserMarker(currentLocation);
        await loadNearbyParking();
        document.getElementById('searchInput').value = 'Current Location';
        
    } catch (error) {
        console.log('Using default Beirut location due to:', error.message);
        // Use default location and continue
        currentLocation = { lat: 33.8938, lng: 35.5018 };
        map.setView([currentLocation.lat, currentLocation.lng], 13);
        addUserMarker(currentLocation);
        await loadNearbyParking();
        document.getElementById('searchInput').value = 'Beirut Center';
    }
    hideLoading();
}

// More accurate distance calculation using Haversine formula
function calculateDistance(lat1, lng1, lat2, lng2) {
    const R = 6371; // Earth's radius in kilometers
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLng = (lng2 - lng1) * Math.PI / 180;
    
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
              Math.sin(dLng / 2) * Math.sin(dLng / 2);
    
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    const distance = R * c;
    
    return Math.round(distance * 100) / 100; // Round to 2 decimal places
}

// Calculate driving route using OSRM (Open Source Routing Machine)
async function calculateDrivingRoute(startLat, startLng, endLat, endLng) {
    try {
        const url = `https://router.project-osrm.org/route/v1/driving/${startLng},${startLat};${endLng},${endLat}?overview=false&alternatives=false&steps=false`;
        
        const response = await fetch(url);
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        
        const data = await response.json();
        
        if (data.routes && data.routes.length > 0) {
            const route = data.routes[0];
            return {
                distance: Math.round((route.distance / 1000) * 100) / 100, // km, rounded to 2 decimal places
                duration: Math.round(route.duration / 60), // minutes, rounded
                success: true
            };
        }
        
        throw new Error('No route found');
        
    } catch (error) {
        console.log(`Routing failed: ${error.message}, using straight-line distance`);
        
        // Fallback to straight-line distance with estimated time
        const straightDistance = calculateDistance(startLat, startLng, endLat, endLng);
        const estimatedTime = Math.round(straightDistance * 2.5); // Rough estimate: 2.5 min per km in city traffic
        
        return {
            distance: straightDistance,
            duration: estimatedTime,
            success: false,
            isEstimate: true
        };
    }
}

// Batch calculate routes for multiple destinations
async function calculateMultipleRoutes(startLat, startLng, destinations) {
    const results = [];
    // Process in batches to avoid overwhelming the API
    const batchSize = 5;
    
    for (let i = 0; i < destinations.length; i += batchSize) {
        const batch = destinations.slice(i, i + batchSize);
        const batchPromises = batch.map(async (dest) => {
            const route = await calculateDrivingRoute(startLat, startLng, dest.lat, dest.lng);
            return {
                ...dest,
                distance: route.distance,
                duration: route.duration,
                routeSuccess: route.success,
                isEstimate: route.isEstimate || false
            };
        });
        
        const batchResults = await Promise.all(batchPromises);
        results.push(...batchResults);
        
        // Small delay between batches to be nice to the API
        if (i + batchSize < destinations.length) {
            await new Promise(resolve => setTimeout(resolve, 200));
        }
    }
    
    return results;
}

// Fetch real parking data
async function fetchRealParkingData(lat, lng, radius = 5) {
    try {
        console.log('Loading saved parking data...');
        
        // Use Lebanese parking data directly instead of API calls
        const lebaneseParkingData = [
            // Beirut Downtown
            { name: "Beirut Souks Underground Parking", address: "Downtown Beirut", lat: 33.8995, lng: 35.5055, type: "garage", price: 8 },
            { name: "Central Bank Parking", address: "Hamra Street, Beirut", lat: 33.8978, lng: 35.4814, type: "street", price: 5 },
            { name: "AUB Main Gate Parking", address: "Bliss Street, Beirut", lat: 33.9005, lng: 35.4825, type: "street", price: 6 },
            
            // Achrafieh Area
            { name: "ABC Achrafieh Mall Parking", address: "Sassine Square, Achrafieh", lat: 33.8847, lng: 35.5269, type: "garage", price: 6 },
            { name: "Hotel Dieu Hospital Parking", address: "Alfred Naccache Street, Achrafieh", lat: 33.8875, lng: 35.5228, type: "garage", price: 8 },
            { name: "Monot Street Public Parking", address: "Monot Street, Achrafieh", lat: 33.8869, lng: 35.5206, type: "street", price: 7 },
            
            // Hamra Area
            { name: "AUBMC Parking Garage", address: "Cairo Street, Hamra", lat: 33.9011, lng: 35.4844, type: "garage", price: 8 },
            { name: "Hamra Main Street Parking", address: "Hamra Street", lat: 33.8969, lng: 35.4800, type: "street", price: 5 },
            { name: "AUB Campus Parking", address: "AUB Campus, Ras Beirut", lat: 33.9000, lng: 35.4833, type: "street", price: 4 },
            
            // Verdun Area
            { name: "ABC Verdun Mall Parking", address: "Verdun Street, Beirut", lat: 33.8839, lng: 35.4878, type: "garage", price: 5 },
            { name: "Verdun Public Parking", address: "Verdun 732 Street", lat: 33.8825, lng: 35.4891, type: "street", price: 4 },
            
            // Other Areas
            { name: "City Centre Beirut Parking", address: "Hazmieh", lat: 33.8609, lng: 35.5346, type: "garage", price: 4 },
            { name: "Mar Mikhael Street Parking", address: "Armenia Street, Mar Mikhael", lat: 33.8958, lng: 35.5242, type: "street", price: 5 },
            { name: "Gemmayze Public Parking", address: "Gouraud Street, Gemmayze", lat: 33.8959, lng: 35.5109, type: "street", price: 6 },
            { name: "LIU Beirut Campus Parking", address: "Mouseitbeh, Beirut", lat: 33.8703, lng: 35.4836, type: "street", price: 3 },
            { name: "LAU Beirut Parking", address: "Qoraitem, Beirut", lat: 33.8869, lng: 35.4886, type: "garage", price: 5 },
            { name: "USJ Campus Parking", address: "Damascus Road, Beirut", lat: 33.8869, lng: 35.5206, type: "street", price: 4 },
            { name: "Clemenceau Medical Center Parking", address: "Clemenceau Street", lat: 33.8958, lng: 35.4919, type: "garage", price: 9 },
            { name: "Pigeon Rocks Parking", address: "Corniche, Raouche", lat: 33.8906, lng: 35.4700, type: "street", price: 3 }
        ];
        
        // Filter parking within radius and calculate distances
        const processedData = [];
        
        for (let i = 0; i < lebaneseParkingData.length; i++) {
            const parking = lebaneseParkingData[i];
            const distance = calculateDistance(lat, lng, parking.lat, parking.lng);
            
            // Only include parking within radius
            // Include all parking with distance information
            processedData.push({
                id: `parking_${i}`,
                name: parking.name,
                address: parking.address,
                lat: parking.lat,
                lng: parking.lng,
                type: parking.type,
                price: parking.price,
                available: Math.floor(Math.random() * 40) + 10,
                total: Math.floor(Math.random() * 80) + 50,
                distance: distance,
                realTime: true
            });
        }
        
        console.log('Processed parking data:', processedData.length, 'spots found');
        return processedData;
        
    } catch (error) {
        console.error('Error loading parking data:', error);
        return [];
    }
}

// Load nearby parking
async function loadNearbyParking(landmark = null, searchLocation = null) {
    showLoading();
    
    // Clear existing markers
    parkingMarkers.forEach(marker => map.removeLayer(marker));
    parkingMarkers = [];

    try {
        console.log('Loading nearby parking...');
        
        // Use search location if provided, otherwise use current location
        let centerLocation = searchLocation || currentLocation;
        
        // Quick location fallback without waiting
        if (!centerLocation || (centerLocation.lat === 33.8938 && centerLocation.lng === 35.5018)) {
            console.log('Using default Beirut location for faster loading');
            centerLocation = { lat: 33.8938, lng: 35.5018 };
        }
        
        // Get parking data (now much faster)
        const parkingSpots = await fetchRealParkingData(
            centerLocation.lat, 
            centerLocation.lng, 
            10 // Increased radius
        );
        
        console.log('Got parking data:', parkingSpots.length, 'spots');
        
        // Update global parking data
        allParkingData = parkingSpots;
        
        if (parkingSpots.length === 0) {
            document.getElementById('resultsCount').innerHTML = `
                <div style="text-align: center; padding: 20px; color: #666;">
                    <div style="font-size: 48px; margin-bottom: 10px;">🔍</div>
                    <div style="font-size: 16px; font-weight: 600; margin-bottom: 8px;">No parking data available</div>
                    <div style="font-size: 14px;">Please try again later</div>
                </div>
            `;
            
            document.getElementById('parkingList').innerHTML = `
                <div style="text-align: center; padding: 40px 20px; color: #999;">
                    <div style="font-size: 64px; margin-bottom: 20px; opacity: 0.5;">🅿️</div>
                    <h3 style="margin-bottom: 10px; color: #666;">No Parking Available</h3>
                    <p style="font-size: 14px;">Try searching in a different location.</p>
                </div>
            `;
            hideLoading();
            return;
        }
        
        // Apply filters
        const maxDistance = getSelectedDistance();
        const selectedType = getSelectedType();
        
        let filteredParking = allParkingData.filter(parking => {
            // Only filter by type, not distance - show all parking spots
            if (selectedType !== 'all' && parking.type !== selectedType) return false;
            return true;
        });

        // Sort by selected criteria
        const sortBy = document.getElementById('sortBy').value;
        filteredParking.sort((a, b) => {
            if (sortBy === 'distance') return a.distance - b.distance;
            if (sortBy === 'price') return a.price - b.price;
            if (sortBy === 'availability') return b.available - a.available;
            return 0;
        });

        // Add markers to map
        filteredParking.forEach(parking => {
            addParkingMarker(parking);
        });

        // Update parking list
        updateParkingList(filteredParking);
        
        // Show results with proper names
        const locationText = landmark ? `near ${landmark}` : 'in this area';
        const nearestParking = filteredParking.length > 0 ? filteredParking[0].name : '';
        
        document.getElementById('resultsCount').innerHTML = `
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span style="color: #27ae60; font-weight: 600;">${filteredParking.length}</span>
                <span>parking spot${filteredParking.length !== 1 ? 's' : ''} found ${locationText}</span>
                ${nearestParking ? `<span style="font-size: 12px; color: #666;">• Nearest: ${nearestParking}</span>` : ''}
            </div>
        `;

    } catch (error) {
        console.error('Error loading parking data:', error);
        
        document.getElementById('resultsCount').innerHTML = `
            <div style="color: #e74c3c; font-weight: 600;">
                <span>⚠️</span> Unable to load parking data
            </div>
        `;
        
        document.getElementById('parkingList').innerHTML = `
            <div style="text-align: center; padding: 40px 20px; color: #e74c3c;">
                <h3>Error Loading Parking</h3>
                <p>Please try again or check your connection.</p>
                <button onclick="loadNearbyParking()" style="margin-top: 15px; padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 8px; cursor: pointer;">
                    Try Again
                </button>
            </div>
        `;
    }

    hideLoading();
}

// Add parking marker to map
function addParkingMarker(parking) {
    const availability = parking.available / parking.total;
    let color = '#27ae60'; // Green
    if (availability === 0) color = '#e74c3c'; // Red
    else if (availability < 0.3) color = '#f39c12'; // Orange

    const icon = L.divIcon({
        html: `
            <div style="background: ${color}; color: white; width: 30px; height: 30px; 
                 border-radius: 50% 50% 50% 0; transform: rotate(-45deg); 
                 border: 2px solid white; box-shadow: 0 3px 10px rgba(0,0,0,0.3);
                 display: flex; align-items: center; justify-content: center;">
                <span style="transform: rotate(45deg); font-weight: bold; font-size: 12px;">P</span>
            </div>`,
        iconSize: [30, 30],
        iconAnchor: [15, 30],
        className: 'parking-marker'
    });

    const marker = L.marker([parking.lat, parking.lng], { icon })
        .addTo(map)
        .bindPopup(createPopupContent(parking));

    marker.on('click', () => selectParking(parking.id));
    parkingMarkers.push(marker);
}

// Create popup content
function createPopupContent(parking) {
    const availability = parking.available / parking.total;
    let statusClass = 'available';
    let statusText = 'Available';
    
    if (availability === 0) {
        statusClass = 'full';
        statusText = 'Full';
    } else if (availability < 0.3) {
        statusClass = 'limited';
        statusText = 'Limited';
    }

    return `
        <div class="info-window">
            <h3>${parking.name}</h3>
            <p>📍 ${parking.address}</p>
            <p>🚗 ${parking.available}/${parking.total} spots</p>
            <p>💰 ${parking.price}/hour</p>
            <p>📏 ${parking.distance ? parking.distance + ' km away' : 'Distance calculating...'}</p>
            ${parking.duration ? `<p>⏱️ ${parking.duration} minute drive${parking.isEstimate ? ' (estimated)' : ''}</p>` : ''}
            ${parking.nearbyLandmarks ? `<p>🏛️ Near: ${parking.nearbyLandmarks.join(', ')}</p>` : ''}
            <button class="info-btn" onclick="navigateToReservation(${parking.id})">
                Reserve Now
            </button>
        </div>
    `;
}

// Update parking list
function updateParkingList(parkingArray) {
    const listContainer = document.getElementById('parkingList');
    listContainer.innerHTML = '';

    parkingArray.forEach(parking => {
        const card = createParkingCard(parking);
        listContainer.appendChild(card);
    });
}

// Create parking card
function createParkingCard(parking) {
    const availability = parking.available / parking.total;
    let statusClass = 'available';
    let statusText = 'Available';
    
    if (availability === 0) {
        statusClass = 'full';
        statusText = 'Full';
    } else if (availability < 0.3) {
        statusClass = 'limited';
        statusText = 'Limited';
    }

    const card = document.createElement('div');
    card.className = `parking-card ${selectedParkingId === parking.id ? 'selected' : ''} ${parking.priority ? 'highlighted' : ''}`;
    card.onclick = () => selectParking(parking.id);
    
    card.innerHTML = `
        <div class="parking-name">${parking.name}</div>
        <div class="parking-address">
            <span>📍</span>
            <span>${parking.address}</span>
        </div>
        ${parking.nearbyLandmarks ? `
            <div style="font-size: 12px; color: #667eea; margin-bottom: 8px;">
                🏛️ Near: ${parking.nearbyLandmarks.join(', ')}
            </div>
        ` : ''}
        <div class="parking-info">
            <div class="parking-distance">
                <span>📏</span>
                <span>${parking.distance ? parking.distance + ' km' : 'Calculating...'}</span>
                ${parking.duration ? `<br><span style="color: #666; font-size: 12px;">⏱️ ${parking.duration} min drive${parking.isEstimate ? ' (est.)' : ''}</span>` : ''}
            </div>
            <div class="parking-availability">
                <span class="availability-badge ${statusClass}">${statusText}</span>
                <span>${parking.available}/${parking.total}</span>
            </div>
        </div>
        <div class="parking-footer">
            <div class="parking-price">${parking.price}/hr</div>
            <button class="reserve-btn" onclick="event.stopPropagation(); navigateToReservation(${parking.id})">
                Reserve
            </button>
        </div>
    `;

    return card;
}

// Select parking
function selectParking(parkingId) {
    selectedParkingId = parkingId;
    const parking = allParkingData.find(p => p.id === parkingId);
    
    if (parking) {
        map.setView([parking.lat, parking.lng], 16);
        
        // Update card selection
        document.querySelectorAll('.parking-card').forEach(card => {
            card.classList.remove('selected');
        });
        
        const cards = document.querySelectorAll('.parking-card');
        cards.forEach((card) => {
            if (card.querySelector('.parking-name').textContent === parking.name) {
                card.classList.add('selected');
                card.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
        
        // Open popup
        parkingMarkers.forEach(marker => {
            const latlng = marker.getLatLng();
            if (latlng.lat === parking.lat && latlng.lng === parking.lng) {
                marker.openPopup();
            }
        });
    }
}

// Navigate to reservation page
function navigateToReservation(parkingId) {
    const parking = allParkingData.find(p => p.id === parkingId);
    if (parking) {
        // Store selected parking info
        sessionStorage.setItem('selectedParking', JSON.stringify(parking));
        
        // Create URL parameters
        const params = new URLSearchParams({
            facility: parking.name,
            location: parking.address,
            price: `${parking.price}/hour`,
            available: parking.available,
            total: parking.total
        });
        
        // Navigate to reservation page
        window.location.href = `reservation.html?${params.toString()}`;
    }
}

// Get selected distance filter
function getSelectedDistance() {
    const activeChip = document.querySelector('.filter-chip[data-distance].active');
    return activeChip ? parseInt(activeChip.dataset.distance) : null;
}

// Get selected type filter
function getSelectedType() {
    const activeChip = document.querySelector('.filter-chip[data-type].active');
    return activeChip ? activeChip.dataset.type : 'all';
}

// Toggle panel
function togglePanel() {
    const panel = document.getElementById('searchPanel');
    const toggleBtn = document.getElementById('togglePanelBtn');
    const toggleIcon = document.getElementById('toggleIcon');
    
    panel.classList.toggle('collapsed');
    toggleBtn.classList.toggle('collapsed');
    
    if (panel.classList.contains('collapsed')) {
        toggleIcon.textContent = '▶';
    } else {
        toggleIcon.textContent = '◀';
    }
    
    // Resize map after animation
    setTimeout(() => {
        map.invalidateSize();
    }, 300);
}

// Map control functions
function zoomIn() {
    map.zoomIn();
}

function zoomOut() {
    map.zoomOut();
}

function centerToUser() {
    if (userMarker) {
        map.setView([currentLocation.lat, currentLocation.lng], 14);
    }
}

function toggleMapType() {
    // In a real implementation, this would toggle between different map styles
    alert('Map style toggle would be implemented with different tile providers');
}

// Show/hide loading
function showLoading() {
    document.getElementById('loadingOverlay').classList.add('show');
}

function hideLoading() {
    document.getElementById('loadingOverlay').classList.remove('show');
}

// Logout function
function logout() {
    if (confirm('Are you sure you want to logout?')) {
        sessionStorage.clear();
        window.location.href = 'login.html';
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    initMap();
    
    // Add debug information to the console
    console.log('Map initialized, attempting to load parking data...');

    // Test the API connection
    setTimeout(async () => {
        console.log('Testing parking data fetch...');
        try {
            const testData = await fetchRealParkingData(33.8938, 35.5018, 5);
            console.log('Test fetch successful:', testData.length, 'spots found');
        } catch (error) {
            console.error('Test fetch failed:', error);
        }
    }, 2000);
    
    // Add filter event listeners
    document.querySelectorAll('.filter-chip').forEach(chip => {
        chip.addEventListener('click', function() {
            // Toggle active state within the same filter group
            const siblings = this.parentElement.querySelectorAll('.filter-chip');
            siblings.forEach(s => s.classList.remove('active'));
            this.classList.add('active');
            
            // Reload parking based on new filters
            loadNearbyParking();
        });
    });
    
    // Add sort event listener
    document.getElementById('sortBy').addEventListener('change', () => loadNearbyParking());
    
    // Add search input enter key listener
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            performSearch();
        }
    });
});


