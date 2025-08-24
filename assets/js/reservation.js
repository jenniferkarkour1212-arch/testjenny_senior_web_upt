// Load ESP32 configuration
// ESP32 Configuration - Update with your ESP32's IP address
const ESP32_CONFIG = {
    BASE_URL: 'http://192.168.1.202', // Replace with your ESP32's IP address
    UPDATE_INTERVAL: 2000,
    RETRY_INTERVAL: 5000,
    CONNECTION_TIMEOUT: 3000
};

const basePrice = 8;
let selectedSpot = null;
let parkingSpots = [];
let reservationTimers = {};
let confirmedReservations = {};

// Storage keys
const STORAGE_KEYS = {
    RESERVATIONS: 'parkspace_reservations',
    CONFIRMED_RESERVATIONS: 'parkspace_confirmed_reservations',
    PARKING_SPOTS: 'parkspace_parking_spots'
};

let esp32Connected = false;
let realTimeUpdates = false;

// Initialize the page
document.addEventListener('DOMContentLoaded', function() {
    initializeParkingSystem();
});

function initializeParkingSystem() {
    console.log('Initializing parking system...');
    
    // Load persisted data
    loadPersistedData();
    loadReservationsFromDB();

    // Generate parking spots if not already loaded
    if (parkingSpots.length === 0) {
        generateParkingSpots();
    } else {
        renderParkingSpots();
    }
    
    setDefaultDateTime();
    
    // Start timers for active reservations
    startPersistedTimers();
    
    // Check for expired reservations every second
    setInterval(checkExpiredReservations, 1000);
    
    // Initialize ESP32 connection
    initializeESP32Connection();
    
    console.log('Parking system initialized');
}

function loadPersistedData() {
    try {
        // Load parking spots
        const savedSpots = JSON.parse(sessionStorage.getItem(STORAGE_KEYS.PARKING_SPOTS) || '[]');
        if (savedSpots.length > 0) {
            parkingSpots = savedSpots;
            console.log('Loaded parking spots from storage:', parkingSpots);
        }

        // Load confirmed reservations
        const savedConfirmed = JSON.parse(sessionStorage.getItem(STORAGE_KEYS.CONFIRMED_RESERVATIONS) || '{}');
        confirmedReservations = savedConfirmed;
        console.log('Loaded confirmed reservations:', confirmedReservations);

        // Load active reservations (temporary holds)
        const savedReservations = JSON.parse(sessionStorage.getItem(STORAGE_KEYS.RESERVATIONS) || '{}');
        
        // Clean up expired reservations
        const now = Date.now();
        Object.keys(savedReservations).forEach(spotNumber => {
            const reservation = savedReservations[spotNumber];
            if (now > reservation.expiresAt) {
                delete savedReservations[spotNumber];
                console.log(`Cleaned up expired reservation for spot ${spotNumber}`);
            }
        });
        
        // Save cleaned reservations
        sessionStorage.setItem(STORAGE_KEYS.RESERVATIONS, JSON.stringify(savedReservations));
        
        console.log('Loaded active reservations:', savedReservations);
    } catch (error) {
        console.error('Error loading persisted data:', error);
    }
}

function saveData() {
    try {
        sessionStorage.setItem(STORAGE_KEYS.PARKING_SPOTS, JSON.stringify(parkingSpots));
        sessionStorage.setItem(STORAGE_KEYS.CONFIRMED_RESERVATIONS, JSON.stringify(confirmedReservations));
        console.log('Data saved to storage');
    } catch (error) {
        console.error('Error saving data:', error);
    }
}

function generateParkingSpots() {
    console.log('Generating parking spots...');
    parkingSpots = [
        { number: 1, status: 'available', type: 'Premium', distance: '5m', priceModifier: 1.2, side: 'left' },
        { number: 2, status: 'occupied', type: 'Standard', distance: '8m', priceModifier: 1.0, occupiedBy: 'M', vehicleIcon: '🚗', side: 'left' },
        { number: 3, status: 'available', type: 'Standard', distance: '12m', priceModifier: 1.0, side: 'right' },
        { number: 4, status: 'available', type: 'Economy', distance: '15m', priceModifier: 0.8, side: 'right' }
    ];
    
    renderParkingSpots();
    saveData();
}

// ESP32 Communication Functions
function initializeESP32Connection() {
    console.log('Initializing ESP32 connection...');
    updateConnectionStatus('connecting');
    
    // Test connection first
    testESP32Connection().then(connected => {
        esp32Connected = connected;
        if (connected) {
            console.log('ESP32 connected successfully!');
            updateConnectionStatus('connected');
            startRealTimeUpdates();
            showNotification('Connected to parking sensors! Real-time updates active.', 'success');
        } else {
            console.log('ESP32 not available, using simulation mode');
            updateConnectionStatus('disconnected');
            showNotification('Parking sensors not available. Using simulation mode.', 'warning');
        }
    }).catch(error => {
        console.error('ESP32 connection error:', error);
        esp32Connected = false;
        updateConnectionStatus('disconnected');
        showNotification('Cannot connect to parking sensors. Using simulation mode.', 'warning');
    });
}

async function testESP32Connection() {
    try {
        const response = await fetch(`${ESP32_CONFIG.BASE_URL}/api/system-status`, {
            method: 'GET',
            timeout: 3000
        });
        
        if (response.ok) {
            const data = await response.json();
            return data.wifi_connected;
        }
        return false;
    } catch (error) {
        console.error('ESP32 connection test failed:', error);
        return false;
    }
}

function startRealTimeUpdates() {
    if (realTimeUpdates) return;
    
    realTimeUpdates = true;
    updateParkingStatusFromESP32();
}

