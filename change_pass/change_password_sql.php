<?php
/*
 * Saves a new password for whoever is signed in, after checking the current one.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

if (isset($_SESSION['faculty'])) {
    $id = (int) require_faculty()['faculty_id'];
    $table = 'faculty';
    $home = 'admin/index.php';
} else {
    $id = (int) require_student()['student_id'];
    $table = 'students';
    $home = 'student/index.php';
}
require_post();

$old = $_POST['old_pass'] ?? '';
$new = $_POST['new_pass'] ?? '';
$again = $_POST['re_pass'] ?? '';
if (!is_string($old) || !is_string($new) || !is_string($again)) {
    redirect('change_pass/change_password.php');
}
$current = row('SELECT password FROM `' . $table . '` WHERE ' . PASSWORD_TABLES[$table] . ' = ?', [$id]);
if ($current === null || !check_password($old, $current['password'])) {
    flash('Your current password isn\'t right.', 'error');
    redirect('change_pass/change_password.php');
}
$problem = password_problem($new, $again);
if ($problem !== null) {
    flash($problem, 'error');
    redirect('change_pass/change_password.php');
}
if (!save_password($table, $id, $new)) {
    flash(UPGRADE_NEEDED, 'error');
    redirect('change_pass/change_password.php');
}
session_regenerate_id(true);
flash('Password changed.');
redirect($home);
