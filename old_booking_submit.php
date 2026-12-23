<?php

/*****************************************************************
 * DATABASE CONFIGURATION
 *****************************************************************/

define('DB_HOST', 'mysql.hostinger.fr');
define('DB_NAME', 'u656092642_VBTransport');
define('DB_USER', 'u656092642_crubbens');
define('DB_PASS', 'rub01BENS!');

/*****************************************************************
 * DATABASE CONNECTION
 *****************************************************************/

try {

    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]
    );

} catch (PDOException $e) {

    die("Database connection failed.");
}

/*****************************************************************
 * STEP 1
 * DISPLAY CUSTOMER FORM
 *****************************************************************/

if (!isset($_POST['form_step'])) {

?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">

<title>Customer Information</title>

<style>

body{
    background:#111;
    color:#fff;
    font-family:Arial,Helvetica,sans-serif;
}

.container{
    max-width:800px;
    margin:40px auto;
    padding:25px;
}

h2{
    text-align:center;
    color:#d4af37;
}

label{
    display:block;
    margin-bottom:5px;
    margin-top:15px;
}

input{
    width:100%;
    padding:12px;
    border-radius:5px;
    border:none;
    box-sizing:border-box;
}

button{
    font-family: 'Play', Helvetica, Arial, Lucida, sans-serif;
    font-weight: 600;
    font-size: 1.5vw;
    padding: 10px 20px;
    width:40%;
    margin-top:25px;
    border:none;
    background:#d4af37;
    color:#000;
    cursor:pointer;
    border-radius:8px;
    box-shadow: 5px 3px 5px rgba(255, 255, 224, 0.5);
    
    transition: box-shadow 0.5s ease;
}

button:hover {
    color:red;
    border: 1px solid silver;
    box-shadow: 5px 3px 5px rgba(0, 0, 0, 0.5) inset;
}

.entete{
    text-align:center;
}

</style>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Play:wght@400;700&display=swap" rel="stylesheet">
</head>

<body>

<div class="container">
 <div class="entete">
    <h1><img src="../images/favicon.png" width="150" alt="Bonhomme Travels Ltd" style="vertical-align:middle; display: inline-block;">
    Customer Information</h1>
</div>

<form method="post" action="">

<input type="hidden" name="form_step" value="2">

<?php

foreach ($_POST as $key => $value) {

    if (is_array($value)) {
        continue;
    }

    echo '<input type="hidden" name="' .
        htmlspecialchars($key) .
        '" value="' .
        htmlspecialchars($value) .
        '">';
}

?>

<label>First Name *</label>
<input type="text" name="first_name" required>

<label>Last Name *</label>
<input type="text" name="last_name" required>

<label>Phone Number *</label>
<input type="tel" name="phone" required>

<label>Email Address *</label>
<input type="email" name="email" required>

<label>Address</label>
<input type="text" name="customer_address">

<label>City</label>
<input type="text" name="customer_city">

<label>Postcode</label>
<input type="text" name="customer_postcode">

<div style="text-align:center;">
<button type="submit">
Confirm Reservation
</button>
</div>
</form>

</div>

</body>
</html>
<?php

exit;

}

/*****************************************************************
 * STEP 2
 * RETRIEVE DATA
 *****************************************************************/

$booking_type = $_POST['booking_type'] ?? 'standard';

$first_name = trim($_POST['first_name'] ?? '');
$last_name = trim($_POST['last_name'] ?? '');

$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');

$customer_address = trim($_POST['customer_address'] ?? '');
$customer_city = trim($_POST['customer_city'] ?? '');
$customer_postcode = trim($_POST['customer_postcode'] ?? '');

$pickup_address = trim($_POST[$booking_type.'_origin_address'] ?? '');
$pickup_lat = $_POST[$booking_type.'_origin_lat'] ?? null;
$pickup_lng = $_POST[$booking_type.'_origin_lng'] ?? null;

$destination_address = trim($_POST[$booking_type.'_destination_address'] ?? '');
$destination_lat = $_POST[$booking_type.'_destination_lat'] ?? null;
$destination_lng = $_POST[$booking_type.'_destination_lng'] ?? null;

$travel_datetime = trim($_POST[$booking_type.'_datetime'] ?? '');

