<?php
/*
 * Run the allocation, one step at a time (admins only).
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/layout.php';
require dirname(__DIR__, 2) . '/includes/forms.php';

require_admin();
$process = process_row();
$stage = (int) $process['process'];
$next = $stage === STAGE_FINISHED ? STAGE_GROUPS : $stage + 1;
$what = [
    2 => 'Groups close and students can rank projects.',
    3 => 'Projects are given out now, best average CPI first.',
    4 => 'Groups without a project rank again.',
    5 => 'Round 2 projects are given out now.',
    6 => 'Groups still without a project rank one last time.',
    7 => 'Round 3 projects are given out now.',
    8 => 'The term ends: groups, lists and allocations are cleared and every student is set to not taking part. This can\'t be undone.',
    1 => 'A new term starts. Mark the students taking part, then they can make groups.',
];
$waiting = (int) row('SELECT COUNT(*) AS n FROM `groups` WHERE project = 0')['n'];

page_header('Allocation');
?>
<div class="card">
    <h2>Now: <?= e(STAGES[$stage] ?? 'Unknown') ?></h2>
    <ol class="stages">
        <?php foreach (STAGES as $n => $label): ?>
            <li class="<?= $n === $stage ? 'now' : ($n < $stage ? 'done' : '') ?>"><?= e($label) ?></li>
        <?php endforeach; ?>
    </ol>
    <p class="mt muted"><?= $waiting ?> group(s) still without a project.</p>
</div>

<div class="card">
    <h2>Next: <?= e(STAGES[$next]) ?></h2>
    <p><?= e($what[$next]) ?></p>
    <form method="post" action="<?= e(url('admin/allocation/do_process.php')) ?>" class="stack"
          data-confirm="Move to &quot;<?= e(STAGES[$next]) ?>&quot;?">
        <?= csrf_field() ?>
        <input type="hidden" name="from" value="<?= $stage ?>">
        <?php if ($next === STAGE_FINISHED): ?>
            <?= checkbox('confirm_finish', 'I understand this clears the whole term', 0) ?>
        <?php endif; ?>
        <div class="actions"><button<?= $next === STAGE_FINISHED ? ' class="danger"' : '' ?>>Move to <?= e(STAGES[$next]) ?></button></div>
    </form>
</div>

<div class="card">
    <h2>Notice on the sign-in page</h2>
    <form method="post" action="<?= e(url('admin/allocation/do_process.php')) ?>" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="news">
        <?= field('news', 'Notice', $process['news'], ['maxlength' => 200]) ?>
        <div class="actions"><button class="small">Save notice</button></div>
    </form>
</div>
<?php
page_footer();
