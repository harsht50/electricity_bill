<?php
// ---------- Electricity Bill Calculation Logic ----------
$units = 0;
$total = 0;
$breakdown = [];
$submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['units'])) {
    $submitted = true;
    $units = (float) $_POST['units'];

    if ($units < 0) {
        $error = "Please enter a valid (non-negative) number of units.";
    } else {
        $remaining = $units;

        // Slab 1: first 50 units @ Rs 3.50
        $slab1 = min($remaining, 50);
        $amount1 = $slab1 * 3.50;
        $breakdown[] = ['label' => 'First 50 units @ Rs 3.50', 'units' => $slab1, 'amount' => $amount1];
        $remaining -= $slab1;

        // Slab 2: next 100 units @ Rs 4.00
        $slab2 = $remaining > 0 ? min($remaining, 100) : 0;
        $amount2 = $slab2 * 4.00;
        $breakdown[] = ['label' => 'Next 100 units @ Rs 4.00', 'units' => $slab2, 'amount' => $amount2];
        $remaining -= $slab2;

        // Slab 3: next 100 units @ Rs 5.20
        $slab3 = $remaining > 0 ? min($remaining, 100) : 0;
        $amount3 = $slab3 * 5.20;
        $breakdown[] = ['label' => 'Next 100 units @ Rs 5.20', 'units' => $slab3, 'amount' => $amount3];
        $remaining -= $slab3;

        // Slab 4: units above 250 @ Rs 6.50
        $slab4 = $remaining > 0 ? $remaining : 0;
        $amount4 = $slab4 * 6.50;
        $breakdown[] = ['label' => 'Above 250 units @ Rs 6.50', 'units' => $slab4, 'amount' => $amount4];

        $total = $amount1 + $amount2 + $amount3 + $amount4;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Electricity Bill Calculator</title>

<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    body {
        background: linear-gradient(135deg, #1f4037, #99f2c8);
        min-height: 100vh;
        display: flex;
        align-items: center;
        padding: 30px 0;
    }
    .card {
        border: none;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }
    .card-header {
        background: #1f4037;
        color: #fff;
        border-radius: 16px 16px 0 0 !important;
        text-align: center;
        padding: 20px;
    }
    .slab-table th, .slab-table td {
        vertical-align: middle;
    }
    .total-box {
        background: #e9f9f0;
        border: 2px dashed #1f4037;
        border-radius: 10px;
        padding: 15px;
        text-align: center;
    }
    #unitsRange {
        width: 100%;
    }
</style>
</head>
<body>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h3 class="mb-0">⚡ Electricity Bill Calculator</h3>
                    <small>Slab-based billing system</small>
                </div>
                <div class="card-body p-4">

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="units" class="form-label fw-bold">Units Consumed (kWh)</label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-lg"
                                   id="units" name="units" placeholder="Enter units consumed"
                                   value="<?= $submitted ? htmlspecialchars($_POST['units']) : '' ?>" required>
                        </div>

                        <!-- jQuery-driven live slider synced with the input -->
                        <div class="mb-3">
                            <input type="range" id="unitsRange" min="0" max="600" step="1"
                                   value="<?= $submitted ? (int)$units : 0 ?>">
                            <div class="d-flex justify-content-between text-muted small">
                                <span>0</span><span>150</span><span>300</span><span>450</span><span>600</span>
                            </div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success btn-lg">Calculate Bill</button>
                        </div>
                    </form>

                    <?php if ($submitted && !isset($error)): ?>
                        <hr class="my-4">
                        <h5>Bill Breakdown</h5>
                        <table class="table table-bordered slab-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Slab</th>
                                    <th>Units</th>
                                    <th>Amount (Rs)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($breakdown as $row): ?>
                                <tr>
                                    <td><?= $row['label'] ?></td>
                                    <td><?= $row['units'] ?></td>
                                    <td>Rs <?= number_format($row['amount'], 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <div class="total-box">
                            <h4 class="mb-0">Total Bill: Rs <?= number_format($total, 2) ?></h4>
                            <small class="text-muted">for <?= $units ?> units consumed</small>
                        </div>
                    <?php endif; ?>

                </div>
                <div class="card-footer text-center text-muted small">
                    Rates: 0–50 @ Rs 3.50 | 51–150 @ Rs 4.00 | 151–250 @ Rs 5.20 | 250+ @ Rs 6.50
                </div>
            </div>
        </div>
    </div>
</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
$(document).ready(function () {
    // Keep the number input and range slider in sync
    $('#unitsRange').on('input', function () {
        $('#units').val($(this).val());
    });
    $('#units').on('input', function () {
        let val = $(this).val();
        if (val >= 0 && val <= 600) {
            $('#unitsRange').val(val);
        }
    });

    // Simple client-side validation feedback
    $('form').on('submit', function (e) {
        let unitsVal = parseFloat($('#units').val());
        if (isNaN(unitsVal) || unitsVal < 0) {
            e.preventDefault();
            alert('Please enter a valid number of units (0 or more).');
        }
    });
});
</script>

</body>
</html>