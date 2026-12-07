<?php
/*
 * Add a student.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/layout.php';
require dirname(__DIR__, 2) . '/includes/forms.php';

require_faculty();
$v = recalled_form(['student_id' => '', 'first_name' => '', 'last_name' => '', 'birthdate' => '',
    'cpi' => '', 'email' => '', 'contact_no' => '', 'participate' => 1]);

page_header('Add student');
require dirname(__DIR__, 2) . '/includes/student_form.php';
student_form('admin/s/insert_student_sql.php', $v, true);
page_footer();
