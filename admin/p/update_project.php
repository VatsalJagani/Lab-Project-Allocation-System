<?php
/*
 * Edit a project.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/layout.php';
require dirname(__DIR__, 2) . '/includes/forms.php';
require dirname(__DIR__, 2) . '/includes/project_form.php';

require_faculty();
$id = int_input($_GET['id'] ?? '');
$p = $id === null ? null : row('SELECT * FROM projects WHERE project_id = ?', [$id]);
if ($p === null) {
    flash('No project with that id.', 'error');
    redirect('admin/project.php');
}
$v = recalled_form($p);
$v['project_id'] = $p['project_id'];
page_header('Edit project');
if ((int) $p['selected'] === 1) {
    echo '<p class="muted">A group has this project, so it stays open.</p>';
}
project_form('admin/p/update_project_sql.php', $v, false);
page_footer();
