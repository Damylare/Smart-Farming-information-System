<?php
/**
 * Smart Farming Information System (SFIS) Crop Details & Logs
 */
require_once 'config.php';
require_login();

$user_id = $_SESSION['user_id'];
$db_connected = check_db_connection();
$crop_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = '';

// Verify crop exists and belongs to the user
$crop = null;
if ($db_connected && $crop_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM crops WHERE id = ? AND user_id = ?");
        $stmt->execute([$crop_id, $user_id]);
        $crop = $stmt->fetch();
    } catch (PDOException $e) {
        $error = 'Failed to load crop metadata: ' . $e->getMessage();
    }
}

if (!$crop) {
    set_flash_message('Crop log not found or access denied.', 'danger');
    redirect('crops.php');
}

// Handle Form Submit: Add Input Expense
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_input'])) {
    $input_type = $_POST['input_type'] ?? '';
    $input_name = trim($_POST['input_name'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');
    $cost = (float)($_POST['cost'] ?? 0.00);
    $date_applied = $_POST['date_applied'] ?? '';
    $notes = trim($_POST['notes'] ?? '');

    if (empty($input_type) || empty($input_name) || empty($quantity) || empty($date_applied)) {
        $error = 'Please fill in all required input details.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO inputs (crop_id, input_type, input_name, quantity, cost, date_applied, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$crop_id, $input_type, $input_name, $quantity, $cost, $date_applied, $notes]);
            
            // Automatically change crop status to "Growing" if it was just "Planted"
            if ($crop['status'] === 'Planted') {
                $updateStatus = $pdo->prepare("UPDATE crops SET status = 'Growing' WHERE id = ?");
                $updateStatus->execute([$crop_id]);
                $crop['status'] = 'Growing'; // Sync local status variable
            }

            set_flash_message('Input activity logged successfully!', 'success');
            redirect("crop_detail.php?id=$crop_id");
        } catch (PDOException $e) {
            $error = 'Failed to record input expense: ' . $e->getMessage();
        }
    }
}

// Handle Form Submit: Add Harvest Yield
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_harvest'])) {
    $harvest_date = $_POST['harvest_date'] ?? '';
    $quantity = (float)($_POST['quantity'] ?? 0.00);
    $unit = trim($_POST['unit'] ?? 'kg');
    $revenue = (float)($_POST['revenue'] ?? 0.00);
    $notes = trim($_POST['notes'] ?? '');

    if (empty($harvest_date) || $quantity <= 0) {
        $error = 'Please fill in all required harvest details.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO harvests (crop_id, harvest_date, quantity, unit, revenue, notes) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$crop_id, $harvest_date, $quantity, $unit, $revenue, $notes]);

            // Set crop status to "Harvested"
            $updateStatus = $pdo->prepare("UPDATE crops SET status = 'Harvested' WHERE id = ?");
            $updateStatus->execute([$crop_id]);
            $crop['status'] = 'Harvested'; // Sync local status variable

            set_flash_message('Harvest yield recorded successfully!', 'success');
            redirect("crop_detail.php?id=$crop_id");
        } catch (PDOException $e) {
            $error = 'Failed to record harvest data: ' . $e->getMessage();
        }
    }
}

// Handle Delete Input Expense
if (isset($_GET['delete_input_id'])) {
    $delete_id = (int)$_GET['delete_input_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM inputs WHERE id = ? AND crop_id = ?");
        $stmt->execute([$delete_id, $crop_id]);
        set_flash_message('Input entry deleted successfully.', 'success');
    } catch (PDOException $e) {
        set_flash_message('Error deleting input: ' . $e->getMessage(), 'danger');
    }
    redirect("crop_detail.php?id=$crop_id");
}

