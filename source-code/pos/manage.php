<?php
/*
 * Generic "manage records" page.
 *   manage.php?e=products            -> list of products
 *   manage.php?e=products&id=0       -> add form
 *   manage.php?e=products&id=5       -> edit form
 * Which tables, fields and rules exist is defined in $ENTITIES in config/app.php.
 * This keeps all simple add / edit / delete screens in ONE file.
 */
require_once 'includes/auth.php';

$key = $_GET['e'] ?? '';
if (!isset($ENTITIES[$key])) {
    flash('danger', 'Unknown page.');
    redirect('dashboard.php');
}
$ent = $ENTITIES[$key];
require_role($ent['roles'] ?? []);
$table  = $ent['table'];
$fields = $ent['fields'];
$self   = 'manage.php?e=' . urlencode($key);

/* Load dropdown choices. 'options' can be a fixed list or an SQL query returning (id, label). */
function field_options($f)
{
    if (isset($f['sql'])) {
        return array_column(db_all($f['sql']), 'label', 'id');
    }
    $opts = [];
    foreach ($f['options'] ?? [] as $o) $opts[$o] = $o;
    return $opts;
}
$options = [];
foreach ($fields as $name => $f) {
    if (($f['type'] ?? 'text') === 'select') $options[$name] = field_options($f);
}

/* ---------- Delete ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    check_csrf();
    if (!empty($ent['no_delete'])) redirect($self);
    $id = (int)$_POST['delete_id'];
    foreach ($ent['delete_check'] ?? [] as $other => $col) {
        if (db_value("SELECT COUNT(*) FROM `$other` WHERE `$col` = ?", [$id]) > 0) {
            flash('danger', 'This ' . strtolower($ent['singular']) . ' is used in other records, so it cannot be deleted.'
                . (isset($fields['status']) ? ' Set it to Inactive instead.' : ''));
            redirect($self);
        }
    }
    db_run("DELETE FROM `$table` WHERE id = ?", [$id]);
    audit("Deleted {$ent['singular']} #$id");
    flash('success', $ent['singular'] . ' deleted.');
    redirect($self);
}

/* ---------- Add / Edit form ---------- */
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $row = [];
    foreach ($fields as $name => $f) $row[$name] = $f['default'] ?? '';
    if ($id) {
        $row = db_one("SELECT * FROM `$table` WHERE id = ?", [$id]);
        if (!$row) { flash('danger', 'Record not found.'); redirect($self); }
    }
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $data = [];
        foreach ($fields as $name => $f) {
            if (!empty($f['readonly'])) continue;
            $type = $f['type'] ?? 'text';
            $v = trim($_POST[$name] ?? '');
            $label = $f['label'];
            if ($v === '') {
                if (!empty($f['required'])) $errors[] = "$label is required.";
                $data[$name] = in_array($type, ['text', 'textarea', 'email', 'tel']) ? '' : null;
                continue;
            }
            if ($type === 'number' && !preg_match('/^-?\d+$/', $v)) $errors[] = "$label must be a whole number.";
            if ($type === 'decimal' && !is_numeric($v)) $errors[] = "$label must be a number.";
            if (in_array($type, ['number', 'decimal']) && isset($f['min']) && is_numeric($v) && $v < $f['min']) $errors[] = "$label must be at least {$f['min']}.";
            if ($type === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $errors[] = "$label is not a valid email.";
            if ($type === 'select' && !array_key_exists($v, $options[$name])) $errors[] = "Please choose a valid $label.";
            if (in_array($type, ['date', 'datetime']) && !strtotime($v)) $errors[] = "$label is not a valid date.";
            if ($type === 'datetime') $v = date('Y-m-d H:i:s', strtotime($v));
            if (!empty($f['unique'])) {
                if (db_value("SELECT COUNT(*) FROM `$table` WHERE `$name` = ? AND id <> ?", [$v, $id]) > 0) {
                    $errors[] = "That $label already exists.";
                }
            }
            $data[$name] = $v;
        }
        if (!$errors && isset($ent['validate'])) {
            $errors = array_merge($errors, $ent['validate']($data, $id));
        }
        if (!$errors) {
            // extra values filled in automatically for new records (e.g. a generated code)
            if (!$id && isset($ent['on_insert'])) {
                $data = array_merge($data, $ent['on_insert']($data));
            }
            $cols = array_keys($data);
            if ($id) {
                $set = implode(', ', array_map(fn($c) => "`$c` = ?", $cols));
                db_run("UPDATE `$table` SET $set WHERE id = ?", [...array_values($data), $id]);
                audit("Updated {$ent['singular']} #$id");
            } else {
                $list = implode(', ', array_map(fn($c) => "`$c`", $cols));
                $marks = implode(', ', array_fill(0, count($cols), '?'));
                db_run("INSERT INTO `$table` ($list) VALUES ($marks)", array_values($data));
                global $pdo;
                audit("Added {$ent['singular']} #" . $pdo->lastInsertId());
            }
            flash('success', $ent['singular'] . ($id ? ' updated.' : ' added.'));
            redirect($self);
        }
        $row = array_merge($row, $data);
    }

    $page_title = ($id ? 'Edit ' : 'Add ') . $ent['singular'];
    include 'includes/header.php';
    ?>
    <div class="card" style="max-width:900px">
        <div class="card-body">
            <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>
            <form method="post" class="row g-3">
                <?= csrf_field() ?>
                <?php foreach ($fields as $name => $f):
                    $type = $f['type'] ?? 'text';
                    $val = $row[$name] ?? '';
                    $req = !empty($f['required']) ? 'required' : '';
                    $ro  = !empty($f['readonly']) ? 'disabled' : '';
                ?>
                <div class="col-md-<?= $f['col'] ?? 6 ?>">
                    <label class="form-label"><?= e($f['label']) ?><?= $req ? ' *' : '' ?></label>
                    <?php if ($type === 'textarea'): ?>
                        <textarea name="<?= $name ?>" class="form-control" rows="3" <?= $req ?> <?= $ro ?>><?= e($val) ?></textarea>
                    <?php elseif ($type === 'select'): ?>
                        <select name="<?= $name ?>" class="form-select" <?= $req ?> <?= $ro ?>>
                            <option value="">— Select —</option>
                            <?php foreach ($options[$name] as $k => $label): ?>
                                <option value="<?= e($k) ?>" <?= (string)$val === (string)$k ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else:
                        $html_type = ['number' => 'number', 'decimal' => 'number', 'date' => 'date', 'datetime' => 'datetime-local', 'time' => 'time', 'email' => 'email', 'tel' => 'tel'][$type] ?? 'text';
                        if ($type === 'datetime' && $val) $val = date('Y-m-d\TH:i', strtotime($val));
                        $step = $type === 'decimal' ? 'step="0.01"' : '';
                        $min = isset($f['min']) ? 'min="' . $f['min'] . '"' : '';
                    ?>
                        <input type="<?= $html_type ?>" name="<?= $name ?>" class="form-control" value="<?= e($val) ?>" <?= $step ?> <?= $min ?> <?= $req ?> <?= $ro ?>
                               placeholder="<?= e($f['placeholder'] ?? '') ?>">
                    <?php endif; ?>
                    <?php if (!empty($f['help'])): ?><div class="form-text"><?= e($f['help']) ?></div><?php endif; ?>
                </div>
                <?php endforeach; ?>
                <div class="col-12">
                    <button class="btn btn-primary"><i class="bi bi-save"></i> Save</button>
                    <a href="<?= $self ?>" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <?php
    include 'includes/footer.php';
    exit;
}