async function updateParkingStatusFromESP32() {
    if (!esp32Connected || !realTimeUpdates) return;
    
    try {
        const response = await fetch(`${ESP32_CONFIG.BASE_URL}/api/parking-status`);
        
        if (response.ok) {
            const data = await response.json();
            updateParkingSpotsFromESP32(data.spots);
        }
    } catch (error) {
        console.error('Failed to get parking status from ESP32:', error);
        esp32Connected = false;
        updateConnectionStatus('disconnected');
        showNotification('Lost connection to parking sensors. Using simulation mode.', 'warning');
        realTimeUpdates = false;
    }
    
    // Schedule next update
    if (realTimeUpdates) {
        setTimeout(updateParkingStatusFromESP32, ESP32_CONFIG.UPDATE_INTERVAL);
    }
}

function updateParkingSpotsFromESP32(esp32Spots) {
    let hasChanges = false;
    
    esp32Spots.forEach(esp32Spot => {
        const spotNumber = esp32Spot.id;
        const spot = parkingSpots.find(s => s.number === spotNumber);
        
        if (spot) {
            let newStatus;
            
            // Determine status based on ESP32 data
            if (esp32Spot.occupied) {
                newStatus = 'occupied';
            } else if (esp32Spot.reserved) {
                newStatus = 'reserved';
            } else {
                newStatus = 'available';
            }
            
            if (spot.status !== newStatus) {
                hasChanges = true;
                spot.status = newStatus;
                
                if (newStatus === 'occupied') {
                    spot.occupiedBy = 'S'; // Sensor detected
                    spot.vehicleIcon = '🚗';
                } else if (newStatus === 'reserved') {
                    spot.occupiedBy = 'R'; // Reserved
                    spot.vehicleIcon = '⏳';
                } else {
                    delete spot.occupiedBy;
                    delete spot.vehicleIcon;
                }
                
                console.log(`Spot ${spotNumber} status updated to: ${newStatus}`);
            }
        }
    });
    
    if (hasChanges) {
        renderParkingSpots();
        saveData();
        showNotification('Parking status updated from sensors!', 'info');
    }
}

// Reservation form handling
function setupEventListeners() {
    // Form submission
    const form = document.getElementById('reservationForm');
    if (form) {
        form.addEventListener('submit', handleFormSubmission);
    }
    
    // Parking spot selection
    const parkingSpots = document.querySelectorAll('.parking-spot');
    parkingSpots.forEach(spot => {
        spot.addEventListener('click', () => selectParkingSpot(spot));
    });
}

function initializeParkingVisualization() {
    const parkingGrid = document.querySelector('.parking-grid');
    if (!parkingGrid) return;
    
    // Generate parking spots
    for (let i = 1; i <= 20; i++) {
        const spot = document.createElement('div');
        spot.className = 'parking-spot available';
        spot.textContent = i;
        spot.dataset.spotNumber = i;
        parkingGrid.appendChild(spot);
    }
    
    // Mark some spots as occupied (simulation)
    const occupiedSpots = [3, 7, 12, 18];
    occupiedSpots.forEach(spotNum => {
        const spot = parkingGrid.querySelector(`[data-spot-number="${spotNum}"]`);
        if (spot) {
            spot.classList.remove('available');
            spot.classList.add('occupied');
        }
    });
}

function selectParkingSpot(spotElement) {
    // Remove previous selection
    document.querySelectorAll('.parking-spot.selected').forEach(spot => {
        spot.classList.remove('selected');
    });
    
    // Add selection to clicked spot
    if (spotElement.classList.contains('available')) {
        spotElement.classList.add('selected');
        
        // Update form with selected spot
        const spotNumber = spotElement.dataset.spotNumber;
        document.getElementById('spotNumber').value = spotNumber;
        
        // Enable submit button
        const submitBtn = document.querySelector('.submit-btn');
        if (submitBtn) {
            submitBtn.disabled = false;
        }
    }
}

function handleFormSubmission(event) {
    event.preventDefault();
    
    // Get form data
    const formData = new FormData(event.target);
    const reservationData = Object.fromEntries(formData.entries());
    
    // Validate form
    if (!validateForm(reservationData)) {
        return;
    }
    
    // Submit reservation
    submitReservation(reservationData);
}

function validateForm(data) {
    // Basic validation
    if (!data.facility || !data.location || !data.spotNumber) {
        alert('Please fill in all required fields');
        return false;
    }
    
    if (!data.startTime || !data.endTime) {
        alert('Please select start and end times');
        return false;
    }
    
    if (new Date(data.startTime) >= new Date(data.endTime)) {
        alert('End time must be after start time');
        return false;
    }
    
    return true;
}

function submitReservation(data) {
    // Show loading state
    const submitBtn = document.querySelector('.submit-btn');
    if (submitBtn) {
        submitBtn.textContent = 'Processing...';
        submitBtn.disabled = true;
    }
    
    // Simulate API call
    setTimeout(() => {
        // Show success message
        showSuccessMessage();
        
        // Reset form
        document.getElementById('reservationForm').reset();
        
        // Reset parking spot selection
        document.querySelectorAll('.parking-spot.selected').forEach(spot => {
            spot.classList.remove('selected');
        });
        
        // Reset submit button
        if (submitBtn) {
            submitBtn.textContent = 'Reserve Spot';
            submitBtn.disabled = true;
        }
    }, 2000);
}

function showSuccessMessage() {
    // Create success message
    const message = document.createElement('div');
    message.className = 'success-message';
    message.innerHTML = `
        <h3>Reservation Successful! 🎉</h3>
        <p>Your parking spot has been reserved. You will receive a confirmation email shortly.</p>
    `;
    
    // Style the message
    message.style.cssText = `
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: white;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        z-index: 1000;
        text-align: center;
        max-width: 400px;
    `;
    
    // Add to page
    document.body.appendChild(message);
    
    // Remove after 5 seconds
    setTimeout(() => {
        message.remove();
    }, 5000);
}

