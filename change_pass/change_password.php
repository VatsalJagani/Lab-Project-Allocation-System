<?php
/*
 * Change your own password (students and faculty).
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/layout.php';

isset($_SESSION['faculty']) ? require_faculty() : require_student();

page_header('Change password');
?>
<div class="card">
    <form method="post" action="<?= e(url('change_pass/change_password_sql.php')) ?>" class="stack">
        <?= csrf_field() ?>
        <label>Current password
            <input type="password" name="old_pass" autocomplete="current-password" required>
        </label>
        <label>New password <span class="hint"><?= PASSWORD_MIN ?> to <?= PASSWORD_MAX ?> characters</span>
            <input type="password" name="new_pass" autocomplete="new-password"
                   minlength="<?= PASSWORD_MIN ?>" maxlength="<?= PASSWORD_MAX ?>" required>
        </label>
        <label>New password again
            <input type="password" name="re_pass" autocomplete="new-password"
                   minlength="<?= PASSWORD_MIN ?>" maxlength="<?= PASSWORD_MAX ?>" required>
        </label>
        <div class="actions"><button>Change password</button></div>
    </form>
</div>
<?php
page_footer();
