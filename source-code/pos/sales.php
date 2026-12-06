<?php
/* Sales history. Admin can void a sale, which puts the items back into stock. */
require_once 'includes/auth.php';
require_role('Cashier');
$page_title = 'Sales';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['void_id'])) {
    check_csrf();
    require_role('Admin');
    $sale = db_one("SELECT * FROM sales WHERE id = ? AND status = 'Completed'", [(int)$_POST['void_id']]);
    if ($sale) {
        global $pdo;
        $pdo->beginTransaction();
        foreach (db_all('SELECT * FROM sale_items WHERE sale_id = ?', [$sale['id']]) as $i) {
            db_run('UPDATE products SET stock = stock + ? WHERE id = ?', [$i['quantity'], $i['product_id']]);
            db_run("INSERT INTO stock_movements (product_id, type, quantity, remarks, user_id) VALUES (?, 'Void', ?, ?, ?)",
                [$i['product_id'], $i['quantity'], 'Void ' . $sale['invoice_no'], $_SESSION['user_id']]);
        }
        db_run("UPDATE sales SET status = 'Voided' WHERE id = ?", [$sale['id']]);
        $pdo->commit();
        audit("Voided sale {$sale['invoice_no']}");
        flash('success', "Sale {$sale['invoice_no']} voided. Items were returned to stock.");
    }
    redirect('sales.php');
}

$from = $_GET['from'] ?? date('Y-m-d', strtotime('-7 days'));
$to   = $_GET['to'] ?? date('Y-m-d');
$where = 'DATE(s.created_at) BETWEEN ? AND ?';
$params = [$from, $to];
if (!is_admin()) {           // cashiers see only their own sales
    $where .= ' AND s.user_id = ?';
    $params[] = $_SESSION['user_id'];
}
$rows = db_all("SELECT s.*, u.fullname, (SELECT SUM(quantity) FROM sale_items WHERE sale_id = s.id) AS items
                  FROM sales s LEFT JOIN users u ON u.id = s.user_id WHERE $where ORDER BY s.id DESC", $params);
$total = array_sum(array_map(fn($r) => $r['status'] === 'Completed' ? $r['total'] : 0, $rows));

include 'includes/header.php';
?>
<div class="card">
    <div class="card-header bg-white">
        <form class="row g-2 align-items-end">
            <div class="col-auto"><label class="form-label small mb-0">From</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
            <div class="col-auto"><label class="form-label small mb-0">To</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
            <div class="col-auto"><button class="btn btn-primary"><i class="bi bi-funnel"></i> Filter</button></div>
            <div class="col text-end fw-semibold">Completed sales: <?= peso($total) ?></div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Invoice</th><th>Date & Time</th><th>Cashier</th><th class="text-center">Items</th><th>Payment</th><th class="text-end">Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['invoice_no']) ?></td>
                    <td><?= date('M d, Y h:i A', strtotime($r['created_at'])) ?></td>
                    <td><?= e($r['fullname']) ?></td>
                    <td class="text-center"><?= (int)$r['items'] ?></td>
                    <td><?= e($r['payment_method']) ?></td>
                    <td class="text-end"><?= peso($r['total']) ?></td>
                    <td><?= badge($r['status'], $r['status'] === 'Completed' ? 'success' : 'danger') ?></td>
                    <td class="text-end text-nowrap">
                        <a href="receipt.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Receipt"><i class="bi bi-receipt"></i></a>
                        <?php if (is_admin() && $r['status'] === 'Completed'): ?>
                            <form method="post" class="d-inline confirm-delete" data-confirm="Void this sale? The items will be returned to stock.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="void_id" value="<?= $r['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger" title="Void">Void</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted">No sales in this period.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
