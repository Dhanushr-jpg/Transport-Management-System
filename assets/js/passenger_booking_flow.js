document.addEventListener('DOMContentLoaded', function () {
    // DOM Elements
    const step1LocationDiv = document.getElementById('step1_location');
    const step2RideDetailsDiv = document.getElementById('step2_ride_details');
    const finalBookingForm = document.getElementById('finalBookingForm');

    const pickupNameInput = document.getElementById('pickup_location_name');
    const searchPickupBtn = document.getElementById('searchPickupBtn');
    const pickupResultsDiv = document.getElementById('pickup_results');

    const dropoffNameInput = document.getElementById('dropoff_location_name');
    const searchDropoffBtn = document.getElementById('searchDropoffBtn');
    const dropoffResultsDiv = document.getElementById('dropoff_results');

    const confirmLocationsBtn = document.getElementById('confirmLocationsBtn');

    const confirmedPickupSpan = document.getElementById('confirmed_pickup');
    const confirmedDropoffSpan = document.getElementById('confirmed_dropoff');
    const estimatedDistanceSpan = document.getElementById('estimated_distance');
    const vehicleOptionsDiv = document.getElementById('vehicle_options');
    const estimatedFareSpan = document.getElementById('estimated_fare');
    const fareCalculationNote = document.getElementById('fare_calculation_note');

    // Hidden form fields for final submission
    const finalPickupName = document.getElementById('final_pickup_name');
    const finalPickupLat = document.getElementById('final_pickup_lat');
    const finalPickupLng = document.getElementById('final_pickup_lng');
    const finalDropoffName = document.getElementById('final_dropoff_name');
    const finalDropoffLat = document.getElementById('final_dropoff_lat');
    const finalDropoffLng = document.getElementById('final_dropoff_lng');
    const finalVehicleType = document.getElementById('final_vehicle_type');
    const finalFare = document.getElementById('final_fare');
    const finalDistance = document.getElementById('final_distance');

    // State variables
    let pickupCoords = null;
    let dropoffCoords = null;
    let calculatedDistanceKm = 0;

    // Vehicle Types and Rates (configure as needed)
    const vehicleTypes = [
        { name: 'Auto', ratePerKm: 8, baseFare: 20, image: 'auto_icon.png' }, // Add image paths if you have them
        { name: 'Mini', ratePerKm: 10, baseFare: 30, image: 'mini_icon.png' },
        { name: 'SUV', ratePerKm: 15, baseFare: 50, image: 'suv_icon.png' },
        { name: 'Luxury', ratePerKm: 25, baseFare: 100, image: 'luxury_icon.png' }
    ];

    // --- Geocoding Function (Nominatim) ---
    async function geocodeAddress(address, resultsDiv, callback) {
        if (address.length < 3) {
            resultsDiv.innerHTML = '<small>Please enter at least 3 characters.</small>';
            if (callback) callback(null);
            return;
        }
        resultsDiv.innerHTML = '<small>Searching...</small>';
        try {
            const response = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}&limit=5&countrycodes=IN`); // Added country code for better results
            if (!response.ok) throw new Error(`API error: ${response.status}`);
            const data = await response.json();
            resultsDiv.innerHTML = '';

            if (data && data.length > 0) {
                data.forEach(place => {
                    const item = document.createElement('div');
                    item.textContent = place.display_name;
                    item.addEventListener('click', function() {
                        if (callback) callback({
                            name: place.display_name,
                            lat: parseFloat(place.lat),
                            lon: parseFloat(place.lon)
                        });
                        resultsDiv.innerHTML = ''; // Clear after selection
                    });
                    resultsDiv.appendChild(item);
                });
            } else {
                resultsDiv.innerHTML = '<small>No results found.</small>';
                if (callback) callback(null);
            }
        } catch (error) {
            console.error('Geocoding error:', error);
            resultsDiv.innerHTML = `<small>Error: ${error.message}.</small>`;
            if (callback) callback(null);
        }
    }

    // Event Listeners for Geocoding Search
    searchPickupBtn.addEventListener('click', () => {
        geocodeAddress(pickupNameInput.value, pickupResultsDiv, (result) => {
            if (result) {
                pickupNameInput.value = result.name; // Update input with full name
                pickupCoords = { lat: result.lat, lon: result.lon, name: result.name };
                console.log("Pickup selected:", pickupCoords);
            } else {
                pickupCoords = null;
            }
        });
    });
    // Add keypress 'Enter' for search inputs if desired (similar to previous map example)

    searchDropoffBtn.addEventListener('click', () => {
        geocodeAddress(dropoffNameInput.value, dropoffResultsDiv, (result) => {
            if (result) {
                dropoffNameInput.value = result.name; // Update input with full name
                dropoffCoords = { lat: result.lat, lon: result.lon, name: result.name };
                console.log("Dropoff selected:", dropoffCoords);
            } else {
                dropoffCoords = null;
            }
        });
    });

    // --- Haversine Distance Calculation ---
    function calculateHaversineDistance(coords1, coords2) {
        if (!coords1 || !coords2) return 0;

        const R = 6371; // Radius of the Earth in km
        const dLat = (coords2.lat - coords1.lat) * Math.PI / 180;
        const dLon = (coords2.lon - coords1.lon) * Math.PI / 180;
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(coords1.lat * Math.PI / 180) * Math.cos(coords2.lat * Math.PI / 180) *
            Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return R * c; // Distance in km
    }

    // --- Populate Vehicle Options ---
    function populateVehicleOptions() {
        vehicleOptionsDiv.innerHTML = '';
        vehicleTypes.forEach(type => {
            const optionDiv = document.createElement('div');
            optionDiv.classList.add('vehicle-option');
            optionDiv.dataset.name = type.name;
            optionDiv.dataset.rate = type.ratePerKm;
            optionDiv.dataset.base = type.baseFare;

            // Optional: Add image
            // if (type.image) {
            //     const img = document.createElement('img');
            //     img.src = `../assets/images/${type.image}`; // Adjust path
            //     img.alt = type.name;
            //     optionDiv.appendChild(img);
            // }

            const nameP = document.createElement('p');
            nameP.classList.add('vehicle-name');
            nameP.textContent = type.name;
            optionDiv.appendChild(nameP);

            const rateP = document.createElement('p');
            rateP.classList.add('vehicle-rate');
            rateP.textContent = `₹${type.ratePerKm}/km + ₹${type.baseFare} base`;
            optionDiv.appendChild(rateP);

            optionDiv.addEventListener('click', function() {
                // Remove 'selected' from other options
                document.querySelectorAll('.vehicle-option.selected').forEach(el => el.classList.remove('selected'));
                this.classList.add('selected'); // Add 'selected' to clicked one
                calculateAndDisplayFare(this.dataset.name, parseFloat(this.dataset.rate), parseFloat(this.dataset.base));
            });
            vehicleOptionsDiv.appendChild(optionDiv);
        });
    }

    // --- Calculate and Display Fare ---
    function calculateAndDisplayFare(vehicleName, ratePerKm, baseFare) {
        if (calculatedDistanceKm <= 0) {
            estimatedFareSpan.textContent = "N/A (Check distance)";
            return;
        }
        const fare = baseFare + (ratePerKm * calculatedDistanceKm);
        estimatedFareSpan.textContent = `₹${fare.toFixed(2)}`;
        fareCalculationNote.textContent = `Fare: ₹${baseFare} (base) + (₹${ratePerKm}/km * ${calculatedDistanceKm.toFixed(1)} km)`;
        fareCalculationNote.style.display = 'block';

        // Populate final hidden form fields
        finalVehicleType.value = vehicleName;
        finalFare.value = fare.toFixed(2);
        finalBookingForm.style.display = 'block'; // Show the final request button
    }

    // --- "Confirm Locations" Button Logic ---
    confirmLocationsBtn.addEventListener('click', function() {
        if (!pickupCoords || !dropoffCoords) {
            alert("Please select valid pickup and drop-off locations first using the search.");
            return;
        }
        if (pickupCoords.name === dropoffCoords.name && pickupCoords.lat === dropoffCoords.lat) {
            alert("Pickup and drop-off locations cannot be the same.");
            return;
        }

        confirmedPickupSpan.textContent = pickupCoords.name;
        confirmedDropoffSpan.textContent = dropoffCoords.name;

        calculatedDistanceKm = calculateHaversineDistance(pickupCoords, dropoffCoords);
        estimatedDistanceSpan.textContent = calculatedDistanceKm > 0 ? `${calculatedDistanceKm.toFixed(1)} km` : "Could not calculate. Check locations.";

        if (calculatedDistanceKm > 0) {
            populateVehicleOptions();
            step1LocationDiv.style.display = 'none'; // Hide step 1
            step2RideDetailsDiv.style.display = 'block'; // Show step 2
            estimatedFareSpan.textContent = "₹0.00 (Select Vehicle)"; // Reset fare display
            fareCalculationNote.style.display = 'none';
            finalBookingForm.style.display = 'none'; // Hide request button until vehicle selected

            // Populate some final hidden fields now
            finalPickupName.value = pickupCoords.name;
            finalPickupLat.value = pickupCoords.lat.toFixed(8);
            finalPickupLng.value = pickupCoords.lon.toFixed(8);
            finalDropoffName.value = dropoffCoords.name;
            finalDropoffLat.value = dropoffCoords.lat.toFixed(8);
            finalDropoffLng.value = dropoffCoords.lon.toFixed(8);
            finalDistance.value = calculatedDistanceKm.toFixed(2);
        } else {
            alert("Could not calculate distance. Please ensure both pickup and dropoff locations are valid and different.");
        }
    });

    // Final Form Submission (Optional: Add extra validation here if needed)
    // finalBookingForm.addEventListener('submit', function(event) {
    //     if (!finalVehicleType.value || parseFloat(finalFare.value) <= 0) {
    //         event.preventDefault();
    //         alert("Please select a vehicle type to see the fare before requesting.");
    //         return;
    //     }
    //     // Data is already in hidden fields, so default submission will work
    // });

});