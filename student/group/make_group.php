<?php
/*
 * Make or edit a group. The student who makes it is its leader.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/layout.php';
require dirname(__DIR__, 2) . '/includes/allocation.php';

$me = require_student();
$myId = (int) $me['student_id'];
if (stage() !== STAGE_GROUPS) {
    flash('Groups can only change before round 1 starts.', 'error');
    redirect('student/index.php');
}
if (!in_array((int) $me['leader'], [0, $myId], true)) {
    flash('You are in another student\'s group, so only they can change it.', 'error');
    redirect('student/index.php');
}
$group = group_row($myId);
$values = $_SESSION['group_form'] ?? ($group ? [$group['mem1'], $group['mem2'], $group['mem3']] : ['', '', '']);
unset($_SESSION['group_form']);

page_header($group ? 'Edit your group' : 'Make a group');
?>
<div class="card">
    <p class="muted">You lead the group. Add up to <?= MAX_MEMBERS ?> classmates by student id. Leave a box empty for no one.</p>
    <form method="post" action="<?= e(url('student/group/make_group_sql.php')) ?>" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <div class="row">
            <?php foreach ([1, 2, 3] as $i): $v = (string) ($values[$i - 1] ?? ''); ?>
                <label>Member <?= $i ?>
                    <input type="text" name="mem<?= $i ?>" inputmode="numeric" pattern="\d{0,6}" maxlength="6"
                           value="<?= e($v === '0' ? '' : $v) ?>">
                </label>
            <?php endforeach; ?>
        </div>
        <div class="actions"><button>Save group</button></div>
    </form>
</div>
<?php if ($group): ?>
    <p><?= action_button('student/group/make_group_sql.php', ['action' => 'disband'], 'Break up this group',
            'Break up the group? Everyone in it will be free to join another.', 'small danger') ?></p>
<?php endif; ?>
<?php
page_footer();
