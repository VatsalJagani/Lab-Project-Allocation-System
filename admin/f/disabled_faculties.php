<?php
/*
 * Kept for old links: the faculty list filtered to disabled accounts.
 */

declare(strict_types=1);

$_GET['enabled'] = '0';
require dirname(__DIR__) . '/faculty.php';
