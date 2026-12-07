<?php
/*
 * Faculty and admin sign-in.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';
require dirname(__DIR__) . '/includes/layout.php';
require dirname(__DIR__) . '/includes/signin.php';

skip_sign_in_when_signed_in();
$error = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? handle_sign_in('faculty') : '';

page_header('Faculty sign-in');
sign_in_form('faculty', $error);
?>
<p class="muted">Student? <a href="<?= e(url('index.php')) ?>">Sign in here</a>.</p>
<?php
page_footer();
