<?php
/*
 * Deletes a faculty account. Accounts that guide projects are disabled
 * instead of deleted, so their projects keep a guide.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/forms.php';

$me = require_admin();
require_post();
$id = int_input($_POST['id'] ?? '');
$f = $id === null ? null : row('SELECT faculty_id, name FROM faculty WHERE faculty_id = ?', [$id]);
if ($f === null) {
    flash('No account with that id.', 'error');
    redirect('admin/faculty.php');
}
$problem = faculty_change_problem((int) $me['faculty_id'], $id, false, false, true);
if ($problem !== null) {
    flash($problem, 'error');
    redirect('admin/faculty.php');
}
$guides = (int) row('SELECT COUNT(*) AS n FROM projects WHERE faculty = ?', [$id])['n'];
if ($guides > 0) {
    flash("{$f['name']} guides $guides project(s). Move or delete those first, or disable the account instead.", 'error');
    redirect('admin/faculty.php');
}
q('DELETE FROM faculty WHERE faculty_id = ?', [$id]);
flash("Deleted {$f['name']}'s account.");
redirect('admin/faculty.php');
