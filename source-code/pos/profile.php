<?php
/* Any logged-in user can change their own password */
require_once 'includes/auth.php';
$page_title = 'Change Password';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $hash = db_value('SELECT password FROM users WHERE id = ?', [$_SESSION['user_id']]);

    if (!password_verify($_POST['current'], $hash)) $errors[] = 'Current password is wrong.';
    if (strlen($_POST['new']) < 6)                   $errors[] = 'New password must be at least 6 characters.';
    if ($_POST['new'] !== $_POST['confirm'])         $errors[] = 'New passwords do not match.';

    if (!$errors) {
        db_run('UPDATE users SET password = ? WHERE id = ?', [password_hash($_POST['new'], PASSWORD_DEFAULT), $_SESSION['user_id']]);
        audit('Changed own password');
        flash('success', 'Password changed.');
        redirect('dashboard.php');
    }
}

include 'includes/header.php';
?>
<div class="card" style="max-width:450px">
    <div class="card-body">
        <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
        <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Current Password</label><input type="password" name="current" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">New Password</label><input type="password" name="new" class="form-control" required minlength="6"></div>
            <div class="mb-3"><label class="form-label">Confirm New Password</label><input type="password" name="confirm" class="form-control" required></div>
            <button class="btn btn-primary"><i class="bi bi-key"></i> Change Password</button>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
