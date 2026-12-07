<?php
/*
 * Sign-in for students and faculty. One code path for both, so the
 * protections (picture code first, generic errors, throttling, password
 * upgrade, fresh session) can't drift apart.
 */

declare(strict_types=1);

/**
 * Handles a POSTed sign-in. Returns an error message to show, or redirects
 * away on success and never returns.
 */
function handle_sign_in(string $role): string
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        return 'That form expired. Please try again.';
    }
    $id = int_input($_POST['id'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($id === null || !is_string($password) || $password === '' || strlen($password) > 200) {
        return 'Enter your id and password.';
    }

    $key = $role . ':' . $id;
    // The picture code is checked before the password, so guessing passwords
    // without it tells an attacker nothing.
    if (needs_captcha($key) && !captcha_ok($_POST['code'] ?? '')) {
        $_SESSION['try'] = 1;
        return 'Enter the code from the picture.';
    }

    if ($role === 'student') {
        $user = row('SELECT student_id AS id, first_name AS name, password FROM students
                     WHERE student_id = ? AND participate = 1', [$id]);
        $table = 'students';
    } else {
        $user = row('SELECT faculty_id AS id, name, password, admin FROM faculty
                     WHERE faculty_id = ? AND enable = 1', [$id]);
        $table = 'faculty';
    }

    if ($user === null || !check_password($password, $user['password'])) {
        record_failure($key);
        $_SESSION['try'] = 1;
        return 'That id and password don\'t match.';
    }

    if ($role === 'student' && stage() === STAGE_FINISHED) {
        return 'Project allocation is closed for this term.';
    }

    clear_failures($key);
    // Old databases keep plain-text passwords; this stores a hash the first
    // time one is used (true for plain text too). Skipped until the upgrade.
    if (password_needs_rehash((string) $user['password'], PASSWORD_DEFAULT)) {
        save_password($table, $id, $password);
    }

    new_session_id();
    unset($_SESSION['try'], $_SESSION['code']);
    if ($role === 'student') {
        $_SESSION['student_id'] = $id;
        $_SESSION['student_name'] = $user['name'];
        redirect('student/index.php');
    }
    $_SESSION['faculty'] = $id;
    $_SESSION['faculty_name'] = $user['name'];
    if ((int) $user['admin'] === 1) {
        $_SESSION['admin'] = $id;
    }
    redirect('admin/index.php');
}

/** Already signed in? Go home instead of seeing the sign-in page. */
function skip_sign_in_when_signed_in(): void
{
    if (isset($_SESSION['faculty'])) {
        redirect('admin/index.php');
    }
    if (isset($_SESSION['student_id'])) {
        redirect('student/index.php');
    }
}

function sign_in_form(string $role, string $error): void
{
    $label = $role === 'student' ? 'Student id' : 'Faculty id';
    ?>
    <div class="card">
        <?php if ($error !== ''): ?><p class="flash error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <form method="post" class="stack" autocomplete="on">
            <?= csrf_field() ?>
            <label><?= e($label) ?>
                <input type="text" name="id" inputmode="numeric" pattern="\d{1,6}" maxlength="6"
                       autocomplete="username" required value="<?= e(is_string($_POST['id'] ?? null) ? $_POST['id'] : '') ?>">
            </label>
            <label>Password
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <?php if (!empty($_SESSION['try'])): ?>
            <label>Code from the picture
                <span class="captcha">
                    <img src="<?= e(url('change_pass/captchafont.php')) ?>?<?= e((string) random_int(1, PHP_INT_MAX)) ?>"
                         alt="Picture code" width="100" height="30">
                    <input type="text" name="code" autocomplete="off" maxlength="5" required>
                </span>
            </label>
            <?php endif; ?>
            <button>Sign in</button>
        </form>
    </div>
    <?php
}
