# Agile Artefacts: Product Backlog, User Stories and Sprints

**Project:** College Resource Management  
**Method:** Scrum-style iterative development in four sprints across the semester (July - November 2026).  
**Estimation:** story points on the Fibonacci scale (1, 2, 3, 5, 8, 13), agreed by the team in planning poker; 1 point is roughly half a day of work for one member.  
**Definition of Done (all stories):** code follows [CODING_STANDARDS.md](CODING_STANDARDS.md); every form has CSRF protection and every page a role check; business rules are in a service class with automated tests where the rule is non-trivial; `php tests/run.php` passes; the feature was demonstrated in the browser for the relevant role; documentation updated; change committed to Git with a meaningful message.

## 1. Roles in the product

| Persona | Goal |
|---|---|
| Admin (college office / timetable in-charge) | Keep master data correct, publish a clash-free timetable, control rooms and equipment, approve requests |
| Faculty | Teach assigned subjects, record attendance and marks, get a room when needed, report problems |
| Student | Know the timetable, keep attendance above the minimum, get notes and marks |

## 2. Product backlog

Priority: **M** = must have, **S** = should have, **C** = could have (MoSCoW).

| ID | User story | Priority | Points | Sprint |
|---|---|---|---|---|
| US-01 | As a user, I want to sign in with my e-mail and password so that I see only my role's portal | M | 3 | 1 |
| US-02 | As an admin, I want to manage departments, courses and semesters so that the academic structure is in the system | M | 3 | 1 |
| US-03 | As an admin, I want to manage subjects with credits and room type so that scheduling knows how many periods and which room each subject needs | M | 3 | 1 |
| US-04 | As an admin, I want to manage classrooms, labs and time slots so that the available resources are defined | M | 3 | 1 |
| US-05 | As an admin, I want to add faculty and students together with their login accounts so that they can use the portal | M | 5 | 1 |
| US-06 | As an admin, I want to assign subjects to faculty so that the system knows who teaches what | M | 2 | 1 |
| US-07 | As an admin, I want to import students from a CSV file and promote a whole class to the next semester so that start-of-term work is fast | S | 5 | 1 |
| US-08 | As an admin, I want a dashboard with counts and charts so that I see the state of the college at a glance | S | 3 | 1 |
| US-09 | As an admin, I want to generate the weekly timetable automatically so that no faculty member, room or class is double-booked | M | 13 | 2 |
| US-10 | As an admin, I want to add or delete single periods with clear clash messages so that I can fine-tune the timetable | M | 5 | 2 |
| US-11 | As a faculty member or student, I want to see my timetable by day, week or month so that I know where to be | M | 5 | 2 |
| US-12 | As a faculty member, I want to mark and correct attendance for my subjects so that records are accurate | M | 5 | 2 |
| US-13 | As a faculty member, I want students to check themselves in with a short-lived code so that roll-call takes less class time | S | 5 | 2 |
| US-14 | As a student, I want to see my attendance per subject and how many classes I can still miss so that I avoid a shortage | M | 3 | 2 |
| US-15 | As an admin, I want a defaulter report and CSV export so that I can warn students early | M | 3 | 2 |
| US-16 | As an admin, I want to declare holidays so that no lectures are shown and no attendance is taken on those days | S | 2 | 2 |
| US-17 | As a faculty member, I want to enter marks and upload notes so that students can see results and study material | S | 5 | 2 |
| US-18 | As an admin or faculty member, I want to post notices to everyone or to one class so that information reaches the right people | S | 3 | 2 |
| US-19 | As a faculty member, I want to find a free room for a date and time and request it so that I can hold extra lectures and events | M | 8 | 3 |
| US-20 | As an admin, I want to approve or reject booking requests, with the system re-checking clashes, so that rooms are never double-booked | M | 5 | 3 |
| US-21 | As an admin, I want an equipment inventory with location, condition, warranty and cost so that I know what the college owns and where | M | 5 | 3 |
| US-22 | As a student or faculty member, I want to report a problem with a room or equipment so that it gets fixed | M | 3 | 3 |
| US-23 | As an admin, I want to move maintenance tickets through open, in progress and resolved so that the equipment status stays correct and reporters are informed | M | 5 | 3 |
| US-24 | As a faculty member, I want to apply for leave and get the decision in the portal so that I do not have to follow up by phone | S | 3 | 3 |
| US-25 | As an admin, I want to see every lecture missed because of approved leave and assign a free substitute so that classes are not lost | M | 8 | 3 |
| US-26 | As an admin, I want a resource utilisation report so that I can spot idle rooms and expiring warranties | S | 5 | 3 |
| US-27 | As a user, I want in-app notifications so that I learn about decisions that concern me | S | 3 | 3 |
| US-28 | As a user who forgot the password, I want a safe way to reset it without an e-mail server so that I can get back in | M | 5 | 4 |
| US-29 | As the college, we want login and code guessing to be rate-limited and sessions to expire when idle so that accounts are protected | M | 5 | 4 |
| US-30 | As the college, we want uploads, configuration and source files not to be directly downloadable so that data does not leak | M | 3 | 4 |
| US-31 | As a developer, I want the business rules moved into tested service classes so that changes do not break existing behaviour | M | 8 | 4 |
| US-32 | As an admin, I want an activity log, global search and database backup so that I can audit, find and protect data | S | 3 | 4 |
| US-33 | As a user, I want an assistant that answers questions about my own data so that I find information quickly | C | 5 | 4 |
| US-34 | As a user, I want a dark mode so that the portal is comfortable at night | C | 1 | 4 |
| US-35 | As the evaluator, I want complete documentation (README, report, UML, data dictionary, tests, standards) so that the project can be assessed | M | 5 | 4 |
| | **Total** | | **156** | |

