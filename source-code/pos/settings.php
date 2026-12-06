<?php
/* Admin only: system settings. The list of settings comes from $APP['settings'] in config/app.php */
require_once 'includes/auth.php';
require_role('Admin');
$page_title = 'Settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($APP['settings'] as $name => $s) {
        $v = trim($_POST[$name] ?? '');
        if (($s['type'] ?? 'text') === 'decimal' || ($s['type'] ?? '') === 'number') {
            $v = is_numeric($v) ? max(0, $v + 0) : 0;
        }
        db_run('INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)', [$name, $v]);
    }
    audit('Updated settings');
    flash('success', 'Settings saved.');
    redirect('settings.php');
}

include 'includes/header.php';
?>
<div class="card" style="max-width:800px">
    <div class="card-body">
        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <?php foreach ($APP['settings'] as $name => $s):
                $type = $s['type'] ?? 'text'; ?>
                <div class="col-md-<?= $s['col'] ?? 6 ?>">
                    <label class="form-label"><?= e($s['label']) ?></label>
                    <?php if ($type === 'textarea'): ?>
                        <textarea name="<?= $name ?>" class="form-control" rows="2"><?= e(setting($name)) ?></textarea>
                    <?php else: ?>
                        <input type="<?= in_array($type, ['decimal', 'number']) ? 'number' : 'text' ?>" <?= $type === 'decimal' ? 'step="0.01"' : '' ?>
                               name="<?= $name ?>" class="form-control" value="<?= e(setting($name)) ?>">
                    <?php endif; ?>
                    <?php if (!empty($s['help'])): ?><div class="form-text"><?= e($s['help']) ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
            <div class="col-12"><button class="btn btn-primary"><i class="bi bi-save"></i> Save Settings</button></div>
        </form>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
