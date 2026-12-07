"""Faculty work: students, projects, faculty accounts and passwords."""

from conftest import ADMIN, FACULTY_PW, STUDENT_PW

NEW_STUDENT = {"student_id": "2001", "cpi": "8.25", "first_name": "Asha", "last_name": "Patel",
               "birthdate": "2005-02-03", "email": "asha@example.com", "contact_no": "+919800000000",
               "password": "first-password", "participate": "1"}


def test_add_student_and_they_can_sign_in(browser, db):
    b = browser().faculty(157)   # any faculty member can manage students
    r = b.form("admin/s/insert_student_sql.php", NEW_STUDENT)
    assert "Added Asha Patel (2001)." in r.text
    s = db.one("SELECT * FROM students WHERE student_id = 2001")
    assert s["password"].startswith("$2y$") and s["faculty"] == 157 and s["birthdate"] == "2005-02-03"
    browser().student(2001, "first-password")


def test_add_student_validation_keeps_the_form(browser, db):
    b = browser().faculty()
    r = b.form("admin/s/insert_student_sql.php", dict(NEW_STUDENT, student_id="1234", cpi="11", password="short",
                                                      email="not-an-email", birthdate="31/02/2005"))
    assert db.one("SELECT first_name FROM students WHERE student_id = 1234")["first_name"] == "vatsal"
    assert r.url.endswith("/admin/s/insert_student.php")
    assert 'value="Asha"' in r.text            # what they typed comes back
    assert 'value="short"' not in r.text        # passwords never come back
    for msg in ["CPI: a number from 0 to 10.", "Pick a birthdate.", "First password: 8 to 72 characters."]:
        assert msg in r.text, msg


def test_old_style_dates_are_accepted(browser, db):
    browser().faculty().form("admin/s/insert_student_sql.php", dict(NEW_STUDENT, birthdate="03/02/2005"))
    assert db.one("SELECT birthdate FROM students WHERE student_id = 2001")["birthdate"] == "2005-02-03"


def test_reset_a_student_password(browser, db):
    b = browser().faculty()
    r = b.form("admin/s/change_student_password_sql.php", {"id": "1234", "password": "brand-new-pass",
                                                             "password_again": "brand-new-pass"})
    assert "brand-new-pass" not in r.text
    browser().student(1234, "brand-new-pass")


def test_change_own_password(browser, db):
    b = browser().student(1234)
    page = "change_pass/change_password.php"
    r = b.form("change_pass/change_password_sql.php", {"old_pass": "wrong", "new_pass": "new-password-1",
                                                       "re_pass": "new-password-1"}, page=page)
    assert "current password isn&#039;t right" in r.text
    r = b.form("change_pass/change_password_sql.php", {"old_pass": STUDENT_PW, "new_pass": "short",
                                                       "re_pass": "short"}, page=page)
    assert "Use 8 to 72 characters" in r.text
    r = b.form("change_pass/change_password_sql.php", {"old_pass": STUDENT_PW, "new_pass": "new-password-1",
                                                       "re_pass": "other-password"}, page=page)
    assert "don&#039;t match" in r.text
    r = b.form("change_pass/change_password_sql.php", {"old_pass": STUDENT_PW, "new_pass": "new-password-1",
                                                       "re_pass": "new-password-1"}, page=page)
    assert "Password changed." in r.text
    browser().student(1234, "new-password-1")
    assert "don&#039;t match" in browser().sign_in("student", 1234, STUDENT_PW).text


def test_faculty_change_own_password(browser):
    b = browser().faculty(157)
    page = "change_pass/change_password.php"
    b.form("change_pass/change_password_sql.php", {"old_pass": FACULTY_PW, "new_pass": "faculty-new-1",
                                                   "re_pass": "faculty-new-1"}, page=page)
    browser().faculty(157, "faculty-new-1")


def test_add_and_edit_project(browser, db):
    b = browser().faculty(157)
    b.form("admin/p/insert_project_sql.php", {"project_id": "501", "definition": "Chat app",
                                              "description": "Realtime chat", "enable": "1"})
    assert db.one("SELECT faculty, enable FROM projects WHERE project_id = 501") == {"faculty": 157, "enable": 1}
    b.form("admin/p/update_project_sql.php", {"project_id": "501", "definition": "Chat app v2", "description": ""})
    p = db.one("SELECT definition, enable FROM projects WHERE project_id = 501")
    assert p == {"definition": "Chat app v2", "enable": 0}
    r = b.form("admin/p/insert_project_sql.php", {"project_id": "501", "definition": "Dup", "enable": "1"})
    assert "already exists" in r.text


