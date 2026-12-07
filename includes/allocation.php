<?php
/*
 * Groups, preference lists and the allocation itself.
 *
 * groups.leader       the leader's student id (one row per group)
 * groups.mem1..mem3   member ids, 0 when the slot is empty
 * groups.project      allocated project id, 0 until allocated
 * students.leader     the leader of the student's group, 0 when not in one
 * p_<leader>          the group's ranked project list (no = rank, 1 is first)
 *
 * MySQL commits on CREATE and DROP TABLE, so those run outside transactions.
 */

declare(strict_types=1);

const MAX_MEMBERS = 3; // besides the leader

function group_row(int $leader): ?array
{
    return $leader > 0 ? row('SELECT * FROM `groups` WHERE leader = ?', [$leader]) : null;
}

/** Leader first, then members. */
function group_member_ids(array $group): array
{
    $ids = [(int) $group['leader']];
    foreach (['mem1', 'mem2', 'mem3'] as $slot) {
        if ((int) $group[$slot] > 0) {
            $ids[] = (int) $group[$slot];
        }
    }
    return $ids;
}

function students_by_id(array $ids): array
{
    if (!$ids) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $out = [];
    foreach (q("SELECT * FROM students WHERE student_id IN ($marks)", array_values($ids))->fetchAll() as $s) {
        $out[(int) $s['student_id']] = $s;
    }
    return $out;
}

function recompute_average(int $leader): void
{
    $group = group_row($leader);
    if ($group === null) {
        return;
    }
    $ids = group_member_ids($group);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $avg = row("SELECT AVG(cpi) AS a FROM students WHERE student_id IN ($marks)", $ids)['a'] ?? 0;
    q('UPDATE `groups` SET average = ? WHERE leader = ?', [round((float) $avg, 2), $leader]);
}

/**
 * Creates or updates the group led by $leader with the given member ids.
 * Returns a list of problems; an empty list means it was saved.
 */
