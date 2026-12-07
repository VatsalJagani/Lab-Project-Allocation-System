<?php
/*
 * Add a faculty account (admins only).
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/layout.php';
require dirname(__DIR__, 2) . '/includes/forms.php';
require dirname(__DIR__, 2) . '/includes/faculty_form.php';

require_admin();
page_header('Add faculty');
faculty_form('admin/f/insert_faculty_sql.php',
    recalled_form(['faculty_id' => '', 'name' => '', 'email' => '', 'contact_no' => '', 'admin' => 0, 'enable' => 1]), true);
page_footer();
