<?php
/*
 * Saves a new project.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/forms.php';

$me = require_faculty();
require_post();
[$d, $problems] = project_from_post();
if (!$problems && row('SELECT 1 AS ok FROM projects WHERE project_id = ?', [$d['project_id']]) !== null) {
    $problems[] = "A project with id {$d['project_id']} already exists.";
}
if ($problems) {
    flash_all($problems);
    remember_form(array_merge($d, ['project_id' => post_text('project_id')]));
    redirect('admin/p/insert_project.php');
}
q('INSERT INTO projects (project_id, faculty, definition, description, enable, selected) VALUES (?, ?, ?, ?, ?, 0)',
    [$d['project_id'], (int) $me['faculty_id'], $d['definition'], $d['description'], $d['enable']]);
flash("Added \"{$d['definition']}\".");
redirect('admin/project.php');
