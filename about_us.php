<?php
/*
 * About the project.
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

page_header('About');
?>
<div class="card">
    <p>Project Allocation lets students form groups, rank the projects they want,
        and get a project in up to three rounds. Groups with a higher average CPI choose first.</p>
    <p class="muted">Built as a PHP course project, c3 batch, semester 4, 2015-16.</p>
    <p>Hiren Italiya · Vatsal Jagani · Mohit Jain · Akshit Jariwala</p>
</div>
<?php
page_footer();
