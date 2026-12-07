<?php
/*
 * Saves a faculty account's new password as a hash.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/forms.php';

require_admin();
require_post();
$id = int_input($_POST['id'] ?? '');
if ($id === null || row('SELECT 1 AS ok FROM faculty WHERE faculty_id = ?', [$id]) === null) {
    flash('No account with that id.', 'error');
    redirect('admin/faculty.php');
}
if (!first_password_ok()) {
    flash('Use ' . PASSWORD_MIN . ' to ' . PASSWORD_MAX . ' characters.', 'error');
    redirect('admin/f/change_faculty_password.php?id=' . $id);
}
if (!save_password('faculty', $id, $_POST['password'])) {
    flash(UPGRADE_NEEDED, 'error');
    redirect('admin/f/change_faculty_password.php?id=' . $id);
}
flash('Password set.');
redirect('admin/faculty.php');
