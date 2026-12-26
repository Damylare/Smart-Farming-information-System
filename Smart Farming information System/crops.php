<?php
/**
 * Smart Farming Information System (SFIS) Crop Logs
 */
require_once 'config.php';
require_login();

$user_id = $_SESSION['user_id'];
$db_connected = check_db_connection();
$action = $_GET['action'] ?? 'list';
$error = '';

// Handle form submission to add new crop
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_crop'])) {
    if (!$db_connected) {
        $error = 'Database connection error.';
    } else {
        $crop_name = $_POST['crop_name'] ?? '';
        $variety = trim($_POST['variety'] ?? '');
        $planting_date = $_POST['planting_date'] ?? '';
        $expected_harvest_date = $_POST['expected_harvest_date'] ?? '';
        $area_size = (float)($_POST['area_size'] ?? 0);
        $area_unit = $_POST['area_unit'] ?? 'Acres';
        $notes = trim($_POST['notes'] ?? '');

        // Validation
        if (empty($crop_name) || empty($variety) || empty($planting_date) || $area_size <= 0) {
            $error = 'Please fill in all required fields (Crop Type, Variety, Planting Date, and Area).';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO crops (user_id, crop_name, variety, planting_date, expected_harvest_date, area_size, area_unit, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, 'Planted', ?)");
                $stmt->execute([$user_id, $crop_name, $variety, $planting_date, $expected_harvest_date ?: null, $area_size, $area_unit, $notes]);
                
                set_flash_message('New crop log created successfully!', 'success');
                redirect('crops.php');
            } catch (PDOException $e) {
                $error = 'Failed to save crop log: ' . $e->getMessage();
            }
        }
    }
}

// Handle change of status
if (isset($_GET['action']) && $_GET['action'] === 'change_status' && isset($_GET['id']) && isset($_GET['status'])) {
    $crop_id = (int)$_GET['id'];
    $new_status = $_GET['status'];
    
    // Validate status values
    if (in_array($new_status, ['Planted', 'Growing', 'Harvested', 'Failed'])) {
        try {
            // Verify ownership
            $stmt = $pdo->prepare("SELECT id FROM crops WHERE id = ? AND user_id = ?");
            $stmt->execute([$crop_id, $user_id]);
            if ($stmt->fetch()) {
                $stmt = $pdo->prepare("UPDATE crops SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $crop_id]);
                set_flash_message("Crop status updated to $new_status.", 'success');
            } else {
                set_flash_message("Access denied.", 'danger');
            }
        } catch (PDOException $e) {
            set_flash_message("Error updating status: " . $e->getMessage(), 'danger');
        }
    }
    redirect('crops.php');
}

// Handle deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $crop_id = (int)$_GET['id'];
    try {
        // Verify ownership
        $stmt = $pdo->prepare("SELECT id FROM crops WHERE id = ? AND user_id = ?");
        $stmt->execute([$crop_id, $user_id]);
        if ($stmt->fetch()) {
            $stmt = $pdo->prepare("DELETE FROM crops WHERE id = ?");
            $stmt->execute([$crop_id]);
            set_flash_message("Crop log deleted successfully.", 'success');
        } else {
            set_flash_message("Access denied.", 'danger');
        }
    } catch (PDOException $e) {
        set_flash_message("Error deleting log: " . $e->getMessage(), 'danger');
    }
    redirect('crops.php');
}

