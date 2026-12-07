<?php
/*
 * Edit a faculty account (admins only).
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/layout.php';
require dirname(__DIR__, 2) . '/includes/forms.php';
require dirname(__DIR__, 2) . '/includes/faculty_form.php';

require_admin();
$id = int_input($_GET['id'] ?? '');
$f = $id === null ? null : row('SELECT faculty_id, name, email, contact_no, admin, enable FROM faculty WHERE faculty_id = ?', [$id]);
if ($f === null) {
    flash('No account with that id.', 'error');
    redirect('admin/faculty.php');
}
$v = recalled_form($f);
$v['faculty_id'] = $f['faculty_id'];
page_header('Edit ' . $f['name']);
faculty_form('admin/f/update_faculty_sql.php', $v, false);
page_footer();
