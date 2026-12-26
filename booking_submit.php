<?php
/** Bonhomme Travels - booking submission (two steps). */
declare(strict_types=1);

function esc($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function scalar_post(string $key): string {
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}
function show_error(string $message, int $code = 400): void {
    http_response_code($code);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Booking error</title><link rel="stylesheet" href="styles.css?v=20261222a"></head><body><div class="container"><div class="booking-card"><h1>Unable to process booking</h1><p>' . esc($message) . '</p><p><a href="index.html">Return to booking</a></p></div></div></body></html>';
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: index.html', true, 303);
    exit;
}

$step = scalar_post('form_step');
$booking_type = scalar_post('booking_type');
if (!in_array($booking_type, ['standard', 'airport'], true)) {
    show_error('Invalid booking type.');
}

// New index.html names. These are preserved across the customer-information step.
$journey_fields = [
    'booking_type', 'travel_date', 'travel_time', 'origin_address',
    'destination_address', 'journey_type', 'flight_number', 'passengers',
    'luggage', 'pets', 'vehicle_class', 'note',
    // Optional GPS fields, if added to the front-end in the future.
    'origin_lat', 'origin_lng', 'destination_lat', 'destination_lng'
];
$journey = [];
foreach ($journey_fields as $field) {
    $journey[$field] = scalar_post($field);
}

if ($step !== 'confirm') {
    // First submission: display customer information without saving anything.
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Bonhomme Travels - Customer Information</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=ADLaM+Display&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/fontawesome-free-7.3.1-web/css/all.min.css">
<link rel="stylesheet" href="styles.css?v=20261222a">
</head>
<body>
<div class="container"><div class="booking-card">
    <div style="text-align:center;">
        <img src="images/favicon.png" width="150" alt="Bonhomme Travels Ltd" style="vertical-align:middle;display:inline-block;">
        <div class="moto" style="background:none;box-shadow:none;"><h2><b>Always on time, always focused on your comfort.</b></h2></div>
        <div class="separator"></div>
        <h1 style="color:#d3b48A;">Customer Information</h1>
    </div>
    <div class="separator"></div>
    <form method="post" action="booking_submit.php">
        <input type="hidden" name="form_step" value="confirm">
        <?php foreach ($journey as $key => $value): ?>
        <input type="hidden" name="<?= esc($key) ?>" value="<?= esc($value) ?>">
        <?php endforeach; ?>
        <div class="form-row">
            <div class="field"><i class="fa-regular fa-address-card"></i><input type="text" name="last_name" placeholder="Family name" autocomplete="family-name" required></div>
            <div class="field"><i class="fa-regular fa-user"></i><input type="text" name="first_name" placeholder="First name" autocomplete="given-name" required></div>
        </div>
        <div class="field row">
            <div class="field" style="width:30%;"><i class="fa-solid fa-phone"></i><input type="tel" name="phone" placeholder="Phone number" autocomplete="tel" required></div>
            <div class="field" style="width:70%;"><i class="fa-solid fa-at"></i><input type="email" name="email" placeholder="Email address" autocomplete="email" required></div>
        </div>
        <div class="separator"></div>
        <div class="field full-width"><i class="fa-solid fa-home"></i><input type="text" name="customer_address" placeholder="Street address" autocomplete="street-address"></div>
        <div class="field row">
            <div class="field" style="width:30%;"><i class="fa-solid fa-envelope"></i><input type="text" name="customer_postcode" placeholder="Zip code" autocomplete="postal-code"></div>
            <div class="field" style="width:70%;"><i class="fa-solid fa-city"></i><input type="text" name="customer_city" placeholder="City" autocomplete="address-level2"></div>
        </div>
        <button class="submit-btn" type="submit">CONFIRM RESERVATION</button>
    </form>
</div></div>
</body>
</html>
<?php
    exit;
}

// Second submission: validate, insert, then email.
$first_name = scalar_post('first_name');
$last_name = scalar_post('last_name');
$phone = scalar_post('phone');
$email = scalar_post('email');
$customer_address = scalar_post('customer_address');
$customer_city = scalar_post('customer_city');
$customer_postcode = scalar_post('customer_postcode');

if ($first_name === '' || $last_name === '' || $phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    show_error('Please provide your name, phone number and a valid email address.');
}
$pickup_address = $journey['origin_address'];
$destination_address = $journey['destination_address'];
$date = $journey['travel_date'];
$time = $journey['travel_time'];
$dt = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time);
if (!$dt || $dt->format('Y-m-d H:i') !== $date . ' ' . $time) {
    show_error('Please select a valid journey date and time.');
}
$travel_datetime = $dt->format('Y-m-d H:i:s');
if ($pickup_address === '' || $destination_address === '') {
    show_error('Please provide the pickup and destination addresses.');
}
$vehicle_type = $journey['vehicle_class'];
if (!in_array($vehicle_type, ['Business Class', 'First Class', 'Luxury SUV', 'Business Van'], true)) {
    show_error('Please select a valid vehicle class.');
}
$passengers_raw = $journey['passengers'];
if (!in_array($passengers_raw, ['1', '2', '3', '4', '5+'], true)) {
    show_error('Please select the number of passengers.');
}
// The existing bookings schema has numeric passengers/luggage/pets columns.
// "5+" is stored as 5 (minimum), and pets as a yes/no flag.
$passengers = $passengers_raw === '5+' ? 5 : (int)$passengers_raw;
$luggage_raw = $journey['luggage'];
if (!in_array($luggage_raw, ['', 'None', '1', '2', '3', '4', '5+'], true)) {
    show_error('Invalid luggage selection.');
}
$luggage = $luggage_raw === '5+' ? 5 : (ctype_digit($luggage_raw) ? (int)$luggage_raw : 0);
$pets_raw = $journey['pets'];
if (!in_array($pets_raw, ['', 'None', 'Small', 'Medium', 'Large'], true)) {
    show_error('Invalid pet selection.');
}
$pets = ($pets_raw !== '' && $pets_raw !== 'None') ? 1 : 0;
$flight_number = $booking_type === 'airport' ? $journey['flight_number'] : '';
$note = $journey['note'];
$journey_type = $booking_type === 'standard' ? $journey['journey_type'] : '';
if ($booking_type === 'standard' && !in_array($journey_type, ['One Way', 'Return'], true)) {
    show_error('Please select a valid journey type.');
}
// Preserve the journey type and pet size in the existing note column (no schema change).
$extra_notes = [];
if ($journey_type !== '') $extra_notes[] = 'Journey type: ' . $journey_type;
if ($pets_raw !== '' && $pets_raw !== 'None') $extra_notes[] = 'Pet size: ' . $pets_raw;
if ($passengers_raw === '5+') $extra_notes[] = 'Passengers: 5+';
if ($luggage_raw === '5+') $extra_notes[] = 'Luggage: 5+';
if ($extra_notes) $note = implode("\n", $extra_notes) . ($note !== '' ? "\n" . $note : '');

