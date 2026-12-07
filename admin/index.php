<?php
/*
 * Faculty home: the numbers that matter and where to go next.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/layout.php';

$me = require_faculty();
$stage = stage();
$count = static fn (string $sql): int => (int) (row($sql)['n'] ?? 0);
$stats = [
    ['Students taking part', $count('SELECT COUNT(*) AS n FROM students WHERE participate = 1'), 'admin/student.php'],
    ['Groups', $count('SELECT COUNT(*) AS n FROM `groups`'), 'admin/student.php'],
    ['Open projects', $count('SELECT COUNT(*) AS n FROM projects WHERE enable = 1 AND selected = 0'), 'admin/project.php'],
    ['Groups with a project', $count('SELECT COUNT(*) AS n FROM `groups` WHERE project > 0'), 'admin/project.php'],
];

page_header('Hi, ' . $me['name']);
?>
<div class="card">
    <h2>Where things stand</h2>
    <ol class="stages">
        <?php foreach (STAGES as $n => $label): ?>
            <li class="<?= $n === $stage ? 'now' : ($n < $stage ? 'done' : '') ?>"><?= e($label) ?></li>
        <?php endforeach; ?>
    </ol>
    <?php if (isset($_SESSION['admin'])): ?>
        <p class="mt"><a class="button" href="<?= e(url('admin/allocation/allocation_process.php')) ?>">Manage allocation</a></p>
    <?php endif; ?>
</div>
<div class="grid">
    <?php foreach ($stats as [$label, $n, $link]): ?>
        <a class="card tile" href="<?= e(url($link)) ?>"><span class="stat"><?= $n ?></span><strong><?= e($label) ?></strong></a>
    <?php endforeach; ?>
</div>
<?php
page_footer();
