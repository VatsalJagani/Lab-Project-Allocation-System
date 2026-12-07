"""Groups, ranking projects, allocation rounds and the end of term."""

from conftest import STUDENT_PW, set_stage

HOME = "student/index.php"


def make_group(b, *members):
    fields = {f"mem{i + 1}": str(m) for i, m in enumerate(members)}
    return b.form("student/group/make_group_sql.php", dict(fields, action="save"), page=HOME)


def ranking(db, leader):
    return [r["project_id"] for r in db.query(f"SELECT project_id FROM p_{int(leader)} ORDER BY no")]


def rank(b, *projects):
    for p in projects:
        b.form("student/project_selection/add_project.php", {"project_id": str(p)}, page=HOME)


def next_stage(admin, db, confirm=False):
    stage = db.one("SELECT process FROM allocation_process")["process"]
    data = {"from": str(stage)}
    if confirm:
        data["confirm_finish"] = "1"
    return admin.form("admin/allocation/do_process.php", data)


def test_make_a_group(browser, db):
    b = browser().student(1234)
    r = make_group(b, 1122, 1478)
    assert "Group created." in r.text
    g = db.one("SELECT * FROM `groups` WHERE leader = 1234")
    assert (g["mem1"], g["mem2"], g["mem3"]) == (1122, 1478, 0)
    assert round(g["average"], 2) == round((8.9 + 8.5 + 8.5) / 3, 2)
    leaders = {r["student_id"]: r["leader"] for r in db.query("SELECT student_id, leader FROM students")}
    assert leaders[1234] == leaders[1122] == leaders[1478] == 1234 and leaders[4563] == 0
    assert "p_1234" in db.tables()


def test_group_rules(browser, db):
    b = browser().student(1234)
    assert "isn&#039;t taking part" in make_group(b, 7561).text          # not participating
    assert "isn&#039;t a student id" in make_group(b, "12ab").text
    assert "listed twice" in make_group(b, 1122, 1122).text
    assert "leave yourself out" in make_group(b, 1234).text
    # Only three member boxes exist; anything more in the request is ignored.
    b.form("student/group/make_group_sql.php", {
        "action": "save", "mem1": "1122", "mem2": "1478", "mem3": "4563", "mem4": "5678"}, page=HOME)
    assert db.one("SELECT leader FROM students WHERE student_id = 5678")["leader"] == 0
    db.run("DELETE FROM `groups`"); db.run("UPDATE students SET leader = 0")
    make_group(b, 1122)
    other = browser().student(4563)
    assert "already in another group" in make_group(other, 1122).text
    member = browser().student(1122)
    r = make_group(member, 5678)
    assert "only they can change it" in r.text


def test_dropping_a_member_frees_them(browser, db):
    b = browser().student(1234)
    make_group(b, 1122, 1478)
    make_group(b, 1478)
    assert db.one("SELECT leader FROM students WHERE student_id = 1122")["leader"] == 0
    assert db.one("SELECT mem1, mem2 FROM `groups` WHERE leader = 1234") == {"mem1": 1478, "mem2": 0}


def test_break_up_group(browser, db):
    b = browser().student(1234)
    make_group(b, 1122)
    b.form("student/group/make_group_sql.php", {"action": "disband"}, page=HOME)
    assert db.query("SELECT * FROM `groups`") == ()
    assert "p_1234" not in db.tables()
    assert db.one("SELECT leader FROM students WHERE student_id = 1122")["leader"] == 0


def test_groups_are_locked_after_round_one_opens(browser, db):
    b = browser().student(1234)
    set_stage(db, 2)
    assert "Groups can only change before round 1" in make_group(b, 1122).text


def test_ranking_add_move_remove(browser, db):
    leader = browser().student(1234)
    make_group(leader, 1122)
    set_stage(db, 2)
    member = browser().student(1122)  # any member may rank for the group
    rank(member, 456, 123, 789)
    assert ranking(db, 1234) == [456, 123, 789]
    member.form("student/project_selection/move_down_project.php", {"project_id": "456"}, page=HOME)
    assert ranking(db, 1234) == [123, 456, 789]
    member.form("student/project_selection/move_up_project.php", {"project_id": "789"}, page=HOME)
    assert ranking(db, 1234) == [123, 789, 456]
    member.form("student/project_selection/move_up_project.php", {"project_id": "123"}, page=HOME)  # already first
    assert ranking(db, 1234) == [123, 789, 456]
    member.form("student/project_selection/remove_project.php", {"project_id": "789"}, page=HOME)
    assert ranking(db, 1234) == [123, 456]
    assert [r["no"] for r in db.query("SELECT no FROM p_1234 ORDER BY no")] == [1, 2]
    r = member.form("student/project_selection/add_project.php", {"project_id": "123"}, page=HOME)
    assert "already on your list" in r.text
    r = member.form("student/project_selection/add_project.php", {"project_id": "999"}, page=HOME)
    assert "isn&#039;t open" in r.text
    page = member.get("student/project_selection/project_selection.php").text
    assert page.index("Online Leave Management") < page.index("Resort Management system")


def test_ranking_needs_a_group_and_an_open_round(browser, db):
    b = browser().student(4563)
    r = b.get("student/project_selection/project_selection.php")
    assert r.url.endswith("/" + HOME) and "opens in the next round" in r.text
    set_stage(db, 2)
    r = b.get("student/project_selection/project_selection.php")
    assert "Join a group" in r.text


