<?php
/*
 * Rank the projects your group wants. Allocation gives each group the first
 * project on its list that is still free, highest average CPI first.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/layout.php';
require dirname(__DIR__, 2) . '/includes/allocation.php';

$leader = require_ranking_leader();
$mine = ranking($leader);
$others = unranked_projects($leader);
$base = 'student/project_selection/';

page_header('Choose projects');
?>
<div class="card">
    <h2>Your list</h2>
    <?php if (!$mine): ?>
        <p class="muted">Nothing yet. Add projects below, most wanted first.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>#</th><th>Project</th><th>Guide</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($mine as $i => $p): $id = ['project_id' => $p['project_id']]; ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><strong><?= e($p['definition']) ?></strong><br><span class="muted"><?= e($p['description']) ?></span></td>
                    <td><?= e($p['guide'] ?? '') ?></td>
                    <td class="actions">
                        <?php if ($i > 0): ?><?= action_button($base . 'move_up_project.php', $id, '↑ Up') ?><?php endif; ?>
                        <?php if ($i < count($mine) - 1): ?><?= action_button($base . 'move_down_project.php', $id, '↓ Down') ?><?php endif; ?>
                        <?= action_button($base . 'remove_project.php', $id, 'Remove', '', 'small danger') ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Open projects</h2>
    <?php if (!$others): ?>
        <p class="muted">You've added every open project.</p>
    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Project</th><th>Guide</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($others as $p): ?>
                <tr>
                    <td><strong><?= e($p['definition']) ?></strong><br><span class="muted"><?= e($p['description']) ?></span></td>
                    <td><?= e($p['guide'] ?? '') ?></td>
                    <td><?= action_button($base . 'add_project.php', ['project_id' => $p['project_id']], 'Add') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>
<?php
page_footer();
