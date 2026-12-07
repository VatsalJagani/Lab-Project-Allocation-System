<?php
/*
 * Opens a disabled project to students again.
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
q('UPDATE projects SET enable = 1 WHERE project_id = ?', [$id]);
flash("Enabled project $id.");
redirect('admin/p/disabled_projects_list.php');
