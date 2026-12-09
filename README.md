# College Resource Management

A web application that helps a college plan and use its shared resources (classrooms, laboratories, equipment, time slots and teaching staff) and run day-to-day academic work (timetables, attendance, marks, notes, notices) from one place. It has three portals: **Admin**, **Faculty** and **Student**.

> **Academic project.** User Defined Project - I (UDP-1), course code **250121509**, MCA Integrated, Semester V, **LJ University (Lok Jagruti Kendra University)**, academic year **2026-27**.

![Admin dashboard](docs/screenshots/02-admin-dashboard.jpg)

---

## Contents

1. [Objective](#objective)
2. [Problem it solves](#problem-it-solves)
3. [Features by role](#features-by-role)
4. [Technology stack](#technology-stack)
5. [Architecture](#architecture)
6. [Installation](#installation)
7. [Execution procedure](#execution-procedure)
8. [Demo logins](#demo-logins)
9. [Running the tests](#running-the-tests)
10. [Project structure](#project-structure)
11. [Security](#security)
12. [Screenshots](#screenshots)
13. [Documentation](#documentation)
14. [Team members](#team-members)
15. [AI tools disclosure](#ai-tools-disclosure)
16. [Licence and academic note](#licence-and-academic-note)

---

## Objective

To build a secure, role-based web system that:

- generates a **clash-free weekly timetable** automatically from subjects, faculty assignments, rooms and time slots;
- lets faculty **book rooms** for extra lectures and events without clashing with lectures, holidays or other bookings;
- keeps an **inventory of equipment** and tracks **maintenance tickets** until the problem is fixed;
- arranges **substitute faculty** when a teacher is on approved leave;
- records **attendance** (including student self check-in with a short-lived code) and **marks**, and tells students how many classes they can still miss;
- reports how well rooms and equipment are **utilised**.

## Problem it solves

In many colleges the timetable is prepared in a spreadsheet, rooms are booked by asking around, broken projectors are reported verbally, substitutes are found by phone and attendance is kept in registers. This causes double-booked rooms, idle labs, equipment that stays broken for weeks, missed lectures and late discovery of attendance shortage. College Resource Management keeps all of this data in one relational database and applies the rules (no clashes, enough seats, lab subjects in labs, only free faculty as substitutes) automatically.

## Features by role

### Admin

| Area | Features |
|---|---|
| Overview | Dashboard with counters and charts (attendance by class, last 10 days trend, faculty workload, students per class), notices, global search (students, faculty, subjects, rooms) |
| Academic setup | Departments, courses, semesters, subjects (credits and "needs lab"), holidays: add / edit / delete / search |
| People | Faculty and students (each also gets a login account), faculty-subject assignment, CSV import of students, semester promotion of a whole class |
| Resources | Classrooms and labs, room bookings (approve / reject / book directly), free-room finder (by slot or by date and time), equipment inventory, maintenance tickets, resource utilisation report with CSV export and warranty alerts, time slots |
| Scheduling | Automatic timetable generator, manual timetable editing (add / delete periods) with conflict messages, timetable views by class / room / faculty in Day, Week and Month layouts, attendance overview, leave approval, substitute assignment |
| Insights | Defaulter report and attendance CSV export, faculty workload, classroom usage, marks by class, anonymous feedback averages, activity log |
| System | Settings (college name, academic year, minimum attendance %, attendance lock days), password-reset requests and one-time links, database backup download, AI assistant |

### Faculty

- Dashboard: today's lectures, substitution duties, low-attendance students in own subjects, notices.
- My timetable (Day / Week / Month, printable).
- Take attendance (edit allowed only within the lock period set by the admin; blocked on holidays and future dates).
- Start a 6-digit **attendance code** so students can check themselves in.
- Enter marks per exam, upload notes (PDF, Office, images, zip; up to 10 MB), subject attendance reports.
- **Book a room**: search free rooms for a date and time, send a request, cancel own bookings.
- Report a maintenance issue, apply for leave, post notices to own classes, profile and password, AI assistant.

### Student

- Dashboard: overall attendance, today's classes and today's attendance, notices.
- My timetable (Day / Week / Month).
- My attendance: per subject with an **attendance planner** ("you can miss 2 more classes" / "attend the next 3 in a row"), and a colour-coded day-by-day calendar.
- **Check in** with the faculty's code, my marks with charts, download notes of own class.
- Subject feedback (anonymous to faculty), report a maintenance issue, profile and password, AI assistant.

### Common to everyone

- In-app **notifications** (Alerts bell) for bookings, leave decisions, tickets, substitutions and reset requests.
- **Forgot password** flow with admin-issued one-time links.
- **Dark mode** toggle, responsive layout, print-friendly timetables.

## Technology stack

| Layer | Technology |
|---|---|
| Language | PHP 8.2 (works on PHP 8.0+; uses typed properties, `??=`, arrow functions) |
| Database | MariaDB 10.4 (XAMPP) or MySQL 8, InnoDB, `utf8mb4` |
| Data access | PDO with real prepared statements (`ATTR_EMULATE_PREPARES = false`) |
| Front end | HTML5, CSS3 (custom stylesheet with CSS variables, dark theme), vanilla JavaScript; charts drawn with plain HTML/CSS |
| Web server | Apache 2.4 via XAMPP, or PHP's built-in server with `router.php` |
| Fonts | Google Fonts (Schibsted Grotesk) |
| Optional AI | Anthropic Claude Messages API (only when an API key is configured) |
| Testing | Dependency-free xUnit-style test runner (`tests/run.php`) against a throw-away MySQL database |
| Version control | Git and GitHub |

No framework, no Composer packages and no JavaScript libraries are required.

## Architecture

The application is a classic multi-page PHP application with a small object-oriented service layer for the business rules.

```text
Browser ──HTTP──> page script (admin/*.php, faculty/*.php, student/*.php, login.php ...)
                    │  require config/db.php       (bootstrap: settings, autoloader, session, headers, error handler, DB)
                    │  require includes/auth.php   (require_role)
                    │  includes/functions.php      (helper facades: q(), e(), csrf_*, crud(), render_timetable() ...)
                    ▼
             App\Services\Container  ──creates once──>  RoomBookingService, MaintenanceService, SubstitutionService,
                                                       PasswordResetService, NotificationService, UtilisationService,
                                                       TimetableGenerator, TimetableConflictChecker, RateLimiter
                    ▼
             App\Core\Database (single PDO connection, prepared statements, transactions)  ──>  MariaDB / MySQL
```

| Folder | Responsibility |
|---|---|
| `src/Core` | `Database` (connection and query helpers), `Session` (secure cookie, idle timeout), `ValidationException` |
| `src/Security` | `RateLimiter` (sliding-window counter stored in `rate_limit_hits`) |
| `src/Services` | Business rules: bookings, maintenance, substitutions, password resets, notifications, utilisation, timetable generation and conflict checking, attendance maths, time ranges, and the `Container` |
| `includes/` | Layout (header, footer, sidebar), helper functions, generic CRUD page, chatbot |
| `admin/`, `faculty/`, `student/` | One PHP page per screen; each starts with `require_role()` |

**Design patterns actually used**

| Pattern | Where |
|---|---|
| Singleton | `App\Core\Database::instance()` keeps one PDO connection per request |
| Registry / simple dependency-injection container | `App\Services\Container` builds each service once and injects `Database` and `NotificationService` through constructors |
| Constructor dependency injection | Every service receives its collaborators in its constructor, which is what lets the tests point them at a test database |
| Facade | `includes/functions.php` helpers (`q()`, `q1()`, `qv()`, `tt_conflict()`, `att_need()`) give pages a short interface to the classes |
| Configuration-driven generic CRUD | `crud(array $config)` renders list / add / edit / delete screens for the master tables from a configuration array |
| Router for the built-in server | `router.php` blocks private folders when Apache `.htaccess` is not available |

The project deliberately does not use an ORM, MVC framework or Strategy pattern; business rules live in plain service classes and SQL.

## Installation

### Prerequisites

- XAMPP 8.2 (Apache + MariaDB + PHP 8.2) or any PHP 8.0+ with the `pdo_mysql` and `mbstring` extensions and MySQL 8 / MariaDB 10.4+.
- `curl` PHP extension only if you want Claude-written answers in the AI assistant.

### Option A: XAMPP (recommended)

1. Copy the project folder into `C:\xampp\htdocs\` so that the path is `C:\xampp\htdocs\college-resource-management`.
   With Git: `cd C:\xampp\htdocs` then `git clone https://github.com/<username>/college-resource-management.git`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Create the database with demo data, either
   - phpMyAdmin (`http://localhost/phpmyadmin`) > **Import** > choose `database/college_resource_management.sql` > **Go**, or
   - command line: `C:\xampp\mysql\bin\mysql.exe -u root < database\college_resource_management.sql`
4. (Optional) Copy `config/local.example.php` to `config/local.php` and change the database user/password, `APP_DEBUG`, `APP_DEMO` or add `CLAUDE_API_KEY`. `config/local.php` is git-ignored, so secrets never reach GitHub. Environment variables `CRM_DB_HOST`, `CRM_DB_NAME`, `CRM_DB_USER`, `CRM_DB_PASS` and `CLAUDE_API_KEY` are also read.
5. Open `http://localhost/college-resource-management/`.
6. If something is wrong, open `http://localhost/college-resource-management/check.php` (answers only on localhost or with `APP_DEBUG` on). It lists every table and column and shows what is missing.

### Option B: PHP built-in server

```bash
cd college-resource-management
php -S localhost:8000 router.php
```

Then open `http://localhost:8000`. Always pass `router.php`: the built-in server ignores `.htaccess`, and the router applies the same rule (no direct access to `uploads`, `config`, `src`, `database`, `tests`, `docs`, `includes`, `.git`). MySQL must still be running and the database imported as in step 3 above.

### Upgrading an existing v8 database

If you already have the database from version 8 and want to keep its data, run `database/upgrade_v9.sql` once (phpMyAdmin > SQL, or `mysql -u root < database\upgrade_v9.sql`). It adds the v9 tables (`room_bookings`, `assets`, `maintenance_tickets`, `substitutions`, `notifications`, `password_resets`, `rate_limit_hits`), the `subjects.needs_lab` column, and removes the old `login_attempts` table. It adds no demo rows. It works on both MariaDB and MySQL 8 and is safe to run twice. A v7 database must first be upgraded with `database/upgrade_v8.sql`. A fresh install only needs the main SQL file.

### Configuration reference (`config/app.php`, overridable in `config/local.php`)

| Constant | Default | Meaning |
|---|---|---|
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | `localhost`, `college_resource_management`, `root`, empty | Database connection |
| `APP_TIMEZONE` | `Asia/Kolkata` | PHP and MySQL session time zone |
| `APP_DEBUG` | `false` | Show error details (development only) |
| `APP_DEMO` | `true` | Show demo logins on the sign-in page; set to `false` for real use |
| `SESSION_IDLE_MINUTES` | `30` | Automatic sign-out after inactivity |
| `APP_URL` | empty | Public address (e.g. `https://crm.college.edu`) used in password-reset links; empty = current host |
| `CLAUDE_API_KEY` | empty | Optional; enables Claude answers in the assistant |
| `CLAUDE_MODEL` | `claude-sonnet-5-5` | Model id sent to the Messages API |

## Execution procedure

1. Sign in as **admin** (`admin@college.test` / `password`).
2. Check the master data: Departments, Courses, Semesters, Subjects, Classrooms & labs, Time slots, Faculty, Students, Faculty subjects (demo data is already filled in).
3. Open **Generate timetable**, choose "All classes", keep "Replace the existing timetable" ticked and click **Generate** (the demo data gives 37 of 37 periods placed). Open **Timetable** to see the result by class, room or faculty in Day / Week / Month view.
4. Sign in as **faculty** (`meera@college.test`): take attendance, start an attendance code, enter marks, upload a note, request a room under **Book a room**, report an issue, apply for leave.
5. Sign in as **student** (`aarav@student.test`): see the timetable and attendance planner, check in with the code, download notes, give feedback.
6. Back as admin: approve the booking in **Room bookings**, move the ticket in **Maintenance**, approve the leave in **Leave requests** and assign a substitute in **Substitutions**, then open **Utilisation** and **Reports**.

## Demo logins

All demo accounts use the password **`password`**. Change them (Profile or Settings) and set `APP_DEMO` to `false` before any real use.

| Role | E-mail | Notes |
|---|---|---|
| Admin | `admin@college.test` | Full access |
| Faculty | `meera@college.test` | Dr. Meera Shah |
| Faculty | `rahul@college.test` | Prof. Rahul Patel |
| Faculty | `nisha@college.test` | Prof. Nisha Desai |
| Faculty | `kiran@college.test` | Dr. Kiran Joshi |
| Student | `aarav@student.test` | Also `diya@`, `harsh@`, `isha@`, `jay@`, `kavya@`, `manav@`, `nidhi@`, `om@`, `priya@student.test` |

## Running the tests

MySQL must be running. The tests build their own database (`crm_test`, overridable with the `CRM_TEST_DB` environment variable) from `database/college_resource_management.sql`, so your real data is never touched.

```bash
# Windows / XAMPP
C:\xampp\php\php.exe tests\run.php

# any OS with php on the PATH
php tests/run.php            # all tests
php tests/run.php Booking    # only test classes whose name contains "Booking"
```

Latest run (9 December 2026, PHP 8.2.12, MariaDB 10.4.32):

```text
49 passed, 0 failed in 25.0s
```

The suite covers attendance maths, time ranges, room-booking clash rules, timetable generation (no double booking, lab rule, capacity), maintenance lifecycle, substitutions, leave validation, the password-reset flow and rate limiting. Details are in [docs/TEST_CASES.md](docs/TEST_CASES.md). The exit code is 0 when everything passes, so the runner can be used in CI.

## Project structure

```text
college-resource-management/
├── admin/                  Admin portal pages (CRUD, timetable, bookings, assets, maintenance, reports ...)
├── faculty/                Faculty portal pages (attendance, checkin, marks, notes, bookings, leave ...)
├── student/                Student portal pages (attendance, checkin, marks, notes, feedback ...)
├── assets/
│   ├── css/style.css       Single stylesheet (light and dark theme)
│   └── js/                 script.js (menu, table filter, confirm, dark mode), chat.js (assistant)
├── config/
│   ├── app.php             Default settings (reads local.php and environment variables)
│   ├── db.php              Bootstrap: autoloader, session, security headers, error handler, DB connection
│   ├── ai.php              Kept for old includes; loads app.php
│   └── local.example.php   Template for the git-ignored config/local.php
├── database/
│   ├── college_resource_management.sql   Full schema (29 tables) and demo data
│   ├── upgrade_v8.sql      v7 -> v8 upgrade
│   └── upgrade_v9.sql      v8 -> v9 upgrade
├── docs/                   Project report, UML, data dictionary, test cases, coding standards, user stories, screenshots
├── includes/               header, footer, sidebar, auth, functions (helpers + generic CRUD), chatbot
├── src/                    Object-oriented layer (namespace App\)
│   ├── Core/               Database, Session, ValidationException
│   ├── Security/           RateLimiter
│   ├── Services/           RoomBookingService, MaintenanceService, SubstitutionService, PasswordResetService,
│   │                       NotificationService, UtilisationService, TimetableGenerator, TimetableConflictChecker,
│   │                       AttendancePlanner, TimeRange, Container
│   └── autoload.php        PSR-4 style autoloader (no Composer needed)
├── tests/                  Test runner, base TestCase, 8 test classes (49 tests)
├── uploads/notes/          Uploaded notes (direct access denied; served by download.php)
├── preview/index.html      Static visual preview of the v8 interface
├── login.php, logout.php, forgot_password.php, reset_password.php
├── download.php            Access-controlled note download
├── notifications.php       Notification list
├── assistant.php, chat.php AI assistant page and JSON endpoint
├── check.php               Database health check (localhost only)
├── router.php              Router for `php -S`
└── index.php               Redirects to the right dashboard
```

## Security

| Threat | Control in this project |
|---|---|
| SQL injection | Every query uses PDO prepared statements with bound parameters; emulated prepares are switched off |
| Cross-site scripting | All output is escaped with `e()` (`htmlspecialchars`, `ENT_QUOTES`, UTF-8); the chat widget inserts replies with `textContent` |
| Cross-site request forgery | Every POST form carries a per-session token checked with `hash_equals()` (`csrf_check()`); the chat JSON endpoint checks it too; cookies are `SameSite=Lax` |
| Password theft | `password_hash()` / `password_verify()`, automatic rehash on login, new passwords need 8+ characters with a letter and a number |
| Brute force | Login blocked after 5 failures per e-mail or 20 per IP in 15 minutes; 5 wrong check-in codes per student in 10 minutes; 5 reset requests per IP per hour |
| Session hijacking / fixation | Session id regenerated at sign-in; `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS; sign-out after 30 minutes idle |
| Broken access control | Each page calls `require_role()`; faculty can act only on their assigned subjects and their own bookings/notes; students see only their own class and data |
| Insecure file upload | Extension allow-list, 10 MB limit, random stored names, `uploads/notes` denied by `.htaccess` / `router.php`, files served only through `download.php` after a permission check |
| Account enumeration | Forgot-password answers the same for unknown e-mails |
| Reset-token leakage | Only the SHA-256 hash of a 256-bit token is stored; one-time, 60-minute expiry |
| Information disclosure | Error details only when `APP_DEBUG` is true; `check.php` answers only on localhost; private folders denied; secrets in git-ignored `config/local.php` |
| Click-jacking / MIME sniffing | `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin` |
| Accountability | `activity_log` records sign-ins and important changes with user and IP |

## Screenshots

**Sign-in page**

![Sign-in page](docs/screenshots/01-login.jpg)

**Admin dashboard**

![Admin dashboard](docs/screenshots/02-admin-dashboard.jpg)

**Generated timetable (week view)**

![Timetable](docs/screenshots/03-timetable.jpg)

**Room bookings (admin approval)**

![Room bookings](docs/screenshots/04-room-bookings.jpg)

**Equipment inventory**

![Equipment inventory](docs/screenshots/05-equipment.jpg)

**Maintenance tickets**

![Maintenance tickets](docs/screenshots/06-maintenance.jpg)

**Resource utilisation report**

![Utilisation report](docs/screenshots/07-utilisation.jpg)

**Substitute faculty assignment**

![Substitutions](docs/screenshots/08-substitutions.jpg)

Screens still to be captured (add screenshots here with these names): faculty *Book a room* (`docs/screenshots/09-faculty-bookings.jpg`), faculty *Take attendance* (`docs/screenshots/10-faculty-attendance.jpg`), student *My attendance* planner (`docs/screenshots/11-student-attendance.jpg`), student *Check in* (`docs/screenshots/12-student-checkin.jpg`), AI assistant (`docs/screenshots/13-assistant.jpg`), dark mode (`docs/screenshots/14-dark-mode.jpg`).

## Documentation

| Document | Contents |
|---|---|
| [docs/PROJECT_REPORT.md](docs/PROJECT_REPORT.md) | Full project report in the university format |
| [docs/UML.md](docs/UML.md) | Use case, class, sequence, activity, state and ER diagrams (Mermaid) |
| [docs/DATA_DICTIONARY.md](docs/DATA_DICTIONARY.md) | Every table and column of the 29-table database |
| [docs/TEST_CASES.md](docs/TEST_CASES.md) | Testing approach, automated tests and manual test cases |
| [docs/CODING_STANDARDS.md](docs/CODING_STANDARDS.md) | Coding conventions followed in the project |
| [docs/USER_STORIES.md](docs/USER_STORIES.md) | Product backlog, user stories and sprint plan |

## Team members

| Name | Enrollment No. | Role |
|---|---|---|
| [Your Name] | [Enrollment No.] | [Role, e.g. Team Leader / Back-end Developer] |
| [Member 2 Name] | [Enrollment No.] | [Role, e.g. Database Designer / Tester] |
| [Member 3 Name] | [Enrollment No.] | [Role, e.g. Front-end Developer / Documentation] |

**Internal guide:** [Guide Name], [Designation], [Department], LJ University

## AI tools disclosure

Claude (Anthropic) was used as an AI coding assistant during development: for suggestions while writing and refactoring code, for drafting tests and for drafting documentation. All generated material was reviewed, run and tested by the team, and every team member is expected to understand and be able to explain any part of the code. Separately, the application itself can optionally call the Anthropic Claude Messages API in its AI assistant when an API key is configured; without a key the assistant answers from the database with built-in rules.

## Licence and academic note

This repository is submitted as coursework for UDP-1 (250121509) at LJ University, 2026-27. It is intended for educational use. Demo names, e-mail addresses and data are fictitious. If you reuse any part of it, credit the authors and follow your institution's academic-integrity rules. Third-party services used: Google Fonts (Schibsted Grotesk, SIL Open Font Licence) and, optionally, the Anthropic API under Anthropic's terms.
