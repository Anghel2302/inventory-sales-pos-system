<?php
/*
 * POS checkout.
 * The cart is built in the browser (JavaScript), but when the sale is saved the
 * server re-reads every price and stock from the database, so the totals cannot be tampered with.
 */
require_once 'includes/auth.php';
require_role('Cashier');
$page_title = 'POS / Checkout';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $cart = json_decode($_POST['cart'] ?? '[]', true) ?: [];
    $discount_pct = min(100, max(0, (float)($_POST['discount_pct'] ?? 0)));
    $paid = (float)($_POST['amount_paid'] ?? 0);
    $method = in_array($_POST['payment_method'] ?? '', ['Cash', 'GCash', 'Card']) ? $_POST['payment_method'] : 'Cash';

    $errors = [];
    $lines = [];
    $subtotal = 0;
    foreach ($cart as $item) {
        $qty = (int)($item['qty'] ?? 0);
        $p = db_one("SELECT * FROM products WHERE id = ? AND status = 'Active'", [(int)($item['id'] ?? 0)]);
        if (!$p || $qty < 1) continue;
        if ($qty > $p['stock']) {
            $errors[] = "Not enough stock for {$p['name']} (only {$p['stock']} left).";
        }
        $lines[] = ['p' => $p, 'qty' => $qty, 'total' => round($qty * $p['selling_price'], 2)];
        $subtotal += round($qty * $p['selling_price'], 2);
    }
    if (!$lines) $errors[] = 'The cart is empty.';
    $discount = round($subtotal * $discount_pct / 100, 2);
    $total = round($subtotal - $discount, 2);
    if ($method === 'Cash' && $paid < $total) $errors[] = 'Amount paid is less than the total.';
    if ($method !== 'Cash') $paid = $total;

    if ($errors) {
        flash('danger', implode(' ', $errors));
        redirect('pos.php');
    }

    global $pdo;
    $pdo->beginTransaction();
    try {
        $next = (int)db_value('SELECT COALESCE(MAX(id),0) + 1 FROM sales');
        $invoice = 'INV-' . str_pad($next, 6, '0', STR_PAD_LEFT);
        db_run("INSERT INTO sales (invoice_no, user_id, subtotal, discount_pct, discount, total, amount_paid, change_amount, payment_method, created_at)
                VALUES (?,?,?,?,?,?,?,?,?,NOW())",
            [$invoice, $_SESSION['user_id'], $subtotal, $discount_pct, $discount, $total, $paid, round($paid - $total, 2), $method]);
        $sale_id = $pdo->lastInsertId();
        foreach ($lines as $l) {
            // "AND stock >= ?" protects against two cashiers selling the last item at the same time
            $upd = db_run('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?', [$l['qty'], $l['p']['id'], $l['qty']]);
            if ($upd->rowCount() !== 1) throw new Exception("Not enough stock for {$l['p']['name']}.");
            db_run('INSERT INTO sale_items (sale_id, product_id, quantity, price, cost, line_total) VALUES (?,?,?,?,?,?)',
                [$sale_id, $l['p']['id'], $l['qty'], $l['p']['selling_price'], $l['p']['cost_price'], $l['total']]);
            db_run("INSERT INTO stock_movements (product_id, type, quantity, remarks, user_id) VALUES (?, 'Sale', ?, ?, ?)",
                [$l['p']['id'], -$l['qty'], $invoice, $_SESSION['user_id']]);
        }
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        flash('danger', $ex->getMessage());
        redirect('pos.php');
    }
    audit("Sale $invoice " . peso($total));
    flash('success', "Sale $invoice saved. Change: " . peso($paid - $total));
    redirect("receipt.php?id=$sale_id");
}

$products = db_all("SELECT p.id, p.barcode, p.name, p.unit, p.selling_price AS price, p.stock, c.name AS category
                      FROM products p LEFT JOIN categories c ON c.id = p.category_id
                     WHERE p.status = 'Active' ORDER BY p.name");
include 'includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white">
                <input type="text" id="scan" class="form-control form-control-lg" placeholder="Scan barcode or type product name, then press Enter" autofocus autocomplete="off">
            </div>
            <div class="table-responsive" style="max-height:520px">
                <table class="table table-hover align-middle mb-0" id="productTable">
                    <thead><tr><th>Product</th><th>Category</th><th class="text-end">Price</th><th class="text-center">Stock</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr data-id="<?= $p['id'] ?>" data-search="<?= e(strtolower($p['barcode'] . ' ' . $p['name'])) ?>">
                            <td><span class="fw-semibold"><?= e($p['name']) ?></span><br><small class="text-muted"><?= e($p['barcode']) ?></small></td>
                            <td><?= e($p['category']) ?></td>
                            <td class="text-end"><?= peso($p['price']) ?></td>
                            <td class="text-center"><?= $p['stock'] > 0 ? $p['stock'] : badge('Out', 'secondary') ?></td>
                            <td><button type="button" class="btn btn-sm btn-success add-btn" <?= $p['stock'] < 1 ? 'disabled' : '' ?>><i class="bi bi-plus-lg"></i></button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-cart4"></i> Cart</div>
            <table class="table mb-0">
                <thead><tr><th>Item</th><th style="width:90px">Qty</th><th class="text-end">Amount</th><th></th></tr></thead>
                <tbody id="cartBody"><tr><td colspan="4" class="text-muted text-center">Cart is empty</td></tr></tbody>
            </table>
            <form method="post" class="card-body border-top" id="checkoutForm">
                <?= csrf_field() ?>
                <input type="hidden" name="cart" id="cartInput">
                <div class="d-flex justify-content-between"><span>Subtotal</span><span id="subtotal">₱0.00</span></div>
                <div class="d-flex justify-content-between align-items-center my-2">
                    <span>Discount</span>
                    <select name="discount_pct" id="discount" class="form-select form-select-sm" style="width:200px">
                        <option value="0">None</option>
                        <option value="20">Senior Citizen / PWD (20%)</option>
                        <option value="5">Suki (5%)</option>
                        <option value="10">Promo (10%)</option>
                    </select>
                </div>
                <div class="d-flex justify-content-between fs-4 fw-bold border-top pt-2"><span>TOTAL</span><span id="total">₱0.00</span></div>
                <div class="row g-2 mt-2">
                    <div class="col-5">
                        <label class="form-label small mb-0">Payment</label>
                        <select name="payment_method" id="method" class="form-select">
                            <option>Cash</option><option>GCash</option><option>Card</option>
                        </select>
                    </div>
                    <div class="col-7">
                        <label class="form-label small mb-0">Amount Paid</label>
                        <input type="number" step="0.01" min="0" name="amount_paid" id="paid" class="form-control">
                    </div>
                </div>
                <div class="d-flex justify-content-between mt-2"><span>Change</span><span id="change" class="fw-semibold">₱0.00</span></div>
                <button class="btn btn-success btn-lg w-100 mt-3" id="payBtn" disabled><i class="bi bi-check2-circle"></i> Complete Sale</button>
                <div class="form-text">Senior/PWD: check the ID and write the name on the receipt copy.</div>
            </form>
        </div>
    </div>
</div>
<?php
$extra_js = '<script>var PRODUCTS = ' . json_encode(array_column($products, null, 'id')) . ';</script>' . <<<'JS'
<script>
var cart = {};   // product id -> quantity
var money = function (n) { return '₱' + n.toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2}); };

