<?php
/* Printable sales and inventory reports */
require_once 'includes/auth.php';
require_role('Admin');
$page_title = 'Reports';

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to'] ?? date('Y-m-d');
$range = [$from, $to];
$done = "s.status = 'Completed' AND DATE(s.created_at) BETWEEN ? AND ?";

$summary = db_one("SELECT COUNT(*) AS n, COALESCE(SUM(s.total),0) AS sales, COALESCE(SUM(s.discount),0) AS discounts FROM sales s WHERE $done", $range);
$cost = db_value("SELECT COALESCE(SUM(i.quantity * i.cost),0) FROM sale_items i JOIN sales s ON s.id = i.sale_id WHERE $done", $range);
// Profit is computed on the amount actually collected (after discount)
$profit = $summary['sales'] - $cost;

$daily = db_all("SELECT DATE(s.created_at) AS d, COUNT(*) AS n, SUM(s.total) AS t FROM sales s WHERE $done GROUP BY DATE(s.created_at) ORDER BY d", $range);
$top = db_all("SELECT p.name, SUM(i.quantity) AS qty, SUM(i.line_total) AS amt FROM sale_items i
                JOIN sales s ON s.id = i.sale_id JOIN products p ON p.id = i.product_id
               WHERE $done GROUP BY p.id, p.name ORDER BY qty DESC LIMIT 10", $range);
$cashiers = db_all("SELECT u.fullname, COUNT(*) AS n, SUM(s.total) AS t FROM sales s LEFT JOIN users u ON u.id = s.user_id
                    WHERE $done GROUP BY u.id, u.fullname ORDER BY t DESC", $range);
$inventory = db_one("SELECT COALESCE(SUM(stock * cost_price),0) AS cost, COALESCE(SUM(stock * selling_price),0) AS retail FROM products WHERE status='Active'");

include 'includes/header.php';
?>
<form class="row g-2 align-items-end mb-3 d-print-none">
    <div class="col-auto"><label class="form-label small mb-0">From</label><input type="date" name="from" class="form-control" value="<?= e($from) ?>"></div>
    <div class="col-auto"><label class="form-label small mb-0">To</label><input type="date" name="to" class="form-control" value="<?= e($to) ?>"></div>
    <div class="col-auto"><button class="btn btn-primary"><i class="bi bi-arrow-repeat"></i> Generate</button></div>
    <div class="col-auto"><button type="button" onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> Print</button></div>
</form>
<div class="text-center mb-3">
    <h4 class="mb-0"><?= e(setting('system_name')) ?></h4>
    <div>Sales Report · <?= nice_date($from) ?> to <?= nice_date($to) ?></div>
</div>
<div class="row g-3 mb-3">
    <?php foreach ([['Transactions', $summary['n']], ['Net Sales', peso($summary['sales'])], ['Discounts Given', peso($summary['discounts'])], ['Gross Profit', peso($profit)]] as $c): ?>
        <div class="col-md-3"><div class="card p-3"><div class="small text-muted"><?= $c[0] ?></div><h4 class="m-0"><?= $c[1] ?></h4></div></div>
    <?php endforeach; ?>
</div>
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Daily Sales</div>
            <table class="table mb-0">
                <thead><tr><th>Date</th><th class="text-center">Transactions</th><th class="text-end">Sales</th></tr></thead>
                <tbody>
                <?php foreach ($daily as $d): ?><tr><td><?= nice_date($d['d']) ?></td><td class="text-center"><?= $d['n'] ?></td><td class="text-end"><?= peso($d['t']) ?></td></tr><?php endforeach; ?>
                <?php if (!$daily): ?><tr><td colspan="3" class="text-center text-muted">No sales.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card">
            <div class="card-header bg-white fw-semibold">Sales per Cashier</div>
            <table class="table mb-0">
                <tbody>
                <?php foreach ($cashiers as $c): ?><tr><td><?= e($c['fullname']) ?></td><td class="text-center"><?= $c['n'] ?> sales</td><td class="text-end"><?= peso($c['t']) ?></td></tr><?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Top 10 Products</div>
            <table class="table mb-0">
                <thead><tr><th>#</th><th>Product</th><th class="text-center">Qty Sold</th><th class="text-end">Amount</th></tr></thead>
                <tbody>
                <?php foreach ($top as $i => $t): ?><tr><td><?= $i + 1 ?></td><td><?= e($t['name']) ?></td><td class="text-center"><?= $t['qty'] ?></td><td class="text-end"><?= peso($t['amt']) ?></td></tr><?php endforeach; ?>
                <?php if (!$top): ?><tr><td colspan="4" class="text-center text-muted">No sales.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card p-3">
            <div class="fw-semibold mb-2">Inventory Value (today)</div>
            <div class="d-flex justify-content-between"><span>At cost</span><span><?= peso($inventory['cost']) ?></span></div>
            <div class="d-flex justify-content-between"><span>At selling price</span><span><?= peso($inventory['retail']) ?></span></div>
        </div>
    </div>
</div>
<p class="text-muted small mt-3">Generated by <?= e($_SESSION['fullname']) ?> on <?= date('M d, Y h:i A') ?></p>
<?php include 'includes/footer.php'; ?>
