<?php
/*
 * Edit a student's details.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/layout.php';
require dirname(__DIR__, 2) . '/includes/forms.php';

require_faculty();
$id = int_input($_GET['id'] ?? '');
$s = $id === null ? null : row('SELECT * FROM students WHERE student_id = ?', [$id]);
if ($s === null) {
    flash('No student with that id.', 'error');
    redirect('admin/student.php');
}
$v = recalled_form($s);
$v['student_id'] = $s['student_id']; // the id itself can't change here

page_header('Edit ' . $s['first_name'] . ' ' . $s['last_name']);
require dirname(__DIR__, 2) . '/includes/student_form.php';
student_form('admin/s/update_student_sql.php', $v, false);
page_footer();
