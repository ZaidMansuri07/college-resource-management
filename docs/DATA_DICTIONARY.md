# Data Dictionary

**Project:** College Resource Management  
**Database:** `college_resource_management` (MariaDB 10.4 / MySQL 8 compatible, InnoDB, `utf8mb4_unicode_ci`)  
**Source of truth:** `database/college_resource_management.sql` (fresh install) and `database/upgrade_v9.sql` (upgrade of a v8 database).  
**Generated from:** `information_schema` of the running database (COLUMNS, KEY_COLUMN_USAGE, REFERENTIAL_CONSTRAINTS, STATISTICS), with descriptions written from the application code.

The database has **29 tables**. All tables use the InnoDB engine so that foreign keys and transactions are enforced. Every table except `settings` has an auto-increment integer surrogate key `id`.

## Conventions used in this document

| Notation | Meaning |
|---|---|
| PK | Primary key |
| UNI | Single-column unique key |
| UQ(a,b) | Composite unique key over the listed columns |
| IDX | Non-unique index (speeds up look-ups) |
| FK -> t.c | Foreign key referencing column c of table t, with its ON DELETE rule |
| Null = NO | Column is mandatory (NOT NULL) |
| Default `-` | No default value; the application always supplies a value |

Naming: tables are plural snake_case (`room_bookings`); foreign keys are `<singular>_id` (`classroom_id`); timestamps end in `_at`; dates end in `_date` or are short (`hdate`, `att_date`, `sub_date`); booleans are `TINYINT(1)` with `is_`/`needs_` prefixes.

## Table index

