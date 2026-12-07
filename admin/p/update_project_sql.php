<?php
/*
 * Saves a project's details.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/forms.php';
require dirname(__DIR__, 2) . '/includes/allocation.php';

require_faculty();
require_post();
[$d, $problems] = project_from_post();
$before = $d['project_id'] === null ? null : row('SELECT * FROM projects WHERE project_id = ?', [$d['project_id']]);
if ($before === null) {
    flash('No project with that id.', 'error');
    redirect('admin/project.php');
}
if ((int) $before['selected'] === 1 && $d['enable'] === 0) {
    $problems[] = 'A group has this project, so it can\'t be disabled.';
}
if ($problems) {
    flash_all($problems);
    remember_form($d);
    redirect('admin/p/update_project.php?id=' . $d['project_id']);
}
q('UPDATE projects SET definition = ?, description = ?, enable = ? WHERE project_id = ?',
    [$d['definition'], $d['description'], $d['enable'], $d['project_id']]);
if ($d['enable'] === 0) {
    drop_from_all_lists($d['project_id']);
}
flash("Saved \"{$d['definition']}\".");
redirect('admin/project.php');
