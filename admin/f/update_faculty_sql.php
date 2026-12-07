<?php
/*
 * Saves a faculty account's details.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/forms.php';

$me = require_admin();
require_post();
[$d, $problems] = faculty_from_post(false);
if ($d['faculty_id'] === null || row('SELECT 1 AS ok FROM faculty WHERE faculty_id = ?', [$d['faculty_id']]) === null) {
    flash('No account with that id.', 'error');
    redirect('admin/faculty.php');
}
$problem = faculty_change_problem((int) $me['faculty_id'], $d['faculty_id'], $d['admin'] === 1, $d['enable'] === 1, false);
if ($problem !== null) {
    $problems[] = $problem;
}
if ($problems) {
    flash_all($problems);
    remember_form($d);
    redirect('admin/f/update_faculty.php?id=' . $d['faculty_id']);
}
q('UPDATE faculty SET name = ?, email = ?, contact_no = ?, admin = ?, enable = ? WHERE faculty_id = ?',
    [$d['name'], $d['email'], $d['contact_no'], $d['admin'], $d['enable'], $d['faculty_id']]);
flash("Saved {$d['name']}.");
redirect('admin/faculty.php');