function save_group(int $leader, array $wanted): array
{
    $problems = [];
    $members = [];
    foreach ($wanted as $raw) {
        $raw = is_string($raw) ? trim($raw) : '';
        if ($raw === '' || $raw === '0') {
            continue;
        }
        $id = int_input($raw);
        if ($id === null) {
            $problems[] = "\"$raw\" isn't a student id.";
        } elseif ($id === $leader) {
            $problems[] = 'You are already the leader, so leave yourself out of the members.';
        } elseif (in_array($id, $members, true)) {
            $problems[] = "Student $id is listed twice.";
        } else {
            $members[] = $id;
        }
    }
    if (count($members) > MAX_MEMBERS) {
        $problems[] = 'A group has at most ' . (MAX_MEMBERS + 1) . ' students, you included.';
    }
    $found = students_by_id($members);
    foreach ($members as $id) {
        $s = $found[$id] ?? null;
        if ($s === null || (int) $s['participate'] !== 1) {
            $problems[] = "Student $id isn't taking part this term.";
        } elseif (!in_array((int) $s['leader'], [0, $leader], true)) {
            $problems[] = "Student $id is already in another group.";
        }
    }
    if ($problems) {
        return $problems;
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Lock the students involved so two leaders can't take the same member at once.
        $all = array_merge([$leader], $members);
        $marks = implode(',', array_fill(0, count($all), '?'));
        $locked = q("SELECT student_id, leader FROM students WHERE student_id IN ($marks) FOR UPDATE", $all)->fetchAll();
        foreach ($locked as $s) {
            if ((int) $s['student_id'] === $leader && !in_array((int) $s['leader'], [0, $leader], true)) {
                $pdo->rollBack();
                return ['You are already in another group, so you can\'t lead one.'];
            }
            if ((int) $s['student_id'] !== $leader && !in_array((int) $s['leader'], [0, $leader], true)) {
                $pdo->rollBack();
                return ["Student {$s['student_id']} just joined another group."];
            }
        }
        $slots = array_pad($members, MAX_MEMBERS, 0);
        if (group_row($leader) === null) {
            q('INSERT INTO `groups` (leader, mem1, mem2, mem3, average, project) VALUES (?, ?, ?, ?, 0, 0)',
                [$leader, $slots[0], $slots[1], $slots[2]]);
        } else {
            q('UPDATE `groups` SET mem1 = ?, mem2 = ?, mem3 = ? WHERE leader = ?',
                [$slots[0], $slots[1], $slots[2], $leader]);
        }
        // Anyone dropped from the group is free again.
        $keep = implode(',', array_fill(0, count($all), '?'));
        q("UPDATE students SET leader = 0 WHERE leader = ? AND student_id NOT IN ($keep)", array_merge([$leader], $all));
        q("UPDATE students SET leader = ? WHERE student_id IN ($keep)", array_merge([$leader], $all));
        recompute_average($leader);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    ensure_pref_table($leader);
    return [];
}

/** Breaks up a group: members are free, its project goes back to the pool, its list is dropped. */
function disband_group(int $leader): void
{
    $group = group_row($leader);
    if ($group === null) {
        q('UPDATE students SET leader = 0 WHERE leader = ?', [$leader]);
        db()->exec('DROP TABLE IF EXISTS ' . pref_table($leader));
        return;
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        q('UPDATE students SET leader = 0, allocated = 0 WHERE leader = ?', [$leader]);
        if ((int) $group['project'] > 0) {
            q('UPDATE projects SET selected = 0 WHERE project_id = ?', [(int) $group['project']]);
        }
        q('DELETE FROM `groups` WHERE leader = ?', [$leader]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    $pdo->exec('DROP TABLE IF EXISTS ' . pref_table($leader));
}

/**
 * Takes a student out of any group before they are deleted or stop taking part.
 * A leader's group is broken up; a member just leaves theirs.
 */
function leave_groups(int $studentId): void
{
    if (group_row($studentId) !== null) {
        disband_group($studentId);
        return;
    }
    $s = row('SELECT leader FROM students WHERE student_id = ?', [$studentId]);
    $leader = $s ? (int) $s['leader'] : 0;
    if ($leader > 0 && $leader !== $studentId) {
        foreach (['mem1', 'mem2', 'mem3'] as $slot) {
            q("UPDATE `groups` SET `$slot` = 0 WHERE leader = ? AND `$slot` = ?", [$leader, $studentId]);
        }
        q('UPDATE students SET leader = 0, allocated = 0 WHERE student_id = ?', [$studentId]);
        recompute_average($leader);
    }
}

/** Creates a group's ranked list table when it doesn't exist yet. */
function ensure_pref_table(int $leader): void
{
    db()->exec('CREATE TABLE IF NOT EXISTS ' . pref_table($leader)
        . ' (no INT(5) UNSIGNED NOT NULL UNIQUE, project_id INT(6) UNSIGNED NOT NULL UNIQUE)');
}

/** Every group leader, for loops over the preference tables. */
function all_leaders(): array
{
    return array_map('intval', q('SELECT leader FROM `groups`')->fetchAll(PDO::FETCH_COLUMN));
}

/** Sets ranks back to 1, 2, 3… in their current order. */
function renumber(int $leader): void
{
    $t = pref_table($leader);
    $rows = q("SELECT no FROM $t ORDER BY no")->fetchAll(PDO::FETCH_COLUMN);
    $n = 1;
    foreach ($rows as $no) {
        if ((int) $no !== $n) {
            q("UPDATE $t SET no = ? WHERE no = ?", [$n, (int) $no]); // always moves down, so no clash
        }
        $n++;
    }
}

/** Removes a project from every group's list (it was deleted, disabled or taken). */
function drop_from_all_lists(int $projectId): void
{
    foreach (q('SELECT leader FROM `groups` WHERE project = 0')->fetchAll(PDO::FETCH_COLUMN) as $leader) {
        $leader = (int) $leader;
        ensure_pref_table($leader);
        if (q('DELETE FROM ' . pref_table($leader) . ' WHERE project_id = ?', [$projectId])->rowCount() > 0) {
            renumber($leader);
        }
    }
}

/**
 * One allocation round. Groups go in order of average CPI (highest first, then
 * lower leader id), and each gets the first project on its list that is
 * enabled and still free. Taken projects then leave everyone else's list.
 * Returns how many groups got a project.
 */
function allocate(): int
{
    $pdo = db();
    $given = 0;
    // Every waiting group needs a list table, even an empty one (CREATE commits, so do it first).
    foreach (q('SELECT leader FROM `groups` WHERE project = 0')->fetchAll(PDO::FETCH_COLUMN) as $leader) {
        ensure_pref_table((int) $leader);
    }
    $pdo->beginTransaction();
    try {
        $groups = q('SELECT * FROM `groups` WHERE project = 0 ORDER BY average DESC, leader ASC FOR UPDATE')->fetchAll();
        foreach ($groups as $g) {
            $leader = (int) $g['leader'];
            $pick = row(
                'SELECT p.project_id FROM ' . pref_table($leader) . ' AS l
                 JOIN projects AS p ON p.project_id = l.project_id
                 WHERE p.enable = 1 AND p.selected = 0
                 ORDER BY l.no LIMIT 1 FOR UPDATE'
            );
            if ($pick === null) {
                continue;
            }
            $project = (int) $pick['project_id'];
            q('UPDATE projects SET selected = 1 WHERE project_id = ?', [$project]);
            q('UPDATE `groups` SET project = ? WHERE leader = ?', [$project, $leader]);
            $ids = group_member_ids($g);
            $marks = implode(',', array_fill(0, count($ids), '?'));
            q("UPDATE students SET allocated = 1 WHERE student_id IN ($marks)", $ids);
            $given++;
        }
        // Clean the lists of groups still waiting, ready for the next round.
        $taken = array_map('intval', q('SELECT project_id FROM projects WHERE selected = 1')->fetchAll(PDO::FETCH_COLUMN));
        foreach (q('SELECT leader FROM `groups` WHERE project = 0')->fetchAll(PDO::FETCH_COLUMN) as $leader) {
            if ($taken) {
                $marks = implode(',', array_fill(0, count($taken), '?'));
                q('DELETE FROM ' . pref_table((int) $leader) . " WHERE project_id IN ($marks)", $taken);
            }
            renumber((int) $leader);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $given;
}

/** End of term: clear groups, lists and allocations so next term starts clean. */
function flush_all(): void
{
    $leaders = all_leaders();
    $pdo = db();
    $pdo->beginTransaction();
    try {
        q('DELETE FROM `groups`');
        q('UPDATE projects SET selected = 0');
        q('UPDATE students SET participate = 0, leader = 0, allocated = 0');
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    foreach ($leaders as $leader) {
        $pdo->exec('DROP TABLE IF EXISTS ' . pref_table($leader));
    }
}

// ── Ranking projects (students, during a selection round) ───────────────────

/**
 * The signed-in student's group leader, when they may rank projects now.
 * Otherwise redirects home with the reason.
 */
function require_ranking_leader(): int
{
    $me = require_student();
    $leader = (int) $me['leader'];
    $reason = null;
    if (!in_array(stage(), SELECTION_STAGES, true)) {
        $reason = 'Choosing projects opens in the next round.';
    } elseif ((int) $me['allocated'] === 1) {
        $reason = 'Your group already has a project.';
    } elseif ($leader === 0 || group_row($leader) === null) {
        $reason = 'Join a group before choosing projects.';
    }
    if ($reason !== null) {
        flash($reason, 'error');
        redirect('student/index.php');
    }
    ensure_pref_table($leader);
    return $leader;
}

/** The group's list, best first, with project details. */
function ranking(int $leader): array
{
    return q('SELECT l.no, p.project_id, p.definition, p.description, f.name AS guide
              FROM ' . pref_table($leader) . ' AS l
              JOIN projects AS p ON p.project_id = l.project_id
              LEFT JOIN faculty AS f ON f.faculty_id = p.faculty
              WHERE p.enable = 1 AND p.selected = 0
              ORDER BY l.no')->fetchAll();
}

/** Open projects the group hasn't ranked yet. */
function unranked_projects(int $leader): array
{
    return q('SELECT p.project_id, p.definition, p.description, f.name AS guide
              FROM projects AS p
              LEFT JOIN faculty AS f ON f.faculty_id = p.faculty
              WHERE p.enable = 1 AND p.selected = 0
                AND p.project_id NOT IN (SELECT project_id FROM ' . pref_table($leader) . ')
              ORDER BY p.definition, p.project_id')->fetchAll();
}

function add_to_ranking(int $leader, int $projectId): string
{
    $open = row('SELECT 1 AS ok FROM projects WHERE project_id = ? AND enable = 1 AND selected = 0', [$projectId]);
    if ($open === null) {
        return 'That project isn\'t open.';
    }
    $t = pref_table($leader);
    if (row("SELECT 1 AS ok FROM $t WHERE project_id = ?", [$projectId]) !== null) {
        return 'That project is already on your list.';
    }
    $next = (int) (row("SELECT COALESCE(MAX(no), 0) + 1 AS n FROM $t")['n']);
    q("INSERT INTO $t (no, project_id) VALUES (?, ?)", [$next, $projectId]);
    return '';
}

function remove_from_ranking(int $leader, int $projectId): void
{
    $t = pref_table($leader);
    $r = row("SELECT no FROM $t WHERE project_id = ?", [$projectId]);
    if ($r !== null) {
        q("DELETE FROM $t WHERE project_id = ?", [$projectId]);
        renumber($leader);
    }
}

/** Swaps a project with its neighbour; $step is -1 (up) or +1 (down). */
function move_in_ranking(int $leader, int $projectId, int $step): void
{
    $t = pref_table($leader);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $here = row("SELECT no FROM $t WHERE project_id = ? FOR UPDATE", [$projectId]);
        $there = $here === null ? null : row(
            $step < 0 ? "SELECT no, project_id FROM $t WHERE no < ? ORDER BY no DESC LIMIT 1 FOR UPDATE"
                      : "SELECT no, project_id FROM $t WHERE no > ? ORDER BY no ASC LIMIT 1 FOR UPDATE",
            [(int) $here['no']]
        );
        if ($here !== null && $there !== null) {
            // `no` is unique, so park one row on a free number while swapping.
            $spare = (int) row("SELECT MAX(no) + 1 AS n FROM $t")['n'];
            q("UPDATE $t SET no = ? WHERE project_id = ?", [$spare, $projectId]);
            q("UPDATE $t SET no = ? WHERE project_id = ?", [(int) $here['no'], (int) $there['project_id']]);
            q("UPDATE $t SET no = ? WHERE project_id = ?", [(int) $there['no'], $projectId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