// Back to parking function
function goBackToParking() {
    window.location.href = 'map.html';
}

function updateConnectionStatus(status) {
    const statusDot = document.getElementById('statusDot');
    const statusText = document.getElementById('statusText');
    const refreshBtn = document.getElementById('refreshBtn');
    
    statusDot.className = 'status-dot ' + status;
    
    switch (status) {
        case 'connected':
            statusText.textContent = 'Connected to parking sensors';
            refreshBtn.style.display = 'none';
            break;
        case 'connecting':
            statusText.textContent = 'Connecting to parking sensors...';
            refreshBtn.style.display = 'none';
            break;
        case 'disconnected':
            statusText.textContent = 'Disconnected from parking sensors';
            refreshBtn.style.display = 'block';
            break;
    }
}

function stopRealTimeUpdates() {
    realTimeUpdates = false;
}

async function manualRefresh() {
    const refreshBtn = document.getElementById('refresh-btn');
    refreshBtn.disabled = true;
    refreshBtn.textContent = '🔄 Connecting...';
    
    updateConnectionStatus('connecting');
    
    try {
        const connected = await testESP32Connection();
        esp32Connected = connected;
        
        if (connected) {
            updateConnectionStatus('connected');
            startRealTimeUpdates();
            showNotification('Reconnected to parking sensors!', 'success');
        } else {
            updateConnectionStatus('disconnected');
            showNotification('Still cannot connect to sensors. Using simulation mode.', 'warning');
        }
    } catch (error) {
        console.error('Manual refresh failed:', error);
        updateConnectionStatus('disconnected');
        showNotification('Connection failed. Using simulation mode.', 'error');
    }
    
    refreshBtn.disabled = false;
    refreshBtn.textContent = '🔄 Refresh Sensors';
}

function renderParkingSpots() {
    const leftSpots = document.getElementById('left-spots');
    const rightSpots = document.getElementById('right-spots');
    
    leftSpots.innerHTML = '';
    rightSpots.innerHTML = '';
    
    parkingSpots.forEach(spot => {
        const spotElement = createSpotElement(spot);
        
        if (spot.side === 'left') {
            leftSpots.appendChild(spotElement);
        } else {
            rightSpots.appendChild(spotElement);
        }
    });
}

function createSpotElement(spot) {
    const spotElement = document.createElement('div');
    spotElement.className = `parking-spot ${spot.status}`;
    spotElement.setAttribute('data-spot', spot.number);
    spotElement.style.marginBottom = '20px';
    
    // Check if this spot has a confirmed reservation
    if (confirmedReservations[spot.number]) {
        spotElement.classList.add('my-reservation');
    }
    
    // Add click event for available spots only
    if (spot.status === 'available') {
        spotElement.addEventListener('click', () => selectSpot(spot.number));
    }
    
    // Create spot content based on status
    updateSpotContent(spotElement, spot);
    
    return spotElement;
}

function updateSpotContent(spotElement, spot) {
    const isMyReservation = confirmedReservations[spot.number];
    const activeReservation = getActiveReservation(spot.number);
    
    // If this is a confirmed reservation, ignore any temporary reservation
    if (isMyReservation) {
        const reservation = isMyReservation;
        const arrivalExpiresAt = new Date(reservation.arrivalExpiresAt).getTime();
        const now = Date.now();
        const remaining = Math.max(0, arrivalExpiresAt - now);
        
        if (remaining > 0) {
            const minutes = Math.floor(remaining / 60000);
            const seconds = Math.floor((remaining % 60000) / 1000);
            const timeText = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            spotElement.innerHTML = `
                <span class="spot-number">${spot.number}</span>
                <div class="vehicle-icon">✅</div>
                <div class="user-initial">YOUR SPOT</div>
                <div class="timer-display" id="confirmed-timer-${spot.number}">Arrive in ${timeText}</div>
                <button class="cancel-spot-btn" onclick="cancelReservationFromSpot(${spot.number})" title="Cancel Reservation">
                    <span>❌</span>
                </button>
            `;
        } else {
            spotElement.innerHTML = `
                <span class="spot-number">${spot.number}</span>
                <div class="vehicle-icon">⏰</div>
                <div class="user-initial">EXPIRED</div>
                <div class="timer-display">Time Up</div>
                <button class="cancel-spot-btn" onclick="cancelReservationFromSpot(${spot.number})" title="Cancel Reservation">
                    <span>❌</span>
                </button>
            `;
        }
    } else if (spot.status === 'available' && !activeReservation) {
        spotElement.innerHTML = `
            <span class="spot-number">${spot.number}</span>
            <div class="vehicle-icon">🅿️</div>
        `;
    } else if (activeReservation) {
        // Show temporary reservation with prominent countdown and cancel button
        const reservation = activeReservation;
        const expiresAt = new Date(reservation.expiresAt).getTime();
        const now = Date.now();
        const remaining = Math.max(0, expiresAt - now);
        const minutes = Math.floor(remaining / 60000);
        const seconds = Math.floor((remaining % 60000) / 1000);
        const timeString = `${minutes}:${seconds.toString().padStart(2, '0')}`;
        
        spotElement.innerHTML = `
            <span class="spot-number">${spot.number}</span>
            <div class="vehicle-icon">⏳</div>
            <div class="user-initial">TEMPORARY HOLD</div>
            <div class="timer-display prominent-timer" id="timer-${spot.number}">${timeString}</div>
            <button class="cancel-spot-btn" onclick="cancelReservationFromSpot(${spot.number})" title="Cancel Reservation">
                <span>❌</span>
            </button>
        `;
    } else {
        spotElement.innerHTML = `
            <span class="spot-number">${spot.number}</span>
            <div class="vehicle-icon">${spot.vehicleIcon || '🚗'}</div>
            <div class="user-initial">${spot.occupiedBy || 'N/A'}</div>
        `;
    }
}

