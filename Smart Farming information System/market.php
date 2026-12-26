<?php
/**
 * Smart Farming Information System (SFIS) Market Prices & Estimator
 */
require_once 'config.php';
require_login();

// Reference market prices (in Naira per kg) for Nigeria agricultural hubs (default Lagos Mile 12 Market reference)
$market_prices = [
    'Maize' => [
        'name' => 'Maize (Grain)',
        'min' => 380,
        'max' => 450,
        'unit' => 'kg',
        'bag_equiv' => '₦38,000 - ₦45,000 per 100kg Bag',
        'trend' => 'up',
        'demand' => 'High'
    ],
    'Rice' => [
        'name' => 'Rice (Local De-stoned)',
        'min' => 850,
        'max' => 980,
        'unit' => 'kg',
        'bag_equiv' => '₦42,500 - ₦49,000 per 50kg Bag',
        'trend' => 'stable',
        'demand' => 'Very High'
    ],
    'Cassava' => [
        'name' => 'Cassava (Tubers)',
        'min' => 200,
        'max' => 260,
        'unit' => 'kg',
        'bag_equiv' => '₦20,000 - ₦26,000 per 100kg crate',
        'trend' => 'up',
        'demand' => 'Moderate'
    ],
    'Tomatoes' => [
        'name' => 'Tomatoes (Plum/Red)',
        'min' => 650,
        'max' => 900,
        'unit' => 'kg',
        'bag_equiv' => '₦32,500 - ₦45,000 per Big Raffia Basket (50kg)',
        'trend' => 'down',
        'demand' => 'High'
    ],
    'Beans' => [
        'name' => 'Beans (Oloyin/Sweet)',
        'min' => 1100,
        'max' => 1350,
        'unit' => 'kg',
        'bag_equiv' => '₦110,000 - ₦135,000 per 100kg Bag',
        'trend' => 'up',
        'demand' => 'High'
    ]
];

// Include layout header
include 'header.php';
?>

<!-- Title Card -->
<div class="card" style="margin-bottom: 1.5rem;">
    <div style="display: flex; align-items: center; gap: 1rem;">
        <div style="background-color: #FFF3E0; color: var(--warning); padding: 1rem; border-radius: 50%; font-size: 1.5rem;">
            <i class="fa-solid fa-store"></i>
        </div>
        <div>
            <h3 style="font-size: 1.25rem; font-weight: 700; color: var(--primary-color);">Market Access & Price Reference</h3>
            <p style="font-size: 0.88rem; color: var(--text-secondary);">
                View reference prices collected from local Lagos agricultural markets (Mile 12, Ketu) and run harvest yield estimations.
            </p>
        </div>
    </div>
</div>

