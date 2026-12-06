<?php
/* Login page */
require_once 'includes/functions.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $user = db_one('SELECT * FROM users WHERE username = ? LIMIT 1', [trim($_POST['username'] ?? '')]);

    if ($user && $user['status'] === 'Active' && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['role']     = $user['role'];
        audit('Logged in');
        redirect('dashboard.php');
    }
    $error = 'Wrong username or password, or the account is inactive.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | <?= e(setting('system_name', $APP['name'])) ?></title>
    <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>:root { --brand: <?= $APP['color'] ?>; --brand-2: <?= $APP['color2'] ?>; }</style>
</head>
<body>
<div class="login-page">
    <div class="card login-card p-4">
        <div class="text-center mb-3">
            <i class="bi bi-<?= $APP['icon'] ?>" style="font-size:3rem;color:<?= $APP['color2'] ?>"></i>
            <h4 class="mb-0"><?= e(setting('system_name', $APP['name'])) ?></h4>
            <small class="text-muted"><?= e($APP['tagline']) ?></small>
        </div>
        <?php show_flash(); ?>
        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right"></i> Login</button>
        </form>
        <?php if (!empty($APP['public_links'])): ?>
            <hr>
            <?php foreach ($APP['public_links'] as [$url, $label]): ?>
                <a href="<?= e($url) ?>" class="btn btn-outline-secondary w-100 mb-2"><?= e($label) ?></a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
