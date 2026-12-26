<?php
/**
 * Smart Farming Information System (SFIS) Advisories Directory
 */
require_once 'config.php';
require_login();

$db_connected = check_db_connection();
$advisories = [];
$error = '';

// Search and Filter parameters
$search = trim($_GET['search'] ?? '');
$crop_filter = $_GET['crop'] ?? '';
$category_filter = $_GET['category'] ?? '';

if ($db_connected) {
    try {
        // Base SQL Query
        $sql = "SELECT * FROM advisories WHERE 1=1";
        $params = [];

        // Apply Search Filter
        if (!empty($search)) {
            $sql .= " AND (title LIKE ? OR content LIKE ?)";
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        // Apply Crop Filter
        if (!empty($crop_filter)) {
            $sql .= " AND crop_type = ?";
            $params[] = $crop_filter;
        }

        // Apply Category Filter
        if (!empty($category_filter)) {
            $sql .= " AND category = ?";
            $params[] = $category_filter;
        }

        $sql .= " ORDER BY crop_type ASC, title ASC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $advisories = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = 'Failed to load advisories: ' . $e->getMessage();
    }
}

// Header
include 'header.php';
?>

<!-- Info Header Card -->
<div class="card" style="margin-bottom: 1.5rem;">
    <div style="display: flex; align-items: center; gap: 1rem;">
        <div style="background-color: var(--primary-light); color: var(--primary-color); padding: 1rem; border-radius: 50%; font-size: 1.5rem;">
            <i class="fa-solid fa-book-open-reader"></i>
        </div>
        <div>
            <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--primary-color);">Agricultural Advisory Center</h3>
            <p style="font-size: 0.88rem; color: var(--text-secondary);">
                Browse smart farming guides, diagnostic tips, and optimal soil care recommendations.
            </p>
        </div>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-circle-xmark"></i>
        <span><?php echo e($error); ?></span>
    </div>
<?php endif; ?>

<!-- Search and Filter Form -->
<div class="card" style="margin-bottom: 1.5rem;">
    <form action="advisories.php" method="GET" style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; align-items: end;">
        
        <div class="form-group" style="margin-bottom: 0;">
            <label for="search" style="font-size: 0.85rem; font-weight: bold; text-transform: uppercase; color: var(--text-secondary);">Search Keyword</label>
            <input type="text" id="search" name="search" class="form-control" placeholder="e.g. fertilizer, armyworm, harvesting..." value="<?php echo e($search); ?>">
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label for="crop" style="font-size: 0.85rem; font-weight: bold; text-transform: uppercase; color: var(--text-secondary);">Crop Type</label>
            <select id="crop" name="crop" class="form-control">
                <option value="">All Crops</option>
                <option value="Maize" <?php echo ($crop_filter === 'Maize') ? 'selected' : ''; ?>>Maize</option>
                <option value="Rice" <?php echo ($crop_filter === 'Rice') ? 'selected' : ''; ?>>Rice</option>
                <option value="Cassava" <?php echo ($crop_filter === 'Cassava') ? 'selected' : ''; ?>>Cassava</option>
                <option value="Tomatoes" <?php echo ($crop_filter === 'Tomatoes') ? 'selected' : ''; ?>>Tomatoes</option>
                <option value="Beans" <?php echo ($crop_filter === 'Beans') ? 'selected' : ''; ?>>Beans</option>
                <option value="All" <?php echo ($crop_filter === 'All') ? 'selected' : ''; ?>>General Support</option>
            </select>
        </div>

        <div class="form-group" style="margin-bottom: 0;">
            <label for="category" style="font-size: 0.85rem; font-weight: bold; text-transform: uppercase; color: var(--text-secondary);">Category</label>
            <select id="category" name="category" class="form-control">
                <option value="">All Categories</option>
                <option value="Soil Health" <?php echo ($category_filter === 'Soil Health') ? 'selected' : ''; ?>>Soil Health</option>
                <option value="Pest Control" <?php echo ($category_filter === 'Pest Control') ? 'selected' : ''; ?>>Pest Control</option>
                <option value="Irrigation" <?php echo ($category_filter === 'Irrigation') ? 'selected' : ''; ?>>Irrigation</option>
                <option value="General Advice" <?php echo ($category_filter === 'General Advice') ? 'selected' : ''; ?>>General Advice</option>
                <option value="Harvesting" <?php echo ($category_filter === 'Harvesting') ? 'selected' : ''; ?>>Harvesting</option>
            </select>
        </div>

        <div style="display: flex; gap: 0.5rem;">
            <button type="submit" class="btn btn-primary" style="height: 44px; padding: 0 1.5rem;"><i class="fa-solid fa-magnifying-glass"></i> Filter</button>
            <?php if (!empty($search) || !empty($crop_filter) || !empty($category_filter)): ?>
                <a href="advisories.php" class="btn btn-secondary" style="height: 44px; padding: 0 1rem; display: flex; align-items: center;" title="Clear Filters"><i class="fa-solid fa-xmark"></i></a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Advisories Catalog Display -->
<?php if (empty($advisories)): ?>
    <div class="card" style="text-align: center; padding: 4rem 2rem;">
        <i class="fa-solid fa-magnifying-glass-chart" style="font-size: 3rem; color: var(--border-color); display: block; margin-bottom: 1rem;"></i>
        <h4 style="font-size: 1.15rem; font-weight: 600; color: var(--text-primary);">No Advisories Found</h4>
        <p style="color: var(--text-secondary); margin-top: 0.25rem;">Try refining your keywords or filters above.</p>
    </div>
<?php else: ?>
    <div class="grid-2">
        <?php foreach ($advisories as $adv): 
            // Set category icon and header color
            $icon = 'fa-lightbulb';
            $badgeColor = 'var(--primary-color)';
            if ($adv['category'] === 'Soil Health') { $icon = 'fa-seedling'; $badgeColor = '#2E7D32'; }
            if ($adv['category'] === 'Pest Control') { $icon = 'fa-bug'; $badgeColor = '#C62828'; }
            if ($adv['category'] === 'Irrigation') { $icon = 'fa-droplet'; $badgeColor = '#1565C0'; }
            if ($adv['category'] === 'Harvesting') { $icon = 'fa-basket-shopping'; $badgeColor = '#EF6C00'; }
        ?>
            <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                <div>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; margin-bottom: 1rem;">
                        <h4 style="font-weight: 700; color: var(--primary-color); display: flex; gap: 0.5rem; align-items: center; font-size: 1.05rem;">
                            <i class="fa-solid <?php echo $icon; ?>" style="color: <?php echo $badgeColor; ?>;"></i>
                            <?php echo e($adv['title']); ?>
                        </h4>
                        <span class="badge" style="background-color: <?php echo $badgeColor; ?>; color: #FFFFFF; font-size: 0.7rem; white-space: nowrap;">
                            <?php echo e($adv['category']); ?>
                        </span>
                    </div>
                    <p style="font-size: 0.9rem; line-height: 1.6; color: var(--text-primary);">
                        <?php echo nl2br(e($adv['content'])); ?>
                    </p>
                </div>
                
                <div style="margin-top: 1.5rem; padding-top: 0.75rem; border-top: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; font-size: 0.78rem;">
                    <span style="color: var(--text-secondary);">
                        Applicable Crop: <strong><?php echo e($adv['crop_type']); ?></strong>
                    </span>
                    <span style="color: var(--text-secondary); font-style: italic;">
                        SFIS Smart Advisory
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php 
// Footer
include 'footer.php';
?>
