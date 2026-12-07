"""Sign-in, sessions, CSRF, escaping and access control."""

import re
from pathlib import Path

import pytest

from conftest import ADMIN, FACULTY_PW, ROOT, STUDENT_PW, run_sql_file, UPGRADE

PUBLIC = {
    "index.php", "about_us.php", "admin/admin_login.php", "change_pass/forgot_password.php",
    "change_pass/captchafont.php", "admin/admin_logout.php", "student/student_logout.php",
}
PAGES = sorted(
    str(p.relative_to(ROOT)) for p in ROOT.rglob("*.php")
    if "includes" not in p.parts and "tests" not in p.parts
)
PROTECTED = [p for p in PAGES if p not in PUBLIC]


def test_security_headers(browser):
    r = browser().get("index.php")
    assert r.status_code == 200
    assert r.headers["X-Frame-Options"] == "DENY"
    assert r.headers["X-Content-Type-Options"] == "nosniff"
    assert "default-src 'self'" in r.headers["Content-Security-Policy"]
    cookie = r.headers["Set-Cookie"].lower()
    assert "httponly" in cookie and "samesite=lax" in cookie


def test_no_inline_script_or_style(browser):
    """The CSP allows no inline code, so none may be in the markup."""
    for page in ["index.php", "admin/admin_login.php", "about_us.php", "change_pass/forgot_password.php"]:
        html = browser().get(page).text
        assert not re.search(r"<script(?![^>]*\bsrc=)", html), page
        assert " style=" not in html and "<style" not in html, page
        assert not re.search(r"\son[a-z]+=", html), page


@pytest.mark.parametrize("page", PROTECTED)
def test_signed_out_visitors_are_sent_to_sign_in(browser, page):
    r = browser().get(page, allow_redirects=False)
    assert r.status_code == 303, page
    assert r.headers["Location"].endswith(("/index.php", "/admin/admin_login.php")), page
    # The old pages printed data before redirecting; nothing may leak now.
    assert "haresh" not in r.text and "Resort" not in r.text and "@" not in r.text, page


@pytest.mark.parametrize("page", [p for p in PROTECTED if p.startswith("admin/")])
def test_students_cannot_open_faculty_pages(browser, page):
    b = browser().student(1234)
    r = b.get(page, allow_redirects=False)
    assert r.status_code == 303 and r.headers["Location"].endswith("/admin/admin_login.php"), page


def test_faculty_pages_need_admin_for_faculty_list(browser, db):
    b = browser().faculty(157)
    r = b.get("admin/faculty.php")
    assert r.url.endswith("/admin/index.php")
    assert "Only an admin can open that page." in r.text
    r = b.form("admin/f/delete_faculty_sql.php", {"id": "12121"})
    assert db.one("SELECT 1 AS ok FROM faculty WHERE faculty_id = 12121")


def test_demo_passwords_are_hashed(db):
    for r in db.query("SELECT password FROM students UNION ALL SELECT password FROM faculty"):
        assert r["password"].startswith("$2y$")


def test_wrong_password_and_unknown_id_look_the_same(browser):
    a = browser().sign_in("student", 1234, "not-the-password").text
    b = browser().sign_in("student", 999999, "not-the-password").text
    assert "That id and password don&#039;t match." in a
    assert "That id and password don&#039;t match." in b


@pytest.mark.parametrize("bad_id", ["1 OR 1=1", "1234' OR '1'='1", "1234 --", "-1", "1234567", ""])
def test_sign_in_rejects_injection_and_bad_ids(browser, bad_id):
    r = browser().sign_in("student", bad_id, "x' OR '1'='1")
    assert r.url.endswith("/index.php") and "student/index.php" not in r.url
    assert "Student ·" not in r.text


def test_non_participating_student_cannot_sign_in(browser):
    r = browser().sign_in("student", 7561, STUDENT_PW)
    assert "don&#039;t match" in r.text


def test_disabled_faculty_cannot_sign_in(browser):
    r = browser().sign_in("faculty", 45454, FACULTY_PW)
    assert "don&#039;t match" in r.text


def test_sign_in_needs_the_form_token(browser):
    b = browser()
    r = b.post("index.php", {"id": "1234", "password": STUDENT_PW})
    assert "That form expired" in r.text
    assert not r.url.endswith("/student/index.php")


def test_session_id_changes_at_sign_in(browser):
    b = browser()
    b.get("index.php")
    before = b.http.cookies.get("pas_session")
    b.student(1234)
    assert b.http.cookies.get("pas_session") != before


def test_plain_text_password_is_upgraded_on_sign_in(browser, db):
    db.run("UPDATE students SET password = 'legacy-pass' WHERE student_id = 1122")
    browser().student(1122, "legacy-pass")
    assert db.one("SELECT password FROM students WHERE student_id = 1122")["password"].startswith("$2y$")
    browser().student(1122, "legacy-pass")  # still works after the upgrade