## 3. User stories with acceptance criteria

Acceptance criteria are written in Given / When / Then form where it helps.

### Sprint 1 - Core setup and CRUD

**US-01 Sign in (3 points)**
- Given an active account, when correct credentials are entered, then the user lands on `admin/`, `faculty/` or `student/dashboard.php` according to the role.
- Wrong credentials show "Email or password is incorrect." without saying which part was wrong.
- A portal page opened without signing in redirects to `login.php`; a page of another role redirects to the user's own dashboard.
- Passwords are stored with `password_hash()`; the session id changes at sign-in.

**US-02 Departments, courses, semesters (3 points)**
- Admin can list, search, add, edit and delete each entity.
- Department name and code, course name within a department, and semester number within a course are unique; duplicates show a friendly message.
- Deleting a department removes its courses and their semesters (cascade), after a confirmation dialog.

**US-03 Subjects (3 points)**
- A subject has class, unique code, name, credits and room type (lecture hall or laboratory).
- Credits are explained as "also = periods per week".

**US-04 Classrooms, labs, time slots (3 points)**
- A room has a unique name, capacity and type (Lecture Hall, Laboratory, Seminar Room).
- A time slot has a weekday (Mon-Sat), start and end; the same day and start cannot exist twice.

**US-05 Faculty and students with accounts (5 points)**
- Adding a faculty member or student creates the `users` row and the profile row in one transaction.
- E-mail must be valid and unique; the password must have 8+ characters with a letter and a number; on edit a blank password keeps the old one.
- Deleting the profile deletes the login account.

**US-06 Faculty-subject assignment (2 points)**
- The same faculty-subject pair cannot be added twice.
- The page explains that the generator uses the first faculty member listed for a subject.

**US-07 CSV import and promotion (5 points)**
- The admin can download a sample CSV with columns `name, email, password, roll_no, semester_id`.
- Valid rows are imported; each invalid row is reported with its line number and reason; one bad row does not stop the import.
- Promotion moves all students of one class to another class; old attendance is kept.

**US-08 Admin dashboard (3 points)**
- Shows counts of students, faculty, departments, courses, subjects, rooms, periods, pending leaves, pending bookings, open tickets, equipment and reset requests, each linking to its page.
- Shows attendance by class, a 10-day attendance trend, faculty workload and students per class without external chart libraries.

### Sprint 2 - Timetable and attendance

**US-09 Automatic timetable (13 points)**
- Each subject receives `min(credits, 5)` periods per week.
- No class, faculty member or room has two periods in one slot (also enforced by unique keys).
- The chosen room seats the whole class; lab subjects only go to laboratories; theory subjects use lecture halls first.
- Periods of one subject are spread over different days where possible.
- After running, the admin sees how many periods were placed, how many could not be placed and how many subjects have no faculty.
- With the demo data all 37 periods are placed.

**US-10 Manual timetable editing (5 points)**
- Adding a period checks: subject belongs to the class, faculty is assigned to the subject, room/faculty/class are free, room capacity, lab rule.
- Each refusal says exactly why, e.g. "This classroom is already used at Mon 09:00 by Dr. Meera Shah (...)".
- A single period, or a whole class's timetable, can be deleted after confirmation.

