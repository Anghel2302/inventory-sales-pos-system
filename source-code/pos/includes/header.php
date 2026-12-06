<?php
/* Page layout: sidebar + top bar. Set $page_title before including.
   The menu comes from $APP['menu'] in config/app.php. */
$nav_current = basename($_SERVER['PHP_SELF']) . (isset($_GET['e']) ? '?e=' . $_GET['e'] : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title ?? '') ?> | <?= e(setting('system_name', $APP['name'])) ?></title>
    <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>:root { --brand: <?= $APP['color'] ?>; --brand-2: <?= $APP['color2'] ?>; }</style>
</head>
<body>
<div class="d-flex">
    <nav class="sidebar d-print-none">
        <div class="brand"><i class="bi bi-<?= $APP['icon'] ?>"></i> <?= e(setting('system_name', $APP['name'])) ?></div>
        <?php
        // keep only the links this user may open, and drop headings left with no links under them
        $menu = [];
        foreach ($APP['menu'] as $item) {
            if (is_string($item)) { $menu[] = $item; continue; }
            if (empty($item[3]) || has_role($item[3])) $menu[] = $item;
        }
        $menu = array_values(array_filter($menu, fn($m, $i) => !is_string($m) || (isset($menu[$i + 1]) && !is_string($menu[$i + 1])), ARRAY_FILTER_USE_BOTH));
        foreach ($menu as $item):
            if (is_string($item)) { echo '<div class="nav-heading">' . e($item) . '</div>'; continue; }
            [$file, $icon, $label] = $item;
            $active = $file === $nav_current ? ' active' : '';
        ?>
            <a class="nav-link<?= $active ?>" href="<?= e($file) ?>"><i class="bi bi-<?= $icon ?>"></i> <?= e($label) ?></a>
        <?php endforeach; ?>
        <?php if (is_admin()): ?>
            <div class="nav-heading">Admin</div>
            <a class="nav-link<?= $nav_current === 'users.php' ? ' active' : '' ?>" href="users.php"><i class="bi bi-person-gear"></i> User Accounts</a>
            <a class="nav-link<?= $nav_current === 'settings.php' ? ' active' : '' ?>" href="settings.php"><i class="bi bi-gear"></i> Settings</a>
            <a class="nav-link<?= $nav_current === 'audit.php' ? ' active' : '' ?>" href="audit.php"><i class="bi bi-journal-text"></i> Audit Log</a>
        <?php endif; ?>
    </nav>
    <div class="flex-grow-1 main">
        <header class="topbar d-print-none">
            <h5 class="m-0"><?= e($page_title ?? '') ?></h5>
            <div class="dropdown">
                <a href="#" class="dropdown-toggle text-decoration-none text-dark" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle"></i> <?= e($_SESSION['fullname']) ?>
                    <span class="badge bg-secondary"><?= e($_SESSION['role']) ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="profile.php"><i class="bi bi-key"></i> Change Password</a></li>
                    <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-left"></i> Logout</a></li>
                </ul>
            </div>
        </header>
        <main class="p-4">
            <?php show_flash(); ?>