def test_project_lists(browser, db):
    b = browser().faculty()
    b.form("admin/p/disable_project_sql.php", {"id": "789"})
    assert "Library Booking" not in b.get("admin/project.php").text
    assert "Library Booking" in b.get("admin/project.php?enabled=0").text
    assert "Library Booking" in b.get("admin/p/disabled_projects_list.php").text
    b.form("admin/p/enable_project_sql.php", {"id": "789"})
    assert db.one("SELECT enable FROM projects WHERE project_id = 789")["enable"] == 1


def test_student_lists(browser):
    b = browser().faculty()
    assert "sahdev" not in b.get("admin/student.php").text
    assert "sahdev" in b.get("admin/student.php?all=0").text
    assert "sahdev" in b.get("admin/s/non_participated_student.php").text


def test_add_faculty_and_rules(browser, db):
    b = browser().faculty()
    r = b.form("admin/f/insert_faculty_sql.php", {"faculty_id": "300", "name": "New Guide", "email": "ng@example.com",
                                                  "contact_no": "", "password": "guide-pass-1", "enable": "1"})
    assert db.one("SELECT admin, enable FROM faculty WHERE faculty_id = 300") == {"admin": 0, "enable": 1}
    browser().faculty(300, "guide-pass-1")
    # Can't delete yourself, the last admin, or someone who guides projects.
    r = b.form("admin/f/delete_faculty_sql.php", {"id": str(ADMIN)})
    assert "can&#039;t remove, disable or demote your own account" in r.text
    assert db.one("SELECT 1 AS ok FROM faculty WHERE faculty_id = %s", (ADMIN,))
    r = b.form("admin/f/delete_faculty_sql.php", {"id": "157"})
    assert "guides 1 project(s)" in r.text
    r = b.form("admin/f/delete_faculty_sql.php", {"id": "300"})
    assert "Deleted New Guide" in r.text
    # The only admin can't take away their own admin rights or disable themselves.
    f = db.one("SELECT * FROM faculty WHERE faculty_id = %s", (ADMIN,))
    b.form("admin/f/update_faculty_sql.php", {"faculty_id": str(ADMIN), "name": f["name"], "email": f["email"],
                                              "contact_no": "", "enable": "1"})
    assert db.one("SELECT admin FROM faculty WHERE faculty_id = %s", (ADMIN,))["admin"] == 1
    b.form("admin/f/update_faculty_sql.php", {"faculty_id": str(ADMIN), "name": f["name"], "email": f["email"],
                                              "contact_no": "", "admin": "1"})
    assert db.one("SELECT enable FROM faculty WHERE faculty_id = %s", (ADMIN,))["enable"] == 1


def test_disabling_faculty_signs_them_out_at_once(browser, db):
    guide = browser().faculty(157)
    db.run("UPDATE faculty SET enable = 0 WHERE faculty_id = 157")
    r = guide.get("admin/index.php")
    assert r.url.endswith("/admin/admin_login.php")


def test_demoted_admin_loses_admin_pages_at_once(browser, db):
    db.run("UPDATE faculty SET admin = 1 WHERE faculty_id = 157")
    b = browser().faculty(157)
    assert b.get("admin/faculty.php").url.endswith("/admin/faculty.php")
    db.run("UPDATE faculty SET admin = 0 WHERE faculty_id = 157")
    assert b.get("admin/faculty.php").url.endswith("/admin/index.php")


def test_every_signed_in_page_renders(browser, db):
    admin = browser().faculty()
    for page in ["admin/index.php", "admin/student.php", "admin/project.php", "admin/faculty.php",
                 "admin/f/disabled_faculties.php", "admin/s/insert_student.php", "admin/p/insert_project.php",
                 "admin/f/insert_faculty.php", "admin/s/update_student.php?id=1234",
                 "admin/p/update_project.php?id=123", "admin/f/update_faculty.php?id=157",
                 "admin/s/change_student_password.php?id=1234", "admin/f/change_faculty_password.php?id=157",
                 "admin/allocation/allocation_process.php", "change_pass/change_password.php", "about_us.php"]:
        r = admin.get(page)
        assert r.status_code == 200 and r.url.endswith(page), page
        assert "<main" in r.text, page
    s = browser().student(1234)
    for page in ["student/index.php", "student/group/make_group.php", "change_pass/change_password.php"]:
        r = s.get(page)
        assert r.status_code == 200 and r.url.endswith(page), page
