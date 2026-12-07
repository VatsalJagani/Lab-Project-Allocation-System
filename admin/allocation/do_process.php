<?php
/*
 * Moves the allocation one step on, or saves the notice (admins only).
 * Moving into an "allocated" stage runs that round; moving to "Finished"
 * clears the term.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/allocation.php';

require_admin();
require_post();
$back = 'admin/allocation/allocation_process.php';

if (($_POST['action'] ?? '') === 'news') {
    $news = is_string($_POST['news'] ?? null) ? trim($_POST['news']) : '';
    if (strlen($news) > 200) {
        flash('Keep the notice under 200 characters.', 'error');
        redirect($back);
    }
    q('UPDATE allocation_process SET news = ? WHERE id = 1', [$news]);
    flash('Notice saved.');
    redirect($back);
}

$stage = stage();
// The page sends the stage it showed, so a double click or a stale tab can't skip a round.
if (int_input($_POST['from'] ?? '') !== $stage) {
    flash('The stage changed in the meantime. Check it and try again.', 'error');
    redirect($back);
}
$next = $stage === STAGE_FINISHED ? STAGE_GROUPS : $stage + 1;
if ($next === STAGE_FINISHED && empty($_POST['confirm_finish'])) {
    flash('Tick the box to confirm ending the term.', 'error');
    redirect($back);
}

// Claim the step first: a second click finds the stage already moved and stops.
if (q('UPDATE allocation_process SET process = ? WHERE id = 1 AND process = ?', [$next, $stage])->rowCount() !== 1) {
    flash('The stage changed in the meantime. Check it and try again.', 'error');
    redirect($back);
}
try {
    if (in_array($next, ALLOCATION_STAGES, true)) {
        $given = allocate();
        $message = "Round done: $given group(s) got a project.";
    } elseif ($next === STAGE_FINISHED) {
        flush_all();
        $message = 'Term finished and cleared.';
    } else {
        $message = 'Moved to ' . STAGES[$next] . '.';
    }
} catch (Throwable $e) {
    q('UPDATE allocation_process SET process = ? WHERE id = 1', [$stage]);
    throw $e;
}
flash($message);
redirect($back);
