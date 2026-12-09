# Coding Standards

**Project:** College Resource Management  
This document records the conventions that the code base actually follows, so that new code stays consistent and reviewers know what to check. Where the older page scripts differ from the newer `src/` classes, both styles are described and the rule for new code is stated.

## 1. General principles

1. **Readable over clever.** Short functions, early returns, descriptive names, comments that explain *why*.
2. **Business rules live in `src/Services`.** Page scripts collect input, call a service, show the result. A rule that needs testing (clash checks, capacity, lifecycles, maths) must not be written inline in a page.
3. **Fail with a message, not a crash.** Broken business rules throw `App\Core\ValidationException` with a sentence the user can act on ("LH-201 seats 40 people, fewer than 55. Choose a bigger room."). Pages turn it into a red flash with `handle_action()`.
4. **No external dependencies.** The project runs on a plain XAMPP install: no Composer packages, no JavaScript libraries, no CSS frameworks. A custom PSR-4 style autoloader (`src/autoload.php`) loads `App\` classes.
5. **Secure by default.** Prepared statements, output escaping, CSRF token, role check: on every page, without exception (section 6).

## 2. Folder structure

| Folder | What goes there |
|---|---|
| `src/Core/` | Infrastructure classes used everywhere (`Database`, `Session`, `ValidationException`) |
| `src/Security/` | Security mechanisms (`RateLimiter`) |
| `src/Services/` | One class per business area (`RoomBookingService`, `MaintenanceService`, ...) plus the `Container` |
| `includes/` | Shared layout (`header.php`, `footer.php`, `sidebar.php`, `public_layout.php`), `auth.php`, helper functions (`functions.php`), chatbot |
| `config/` | `app.php` (defaults, no secrets), `db.php` (bootstrap), `local.example.php` (template). `local.php` is git-ignored |
| `admin/`, `faculty/`, `student/` | One file per screen; file name = menu key in `includes/sidebar.php` (`bookings.php` -> `['bookings', 'Book a room']`) |
| `database/` | Full schema with demo data, plus one `upgrade_vN.sql` per schema version |
| `tests/` | `run.php`, `bootstrap.php`, `TestCase.php` and one `<ClassName>Test.php` per tested class or area |
| `assets/` | `css/style.css`, `js/script.js`, `js/chat.js` |
| `uploads/notes/` | Runtime uploads (git-ignored, denied by `.htaccess`) |
| `docs/` | Project documentation (this folder) |

Every private folder (`config`, `src`, `includes`, `database`, `tests`, `docs`, `uploads/notes`) contains an `.htaccess` with `Require all denied`, and `router.php` applies the same rule for `php -S`.

## 3. PHP style

### 3.1 Classes in `src/` (PSR-12 based)

The `src/` classes follow PSR-1 and PSR-12 in all the points that matter for readability:

- `<?php` opening tag, then `namespace App\<Area>;`, then `use` imports, one per line.
- One class per file; file name = class name (`src/Services/RoomBookingService.php` contains `App\Services\RoomBookingService`).
- Classes are declared `final` unless designed for extension.
- Opening brace of classes and methods on its own line; control-structure braces on the same line.
- Four spaces of indentation, no tabs. Lines are kept under about 150 characters (long SQL is split across lines).
- Typed properties and typed parameters/return types everywhere (`private Database $db;`, `public function request(int $userId, string $role, array $data): int`). Nullable types use `?` (`?array`).
- Visibility always declared. Constants are `public const STATUSES = [...]` or `private const MAX_DAYS = 31;`.
- Dependencies arrive through the constructor (constructor injection); classes never call `new` on another service. The `Container` is the only place that wires objects.

```php
final class RoomBookingService
{
    public const STATUSES = ['pending', 'approved', 'rejected', 'cancelled'];

    private Database $db;
    private NotificationService $notifications;