// Fetch all user's crops
$crops = [];
if ($db_connected) {
    try {
        // Fetch crop info and sum of associated input costs
        $stmt = $pdo->prepare("
            SELECT c.*, 
                   COALESCE((SELECT SUM(cost) FROM inputs WHERE crop_id = c.id), 0.00) as total_input_cost,
                   COALESCE((SELECT SUM(revenue) FROM harvests WHERE crop_id = c.id), 0.00) as total_harvest_revenue
            FROM crops c 
            WHERE c.user_id = ? 
            ORDER BY c.planting_date DESC
        ");
        $stmt->execute([$user_id]);
        $crops = $stmt->fetchAll();
    } catch (PDOException $e) {
        $error = 'Failed to fetch crops: ' . $e->getMessage();
    }
}

// Header
include 'header.php';
?>

<!-- Title & Button section -->
<div class="card" style="margin-bottom: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--primary-color);">
                <i class="fa-solid fa-wheat-awn"></i> Crop Logs Management
            </h3>
            <p style="font-size: 0.88rem; color: var(--text-secondary);">
                Record and trace your planting activities, analyze investments, and document harvests.
            </p>
        </div>
        <div>
            <?php if ($action === 'add'): ?>
                <a href="crops.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back to List</a>
            <?php else: ?>
                <a href="crops.php?action=add" class="btn btn-primary"><i class="fa-solid fa-circle-plus"></i> Record New Planting</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-circle-xmark"></i>
        <span><?php echo e($error); ?></span>
    </div>
<?php endif; ?>

<?php if ($action === 'add'): ?>
    <!-- Record New Crop Form -->
    <div class="card" style="max-width: 800px; margin: 0 auto;">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-seedling"></i> Planting Details</div>
        </div>
        
        <form action="crops.php?action=add" method="POST">
            <input type="hidden" name="add_crop" value="1">
            
            <div class="grid-2" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="crop_name">Crop Type *</label>
                    <select id="crop_name" name="crop_name" class="form-control" required onchange="calculateHarvestDate()">
                        <option value="">-- Select Crop --</option>
                        <option value="Maize">Maize (Cereal)</option>
                        <option value="Rice">Rice (Cereal)</option>
                        <option value="Cassava">Cassava (Tuber)</option>
                        <option value="Tomatoes">Tomatoes (Vegetable)</option>
                        <option value="Beans">Beans (Legume)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="variety">Crop Variety *</label>
                    <input type="text" id="variety" name="variety" class="form-control" placeholder="e.g. Oba Super II, FARO 44" required>
                </div>
            </div>

            <div class="grid-2" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="planting_date">Planting Date *</label>
                    <input type="date" id="planting_date" name="planting_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required onchange="calculateHarvestDate()">
                </div>
                
                <div class="form-group">
                    <label for="expected_harvest_date">Expected Harvest Date (Estimated)</label>
                    <input type="date" id="expected_harvest_date" name="expected_harvest_date" class="form-control">
                    <small style="color: var(--text-secondary); display: block; margin-top: 0.25rem;" id="estimate_label">
                        Select a Crop type and Planting Date to auto-calculate expected timeline.
                    </small>
                </div>
            </div>

            <div class="grid-2" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="area_size">Land Area Size *</label>
                    <input type="number" id="area_size" name="area_size" class="form-control" step="0.01" min="0.01" placeholder="e.g. 2.5" required>
                </div>
                
                <div class="form-group">
                    <label for="area_unit">Area Unit</label>
                    <select id="area_unit" name="area_unit" class="form-control">
                        <option value="Acres">Acres</option>
                        <option value="Hectares">Hectares</option>
                        <option value="Plots">Plots</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="notes">Planting Notes / Observations</label>
                <textarea id="notes" name="notes" class="form-control" placeholder="Add soil condition notes, fertilizer history at planting, weather observations, etc."></textarea>
            </div>

            <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1.5rem;">
                <a href="crops.php" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-circle-check"></i> Save Crop Record</button>
            </div>
        </form>
    </div>

    <!-- Script to calculate expected harvest timeline -->
    <script>
        function calculateHarvestDate() {
            const crop = document.getElementById('crop_name').value;
            const plantingDateVal = document.getElementById('planting_date').value;
            const harvestInput = document.getElementById('expected_harvest_date');
            const estimateLabel = document.getElementById('estimate_label');

            if (!crop || !plantingDateVal) return;

            const plantingDate = new Date(plantingDateVal);
            let daysToMaturity = 0;
            let note = '';

            switch(crop) {
                case 'Maize':
                    daysToMaturity = 120; // 4 months
                    note = 'Estimated maturity for Maize is 120 days.';
                    break;
                case 'Rice':
                    daysToMaturity = 150; // 5 months
                    note = 'Estimated maturity for Rice is 150 days.';
                    break;
                case 'Cassava':
                    daysToMaturity = 300; // 10 months
                    note = 'Estimated maturity for Cassava is 300 days (10 months).';
                    break;
                case 'Tomatoes':
                    daysToMaturity = 90; // 3 months
                    note = 'Estimated maturity for Tomatoes is 90 days.';
                    break;
                case 'Beans':
                    daysToMaturity = 75; // 2.5 months
                    note = 'Estimated maturity for Beans is 75 days.';
                    break;
            }

            plantingDate.setDate(plantingDate.getDate() + daysToMaturity);
            
            // Format to YYYY-MM-DD
            const yyyy = plantingDate.getFullYear();
            let mm = plantingDate.getMonth() + 1;
            let dd = plantingDate.getDate();

            if (dd < 10) dd = '0' + dd;
            if (mm < 10) mm = '0' + mm;

            harvestInput.value = `${yyyy}-${mm}-${dd}`;
            estimateLabel.textContent = `${note} Expected Harvest: ${plantingDate.toLocaleDateString(undefined, {month: 'long', day: 'numeric', year: 'numeric'})}`;
        }
    </script>

<?php else: ?>
    <!-- List Crops Section -->
    <div class="card">
        <?php if (empty($crops)): ?>
            <div style="text-align: center; padding: 4rem 2rem;">
                <i class="fa-solid fa-wheat-awn-circle-exclamation" style="font-size: 4rem; color: var(--border-color); display: block; margin-bottom: 1rem;"></i>
                <h4 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 0.5rem;">No Crop Logs Recorded Yet</h4>
                <p style="color: var(--text-secondary); max-width: 500px; margin: 0 auto 1.5rem;">
                    Track and trace your field work. Record crop types, variety details, field area sizes, and monitor their cycles.
                </p>
                <a href="crops.php?action=add" class="btn btn-primary"><i class="fa-solid fa-circle-plus"></i> Record Your First Planting</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Crop & Variety</th>
                            <th>Field Size</th>
                            <th>Planted On</th>
                            <th>Expected Harvest</th>
                            <th>Inputs Expense</th>
                            <th>Revenue / Sales</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($crops as $crop): 
                            $status_class = 'badge-planted';
                            if ($crop['status'] === 'Growing') $status_class = 'badge-growing';
                            if ($crop['status'] === 'Harvested') $status_class = 'badge-harvested';
                            if ($crop['status'] === 'Failed') $status_class = 'badge-failed';
                        ?>
                            <tr>
                                <td>
                                    <div style="font-weight: 600; display: flex; align-items: center; gap: 0.5rem;">
                                        <?php 
                                        $crop_icon = 'fa-spa';
                                        if ($crop['crop_name'] == 'Maize') $crop_icon = 'fa-wheat-awn';
                                        if ($crop['crop_name'] == 'Rice') $crop_icon = 'fa-bowl-rice';
                                        if ($crop['crop_name'] == 'Tomatoes') $crop_icon = 'fa-carrot';
                                        ?>
                                        <i class="fa-solid <?php echo $crop_icon; ?>" style="color: var(--primary-color);"></i>
                                        <span><?php echo e($crop['crop_name']); ?></span>
                                    </div>
                                    <small style="color: var(--text-secondary);"><?php echo e($crop['variety']); ?></small>
                                </td>
                                <td><?php echo e($crop['area_size']); ?> <?php echo e($crop['area_unit']); ?></td>
                                <td><?php echo format_date($crop['planting_date']); ?></td>
                                <td><?php echo format_date($crop['expected_harvest_date']); ?></td>
                                <td style="font-weight: 600; color: var(--danger);"><?php echo format_currency($crop['total_input_cost']); ?></td>
                                <td style="font-weight: 600; color: var(--success);"><?php echo format_currency($crop['total_harvest_revenue']); ?></td>
                                <td>
                                    <div style="position: relative; display: inline-block;">
                                        <span class="badge <?php echo $status_class; ?>" style="cursor: pointer;" onclick="toggleStatusDropdown(<?php echo $crop['id']; ?>, event)">
                                            <?php echo e($crop['status']); ?> <i class="fa-solid fa-caret-down" style="font-size: 0.75rem; margin-left: 2px;"></i>
                                        </span>
                                        
                                        <!-- Status toggle dropdown -->
                                        <div id="status-dropdown-<?php echo $crop['id']; ?>" class="card status-dropdown-content" style="position: absolute; display: none; z-index: 50; padding: 0.5rem; width: 150px; left: 0; top: 100%; box-shadow: var(--shadow-md);">
                                            <a href="crops.php?action=change_status&id=<?php echo $crop['id']; ?>&status=Planted" class="sidebar-link" style="color: var(--text-primary); padding: 0.4rem 0.5rem; font-size: 0.85rem;"><span class="badge badge-planted">Planted</span></a>
                                            <a href="crops.php?action=change_status&id=<?php echo $crop['id']; ?>&status=Growing" class="sidebar-link" style="color: var(--text-primary); padding: 0.4rem 0.5rem; font-size: 0.85rem;"><span class="badge badge-growing">Growing</span></a>
                                            <a href="crops.php?action=change_status&id=<?php echo $crop['id']; ?>&status=Harvested" class="sidebar-link" style="color: var(--text-primary); padding: 0.4rem 0.5rem; font-size: 0.85rem;"><span class="badge badge-harvested">Harvested</span></a>
                                            <a href="crops.php?action=change_status&id=<?php echo $crop['id']; ?>&status=Failed" class="sidebar-link" style="color: var(--text-primary); padding: 0.4rem 0.5rem; font-size: 0.85rem;"><span class="badge badge-failed">Failed</span></a>
                                        </div>
                                    </div>
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: flex; gap: 0.5rem; justify-content: flex-end;">
                                        <a href="crop_detail.php?id=<?php echo $crop['id']; ?>" class="btn btn-secondary" style="padding: 0.4rem 0.8rem; font-size: 0.85rem;" title="View Inputs and Harvest Details">
                                            <i class="fa-solid fa-list-check"></i> Inputs & Harvest
                                        </a>
                                        <a href="crops.php?action=delete&id=<?php echo $crop['id']; ?>" class="btn btn-danger" style="padding: 0.4rem 0.8rem; font-size: 0.85rem;" onclick="return confirm('Are you sure you want to delete this crop log and all its inputs/harvest history?');" title="Delete Crop Log">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Dropdown toggler script -->
    <script>
        function toggleStatusDropdown(id, event) {
            event.stopPropagation();
            // Close all first
            document.querySelectorAll('.status-dropdown-content').forEach(d => {
                if (d.id !== `status-dropdown-${id}`) d.style.display = 'none';
            });
            const el = document.getElementById(`status-dropdown-${id}`);
            el.style.display = el.style.display === 'none' ? 'block' : 'none';
        }

        // Close dropdowns on body clicks
        document.body.addEventListener('click', () => {
            document.querySelectorAll('.status-dropdown-content').forEach(d => d.style.display = 'none');
        });
    </script>
    
    <style>
        .status-dropdown-content {
            border-color: var(--border-color);
            background: #ffffff;
            margin-top: 5px;
            animation: fadeIn 0.15s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
<?php endif; ?>

<?php 
// Footer
include 'footer.php';
?>
