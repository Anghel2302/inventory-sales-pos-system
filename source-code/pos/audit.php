<?php
/* Admin only: who did what, and when */
require_once 'includes/auth.php';
require_role('Admin');
$page_title = 'Audit Log';

$rows = db_all('SELECT a.*, u.fullname, u.role FROM audit_log a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 500');
include 'includes/header.php';
?>
<div class="card">
    <div class="card-header bg-white">
        <input type="text" id="tableSearch" class="form-control" style="max-width:320px" placeholder="Search...">
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0 searchable">
            <thead><tr><th>Date & Time</th><th>User</th><th>Role</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-nowrap"><?= date('M d, Y h:i A', strtotime($r['created_at'])) ?></td>
                    <td><?= e($r['fullname']) ?></td>
                    <td><?= e($r['role']) ?></td>
                    <td><?= e($r['action']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white small text-muted">Showing the latest 500 entries.</div>
</div>
<?php include 'includes/footer.php'; ?>
