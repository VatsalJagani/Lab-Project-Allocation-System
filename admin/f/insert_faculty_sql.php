<?php
/*
 * Saves a new faculty account.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/forms.php';

require_admin();
require_post();
[$d, $problems] = faculty_from_post(true);
if (!$problems && row('SELECT 1 AS ok FROM faculty WHERE faculty_id = ?', [$d['faculty_id']]) !== null) {
    $problems[] = "An account with id {$d['faculty_id']} already exists.";
}
$hash = $problems ? null : new_password_hash('faculty', $_POST['password']);
if (!$problems && $hash === null) {
    $problems[] = UPGRADE_NEEDED;
}
if ($problems) {
    flash_all($problems);
    remember_form(array_merge($d, ['faculty_id' => post_text('faculty_id')]));
    redirect('admin/f/insert_faculty.php');
}
q('INSERT INTO faculty (faculty_id, name, password, email, contact_no, admin, enable) VALUES (?, ?, ?, ?, ?, ?, ?)',
    [$d['faculty_id'], $d['name'], $hash, $d['email'], $d['contact_no'], $d['admin'], $d['enable']]);
flash("Added {$d['name']}.");
redirect('admin/faculty.php');