// Handle Delete Harvest entry
if (isset($_GET['delete_harvest_id'])) {
    $delete_id = (int)$_GET['delete_harvest_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM harvests WHERE id = ? AND crop_id = ?");
        $stmt->execute([$delete_id, $crop_id]);
        
        // Revert status to Growing if all harvests deleted
        $checkHarvest = $pdo->prepare("SELECT COUNT(*) FROM harvests WHERE crop_id = ?");
        $checkHarvest->execute([$crop_id]);
        $harvestsLeft = (int)$checkHarvest->fetchColumn();
        
        if ($harvestsLeft === 0) {
            $updateStatus = $pdo->prepare("UPDATE crops SET status = 'Growing' WHERE id = ?");
            $updateStatus->execute([$crop_id]);
        }

        set_flash_message('Harvest entry deleted successfully.', 'success');
    } catch (PDOException $e) {
        set_flash_message('Error deleting harvest: ' . $e->getMessage(), 'danger');
    }
    redirect("crop_detail.php?id=$crop_id");
}

// Fetch existing inputs
$inputs = [];
$total_input_cost = 0.00;
try {
    $stmt = $pdo->prepare("SELECT * FROM inputs WHERE crop_id = ? ORDER BY date_applied DESC");
    $stmt->execute([$crop_id]);
    $inputs = $stmt->fetchAll();
    
    foreach ($inputs as $inp) {
        $total_input_cost += (float)$inp['cost'];
    }
} catch (PDOException $e) {
    $error = 'Failed to fetch inputs: ' . $e->getMessage();
}

// Fetch existing harvests
$harvests = [];
$total_revenue = 0.00;
try {
    $stmt = $pdo->prepare("SELECT * FROM harvests WHERE crop_id = ? ORDER BY harvest_date DESC");
    $stmt->execute([$crop_id]);
    $harvests = $stmt->fetchAll();
    
    foreach ($harvests as $harv) {
        $total_revenue += (float)$harv['revenue'];
    }
} catch (PDOException $e) {
    $error = 'Failed to fetch harvests: ' . $e->getMessage();
}

// Include layout header
include 'header.php';
?>

<!-- Title & Back actions -->
<div class="card" style="margin-bottom: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
        <div>
            <span class="badge <?php 
                $status_class = 'badge-planted';
                if ($crop['status'] === 'Growing') $status_class = 'badge-growing';
                if ($crop['status'] === 'Harvested') $status_class = 'badge-harvested';
                if ($crop['status'] === 'Failed') $status_class = 'badge-failed';
                echo $status_class; 
            ?>" style="margin-bottom: 0.5rem; font-size: 0.75rem;">
                <?php echo e($crop['status']); ?>
            </span>
            <h3 style="font-size: 1.35rem; font-weight: 700; color: var(--primary-color);">
                <?php echo e($crop['crop_name']); ?> Log — Variety: <?php echo e($crop['variety']); ?>
            </h3>
            <p style="font-size: 0.88rem; color: var(--text-secondary);">
                Planted on <?php echo format_date($crop['planting_date']); ?> across <?php echo e($crop['area_size']); ?> <?php echo e($crop['area_unit']); ?>.
            </p>
        </div>
        <div>
            <a href="crops.php" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Back to Crop List</a>
        </div>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-circle-xmark"></i>
        <span><?php echo e($error); ?></span>
    </div>
<?php endif; ?>