$coordinate = static function (string $key, float $min, float $max) use ($journey): ?float {
    $raw = $journey[$key];
    if ($raw === '' || !is_numeric($raw)) return null;
    $number = (float)$raw;
    return is_finite($number) && $number >= $min && $number <= $max ? $number : null;
};
$pickup_lat = $coordinate('origin_lat', -90, 90);
$pickup_lng = $coordinate('origin_lng', -180, 180);
$destination_lat = $coordinate('destination_lat', -90, 90);
$destination_lng = $coordinate('destination_lng', -180, 180);
$status = 'pending';

try {
    require_once __DIR__ . '/config.php'; // Provides $pdo; do not duplicate credentials.
    $sql = 'INSERT INTO bookings (
        booking_type, first_name, last_name, phone, email,
        customer_address, customer_city, customer_postcode,
        pickup_address, pickup_lat, pickup_lng,
        destination_address, destination_lat, destination_lng,
        travel_datetime, flight_number, passengers, vehicle_type,
        pets, luggage, note, status
    ) VALUES (
        :booking_type, :first_name, :last_name, :phone, :email,
        :customer_address, :customer_city, :customer_postcode,
        :pickup_address, :pickup_lat, :pickup_lng,
        :destination_address, :destination_lat, :destination_lng,
        :travel_datetime, :flight_number, :passengers, :vehicle_type,
        :pets, :luggage, :note, :status
    )';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'booking_type' => $booking_type, 'first_name' => $first_name,
        'last_name' => $last_name, 'phone' => $phone, 'email' => $email,
        'customer_address' => $customer_address, 'customer_city' => $customer_city,
        'customer_postcode' => $customer_postcode,
        'pickup_address' => $pickup_address, 'pickup_lat' => $pickup_lat,
        'pickup_lng' => $pickup_lng, 'destination_address' => $destination_address,
        'destination_lat' => $destination_lat, 'destination_lng' => $destination_lng,
        'travel_datetime' => $travel_datetime, 'flight_number' => $flight_number,
        'passengers' => $passengers, 'vehicle_type' => $vehicle_type,
        'pets' => $pets, 'luggage' => $luggage, 'note' => $note,
        'status' => $status
    ]);
} catch (Throwable $e) {
    error_log('Booking insert failed: ' . $e->getMessage());
    show_error('Your booking could not be saved. Please try again or contact us.', 500);
}
/* MAIL TO BOOKING TEAM */
$to = 'booking@vb.lesrubbens.info'; //, valeriebonhomme@gmail.com';
$subject = 'New Booking Request';
$message = "NEW BOOKING REQUEST\n=========================================\nCUSTOMER\n"
    . "First Name: $first_name\nLast Name: $last_name\nPhone: $phone\nEmail: $email\n"
    . "Address: $customer_address\nCity: $customer_city\nPostcode: $customer_postcode\n"
    . "=========================================\nJOURNEY\n"
    . "Booking Type: $booking_type\nJourney Type: $journey_type\n"
    . "Pickup: $pickup_address\nDestination: $destination_address\n"
    . "Date & Time: $travel_datetime\nPassengers: $passengers_raw\n"
    . "Vehicle: $vehicle_type\nFlight Number: $flight_number\n"
    . "Pets: $pets_raw\nLuggage: $luggage_raw\n"
    . "=========================================\nDriver Notes\n$note\n";
