<?php
/*
 * Include this at the top of every page that needs a logged-in user.
 */
require_once __DIR__ . '/functions.php';

if (empty($_SESSION['user_id'])) {
    flash('warning', 'Please log in first.');
    redirect('index.php');
}

function user_role()
{
    return $_SESSION['role'] ?? '';
}

function is_admin()
{
    return user_role() === 'Admin';
}

/* Check if the current user has one of the given roles. Admin can open everything. */
function has_role($roles)
{
    return is_admin() || in_array(user_role(), (array)$roles, true);
}

/* Use at the top of a page to block users without the right role. */
function require_role($roles)
{
    if (!has_role($roles)) {
        flash('danger', 'You do not have access to that page.');
        redirect('dashboard.php');
    }
}
