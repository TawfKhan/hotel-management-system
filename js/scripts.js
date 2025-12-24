const HOTEL_ROOMS_API = 'api/rooms.php';
const HOTEL_BOOK_API = 'api/bookings.php';

// Replace these with actual URLs from other groups
const TOUR_API = 'http://group1-server/api/tours.php';          // Example for Tour providers
const RESTAURANT_API = 'http://group3-server/api/restaurants.php';
const TAXI_API = 'http://group4-server/api/taxis.php';

async function loadHotelRooms() {
    try {
        const res = await fetch(HOTEL_ROOMS_API);
        if (!res.ok) throw new Error('Failed to load rooms');
        const rooms = await res.json();

        const container = document.getElementById('cardsContainer');
        container.innerHTML = '';

        if (rooms.length === 0) {
            container.innerHTML = '<p>No rooms available at the moment.</p>';
            return;
        }

        rooms.forEach(room => {
            if (room.availability === 'available') {
                const card = document.createElement('div');
                card.className = 'card';
                card.innerHTML = `
                    <h3>${room.room_type} Room</h3>
                    <p><strong>Price:</strong> $${room.price}/night</p>
                    <p><strong>Amenities:</strong> ${room.amenities || 'Standard'}</p>
                    <p>${room.description || 'Comfortable room for your stay.'}</p>
                    <button onclick="bookHotelRoom(${room.id})">Reserve This Room</button>
                `;
                container.appendChild(card);
            }
        });
    } catch (err) {
        document.getElementById('cardsContainer').innerHTML = `<p style="color:red;">Error: ${err.message}</p>`;
    }
}

function bookHotelRoom(roomId) {
    const checkIn = prompt('Enter Check-In Date (YYYY-MM-DD):');
    const checkOut = prompt('Enter Check-Out Date (YYYY-MM-DD):');
    
    if (!checkIn || !checkOut) {
        alert('Please provide both dates.');
        return;
    }

    const userId = <?php echo isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'null';?>;
    if (!userId) {
        alert('Please login to book a room.');
        window.location.href = 'login.php';
        return;
    }

    fetch(HOTEL_BOOK_API, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ room_id: roomId, check_in: checkIn, check_out: checkOut, user_id: userId })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert(`Success! Booking ID: ${data.booking_id}\nTotal Cost: $${data.total_cost}`);
            loadHotelRooms();  // Refresh list
        } else {
            alert('Booking failed: ' + data.error);
        }
    })
    .catch(() => alert('Network error. Try again.'));
}

// Placeholder functions for external services - replace with real logic
function bookTour() {
    alert('Consuming Tour Service...\nReplace this with fetch(TOUR_API, {POST data})');
    // Example: fetch(TOUR_API, {method: 'POST', body: JSON.stringify({tour_id: 1})})


// ... existing loadHotelRooms and bookHotelRoom functions ...

function bookTour() {
    const url = document.getElementById('tourApiUrl').value.trim();
    if (!url) return alert('Please enter Tour API URL');
    const details = prompt('Enter tour details (e.g., tour_id, date)');
    if (details) {
        fetch(url, {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({details: details})  // Adjust payload as per group API
        })
        .then(res => res.json())
        .then(data => alert(data.success ? 'Tour booked!' : 'Error: ' + data.error))
        .catch(() => alert('Failed to connect to Tour service'));
    }
}

// Similar for bookRestaurant() and orderTaxi() using their input IDs

function orderTaxi() {
    alert('Consuming Taxi Service...\nReplace with actual API call');
}

// Client-side search filter
function filterServices() {
    const input = document.getElementById('searchInput').value.toLowerCase();
    const cards = document.querySelectorAll('.card');
    cards.forEach(card => {
        const text = card.textContent.toLowerCase();
        card.style.display = text.includes(input) ? 'block' : 'none';
    });
}

// Load rooms on page load
window.onload = loadHotelRooms;