| # | Table | Group | Purpose |
|---|---|---|---|
| 1 | [`users`](#users) | Accounts and configuration | Login accounts for every person (admin, faculty, student). One row per person; role decides which portal they see. |
| 2 | [`settings`](#settings) | Accounts and configuration | Key/value application settings edited by the admin (college name, academic year, minimum attendance, attendance lock). |
| 3 | [`departments`](#departments) | Academic structure | Academic departments of the college (e.g. Computer Engineering). |
| 4 | [`courses`](#courses) | Academic structure | Programmes offered by a department (e.g. B.E. Computer Engineering). |
| 5 | [`semesters`](#semesters) | Academic structure | A semester of a course; used throughout the system as "the class" a student belongs to. |
| 6 | [`subjects`](#subjects) | Academic structure | Subjects taught in a semester; credits decide weekly periods and needs_lab decides the room type. |
| 7 | [`faculty`](#faculty) | Academic structure | Teaching-staff profile linked one-to-one with a users row of role faculty. |
| 8 | [`students`](#students) | Academic structure | Student profile linked one-to-one with a users row of role student; places the student in a semester (class). |
| 9 | [`faculty_subjects`](#faculty_subjects) | Academic structure | Which faculty member teaches which subject (many-to-many). The generator uses the first assignment. |
| 10 | [`classrooms`](#classrooms) | Rooms and scheduling | Physical rooms: lecture halls, laboratories and seminar rooms with seating capacity. |
| 11 | [`timeslots`](#timeslots) | Rooms and scheduling | Weekly teaching periods (day of week + start/end time) used by the timetable. |
| 12 | [`timetable`](#timetable) | Rooms and scheduling | Weekly timetable: one row is one period (class + subject + faculty + room + time slot). Unique keys forbid double-booking. |
| 13 | [`holidays`](#holidays) | Rooms and scheduling | College holidays; on these dates no lectures are shown, attendance cannot be marked and rooms are free for bookings. |
| 14 | [`attendance`](#attendance) | Teaching and learning | One attendance mark per student, subject and date (present/absent). |
| 15 | [`attendance_codes`](#attendance_codes) | Teaching and learning | Six-digit self check-in codes started by faculty, valid for a limited number of minutes on one date. |
| 16 | [`attendance_checkins`](#attendance_checkins) | Teaching and learning | Students who checked in with a code (one row per code and student). |
| 17 | [`marks`](#marks) | Teaching and learning | Marks obtained by a student in a named exam of a subject. |
| 18 | [`notes`](#notes) | Teaching and learning | Study material uploaded by faculty for a subject; the file itself is stored in uploads/notes under a random name. |
| 19 | [`notices`](#notices) | Teaching and learning | Notices posted by admin (everyone / students / faculty / one class) or by faculty (their classes). |
| 20 | [`feedback`](#feedback) | Teaching and learning | Student rating (1-5) and optional comment for a subject and its faculty member; one per student and subject. |
| 21 | [`leave_requests`](#leave_requests) | Staff leave and substitution | Leave applications from faculty with admin decision. |
| 22 | [`substitutions`](#substitutions) | Staff leave and substitution | Substitute faculty assigned to a timetable period on a specific date when the regular faculty member is on leave. |
| 23 | [`room_bookings`](#room_bookings) | Resource management | One-off room bookings for a date and time range, requested by faculty (pending) or made by admin (approved). |
| 24 | [`assets`](#assets) | Resource management | Equipment inventory: projectors, computers, ACs, lab instruments, with location, condition, warranty and cost. |
| 25 | [`maintenance_tickets`](#maintenance_tickets) | Resource management | Problems reported for a room or equipment item, moving open -> in_progress -> resolved/closed. |
| 26 | [`notifications`](#notifications) | Notifications, security and audit | In-app notifications shown under the Alerts bell in the top bar. |
| 27 | [`password_resets`](#password_resets) | Notifications, security and audit | Forgot-password requests and admin-issued one-time links; only the SHA-256 hash of the token is stored. |
| 28 | [`rate_limit_hits`](#rate_limit_hits) | Notifications, security and audit | Failed attempts per bucket and key (login per email and IP, wrong check-in codes, reset requests) for sliding-window rate limiting. |
| 29 | [`activity_log`](#activity_log) | Notifications, security and audit | Audit trail of important actions (sign-in, create/update/delete, bookings, tickets, backups) with IP address. |

## Accounts and configuration

### users

**Table 1.** Login accounts for every person (admin, faculty, student). One row per person; role decides which portal they see.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `name` | `varchar(120)` | NO | - | - | Full name shown in the portal |
| `email` | `varchar(150)` | NO | UNI | - | Sign-in e-mail address (unique) |
| `password` | `varchar(255)` | NO | - | - | Password hash from password_hash() (bcrypt by default); never plain text |
| `role` | `enum('admin','faculty','student')` | NO | - | - | Portal / permissions: admin, faculty or student |
| `status` | `enum('active','inactive')` | NO | - | `'active'` | Only active accounts can sign in or request a reset |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |

### settings

**Table 2.** Key/value application settings edited by the admin (college name, academic year, minimum attendance, attendance lock).

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `skey` | `varchar(60)` | NO | PK | - | Setting name: college_name, academic_year, min_attendance, attendance_lock_days |
| `svalue` | `varchar(255)` | NO | - | - | Setting value (stored as text) |

## Academic structure

### departments

**Table 3.** Academic departments of the college (e.g. Computer Engineering).

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `name` | `varchar(120)` | NO | UNI | - | Department name (unique) |
| `code` | `varchar(20)` | NO | UNI | - | Short code, e.g. CE (unique) |

### courses

**Table 4.** Programmes offered by a department (e.g. B.E. Computer Engineering).

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `department_id` | `int(11)` | NO | FK -> departments.id (ON DELETE CASCADE); UQ(department_id, name) | - | Department offering the course |
| `name` | `varchar(120)` | NO | - | - | Course name; unique within a department |
| `duration_years` | `tinyint(4)` | NO | - | `4` | Course length in years |

### semesters

**Table 5.** A semester of a course; used throughout the system as "the class" a student belongs to.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `course_id` | `int(11)` | NO | FK -> courses.id (ON DELETE CASCADE); UQ(course_id, number) | - | Course this semester belongs to |
| `number` | `tinyint(4)` | NO | - | - | Semester number; unique within a course |
| `name` | `varchar(60)` | NO | - | - | Display name, e.g. Semester 3 |

### subjects

**Table 6.** Subjects taught in a semester; credits decide weekly periods and needs_lab decides the room type.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `semester_id` | `int(11)` | NO | FK -> semesters.id (ON DELETE CASCADE) | - | Class (semester) that studies the subject |
| `code` | `varchar(20)` | NO | UNI | - | Subject code, e.g. CE301 (unique) |
| `name` | `varchar(150)` | NO | - | - | Subject name |
| `credits` | `tinyint(4)` | NO | - | `3` | Credits; also the number of weekly periods the generator places (max 5) |
| `needs_lab` | `tinyint(1)` | NO | - | `0` | 1 = practical subject that must be scheduled in a Laboratory |

### faculty

**Table 7.** Teaching-staff profile linked one-to-one with a users row of role faculty.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `user_id` | `int(11)` | NO | UNI; FK -> users.id (ON DELETE CASCADE) | - | Login account of the faculty member (one-to-one) |
| `department_id` | `int(11)` | YES | FK -> departments.id (ON DELETE SET NULL) | NULL | Home department; used to prefer same-department substitutes |
| `designation` | `varchar(80)` | YES | - | NULL | e.g. Professor, Assistant Professor |
| `phone` | `varchar(20)` | YES | - | NULL | Contact number |

### students

**Table 8.** Student profile linked one-to-one with a users row of role student; places the student in a semester (class).

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `user_id` | `int(11)` | NO | UNI; FK -> users.id (ON DELETE CASCADE) | - | Login account of the student (one-to-one) |
| `semester_id` | `int(11)` | NO | FK -> semesters.id (ON DELETE CASCADE) | - | Current class of the student; changed by semester promotion |
| `roll_no` | `varchar(30)` | NO | UNI | - | Enrolment / roll number (unique) |
| `phone` | `varchar(20)` | YES | - | NULL | Contact number |

### faculty_subjects

**Table 9.** Which faculty member teaches which subject (many-to-many). The generator uses the first assignment.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `faculty_id` | `int(11)` | NO | FK -> faculty.id (ON DELETE CASCADE); UQ(faculty_id, subject_id) | - | Faculty member |
| `subject_id` | `int(11)` | NO | FK -> subjects.id (ON DELETE CASCADE) | - | Subject taught; (faculty_id, subject_id) is unique |

## Rooms and scheduling

### classrooms

**Table 10.** Physical rooms: lecture halls, laboratories and seminar rooms with seating capacity.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `name` | `varchar(60)` | NO | UNI | - | Room name, e.g. LH-101 (unique) |
| `capacity` | `int(11)` | NO | - | `60` | Number of seats; must be at least the class size or booking attendees |
| `type` | `varchar(30)` | NO | - | `'Lecture Hall'` | Lecture Hall, Laboratory or Seminar Room |

### timeslots

**Table 11.** Weekly teaching periods (day of week + start/end time) used by the timetable.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `day` | `enum('Mon','Tue','Wed','Thu','Fri','Sat')` | NO | UQ(day, start_time) | - | Day of the week (Mon-Sat) |
| `start_time` | `time` | NO | - | - | Period start time; (day, start_time) is unique |
| `end_time` | `time` | NO | - | - | Period end time |

### timetable

**Table 12.** Weekly timetable: one row is one period (class + subject + faculty + room + time slot). Unique keys forbid double-booking.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `semester_id` | `int(11)` | NO | FK -> semesters.id (ON DELETE CASCADE); UQ(semester_id, timeslot_id) | - | Class attending; (semester_id, timeslot_id) unique = a class has one lecture per slot |
| `subject_id` | `int(11)` | NO | FK -> subjects.id (ON DELETE CASCADE) | - | Subject taught in the period |
| `faculty_id` | `int(11)` | NO | FK -> faculty.id (ON DELETE CASCADE); UQ(faculty_id, timeslot_id) | - | Faculty member; (faculty_id, timeslot_id) unique = no faculty double-booking |
| `classroom_id` | `int(11)` | NO | FK -> classrooms.id (ON DELETE CASCADE); UQ(classroom_id, timeslot_id) | - | Room used; (classroom_id, timeslot_id) unique = no room double-booking |
| `timeslot_id` | `int(11)` | NO | FK -> timeslots.id (ON DELETE CASCADE) | - | Weekly time slot |

### holidays

**Table 13.** College holidays; on these dates no lectures are shown, attendance cannot be marked and rooms are free for bookings.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `hdate` | `date` | NO | UNI | - | Holiday date (unique) |
| `title` | `varchar(120)` | NO | - | - | Holiday name |

## Teaching and learning

### attendance

**Table 14.** One attendance mark per student, subject and date (present/absent).

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `student_id` | `int(11)` | NO | FK -> students.id (ON DELETE CASCADE); UQ(student_id, subject_id, att_date) | - | Student marked |
| `subject_id` | `int(11)` | NO | FK -> subjects.id (ON DELETE CASCADE) | - | Subject of the lecture |
| `faculty_id` | `int(11)` | NO | FK -> faculty.id (ON DELETE CASCADE) | - | Faculty member who recorded the mark (or whose code was used) |
| `att_date` | `date` | NO | - | - | Lecture date; (student_id, subject_id, att_date) is unique |
| `status` | `enum('present','absent')` | NO | - | `'present'` | present or absent |

### attendance_codes

**Table 15.** Six-digit self check-in codes started by faculty, valid for a limited number of minutes on one date.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `faculty_id` | `int(11)` | NO | FK -> faculty.id (ON DELETE CASCADE) | - | Faculty member who started the code |
| `subject_id` | `int(11)` | NO | FK -> subjects.id (ON DELETE CASCADE) | - | Subject the code marks attendance for |
| `att_date` | `date` | NO | - | - | Date the code is valid on |
| `code` | `char(6)` | NO | - | - | Six-digit code from random_int(100000, 999999) |
| `expires_at` | `datetime` | NO | - | - | Code stops working after this time (1-60 minutes after creation) |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |

### attendance_checkins

**Table 16.** Students who checked in with a code (one row per code and student).

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `code_id` | `int(11)` | NO | FK -> attendance_codes.id (ON DELETE CASCADE); UQ(code_id, student_id) | - | Code that was entered |
| `student_id` | `int(11)` | NO | FK -> students.id (ON DELETE CASCADE) | - | Student who checked in; (code_id, student_id) is unique |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |

### marks

**Table 17.** Marks obtained by a student in a named exam of a subject.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `student_id` | `int(11)` | NO | FK -> students.id (ON DELETE CASCADE); UQ(student_id, subject_id, exam_name) | - | Student |
| `subject_id` | `int(11)` | NO | FK -> subjects.id (ON DELETE CASCADE) | - | Subject |
| `exam_name` | `varchar(60)` | NO | - | - | Exam name, e.g. Mid-1; (student_id, subject_id, exam_name) is unique |
| `marks` | `decimal(6,2)` | NO | - | - | Marks obtained (0 to max_marks) |
| `max_marks` | `decimal(6,2)` | NO | - | - | Maximum marks of the exam |

### notes

**Table 18.** Study material uploaded by faculty for a subject; the file itself is stored in uploads/notes under a random name.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `faculty_id` | `int(11)` | NO | FK -> faculty.id (ON DELETE CASCADE) | - | Uploader |
| `subject_id` | `int(11)` | NO | FK -> subjects.id (ON DELETE CASCADE) | - | Subject the material belongs to; decides which students may download it |
| `title` | `varchar(160)` | NO | - | - | Title shown to students |
| `description` | `text` | YES | - | NULL | Optional description |
| `file_name` | `varchar(255)` | NO | - | - | Random stored file name (16 hex characters + extension) inside uploads/notes |
| `original_name` | `varchar(255)` | NO | - | - | Original file name, used (sanitised) for the download |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |

### notices

**Table 19.** Notices posted by admin (everyone / students / faculty / one class) or by faculty (their classes).

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `author_id` | `int(11)` | NO | FK -> users.id (ON DELETE CASCADE) | - | User who posted the notice |
| `title` | `varchar(160)` | NO | - | - | Notice heading |
| `body` | `text` | NO | - | - | Notice text |
| `audience` | `enum('all','students','faculty','class')` | NO | - | `'all'` | all, students, faculty or class |
| `semester_id` | `int(11)` | YES | FK -> semesters.id (ON DELETE CASCADE) | NULL | Target class when audience = class, otherwise NULL |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |

### feedback

**Table 20.** Student rating (1-5) and optional comment for a subject and its faculty member; one per student and subject.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `student_id` | `int(11)` | NO | FK -> students.id (ON DELETE CASCADE); UQ(student_id, subject_id) | - | Student giving feedback (not shown to faculty) |
| `subject_id` | `int(11)` | NO | FK -> subjects.id (ON DELETE CASCADE) | - | Subject rated; (student_id, subject_id) is unique |
| `faculty_id` | `int(11)` | NO | FK -> faculty.id (ON DELETE CASCADE) | - | Faculty member rated (first assigned faculty of the subject) |
| `rating` | `tinyint(4)` | NO | - | - | Rating from 1 to 5 |
| `comment` | `varchar(255)` | YES | - | NULL | Optional comment (max 255 characters) |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |

## Staff leave and substitution

### leave_requests

**Table 21.** Leave applications from faculty with admin decision.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `faculty_id` | `int(11)` | NO | FK -> faculty.id (ON DELETE CASCADE) | - | Faculty member applying |
| `from_date` | `date` | NO | - | - | First day of leave |
| `to_date` | `date` | NO | - | - | Last day of leave (not before from_date) |
| `reason` | `varchar(255)` | NO | - | - | Reason given by the faculty member |
| `status` | `enum('pending','approved','rejected')` | NO | - | `'pending'` | pending, approved or rejected |
| `admin_note` | `varchar(255)` | YES | - | NULL | Optional note from the admin with the decision |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |

### substitutions

**Table 22.** Substitute faculty assigned to a timetable period on a specific date when the regular faculty member is on leave.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `timetable_id` | `int(11)` | NO | FK -> timetable.id (ON DELETE CASCADE); UQ(timetable_id, sub_date) | - | Timetable period being covered |
| `sub_date` | `date` | NO | - | - | Date of the covered lecture; (timetable_id, sub_date) is unique |
| `original_faculty_id` | `int(11)` | NO | FK -> faculty.id (ON DELETE CASCADE) | - | Faculty member on leave |
| `substitute_faculty_id` | `int(11)` | NO | FK -> faculty.id (ON DELETE CASCADE) | - | Faculty member covering the lecture |
| `leave_id` | `int(11)` | YES | FK -> leave_requests.id (ON DELETE SET NULL) | NULL | Approved leave request that caused the substitution |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |

## Resource management

### room_bookings

**Table 23.** One-off room bookings for a date and time range, requested by faculty (pending) or made by admin (approved).

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `classroom_id` | `int(11)` | NO | FK -> classrooms.id (ON DELETE CASCADE); IDX idx_booking_room_date(classroom_id, booking_date) | - | Room booked |
| `requested_by` | `int(11)` | NO | FK -> users.id (ON DELETE CASCADE) | - | User who requested the booking |
| `title` | `varchar(160)` | NO | - | - | Short title, e.g. Extra DBMS lecture |
| `purpose` | `varchar(255)` | YES | - | NULL | Optional longer purpose |
| `booking_date` | `date` | NO | - | - | Date of use (today up to 180 days ahead) |
| `start_time` | `time` | NO | - | - | Start time |
| `end_time` | `time` | NO | - | - | End time (after start_time) |
| `attendees` | `int(11)` | NO | - | `1` | Expected number of people; must not exceed room capacity |
| `status` | `enum('pending','approved','rejected','cancelled')` | NO | - | `'pending'` | pending, approved, rejected or cancelled |
| `admin_note` | `varchar(255)` | YES | - | NULL | Optional note from the admin with the decision |
| `decided_by` | `int(11)` | YES | FK -> users.id (ON DELETE SET NULL) | NULL | Admin who approved or rejected (or the admin who booked directly) |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |

### assets

**Table 24.** Equipment inventory: projectors, computers, ACs, lab instruments, with location, condition, warranty and cost.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `asset_tag` | `varchar(40)` | NO | UNI | - | Inventory tag printed on the item (unique) |
| `name` | `varchar(120)` | NO | - | - | Name or model |
| `category` | `varchar(60)` | NO | - | - | Projector, Smart board, Computer, Air conditioner, Networking, Audio, Lab instrument, Furniture or Other |
| `classroom_id` | `int(11)` | YES | FK -> classrooms.id (ON DELETE SET NULL) | NULL | Room where the item is installed; NULL = store room |
| `status` | `enum('working','needs_repair','under_repair','retired')` | NO | - | `'working'` | Condition: working, needs_repair, under_repair or retired; updated automatically by maintenance tickets |
| `purchase_date` | `date` | YES | - | NULL | Purchase date |
| `warranty_until` | `date` | YES | - | NULL | Warranty end date; items ending within 60 days are listed in the utilisation report |
| `cost` | `decimal(10,2)` | YES | - | NULL | Purchase cost in rupees |
| `notes` | `varchar(255)` | YES | - | NULL | Free-text notes |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |

### maintenance_tickets

**Table 25.** Problems reported for a room or equipment item, moving open -> in_progress -> resolved/closed.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `classroom_id` | `int(11)` | YES | FK -> classrooms.id (ON DELETE SET NULL) | NULL | Room with the problem (taken from the asset if not given) |
| `asset_id` | `int(11)` | YES | FK -> assets.id (ON DELETE SET NULL) | NULL | Equipment item with the problem (optional) |
| `reported_by` | `int(11)` | NO | FK -> users.id (ON DELETE CASCADE) | - | User who reported the problem |
| `title` | `varchar(160)` | NO | - | - | Short description of the problem |
| `description` | `text` | YES | - | NULL | Optional details |
| `priority` | `enum('low','medium','high')` | NO | - | `'medium'` | low, medium or high |
| `status` | `enum('open','in_progress','resolved','closed')` | NO | IDX idx_ticket_status(status) | `'open'` | open, in_progress, resolved or closed |
| `assigned_to` | `varchar(120)` | YES | - | NULL | Technician or vendor the admin assigned (free text) |
| `resolution` | `varchar(255)` | YES | - | NULL | What was done; required before resolving or closing |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |
| `resolved_at` | `datetime` | YES | - | NULL | When the ticket was first resolved/closed; used for average time-to-fix |

## Notifications, security and audit

### notifications

**Table 26.** In-app notifications shown under the Alerts bell in the top bar.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `user_id` | `int(11)` | NO | FK -> users.id (ON DELETE CASCADE); IDX idx_notif_user(user_id, is_read) | - | Recipient |
| `message` | `varchar(255)` | NO | - | - | Notification text |
| `link` | `varchar(255)` | YES | - | NULL | Relative page inside the app to open, e.g. faculty/bookings.php |
| `is_read` | `tinyint(1)` | NO | - | `0` | 0 = unread (counted on the bell), 1 = read |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |

### password_resets

**Table 27.** Forgot-password requests and admin-issued one-time links; only the SHA-256 hash of the token is stored.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `user_id` | `int(11)` | NO | FK -> users.id (ON DELETE CASCADE) | - | Account to reset |
| `token_hash` | `char(64)` | YES | IDX idx_reset_token(token_hash) | NULL | SHA-256 hash of the one-time token; cleared after use |
| `status` | `enum('requested','issued','used','closed')` | NO | - | `'requested'` | requested (by user), issued (link generated), used, closed |
| `expires_at` | `datetime` | YES | - | NULL | Link expiry (60 minutes after issue) |
| `used_at` | `datetime` | YES | - | NULL | When the new password was set |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |

### rate_limit_hits

**Table 28.** Failed attempts per bucket and key (login per email and IP, wrong check-in codes, reset requests) for sliding-window rate limiting.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `bucket` | `varchar(40)` | NO | IDX idx_rate(bucket, hit_key, created_at) | - | What is limited: login, login-ip, checkin, reset-request |
| `hit_key` | `varchar(190)` | NO | - | - | Lower-cased key: e-mail, IP address or student id |
| `created_at` | `datetime` | NO | - | - | Time of the failed attempt (sliding window start) |

### activity_log

**Table 29.** Audit trail of important actions (sign-in, create/update/delete, bookings, tickets, backups) with IP address.

| Field | Type | Null | Key / Constraint | Default | Description |
|---|---|---|---|---|---|
| `id` | `int(11)` | NO | PK; AUTO_INCREMENT | - | Surrogate primary key |
| `user_id` | `int(11)` | YES | FK -> users.id (ON DELETE SET NULL) | NULL | User who acted; NULL if the user was deleted |
| `action` | `varchar(60)` | NO | - | - | Short action name, e.g. login, booking, ticket, backup |
| `detail` | `varchar(255)` | YES | - | NULL | Human-readable detail |
| `ip` | `varchar(45)` | YES | - | NULL | Client IP address (IPv4 or IPv6) |
| `created_at` | `timestamp` | NO | - | `current_timestamp()` | Date and time the row was created |

## Relationship summary

| Child table . column | Parent table | On delete |
|---|---|---|
| `activity_log.user_id` | `users` | SET NULL |
| `assets.classroom_id` | `classrooms` | SET NULL |
| `attendance.student_id` | `students` | CASCADE |
| `attendance.subject_id` | `subjects` | CASCADE |
| `attendance.faculty_id` | `faculty` | CASCADE |
| `attendance_checkins.code_id` | `attendance_codes` | CASCADE |
| `attendance_checkins.student_id` | `students` | CASCADE |
| `attendance_codes.faculty_id` | `faculty` | CASCADE |
| `attendance_codes.subject_id` | `subjects` | CASCADE |
| `courses.department_id` | `departments` | CASCADE |
| `faculty.user_id` | `users` | CASCADE |
| `faculty.department_id` | `departments` | SET NULL |
| `faculty_subjects.faculty_id` | `faculty` | CASCADE |
| `faculty_subjects.subject_id` | `subjects` | CASCADE |
| `feedback.student_id` | `students` | CASCADE |
| `feedback.subject_id` | `subjects` | CASCADE |
| `feedback.faculty_id` | `faculty` | CASCADE |
| `leave_requests.faculty_id` | `faculty` | CASCADE |
| `maintenance_tickets.classroom_id` | `classrooms` | SET NULL |
| `maintenance_tickets.asset_id` | `assets` | SET NULL |
| `maintenance_tickets.reported_by` | `users` | CASCADE |
| `marks.student_id` | `students` | CASCADE |
| `marks.subject_id` | `subjects` | CASCADE |
| `notes.faculty_id` | `faculty` | CASCADE |
| `notes.subject_id` | `subjects` | CASCADE |
| `notices.author_id` | `users` | CASCADE |
| `notices.semester_id` | `semesters` | CASCADE |
| `notifications.user_id` | `users` | CASCADE |
| `password_resets.user_id` | `users` | CASCADE |
| `room_bookings.classroom_id` | `classrooms` | CASCADE |
| `room_bookings.requested_by` | `users` | CASCADE |
| `room_bookings.decided_by` | `users` | SET NULL |
| `semesters.course_id` | `courses` | CASCADE |
| `students.user_id` | `users` | CASCADE |
| `students.semester_id` | `semesters` | CASCADE |
| `subjects.semester_id` | `semesters` | CASCADE |
| `substitutions.timetable_id` | `timetable` | CASCADE |
| `substitutions.original_faculty_id` | `faculty` | CASCADE |
| `substitutions.substitute_faculty_id` | `faculty` | CASCADE |
| `substitutions.leave_id` | `leave_requests` | SET NULL |
| `timetable.semester_id` | `semesters` | CASCADE |
| `timetable.subject_id` | `subjects` | CASCADE |
| `timetable.faculty_id` | `faculty` | CASCADE |
| `timetable.classroom_id` | `classrooms` | CASCADE |
| `timetable.timeslot_id` | `timeslots` | CASCADE |

Rules behind the ON DELETE choices:

- **CASCADE** where the child has no meaning without the parent (a student's attendance, a subject's timetable periods, a user's notifications).
- **SET NULL** where history should survive the parent (an activity-log line after the user is deleted, an asset moved to the store room when its classroom is deleted, a ticket that outlives the asset, a substitution whose leave row is removed, the deciding admin of a booking).
- `rate_limit_hits` and `settings` are deliberately independent (no foreign keys): rate-limit keys may be e-mail addresses that do not exist.

## Business rules enforced by the database

| Rule | How it is enforced |
|---|---|
| A classroom holds one lecture per time slot | `timetable` UQ(classroom_id, timeslot_id) |
| A faculty member teaches one lecture per time slot | `timetable` UQ(faculty_id, timeslot_id) |
| A class attends one lecture per time slot | `timetable` UQ(semester_id, timeslot_id) |
| One attendance mark per student, subject and day | `attendance` UQ(student_id, subject_id, att_date) |
| One mark per student, subject and exam | `marks` UQ(student_id, subject_id, exam_name) |
| One substitute per period and date | `substitutions` UQ(timetable_id, sub_date) |
| A student checks in once per code | `attendance_checkins` UQ(code_id, student_id) |
| One feedback per student and subject | `feedback` UQ(student_id, subject_id) |
| Unique e-mail, roll number, subject code, room name, asset tag, holiday date | single-column UNIQUE keys |
| Allowed status values | `ENUM` columns (`users.role`, `room_bookings.status`, `assets.status`, `maintenance_tickets.status`, ...) |

Rules that need more than one row (booking clashes against the timetable and holidays, room capacity versus class size, lab subjects only in laboratories, substitute availability, attendance lock) are enforced in the service layer (`src/Services`) and are covered by the automated tests (see [TEST_CASES.md](TEST_CASES.md)).
