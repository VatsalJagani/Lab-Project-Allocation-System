<?php
/*
 * Closes a project to students. Groups that ranked it lose it from their list.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/allocation.php';

require_faculty();
require_post();
$id = int_input($_POST['id'] ?? '');
$p = $id === null ? null : row('SELECT * FROM projects WHERE project_id = ?', [$id]);
if ($p === null) {
    flash('No project with that id.', 'error');
    redirect('admin/project.php');
}
if ((int) $p['selected'] === 1) {
    flash('A group has this project, so it can\'t be disabled.', 'error');
    redirect('admin/project.php');
}
q('UPDATE projects SET enable = 0 WHERE project_id = ?', [$id]);
drop_from_all_lists($id);
flash("Disabled project $id.");
redirect('admin/project.php');