def test_picture_code_after_three_wrong_passwords(browser, db):
    for _ in range(3):
        browser().sign_in("student", 1234, "wrong-password")  # fresh session every time
    b = browser()
    r = b.sign_in("student", 1234, STUDENT_PW)
    assert "Enter the code from the picture." in r.text
    assert "captchafont.php" in r.text
    # Ask for the picture, read the code it stored, and sign in with it.
    img = b.get("change_pass/captchafont.php")
    assert img.headers["Content-Type"] == "image/png" and img.content[:4] == b"\x89PNG"
    code = b.session_value("code")
    assert code and re.fullmatch(r"[a-z0-9]{5}", code)
    r = b.sign_in("student", 1234, STUDENT_PW, code=code.upper())
    assert r.url.endswith("/student/index.php")
    assert db.one("SELECT 1 AS ok FROM login_throttle WHERE user_key = 'student:1234'") is None


def test_picture_code_cannot_be_reused(browser):
    for _ in range(3):
        browser().sign_in("student", 1234, "wrong-password")
    b = browser()
    b.get("change_pass/captchafont.php")
    code = b.session_value("code")
    b.sign_in("student", 1234, "still-wrong", code=code)
    r = b.sign_in("student", 1234, STUDENT_PW, code=code)
    assert "Enter the code from the picture." in r.text


def test_sign_out_needs_post_and_token(browser):
    b = browser().student(1234)
    b.get("student/student_logout.php")
    assert b.get("student/index.php").url.endswith("/student/index.php")  # still signed in
    b.post("student/student_logout.php", {"csrf": "0" * 64})
    assert b.get("student/index.php").url.endswith("/student/index.php")
    b.form("student/student_logout.php", page="student/index.php")
    assert b.get("student/index.php").url.endswith("/index.php")
    assert not b.get("student/index.php").url.endswith("/student/index.php")


@pytest.mark.parametrize("path,data,check", [
    ("admin/s/delete_student_sql.php", {"id": "1122"}, "SELECT 1 AS ok FROM students WHERE student_id = 1122"),
    ("admin/p/delete_project_sql.php", {"id": "123"}, "SELECT 1 AS ok FROM projects WHERE project_id = 123"),
    ("admin/f/delete_faculty_sql.php", {"id": "12121"}, "SELECT 1 AS ok FROM faculty WHERE faculty_id = 12121"),
])
def test_changes_need_post_and_a_valid_token(browser, db, path, data, check):
    b = browser().faculty()
    b.get(path + "?id=" + data["id"])          # a link or image can't do it
    b.post(path, data)                          # nor a form from another site
    b.post(path, dict(data, csrf="f" * 64))
    assert db.one(check)


def test_attribute_and_html_escaping(browser, db):
    b = browser().faculty()
    evil = '"><script>alert(1)</script>'
    b.form("admin/p/insert_project.php".replace(".php", "_sql.php"),
           {"project_id": "777", "definition": evil[:25], "description": "<img src=x onerror=alert(1)>", "enable": "1"})
    assert db.one("SELECT definition FROM projects WHERE project_id = 777")["definition"] == evil[:25]
    html = b.get("admin/project.php").text
    assert "<script>alert" not in html and "<img src=x" not in html
    assert "&lt;script&gt;" in html
    b.form("admin/allocation/do_process.php", {"action": "news", "news": "<b onmouseover=x>hi</b>"})
    html = browser().get("index.php").text
    assert "<b onmouseover" not in html and "&lt;b onmouseover=x&gt;hi&lt;/b&gt;" in html


def test_injection_in_edit_links_is_harmless(browser, db):
    b = browser().faculty()
    for q in ["1122' OR '1'='1", "1122 UNION SELECT 1", "0x41"]:
        r = b.get("admin/s/update_student.php", params={"id": q})
        assert r.url.endswith("/admin/student.php") and "No student with that id." in r.text


def test_forgot_password_page_only_explains(browser):
    html = browser().get("change_pass/forgot_password.php").text
    assert "<form" not in html
    assert "admin" in html.lower()


def test_old_database_still_works_before_and_after_the_upgrade(browser, db):
    """A database made from the original file: plain passwords in varchar(20)."""
    db.run("UPDATE students SET password = 'oldpassword1'")
    db.run("UPDATE faculty SET password = 'oldadmin1'")
    db.run("ALTER TABLE students MODIFY password varchar(20)")
    db.run("ALTER TABLE faculty MODIFY password varchar(20)")
    db.run("DROP TABLE login_throttle")

    browser().student(1234, "oldpassword1")   # works, can't be hashed yet
    assert db.one("SELECT password FROM students WHERE student_id = 1234")["password"] == "oldpassword1"
    b = browser().faculty(ADMIN, "oldadmin1")
    r = b.form("admin/s/insert_student_sql.php", {
        "student_id": "2001", "cpi": "8", "first_name": "new", "last_name": "student",
        "birthdate": "2005-01-01", "password": "long-enough-1", "participate": "1"})
    assert "sql/upgrade_2027.sql" in r.text

    run_sql_file(UPGRADE)
    run_sql_file(UPGRADE)  # safe to run twice
    browser().student(1234, "oldpassword1")
    assert db.one("SELECT password FROM students WHERE student_id = 1234")["password"].startswith("$2y$")
    assert "login_throttle" in db.tables()


def test_errors_never_show_sql(server, browser, db):
    db.run("DROP TABLE allocation_process")
    r = browser().get("index.php")
    log = server["sessions"] / "php-errors.log"
    assert "allocation_process" in log.read_text()  # the detail goes to the server log
    log.write_text("")
    assert r.status_code == 500
    assert "allocation_process" not in r.text and "SQLSTATE" not in r.text
    assert "Something went wrong" in r.text
