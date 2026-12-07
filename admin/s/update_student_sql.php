<?php
/*
 * Saves a student's details. A student who stops taking part leaves their group.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/forms.php';
require dirname(__DIR__, 2) . '/includes/allocation.php';

require_faculty();
require_post();
[$d, $problems] = student_from_post(false);
$before = $d['student_id'] === null ? null : row('SELECT * FROM students WHERE student_id = ?', [$d['student_id']]);
if ($before === null) {
    flash('No student with that id.', 'error');
    redirect('admin/student.php');
}
if ($problems) {
    flash_all($problems);
    remember_form(array_merge($d, ['birthdate' => post_text('birthdate')]));
    redirect('admin/s/update_student.php?id=' . $d['student_id']);
}
if ((int) $before['participate'] === 1 && $d['participate'] === 0) {
    leave_groups($d['student_id']);
}
q('UPDATE students SET cpi = ?, first_name = ?, last_name = ?, birthdate = ?, email = ?, contact_no = ?, participate = ?
   WHERE student_id = ?', [
    $d['cpi'], $d['first_name'], $d['last_name'], $d['birthdate'], $d['email'], $d['contact_no'],
    $d['participate'], $d['student_id'],
]);
$leader = (int) (row('SELECT leader FROM students WHERE student_id = ?', [$d['student_id']])['leader'] ?? 0);
if ($leader > 0) {
    recompute_average($leader); // CPI may have changed
}
flash("Saved {$d['first_name']} {$d['last_name']}.");
redirect($d['participate'] ? 'admin/student.php' : 'admin/s/non_participated_student.php');
