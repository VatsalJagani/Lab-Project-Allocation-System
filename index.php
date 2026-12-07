<?php
/*
 * Project Allocation System
 * c3 Batch sem-4 (2015-16): Hiren Italiya, Vatsal Jagani, Mohit Jain, Akshit Jariwala
 *
 * Student sign-in and the current notice.
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/signin.php';

skip_sign_in_when_signed_in();
$error = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? handle_sign_in('student') : '';
$process = process_row();

page_header('Student sign-in');
?>
<?php if (trim((string) $process['news']) !== ''): ?>
    <div class="card news"><p class="muted">Notice</p><p><?= e($process['news']) ?></p></div>
<?php endif; ?>
<p class="muted">Now: <?= e(STAGES[(int) $process['process']] ?? 'Not started') ?></p>
<?php sign_in_form('student', $error); ?>
<p class="muted">Forgot your password? Ask your faculty admin to reset it.
    Faculty: <a href="<?= e(url('admin/admin_login.php')) ?>">sign in here</a>.</p>
<?php
page_footer();
