<?php
require_once 'includes/auth.php';
$page_title = 'Dashboard';

$today_sales = db_value("SELECT COALESCE(SUM(total),0) FROM sales WHERE status='Completed' AND DATE(created_at)=CURDATE()");
$today_count = db_value("SELECT COUNT(*) FROM sales WHERE status='Completed' AND DATE(created_at)=CURDATE()");
$month_sales = db_value("SELECT COALESCE(SUM(total),0) FROM sales WHERE status='Completed' AND YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE())");
$products    = db_value("SELECT COUNT(*) FROM products WHERE status='Active'");
$low         = db_all("SELECT * FROM products WHERE status='Active' AND stock <= reorder_level ORDER BY stock");
$recent      = db_all("SELECT s.*, u.fullname FROM sales s LEFT JOIN users u ON u.id = s.user_id ORDER BY s.id DESC LIMIT 8");

// last 7 days for the mini chart
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $days[$d] = 0;
}
foreach (db_all("SELECT DATE(created_at) d, SUM(total) t FROM sales WHERE status='Completed' AND created_at >= CURDATE() - INTERVAL 6 DAY GROUP BY DATE(created_at)") as $r) {
    $days[$r['d']] = (float)$r['t'];
}
$max = max(1, max($days));

include 'includes/header.php';
$cards = [
    ["Today's Sales", peso($today_sales), 'cash-coin', 'success'],
    ['Transactions Today', $today_count, 'receipt', 'primary'],
    ['This Month', peso($month_sales), 'calendar3', 'info'],
    ['Low Stock Items', count($low), 'exclamation-triangle', 'danger'],
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($cards as $c): ?>
    <div class="col-md-6 col-xl-3">
        <div class="card stat-card bg-<?= $c[3] ?> p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div><div class="small text-uppercase"><?= $c[0] ?></div><h3><?= $c[1] ?></h3></div>
                <i class="bi bi-<?= $c[2] ?> icon"></i>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Sales – Last 7 Days</div>
            <div class="card-body d-flex align-items-end gap-2" style="height:200px">
                <?php foreach ($days as $d => $t): ?>
                    <div class="flex-fill text-center">
                        <div class="small text-muted"><?= $t ? number_format($t) : '' ?></div>
                        <div style="height:<?= round($t / $max * 130) ?>px;background:var(--brand-2);border-radius:4px 4px 0 0"></div>
                        <div class="small"><?= date('D', strtotime($d)) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card">
            <div class="card-header bg-white fw-semibold">Recent Sales</div>
            <table class="table table-hover mb-0">
                <thead><tr><th>Invoice</th><th>Date & Time</th><th>Cashier</th><th>Payment</th><th class="text-end">Total</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $r): ?>
                    <tr>
                        <td><a href="receipt.php?id=<?= $r['id'] ?>"><?= e($r['invoice_no']) ?></a> <?= $r['status'] === 'Voided' ? badge('Voided', 'danger') : '' ?></td>
                        <td><?= date('M d, h:i A', strtotime($r['created_at'])) ?></td>
                        <td><?= e($r['fullname']) ?></td>
                        <td><?= e($r['payment_method']) ?></td>
                        <td class="text-end"><?= peso($r['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold text-danger"><i class="bi bi-exclamation-triangle"></i> Low Stock (reorder now)</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($low as $p): ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <span><?= e($p['name']) ?></span>
                        <span class="badge bg-danger"><?= $p['stock'] ?> <?= e($p['unit']) ?></span>
                    </li>
                <?php endforeach; ?>
                <?php if (!$low): ?><li class="list-group-item text-muted">All products have enough stock.</li><?php endif; ?>
            </ul>
            <div class="card-footer bg-white small text-muted"><?= $products ?> active products</div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