function addToCart(id) {
    var p = PRODUCTS[id];
    if (!p) return;
    var q = (cart[id] || 0) + 1;
    if (q > p.stock) { alert('Only ' + p.stock + ' ' + p.unit + ' of ' + p.name + ' left.'); return; }
    cart[id] = q;
    render();
}

function render() {
    var body = document.getElementById('cartBody'), sub = 0, html = '';
    Object.keys(cart).forEach(function (id) {
        var p = PRODUCTS[id], amt = p.price * cart[id];
        sub += amt;
        html += '<tr><td>' + p.name.replace(/</g, '&lt;') + '<br><small class="text-muted">' + money(+p.price) + '</small></td>'
              + '<td><input type="number" min="1" max="' + p.stock + '" value="' + cart[id] + '" class="form-control form-control-sm qty" data-id="' + id + '"></td>'
              + '<td class="text-end">' + money(amt) + '</td>'
              + '<td><button type="button" class="btn btn-sm btn-link text-danger rm" data-id="' + id + '"><i class="bi bi-x-lg"></i></button></td></tr>';
    });
    body.innerHTML = html || '<tr><td colspan="4" class="text-muted text-center">Cart is empty</td></tr>';
    var disc = sub * (+document.getElementById('discount').value) / 100;
    var total = Math.round((sub - disc) * 100) / 100;
    document.getElementById('subtotal').textContent = money(sub);
    document.getElementById('total').textContent = money(total);
    var cash = document.getElementById('method').value === 'Cash';
    var paidBox = document.getElementById('paid');
    paidBox.disabled = !cash;
    var paid = cash ? +paidBox.value : total;
    document.getElementById('change').textContent = money(Math.max(0, paid - total));
    document.getElementById('payBtn').disabled = !html || (cash && paid < total);
    document.getElementById('cartInput').value = JSON.stringify(Object.keys(cart).map(function (id) { return {id: +id, qty: cart[id]}; }));
}

document.querySelectorAll('.add-btn').forEach(function (b) {
    b.addEventListener('click', function () { addToCart(b.closest('tr').dataset.id); });
});
document.getElementById('cartBody').addEventListener('change', function (ev) {
    if (!ev.target.classList.contains('qty')) return;
    var id = ev.target.dataset.id, p = PRODUCTS[id], q = Math.max(1, Math.min(p.stock, parseInt(ev.target.value) || 1));
    cart[id] = q; render();
});
document.getElementById('cartBody').addEventListener('click', function (ev) {
    var b = ev.target.closest('.rm'); if (b) { delete cart[b.dataset.id]; render(); }
});
['discount', 'method', 'paid'].forEach(function (id) {
    document.getElementById(id).addEventListener('input', render);
});

// Barcode scanners type the code and press Enter
var scan = document.getElementById('scan');
scan.addEventListener('input', function () {
    var q = scan.value.toLowerCase().trim();
    document.querySelectorAll('#productTable tbody tr').forEach(function (r) {
        r.style.display = r.dataset.search.indexOf(q) > -1 ? '' : 'none';
    });
});
scan.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Enter') return;
    ev.preventDefault();
    var q = scan.value.toLowerCase().trim(), match = null;
    Object.values(PRODUCTS).forEach(function (p) { if (p.barcode.toLowerCase() === q) match = p; });
    if (!match) {
        var visible = Array.from(document.querySelectorAll('#productTable tbody tr')).filter(function (r) { return r.style.display !== 'none'; });
        if (visible.length === 1) match = PRODUCTS[visible[0].dataset.id];
    }
    if (match) { addToCart(match.id); scan.value = ''; scan.dispatchEvent(new Event('input')); }
});
render();
</script>
JS;
include 'includes/footer.php';
