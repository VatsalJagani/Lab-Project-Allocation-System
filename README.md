# Project Allocation

Students form groups, rank the projects they want, and get one in up to three rounds.
Groups with a higher average CPI choose first. Faculty add students and projects, and an
admin moves the term from one stage to the next.

Built in PHP as a course project (c3 batch, semester 4, 2015-16) by Vatsal Jagani,
with Akshit Jariwala, Hiren Italiya and Mohit Jain.

![Student home](docs/student-home.png)

## How a term runs

1. **Groups open.** A student signs in and adds up to three classmates by id. They lead the group.
2. **Round 1.** Any group member ranks open projects, best first.
3. **Allocation.** The admin runs the round. Groups go in order of average CPI (ties go to the
   lower leader id) and each gets the first project on its list that is still free.
4. **Rounds 2 and 3** repeat for groups still without a project.
5. **Finished.** The admin ticks a box to end the term. Groups, lists and allocations are cleared.

![Allocation stages](docs/allocation.png)

## Run it

You need PHP 8.1 or newer with `pdo_mysql` and `gd`, and MySQL 8 or MariaDB 10.6+.

```sh
mysql -u root -e "CREATE DATABASE project_db CHARACTER SET utf8mb4"
mysql -u root project_db < images/database/project_db.sql
PAS_DB_USER=root PAS_DB_PASS=... php -S 127.0.0.1:8000
```

Open http://127.0.0.1:8000. The app reads its database settings from `PAS_DB_HOST`,
`PAS_DB_PORT`, `PAS_DB_NAME`, `PAS_DB_USER` and `PAS_DB_PASS`
(defaults: `127.0.0.1`, `3306`, `project_db`, `root`, no password).
On Apache, set them with `SetEnv`.

Demo sign-ins from the sample data (change them before real use):

| Who | Ids | Password |
| --- | --- | --- |
| Admin | 4545 | `faculty-demo` |
| Faculty | 157, 454, 12121 | `faculty-demo` |
| Students | 1122, 1234, 1478, 4563, 5678, 6547 | `student-demo` |

### Upgrading an older database

A database made from the original 2016 SQL file keeps working, but run this once so passwords
can be stored as hashes and the sign-in limit has its table:

```sh
mysql -u root project_db < sql/upgrade_2027.sql
```

Old plain-text passwords still sign in, and each is replaced by a hash the first time it is used.

## Security

- Passwords are stored with `password_hash` (bcrypt). Nobody can read them back, so a forgotten
  password is reset by a faculty member.
- Every query uses prepared statements.
- Every change is a POST with a per-session token, so links and other sites can't change data.
- Everything shown on a page is escaped, and a strict Content-Security-Policy blocks inline scripts.
- After three wrong passwords on one account, sign-in also needs the picture code.
- Each page checks the account again, so a disabled or demoted account loses access at once.
- Errors go to the server log, never to the page.

## Tests

The tests start the app with `php -S` against a throwaway database and use it like a browser.

```sh
python -m pip install -r tests/requirements.txt
PAS_DB_USER=root PAS_DB_PASS=... python -m pytest tests
```

They create and drop a database named `pas_test`, so point them at a test server only.
GitHub Actions runs them on every pull request.
