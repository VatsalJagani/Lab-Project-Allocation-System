<?php
/*
 * Saves a new student.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/forms.php';

$me = require_faculty();
require_post();
[$d, $problems] = student_from_post(true);
if (!$problems && row('SELECT 1 AS ok FROM students WHERE student_id = ?', [$d['student_id']]) !== null) {
    $problems[] = "A student with id {$d['student_id']} already exists.";
}
$hash = $problems ? null : new_password_hash('students', $_POST['password']);
if (!$problems && $hash === null) {
    $problems[] = UPGRADE_NEEDED;
}
if ($problems) {
    flash_all($problems);
    remember_form(array_merge($d, ['student_id' => post_text('student_id'), 'birthdate' => post_text('birthdate')]));
    redirect('admin/s/insert_student.php');
}
q('INSERT INTO students (student_id, faculty, password, cpi, first_name, last_name, birthdate,
                         email, contact_no, participate, leader, allocated)
   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0)', [
    $d['student_id'], (int) $me['faculty_id'], $hash, $d['cpi'], $d['first_name'], $d['last_name'],
    $d['birthdate'], $d['email'], $d['contact_no'], $d['participate'],
]);
flash("Added {$d['first_name']} {$d['last_name']} ({$d['student_id']}).");
redirect('admin/student.php');