function selectSpot(spotNumber) {
    // Check if spot has active reservation by another user or is confirmed
    if (getActiveReservation(spotNumber) || confirmedReservations[spotNumber]) {
        showNotification('This spot is currently reserved or occupied.', 'warning');
        return;
    }

    // Hide the time remaining card when user clicks on a spot
    hideTimeRemainingCard();

    // Clear any previous selection
    clearSelection(false);
    
    // Update UI
    selectedSpot = parkingSpots.find(spot => spot.number === spotNumber);
    updateSpotVisual(spotNumber, 'selected');
    updateSelectionInfo();
    showReservationForm();
    
    showNotification(`Spot ${spotNumber} selected. Complete your booking to reserve it!`, 'info');
}

function createTemporaryReservation(spotNumber) {
    const arrivalDuration = parseInt(document.getElementById('arrival-duration').value) || 10;
    const reservationDuration = arrivalDuration * 60 * 1000; // Convert minutes to milliseconds
    const now = Date.now();
    const expiresAt = now + reservationDuration;
    
    const reservation = {
        spotNumber: parseInt(spotNumber),
        createdAt: now,
        expiresAt: expiresAt,
        userId: 'current_user' // In real app, this would be actual user ID
    };
    
    // Save reservation
    const reservations = JSON.parse(sessionStorage.getItem(STORAGE_KEYS.RESERVATIONS) || '{}');
    reservations[spotNumber] = reservation;
    sessionStorage.setItem(STORAGE_KEYS.RESERVATIONS, JSON.stringify(reservations));
    
    // Start countdown timer
    startReservationTimer(spotNumber, expiresAt);
}

function startReservationTimer(spotNumber, expiresAt) {
    const arrivalDuration = parseInt(document.getElementById('arrival-duration').value) || 10;
    const totalDuration = arrivalDuration * 60 * 1000; // Convert minutes to milliseconds
    
    // Clear existing timer if any
    if (reservationTimers[spotNumber]) {
        clearInterval(reservationTimers[spotNumber]);
    }
    
    // Start new timer
    reservationTimers[spotNumber] = setInterval(() => {
        const now = Date.now();
        const remaining = expiresAt - now;
        
        if (remaining <= 0) {
            // Reservation expired
            expireReservation(spotNumber);
        } else {
            // Update display
            updateTimerDisplay(spotNumber, remaining);
            
            // Update main time remaining card if this is current user's selection
            const reservation = getActiveReservation(spotNumber);
            if (reservation && reservation.userId === 'current_user' && selectedSpot && selectedSpot.number == spotNumber) {
                updateTimeRemainingCard(remaining, totalDuration);
            }
        }
    }, 1000);
    
    console.log(`Started timer for spot ${spotNumber}`);
}

function startPersistedTimers() {
    const reservations = JSON.parse(sessionStorage.getItem(STORAGE_KEYS.RESERVATIONS) || '{}');
    
    Object.keys(reservations).forEach(spotNumber => {
        const reservation = reservations[spotNumber];
        if (Date.now() < reservation.expiresAt) {
            startReservationTimer(spotNumber, reservation.expiresAt);
            
            // If this is the current user's reservation, restore selection
            if (reservation.userId === 'current_user') {
                selectedSpot = parkingSpots.find(spot => spot.number == spotNumber);
                if (selectedSpot) {
                    updateSpotVisual(spotNumber, 'selected');
                    updateSelectionInfo();
                    showReservationForm();
                }
            } else {
                updateSpotVisual(spotNumber, 'reserved-temp');
            }
        }
    });
    
    // Start arrival timers for confirmed reservations
    Object.keys(confirmedReservations).forEach(spotNumber => {
        const reservation = confirmedReservations[spotNumber];
        const arrivalExpiresAt = new Date(reservation.arrivalExpiresAt).getTime();
        
        if (Date.now() < arrivalExpiresAt) {
            startArrivalTimer(spotNumber, arrivalExpiresAt);
            updateSpotVisual(spotNumber, 'confirmed');
        }
    });
}

function updateTimerDisplay(spotNumber, remainingMs) {
    const minutes = Math.floor(remainingMs / 60000);
    const seconds = Math.floor((remainingMs % 60000) / 1000);
    const timeString = `${minutes}:${seconds.toString().padStart(2, '0')}`;
    
    // Update timer on the spot
    const timerElement = document.getElementById(`timer-${spotNumber}`);
    if (timerElement) {
        timerElement.textContent = timeString;
        
        // Add visual urgency for low time
        if (remainingMs < 60000) { // Less than 1 minute
            timerElement.style.animation = 'timerPulse 0.5s ease-in-out infinite';
            timerElement.style.color = '#e74c3c';
        } else if (remainingMs < 180000) { // Less than 3 minutes
            timerElement.style.animation = 'timerPulse 1s ease-in-out infinite';
            timerElement.style.color = '#f39c12';
        } else {
            timerElement.style.animation = 'timerPulse 1s ease-in-out infinite';
            timerElement.style.color = '#e74c3c';
        }
    }
    
    // Also update selection info if this is the selected spot
    if (selectedSpot && selectedSpot.number == spotNumber) {
        const distanceElement = document.getElementById('spot-distance');
        if (distanceElement) {
            distanceElement.textContent = `${selectedSpot.distance} • ⏰ ${timeString}`;
        }
    }
}

