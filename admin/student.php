<?php
/*
 * Students taking part this term (or, with ?all=0, the ones who aren't).
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/layout.php';

require_faculty();
$taking = ($_GET['all'] ?? '1') !== '0';
$students = q('SELECT s.*, g.project, p.definition
               FROM students s
               LEFT JOIN `groups` g ON g.leader = s.leader AND s.leader > 0
               LEFT JOIN projects p ON p.project_id = g.project AND g.project > 0
               WHERE s.participate = ? ORDER BY s.student_id', [$taking ? 1 : 0])->fetchAll();

page_header($taking ? 'Students' : 'Students not taking part');
?>
<div class="actions">
    <a class="button" href="<?= e(url('admin/s/insert_student.php')) ?>">Add student</a>
    <?php if ($taking): ?>
        <a href="<?= e(url('admin/s/non_participated_student.php')) ?>">Show students not taking part</a>
    <?php else: ?>
        <a href="<?= e(url('admin/student.php')) ?>">Show students taking part</a>
    <?php endif; ?>
</div>
<div class="card mt">
    <p class="muted"><?= count($students) ?> students</p>
    <?php if ($students): ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Id</th><th>Name</th><th>CPI</th><th>Group</th><th>Project</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($students as $s): $id = (int) $s['student_id']; $leader = (int) $s['leader']; ?>
            <tr>
                <td><?= $id ?></td>
                <td><?= e($s['first_name'] . ' ' . $s['last_name']) ?><br><span class="muted"><?= e($s['email']) ?></span></td>
                <td><?= e($s['cpi']) ?></td>
                <td><?= $leader === 0 ? '<span class="muted">None</span>' : ($leader === $id ? 'Leader' : 'With ' . $leader) ?></td>
                <td><?= $s['definition'] !== null ? e($s['definition']) : '<span class="muted">Not yet</span>' ?></td>
                <td class="actions">
                    <a href="<?= e(url('admin/s/update_student.php?id=' . $id)) ?>">Edit</a>
                    <a href="<?= e(url('admin/s/change_student_password.php?id=' . $id)) ?>">Password</a>
                    <?= action_button('admin/s/delete_student_sql.php', ['id' => $id], 'Delete',
                        "Delete student $id? If they lead a group, the group is broken up.", 'small danger') ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
<?php
page_footer();
