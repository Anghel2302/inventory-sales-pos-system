<?php
/* Stock In (deliveries) and Adjustments (damaged, expired, counted). Every change is recorded. */
require_once 'includes/auth.php';
require_role('Admin');
$page_title = 'Stock In / Adjust';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $type = $_POST['type'] === 'Adjustment' ? 'Adjustment' : 'Stock In';
    $pid = (int)$_POST['product_id'];
    $qty = (int)$_POST['quantity'];
    $supplier = $_POST['supplier_id'] !== '' ? (int)$_POST['supplier_id'] : null;
    $remarks = trim($_POST['remarks']);
    $p = db_one('SELECT * FROM products WHERE id = ?', [$pid]);

    if (!$p) {
        flash('danger', 'Please choose a product.');
    } elseif ($type === 'Stock In' && $qty < 1) {
        flash('danger', 'Stock In quantity must be at least 1.');
    } elseif ($type === 'Adjustment' && ($qty == 0 || $remarks === '')) {
        flash('danger', 'For an adjustment, enter a quantity (+ or −) and the reason.');
    } elseif ($p['stock'] + $qty < 0) {
        flash('danger', "Stock cannot go below zero (current stock: {$p['stock']}).");
    } else {
        global $pdo;
        $pdo->beginTransaction();
        db_run('UPDATE products SET stock = stock + ? WHERE id = ?', [$qty, $pid]);
        db_run('INSERT INTO stock_movements (product_id, type, quantity, supplier_id, remarks, user_id) VALUES (?,?,?,?,?,?)',
            [$pid, $type, $qty, $type === 'Stock In' ? $supplier : null, $remarks, $_SESSION['user_id']]);
        $pdo->commit();
        audit("$type {$p['name']} $qty");
        flash('success', "$type saved. {$p['name']} stock is now " . ($p['stock'] + $qty) . '.');
    }
    redirect('stock.php');
}

$products  = db_all("SELECT id, name, stock, unit FROM products ORDER BY name");
$suppliers = db_all('SELECT id, name FROM suppliers ORDER BY name');
$moves = db_all('SELECT m.*, p.name, s.name AS supplier, u.fullname FROM stock_movements m
                  JOIN products p ON p.id = m.product_id
                  LEFT JOIN suppliers s ON s.id = m.supplier_id
                  LEFT JOIN users u ON u.id = m.user_id ORDER BY m.id DESC LIMIT 100');
include 'includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Record Stock</div>
            <form method="post" class="card-body">
                <?= csrf_field() ?>
                <div class="mb-2">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select">
                        <option>Stock In</option>
                        <option>Adjustment</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Product</label>
                    <select name="product_id" class="form-select" required>
                        <option value="">— Select —</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= $p['id'] ?>"><?= e($p['name']) ?> (<?= $p['stock'] ?> <?= e($p['unit']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Quantity</label>
                    <input type="number" name="quantity" class="form-control" required>
                    <div class="form-text">Adjustment: use a negative number to remove (e.g. −2 damaged).</div>
                </div>
                <div class="mb-2">
                    <label class="form-label">Supplier (Stock In)</label>
                    <select name="supplier_id" class="form-select">
                        <option value="">— None —</option>
                        <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Remarks</label>
                    <input name="remarks" class="form-control" placeholder="DR no. / reason">
                </div>
                <button class="btn btn-primary w-100"><i class="bi bi-save"></i> Save</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Stock Movements (latest 100)</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Date</th><th>Product</th><th>Type</th><th class="text-end">Qty</th><th>Supplier / Remarks</th><th>By</th></tr></thead>
                    <tbody>
                    <?php foreach ($moves as $m):
                        $color = ['Stock In' => 'success', 'Adjustment' => 'warning', 'Sale' => 'primary', 'Void' => 'danger'][$m['type']]; ?>
                        <tr>
                            <td class="text-nowrap"><?= date('M d, h:i A', strtotime($m['created_at'])) ?></td>
                            <td><?= e($m['name']) ?></td>
                            <td><?= badge($m['type'], $color) ?></td>
                            <td class="text-end <?= $m['quantity'] < 0 ? 'text-danger' : 'text-success' ?>"><?= $m['quantity'] > 0 ? '+' : '' ?><?= $m['quantity'] ?></td>
                            <td><?= e(trim(($m['supplier'] ?? '') . ' ' . $m['remarks'])) ?></td>
                            <td><?= e($m['fullname']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
