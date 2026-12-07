<?php
/*
 * Set a new password for a faculty account (admins only).
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/layout.php';
require dirname(__DIR__, 2) . '/includes/forms.php';

require_admin();
$id = int_input($_GET['id'] ?? '');
$f = $id === null ? null : row('SELECT faculty_id, name FROM faculty WHERE faculty_id = ?', [$id]);
if ($f === null) {
    flash('No account with that id.', 'error');
    redirect('admin/faculty.php');
}

page_header('New password for ' . $f['name']);
?>
<div class="card">
    <form method="post" action="<?= e(url('admin/f/change_faculty_password_sql.php')) ?>" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $f['faculty_id'] ?>">
        <?= field('password', 'New password', '', ['type' => 'password', 'minlength' => PASSWORD_MIN,
            'maxlength' => PASSWORD_MAX, 'autocomplete' => 'new-password', 'required' => true]) ?>
        <div class="actions"><button>Set password</button> <a href="<?= e(url('admin/faculty.php')) ?>">Cancel</a></div>
    </form>
</div>
<?php
page_footer();