function updateTimeRemainingCard(remainingMs, totalDuration) {
    const card = document.getElementById('time-remaining-card');
    const display = document.getElementById('time-remaining-display');
    const subtitle = document.getElementById('time-remaining-subtitle');
    const fill = document.getElementById('time-remaining-fill');
    
    if (!card || !display) return;
    
    // Show the card
    card.style.display = 'block';
    
    // Calculate time components
    const minutes = Math.floor(remainingMs / 60000);
    const seconds = Math.floor((remainingMs % 60000) / 1000);
    const timeString = `${minutes}:${seconds.toString().padStart(2, '0')}`;
    
    // Update display
    display.textContent = timeString;
    
    // Update subtitle based on time remaining
    if (remainingMs < 60000) { // Less than 1 minute
        subtitle.textContent = 'Hurry up! Almost expired';
        subtitle.style.color = '#e74c3c';
    } else if (remainingMs < 180000) { // Less than 3 minutes
        subtitle.textContent = 'Please complete soon';
        subtitle.style.color = '#f39c12';
    } else {
        subtitle.textContent = 'to complete your booking';
        subtitle.style.color = 'rgba(255,255,255,0.8)';
    }
    
    // Update progress bar
    const progress = (remainingMs / totalDuration) * 100;
    fill.style.width = `${Math.max(0, progress)}%`;
    
    // Change color based on remaining time
    if (progress < 20) {
        fill.style.background = 'linear-gradient(90deg, #e74c3c, #c0392b)';
    } else if (progress < 50) {
        fill.style.background = 'linear-gradient(90deg, #f39c12, #e67e22)';
    } else {
        fill.style.background = 'linear-gradient(90deg, #e74c3c, #f39c12, #27ae60)';
    }
}

function hideTimeRemainingCard() {
    const card = document.getElementById('time-remaining-card');
    if (card) {
        card.style.display = 'none';
    }
}

function expireReservation(spotNumber) {
    console.log(`Expiring reservation for spot ${spotNumber}`);
    
    // Clear timer
    if (reservationTimers[spotNumber]) {
        clearInterval(reservationTimers[spotNumber]);
        delete reservationTimers[spotNumber];
    }
    
    // Remove from storage
    const reservations = JSON.parse(sessionStorage.getItem(STORAGE_KEYS.RESERVATIONS) || '{}');
    const wasCurrentUser = reservations[spotNumber] && reservations[spotNumber].userId === 'current_user';
    delete reservations[spotNumber];
    sessionStorage.setItem(STORAGE_KEYS.RESERVATIONS, JSON.stringify(reservations));
    
    // Update spot to available
    const spot = parkingSpots.find(s => s.number == spotNumber);
    if (spot) {
        spot.status = 'available';
        delete spot.occupiedBy;
        delete spot.vehicleIcon;
    }
    
    saveData();
    renderParkingSpots();
    
    // Clear selection if this was the selected spot
    if (selectedSpot && selectedSpot.number == spotNumber) {
        selectedSpot = null;
        document.getElementById('selection-info').classList.remove('show');
        document.getElementById('reservation-form').style.display = 'none';
        hideTimeRemainingCard();
    }
    
    if (wasCurrentUser) {
        showNotification('Your temporary reservation has expired.', 'warning');
    }
}

function startArrivalTimer(spotNumber, expiresAt) {
    // Clear existing timer if any
    if (reservationTimers[spotNumber]) {
        clearInterval(reservationTimers[spotNumber]);
    }
    
    // Start new timer
    reservationTimers[spotNumber] = setInterval(() => {
        const now = Date.now();
        const remaining = expiresAt - now;
        
        if (remaining <= 0) {
            // Arrival time expired - cancel reservation
            cancelConfirmedReservation(spotNumber);
        } else {
            // Update display
            updateArrivalTimerDisplay(spotNumber, remaining);
        }
    }, 1000);
    
    console.log(`Started arrival timer for spot ${spotNumber}`);
}

function updateArrivalTimerDisplay(spotNumber, remainingMs) {
    const minutes = Math.floor(remainingMs / 60000);
    const seconds = Math.floor((remainingMs % 60000) / 1000);
    const timeString = `${minutes}:${seconds.toString().padStart(2, '0')}`;
    
    // Update timer on the spot
    const timerElement = document.getElementById(`confirmed-timer-${spotNumber}`);
    if (timerElement) {
        timerElement.textContent = `Arrive in ${timeString}`;
        
        // Add visual urgency for low time
        if (remainingMs < 60000) { // Less than 1 minute
            timerElement.style.color = '#e74c3c';
            timerElement.style.animation = 'timerPulse 0.5s ease-in-out infinite';
        } else if (remainingMs < 180000) { // Less than 3 minutes
            timerElement.style.color = '#f39c12';
            timerElement.style.animation = 'timerPulse 1s ease-in-out infinite';
        }
    }
    
    // Update time remaining card if this is current user's reservation
    const reservation = confirmedReservations[spotNumber];
    if (reservation && selectedSpot && selectedSpot.number == spotNumber) {
        updateArrivalTimeRemainingCard(remainingMs);
    }
}

function showArrivalCountdown(totalDuration) {
    const card = document.getElementById('time-remaining-card');
    const subtitle = document.getElementById('time-remaining-subtitle');
    
    if (card && subtitle) {
        card.style.display = 'block';
        subtitle.textContent = 'to arrive at your spot';
    }
}

