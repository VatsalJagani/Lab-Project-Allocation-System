<?php
/*
 * Sign out. Only a POST with the form token signs out, so another site
 * can't sign people out with a link or an image.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

$home = isset($_SESSION['faculty']) ? 'admin/admin_login.php' : 'index.php';
require_post();
$_SESSION = [];
session_regenerate_id(true);
flash('You are signed out.');
redirect($home);
