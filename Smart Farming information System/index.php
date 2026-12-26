<?php
/**
 * Smart Farming Information System (SFIS) Dashboard
 */
require_once 'config.php';
require_login(); // Ensure authenticated

$user_id = $_SESSION['user_id'];
$db_connected = check_db_connection();

$active_crops_count = 0;
$total_expense = 0.00;
$total_revenue = 0.00;
$harvesting_soon_count = 0;
$recent_crops = [];
$tailored_advisories = [];

if ($db_connected) {
    try {
        // 1. Active Crops Count
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM crops WHERE user_id = ? AND status IN ('Planted', 'Growing')");
        $stmt->execute([$user_id]);
        $active_crops_count = (int)$stmt->fetchColumn();

        // 2. Total Input Cost (Expense)
        $stmt = $pdo->prepare("SELECT SUM(i.cost) FROM inputs i INNER JOIN crops c ON i.crop_id = c.id WHERE c.user_id = ?");
        $stmt->execute([$user_id]);
        $total_expense = (float)$stmt->fetchColumn();

        // 3. Total Harvest Revenue
        $stmt = $pdo->prepare("SELECT SUM(h.revenue) FROM harvests h INNER JOIN crops c ON h.crop_id = c.id WHERE c.user_id = ?");
        $stmt->execute([$user_id]);
        $total_revenue = (float)$stmt->fetchColumn();

        // 4. Harvesting Soon (expected harvest date within next 14 days)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM crops WHERE user_id = ? AND status = 'Growing' AND expected_harvest_date BETWEEN CURRENT_DATE AND DATE_ADD(CURRENT_DATE, INTERVAL 14 DAY)");
        $stmt->execute([$user_id]);
        $harvesting_soon_count = (int)$stmt->fetchColumn();

        // 5. Recent Crops list
        $stmt = $pdo->prepare("SELECT * FROM crops WHERE user_id = ? ORDER BY planting_date DESC LIMIT 5");
        $stmt->execute([$user_id]);
        $recent_crops = $stmt->fetchAll();

        // 6. Get unique active crop names to tailor advisories
        $stmt = $pdo->prepare("SELECT DISTINCT crop_name FROM crops WHERE user_id = ? AND status IN ('Planted', 'Growing')");
        $stmt->execute([$user_id]);
        $active_crop_names = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Fetch advisories based on active crops + "All" general ones
        if (!empty($active_crop_names)) {
            // Build placeholders for SQL IN clause
            $placeholders = str_repeat('?,', count($active_crop_names)) . '?';
            $params = array_merge($active_crop_names, ['All']);
            $stmt = $pdo->prepare("SELECT * FROM advisories WHERE crop_type IN ($placeholders) ORDER BY id DESC LIMIT 5");
            $stmt->execute($params);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM advisories WHERE crop_type = 'All' ORDER BY id DESC LIMIT 5");
            $stmt->execute();
        }
        $tailored_advisories = $stmt->fetchAll();

    } catch (PDOException $e) {
        set_flash_message('Failed to load dashboard data: ' . $e->getMessage(), 'danger');
    }
}

// Include header layout
include 'header.php';
?>

