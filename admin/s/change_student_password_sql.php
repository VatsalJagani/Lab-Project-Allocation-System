<?php
/*
 * Saves a student's new password as a hash.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/forms.php';

require_faculty();
require_post();
$id = int_input($_POST['id'] ?? '');
if ($id === null || row('SELECT 1 AS ok FROM students WHERE student_id = ?', [$id]) === null) {
    flash('No student with that id.', 'error');
    redirect('admin/student.php');
}
if (!first_password_ok()) {
    flash('Use ' . PASSWORD_MIN . ' to ' . PASSWORD_MAX . ' characters.', 'error');
    redirect('admin/s/change_student_password.php?id=' . $id);
}
if (!save_password('students', $id, $_POST['password'])) {
    flash(UPGRADE_NEEDED, 'error');
    redirect('admin/s/change_student_password.php?id=' . $id);
}
flash("Password set for student $id.");
redirect('admin/student.php');
