<?php
// index.php - Main landing page for Boarding Z
session_start();
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'config/helpers.php';

// Check DB connection
$db = new Database();
try {
    $conn = $db->getConnection();
    $db_ok = true;
} catch (Exception $e) {
    $db_ok = false;
    $db_error = $e->getMessage();
}

$is_logged_in = isLoggedIn();
$user_role = $is_logged_in ? $_SESSION['role'] ?? 'user' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boarding Z - Find Your Perfect Stay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/custom.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand fw-bold" href="/">Boarding Z</a>
            <div class="navbar-nav ms-auto">
                <?php if ($is_logged_in): ?>
                    <a class="nav-link" href="user/profile.php">Profile</a>
                    <?php if ($user_role === 'admin'): ?>
                        <a class="nav-link" href="admin/index.php">Admin Dashboard</a>
                    <?php else: ?>
                        <a class="nav-link" href="user/rooms.php">My Bookings</a>
                    <?php endif; ?>
                    <a class="nav-link" href="user/logout.php">Logout</a>
                <?php else: ?>
                    <a class="nav-link" href="user/login.php">Login</a>
                    <a class="nav-link" href="user/register.php">Register</a>
                <?php endif; ?>
                <a class="nav-link" href="user/rooms.php">View Rooms</a>
                <?php if ($user_role === 'admin'): ?>
                    <a class="nav-link" href="admin/login.php">Admin</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <div class="row align-items-center min-vh-75">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold text-primary mb-4">Welcome to Boarding Z</h1>
                <p class="lead mb-4">Find comfortable boarding rooms with easy booking, secure payments, and wallet management. Perfect for students and professionals.</p>
                <div class="d-flex gap-3 flex-wrap">
                    <a href="user/rooms.php" class="btn btn-primary btn-lg">Browse Rooms</a>
                    <?php if (!$is_logged_in): ?>
                        <a href="user/register.php" class="btn btn-outline-primary btn-lg">Get Started</a>
                    <?php endif; ?>
                </div>
                <?php if (isset($db_error)): ?>
                    <div class="alert alert-danger mt-4">Database connection failed: <?= htmlspecialchars($db_error) ?></div>
                <?php endif; ?>
            </div>
            <div class="col-lg-6 text-center">
                <img src="assets/images/boarding-hero.jpg" alt="Boarding Hero" class="img-fluid rounded shadow" style="height: 400px; object-fit: cover;" onerror="this.src='https://via.placeholder.com/500x400?text=Boarding+Z';">
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/css/js/app.js"></script>
</body>
</html>