// Prevent header injection; PHP mail() may be disabled by hosting configuration.
$headers = "From: Bonhomme Travels Ltd <booking@vb.lesrubbens.info>\r\nReply-To: booking@vb.lesrubbens.info\r\nContent-Type: text/plain; charset=UTF-8\r\n";
if (!mail($to, $subject, $message, $headers)) {
    error_log('Booking saved but notification email failed.');
}

/* MAIL TO CUSTOMER */
$to = $email;
$subject = 'Your Booking Confirmation';
$message = "Dear $first_name $last_name,\n\nThank you for your booking with Bonhomme Travels Ltd.\n\nHere are the details of your booking:\n\n"
    . "Booking Type: $booking_type\nJourney Type: $journey_type\n"
    . "Pickup: $pickup_address\nDestination: $destination_address\n"
    . "Date & Time: $travel_datetime\nPassengers: $passengers_raw\n"
    . "Vehicle: $vehicle_type\nFlight Number: $flight_number\n"
    . "Pets: $pets_raw\nLuggage: $luggage_raw\n"
    . "=========================================\nDriver Notes\n$note\n\nBest regards,\nBonhomme Travels Ltd";
$headers = "From: Bonhomme Travels Ltd <booking@vb.lesrubbens.info>\r\nReply-To: booking@vb.lesrubbens.info\r\nContent-Type: text/plain; charset=UTF-8\r\n";
if (!mail($to, $subject, $message, $headers)) {
    error_log('Booking saved but notification email failed.');
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Bonhomme Travels</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=ADLaM+Display&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="css/fontawesome-free-7.3.1-web/css/all.min.css">
        <link rel="stylesheet" href="css/styles_carpicker.css?v=20261222a">
        <link rel="stylesheet" href="styles.css?v=20261222a">
    </head>

<body>

<div class="container" style="height:100vh;">
    <div class="company-card">
        <div>
            <img src="images/Bonhomme Travels Ltd gold.png" alt="Bonhomme Travels Ltd Logo" width="45%;">
        </div>
        <div class="moto">
            <h2>Distinction, Elegance & Discretion</h2>
            <p>Your booking request has been received successfully.</p>
            <p>One of our team members will contact you shortly to confirm your journey.</p>
            <p style="font-style:italic;text-align:right; margin-right:100px;"><strong>Bonhomme Travels Ltd</strong> - Travel In Style</p>
            <p>If you have any questions or need immediate assistance, please contact us at <a style="color:white;" href="mailto:booking@vb.lesrubbens.info">booking@vb.lesrubbens.info</a></p>
        </div>
</div>

</body>
</html>

