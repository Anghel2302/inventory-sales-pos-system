<?php
/* Printable receipt */
require_once 'includes/auth.php';
require_role('Cashier');

$sale = db_one('SELECT s.*, u.fullname FROM sales s LEFT JOIN users u ON u.id = s.user_id WHERE s.id = ?', [(int)($_GET['id'] ?? 0)]);
if (!$sale) { flash('danger', 'Sale not found.'); redirect('sales.php'); }
$items = db_all('SELECT i.*, p.name, p.unit FROM sale_items i JOIN products p ON p.id = i.product_id WHERE i.sale_id = ?', [$sale['id']]);

// Prices are VAT-inclusive: VATable sales = total / (1 + rate)
$rate = (float)setting('vat_rate', 12);
$vatable = $rate > 0 ? round($sale['total'] / (1 + $rate / 100), 2) : $sale['total'];
$vat = round($sale['total'] - $vatable, 2);

$page_title = 'Receipt ' . $sale['invoice_no'];
include 'includes/header.php';
?>
<div class="d-print-none mb-3 d-flex gap-2">
    <button onclick="window.print()" class="btn btn-primary"><i class="bi bi-printer"></i> Print Receipt</button>
    <a href="pos.php" class="btn btn-success"><i class="bi bi-cart4"></i> New Sale</a>
    <a href="sales.php" class="btn btn-light">Back to Sales</a>
</div>
<div class="card mx-auto printable" style="max-width:380px; font-family: 'Courier New', monospace;">
    <div class="card-body">
        <div class="text-center">
            <div class="fw-bold fs-5"><?= e(setting('system_name')) ?></div>
            <div class="small"><?= e(setting('store_address')) ?></div>
            <div class="small mt-2">SALES INVOICE</div>
            <div class="fw-semibold"><?= e($sale['invoice_no']) ?></div>
            <div class="small"><?= date('M d, Y h:i A', strtotime($sale['created_at'])) ?></div>
            <?php if ($sale['status'] === 'Voided'): ?><div class="text-danger fw-bold fs-4">*** VOIDED ***</div><?php endif; ?>
        </div>
        <hr class="my-2">
        <?php foreach ($items as $i): ?>
            <div><?= e($i['name']) ?></div>
            <div class="d-flex justify-content-between small"><span><?= $i['quantity'] ?> <?= e($i['unit']) ?> × <?= number_format($i['price'], 2) ?></span><span><?= number_format($i['line_total'], 2) ?></span></div>
        <?php endforeach; ?>
        <hr class="my-2">
        <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= number_format($sale['subtotal'], 2) ?></span></div>
        <?php if ($sale['discount'] > 0): ?>
            <div class="d-flex justify-content-between"><span>Discount (<?= +$sale['discount_pct'] ?>%)</span><span>-<?= number_format($sale['discount'], 2) ?></span></div>
        <?php endif; ?>
        <div class="d-flex justify-content-between fw-bold fs-5"><span>TOTAL</span><span><?= peso($sale['total']) ?></span></div>
        <div class="d-flex justify-content-between"><span><?= e($sale['payment_method']) ?></span><span><?= number_format($sale['amount_paid'], 2) ?></span></div>
        <div class="d-flex justify-content-between"><span>Change</span><span><?= number_format($sale['change_amount'], 2) ?></span></div>
        <?php if ($rate > 0): ?>
            <hr class="my-2">
            <div class="d-flex justify-content-between small"><span>VATable Sales</span><span><?= number_format($vatable, 2) ?></span></div>
            <div class="d-flex justify-content-between small"><span>VAT (<?= +$rate ?>%)</span><span><?= number_format($vat, 2) ?></span></div>
        <?php endif; ?>
        <hr class="my-2">
        <div class="small">Cashier: <?= e($sale['fullname']) ?></div>
        <div class="text-center small mt-2"><?= e(setting('receipt_footer')) ?></div>
        <div class="text-center small text-muted">This is not an official receipt.</div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
