<?php
/**
 * Smart Farming Information System (SFIS) Header
 */
require_once 'config.php';

// Define active page helper
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Farming Information System (SFIS)</title>
    <!-- Include Stylesheets -->
    <link rel="stylesheet" href="assets/css/style.css">
    <!-- FontAwesome Icons for clean aesthetics -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="app-container">
    <!-- Navigation Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <div class="logo-icon"><i class="fa-solid fa-seedling"></i></div>
            <h1>SmartFarm</h1>
        </div>
        
        <nav style="flex: 1;">
            <ul class="sidebar-menu">
                <li>
                    <a href="index.php" class="sidebar-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                        <i class="fa-solid fa-chart-pie"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="crops.php" class="sidebar-link <?php echo ($current_page == 'crops.php' || $current_page == 'crop_detail.php') ? 'active' : ''; ?>">
                        <i class="fa-solid fa-wheat-awn"></i>
                        <span>My Crops</span>
                    </a>
                </li>
                <li>
                    <a href="advisories.php" class="sidebar-link <?php echo ($current_page == 'advisories.php') ? 'active' : ''; ?>">
                        <i class="fa-solid fa-book-open-reader"></i>
                        <span>Advisories</span>
                    </a>
                </li>
                <li>
                    <a href="market.php" class="sidebar-link <?php echo ($current_page == 'market.php') ? 'active' : ''; ?>">
                        <i class="fa-solid fa-store"></i>
                        <span>Market Prices</span>
                    </a>
                </li>
                <li>
                    <a href="logout.php" class="sidebar-link" style="margin-top: 2rem; color: #FFA7A7;">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </nav>
        
        <?php if (is_logged_in()): ?>
        <div class="sidebar-footer">
            <div class="user-profile-badge">
                <div class="user-avatar">
                    <?php 
                    $initial = strtoupper(substr($_SESSION['fullname'] ?? 'F', 0, 1));
                    echo $initial;
                    ?>
                </div>
                <div>
                    <div class="user-info-name"><?php echo e($_SESSION['fullname']); ?></div>
                    <div class="user-info-role"><i class="fa-solid fa-location-dot" style="margin-right: 2px;"></i> <?php echo e($_SESSION['location']); ?></div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </aside>

    <!-- Main Content Container -->
    <main class="main-content">
        <!-- Header Info Bar -->
        <header class="app-header">
            <div class="header-title">
                <h2>Smart Farming Information System</h2>
                <p>Welcome back, <strong><?php echo is_logged_in() ? e($_SESSION['fullname']) : 'Guest'; ?></strong>! Track, analyze and grow.</p>
            </div>
            <div class="header-actions">
                <span class="badge badge-growing" style="font-size: 0.9rem; text-transform: none; display: flex; align-items: center; gap: 0.5rem; padding: 0.5rem 1rem;">
                    <i class="fa-solid fa-calendar-days"></i> <?php echo date('F d, Y'); ?>
                </span>
            </div>
        </header>

        <!-- Flash Alert Messages Section -->
        <?php 
        $flash = get_flash_message();
        if ($flash): 
            $alertClass = 'alert-info';
            $icon = 'fa-circle-info';
            if ($flash['type'] === 'success') { $alertClass = 'alert-success'; $icon = 'fa-circle-check'; }
            if ($flash['type'] === 'danger') { $alertClass = 'alert-danger'; $icon = 'fa-circle-xmark'; }
            if ($flash['type'] === 'warning') { $alertClass = 'alert-warning'; $icon = 'fa-triangle-exclamation'; }
        ?>
            <div class="alert <?php echo $alertClass; ?>">
                <i class="fa-solid <?php echo $icon; ?>"></i>
                <span><?php echo e($flash['message']); ?></span>
            </div>
        <?php endif; ?>
        
        <!-- Elegant Warning if XAMPP DB setup is not complete -->
        <?php if (isset($_SESSION['db_connection_error'])): ?>
            <div class="alert alert-danger" style="flex-direction: column; align-items: flex-start; gap: 0.5rem; border-radius: var(--radius-md);">
                <div style="display: flex; align-items: center; gap: 0.75rem; font-weight: bold; font-size: 1.1rem;">
                    <i class="fa-solid fa-database"></i>
                    <span>Database Connection Error!</span>
                </div>
                <p style="font-size: 0.9rem; font-weight: normal; margin-left: 1.75rem;">
                    The system could not connect to your MySQL database. 
                    Please ensure that **XAMPP MySQL is running**, and you have imported the <strong>database.sql</strong> file inside phpMyAdmin.
                </p>
                <div style="font-size: 0.8rem; font-family: monospace; background: rgba(0,0,0,0.08); padding: 0.5rem; border-radius: 4px; margin-left: 1.75rem; width: calc(100% - 1.75rem);">
                    Details: <?php echo e($_SESSION['db_connection_error']); ?>
                </div>
            </div>
        <?php endif; ?>