**US-11 Timetable views (5 points)**
- Day, Week and Month views with Prev, Today, Next and a date picker; week view shows real dates; month view links each date to its day view.
- Holidays show no lectures and are labelled.
- Admin can view by class, room or faculty; all views are printable.

**US-12 Attendance marking (5 points)**
- Faculty can only choose subjects assigned to them and only students of that subject's class are saved.
- Future dates and holidays are refused; dates older than the lock setting (default 7 days) are locked.
- Saving again updates the existing marks (no duplicates).

**US-13 Self check-in code (5 points)**
- Faculty start a random 6-digit code valid for 1-60 minutes for one subject (not on holidays).
- A student of that subject's class who enters the code in time is marked present once.
- After 5 wrong codes in 10 minutes the student must wait.

**US-14 Student attendance and planner (3 points)**
- Per subject: present, held, percentage with a bar, status against the minimum, and advice such as "You can miss 2 more class(es) and stay at 75%" or "Attend the next 3 class(es) in a row".
- A month calendar colours each day (all present, some absent, all absent, no class).

**US-15 Defaulter report and CSV (3 points)** - students below the minimum listed with class and percentage; CSV with one row per student and subject.

**US-16 Holidays (2 points)** - a holiday date is unique; timetable views, attendance marking and check-in respect it.

**US-17 Marks and notes (5 points)**
- Marks must be between 0 and the maximum; invalid values are skipped and counted in the message.
- Notes: allowed types only, 10 MB limit, stored under a random name, downloadable only by the admin, faculty of the subject and students of the class.

**US-18 Notices (3 points)** - admin targets everyone, all students, all faculty or one class; faculty target only their classes; authors can delete their own notices.

### Sprint 3 - Resources: booking, inventory, maintenance, substitution

**US-19 Room booking request (8 points)**
- Given a date, time range and number of people, the faculty member sees only rooms that seat enough people and are free for the whole period.
- A room is not free if it has a weekly lecture overlapping the period on that weekday (unless the date is a holiday) or an approved booking overlapping the period.
- Ranges that only touch (10:00 end, 10:00 start) do not clash.
- Past dates, dates more than 180 days ahead, end before start, blank title and attendees above capacity are refused with a clear message.
- A faculty request is saved as pending and all admins are notified; a faculty member can cancel own pending or approved future bookings.

**US-20 Booking approval (5 points)**
- Admin sees pending requests first, can add a note and approve or reject.
- Approval re-checks clashes; if another booking was approved meanwhile, approval is refused and the request stays pending.
- The requester is notified of the decision; admin bookings are approved immediately.

**US-21 Equipment inventory (5 points)**
- Item: unique asset tag, name, category, room (or store room), condition, purchase date, warranty end, cost, notes.
- Counts by condition are shown above the list.

**US-22 Report an issue (3 points)**
- Student and faculty choose a room and/or equipment item, priority and description.
- Choosing equipment fills the room automatically and marks a working item as "needs repair"; admins are notified.
- The reporter sees their tickets with status and the latest update.

**US-23 Ticket lifecycle (5 points)**
- Status open -> in progress -> resolved -> closed; resolving needs a "what was done" text.
- Asset condition follows: needs repair / under repair / working; retired items are never changed.
- The reporter is notified of every status change; the page shows average hours to fix.

**US-24 Leave (3 points)** - faculty apply with a valid date range and reason; admin approves or rejects with a note; faculty are notified; after approval the admin is taken to the substitution page.

**US-25 Substitutes (8 points)**
- For an approved leave the admin sees every lecture of that faculty member on each leave date, holidays skipped.
- Only faculty who are active, have no lecture in that slot, are not on approved leave that day and are not already substituting in that slot are offered; same department first, then lightest weekly load.
- Assigning notifies the substitute, who sees the duty on the dashboard; an assignment can be removed.

**US-26 Utilisation report (5 points)** - occupancy % per room (periods / weekly slots), bookings in the next 30 days, equipment count, open issues, rooms under 20 % used, equipment by category, warranties ending within 60 days, CSV export.

**US-27 Notifications (3 points)** - bell with unread count in the top bar; the notifications page lists the latest messages with links and marks them read.

### Sprint 4 - Security, testing and documentation

**US-28 Password reset (5 points)**
- The forgot-password page always shows the same message (no account discovery) and is limited to 5 requests per IP per hour.
- The admin generates a one-time link valid for 60 minutes; only its SHA-256 hash is stored; the raw link is shown once.
- The link works once; an expired or used link is refused; the new password must be strong.