<!-- Statistics Overview Cards -->
<div class="grid-3">
    <!-- Stat Card 1 -->
    <div class="card stat-card">
        <div class="stat-info">
            <span class="stat-label">Active Crops</span>
            <span class="stat-value"><?php echo $active_crops_count; ?></span>
        </div>
        <div class="stat-icon">
            <i class="fa-solid fa-seedling"></i>
        </div>
    </div>
    
    <!-- Stat Card 2 -->
    <div class="card stat-card accent">
        <div class="stat-info">
            <span class="stat-label">Total Input Cost</span>
            <span class="stat-value"><?php echo format_currency($total_expense); ?></span>
        </div>
        <div class="stat-icon">
            <i class="fa-solid fa-sack-dollar"></i>
        </div>
    </div>
    
    <!-- Stat Card 3 -->
    <div class="card stat-card">
        <div class="stat-info text-success">
            <span class="stat-label" style="color: var(--success);">Crop Sales Revenue</span>
            <span class="stat-value" style="color: var(--success);"><?php echo format_currency($total_revenue); ?></span>
        </div>
        <div class="stat-icon" style="background-color: #E8F5E9; color: var(--success);">
            <i class="fa-solid fa-cart-shopping"></i>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Weather and Environmental Data Card -->
    <div class="card weather-widget" id="weather-widget-container" 
         data-default-lat="<?php echo e($_SESSION['latitude']); ?>" 
         data-default-lon="<?php echo e($_SESSION['longitude']); ?>" 
         data-location-name="<?php echo e($_SESSION['location']); ?>">
        
        <div class="card-header" style="border-bottom-color: rgba(255,255,255,0.25);">
            <div class="card-title">
                <i class="fa-solid fa-cloud-sun"></i> Local Farming Weather
            </div>
            <span class="badge" style="background-color: rgba(255,255,255,0.2); color: #FFFFFF; text-transform: none;">
                Live Forecast
            </span>
        </div>
        
        <div class="weather-container">
            <div class="weather-main">
                <div class="weather-temp-box">
                    <span class="weather-temp" id="weather-temp">--</span>
                    <span class="weather-unit">°C</span>
                </div>
                <div class="weather-details">
                    <span class="weather-desc" id="weather-desc">Syncing...</span>
                    <span class="weather-location" id="weather-location-label">
                        <i class="fa-solid fa-location-dot"></i> Loading...
                    </span>
                </div>
            </div>
            
            <div class="weather-grid">
                <div class="weather-sub-item">
                    <div class="weather-sub-label"><i class="fa-solid fa-wind"></i> Wind</div>
                    <div class="weather-sub-val" id="weather-wind">--</div>
                </div>
                <div class="weather-sub-item">
                    <div class="weather-sub-label"><i class="fa-solid fa-droplet"></i> Humidity</div>
                    <div class="weather-sub-val" id="weather-humidity">--</div>
                </div>
                <div class="weather-sub-item">
                    <div class="weather-sub-label"><i class="fa-solid fa-cloud-showers-water"></i> Rain Prob.</div>
                    <div class="weather-sub-val" id="weather-rain">--</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions Panel -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-bolt"></i> Quick Farm Actions</div>
        </div>
        
        <div class="action-card-grid">
            <div class="action-card" onclick="window.location.href='crops.php?action=add'">
                <div class="action-icon"><i class="fa-solid fa-circle-plus"></i></div>
                <span>Log New Crop</span>
            </div>
            <div class="action-card" onclick="window.location.href='crops.php'">
                <div class="action-icon"><i class="fa-solid fa-spray-can-sparkles"></i></div>
                <span>Log Input Expense</span>
            </div>
            <div class="action-card" onclick="window.location.href='crops.php'">
                <div class="action-icon"><i class="fa-solid fa-basket-shopping"></i></div>
                <span>Log Harvest Yield</span>
            </div>
            <div class="action-card" onclick="window.location.href='advisories.php'">
                <div class="action-icon"><i class="fa-solid fa-circle-info"></i></div>
                <span>Get Advisory</span>
            </div>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- Active/Recent Crops Monitor -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-chart-line"></i> Crop Logs Overview</div>
            <a href="crops.php" class="btn btn-secondary btn-sm" style="padding: 0.35rem 0.75rem; font-size: 0.85rem;">View All</a>
        </div>
        
        <?php if (empty($recent_crops)): ?>
            <div style="text-align: center; padding: 2rem; color: var(--text-secondary);">
                <i class="fa-solid fa-folder-open" style="font-size: 2.5rem; margin-bottom: 0.75rem; display: block; color: var(--border-color);"></i>
                <p>No crops logged yet.</p>
                <a href="crops.php?action=add" class="btn btn-primary" style="margin-top: 1rem; font-size: 0.85rem;">Log Your First Crop</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Crop</th>
                            <th>Variety</th>
                            <th>Planted On</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_crops as $crop): 
                            $status_class = 'badge-planted';
                            if ($crop['status'] === 'Growing') $status_class = 'badge-growing';
                            if ($crop['status'] === 'Harvested') $status_class = 'badge-harvested';
                            if ($crop['status'] === 'Failed') $status_class = 'badge-failed';
                        ?>
                            <tr>
                                <td style="font-weight: 600;">
                                    <?php 
                                    $crop_icon = 'fa-spa';
                                    if ($crop['crop_name'] == 'Maize') $crop_icon = 'fa-wheat-awn';
                                    if ($crop['crop_name'] == 'Rice') $crop_icon = 'fa-bowl-rice';
                                    if ($crop['crop_name'] == 'Tomatoes') $crop_icon = 'fa-carrot'; // close representation
                                    ?>
                                    <i class="fa-solid <?php echo $crop_icon; ?>" style="color: var(--primary-color); margin-right: 5px;"></i>
                                    <?php echo e($crop['crop_name']); ?>
                                </td>
                                <td><?php echo e($crop['variety']); ?></td>
                                <td><?php echo format_date($crop['planting_date']); ?></td>
                                <td><span class="badge <?php echo $status_class; ?>"><?php echo e($crop['status']); ?></span></td>
                                <td>
                                    <a href="crop_detail.php?id=<?php echo $crop['id']; ?>" class="btn btn-secondary" style="padding: 0.25rem 0.5rem; font-size: 0.8rem;">
                                        <i class="fa-solid fa-eye"></i> Details
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Customized Advisory Widget -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-heart-pulse"></i> Tailored Crop Advisory</div>
            <a href="advisories.php" class="btn btn-secondary btn-sm" style="padding: 0.35rem 0.75rem; font-size: 0.85rem;">See All</a>
        </div>
        
        <div>
            <?php if (empty($tailored_advisories)): ?>
                <p style="color: var(--text-secondary);">No active advisories found for your crops.</p>
            <?php else: ?>
                <?php foreach ($tailored_advisories as $adv): ?>
                    <div class="advisory-item">
                        <div class="advisory-header">
                            <span class="advisory-title"><?php echo e($adv['title']); ?></span>
                            <span class="advisory-badge"><?php echo e($adv['category']); ?></span>
                        </div>
                        <p class="advisory-content"><?php echo e($adv['content']); ?></p>
                        <div class="advisory-crop">Applicable: <?php echo e($adv['crop_type']); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php 
// Include footer layout
include 'footer.php'; 
?>
