<?php
/*
 * Saves or breaks up the signed-in student's group.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/allocation.php';

$me = require_student();
require_post();
$myId = (int) $me['student_id'];
if (stage() !== STAGE_GROUPS) {
    flash('Groups can only change before round 1 starts.', 'error');
    redirect('student/index.php');
}
if (!in_array((int) $me['leader'], [0, $myId], true)) {
    flash('You are in another student\'s group, so only they can change it.', 'error');
    redirect('student/index.php');
}

if (($_POST['action'] ?? '') === 'disband') {
    disband_group($myId);
    flash('Group broken up.');
    redirect('student/index.php');
}

$wanted = [];
foreach (['mem1', 'mem2', 'mem3'] as $field) {
    $wanted[] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
}
$isNew = group_row($myId) === null;
$problems = save_group($myId, $wanted);
if ($problems) {
    foreach ($problems as $p) {
        flash($p, 'error');
    }
    $_SESSION['group_form'] = $wanted;
    redirect('student/group/make_group.php');
}
flash($isNew ? 'Group created.' : 'Group saved.');
redirect('student/index.php');
