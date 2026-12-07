<?php
/*
 * Takes a project off the group's list.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/allocation.php';

$leader = require_ranking_leader();
require_post();
$project = int_input($_POST['project_id'] ?? '');
if ($project === null) {
    flash('Pick a project.', 'error');
    redirect('student/project_selection/project_selection.php');
}
remove_from_ranking($leader, $project);
flash('Removed from your list.');
redirect('student/project_selection/project_selection.php');
