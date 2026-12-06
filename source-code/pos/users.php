<?php
/* Admin only: manage who can log in. Roles come from $APP['roles'] in config/app.php */
require_once 'includes/auth.php';
require_role('Admin');
$page_title = 'User Accounts';
$roles = $APP['roles'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id       = (int)($_POST['id'] ?? 0);
    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $role     = in_array($_POST['role'], $roles, true) ? $_POST['role'] : $roles[count($roles) - 1];
    $status   = $_POST['status'] === 'Inactive' ? 'Inactive' : 'Active';
    $password = $_POST['password'];

    if ($fullname === '' || $username === '') {
        flash('danger', 'Full name and username are required.');
    } elseif (db_value('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$username, $id])) {
        flash('danger', 'That username is already taken.');
    } elseif ((!$id || $password !== '') && strlen($password) < 6) {
        flash('danger', 'Password must be at least 6 characters.');
    } elseif ($id == $_SESSION['user_id'] && ($status === 'Inactive' || $role !== 'Admin')) {
        flash('danger', 'You cannot deactivate or demote your own account.');
    } else {
        if ($id) {
            db_run('UPDATE users SET fullname=?, username=?, role=?, status=? WHERE id=?', [$fullname, $username, $role, $status, $id]);
            if ($password !== '') {
                db_run('UPDATE users SET password=? WHERE id=?', [password_hash($password, PASSWORD_DEFAULT), $id]);
            }
            audit("Updated user $username");
            flash('success', 'User updated.');
        } else {
            db_run('INSERT INTO users (fullname, username, password, role, status) VALUES (?,?,?,?,?)',
                [$fullname, $username, password_hash($password, PASSWORD_DEFAULT), $role, $status]);
            audit("Added user $username");
            flash('success', 'User added.');
        }
    }
    redirect('users.php');
}

$edit = isset($_GET['edit']) ? db_one('SELECT * FROM users WHERE id = ?', [(int)$_GET['edit']]) : null;
$users = db_all('SELECT * FROM users ORDER BY role, fullname');

include 'includes/header.php';
?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header bg-white fw-semibold"><?= $edit ? 'Edit User' : 'New User' ?></div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $edit['id'] ?? 0 ?>">
                    <div class="mb-2"><label class="form-label">Full Name</label><input name="fullname" class="form-control" value="<?= e($edit['fullname'] ?? '') ?>" required></div>
                    <div class="mb-2"><label class="form-label">Username</label><input name="username" class="form-control" value="<?= e($edit['username'] ?? '') ?>" required></div>
                    <div class="mb-2">
                        <label class="form-label">Password <?= $edit ? '<small class="text-muted">(leave blank to keep)</small>' : '' ?></label>
                        <input type="password" name="password" class="form-control" <?= $edit ? '' : 'required minlength="6"' ?>>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select">
                                <?php foreach ($roles as $r): ?>
                                    <option <?= ($edit['role'] ?? '') === $r ? 'selected' : '' ?>><?= e($r) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <?php foreach (['Active', 'Inactive'] as $st): ?>
                                    <option <?= ($edit['status'] ?? 'Active') === $st ? 'selected' : '' ?>><?= $st ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
                    <?php if ($edit): ?><a href="users.php" class="btn btn-light">Cancel</a><?php endif; ?>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($u['fullname']) ?></td>
                        <td><?= e($u['username']) ?></td>
                        <td><?= e($u['role']) ?></td>
                        <td><?= badge($u['status'], $u['status'] === 'Active' ? 'success' : 'secondary') ?></td>
                        <td class="text-end"><a href="?edit=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