**US-29 Brute-force and session protection (5 points)**
- 5 failed logins per e-mail or 20 per IP in 15 minutes block further attempts.
- Session cookie is HttpOnly and SameSite=Lax; idle sessions end after 30 minutes with a message.
- Security headers X-Frame-Options, X-Content-Type-Options and Referrer-Policy are sent.

**US-30 File and configuration protection (3 points)**
- `uploads/notes`, `config`, `src`, `includes`, `database`, `tests`, `docs` return 403 under Apache (`.htaccess`) and under `php -S` (`router.php`).
- Secrets live in git-ignored `config/local.php`; error details only with `APP_DEBUG`.

**US-31 Service layer and tests (8 points)**
- Business rules are in `src/Services` classes created through `Container`; pages use them.
- `php tests/run.php` runs at least 40 automated tests against a throw-away database and exits non-zero on failure.

**US-32 Activity log, search, backup (3 points)** - latest 200 actions with user and IP; search across students, faculty, subjects and rooms (2+ characters); one-click `.sql` backup.

**US-33 AI assistant (5 points)** - answers common questions from the user's own data with built-in rules; uses Claude only if an API key is configured; never shows other users' data; CSRF-protected JSON endpoint.

**US-34 Dark mode (1 point)** - a toggle in the top bar; choice remembered in the browser.

**US-35 Documentation (5 points)** - README with title, objective, stack, installation, execution, team; report in the university format; UML; data dictionary; test documentation; coding standards.

## 4. Sprint plan

| Sprint | Dates (2026) | Sprint goal | Stories | Points |
|---|---|---|---|---|
| Sprint 0 | 1 - 12 July | Requirement gathering, feasibility, design of database and UI, environment set-up | (analysis and design) | - |
| Sprint 1 | 13 July - 9 August | "An admin can sign in and set up the whole college: structure, people, rooms and slots." | US-01 to US-08 | 27 |
| Sprint 2 | 10 August - 13 September | "The college runs on a generated, clash-free timetable and attendance is recorded and analysed." | US-09 to US-18 | 49 |
| Sprint 3 | 14 September - 18 October | "Rooms, equipment and staff absences are managed as shared resources without clashes." | US-19 to US-27 | 45 |
| Sprint 4 | 19 October - 22 November | "The system is secure, tested and fully documented, ready for evaluation." | US-28 to US-35 | 35 |
| Buffer | 23 - 30 November | Bug fixing, rehearsal of the demonstration, final submission | - | - |

Average velocity across sprints 1-4: 39 points per sprint.

### Burn-down view (planned)

| End of | Points remaining |
|---|---|
| Sprint 0 | 156 |
| Sprint 1 | 129 |
| Sprint 2 | 80 |
| Sprint 3 | 35 |
| Sprint 4 | 0 |

## 5. Scrum events used

| Event | When | Output |
|---|---|---|
| Sprint planning | First day of each sprint (about 1 hour) | Sprint goal, selected stories, tasks per member |
| Daily stand-up | Three times a week (10 minutes, in person or chat) | What I did, what I will do, what blocks me |
| Sprint review | Last day of the sprint, with the internal guide when possible | Demonstration of the increment, feedback, backlog changes |
| Sprint retrospective | Right after the review (30 minutes) | One or two improvements for the next sprint |

## 6. Sprint review template

```text
Sprint review - Sprint <n>
Date: ____________   Attendees: ________________________________   Guide present: yes / no

Sprint goal: ______________________________________________________   Met: yes / partly / no

| Story | Demonstrated by | Accepted (Y/N) | Feedback |
|-------|-----------------|----------------|----------|
| US-xx |                 |                |          |

Automated tests: ___ passed / ___ failed      Manual cases executed: ___
Points planned: ___   Points completed: ___   Velocity: ___
New or changed backlog items:
- 
Decisions / actions (owner, due date):
- 
```

## 7. Sprint retrospective template

```text
Sprint retrospective - Sprint <n>          Date: ____________

What went well (keep doing)
- 
What did not go well (stop doing)
- 
What we will try next sprint (start doing)
- 
Action items
| Action | Owner | Due |
|--------|-------|-----|
|        |       |     |

Team mood (1-5): ___
```

### Example retrospective (Sprint 3)

| Keep | Stop | Start |
|---|---|---|
| Writing the clash rules as small service methods made them easy to test | Putting SQL for new features directly into page files | Writing the automated test before wiring a new rule into the page |
| Using the demo data to reproduce bugs quickly | Leaving manual test cases until the end of the sprint | Recording the manual test result the same day a feature is finished |