<!-- Core Layout Grid: Two columns -->
<div class="grid-2">
    <!-- COLUMN 1: Log Forms & Info -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        
        <!-- Crop Details summary card -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-circle-info"></i> Planting Summary</div>
            </div>
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; font-size: 0.9rem;">
                <div>
                    <span style="color: var(--text-secondary); display: block; font-size: 0.8rem; font-weight: bold; text-transform: uppercase;">Planting Date</span>
                    <strong style="font-size: 1rem; color: var(--text-primary);"><?php echo format_date($crop['planting_date']); ?></strong>
                </div>
                <div>
                    <span style="color: var(--text-secondary); display: block; font-size: 0.8rem; font-weight: bold; text-transform: uppercase;">Expected Harvest</span>
                    <strong style="font-size: 1rem; color: var(--text-primary);"><?php echo format_date($crop['expected_harvest_date']); ?></strong>
                </div>
                <div>
                    <span style="color: var(--text-secondary); display: block; font-size: 0.8rem; font-weight: bold; text-transform: uppercase;">Total Input Costs</span>
                    <strong style="font-size: 1.15rem; color: var(--danger);"><?php echo format_currency($total_input_cost); ?></strong>
                </div>
                <div>
                    <span style="color: var(--text-secondary); display: block; font-size: 0.8rem; font-weight: bold; text-transform: uppercase;">Total Sales Revenue</span>
                    <strong style="font-size: 1.15rem; color: var(--success);"><?php echo format_currency($total_revenue); ?></strong>
                </div>
            </div>
            
            <?php if (!empty($crop['notes'])): ?>
                <div style="margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid var(--border-color); font-size: 0.9rem;">
                    <span style="color: var(--text-secondary); display: block; font-size: 0.8rem; font-weight: bold; text-transform: uppercase; margin-bottom: 0.25rem;">Planting Notes</span>
                    <p style="font-style: italic;"><?php echo nl2br(e($crop['notes'])); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Add Input Form -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-spray-can-sparkles"></i> Log Input Activity / Cost</div>
            </div>
            <form action="crop_detail.php?id=<?php echo $crop_id; ?>" method="POST">
                <input type="hidden" name="add_input" value="1">
                
                <div class="form-group">
                    <label for="input_type">Input Type *</label>
                    <select id="input_type" name="input_type" class="form-control" required>
                        <option value="Fertilizer">Fertilizer</option>
                        <option value="Pesticide">Pesticide / Herbicide</option>
                        <option value="Seeds">Seeds purchase</option>
                        <option value="Water">Irrigation / Water delivery</option>
                        <option value="Labor">Manual Labor / Hired Help</option>
                        <option value="Other">Other Expenses</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="input_name">Material / Resource Name *</label>
                    <input type="text" id="input_name" name="input_name" class="form-control" placeholder="e.g. NPK 15-15-15, Urea, Hired weeders" required>
                </div>

                <div class="grid-2" style="margin-bottom: 0;">
                    <div class="form-group">
                        <label for="quantity">Quantity / Scope *</label>
                        <input type="text" id="quantity" name="quantity" class="form-control" placeholder="e.g. 3 bags, 5 liters, 2 days" required>
                    </div>
                    <div class="form-group">
                        <label for="cost">Expense Cost (₦) *</label>
                        <input type="number" id="input_cost" name="cost" class="form-control" step="0.01" min="0" placeholder="e.g. 35000" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="date_applied">Date Applied *</label>
                    <input type="date" id="date_applied" name="date_applied" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label for="input_notes">Expense Notes</label>
                    <textarea id="input_notes" name="notes" class="form-control" placeholder="Add specific application methods or detail conditions..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;"><i class="fa-solid fa-circle-plus"></i> Record Input Expense</button>
            </form>
        </div>

        <!-- Add Harvest Form -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-basket-shopping"></i> Record Harvest Yield</div>
            </div>
            <form action="crop_detail.php?id=<?php echo $crop_id; ?>" method="POST">
                <input type="hidden" name="add_harvest" value="1">
                
                <div class="form-group">
                    <label for="harvest_date">Harvest Date *</label>
                    <input type="date" id="harvest_date" name="harvest_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="grid-2" style="margin-bottom: 0;">
                    <div class="form-group">
                        <label for="quantity">Quantity Yielded *</label>
                        <input type="number" id="quantity" name="quantity" class="form-control" step="0.01" min="0.01" placeholder="e.g. 500" required>
                    </div>
                    <div class="form-group">
                        <label for="unit">Yield Unit</label>
                        <select id="unit" name="unit" class="form-control">
                            <option value="kg">kilograms (kg)</option>
                            <option value="Bags">Bags</option>
                            <option value="Tons">Tons</option>
                            <option value="Crates">Crates</option>
                            <option value="Tubers">Tubers count</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="revenue">Expected / Actual Revenue (₦)</label>
                    <input type="number" id="revenue" name="revenue" class="form-control" step="0.01" min="0" placeholder="e.g. 450000">
                    <small style="color: var(--text-secondary); display: block; margin-top: 0.25rem;">
                        If sold, log sales revenue. If stored for consumption, you can set to 0.
                    </small>
                </div>

                <div class="form-group">
                    <label for="harvest_notes">Harvest Notes</label>
                    <textarea id="harvest_notes" name="notes" class="form-control" placeholder="Add crop quality notes, warehouse storage conditions, or market sales notes..."></textarea>
                </div>

                <button type="submit" class="btn btn-accent" style="width: 100%;"><i class="fa-solid fa-floppy-disk"></i> Record Harvest & Close Cycle</button>
            </form>
        </div>

    </div>

    <!-- COLUMN 2: Visual Log Tables -->
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        
        <!-- Input logs list card -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-list-check"></i> Inputs Applied History</div>
                <span class="badge" style="background-color: var(--primary-light); color: var(--primary-color);">
                    <?php echo count($inputs); ?> Entries
                </span>
            </div>

            <?php if (empty($inputs)): ?>
                <p style="color: var(--text-secondary); text-align: center; padding: 2rem;">
                    No inputs (fertilizers, treatments, labor) recorded yet. Use the form on the left to add one.
                </p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="custom-table" style="font-size: 0.9rem;">
                        <thead>
                            <tr>
                                <th>Resource / Type</th>
                                <th>Qty</th>
                                <th>Cost</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inputs as $inp): ?>
                                <tr>
                                    <td>
                                        <strong style="color: var(--text-primary);"><?php echo e($inp['input_name']); ?></strong>
                                        <br>
                                        <small class="badge" style="padding: 0.1rem 0.4rem; font-size: 0.7rem; background-color: var(--bg-color); color: var(--text-secondary);">
                                            <?php echo e($inp['input_type']); ?>
                                        </small>
                                    </td>
                                    <td><?php echo e($inp['quantity']); ?></td>
                                    <td style="color: var(--danger); font-weight: 600;"><?php echo format_currency($inp['cost']); ?></td>
                                    <td><?php echo date('M d', strtotime($inp['date_applied'])); ?></td>
                                    <td>
                                        <a href="crop_detail.php?id=<?php echo $crop_id; ?>&delete_input_id=<?php echo $inp['id']; ?>" class="btn btn-secondary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem; color: var(--danger); border-color: rgba(198,40,40,0.25);" onclick="return confirm('Are you sure you want to delete this input record?');">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php if (!empty($inp['notes'])): ?>
                                    <tr style="background-color: #FAFBF9;">
                                        <td colspan="5" style="padding: 0.4rem 1rem 0.8rem; font-size: 0.8rem; color: var(--text-secondary); border-top: none; font-style: italic;">
                                            <span style="font-weight: 600;">Note:</span> <?php echo e($inp['notes']); ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Harvest yields list card -->
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-basket-shopping"></i> Harvest Logs</div>
                <span class="badge" style="background-color: #FFF3E0; color: var(--warning);">
                    <?php echo count($harvests); ?> Batches
                </span>
            </div>

            <?php if (empty($harvests)): ?>
                <p style="color: var(--text-secondary); text-align: center; padding: 2rem;">
                    No harvest yields recorded for this crop yet. Add one once maturity is reached.
                </p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="custom-table" style="font-size: 0.9rem;">
                        <thead>
                            <tr>
                                <th>Harvest Yield</th>
                                <th>Sales Revenue</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($harvests as $harv): ?>
                                <tr>
                                    <td>
                                        <strong style="color: var(--success); font-size: 1.1rem;"><?php echo e($harv['quantity']); ?></strong> <?php echo e($harv['unit']); ?>
                                    </td>
                                    <td style="color: var(--success); font-weight: 600;"><?php echo format_currency($harv['revenue']); ?></td>
                                    <td><?php echo format_date($harv['harvest_date']); ?></td>
                                    <td>
                                        <a href="crop_detail.php?id=<?php echo $crop_id; ?>&delete_harvest_id=<?php echo $harv['id']; ?>" class="btn btn-secondary" style="padding: 0.25rem 0.5rem; font-size: 0.75rem; color: var(--danger); border-color: rgba(198,40,40,0.25);" onclick="return confirm('Are you sure you want to delete this harvest record? This will revert the crop status if empty.');">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php if (!empty($harv['notes'])): ?>
                                    <tr style="background-color: #FAFBF9;">
                                        <td colspan="4" style="padding: 0.4rem 1rem 0.8rem; font-size: 0.8rem; color: var(--text-secondary); border-top: none; font-style: italic;">
                                            <span style="font-weight: 600;">Note:</span> <?php echo e($harv['notes']); ?>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php 
// Include layout footer
include 'footer.php';
?>
