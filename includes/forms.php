<?php
/*
 * Reading and checking the admin forms. Each reader returns [data, problems];
 * nothing is saved while problems is not empty.
 */

declare(strict_types=1);

function post_text(string $name): string
{
    $v = $_POST[$name] ?? '';
    return is_string($v) ? trim($v) : '';
}

function check_name(string $value, string $label, int $max, array &$problems): void
{
    if (!preg_match('/^[A-Za-z][A-Za-z .\'-]*$/', $value) || strlen($value) > $max) {
        $problems[] = "$label: letters only, up to $max.";
    }
}

function check_contact(string $email, int $emailMax, string $phone, int $phoneMax, array &$problems): void
{
    if ($email !== '' && (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > $emailMax)) {
        $problems[] = "Email doesn't look right (up to $emailMax characters).";
    }
    if ($phone !== '' && (!preg_match('/^\+?[0-9 -]+$/', $phone) || strlen($phone) > $phoneMax)) {
        $problems[] = "Phone: digits only, up to $phoneMax.";
    }
}

/** Birthdate as yyyy-mm-dd. Old rows hold dd/mm/yyyy, so both are read. */
function normal_date(string $value): ?string
{
    if (preg_match('#^(\d{4})-(\d{2})-(\d{2})$#', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return $value;
    }
    if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $value, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
        return "$m[3]-$m[2]-$m[1]";
    }
    return null;
}

/** The password an admin sets for a new account or a reset. */
function first_password_ok(): bool
{
    $p = $_POST['password'] ?? null;
    return is_string($p) && password_problem($p, $p) === null;
}

function student_from_post(bool $isNew): array
{
    $problems = [];
    $d = [
        'student_id' => int_input(post_text('student_id')),
        'first_name' => post_text('first_name'),
        'last_name' => post_text('last_name'),
        'birthdate' => normal_date(post_text('birthdate')),
        'cpi' => post_text('cpi'),
        'email' => post_text('email'),
        'contact_no' => post_text('contact_no'),
        'participate' => isset($_POST['participate']) ? 1 : 0,
    ];
    if ($d['student_id'] === null) {
        $problems[] = 'Student id: 1 to 6 digits.';
    }
    check_name($d['first_name'], 'First name', 15, $problems);
    check_name($d['last_name'], 'Last name', 15, $problems);
    if ($d['birthdate'] === null) {
        $problems[] = 'Pick a birthdate.';
    }
    if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', $d['cpi']) || (float) $d['cpi'] > 10) {
        $problems[] = 'CPI: a number from 0 to 10.';
    }
    check_contact($d['email'], 35, $d['contact_no'], 13, $problems);
    if ($isNew && !first_password_ok()) {
        $problems[] = 'First password: ' . PASSWORD_MIN . ' to ' . PASSWORD_MAX . ' characters.';
    }
    return [$d, $problems];
}

function project_from_post(): array
{
    $problems = [];
    $d = [
        'project_id' => int_input(post_text('project_id')),
        'definition' => post_text('definition'),
        'description' => post_text('description'),
        'enable' => isset($_POST['enable']) ? 1 : 0,
    ];
    if ($d['project_id'] === null) {
        $problems[] = 'Project id: 1 to 6 digits.';
    }
    if (strlen($d['definition']) < 2 || strlen($d['definition']) > 25) {
        $problems[] = 'Title: 2 to 25 characters.';
    }
    if (strlen($d['description']) > 50) {
        $problems[] = 'Description: up to 50 characters.';
    }
    return [$d, $problems];
}

function faculty_from_post(bool $isNew): array
{
    $problems = [];
    $d = [
        'faculty_id' => int_input(post_text('faculty_id')),
        'name' => post_text('name'),
        'email' => post_text('email'),
        'contact_no' => post_text('contact_no'),
        'admin' => isset($_POST['admin']) ? 1 : 0,
        'enable' => isset($_POST['enable']) ? 1 : 0,
    ];
    if ($d['faculty_id'] === null) {
        $problems[] = 'Faculty id: 1 to 6 digits.';
    }
    check_name($d['name'], 'Name', 25, $problems);
    if ($d['email'] === '') {
        $problems[] = 'Email is needed.';
    }
    check_contact($d['email'], 30, $d['contact_no'], 14, $problems);
    if ($isNew && !first_password_ok()) {
        $problems[] = 'First password: ' . PASSWORD_MIN . ' to ' . PASSWORD_MAX . ' characters.';
    }
    return [$d, $problems];
}

/** Keeps what was typed (never passwords) so a refused form isn't empty again. */
function remember_form(array $data): void
{
    $_SESSION['form'] = $data;
}

function recalled_form(array $defaults): array
{
    $values = $_SESSION['form'] ?? null;
    unset($_SESSION['form']);
    return is_array($values) ? array_merge($defaults, $values) : $defaults;
}

function flash_all(array $problems): void
{
    foreach ($problems as $p) {
        flash($p, 'error');
    }
}

/** Builds a labelled text input. */
function field(string $name, string $label, $value, array $attrs = []): string
{
    $html = '<label>' . e($label) . '<input name="' . e($name) . '" value="' . e((string) ($value ?? '')) . '"';
    $attrs += ['type' => 'text'];
    foreach ($attrs as $k => $v) {
        $html .= $v === true ? ' ' . e($k) : ' ' . e($k) . '="' . e((string) $v) . '"';
    }
    return $html . '></label>';
}

function checkbox(string $name, string $label, $checked): string
{
    return '<label class="check"><input type="checkbox" name="' . e($name) . '" value="1"'
        . ((int) $checked === 1 ? ' checked' : '') . '> ' . e($label) . '</label>';
}

/**
 * Why this change to a faculty account must not happen, or null when it's fine.
 * Admins can't lock themselves out, and there is always one enabled admin left.
 */
function faculty_change_problem(int $actorId, int $targetId, bool $staysAdmin, bool $staysEnabled, bool $deleting): ?string
{
    if ($actorId === $targetId && ($deleting || !$staysAdmin || !$staysEnabled)) {
        return 'You can\'t remove, disable or demote your own account. Ask another admin.';
    }
    $target = row('SELECT admin, enable FROM faculty WHERE faculty_id = ?', [$targetId]);
    $isActiveAdmin = $target !== null && (int) $target['admin'] === 1 && (int) $target['enable'] === 1;
    if ($isActiveAdmin && ($deleting || !$staysAdmin || !$staysEnabled)) {
        $others = (int) row('SELECT COUNT(*) AS n FROM faculty WHERE admin = 1 AND enable = 1 AND faculty_id <> ?', [$targetId])['n'];
        if ($others === 0) {
            return 'This is the last admin, so it has to stay.';
        }
    }
    return null;
}