function updateArrivalTimeRemainingCard(remainingMs) {
    const card = document.getElementById('time-remaining-card');
    const display = document.getElementById('time-remaining-display');
    const subtitle = document.getElementById('time-remaining-subtitle');
    const fill = document.getElementById('time-remaining-fill');
    
    if (!card || !display) return;
    
    // Calculate time components
    const minutes = Math.floor(remainingMs / 60000);
    const seconds = Math.floor((remainingMs % 60000) / 1000);
    const timeString = `${minutes}:${seconds.toString().padStart(2, '0')}`;
    
    // Update display
    display.textContent = timeString;
    subtitle.textContent = 'to arrive at your spot';
    
    // Update progress bar (assuming 10 minute default arrival time)
    const totalDuration = 10 * 60 * 1000; // 10 minutes in milliseconds
    const progress = (remainingMs / totalDuration) * 100;
    fill.style.width = `${Math.max(0, progress)}%`;
    
    // Change color based on remaining time
    if (progress < 20) {
        fill.style.background = 'linear-gradient(90deg, #e74c3c, #c0392b)';
        subtitle.textContent = 'Hurry up! Almost expired';
        subtitle.style.color = '#e74c3c';
    } else if (progress < 50) {
        fill.style.background = 'linear-gradient(90deg, #f39c12, #e67e22)';
        subtitle.textContent = 'Please arrive soon';
        subtitle.style.color = '#f39c12';
    } else {
        fill.style.background = 'linear-gradient(90deg, #e74c3c, #f39c12, #27ae60)';
        subtitle.textContent = 'to arrive at your spot';
        subtitle.style.color = 'rgba(255,255,255,0.8)';
    }
}

async function cancelConfirmedReservation(spotNumber) {
    console.log(`Cancelling confirmed reservation for spot ${spotNumber} due to arrival timeout`);
    
    // Try to release through ESP32 if connected
    if (esp32Connected) {
        try {
            const response = await fetch(`${ESP32_CONFIG.BASE_URL}/api/release-spot`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `spot=${spotNumber}`
            });
            
            if (!response.ok) {
                const errorData = await response.json();
                console.error('ESP32 release error:', errorData.message);
            } else {
                const data = await response.json();
                console.log('ESP32 release response:', data);
            }
        } catch (error) {
            console.error('Failed to release through ESP32:', error);
        }
    }
    
    // Clear timer
    if (reservationTimers[spotNumber]) {
        clearInterval(reservationTimers[spotNumber]);
        delete reservationTimers[spotNumber];
    }
    
    // Remove from confirmed reservations
    delete confirmedReservations[spotNumber];
    sessionStorage.setItem(STORAGE_KEYS.CONFIRMED_RESERVATIONS, JSON.stringify(confirmedReservations));
    
    // Update spot to available
    const spot = parkingSpots.find(s => s.number == spotNumber);
    if (spot) {
        spot.status = 'available';
        delete spot.occupiedBy;
        delete spot.vehicleIcon;
    }
    
    saveData();
    renderParkingSpots();
    
    // Clear selection if this was the selected spot
    if (selectedSpot && selectedSpot.number == spotNumber) {
        selectedSpot = null;
        document.getElementById('selection-info').classList.remove('show');
        document.getElementById('reservation-form').style.display = 'none';
        hideTimeRemainingCard();
    }
    
    showNotification('Your reservation was cancelled because you did not arrive within the specified time.', 'error');
}

function updateSpotVisual(spotNumber, status) {
    const spotElement = document.querySelector(`[data-spot="${spotNumber}"]`);
    if (!spotElement) return;
    
    const spot = parkingSpots.find(s => s.number == spotNumber);
    if (!spot) return;
    
    // Update classes
    spotElement.className = 'parking-spot';
    
    switch (status) {
        case 'available':
            spotElement.classList.add('available');
            spotElement.addEventListener('click', () => selectSpot(spotNumber));
            break;
        case 'selected':
            spotElement.classList.add('selected');
            spotElement.removeEventListener('click', () => selectSpot(spotNumber));
            break;
        case 'reserved-temp':
            spotElement.classList.add('reserved');
            spotElement.removeEventListener('click', () => selectSpot(spotNumber));
            break;
        case 'confirmed':
            spotElement.classList.add('my-reservation');
            spotElement.removeEventListener('click', () => selectSpot(spotNumber));
            break;
    }
    
    // Update content
    updateSpotContent(spotElement, spot);
}

function getActiveReservation(spotNumber) {
    const reservations = JSON.parse(sessionStorage.getItem(STORAGE_KEYS.RESERVATIONS) || '{}');
    const reservation = reservations[spotNumber];
    
    if (reservation && Date.now() < reservation.expiresAt) {
        return reservation;
    }
    
    return null;
}

function checkExpiredReservations() {
    const reservations = JSON.parse(sessionStorage.getItem(STORAGE_KEYS.RESERVATIONS) || '{}');
    const now = Date.now();
    let hasExpired = false;
    
    Object.keys(reservations).forEach(spotNumber => {
        const reservation = reservations[spotNumber];
        if (now >= reservation.expiresAt) {
            expireReservation(spotNumber);
            hasExpired = true;
        }
    });
    
    // Check confirmed reservations for arrival expiration
    Object.keys(confirmedReservations).forEach(spotNumber => {
        const reservation = confirmedReservations[spotNumber];
        const arrivalExpiresAt = new Date(reservation.arrivalExpiresAt).getTime();
        
        if (now >= arrivalExpiresAt) {
            // Arrival time expired - cancel the reservation
            cancelConfirmedReservation(spotNumber);
            hasExpired = true;
        }
    });
    
    if (hasExpired) {
        renderParkingSpots(); // Re-render to update visual states
        saveData();
    }
}

function updateSelectionInfo() {
    const info = document.getElementById('selection-info');
    info.classList.add('show');
    
    document.getElementById('selected-spot').textContent = `Spot ${selectedSpot.number}`;
    document.getElementById('spot-distance').textContent = selectedSpot.distance;
    document.getElementById('spot-type').textContent = selectedSpot.type;
    document.getElementById('spot-price').textContent = `${(basePrice * selectedSpot.priceModifier).toFixed(2)}`;
    
    updateCostCalculation();
}

