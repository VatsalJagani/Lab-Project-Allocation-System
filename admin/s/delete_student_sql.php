<?php
/*
 * Deletes a student. If they lead a group, the group is broken up; if they
 * are a member, they leave it and the group's average is worked out again.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/allocation.php';

require_faculty();
require_post();
$id = int_input($_POST['id'] ?? '');
if ($id === null || row('SELECT 1 AS ok FROM students WHERE student_id = ?', [$id]) === null) {
    flash('No student with that id.', 'error');
    redirect('admin/student.php');
}
leave_groups($id);
q('DELETE FROM students WHERE student_id = ?', [$id]);
flash("Deleted student $id.");
redirect('admin/student.php');