def test_allocation_order_and_rounds(browser, db):
    # Group A (avg 8.7) and group B (avg 9.2) both want 456 first.
    a = browser().student(1234); make_group(a, 1122)
    b = browser().student(6547); make_group(b)
    c = browser().student(4563); make_group(c, 5678)   # ranks nothing in round 1
    admin = browser().faculty()
    assert "Moved to Round 1" in next_stage(admin, db).text
    rank(a, 456, 123)
    rank(b, 456)
    r = next_stage(admin, db)
    assert "2 group(s) got a project" in r.text
    assert db.one("SELECT project FROM `groups` WHERE leader = 6547")["project"] == 456  # higher average wins
    assert db.one("SELECT project FROM `groups` WHERE leader = 1234")["project"] == 123
    assert db.one("SELECT project FROM `groups` WHERE leader = 4563")["project"] == 0
    assert {r["project_id"] for r in db.query("SELECT project_id FROM projects WHERE selected = 1")} == {123, 456}
    assert {r["student_id"] for r in db.query("SELECT student_id FROM students WHERE allocated = 1")} == {1234, 1122, 6547}

    next_stage(admin, db)                       # round 2 opens
    rank(c, 789)
    r = c.get("student/project_selection/project_selection.php").text
    assert "Resort" not in r                    # taken projects are gone
    assert "already has a project" in a.get("student/project_selection/project_selection.php").text
    next_stage(admin, db)
    assert db.one("SELECT project FROM `groups` WHERE leader = 4563")["project"] == 789


def test_tie_goes_to_the_lower_leader_id(browser, db):
    x = browser().student(4563); make_group(x)   # 7.9
    y = browser().student(5678); make_group(y)   # 7.9
    set_stage(db, 2)
    rank(y, 159); rank(x, 159)
    next_stage(browser().faculty(), db)
    assert db.one("SELECT project FROM `groups` WHERE leader = 4563")["project"] == 159


def test_disabled_project_leaves_lists_and_is_never_given(browser, db):
    a = browser().student(1234); make_group(a)
    set_stage(db, 2)
    rank(a, 456, 123)
    admin = browser().faculty()
    admin.form("admin/p/disable_project_sql.php", {"id": "456"})
    assert ranking(db, 1234) == [123]
    next_stage(admin, db)
    assert db.one("SELECT project FROM `groups` WHERE leader = 1234")["project"] == 123


def test_allocated_project_cannot_be_deleted_or_disabled(browser, db):
    a = browser().student(1234); make_group(a)
    set_stage(db, 2); rank(a, 456)
    admin = browser().faculty()
    next_stage(admin, db)
    admin.form("admin/p/delete_project_sql.php", {"id": "456"})
    admin.form("admin/p/disable_project_sql.php", {"id": "456"})
    assert db.one("SELECT enable FROM projects WHERE project_id = 456")["enable"] == 1


def test_a_stale_tab_cannot_skip_a_round(browser, db):
    admin = browser().faculty()
    admin.form("admin/allocation/do_process.php", {"from": "1"})
    r = admin.form("admin/allocation/do_process.php", {"from": "1"})  # double click
    assert "stage changed in the meantime" in r.text
    assert db.one("SELECT process FROM allocation_process")["process"] == 2


def test_only_admins_move_the_stage(browser, db):
    f = browser().faculty(157)
    f.form("admin/allocation/do_process.php", {"from": "1"})
    assert db.one("SELECT process FROM allocation_process")["process"] == 1


def test_finishing_the_term_needs_a_tick_and_clears_everything(browser, db):
    a = browser().student(1234); make_group(a, 1122)
    set_stage(db, 2); rank(a, 456)
    admin = browser().faculty()
    next_stage(admin, db)
    set_stage(db, 7)
    r = next_stage(admin, db)
    assert "Tick the box" in r.text and db.one("SELECT process FROM allocation_process")["process"] == 7
    r = next_stage(admin, db, confirm=True)
    assert "Term finished and cleared." in r.text
    assert db.query("SELECT * FROM `groups`") == ()
    assert not any(t.startswith("p_") for t in db.tables())
    assert db.one("SELECT COUNT(*) AS n FROM students WHERE participate = 1")["n"] == 0
    assert db.one("SELECT COUNT(*) AS n FROM projects WHERE selected = 1")["n"] == 0
    # Signed-in students are sent out, and nobody signs in until next term.
    assert not a.get(HOME).url.endswith("/" + HOME)
    db.run("UPDATE students SET participate = 1 WHERE student_id = 1234")
    r = browser().sign_in("student", 1234, STUDENT_PW)
    assert "closed for this term" in r.text
    next_stage(admin, db)
    assert db.one("SELECT process FROM allocation_process")["process"] == 1


def test_student_who_stops_taking_part_leaves_their_group(browser, db):
    a = browser().student(1234); make_group(a, 1122, 1478)
    admin = browser().faculty()
    s = db.one("SELECT * FROM students WHERE student_id = 1122")
    admin.form("admin/s/update_student_sql.php", {
        "student_id": "1122", "cpi": str(s["cpi"]), "first_name": s["first_name"], "last_name": s["last_name"],
        "birthdate": s["birthdate"], "email": s["email"], "contact_no": s["contact_no"]})  # participate unticked
    assert db.one("SELECT participate, leader FROM students WHERE student_id = 1122") == {"participate": 0, "leader": 0}
    g = db.one("SELECT mem1, mem2, average FROM `groups` WHERE leader = 1234")
    assert 1122 not in (g["mem1"], g["mem2"])
    assert round(g["average"], 2) == round((8.9 + 8.5) / 2, 2)


def test_deleting_a_leader_breaks_up_their_group(browser, db):
    a = browser().student(1234); make_group(a, 1122)
    browser().faculty().form("admin/s/delete_student_sql.php", {"id": "1234"})
    assert db.query("SELECT * FROM `groups`") == ()
    assert db.one("SELECT leader FROM students WHERE student_id = 1122")["leader"] == 0
