<?php
/*
 * Faculty accounts (admins only). Disabled ones with ?enabled=0.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/layout.php';

$me = require_admin();
$enabled = ($_GET['enabled'] ?? '1') !== '0';
$people = q('SELECT f.faculty_id, f.name, f.email, f.contact_no, f.admin,
                    (SELECT COUNT(*) FROM projects p WHERE p.faculty = f.faculty_id) AS projects
             FROM faculty f WHERE COALESCE(f.enable, 0) = ? ORDER BY f.name', [$enabled ? 1 : 0])->fetchAll();

page_header($enabled ? 'Faculty' : 'Disabled faculty');
?>
<div class="actions">
    <a class="button" href="<?= e(url('admin/f/insert_faculty.php')) ?>">Add faculty</a>
    <?php if ($enabled): ?>
        <a href="<?= e(url('admin/f/disabled_faculties.php')) ?>">Show disabled accounts</a>
    <?php else: ?>
        <a href="<?= e(url('admin/faculty.php')) ?>">Show active accounts</a>
    <?php endif; ?>
</div>
<div class="card mt">
    <p class="muted"><?= count($people) ?> accounts</p>
    <?php if ($people): ?>
    <div class="table-wrap"><table>
        <thead><tr><th>Id</th><th>Name</th><th>Role</th><th>Projects</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($people as $f): $id = (int) $f['faculty_id']; ?>
            <tr>
                <td><?= $id ?></td>
                <td><?= e($f['name']) ?><br><span class="muted"><?= e($f['email']) ?></span></td>
                <td><?= (int) $f['admin'] === 1 ? 'Admin' : 'Faculty' ?></td>
                <td><?= (int) $f['projects'] ?></td>
                <td class="actions">
                    <a href="<?= e(url('admin/f/update_faculty.php?id=' . $id)) ?>">Edit</a>
                    <a href="<?= e(url('admin/f/change_faculty_password.php?id=' . $id)) ?>">Password</a>
                    <?php if ($id !== (int) $me['faculty_id']): ?>
                        <?= action_button('admin/f/delete_faculty_sql.php', ['id' => $id], 'Delete',
                            "Delete {$f['name']}'s account?", 'small danger') ?>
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
