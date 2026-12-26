<?php
/**
 * Smart Farming Information System (SFIS) User Registration
 */
require_once 'config.php'; // Loads config.php. We check for DB errors dynamically.

$error = '';
$success = '';

// Check if database is connected
$db_connected = check_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$db_connected) {
        $error = 'Database connection error. Please start XAMPP MySQL and import database.sql.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $fullname = trim($_POST['fullname'] ?? '');
        $location = $_POST['location'] ?? 'Lagos, Nigeria';

        // Coordinates mapping for major Nigerian agricultural locations
        $coordinates = [
            'Lagos, Nigeria' => ['lat' => 6.5244, 'lon' => 3.3792],
            'Abuja, Nigeria' => ['lat' => 9.0765, 'lon' => 7.3986],
            'Ibadan, Nigeria' => ['lat' => 7.3775, 'lon' => 3.9470],
            'Kano, Nigeria' => ['lat' => 12.0022, 'lon' => 8.5920],
            'Enugu, Nigeria' => ['lat' => 6.4584, 'lon' => 7.5464]
        ];

        $lat = $coordinates[$location]['lat'] ?? 6.5244;
        $lon = $coordinates[$location]['lon'] ?? 3.3792;

        if (empty($username) || empty($password) || empty($fullname)) {
            $error = 'Please fill in all fields.';
        } elseif (strlen($username) < 4) {
            $error = 'Username must be at least 4 characters.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            // Check if username is taken
            try {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
                $stmt->execute([$username]);
                if ($stmt->fetch()) {
                    $error = 'Username is already taken.';
                } else {
                    // Create user
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                    $insert = $pdo->prepare("INSERT INTO users (username, password, fullname, location, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?)");
                    $insert->execute([$username, $hashed_password, $fullname, $location, $lat, $lon]);
                    
                    set_flash_message('Registration successful! Please log in.', 'success');
                    redirect('login.php');
                }
            } catch (PDOException $e) {
                $error = 'Database error: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - SFIS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-page">

    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo"><i class="fa-solid fa-leaf"></i></div>
            <h2>Join SmartFarm</h2>
            <p>Start recording your crops and receiving local forecasts</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-circle-xmark"></i>
                <span><?php echo e($error); ?></span>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['db_connection_error'])): ?>
            <div class="alert alert-danger" style="flex-direction: column; font-size: 0.85rem; align-items: flex-start; gap: 0.25rem;">
                <strong><i class="fa-solid fa-triangle-exclamation"></i> XAMPP MySQL Offline</strong>
                <span>Please start MySQL in XAMPP Control Panel and verify 'sfis_db' setup before registering.</span>
            </div>
        <?php endif; ?>

        <form action="register.php" method="POST">
            <div class="form-group">
                <label for="fullname">Full Name</label>
                <input type="text" id="fullname" name="fullname" class="form-control" placeholder="e.g. Lekan Bello" required value="<?php echo isset($_POST['fullname']) ? e($_POST['fullname']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="e.g. lekan_farmer" required value="<?php echo isset($_POST['username']) ? e($_POST['username']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="At least 6 characters" required>
            </div>

            <div class="form-group">
                <label for="location">Farm Location (for weather mapping)</label>
                <select id="location" name="location" class="form-control">
                    <option value="Lagos, Nigeria">Lagos (South-West)</option>
                    <option value="Abuja, Nigeria">Abuja (North-Central)</option>
                    <option value="Ibadan, Nigeria">Ibadan (South-West)</option>
                    <option value="Kano, Nigeria">Kano (North-West)</option>
                    <option value="Enugu, Nigeria">Enugu (South-East)</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.8rem; margin-top: 1rem;">
                <i class="fa-solid fa-user-plus"></i> Create Account
            </button>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="login.php" style="font-weight: 600;">Log In here</a>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
