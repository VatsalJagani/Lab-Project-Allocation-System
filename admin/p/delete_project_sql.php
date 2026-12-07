<?php
/*
 * Deletes a project that no group has.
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
    flash('A group has this project, so it can\'t be deleted.', 'error');
    redirect('admin/project.php');
}
drop_from_all_lists($id);
q('DELETE FROM projects WHERE project_id = ?', [$id]);
flash("Deleted project $id.");
redirect('admin/project.php');
