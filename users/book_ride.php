<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>احجز رحلتك - تاكسي تونات</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Bootstrap RTL -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <style>
        body {
            font-family: 'Tajawal', sans-serif;
            background-color: #f8f9fa;
            display: flex;
            height: 100vh;
            margin: 0;
        }

        .map-container {
            flex: 1.5;
            height: 100vh;
        }

        #map {
            height: 100%;
            width: 100%;
        }

        .booking-box {
            flex: 1;
            background-color: white;
            padding: 30px;
            overflow-y: auto;
            box-shadow: -2px 0 8px rgba(0,0,0,0.1);
        }

        .form-control, .form-select {
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 15px;
        }

        .btn-uber {
            background-color: #000;
            color: #fff;
            padding: 12px;
            border-radius: 10px;
            font-size: 18px;
            width: 100%;
        }

        .btn-uber:hover {
            background-color: #333;
        }

        .icon-input {
            position: relative;
        }

        .icon-input i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }
    </style>
</head>
<body>

<div class="map-container">
    <div id="map"></div>
</div>

<div class="booking-box">
    <h3 class="text-center mb-4">احجز رحلتك الآن</h3>

    <form action="process_booking.php" method="POST">
        <input type="hidden" name="user_id" value="<?php echo $_SESSION['user_id']; ?>">
        <input type="hidden" name="pickup_lat" id="pickup_lat">
        <input type="hidden" name="pickup_lng" id="pickup_lng">
        <input type="hidden" name="dest_lat" id="dest_lat">
        <input type="hidden" name="dest_lng" id="dest_lng">

        <div class="icon-input">
            <i class="fas fa-map-marker-alt"></i>
            <input type="text" class="form-control ps-5" id="pickup_location" name="pickup_location" placeholder="حدد نقطة الانطلاق من الخريطة" readonly required>
        </div>

        <div class="icon-input">
            <i class="fas fa-flag-checkered"></i>
            <input type="text" class="form-control ps-5" id="destination" name="destination" placeholder="حدد نقطة الوصول من الخريطة" readonly required>
        </div>

        <div class="row">
            <div class="col-md-6">
                <label class="form-label">تاريخ الرحلة</label>
                <input type="date" name="ride_date" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">وقت الرحلة</label>
                <input type="time" name="ride_time" class="form-control" required>
            </div>
        </div>

        <label class="form-label mt-3">طريقة الدفع</label>
        <select name="payment_method" class="form-select" required>
            <option value="cash">نقدي</option>
            <option value="credit_card">بطاقة ائتمان</option>
        </select>

        <button type="submit" class="btn btn-uber mt-3">
            <i class="fas fa-car me-2"></i> تأكيد الحجز
        </button>
    </form>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    const TOUNATE = [34.5333, -4.6333];
    let map, pickupMarker, destinationMarker, step = 0;

    function initMap() {
        map = L.map('map').setView(TOUNATE, 14);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        map.on('click', function (e) {
            const latlng = e.latlng;
            if (step === 0) {
                setPickupLocation(latlng);
                updateAddressField(latlng, 'pickup_location');
                step = 1;
            } else if (step === 1) {
                setDestinationLocation(latlng);
                updateAddressField(latlng, 'destination');
            }
        });
    }

    function setPickupLocation(latlng) {
        if (pickupMarker) map.removeLayer(pickupMarker);
        const lat = latlng.lat.toFixed(6), lng = latlng.lng.toFixed(6);
        pickupMarker = L.marker([lat, lng], {
            icon: L.icon({
                iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-green.png',
                iconSize: [25, 41]
            }),
            draggable: true
        }).addTo(map).bindPopup('نقطة الانطلاق').openPopup();

        document.getElementById('pickup_lat').value = lat;
        document.getElementById('pickup_lng').value = lng;

        pickupMarker.on('dragend', function (e) {
            const newPos = e.target.getLatLng();
            document.getElementById('pickup_lat').value = newPos.lat.toFixed(6);
            document.getElementById('pickup_lng').value = newPos.lng.toFixed(6);
            updateAddressField(newPos, 'pickup_location');
        });
    }

    function setDestinationLocation(latlng) {
        if (destinationMarker) map.removeLayer(destinationMarker);
        const lat = latlng.lat.toFixed(6), lng = latlng.lng.toFixed(6);
        destinationMarker = L.marker([lat, lng], {
            icon: L.icon({
                iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-red.png',
                iconSize: [25, 41]
            }),
            draggable: true
        }).addTo(map).bindPopup('نقطة الوصول').openPopup();

        document.getElementById('dest_lat').value = lat;
        document.getElementById('dest_lng').value = lng;

        destinationMarker.on('dragend', function (e) {
            const newPos = e.target.getLatLng();
            document.getElementById('dest_lat').value = newPos.lat.toFixed(6);
            document.getElementById('dest_lng').value = newPos.lng.toFixed(6);
            updateAddressField(newPos, 'destination');
        });
    }

    async function updateAddressField(latlng, fieldId) {
        try {
            const res = await fetch(`https://nominatim.openstreetmap.org/reverse?lat=${latlng.lat}&lon=${latlng.lng}&format=json&accept-language=ar`);
            const data = await res.json();
            document.getElementById(fieldId).value = data.display_name || "عنوان غير معروف";
        } catch (error) {
            console.error("خطأ في جلب العنوان:", error);
        }
    }

    window.onload = initMap;
</script>

</body>
</html>