function showReservationForm() {
    const form = document.getElementById('reservation-form');
    form.style.display = 'block';
    
    // Show cancel button if there's an active reservation
    const activeReservation = getActiveReservation(selectedSpot.number);
    const cancelBtn = document.getElementById('cancel-reservation-btn');
    
    if (activeReservation && activeReservation.userId === 'current_user') {
        cancelBtn.style.display = 'inline-flex';
    } else {
        cancelBtn.style.display = 'none';
    }
    
    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function setDefaultDateTime() {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    document.getElementById('arrival-time').value = now.toISOString().slice(0, 16);
}

function updateCostCalculation() {
    if (!selectedSpot) return;
    
    const duration = parseInt(document.getElementById('parking-duration').value) || 2;
    const hourlyRate = basePrice * selectedSpot.priceModifier;
    const subtotal = hourlyRate * duration;
    const serviceFee = 1;
    const total = subtotal + serviceFee;
    
    document.getElementById('base-rate').textContent = `${hourlyRate.toFixed(2)}`;
    document.getElementById('duration-display').textContent = `${duration} hour${duration > 1 ? 's' : ''}`;
    document.getElementById('subtotal').textContent = `${subtotal.toFixed(2)}`;
    document.getElementById('service-fee').textContent = `${serviceFee.toFixed(2)}`;
    document.getElementById('total-amount').textContent = `${total.toFixed(2)}`;
}

function clearSelection(showMessage = true) {
    // Clear any active reservation by current user
    if (selectedSpot) {
        const reservation = getActiveReservation(selectedSpot.number);
        if (reservation && reservation.userId === 'current_user') {
            expireReservation(selectedSpot.number);
        }
        
        // Update the spot content to show it's available again
        const spotElement = document.querySelector(`[data-spot="${selectedSpot.number}"]`);
        if (spotElement) {
            updateSpotContent(spotElement, selectedSpot);
        }
    }
    
    selectedSpot = null;
    document.getElementById('selection-info').classList.remove('show');
    document.getElementById('reservation-form').style.display = 'none';
    hideTimeRemainingCard();
    
    if (showMessage) {
        showNotification('Selection cleared. You can choose a different spot.', 'info');
    }
    
    // Scroll back to parking layout
    document.querySelector('.parking-layout').scrollIntoView({ 
        behavior: 'smooth',
        block: 'center'
    });
}

function cancelReservation() {
    if (!selectedSpot) return;
    
    if (confirm('Are you sure you want to cancel this reservation?')) {
        const spotNumber = selectedSpot.number;
        
        // Check if it's a confirmed reservation
        if (confirmedReservations[spotNumber]) {
            cancelConfirmedReservation(spotNumber);
        } else {
            clearSelection();
        }
        
        showNotification('Reservation cancelled successfully.', 'success');
    }
}

function cancelReservationFromSpot(spotNumber) {
    if (confirm('Are you sure you want to cancel this reservation?')) {
        // Check if it's a confirmed reservation
        if (confirmedReservations[spotNumber]) {
            cancelConfirmedReservation(spotNumber);
        } else {
            // For temporary reservations, clear selection if this was the selected spot
            if (selectedSpot && selectedSpot.number == spotNumber) {
                clearSelection();
            }
        }
        
        showNotification('Reservation cancelled successfully.', 'success');
    }
}

function confirmReservation() {
    if (!selectedSpot) return;
    
    // Validate form
    const name = document.getElementById('customer-name').value.trim();
    const phone = document.getElementById('customer-phone').value.trim();
    const plate = document.getElementById('vehicle-plate').value.trim();
    const arrivalTime = document.getElementById('arrival-time').value;
    
    if (!name || !phone || !plate || !arrivalTime) {
        showNotification('Please fill in all required fields.', 'error');
        return;
    }
    
    // Show loading state
    const confirmBtn = document.getElementById('confirm-btn');
    confirmBtn.innerHTML = '<div class="loading"></div><span>Processing...</span>';
    confirmBtn.disabled = true;
    
    // Simulate API call
    setTimeout(() => {
        completeReservation(name, phone, plate, arrivalTime);
    }, 2000);
}

async function completeReservation(name, phone, plate, arrivalTime) {
    const spotNumber = selectedSpot.number;
    
    // Try to reserve through ESP32 if connected
    if (esp32Connected) {
        try {
            const response = await fetch(`${ESP32_CONFIG.BASE_URL}/api/reserve-spot`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `spot=${spotNumber}`
            });
            
            if (!response.ok) {
                const errorData = await response.json();
                showNotification(`ESP32 Error: ${errorData.message}`, 'error');
                return;
            }
        } catch (error) {
            console.error('Failed to reserve through ESP32:', error);
        }
    }
    
    // Prepare reservation data
    const duration = parseInt(document.getElementById('parking-duration').value);
    const arrivalDuration = parseInt(document.getElementById('arrival-duration').value);
    const vehicleType = document.getElementById('vehicle-type').value;
    const totalAmount = parseFloat(document.getElementById('total-amount').textContent);
    
    const reservationData = {
        spotNumber: spotNumber,
        name: name,
        phone: phone,
        plate: plate,
        vehicleType: vehicleType,
        arrivalTime: arrivalTime,
        duration: duration,
        arrivalDuration: arrivalDuration,
        totalAmount: totalAmount,
        expiresAt: new Date(Date.now() + (arrivalDuration * 60 * 1000) + (duration * 60 * 60 * 1000)).toISOString(),
        arrivalExpiresAt: new Date(Date.now() + (arrivalDuration * 60 * 1000)).toISOString()
    };
    
    try {
        // Save to database
        const response = await fetch('../php/save_reservation.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(reservationData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Continue with existing local storage logic for UI updates
            confirmedReservations[spotNumber] = {
                ...reservationData,
                reservationId: result.reservation_id,
                confirmedAt: new Date().toISOString()
            };
            
            sessionStorage.setItem(STORAGE_KEYS.CONFIRMED_RESERVATIONS, JSON.stringify(confirmedReservations));
            
            // Update spot status locally
            const spot = parkingSpots.find(s => s.number === spotNumber);
            if (spot) {
                spot.status = 'reserved';
                spot.occupiedBy = name.charAt(0).toUpperCase();
                spot.vehicleIcon = getVehicleIconByType(vehicleType);
            }
            
            saveData();
            startArrivalTimer(spotNumber, Date.now() + (arrivalDuration * 60 * 1000));
            updateSpotVisual(spotNumber, 'confirmed');
            showArrivalCountdown(arrivalDuration * 60 * 1000);
            
            // Show success modal
            showConfirmationModal(reservationData, result.reservation_id);
            
        } else {
            showNotification(`Failed to save reservation: ${result.error}`, 'error');
        }
        
    } catch (error) {
        console.error('Error saving reservation:', error);
        showNotification('Failed to save reservation. Please try again.', 'error');
    } finally {
        // Reset button
        const confirmBtn = document.getElementById('confirm-btn');
        confirmBtn.innerHTML = '<span>✓</span><span>Confirm Reservation</span>';
        confirmBtn.disabled = false;
    }
}

