<?php
/**
 * Smart Farming Information System (SFIS) User Login
 */
require_once 'config.php';

// If already logged in, redirect to dashboard
if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$db_connected = check_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$db_connected) {
        $error = 'Database connection error. Please start XAMPP MySQL and import database.sql.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            try {
                $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
                $stmt->execute([$username]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    // Start user session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['fullname'] = $user['fullname'];
                    $_SESSION['location'] = $user['location'];
                    $_SESSION['latitude'] = $user['latitude'];
                    $_SESSION['longitude'] = $user['longitude'];

                    set_flash_message('Welcome back, ' . $user['fullname'] . '!', 'success');
                    redirect('index.php');
                } else {
                    $error = 'Invalid username or password.';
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
    <title>Login - SFIS</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-page">

    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-logo"><i class="fa-solid fa-seedling"></i></div>
            <h2>SmartFarm Login</h2>
            <p>Access your crop monitor & farm localized forecasts</p>
        </div>

        <!-- Render Flash Messages (e.g. registration success redirect) -->
        <?php 
        $flash = get_flash_message();
        if ($flash): 
            $alertClass = $flash['type'] === 'success' ? 'alert-success' : 'alert-info';
            $icon = $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-info';
        ?>
            <div class="alert <?php echo $alertClass; ?>">
                <i class="fa-solid <?php echo $icon; ?>"></i>
                <span><?php echo e($flash['message']); ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-circle-xmark"></i>
                <span><?php echo e($error); ?></span>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-control" placeholder="Enter username" required value="<?php echo isset($_POST['username']) ? e($_POST['username']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Enter password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 0.8rem; margin-top: 1rem;">
                <i class="fa-solid fa-right-to-bracket"></i> Log In
            </button>
        </form>

        <div style="margin-top: 1.5rem; background-color: var(--primary-light); padding: 1rem; border-radius: var(--radius-sm); border: 1px solid var(--border-color); font-size: 0.85rem; text-align: center;">
            <p style="font-weight: bold; color: var(--primary-color); margin-bottom: 0.25rem;">Demo Credentials:</p>
            <p>Username: <code style="font-weight: bold; color: var(--accent-color);">Myfarm</code></p>
            <p>Password: <code style="font-weight: bold; color: var(--accent-color);">123456</code></p>
        </div>

        <div class="auth-footer">
            Don't have an account? <a href="register.php" style="font-weight: 600;">Sign Up here</a>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
