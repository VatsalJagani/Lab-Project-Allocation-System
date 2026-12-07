<?php
/*
 * Add a project. The faculty member who adds it is its guide.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/layout.php';
require dirname(__DIR__, 2) . '/includes/forms.php';
require dirname(__DIR__, 2) . '/includes/project_form.php';

require_faculty();
page_header('Add project');
project_form('admin/p/insert_project_sql.php',
    recalled_form(['project_id' => '', 'definition' => '', 'description' => '', 'enable' => 1]), true);
page_footer();
