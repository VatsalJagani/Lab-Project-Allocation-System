<?php
/*
 * Password help. Resetting with only an id and an email (both easy to find)
 * let anyone take over an account, so resets now go through an admin.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/layout.php';

page_header('Forgot your password?');
?>
<div class="card">
    <p>Ask your faculty admin to set a new password for you. They can do it from the Students or Faculty page.</p>
    <p class="muted">Then sign in and change it to one only you know.</p>
    <p><a href="<?= e(url('index.php')) ?>">Back to sign-in</a></p>
</div>
<?php
page_footer();