function showConfirmationModal(reservationData, reservationId) {
    const arrivalDate = new Date(reservationData.arrivalTime).toLocaleString();
    const confirmationDetails = `
        <strong>Reservation Confirmed!</strong><br><br>
        🆔 <strong>Reservation ID:</strong> ${reservationId}<br>
        📍 <strong>Location:</strong> Premium Downtown Parking<br>
        🅿️ <strong>Spot Number:</strong> ${reservationData.spotNumber}<br>
        👤 <strong>Name:</strong> ${reservationData.name}<br>
        📞 <strong>Phone:</strong> ${reservationData.phone}<br>
        🚗 <strong>Vehicle:</strong> ${reservationData.plate} (${reservationData.vehicleType})<br>
        ⏰ <strong>Arrival:</strong> ${arrivalDate}<br>
        ⏱️ <strong>Duration:</strong> ${reservationData.duration} hour${reservationData.duration > 1 ? 's' : ''}<br>
        🚗 <strong>You have ${reservationData.arrivalDuration} minutes to arrive<br>
        💰 <strong>Total Cost:</strong> $${reservationData.totalAmount}<br><br>
        <small>Please arrive within the specified time or your reservation will be cancelled.</small>
    `;
    
    document.getElementById('confirmation-details').innerHTML = confirmationDetails;
    document.getElementById('success-modal').classList.add('show');
}

async function loadReservationsFromDB() {
    try {
        const response = await fetch('../php/get_reservations.php');
        const result = await response.json();
        
        if (result.success) {
            result.reservations.forEach(reservation => {
                confirmedReservations[reservation.spot_number] = {
                    spotNumber: reservation.spot_number,
                    name: reservation.customer_name,
                    phone: reservation.customer_phone,
                    plate: reservation.vehicle_plate,
                    vehicleType: reservation.vehicle_type,
                    arrivalTime: reservation.arrival_time,
                    duration: reservation.duration_hours,
                    arrivalDuration: reservation.arrival_duration_minutes,
                    totalAmount: reservation.total_amount,
                    confirmedAt: reservation.confirmed_at,
                    expiresAt: reservation.expires_at,
                    arrivalExpiresAt: reservation.arrival_expires_at,
                    reservationId: reservation.id
                };
                
                // Update spot status
                const spot = parkingSpots.find(s => s.number == reservation.spot_number);
                if (spot) {
                    spot.status = 'reserved';
                    spot.occupiedBy = reservation.customer_name.charAt(0).toUpperCase();
                    spot.vehicleIcon = getVehicleIconByType(reservation.vehicle_type);
                }
            });
            
            saveData();
            renderParkingSpots();
        }
    } catch (error) {
        console.error('Error loading reservations:', error);
    }
}

function getVehicleIconByType(vehicleType) {
    const vehicleIcons = {
        'sedan': '🚗',
        'suv': '🚙',
        'hatchback': '🚗',
        'truck': '🚐',
        'motorcycle': '🏍️'
    };
    return vehicleIcons[vehicleType] || '🚗';
}

function closeModal() {
    document.getElementById('success-modal').classList.remove('show');
    
    setTimeout(() => {
        showNotification('Thank you for using ParkSpace Lebanon! Your reservation is confirmed.', 'success');
        clearSelection(false);
    }, 500);
}

function goBack() {
    if (selectedSpot) {
        const message = 'You have an active reservation. It will be saved and you can return to complete it later.';
        if (!confirm(`${message} Continue?`)) {
            return;
        }
    }
    
    // Navigate back to reservation.html
    window.location.href = 'reservation.html';
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'slideOutRight 0.5s ease-out';
        setTimeout(() => {
            if (notification.parentNode) {
                notification.parentNode.removeChild(notification);
            }
        }, 500);
    }, 5000);
}

// Event listeners
document.getElementById('parking-duration').addEventListener('change', updateCostCalculation);

// Add event listener for arrival duration changes
document.addEventListener('DOMContentLoaded', function() {
    const arrivalDurationSelect = document.getElementById('arrival-duration');
    if (arrivalDurationSelect) {
        arrivalDurationSelect.addEventListener('change', function() {
            if (selectedSpot) {
                // Restart timer with new duration
                createTemporaryReservation(selectedSpot.number);
            }
        });
    }
});

// Initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeParkingSystem);
} else {
    initializeParkingSystem();
}