/* ---------- List ---------- */
$rows = db_all("SELECT * FROM `$table` ORDER BY " . ($ent['order'] ?? 'id DESC'));
$list_fields = array_filter($fields, fn($f) => !empty($f['list']));
$page_title = $ent['title'];
include 'includes/header.php';
?>
<div class="card">
    <div class="card-header bg-white d-flex justify-content-between gap-2">
        <input type="text" id="tableSearch" class="form-control" style="max-width:320px" placeholder="Search...">
        <?php if (empty($ent['no_add'])): ?>
            <a href="<?= $self ?>&id=0" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add <?= e($ent['singular']) ?></a>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 searchable">
            <thead><tr>
                <?php foreach ($list_fields as $f): ?><th><?= e($f['label']) ?></th><?php endforeach; ?>
                <th></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <?php foreach ($list_fields as $name => $f):
                        $v = $r[$name];
                        if (($f['type'] ?? '') === 'select') $v = $options[$name][$v] ?? $v;
                        if (($f['type'] ?? '') === 'date') $v = $v ? nice_date($v) : '';
                        if (($f['type'] ?? '') === 'datetime') $v = $v ? date('M d, Y h:i A', strtotime($v)) : '';
                        if (!empty($f['money'])) $v = peso($v);
                    ?>
                        <td>
                            <?php if (!empty($f['badges'])): ?>
                                <?= badge($v, $f['badges'][$v] ?? 'secondary') ?>
                            <?php else: ?>
                                <?= e($v) ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="text-end text-nowrap">
                        <?php foreach ($ent['row_actions'] ?? [] as $a): ?>
                            <a href="<?= e(str_replace('{id}', $r['id'], $a['url'])) ?>" class="btn btn-sm btn-outline-secondary" title="<?= e($a['title']) ?>"><i class="bi bi-<?= $a['icon'] ?>"></i></a>
                        <?php endforeach; ?>
                        <a href="<?= $self ?>&id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                        <?php if (empty($ent['no_delete'])): ?>
                        <form method="post" class="d-inline confirm-delete">
                            <?= csrf_field() ?>
                            <input type="hidden" name="delete_id" value="<?= $r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="<?= count($list_fields) + 1 ?>" class="text-center text-muted">No records yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
