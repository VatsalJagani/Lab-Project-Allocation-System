<?php
/*
 * Set a new password for a student who forgot theirs.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/layout.php';
require dirname(__DIR__, 2) . '/includes/forms.php';

require_faculty();
$id = int_input($_GET['id'] ?? '');
$s = $id === null ? null : row('SELECT student_id, first_name, last_name FROM students WHERE student_id = ?', [$id]);
if ($s === null) {
    flash('No student with that id.', 'error');
    redirect('admin/student.php');
}

page_header('New password for ' . $s['first_name'] . ' ' . $s['last_name']);
?>
<div class="card">
    <form method="post" action="<?= e(url('admin/s/change_student_password_sql.php')) ?>" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $s['student_id'] ?>">
        <?= field('password', 'New password', '', ['type' => 'password', 'minlength' => PASSWORD_MIN,
            'maxlength' => PASSWORD_MAX, 'autocomplete' => 'new-password', 'required' => true]) ?>
        <p class="muted">Tell the student in person, and ask them to change it after signing in.</p>
        <div class="actions"><button>Set password</button> <a href="<?= e(url('admin/student.php')) ?>">Cancel</a></div>
    </form>
</div>
<?php
page_footer();
