# College Resource Management (PHP + MySQL)

Admin, faculty and student portals for timetables, classrooms, faculty workload, attendance and notes.

## Run it (XAMPP / WAMP / Laragon)
1. Copy this folder to `htdocs` (XAMPP) or `www` (WAMP/Laragon) as `college-resource-management`.
2. Start Apache and MySQL, open phpMyAdmin and **Import** `database/college_resource_management.sql`.
3. If your MySQL login is not `root` with an empty password, edit `config/db.php`.
4. Open `http://localhost/college-resource-management/`.

No XAMPP? From this folder run `php -S localhost:8000` and open `http://localhost:8000`. PHP 7.4 or newer with PDO MySQL is required.

## If you see an error
- Open `http://localhost/college-resource-management/check.php`. It checks every table and column and tells you exactly what is missing; fix it by importing `database/college_resource_management.sql` again.
- Errors now show the message with the file and line number instead of a blank page.
- Delete `check.php` when everything works.

## Demo logins (password for all: `password`)
| Role | Email |
|---|---|
| Admin | admin@college.test |
| Faculty | meera@college.test (also rahul@, nisha@, kiran@) |
| Student | aarav@student.test (also diya@, harsh@ ...) |

Change these passwords in Settings / Profile, and remove the demo-login box from `login.php` before real use.

## First steps as admin
1. Go to **Generate timetable** and click Generate. Demo subjects already have faculty assigned.
2. Open **Timetable** to see each class grid, then sign in as a faculty member to take attendance.

## What's new in this version
- **Timetable views:** Day, Week and Month with Prev / Today / Next buttons and a date picker (admin, faculty and student portals). Week view shows real dates; Month view is a calendar; click a date to open its Day view.
- **Admin timetable:** view by Class, Classroom or Faculty, add a period manually and delete single periods. The system blocks a second lecture in the same classroom at the same time (and double-books of a faculty member or class) and tells you who already has the slot.
- **Student attendance, day by day:** colour calendar for each month, per-day subject chips (P / A), that day's percentage and the running overall percentage. The dashboard also shows today's attendance.

## What's new in v8
- **AI assistant** (chat button on every page and an Assistant page): answers from your own data about attendance, classes, marks, notices, holidays (admin: counts, free rooms, defaulters). Works without any key. To let Claude write the answers, put your API key in `config/ai.php`.
- **Notices** (admin to everyone / one class; faculty to their classes), **Holidays** (block timetable and attendance), **Faculty leave requests** with admin approval.
- **Attendance code check-in**: faculty start a 6-digit code, students enter it to mark themselves present. **Attendance lock** (days editable, in Settings). **Attendance planner** for students (how many classes can be missed or must be attended).
- **Marks** (faculty enter, students and admin view), **Student feedback** on subjects (anonymous to faculty, averages for admin).
- **Admin tools**: dashboard charts, free-room finder, semester promotion, CSV student import, global search, activity log, database backup download.
- **Security**: login lockout after 5 wrong attempts in 15 minutes, activity log.
- **Dark mode** button in the top bar.

Existing database? Run `database/upgrade_v8.sql` in phpMyAdmin to add the new tables without losing data, or re-import the main SQL file for a fresh start.

## Features
- Departments, courses, semesters, subjects, classrooms, time slots, faculty and students (full add / edit / delete, search)
- Faculty-to-subject assignment
- Clash-free automatic timetable (faculty, room and class conflicts; room fits class size)
- Attendance marking, per-subject percentages, defaulter report, CSV export
- Faculty notes upload, student download
- Settings: college name, academic year, minimum attendance %
- CSRF protection, prepared statements, hashed passwords, role-based access

## Folders
`config` DB connection · `includes` shared layout and helpers · `assets` CSS/JS · `admin` `faculty` `student` portals · `database` SQL · `uploads/notes` uploaded files (PHP execution blocked) · `preview` static screenshot-style preview (open `preview/index.html`)