    public function __construct(Database $db, NotificationService $notifications)
    {
        $this->db = $db;
        $this->notifications = $notifications;
    }
}
```

### 3.2 Page scripts and helpers

The page scripts are procedural and older than the service layer. They are compact (several statements may share a line) and that style is accepted in pages, but new page code should:

- start with `require_once __DIR__ . '/../includes/auth.php';` and `require_role('<role>');`,
- handle `POST` first (`csrf_check()`, call a service through `handle_action()`, `redirect()` - Post/Redirect/Get), and only then set `$pageTitle` and include `header.php`,
- end with `include __DIR__ . '/../includes/footer.php';`.

### 3.3 Naming

| Element | Convention | Examples |
|---|---|---|
| Namespaces | `App\Area` (PascalCase) | `App\Core`, `App\Services` |
| Classes | PascalCase noun; services end in `Service` | `MaintenanceService`, `TimetableConflictChecker`, `RateLimiter` |
| Methods | camelCase verb | `findConflicts()`, `availableSubstitutes()`, `markAllRead()` |
| Properties and variables | camelCase | `$roomId`, `$ignoreBookingId`, `$busyR` |
| Constants | UPPER_SNAKE_CASE | `LINK_MINUTES`, `LOGIN_MAX_PER_EMAIL`, `CHECKIN_WINDOW_SECONDS` |
| Global helper functions | snake_case, short | `csrf_check()`, `render_timetable()`, `status_badge()`, `handle_action()` |
| Database tables | plural snake_case | `room_bookings`, `maintenance_tickets` |
| Columns | snake_case; foreign keys `<entity>_id`; times `_at`; flags `is_` / `needs_` | `classroom_id`, `resolved_at`, `is_read`, `needs_lab` |
| Status values | lower snake_case strings stored in `ENUM` columns | `pending`, `in_progress`, `needs_repair` |
| Page files | lower snake_case, one per screen | `timetable_generate.php`, `free_rooms.php` |
| Tests | `<Area>Test` class, `test<Behaviour>` methods written as sentences | `RoomBookingServiceTest::testHolidayFreesTheRoom()` |

### 3.4 Comments and docblocks

- Every class has a docblock that explains its responsibility and the rules it enforces (see `RoomBookingService`, `TimetableGenerator`).
- Public methods have a one-line docblock when the name is not enough, plus `@param` / `@return` with array shapes where helpful: `@return array{placed:int, unplaced:int, noFaculty:int}`.
- Page scripts that are not obvious start with a short docblock (`download.php`, `admin/bookings.php`).
- Inline comments explain *why*: `session_regenerate_id(true); // new session id: stops session fixation`.
- No commented-out code is committed.

## 4. Database access

1. **Only prepared statements.** Use `Database::all/one/value/run/insert` (or the facades `q()`, `q1()`, `qv()`), always with `?` placeholders and a parameter array. User input is never concatenated into SQL.
2. The only values interpolated into SQL are ones the code controls: table names from the page's own configuration array in `crud()`, `IN (?, ?, ...)` placeholder lists, `LIMIT` values cast to `int` and clamped, and fixed `WHERE` fragments chosen from a whitelist (`['upcoming' => ..., 'pending' => ...][$filter]`).
3. PDO runs with `ERRMODE_EXCEPTION`, `FETCH_ASSOC` and `EMULATE_PREPARES = false`.
4. **Transactions** for multi-row changes: `Database::transaction(function (Database $db) { ... })` commits on return and rolls back on any exception (used by maintenance tickets and password resets; pages use `beginTransaction()`/`commit()` for attendance, marks, CSV import and check-in).
5. The schema enforces what it can (foreign keys, `UNIQUE`, `ENUM`); the service re-checks so the user gets a friendly message instead of an SQL error. A duplicate-key error (`SQLSTATE 23000`) is translated to "That record already exists, or it is still used by other records."
6. Schema changes: update `database/college_resource_management.sql` **and** add the change to an `upgrade_vN.sql` that keeps existing data (`CREATE TABLE IF NOT EXISTS`, guarded `ALTER TABLE`). Update `check.php`'s expected-columns list.

## 5. Output, HTML, CSS and JavaScript

