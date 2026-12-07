<?php
/*
 * Student home: where the allocation stands and what to do next.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/layout.php';
require dirname(__DIR__) . '/includes/allocation.php';

$me = require_student();
$myId = (int) $me['student_id'];
$stage = stage();
$leader = (int) $me['leader'];
$group = group_row($leader);
$project = ($group && (int) $group['project'] > 0)
    ? row('SELECT p.*, f.name AS guide FROM projects p LEFT JOIN faculty f ON f.faculty_id = p.faculty
           WHERE p.project_id = ?', [(int) $group['project']])
    : null;

page_header('Hi, ' . $me['first_name']);
?>
<div class="card">
    <h2>Where things stand</h2>
    <ol class="stages">
        <?php foreach (STAGES as $n => $label): ?>
            <li class="<?= $n === $stage ? 'now' : ($n < $stage ? 'done' : '') ?>"><?= e($label) ?></li>
        <?php endforeach; ?>
    </ol>
</div>

<div class="grid">
    <div class="card">
        <h2>Your group</h2>
        <?php if ($group === null): ?>
            <p class="muted">You're not in a group yet.</p>
        <?php else: ?>
            <p><?php foreach (students_by_id(group_member_ids($group)) as $id => $s): ?>
                <?= e(trim($s['first_name'] . ' ' . $s['last_name'])) ?><?= $id === $leader ? ' (leader)' : '' ?><br>
            <?php endforeach; ?></p>
            <p class="muted">Average CPI <?= e(number_format((float) $group['average'], 2)) ?></p>
        <?php endif; ?>
        <?php if ($stage === STAGE_GROUPS && ($leader === 0 || $leader === $myId)): ?>
            <a class="button" href="<?= e(url('student/group/make_group.php')) ?>"><?= $group ? 'Edit group' : 'Make a group' ?></a>
        <?php elseif ($stage === STAGE_GROUPS): ?>
            <p class="muted">Only your leader can change the group.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Your project</h2>
        <?php if ($project !== null): ?>
            <p><strong><?= e($project['definition']) ?></strong></p>
            <p class="muted"><?= e($project['description']) ?></p>
            <?php if (!empty($project['guide'])): ?><p class="muted">Guide: <?= e($project['guide']) ?></p><?php endif; ?>
        <?php elseif (in_array($stage, SELECTION_STAGES, true) && $group !== null): ?>
            <p class="muted">The round is open. Rank the projects you want.</p>
            <a class="button" href="<?= e(url('student/project_selection/project_selection.php')) ?>">Choose projects</a>
        <?php elseif (in_array($stage, SELECTION_STAGES, true)): ?>
            <p class="muted">Groups are closed, and you're not in one. Ask your faculty admin.</p>
        <?php elseif ($stage === 7): ?>
            <p class="muted">All three rounds are done. Your faculty admin will assign a project.</p>
        <?php else: ?>
            <p class="muted">Not allocated yet. Choosing opens in the next round.</p>
        <?php endif; ?>
    </div>
</div>
<?php
page_footer();