$flight_number = trim($_POST['airport_flight_number'] ?? '');

$passengers = 1;
$vehicle_type = 'standard';

$pets = isset($_POST[$booking_type.'_pets']) ? 1 : 0;
$luggage = isset($_POST[$booking_type.'_luggage']) ? 1 : 0;

$note = trim($_POST[$booking_type.'_note'] ?? '');

$status = 'pending';

/*****************************************************************
 * SAVE TO DATABASE
 *****************************************************************/

$sql = "
INSERT INTO bookings (

    booking_type,

    first_name,
    last_name,

    phone,
    email,

    customer_address,
    customer_city,
    customer_postcode,

    pickup_address,
    pickup_lat,
    pickup_lng,

    destination_address,
    destination_lat,
    destination_lng,

    travel_datetime,

    flight_number,

    passengers,
    vehicle_type,

    pets,
    luggage,

    note,

    status

) VALUES (

    :booking_type,

    :first_name,
    :last_name,

    :phone,
    :email,

    :customer_address,
    :customer_city,
    :customer_postcode,

    :pickup_address,
    :pickup_lat,
    :pickup_lng,

    :destination_address,
    :destination_lat,
    :destination_lng,

    :travel_datetime,

    :flight_number,

    :passengers,
    :vehicle_type,

    :pets,
    :luggage,

    :note,

    :status
)
";

$stmt = $pdo->prepare($sql);

$stmt->execute([

    'booking_type' => $booking_type,

    'first_name' => $first_name,
    'last_name' => $last_name,

    'phone' => $phone,
    'email' => $email,

    'customer_address' => $customer_address,
    'customer_city' => $customer_city,
    'customer_postcode' => $customer_postcode,

    'pickup_address' => $pickup_address,
    'pickup_lat' => $pickup_lat,
    'pickup_lng' => $pickup_lng,

    'destination_address' => $destination_address,
    'destination_lat' => $destination_lat,
    'destination_lng' => $destination_lng,

    'travel_datetime' => $travel_datetime,

    'flight_number' => $flight_number,

    'passengers' => $passengers,
    'vehicle_type' => $vehicle_type,

    'pets' => $pets,
    'luggage' => $luggage,

    'note' => $note,

    'status' => $status
]);

/*****************************************************************
 * SEND EMAIL
 *****************************************************************/

$to = "crubbens@gmail.com, valeriebonhomme@gmail.com"; //, valeriebonhomme@gmail.com

$subject = "New Booking Request";

$message = "

NEW BOOKING REQUEST

=================================================

CUSTOMER

First Name : $first_name
Last Name  : $last_name
Phone      : $phone
Email      : $email

Address    : $customer_address
City       : $customer_city
Postcode   : $customer_postcode

=================================================

JOURNEY

Booking Type : $booking_type

Pickup :
$pickup_address

Destination :
$destination_address

Date & Time :
$travel_datetime

Passengers :
$passengers

Vehicle :
$vehicle_type

Flight Number :
$flight_number

Pets :
" . ($pets ? 'YES' : 'NO') . "

Luggage :
" . ($luggage ? 'YES' : 'NO') . "

=================================================

Driver Notes

$note

";

$headers = "From: noreply@vb.lesrubbens.info\r\n";
$headers .= "Reply-To: $email\r\n";

@mail($to, $subject, $message, $headers);

/*****************************************************************
 * CONFIRMATION PAGE
 *****************************************************************/

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">

<title>Reservation Confirmed</title>

<style>

body{
    background:#111;
    color:#fff;
    font-family:Arial,Helvetica,sans-serif;
    text-align:center;
    padding:60px 20px;
}

h1{
    color:#d4af37;
}

.box{
    max-width:700px;
    margin:auto;
}

</style>

</head>

<body>

<div class="box">
<div class="entete">
    <h1><img src="../images/favicon.png" width="150" alt="Bonhomme Travels Ltd" style="vertical-align:middle; display: inline-block;">
    Thank You!</h1>
</div>


<p>Your booking request has been received successfully.</p>

<p>One of our team members will contact you shortly to confirm your journey.</p>

<p><strong>Bonhomme Travels Ltd</strong><br>
Travel In Style</p>

</div>

</body>