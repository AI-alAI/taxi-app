// Toggle Driver Status between Online/Offline
function toggleStatus() {
    let statusText = document.getElementById('statusText');
    let newStatus = statusText.textContent === 'online' ? 'offline' : 'online';
    statusText.textContent = newStatus;

    // Here you can also send an AJAX request to the server to update the driver status in the database
    fetch('update_status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ status: newStatus })
    })
    .then(response => response.json())
    .then(data => {
        console.log('Status updated:', data);
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// Initialize Map (with OpenStreetMap)
function initMap() {
    const map = L.map('map').setView([31.7917, -7.0926], 12); // Morocco coordinates
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);

    // Add sample marker (can later be used for ride locations)
    L.marker([31.7917, -7.0926]).addTo(map)
        .bindPopup('Your current location')
        .openPopup();
}

// Accept Ride Request (AJAX method)
function acceptRide(rideId) {
    fetch('accept_ride.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ ride_id: rideId })
    })
    .then(response => response.json())
    .then(data => {
        console.log('Ride accepted:', data);
        // Update UI to reflect changes
        document.getElementById('ride-' + rideId).style.display = 'none'; // Hide accepted ride request
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// Decline Ride Request (AJAX method)
function declineRide(rideId) {
    fetch('decline_ride.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ ride_id: rideId })
    })
    .then(response => response.json())
    .then(data => {
        console.log('Ride declined:', data);
        // Update UI to reflect changes
        document.getElementById('ride-' + rideId).style.display = 'none'; // Hide declined ride request
    })
    .catch(error => {
        console.error('Error:', error);
    });
}

// Event listeners for ride actions
document.addEventListener('DOMContentLoaded', () => {
    // Initialize map
    initMap();

    // Add event listeners to ride accept/decline buttons
    const acceptButtons = document.querySelectorAll('.accept-ride');
    acceptButtons.forEach(button => {
        button.addEventListener('click', () => {
            const rideId = button.getAttribute('data-ride-id');
            acceptRide(rideId);
        });
    });

    const declineButtons = document.querySelectorAll('.decline-ride');
    declineButtons.forEach(button => {
        button.addEventListener('click', () => {
            const rideId = button.getAttribute('data-ride-id');
            declineRide(rideId);
        });
    });
});
