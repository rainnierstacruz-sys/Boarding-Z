<?php
session_start();
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../config/helpers.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = 'Please login to make a booking.';
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle CSRF
if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    $_SESSION['error'] = 'Invalid security token.';
    header('Location: booking.php');
    exit();
}
unset($_SESSION['csrf_token']);

// Check if form submitted
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    $_SESSION['error'] = 'Invalid request method.';
    header('Location: booking.php');
    exit();
}

// Sanitize and validate input
$room_id = filter_input(INPUT_POST, 'room_id', FILTER_VALIDATE_INT);
$check_in = trim($_POST['check_in'] ?? '');
$check_out = trim($_POST['check_out'] ?? '');
$num_guests = filter_input(INPUT_POST, 'num_guests', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);

if (!$room_id || !$check_in || !$check_out || !$num_guests) {
    $_SESSION['error'] = 'All fields are required.';
    header('Location: booking.php');
    exit();
}

// Validate dates
$check_in_date = new DateTime($check_in);
$check_out_date = new DateTime($check_out);
if ($check_out_date <= $check_in_date) {
    $_SESSION['error'] = 'Check-out date must be after check-in date.';
    header('Location: booking.php');
    exit();
}

$days = $check_out_date->diff($check_in_date)->days;
if ($days > 30) { // Limit to 30 days max
    $_SESSION['error'] = 'Booking cannot exceed 30 days.';
    header('Location: booking.php');
    exit();
}

// Database connection
$database = new Database();
$db = $database->getConnection();

// Fetch room details
$stmt = $db->prepare("SELECT room_number, price_per_night, status FROM rooms WHERE id = ? AND status = 'available'");
$stmt->execute([$room_id]);
$room = $stmt->fetch();

if (!$room) {
    $_SESSION['error'] = 'Room not found or unavailable.';
    header('Location: rooms.php');
    exit();
}

$price_per_night = $room['price_per_night'];
$total_price = $days * $price_per_night * $num_guests;

// Check availability
$stmt = $db->prepare("
    SELECT COUNT(*) as count 
    FROM bookings 
    WHERE room_id = ? 
    AND status != 'cancelled'
    AND (
        (check_in <= ? AND check_out > ?) OR 
        (check_in < ? AND check_out >= ?) OR 
        (check_in >= ? AND check_out <= ?)
    )
");
$stmt->execute([$room_id, $check_out, $check_in, $check_out, $check_in, $check_in, $check_out]);
if ($stmt->fetch()['count'] > 0) {
    $_SESSION['error'] = 'Room not available for selected dates.';
    header('Location: rooms.php');
    exit();
}

// Check wallet balance
$stmt = $db->prepare("SELECT balance FROM wallet WHERE user_id = ?");
$stmt->execute([$user_id]);
$wallet = $stmt->fetch();
if (!$wallet || $wallet['balance'] < $total_price) {
    $_SESSION['error'] = 'Insufficient wallet balance. Please recharge.';
    header('Location: wallet.php');
    exit();
}

// Start transaction
$db->beginTransaction();

try {
    // Deduct from wallet
    $stmt = $db->prepare("UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?");
    $stmt->execute([$total_price, $user_id]);

    // Insert booking
    $stmt = $db->prepare("
        INSERT INTO bookings (user_id, room_id, check_in, check_out, num_guests, total_price, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, 'confirmed', NOW())
    ");
    $stmt->execute([$user_id, $room_id, $check_in, $check_out, $num_guests, $total_price]);

    // Optionally update room status if immediate occupancy, but for bookings keep available until check-in
    // UPDATE rooms SET status = 'booked' WHERE id = ?; // Uncomment if needed

    $db->commit();
    $_SESSION['success'] = 'Booking confirmed successfully! Total: ₱' . number_format($total_price, 2);
} catch (Exception $e) {
    $db->rollBack();
    $_SESSION['error'] = 'Booking failed. Please try again.';
    header('Location: rooms.php');
    exit();
}

header('Location: bookings.php');
exit();
?>

