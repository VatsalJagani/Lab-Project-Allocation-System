<?php
/*
 * Page frame: header with navigation, flash messages and footer.
 * Pages call page_header() and page_footer() around their own content.
 */

declare(strict_types=1);

/** Navigation for whoever is signed in. */
function nav_links(): array
{
    if (isset($_SESSION['faculty'])) {
        $links = [
            'admin/index.php' => 'Home',
            'admin/student.php' => 'Students',
            'admin/project.php' => 'Projects',
        ];
        if (isset($_SESSION['admin'])) {
            $links['admin/faculty.php'] = 'Faculty';
            $links['admin/allocation/allocation_process.php'] = 'Allocation';
        }
        $links['change_pass/change_password.php'] = 'Password';
        return $links;
    }
    if (isset($_SESSION['student_id'])) {
        return [
            'student/index.php' => 'Home',
            'change_pass/change_password.php' => 'Password',
        ];
    }
    return [];
}

function signed_in_label(): string
{
    if (isset($_SESSION['faculty'])) {
        $role = isset($_SESSION['admin']) ? 'Admin' : 'Faculty';
        return $role . ' · ' . ($_SESSION['faculty_name'] ?? '');
    }
    if (isset($_SESSION['student_id'])) {
        return 'Student · ' . ($_SESSION['student_name'] ?? '');
    }
    return '';
}

function logout_form(): string
{
    if (isset($_SESSION['faculty'])) {
        $action = url('admin/admin_logout.php');
    } elseif (isset($_SESSION['student_id'])) {
        $action = url('student/student_logout.php');
    } else {
        return '';
    }
    return '<form method="post" action="' . e($action) . '" class="inline">'
        . csrf_field() . '<button class="link">Sign out</button></form>';
}

function page_header(string $title): void
{
    $current = ltrim(substr(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), strlen(base_path())), '/');
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= e($title) ?> · <?= e(APP_NAME) ?></title>
    <link rel="icon" href="<?= e(url('favicon.ico')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/app.css')) ?>">
    <script src="<?= e(url('assets/app.js')) ?>" defer></script>
</head>
<body>
<header class="top">
    <a class="brand" href="<?= e(url(nav_links() ? array_key_first(nav_links()) : 'index.php')) ?>"><?= e(APP_NAME) ?></a>
    <?php if (nav_links()): ?>
    <nav>
        <?php foreach (nav_links() as $path => $label): ?>
            <a href="<?= e(url($path)) ?>"<?= $current === $path ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="who"><span><?= e(signed_in_label()) ?></span><?= logout_form() ?></div>
    <?php endif; ?>
</header>
<main>
    <h1><?= e($title) ?></h1>
    <?php foreach (take_flashes() as $f): ?>
        <p class="flash <?= $f['kind'] === 'error' ? 'error' : 'ok' ?>" role="status"><?= e($f['text']) ?></p>
    <?php endforeach;
}

function page_footer(): void
{
    ?>
</main>
<footer class="bottom"><a href="<?= e(url('about_us.php')) ?>">About</a></footer>
</body>
</html>
    <?php
}

/** A small form with one button that posts to $path. Used for every change. */
function action_button(string $path, array $fields, string $label, string $confirm = '', string $class = ''): string
{
    $html = '<form method="post" action="' . e(url($path)) . '" class="inline"'
        . ($confirm !== '' ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field();
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
    }
    return $html . '<button class="' . e($class !== '' ? $class : 'small') . '">' . e($label) . '</button></form>';
}
