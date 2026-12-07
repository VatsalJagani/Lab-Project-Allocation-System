"""
End-to-end tests: a real PHP server (php -S) against a real MySQL/MariaDB.

Settings come from the same environment variables the app reads:
PAS_DB_HOST, PAS_DB_PORT, PAS_DB_USER, PAS_DB_PASS. The tests create and
drop their own database (PAS_DB_NAME, default "pas_test"), so point them
at a throwaway server, never a real one.
"""

import os
import re
import shutil
import socket
import subprocess
import tempfile
import time
from pathlib import Path

import pymysql
import pytest
import requests

ROOT = Path(__file__).resolve().parent.parent
DUMP = ROOT / "images" / "database" / "project_db.sql"
UPGRADE = ROOT / "sql" / "upgrade_2027.sql"

DB = {
    "host": os.environ.get("PAS_DB_HOST", "127.0.0.1"),
    "port": int(os.environ.get("PAS_DB_PORT", "3306")),
    "user": os.environ.get("PAS_DB_USER", "root"),
    "password": os.environ.get("PAS_DB_PASS", ""),
}
DB_NAME = os.environ.get("PAS_DB_NAME", "pas_test")

STUDENT_PW = "student-demo"
FACULTY_PW = "faculty-demo"
ADMIN = 4545


def _connect(database=None):
    return pymysql.connect(database=database, autocommit=True, **DB)


def run_sql_file(path, database=DB_NAME):
    """Runs a .sql file with the mysql client, as a person would."""
    cmd = ["mysql", "-h", DB["host"], "-P", str(DB["port"]), "-u", DB["user"], database]
    env = dict(os.environ, MYSQL_PWD=DB["password"])
    with open(path, "rb") as fh:
        subprocess.run(cmd, stdin=fh, env=env, check=True)


def reset_db():
    with _connect() as con, con.cursor() as cur:
        cur.execute(f"DROP DATABASE IF EXISTS `{DB_NAME}`")
        cur.execute(f"CREATE DATABASE `{DB_NAME}` CHARACTER SET utf8mb4")
    run_sql_file(DUMP)


class Db:
    def query(self, sql, params=()):
        with _connect(DB_NAME) as con, con.cursor(pymysql.cursors.DictCursor) as cur:
            cur.execute(sql, params)
            return cur.fetchall()

    def one(self, sql, params=()):
        rows = self.query(sql, params)
        return rows[0] if rows else None

    def run(self, sql, params=()):
        with _connect(DB_NAME) as con, con.cursor() as cur:
            cur.execute(sql, params)

    def tables(self):
        return {r[f"Tables_in_{DB_NAME}"] for r in self.query("SHOW TABLES")}


def _free_port():
    with socket.socket() as s:
        s.bind(("127.0.0.1", 0))
        return s.getsockname()[1]


@pytest.fixture(scope="session")
def server():
    if not shutil.which("php") or not shutil.which("mysql"):
        pytest.skip("php and the mysql client are needed")
    sessions = tempfile.mkdtemp(prefix="pas-sessions-")
    port = _free_port()
    env = dict(os.environ, PAS_DB_HOST=DB["host"], PAS_DB_PORT=str(DB["port"]),
               PAS_DB_USER=DB["user"], PAS_DB_PASS=DB["password"], PAS_DB_NAME=DB_NAME)
    log = open(Path(sessions) / "server.log", "w")
    proc = subprocess.Popen(
        ["php", "-d", f"session.save_path={sessions}", "-d", "log_errors=1",
         "-d", f"error_log={sessions}/php-errors.log",
         "-S", f"127.0.0.1:{port}", "-t", str(ROOT)],
        cwd=ROOT, env=env, stdout=log, stderr=subprocess.STDOUT,
    )
    base = f"http://127.0.0.1:{port}"
    for _ in range(100):
        try:
            requests.get(base + "/about_us.php", timeout=1)
            break
        except requests.ConnectionError:
            time.sleep(0.1)
    yield {"base": base, "sessions": Path(sessions)}
    proc.terminate()
    proc.wait(timeout=10)
    log.close()
    errors = Path(sessions) / "php-errors.log"
    text = errors.read_text() if errors.exists() else ""
    shutil.rmtree(sessions, ignore_errors=True)
    # Any PHP warning or uncaught error during the run is a bug.
    assert text.strip() == "", text


@pytest.fixture
def db(server):
    reset_db()
    return Db()


class Browser:
    """A requests session that reads CSRF tokens from pages like a browser would."""

    def __init__(self, server):
        self.base = server["base"]
        self.sessions = server["sessions"]
        self.http = requests.Session()

    def url(self, path):
        return self.base + "/" + path.lstrip("/")

    def get(self, path, **kw):
        kw.setdefault("allow_redirects", True)
        return self.http.get(self.url(path), timeout=20, **kw)

    def post(self, path, data=None, **kw):
        kw.setdefault("allow_redirects", True)
        return self.http.post(self.url(path), data=data or {}, timeout=20, **kw)

    def token(self, page="about_us.php"):
        html = self.get(page).text
        m = re.search(r'name="csrf" value="([0-9a-f]{64})"', html)
        assert m, f"no form token on {page}"
        return m.group(1)

    def form(self, path, data=None, page="about_us.php", **kw):
        """POSTs with a valid token, as the app's own forms do."""
        fields = dict(data or {})
        fields["csrf"] = self.token(page)
        return self.post(path, fields, **kw)

    def sign_in(self, role, user_id, password, code=None):
        page = "index.php" if role == "student" else "admin/admin_login.php"
        fields = {"id": str(user_id), "password": password, "csrf": self.token(page)}
        if code is not None:
            fields["code"] = code
        return self.post(page, fields)

    def student(self, user_id, password=STUDENT_PW):
        r = self.sign_in("student", user_id, password)
        assert r.url.endswith("/student/index.php"), r.text[:500]
        return self

    def faculty(self, user_id=ADMIN, password=FACULTY_PW):
        r = self.sign_in("faculty", user_id, password)
        assert r.url.endswith("/admin/index.php"), r.text[:500]
        return self

    def session_value(self, key):
        """Reads one string from this browser's PHP session file (test-only peek)."""
        sid = self.http.cookies.get("pas_session")
        text = (self.sessions / f"sess_{sid}").read_text()
        m = re.search(re.escape(key) + r'\|s:\d+:"([^"]*)"', text)
        return m.group(1) if m else None


@pytest.fixture
def browser(server, db):
    return lambda: Browser(server)


def set_stage(db, stage):
    db.run("UPDATE allocation_process SET process = %s WHERE id = 1", (stage,))