<div class="grid-2">
    <!-- REFERENCE PRICE BOARD -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-scale-balanced"></i> Current Reference Prices</div>
            <span class="badge badge-growing" style="font-size: 0.75rem; text-transform: none;"><i class="fa-solid fa-arrows-rotate"></i> Updated Today</span>
        </div>
        
        <div class="table-responsive">
            <table class="custom-table" style="font-size: 0.9rem;">
                <thead>
                    <tr>
                        <th>Crop Variety</th>
                        <th>Price range (per kg)</th>
                        <th>Bulk Equivalent</th>
                        <th>Trend</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($market_prices as $crop_key => $details): ?>
                        <tr>
                            <td>
                                <strong style="color: var(--text-primary);"><?php echo $details['name']; ?></strong>
                                <br>
                                <span class="badge" style="padding: 0.1rem 0.4rem; font-size: 0.65rem; background-color: var(--bg-color); color: var(--text-secondary);">
                                    Demand: <?php echo $details['demand']; ?>
                                </span>
                            </td>
                            <td style="font-weight: 600; color: var(--primary-color);">
                                ₦<?php echo $details['min']; ?> - ₦<?php echo $details['max']; ?>
                            </td>
                            <td style="font-size: 0.82rem; color: var(--text-secondary);">
                                <?php echo $details['bag_equiv']; ?>
                            </td>
                            <td>
                                <?php if ($details['trend'] === 'up'): ?>
                                    <span style="color: var(--success); font-weight: bold;"><i class="fa-solid fa-arrow-trend-up"></i> Rising</span>
                                <?php elseif ($details['trend'] === 'down'): ?>
                                    <span style="color: var(--danger); font-weight: bold;"><i class="fa-solid fa-arrow-trend-down"></i> Falling</span>
                                <?php else: ?>
                                    <span style="color: var(--info); font-weight: bold;"><i class="fa-solid fa-right-left"></i> Stable</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- REVENUE ESTIMATOR CALCULATOR -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-calculator"></i> Harvest Revenue Estimator</div>
        </div>
        
        <p style="font-size: 0.88rem; color: var(--text-secondary); margin-bottom: 1.25rem;">
            Enter your projected yield volume below to calculate estimated revenue ranges based on current local price statistics.
        </p>

        <form id="calculator-form" onsubmit="calculateRevenue(event)">
            <div class="form-group">
                <label for="calc_crop">Select Harvested Crop</label>
                <select id="calc_crop" class="form-control" required onchange="updateCalcUnit()">
                    <option value="">-- Choose Crop --</option>
                    <?php foreach ($market_prices as $key => $details): ?>
                        <option value="<?php echo $key; ?>" data-min="<?php echo $details['min']; ?>" data-max="<?php echo $details['max']; ?>" data-unit="<?php echo $details['unit']; ?>">
                            <?php echo $key; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="calc_qty" id="calc_qty_label">Projected Quantity (kg) *</label>
                <input type="number" id="calc_qty" class="form-control" placeholder="e.g. 500" step="0.1" min="0.1" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;"><i class="fa-solid fa-wand-magic-sparkles"></i> Calculate Estimated Sales</button>
        </form>

        <!-- Dynamic Results Display -->
        <div id="calculator-result" class="card" style="display: none; margin-top: 1.5rem; border-color: var(--primary-color); background-color: var(--primary-light);">
            <h4 style="color: var(--primary-color); font-weight: 700; margin-bottom: 0.5rem;"><i class="fa-solid fa-chart-bar"></i> Estimation Summary</h4>
            <div style="display: flex; flex-direction: column; gap: 0.5rem; font-size: 0.95rem;">
                <p>Selected: <strong id="res_crop">--</strong></p>
                <p>Quantity: <strong id="res_qty">--</strong></p>
                <div style="border-top: 1px solid var(--border-color); padding-top: 0.5rem; margin-top: 0.5rem;">
                    <p style="color: var(--text-secondary); font-size: 0.8rem; font-weight: bold; text-transform: uppercase;">Estimated Revenue Range</p>
                    <p style="font-size: 1.5rem; font-weight: 700; color: var(--success); margin-top: 0.25rem;">
                        <span id="res_revenue_min">₦0.00</span> - <span id="res_revenue_max">₦0.00</span>
                    </p>
                </div>
            </div>
            <div style="margin-top: 1rem; text-align: center;">
                <a href="crops.php" class="btn btn-accent btn-sm" style="font-size: 0.8rem; padding: 0.4rem 1rem;">
                    <i class="fa-solid fa-wheat-awn"></i> Go to Crops Logs to Record actual yield
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    function updateCalcUnit() {
        const select = document.getElementById('calc_crop');
        const label = document.getElementById('calc_qty_label');
        
        if (select.selectedIndex <= 0) {
            label.textContent = "Projected Quantity (kg) *";
            return;
        }
        
        const option = select.options[select.selectedIndex];
        const unit = option.dataset.unit;
        label.textContent = `Projected Quantity (${unit}) *`;
    }

    function calculateRevenue(event) {
        event.preventDefault();
        
        const select = document.getElementById('calc_crop');
        const qtyInput = document.getElementById('calc_qty');
        const resultContainer = document.getElementById('calculator-result');
        
        if (select.selectedIndex <= 0 || !qtyInput.value) return;
        
        const option = select.options[select.selectedIndex];
        const minPrice = parseFloat(option.dataset.min);
        const maxPrice = parseFloat(option.dataset.max);
        const unit = option.dataset.unit;
        const qty = parseFloat(qtyInput.value);
        
        const minRevenue = qty * minPrice;
        const maxRevenue = qty * maxPrice;
        
        // Format Currency Function
        const fmt = (num) => '₦' + num.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
        
        // Fill DOM Results
        document.getElementById('res_crop').textContent = select.value;
        document.getElementById('res_qty').textContent = `${qty} ${unit}`;
        document.getElementById('res_revenue_min').textContent = fmt(minRevenue);
        document.getElementById('res_revenue_max').textContent = fmt(maxRevenue);
        
        // Show result card
        resultContainer.style.display = 'block';
        resultContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
</script>
<?php 
// Footer
include 'footer.php';
?>
