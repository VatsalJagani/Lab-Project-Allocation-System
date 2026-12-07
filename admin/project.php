<?php
/*
 * Projects: open ones by default, disabled ones with ?enabled=0.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/layout.php';

require_faculty();
$enabled = ($_GET['enabled'] ?? '1') !== '0';
$projects = q('SELECT p.*, f.name AS guide, g.leader
               FROM projects p
               LEFT JOIN faculty f ON f.faculty_id = p.faculty
               LEFT JOIN `groups` g ON g.project = p.project_id AND p.selected = 1
               WHERE COALESCE(p.enable, 0) = ? ORDER BY p.project_id', [$enabled ? 1 : 0])->fetchAll();

page_header($enabled ? 'Projects' : 'Disabled projects');
?>
<div class="actions">
    <a class="button" href="<?= e(url('admin/p/insert_project.php')) ?>">Add project</a>
    <?php if ($enabled): ?>
        <a href="<?= e(url('admin/p/disabled_projects_list.php')) ?>">Show disabled projects</a>
    <?php else: ?>
        <a href="<?= e(url('admin/project.php')) ?>">Show open projects</a>
    <?php endif; ?>
</div>
<div class="card mt">
    <p class="muted"><?= count($projects) ?> projects</p>
    <?php if ($projects): ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Id</th><th>Project</th><th>Guide</th><th>Group</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($projects as $p): $id = (int) $p['project_id']; $taken = (int) $p['selected'] === 1; ?>
            <tr>
                <td><?= $id ?></td>
                <td><strong><?= e($p['definition']) ?></strong><br><span class="muted"><?= e($p['description']) ?></span></td>
                <td><?= e($p['guide'] ?? '') ?></td>
                <td><?= $taken ? 'Led by ' . (int) $p['leader'] : '<span class="muted">Free</span>' ?></td>
                <td class="actions">
                    <a href="<?= e(url('admin/p/update_project.php?id=' . $id)) ?>">Edit</a>
                    <?php if (!$taken): ?>
                        <?= $enabled
                            ? action_button('admin/p/disable_project_sql.php', ['id' => $id], 'Disable')
                            : action_button('admin/p/enable_project_sql.php', ['id' => $id], 'Enable') ?>
                        <?= action_button('admin/p/delete_project_sql.php', ['id' => $id], 'Delete',
                            "Delete project $id? It also leaves every group's list.", 'small danger') ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php endif; ?>
</div>
<?php
page_footer();