- **Escape everything** printed into HTML with `e()` (`htmlspecialchars($s, ENT_QUOTES, 'UTF-8')`), including attribute values and values coming from the database. Integers are cast with `(int)` instead.
- Build URLs with `url('path.php')` so the app works in a sub-folder (`/college-resource-management/`) and at the web root.
- Use semantic HTML and labels around inputs (`<label>Title<input ...></label>`), `aria-label` on icon-like buttons, `role="status"` / `role="alert"` on messages.
- CSS: one stylesheet, CSS custom properties for colours (light and dark themes via `[data-theme="dark"]`), class names in lower kebab case (`card-head`, `btn-primary`, `tt-cell`).
- JavaScript: vanilla ES5-compatible code wrapped in an IIFE, no inline event handlers except trivial `onchange="this.form.submit()"` / `window.print()`, DOM text inserted with `textContent` (never `innerHTML` with server data), progressive enhancement (forms work without JS; JS adds confirm dialogs, table filters, dark mode).

## 6. Security checklist for every change

| Check | How |
|---|---|
| Role check | `require_role('admin' / 'faculty' / 'student')` at the top of every portal page; shared pages check `current_user()` |
| Object-level access | Faculty queries are filtered by their `faculty_id` / assigned subjects; students by their `semester_id` / `student_id`; cancelling a booking checks the owner |
| CSRF | `<?= csrf_field() ?>` in every POST form and `csrf_check()` before handling any POST; JSON endpoints compare the token with `hash_equals()` |
| SQL injection | Prepared statements only (section 4) |
| XSS | `e()` on output (section 5) |
| Passwords | `password_hash()` / `password_verify()`; `PasswordResetService::assertStrongPassword()` for every new password |
| Secrets | Never in committed files: use `config/local.php` or environment variables |
| Uploads | Allow-list of extensions, size limit, random stored name, serve through a script that checks permission |
| Errors | Users see a generic message; details only with `APP_DEBUG`; log with `error_log('[CRM] ...')` |
| Audit | Call `log_activity('<action>', '<detail>')` for important changes |

## 7. Testing standards

- Every service method that contains a rule gets at least one test for the allowed case and one for each refusal.
- Pure classes (`AttendancePlanner`, `TimeRange`) get unit tests without a database; services get integration tests against the throw-away `crm_test` database rebuilt before each test (`protected bool $usesDatabase = true;`).
- Test names describe behaviour: `testPendingRequestsDoNotBlockEachOtherButApprovalRechecks`.
- Use `assertThrows(ValidationException::class, fn() => ..., 'part of the message')` to check both the type and the user message.
- Run `php tests/run.php` before every commit; all tests must pass.

## 8. Git workflow

### 8.1 Commit messages

The history uses short, imperative, capitalised subject lines with an explanatory body:

```text
Add resource management features and security hardening

Features
- Room booking: faculty request rooms by date/time, admin approves ...
Security
- Rate limiting for login (per email and IP), check-in codes, reset requests
```

Rules: subject in the imperative mood ("Add", "Fix", "Refactor"), at most about 72 characters, no full stop; blank line; body explains what and why, using `-` bullets for lists. One logical change per commit. If an AI assistant helped with a commit, add a `Co-Authored-By:` trailer, as the existing commits do.

Suggested prefixes for future work (optional): `feat:`, `fix:`, `docs:`, `test:`, `refactor:`, `chore:`.

### 8.2 Branching suggestion

| Branch | Purpose |
|---|---|
| `main` | Always working and demonstrable; protected; only merged through pull requests |
| `develop` (optional) | Integration branch during a sprint |
| `feature/<short-name>` | One user story or feature, e.g. `feature/room-booking`, `feature/maintenance-tickets` |
| `fix/<short-name>` | Bug fixes, e.g. `fix/leave-decision-message` |
| `docs/<short-name>` | Documentation only |

Workflow: create a feature branch from `main` (or `develop`), commit small steps, run the tests, open a pull request, have another team member review it against this document, then merge. Tag the version submitted for each review (`v9.0-review1`).

### 8.3 What is never committed

`config/local.php`, `config/ai.local.php`, files in `uploads/notes/` (except its `.htaccess`), `*.log`, OS files and `/vendor/` - all listed in `.gitignore`.
