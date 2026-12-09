<div align="center">

# COLLEGE RESOURCE MANAGEMENT

### A Web-Based System for Timetabling, Room Booking, Equipment Maintenance, Substitution and Attendance Management

<br>

**A Project Report submitted in partial fulfilment of the requirements of the course**

**User Defined Project - I (UDP-1)**  
**Course Code: 250121509**

**Master of Computer Applications (Integrated) - Semester V**

<br>

**Submitted by**

| Name | Enrollment No. |
|---|---|
| [Student Name 1] | [Enrollment No.] |
| [Student Name 2] | [Enrollment No.] |
| [Student Name 3] | [Enrollment No.] |

<br>

**Under the guidance of**  
[Internal Guide Name]  
[Designation], [Department]

<br>

**LJ University (Lok Jagruti Kendra University)**  
Ahmedabad, Gujarat, India

**Academic Year 2026-27**

</div>

---

## Certificate

This is to certify that the project report entitled **"College Resource Management"** submitted by **[Student Name 1] ([Enrollment No.])**, **[Student Name 2] ([Enrollment No.])** and **[Student Name 3] ([Enrollment No.])** in partial fulfilment of the requirements of the course *User Defined Project - I* (course code 250121509) of the Master of Computer Applications (Integrated), Semester V, at LJ University, is a record of bona fide work carried out by them under my supervision and guidance during the academic year 2026-27. The work embodied in this report has not been submitted elsewhere for the award of any other degree or diploma.

<br>

| | |
|---|---|
| **Internal Guide** | **Head of Department** |
| [Guide Name] | [HOD Name] |
| [Designation] | [Designation] |
| Signature: ____________ | Signature: ____________ |
| Date: ____________ | Date: ____________ |

---

## Declaration

We hereby declare that the project report entitled "College Resource Management" is the result of our own work carried out under the guidance of [Guide Name]. Wherever we have used material from other sources, it has been acknowledged in the bibliography. AI tools used during development are disclosed in Section 5.4. We understand the code submitted and are able to explain every part of it.

| Name | Enrollment No. | Signature |
|---|---|---|
| [Student Name 1] | [Enrollment No.] | |
| [Student Name 2] | [Enrollment No.] | |
| [Student Name 3] | [Enrollment No.] | |

Place: Ahmedabad  Date: ____________

---

## Acknowledgement

We express our sincere gratitude to our internal guide, **[Guide Name]**, for continuous guidance, timely reviews and valuable suggestions at every stage of this project, from the first requirement discussion to the final demonstration. We are thankful to **[HOD Name]**, Head of the Department, and to the faculty members of the MCA programme at LJ University for providing the academic environment, laboratory facilities and encouragement that made this work possible.

We also thank the members of the college office and the teaching staff who patiently answered our questions about how timetables are prepared, how rooms are reserved and how equipment faults are reported today; their experience shaped the requirements of this system. Finally, we thank our families and friends for their support and understanding throughout the semester.

[Student Name 1]  
[Student Name 2]  
[Student Name 3]

---

## Abstract

Colleges share a limited set of physical and human resources - lecture halls, laboratories, seminar rooms, projectors, computers and teaching staff - among many classes. In most institutions these resources are still managed with spreadsheets, paper registers, notice boards and telephone calls. As a result, rooms are double-booked or left idle, laboratory subjects are scheduled in ordinary classrooms, broken equipment remains unreported or unrepaired for weeks, lectures are lost when a faculty member is on leave, and attendance shortages are discovered only at the end of the term.

**College Resource Management** is a web-based, role-based information system that brings these activities together in a single relational database with three portals: Admin, Faculty and Student. Its central feature is an automatic, clash-free timetable generator that schedules every subject for as many periods as its credits while guaranteeing that no class, faculty member or room is used twice in the same time slot, that every room seats the whole class and that practical subjects are placed only in laboratories. Around the timetable the system provides date-based room booking with approval and automatic clash detection against lectures, holidays and other bookings; an equipment inventory with warranty tracking; maintenance tickets whose lifecycle automatically updates the condition of the equipment; leave management with automatic discovery of affected lectures and a list of truly free substitute faculty; a resource utilisation report; attendance marking with self check-in codes, an attendance lock and a planner that tells each student how many classes can still be missed; marks, notes, notices, holidays, in-app notifications and an optional AI assistant.

The system is implemented in PHP 8.2 and MariaDB 10.4 (MySQL 8 compatible) without any framework, using HTML, CSS and vanilla JavaScript on the client. Business rules are implemented in an object-oriented service layer (Singleton database access, a registry/dependency-injection container and constructor-injected services), while page scripts remain thin. Security follows OWASP recommendations: prepared statements, output escaping, CSRF tokens, password hashing, sliding-window rate limiting of sign-in and check-in, session idle timeout, hashed one-time password-reset tokens and protected upload storage. The database consists of 29 normalised tables. Correctness was verified with 42 automated unit and integration tests - all passing - and with manual system tests in the browser. The project was developed iteratively in four Scrum-style sprints during July to November 2026.

**Keywords:** resource management, timetable generation, constraint satisfaction, room booking, maintenance tracking, PHP, MySQL, web application security.

---

## Table of Contents

| No. | Title |
|---|---|
| | Certificate, Declaration, Acknowledgement, Abstract |
| | List of Figures, List of Tables |
| **1** | **Introduction** |
| 1.1 | Existing System |
| 1.2 | Need for the New System |
| 1.3 | Objective of the New System |
| 1.4 | Problem Definition |
| 1.5 | Core Components |
| 1.6 | Project Profile |
| 1.7 | Assumptions and Constraints |
| 1.8 | Advantages and Limitations |
| **2** | **Project Planning** |
| 2.1 | Team Details and Roles |
| 2.2 | Proposed Timeline (Gantt Chart) |
| **3** | **Requirement Determination and Analysis** |
| 3.1 | Requirement Determination |
| 3.2 | Targeted Users |
| **4** | **System Design** |
| 4.1 | Use Case Diagram |
| 4.2 | Class Diagram |
| 4.3 | Interaction Diagram |
| 4.4 | Activity Diagram |
| 4.5 | Data Dictionary |
| **5** | **Development** |
| 5.1 | Development Approach |
| 5.2 | Coding Standards Followed |
| 5.3 | GitHub Repository Details |
| 5.4 | AI Tools, Libraries and APIs Used |
| 5.5 | Screenshots and Implementation Details |
| **6** | **Proposed Enhancements** |
| **7** | **Conclusion** |
| **8** | **Bibliography** |

---

## List of Figures

| Figure | Title | Section |
|---|---|---|
| 2.1 | Proposed timeline (Gantt chart) | 2.2 |
| 4.1 | Use case diagram | 4.1 |
| 4.2 | Component / package diagram | 4.2 |
| 4.3 | Class diagram of the service layer | 4.2 |
| 4.4 | Sequence diagram: room booking request and approval | 4.3 |
| 4.5 | Sequence diagram: sign-in with rate limiting | 4.3 |
| 4.6 | Sequence diagram: maintenance ticket lifecycle | 4.3 |
| 4.7 | Sequence diagram: forgot password with one-time link | 4.3 |
| 4.8 | State diagram: room booking and maintenance ticket | 4.3 |
| 4.9 | Activity diagram: automatic timetable generation | 4.4 |
| 4.10 | Activity diagram: room booking approval | 4.4 |
| 4.11 | Activity diagram: student self check-in | 4.4 |
| 4.12 | Entity-relationship diagram | 4.5 |
| 5.1 - 5.8 | Application screenshots (sign-in, dashboard, timetable, bookings, equipment, maintenance, utilisation, substitutions) | 5.5 |

## List of Tables

| Table | Title | Section |
|---|---|---|
| 1.1 | Problems of the existing system | 1.1 |
| 1.2 | Core components | 1.5 |
| 1.3 | Project profile | 1.6 |
| 2.1 | Team details and roles | 2.1 |
| 2.2 | Timeline in tabular form | 2.2 |
| 3.1 | Functional requirements | 3.1 |
| 3.2 | Non-functional requirements | 3.1 |
| 3.3 | Fact-finding techniques | 3.1 |
| 3.4 | Feasibility summary | 3.1 |
| 3.5 | Targeted users | 3.2 |
| 4.1 | Actors | 4.1 |
| 4.2 | Class responsibilities | 4.2 |
| 4.3 | Database tables and key fields | 4.5 |
| 5.1 | Sprint summary | 5.1 |
| 5.2 | Commit history | 5.3 |
| 5.3 | Tools, libraries and APIs | 5.4 |
| 5.4 | Automated test summary | 5.5 |

---

# Chapter 1. Introduction

Educational institutions are, among other things, resource-allocation systems. Every week a college must decide which class meets in which room at which time with which teacher; every day it must decide who may use a free seminar hall for an extra lecture, which projector must be repaired first and who will take the lecture of a colleague on leave. The quality of these decisions directly affects teaching: a clash in the timetable wastes a period for sixty students, a broken projector in the only large hall cancels a guest lecture, and an unnoticed attendance shortage can cost a student an examination. This project, **College Resource Management**, is a web application that supports these decisions with a shared database, enforced rules and timely information for administrators, faculty and students.

The application was developed as the User Defined Project - I of the MCA (Integrated) programme. The project started from an earlier academic-management prototype (timetable, attendance and notes) and was extended, during this semester, into a resource-management system with room booking, equipment inventory, maintenance tracking, substitution planning, utilisation reporting, a tested object-oriented service layer and stronger security.

## 1.1 Existing System

The study of the existing system was based on discussions with the college office, faculty members and students, on the forms and registers they use, and on our own experience as students. In the existing (largely manual) system the following practices are common:

1. **Timetable preparation in spreadsheets.** A timetable coordinator prepares one sheet per class at the beginning of the semester. Teacher availability, room sizes and laboratory requirements are kept in the coordinator's head or in separate sheets. Clashes - the same teacher in two classes at once, or two classes in the same room - are found by visual inspection and are often discovered only when the semester has started.
2. **Room reservation by informal request.** A faculty member who needs a room for an extra lecture, a test or an event asks the office or simply looks for an empty room. There is no single record of reservations, so two groups can arrive at the same room, while other rooms remain idle.
3. **Equipment records in registers.** Projectors, computers, smart boards, air conditioners and laboratory instruments are listed in a stock register maintained by the store. The register does not show the current condition of an item, where it is installed or when its warranty ends.
4. **Verbal fault reporting.** When a projector fails, the faculty member tells the office or a technician. Nobody knows how many faults are open, how long repairs take, or whether the fault was ever fixed. Warranty repairs are missed because the warranty date is not known.
5. **Leave and substitution by telephone.** When a teacher is on leave, the head of department looks at the printed timetable, finds the lectures that will be missed and phones colleagues to find someone free. Lectures are frequently cancelled instead.
6. **Attendance on paper.** Attendance is taken on paper or in a spreadsheet and entered later. Students do not know their own percentage until a defaulter list is displayed near the end of the term.
7. **Notices on boards and messaging groups.** Notices are pinned on boards or posted in chat groups, without targeting and without a permanent record.

| No. | Problem in the existing system | Consequence |
|---|---|---|
| 1 | Manual timetable without automatic clash checking | Double-booked teachers and rooms, rework, lost periods |
| 2 | No room-capacity or room-type rule | Large classes in small rooms, practical subjects in lecture halls |
| 3 | No central room reservation | Conflicting use, idle rooms, disputes |
| 4 | No live equipment inventory | Unknown condition and location, missed warranty claims |
| 5 | Verbal fault reporting | Faults forgotten, no accountability, no repair-time statistics |
| 6 | Manual substitution | Cancelled lectures, time lost on phone calls |
| 7 | Late attendance information | Students discover shortages too late to recover |
| 8 | Scattered records | No reports on utilisation, workload or trends |

**Table 1.1** Problems of the existing system

## 1.2 Need for the New System

The problems above share a root cause: information about resources is scattered and the rules for using them are applied by people, not by the system. A new system is needed because:

- **Rules must be enforced, not remembered.** A room can hold only one lecture at a time; a teacher cannot be in two places; a class of 60 cannot use a 40-seat room; a practical subject needs a laboratory. These rules are simple to state but hard to check by hand across dozens of classes and hundreds of periods. A computer can check them every time.
- **Resources are shared across roles.** The admin owns the rooms, faculty use them, and students are affected by every change. A shared, role-based system lets each group see what it needs and act within its permissions.
- **Timeliness matters.** A substitute must be found before the lecture, a broken projector must be repaired before the next class, and a student must know about an attendance shortage while it can still be corrected. In-app notifications and dashboards deliver this information immediately.
- **Decisions need data.** Questions such as "Which rooms are under-used?", "How long do repairs take?", "Which warranties expire next month?" or "Which faculty member carries the highest load?" can only be answered when the data is recorded systematically.
- **Security and accountability.** Attendance and marks are sensitive records. A proper system authenticates users, restricts each role, logs important actions and protects against common web attacks.

## 1.3 Objective of the New System

The objectives of College Resource Management are:

1. To maintain the academic structure (departments, courses, semesters, subjects) and the people (faculty, students) in one consistent relational database.
2. To **generate a clash-free weekly timetable automatically**, respecting faculty, room and class availability, room capacity, laboratory requirements and the number of periods implied by subject credits, and to allow controlled manual adjustment with clear conflict messages.
3. To **manage rooms as bookable resources**: let faculty find rooms free on a given date and time, request them, and let the admin approve requests with automatic clash checks against the timetable, holidays and other bookings.
4. To keep an **equipment inventory** with location, condition, warranty and cost, and to manage **maintenance tickets** through a defined lifecycle that also keeps the equipment condition up to date.
5. To manage **faculty leave** and to **assign substitute faculty** who are genuinely free for each missed lecture.
6. To record **attendance** efficiently (including self check-in with a short-lived code), prevent late manipulation through an attendance lock, and give each student a personal **attendance plan**.
7. To record marks, share notes securely, publish targeted notices and declare holidays.
8. To provide **reports and dashboards**: defaulters, faculty workload, room occupancy, equipment status, warranty alerts and repair times, with CSV export.
9. To **secure** the application against the most common web-application risks and to keep an audit trail.
10. To build the system in a **maintainable and testable** way so that the rules are verified by automated tests.

## 1.4 Problem Definition

*Design and implement a secure, role-based web application for a college that (a) allocates classes, subjects and faculty to rooms and weekly time slots without any faculty, room or class conflict while respecting room capacity and room type; (b) allows one-off room bookings for specific dates and times only when the room is genuinely free; (c) records equipment and tracks every reported fault until it is resolved; (d) identifies lectures affected by approved leave and proposes only free substitute faculty; and (e) records attendance and academic information for students - using commonly available, low-cost technology (PHP and MySQL on XAMPP) so that the college can run it on its existing infrastructure.*

The core computational problem is a form of **constraint satisfaction**. For the weekly timetable, each placement of a period `(class, subject, faculty, room, slot)` must satisfy:

- **Hard constraints:** one lecture per class per slot; one lecture per faculty member per slot; one lecture per room per slot; room capacity >= class strength; practical (lab) subjects only in rooms of type *Laboratory*; each subject receives `min(credits, 5)` periods per week; the faculty member must be assigned to the subject.
- **Soft constraints:** periods of the same subject should fall on different days; theory subjects should use lecture halls before laboratories; the smallest suitable room should be used so that large rooms stay available.

For date-based room bookings, the problem is an **interval-overlap** check: a requested interval `[s, e)` on date `d` in room `r` is acceptable only if it does not overlap any weekly lecture of room `r` on the weekday of `d` (unless `d` is a holiday) and does not overlap any approved booking of room `r` on `d`.

## 1.5 Core Components

| No. | Component | Description |
|---|---|---|
| 1 | Authentication and access control | Sign-in, sign-out, role-based portals, rate limiting, session timeout, forgot/reset password |
| 2 | Academic master data | Departments, courses, semesters, subjects, faculty, students, faculty-subject assignment, holidays, CSV import, semester promotion |
| 3 | Resource master data | Classrooms and laboratories with capacity and type, weekly time slots |
| 4 | Timetable engine | Automatic greedy generator, conflict checker, manual editing, Day/Week/Month views by class, room and faculty |
| 5 | Room booking | Free-room finder by slot and by date, booking requests, approval with re-check, cancellation |
| 6 | Equipment inventory | Assets with tag, category, location, condition, purchase date, warranty and cost |
| 7 | Maintenance management | Ticket reporting by any user, lifecycle open/in progress/resolved/closed, automatic asset condition, statistics |
| 8 | Leave and substitution | Leave application and approval, affected-lecture discovery, available-substitute search, assignment and duties |
| 9 | Attendance | Marking with lock period and holiday rule, self check-in codes, planner, defaulter report, CSV export |
| 10 | Academic communication | Marks, notes with protected downloads, notices, feedback |
| 11 | Reports and analytics | Dashboards with charts, faculty workload, classroom usage, resource utilisation, warranty alerts |
| 12 | Notifications and assistant | In-app notifications; AI assistant answering from the user's own data (optionally using Claude) |
| 13 | Administration utilities | Settings, activity log, global search, database backup, health check |

**Table 1.2** Core components

## 1.6 Project Profile

| Attribute | Details |
|---|---|
| Project title | College Resource Management |
| Project type | Web application (three-portal, role-based information system) |
| Course | User Defined Project - I (UDP-1), course code 250121509 |
| Programme | Master of Computer Applications (Integrated), Semester V |
| University | LJ University (Lok Jagruti Kendra University), Ahmedabad |
| Academic year | 2026-27 |
| Duration | July 2026 - November 2026 (about 20 weeks) |
| Team size | [n] members (see Section 2.1) |
| Internal guide | [Guide Name] |
| Front end | HTML5, CSS3, vanilla JavaScript |
| Back end | PHP 8.2 (procedural pages plus object-oriented service layer, namespace `App\`) |
| Database | MariaDB 10.4 / MySQL 8, InnoDB, 29 tables |
| Web server | Apache 2.4 (XAMPP) or PHP built-in server |
| Optional external API | Anthropic Claude Messages API (AI assistant) |
| Development tools | Visual Studio Code, XAMPP, phpMyAdmin, Git, GitHub, Google Chrome DevTools, Claude (AI coding assistant) |
| Development methodology | Agile, iterative (four Scrum-style sprints) |
| Testing | 49 automated unit and integration tests (custom xUnit-style runner) plus manual system tests |
| Size (approximate) | about 4,700 lines of PHP application code, 640 lines of tests, 670 lines of SQL, 370 lines of CSS/JS; 119 files under version control |
| Users | Admin, Faculty, Student |

**Table 1.3** Project profile

## 1.7 Assumptions and Constraints

**Assumptions**

1. The college follows a weekly repeating timetable; the same set of time slots (for example six one-hour periods from 09:00 to 16:00, Monday to Friday in the demo data) applies to all classes.
2. A "class" is identified by a semester of a course (for example *B.E. Computer Engineering - Semester 3*); all students of a semester attend the same lectures. Divisions or batches within a semester are modelled, if needed, as separate semesters.
3. The number of weekly periods of a subject equals its credits, capped at five.
4. Each subject is taught by one main faculty member per class; when several are assigned, the first assignment is used by the generator.
5. Every user has a unique e-mail address and access to a web browser on the college network or the internet.
6. The admin verifies a person's identity (in person or by phone) before issuing a password-reset link, because the college may not have an e-mail server configured.
7. Room capacities and types recorded in the system are accurate.

**Constraints**

1. **Technology:** the system must run on a standard XAMPP installation (PHP and MariaDB) without additional packages, Composer or Node.js, because the target environment is the college's existing Windows computers.
2. **Cost:** only free and open-source software is used; the optional AI feature must work without a paid key.
3. **Time:** the project had to be designed, built, tested and documented within one semester by a student team.
4. **Network:** the AI assistant needs internet access only when Claude is enabled; everything else works on a local network.
5. **Scale:** the greedy timetable algorithm is designed for a single college (tens of classes, hundreds of periods), not for a whole university.
6. **Regulation and privacy:** attendance and marks are personal data; access must be limited to the people concerned.

## 1.8 Advantages and Limitations

**Advantages**

1. **Clash-free scheduling by construction.** The generator never places a period that would double-book a class, teacher or room, and the database itself enforces the same rule with unique keys, so even manual edits cannot create a clash.
2. **Better use of rooms.** Date-based room booking with automatic clash detection, a free-room finder and an occupancy report make idle rooms visible and usable.
3. **Equipment accountability.** Every fault is a ticket with a reporter, priority, assignee, resolution and timestamps; the equipment condition updates itself; the average repair time and expiring warranties are reported.
4. **Fewer lost lectures.** Substitutes are proposed automatically from faculty who are actually free in that slot and on that date, preferring the same department and the lightest load.
5. **Students stay informed.** The attendance planner tells each student exactly how many classes can still be missed, or how many must be attended in a row, to meet the minimum requirement.
6. **Faster attendance.** Self check-in with a six-digit code reduces roll-call time; an attendance lock prevents late changes.
7. **Security.** The application applies OWASP-recommended controls (prepared statements, escaping, CSRF tokens, hashing, rate limiting, secure sessions, protected uploads).
8. **Low cost and easy deployment.** Runs on free software and ordinary hardware; a single SQL file creates the whole database with demo data.
9. **Maintainability.** Business rules are isolated in tested service classes, and 49 automated tests guard against regressions.

**Limitations**

1. The timetable generator is greedy: it finds a valid timetable quickly but does not search for an optimal one (for example, it does not minimise gaps in a teacher's day) and may leave periods unplaced when resources are very tight; it then reports how many periods could not be placed.
2. One faculty member per subject is used in generation; team teaching and split batches must be modelled manually.
3. There is no e-mail or SMS delivery; notifications are in-app only and password-reset links are handed over by the admin.
4. Time slots are weekly; one-off changes to the regular timetable (for example a rescheduled lecture) are handled through room bookings rather than by editing a specific date's timetable.
5. The interface is a responsive website, not a native mobile application, and offline use is not supported.
6. Fees, library, examinations seating and hostel management are outside the scope of this version (see Chapter 6).

---


# Chapter 2. Project Planning

Project planning established who would do what, in which order and by when. Because the requirements of a resource-management system become clearer once users see working screens, the plan was organised as a short analysis-and-design phase (Sprint 0) followed by four development sprints, each ending with a demonstrable increment and a review with the internal guide. This chapter presents the team organisation and the proposed timeline.

## 2.1 Team Details and Roles

| No. | Name | Enrollment No. | Role | Main responsibilities |
|---|---|---|---|---|
| 1 | [Student Name 1] | [Enrollment No.] | Team leader / Scrum master, back-end developer | Sprint planning, timetable generator, room booking and substitution services, code reviews, Git repository |
| 2 | [Student Name 2] | [Enrollment No.] | Database designer, back-end developer, tester | ER model and normalisation, SQL schema and upgrade scripts, attendance, maintenance and security features, automated tests |
| 3 | [Student Name 3] | [Enrollment No.] | Front-end developer, documentation lead | Layout and stylesheet, dashboards and charts, timetable views, usability testing, screenshots, report and UML |
| - | [Guide Name] | - | Internal guide (product owner proxy) | Approval of scope, sprint reviews, feedback on design and report |

**Table 2.1** Team details and roles (replace the placeholders with the actual team; if the project was done individually, all roles were performed by one member)

Every member took part in requirement gathering, design discussions, peer review of code and manual testing, so that each member understands the complete system and can explain any part of it during evaluation.

## 2.2 Proposed Timeline (Gantt Chart)

The semester runs from July to November 2026. Figure 2.1 shows the proposed timeline as a Gantt chart; Table 2.2 gives the same plan in tabular form.

```mermaid
gantt
    title College Resource Management - proposed timeline 2026
    dateFormat YYYY-MM-DD
    axisFormat %d %b
    section Sprint 0 - Analysis and design
    Problem study and fact finding         :a1, 2026-07-01, 7d
    Requirement specification and feasibility :a2, after a1, 5d
    Database and UI design, UML            :a3, 2026-07-08, 7d
    Environment set-up and Git repository  :a4, 2026-07-10, 3d
    section Sprint 1 - Core setup and CRUD
    Authentication and role portals        :b1, 2026-07-13, 7d
    Academic master data CRUD              :b2, after b1, 8d
    Faculty and student accounts, CSV import :b3, after b2, 7d
    Admin dashboard, Sprint 1 review       :b4, after b3, 6d
    section Sprint 2 - Timetable and attendance
    Timetable generator and conflict checker :c1, 2026-08-10, 12d
    Timetable views and manual editing     :c2, after c1, 6d
    Attendance, check-in codes, planner    :c3, after c2, 9d
    Marks, notes, notices, holidays        :c4, 2026-09-01, 10d
    Sprint 2 review                        :milestone, m2, 2026-09-13, 0d
    section Sprint 3 - Resources
    Room booking and free-room finder      :d1, 2026-09-14, 9d
    Equipment inventory and maintenance    :d2, after d1, 9d
    Leave and substitutions                :d3, after d2, 8d
    Utilisation report and notifications   :d4, after d3, 9d
    Sprint 3 review                        :milestone, m3, 2026-10-18, 0d
    section Sprint 4 - Security, testing, documentation
    Security hardening and password reset  :e1, 2026-10-19, 8d
    Service layer refactoring              :e2, after e1, 7d
    Automated and manual testing           :e3, after e2, 9d
    Project report, UML, README            :e4, 2026-11-05, 18d
    section Submission
    Bug fixing and demo rehearsal          :f1, 2026-11-23, 6d
    Final submission and evaluation        :milestone, m5, 2026-11-30, 0d
```

**Figure 2.1** Proposed timeline (Gantt chart)

| Phase / Sprint | Activities | Start | End | Duration | Deliverable |
|---|---|---|---|---|---|
| Sprint 0 | Problem study, fact finding, requirement specification, feasibility, database and UI design, UML, tool set-up | 01-07-2026 | 12-07-2026 | 2 weeks | Requirement list, ER diagram, UI sketches, repository |
| Sprint 1 | Sign-in and portals, CRUD for departments, courses, semesters, subjects, rooms, slots, faculty, students, assignment, CSV import, promotion, dashboard | 13-07-2026 | 09-08-2026 | 4 weeks | Admin can set up the college |
| Sprint 2 | Timetable generator and checker, views, manual editing, attendance, check-in, planner, defaulters, marks, notes, notices, holidays | 10-08-2026 | 13-09-2026 | 5 weeks | Clash-free timetable and attendance in use |
| Sprint 3 | Room booking, free-room finder, inventory, maintenance tickets, leave, substitutions, utilisation report, notifications | 14-09-2026 | 18-10-2026 | 5 weeks | Resource-management modules |
| Sprint 4 | Security hardening, password reset, rate limiting, service-layer refactoring, automated tests, manual testing, documentation | 19-10-2026 | 22-11-2026 | 5 weeks | Tested, secure, documented system |
| Submission | Bug fixing, rehearsal, final submission | 23-11-2026 | 30-11-2026 | 1 week | Final report and demonstration |

**Table 2.2** Timeline in tabular form

Milestones were reviewed with the internal guide at the end of every sprint. Risks identified at the start - the complexity of the timetable algorithm, the learning curve for secure PHP coding and the volume of documentation - were mitigated respectively by scheduling the generator first in Sprint 2 with a full sprint of slack behind it, by adopting a security checklist from Sprint 1, and by writing documentation continuously rather than only at the end.

---

# Chapter 3. Requirement Determination and Analysis

## 3.1 Requirement Determination

Requirement determination is the process of discovering what the users need the system to do and under what conditions. It was carried out in Sprint 0 and refined in every sprint review. The results are presented as fact-finding techniques used, functional requirements (FR), non-functional requirements (NFR) and a feasibility study.

### 3.1.1 Fact-finding techniques

| Technique | How it was applied | Main findings |
|---|---|---|
| Interviews | Informal interviews with the timetable coordinator, two faculty members, a lab assistant and student representatives | Clashes are found late; room requests are informal; nobody knows how long repairs take; students want to know their attendance early |
| Questionnaire | Short online questionnaire to classmates and faculty (multiple-choice and open questions) | Most wanted features: personal timetable, attendance percentage, notes in one place, quick room availability |
| Document review | Study of a printed timetable, the stock register format, leave application form, attendance register and notice samples | Data items and their formats (room names, asset tags, subject codes, credit structure) |
| Observation | Observation of how a free room is found before an extra lecture and how roll-call is taken | Roll-call takes several minutes per lecture; finding a free room involves walking around |
| Study of similar systems | Review of features of commercial ERP/LMS products and open-source timetable tools | Booking approval workflow, ticket lifecycle and utilisation metrics are standard; our scope focuses on resources |
| Prototyping | Clickable screens shown in every sprint review | Early feedback on wording, navigation grouping and reports |

**Table 3.3** Fact-finding techniques

### 3.1.2 Functional requirements

| ID | Requirement | Role(s) |
|---|---|---|
| FR-01 | The system shall authenticate users by e-mail and password and direct each user to the portal of their role (admin, faculty, student). | All |
| FR-02 | The system shall block sign-in for an e-mail after 5 failed attempts, and for an IP address after 20 failed attempts, within 15 minutes. | All |
| FR-03 | The system shall sign out a user automatically after 30 minutes of inactivity. | All |
| FR-04 | The system shall let a user request a password reset and let the admin issue a one-time reset link valid for 60 minutes. | All, Admin |
| FR-05 | The admin shall be able to create, view, update, delete and search departments, courses, semesters, subjects, classrooms, time slots, holidays and equipment. | Admin |
| FR-06 | The admin shall be able to create faculty and student records together with their login accounts. | Admin |
| FR-07 | The admin shall be able to import students from a CSV file and move all students of one class to another class (semester promotion). | Admin |
| FR-08 | The admin shall be able to assign subjects to faculty members. | Admin |
| FR-09 | The system shall generate a weekly timetable for one or all classes in which each subject receives `min(credits, 5)` periods and no class, faculty member or room has more than one period in a time slot. | Admin |
| FR-10 | The generator shall place a period only in a room whose capacity is at least the class strength, and shall place laboratory subjects only in laboratories. | Admin |
| FR-11 | The admin shall be able to add and delete individual periods; the system shall refuse a period that violates FR-09/FR-10 and state the reason. | Admin |
| FR-12 | Users shall be able to view timetables in Day, Week and Month views; the admin by class, room or faculty; holidays shall show no lectures. | All |
| FR-13 | Faculty shall be able to mark attendance for students of their assigned subjects; marking shall be refused for future dates, holidays and dates older than the configured lock period. | Faculty |
| FR-14 | Faculty shall be able to start a six-digit check-in code valid for 1 to 60 minutes; students of that class who enter it in time shall be marked present; 5 wrong codes in 10 minutes shall block further attempts. | Faculty, Student |
| FR-15 | Students shall see attendance per subject and day, with a plan of how many classes can be missed or must be attended to meet the minimum. | Student |
| FR-16 | The admin shall see a defaulter report and download attendance as CSV. | Admin |
| FR-17 | Faculty shall be able to enter marks per exam and upload notes; students shall view their marks and download notes of their own class only. | Faculty, Student |
| FR-18 | The admin shall be able to post notices to everyone, all students, all faculty or one class; faculty to their own classes. | Admin, Faculty |
| FR-19 | Faculty shall be able to search rooms free on a date and time for a given number of people and request a booking. | Faculty |
| FR-20 | The system shall reject a booking that overlaps a weekly lecture in that room on that weekday (except on holidays) or an approved booking, or that exceeds the room capacity, is in the past, more than 180 days ahead, or ends before it starts. | Faculty, Admin |
| FR-21 | The admin shall be able to approve (with automatic clash re-check) or reject booking requests with a note, book rooms directly, and cancel bookings; faculty shall be able to cancel their own bookings. | Admin, Faculty |
| FR-22 | The admin shall maintain an equipment inventory with tag, name, category, location, condition, purchase date, warranty and cost. | Admin |
| FR-23 | Any user shall be able to report a problem with a room or equipment item, with a priority. | All |
| FR-24 | The admin shall move tickets through open, in progress, resolved and closed; resolving shall require a resolution; the equipment condition shall follow the ticket status; the reporter shall be notified. | Admin |
| FR-25 | Faculty shall be able to apply for leave; the admin shall approve or reject it. | Faculty, Admin |
| FR-26 | For approved leave the system shall list all affected lectures (skipping holidays) and offer only faculty who are free in that slot on that date as substitutes; the substitute shall be notified and see the duty. | Admin, Faculty |
| FR-27 | The system shall show a resource utilisation report (room occupancy, bookings, equipment, open issues, warranty alerts) with CSV export. | Admin |
| FR-28 | The system shall deliver in-app notifications for booking decisions, leave decisions, ticket updates, substitutions and reset requests. | All |
| FR-29 | The admin shall be able to change settings (college name, academic year, minimum attendance, attendance lock), view the activity log, search globally and download a database backup. | Admin |
| FR-30 | The system shall provide an assistant that answers questions about the user's own timetable, attendance, marks, notices and holidays, optionally using the Claude API. | All |
| FR-31 | Students shall be able to give anonymous feedback (rating and comment) per subject; the admin shall see averages. | Student, Admin |

**Table 3.1** Functional requirements

### 3.1.3 Non-functional requirements

| ID | Category | Requirement |
|---|---|---|
| NFR-01 | Security | All database access shall use parameterised (prepared) statements. |
| NFR-02 | Security | All dynamic output shall be HTML-escaped; every state-changing request shall carry a valid CSRF token. |
| NFR-03 | Security | Passwords shall be stored only as salted adaptive hashes; new passwords shall have at least 8 characters including a letter and a digit. |
| NFR-04 | Security | Reset tokens shall be random (256 bits), single-use, time-limited and stored only as hashes. |
| NFR-05 | Security | Uploaded files, configuration, source and database scripts shall not be directly accessible over HTTP; error details shall be hidden in production. |
| NFR-06 | Privacy | Students shall see only their own records; faculty only data of their assigned subjects; feedback shall not reveal student names to faculty. |
| NFR-07 | Performance | Typical pages shall load in under one second on a local network with the demo data; timetable generation for all classes shall complete in a few seconds. |
| NFR-08 | Usability | The interface shall be consistent across portals, usable on phones and desktops, give clear error messages that explain how to fix the problem, and offer a dark mode. |
| NFR-09 | Reliability | Multi-step changes shall run in database transactions; referential integrity shall be enforced with foreign keys. |
| NFR-10 | Maintainability | Business rules shall be implemented in separate service classes with automated tests; code shall follow the documented coding standards. |
| NFR-11 | Portability | The system shall run on XAMPP (Windows) and on any server with PHP 8 and MySQL/MariaDB, without external packages. |
| NFR-12 | Auditability | Sign-ins and important changes shall be recorded with user, time and IP address. |
| NFR-13 | Availability | The system shall continue to work if the optional AI service is unavailable (fallback to built-in answers). |
| NFR-14 | Configurability | Database credentials, debug mode, demo mode, idle timeout and API key shall be configurable outside the code repository. |

**Table 3.2** Non-functional requirements

### 3.1.4 Feasibility study

**Technical feasibility.** The required technologies - PHP, MySQL/MariaDB, HTML, CSS and JavaScript - are mature, well documented and already installed in the college laboratories as part of XAMPP. The team had studied PHP and SQL in earlier semesters. The most demanding technical element, the timetable generator, can be solved with a greedy algorithm for the size of a single college, and the clash checks reduce to SQL look-ups and an interval-overlap test. The project is technically feasible.

**Operational feasibility.** The system replaces existing activities (timetable preparation, room requests, fault reports, attendance) rather than adding new work, and each user sees only the functions relevant to them. Interviews showed strong interest from faculty (room availability, check-in codes) and students (attendance planner). Office staff are familiar with web forms. Resistance is expected to be low, and demo data plus a guided execution procedure support training. The project is operationally feasible.

**Economic feasibility.** All software is free and open source; the optional Claude API is used only if the college chooses to configure a key. The system runs on existing computers. The main cost is development time, which is part of the course. Benefits - fewer lost periods, better use of rooms, faster repairs and earlier attendance warnings - are significant although not easily expressed in money. The project is economically feasible.

**Schedule feasibility.** The scope was divided into four sprints of four to five weeks within the semester, with lower-priority features (assistant, dark mode) at the end so that they could be dropped if time ran short. All must-have stories were completed in time. The project is feasible within the schedule.

**Legal and ethical feasibility.** Only fictitious demo data is distributed. Personal data is protected by role-based access, and the AI assistant sends only the signed-in user's own data, and only when the college enables it.

| Feasibility | Result | Main reason |
|---|---|---|
| Technical | Feasible | Standard, available technology; algorithms within team skills |
| Operational | Feasible | Replaces existing manual work; role-specific screens |
| Economic | Feasible | Free software, existing hardware |
| Schedule | Feasible | Prioritised backlog in four sprints |
| Legal / ethical | Feasible | Access control, demo data only, optional external API |

**Table 3.4** Feasibility summary

## 3.2 Targeted Users

| User group | Typical person | Goals | Main functions used | Technical skill assumed |
|---|---|---|---|---|
| Admin | Timetable coordinator, office administrator, head of department | Correct master data; clash-free timetable; controlled use of rooms and equipment; approvals; reports | All master data, timetable generation and editing, bookings approval, inventory, maintenance, leave, substitutions, reports, settings, backup | Comfortable with forms and spreadsheets |
| Faculty | Professors, assistant professors, lab faculty | Know their schedule; record attendance and marks quickly; get rooms; get problems fixed; apply for leave | Timetable, attendance, check-in codes, marks, notes, room booking, issue reporting, leave, notices, substitution duties | Basic computer and smartphone use |
| Student | Undergraduate students of every semester | Know classes and room; track attendance; get notes and marks; report problems | Timetable, attendance and planner, check-in, marks, notes, feedback, issue reporting | Smartphone users; minimal training |
| Maintenance / IT staff (indirect) | Technicians, vendors | Know what to repair and where | Receive tickets through the admin (recorded in *Assigned to*) | - |
| Management (indirect) | Principal, governing body | Decide on investments in rooms and equipment | Utilisation, workload and maintenance statistics through the admin | - |

**Table 3.5** Targeted users

---


# Chapter 4. System Design

System design translates the requirements of Chapter 3 into a structure that can be built: who interacts with the system (use cases), how the software is organised (components and classes), how objects collaborate over time (interaction diagrams), how the main processes flow (activity and state diagrams) and how data is stored (data dictionary and ER diagram). All diagrams are written in Mermaid and are also available in [docs/UML.md](UML.md), where GitHub renders them directly.

## 4.0 Architectural overview

The system follows a **layered architecture** inside a conventional multi-page PHP application:

1. **Presentation layer** - page scripts in `admin/`, `faculty/`, `student/` and the root (`login.php`, `download.php`, ...), together with the shared layout in `includes/` (header, sidebar, footer) and the static assets (`style.css`, `script.js`, `chat.js`). Pages read input, call the business layer and render HTML.
2. **Application / facade layer** - helper functions in `includes/functions.php`: database shortcuts (`q()`, `q1()`, `qv()`), security helpers (`e()`, `csrf_field()`, `csrf_check()`), the generic configuration-driven CRUD page (`crud()`), timetable rendering (`render_timetable()`, `timetable_grid()`), and `handle_action()`, which converts a business-rule violation into a user message.
3. **Business layer** - classes in `src/Services` and `src/Security`, created and wired by `App\Services\Container`. Each class owns one area of rules: room bookings, maintenance, substitutions, password resets, notifications, utilisation, timetable generation and conflict checking, rate limiting, attendance maths and time ranges.
4. **Data-access layer** - `App\Core\Database`, a Singleton wrapper around one PDO connection offering `all()`, `one()`, `value()`, `run()`, `insert()` and `transaction()`, always with prepared statements.
5. **Data layer** - a MariaDB/MySQL database of 29 InnoDB tables with foreign keys, unique keys and enumerations that enforce part of the business rules at the storage level.

A **bootstrap** file (`config/db.php`) is included first by every page: it loads the configuration (`config/app.php`, which reads the git-ignored `config/local.php`), registers the autoloader, starts the secure session with idle timeout, sends security headers, installs a global exception handler and opens the database connection.

```mermaid
flowchart TB
    subgraph Client["Browser"]
        HTML["HTML pages and forms"]
        JS["assets/js: script.js, chat.js"]
        CSS["assets/css/style.css"]
    end
    subgraph Web["Apache with .htaccess, or php -S with router.php"]
        subgraph Pages["Page scripts"]
            P1["admin/*.php"]
            P2["faculty/*.php"]
            P3["student/*.php"]
            P4["login, forgot_password, reset_password, download, notifications, chat"]
        end
        subgraph Inc["includes"]
            I1["auth.php - require_role"]
            I2["functions.php - helpers, crud, render_timetable"]
            I3["header, sidebar, footer, public_layout"]
            I4["chatbot.php"]
        end
        subgraph Cfg["config"]
            C1["app.php and local.php"]
            C2["db.php - bootstrap"]
        end
        subgraph Src["src - namespace App"]
            S1["Core: Database, Session, ValidationException"]
            S2["Security: RateLimiter"]
            S3["Services: bookings, maintenance, substitutions, resets, notifications, utilisation, timetable"]
            S4["Services: Container"]
        end
    end
    DB[("MariaDB / MySQL - 29 tables")]
    FS[("uploads/notes")]
    API["Anthropic Messages API - optional"]

    HTML --> Pages
    JS -->|fetch JSON| P4
    Pages --> Inc
    Pages --> Cfg
    Inc --> S4
    Pages --> S4
    S4 --> S3
    S4 --> S2
    S3 --> S1
    S2 --> S1
    S1 --> DB
    P2 -->|upload| FS
    P4 -->|download after permission check| FS
    I4 -->|curl, only with API key| API
```

**Figure 4.2** Component / package diagram

## 4.1 Use Case Diagram

The use case diagram identifies the three actors and the services the system offers them. Use cases shared by all actors are grouped as *Common*. Dotted `include` relations show behaviour that is always executed as part of another use case - for example, *Generate timetable* and *Add or delete timetable periods* always include *Check timetable conflicts*, and *Request room booking* and *Approve room booking* always include *Check room clashes and capacity*.

```mermaid
flowchart LR
    Admin((Admin))
    Faculty((Faculty))
    Student((Student))

    subgraph SYS["College Resource Management"]
        direction TB
        subgraph COMMON["Common"]
            U1(["Sign in and sign out"])
            U2(["Request password reset"])
            U3(["Set new password with one-time link"])
            U4(["View timetable - Day, Week, Month"])
            U5(["Read notices and notifications"])
            U6(["Report maintenance issue"])
            U7(["Ask AI assistant"])
            U8(["Manage own profile and password"])
        end
        subgraph ADM["Administration"]
            A1(["Manage departments, courses, semesters, subjects, holidays"])
            A2(["Manage faculty and students"])
            A3(["Import students from CSV and promote semester"])
            A4(["Assign faculty to subjects"])
            A5(["Manage classrooms, labs and time slots"])
            A6(["Generate timetable automatically"])
            A7(["Add or delete timetable periods"])
            A8(["Approve or reject room bookings"])
            A9(["Find free rooms"])
            A10(["Manage equipment inventory"])
            A11(["Update maintenance tickets"])
            A12(["Approve or reject leave"])
            A13(["Assign substitute faculty"])
            A14(["View reports, utilisation and export CSV"])
            A15(["Issue password reset links"])
            A16(["Settings, backup, activity log, search"])
            A17(["Post notices"])
        end
        subgraph FAC["Teaching"]
            F1(["Take attendance"])
            F2(["Start attendance check-in code"])
            F3(["Enter marks"])
            F4(["Upload notes"])
            F5(["Request room booking"])
            F6(["Apply for leave"])
            F7(["View substitution duties"])
            F8(["Post class notice"])
        end
        subgraph STU["Learning"]
            S1(["View attendance and planner"])
            S2(["Check in with code"])
            S3(["View marks"])
            S4(["Download notes"])
            S5(["Give subject feedback"])
        end
        X1(["Check timetable conflicts"])
        X2(["Check room clashes and capacity"])
        X3(["Find free faculty"])
        X4(["Apply rate limit"])
        X5(["Send notification"])
    end

    Admin --- U1 & U4 & U5 & U6 & U7 & U8
    Faculty --- U1 & U2 & U3 & U4 & U5 & U6 & U7 & U8
    Student --- U1 & U2 & U3 & U4 & U5 & U6 & U7 & U8
    Admin --- A1 & A2 & A3 & A4 & A5 & A6 & A7 & A8 & A9
    Admin --- A10 & A11 & A12 & A13 & A14 & A15 & A16 & A17
    Faculty --- F1 & F2 & F3 & F4 & F5 & F6 & F7 & F8
    Student --- S1 & S2 & S3 & S4 & S5

    A6 -.->|include| X1
    A7 -.->|include| X1
    F5 -.->|include| X2
    A8 -.->|include| X2
    A13 -.->|include| X3
    U1 -.->|include| X4
    S2 -.->|include| X4
    F5 -.->|include| X5
    A8 -.->|include| X5
    A11 -.->|include| X5
    A13 -.->|include| X5
```

**Figure 4.1** Use case diagram

| Actor | Description | Number of use cases |
|---|---|---|
| Admin | Administrator of the college office; owns master data, scheduling, resources, approvals and system settings | 6 common + 17 administrative |
| Faculty | Teaching staff member; acts only on assigned subjects, own bookings, own notes, own notices and own leave | 8 common + 8 teaching |
| Student | Learner belonging to one class (semester); sees only own class and own records | 8 common + 5 learning |

**Table 4.1** Actors

### Use case descriptions (selected)

**UC: Generate timetable automatically.** *Actor:* Admin. *Pre-condition:* subjects have credits and assigned faculty; rooms and time slots exist. *Main flow:* (1) admin opens Generate timetable; (2) chooses one class or all classes and whether to replace the existing timetable; (3) system deletes old periods if requested; (4) system places periods using the algorithm of Section 4.4; (5) system reports placed and unplaced periods and subjects without faculty; (6) admin views the timetable. *Post-condition:* timetable rows exist with no clash. *Alternative flow:* if a period cannot be placed, the count is reported and the admin may add rooms or slots and generate again.

**UC: Request room booking.** *Actor:* Faculty. *Main flow:* (1) faculty enters date, start, end and number of people; (2) system lists rooms that seat enough people and are free for the whole period; (3) faculty enters a title and requests a room; (4) system re-validates and stores the request as pending; (5) admins are notified. *Alternative flows:* past date, end before start, capacity exceeded or a clash - the request is refused with the specific reason.

**UC: Approve room booking.** *Actor:* Admin. *Main flow:* (1) admin opens Room bookings, Pending; (2) optionally enters a note; (3) clicks Approve; (4) system re-checks clashes, ignoring this booking; (5) status becomes approved and the requester is notified. *Alternative flow:* if the slot was taken meanwhile, approval is refused and the booking stays pending; the admin may reject it instead.

**UC: Assign substitute faculty.** *Actor:* Admin. *Pre-condition:* the leave request is approved. *Main flow:* (1) system lists every lecture of the absent faculty member on each leave date, skipping holidays; (2) for each lecture the system lists available faculty (no lecture in that slot, not on leave that day, not substituting elsewhere in the slot), same department first and then lightest weekly load; (3) admin selects one and assigns; (4) substitute is notified and sees the duty on the dashboard.

**UC: Report maintenance issue.** *Actor:* any user. *Main flow:* (1) user enters a short description, room and/or equipment item and priority; (2) system stores an open ticket, marks the equipment as needing repair and notifies admins; (3) the user follows the status under My reported issues.

## 4.2 Class Diagram

The class diagram shows the object-oriented layer under `src/` with the real method names. All classes are declared `final`. Two classes are stateless utilities with static methods (`AttendancePlanner`, `TimeRange`). `Database` is a Singleton. `Container` is a static registry that lazily creates each service once (using PHP's null-coalescing assignment `??=`) and injects its collaborators through the constructor. Services throw `ValidationException` (a subclass of `RuntimeException`) when user input violates a business rule; page scripts catch it in `handle_action()` and show its message.

```mermaid
classDiagram
    direction LR

    class Database {
        <<Singleton>>
        -Database instance$
        -array config$
        -PDO pdo
        +configure(host, name, user, pass)$ void
        +useConnection(PDO pdo)$ void
        +instance()$ Database
        +pdo() PDO
        +all(sql, params) array
        +one(sql, params) array
        +value(sql, params) mixed
        +run(sql, params) int
        +insert(sql, params) int
        +transaction(callable work) mixed
    }
    class Session {
        +start(int idleMinutes)$ void
    }
    class RuntimeException
    class ValidationException
    RuntimeException <|-- ValidationException

    class RateLimiter {
        -Database db
        +tooMany(bucket, key, maxAttempts, windowSeconds) bool
        +count(bucket, key, windowSeconds) int
        +hit(bucket, key) void
        +clear(bucket, key) void
        -normalise(key) string
    }

    class Container {
        <<Registry>>
        -array made$
        +reset()$ void
        +db()$ Database
        +notifications()$ NotificationService
        +bookings()$ RoomBookingService
        +maintenance()$ MaintenanceService
        +substitutions()$ SubstitutionService
        +passwordResets()$ PasswordResetService
        +utilisation()$ UtilisationService
        +conflicts()$ TimetableConflictChecker
        +generator()$ TimetableGenerator
        +rateLimiter()$ RateLimiter
    }

    class NotificationService {
        -Database db
        +send(userId, message, link) void
        +sendToRole(role, message, link) void
        +unreadCount(userId) int
        +latest(userId, limit) array
        +markAllRead(userId) void
    }

    class RoomBookingService {
        +STATUSES$
        -Database db
        -NotificationService notifications
        +findConflicts(roomId, date, start, end, ignoreBookingId) array
        +request(userId, role, data) int
        +decide(bookingId, decision, adminId, note) void
        +cancel(bookingId, userId, isAdmin) void
        +freeRooms(date, start, end, minCapacity) array
    }

    class MaintenanceService {
        +STATUSES$
        +PRIORITIES$
        -Database db
        -NotificationService notifications
        +report(userId, data) int
        +update(ticketId, status, assignedTo, resolution) void
        +stats() array
    }

    class SubstitutionService {
        -MAX_DAYS$
        -Database db
        -NotificationService notifications
        +affectedLectures(leaveId) array
        +availableSubstitutes(timetableId, date) array
        +assign(timetableId, date, substituteId, leaveId) void
        +remove(timetableId, date) void
        +dutiesFor(facultyId, fromDate) array
    }

    class PasswordResetService {
        +LINK_MINUTES$
        +MIN_PASSWORD$
        -Database db
        -NotificationService notifications
        +request(email) void
        +issue(resetId) string
        +issueForUser(userId) string
        +findValid(token) array
        +complete(token, password, confirm) void
        +openRequests() array
        +assertStrongPassword(password, confirm)$ void
    }

    class UtilisationService {
        -Database db
        +rooms() array
        +assetsByStatus() array
        +assetsByCategory() array
        +warrantyExpiring(days) array
    }

    class TimetableConflictChecker {
        -Database db
        +check(semesterId, facultyId, roomId, slotId, ignorePeriodId, subjectId) string
    }

    class TimetableGenerator {
        -Database db
        +generate(semesterIds, replace, shuffle) array
        -pickRoom(pool, strength, slotId, busyR) int
    }

    class AttendancePlanner {
        <<utility>>
        +percentage(present, total)$ float
        +plan(present, total, minPercent)$ array
        +advice(present, total, minPercent)$ string
    }

    class TimeRange {
        <<utility>>
        +normalise(time)$ string
        +overlaps(aStart, aEnd, bStart, bEnd)$ bool
        +weekday(date)$ string
    }

    Container ..> Database : uses instance
    Container ..> NotificationService : creates
    Container ..> RoomBookingService : creates
    Container ..> MaintenanceService : creates
    Container ..> SubstitutionService : creates
    Container ..> PasswordResetService : creates
    Container ..> UtilisationService : creates
    Container ..> TimetableConflictChecker : creates
    Container ..> TimetableGenerator : creates
    Container ..> RateLimiter : creates

    NotificationService --> Database
    RateLimiter --> Database
    UtilisationService --> Database
    TimetableConflictChecker --> Database
    TimetableGenerator --> Database
    RoomBookingService --> Database
    RoomBookingService --> NotificationService
    MaintenanceService --> Database
    MaintenanceService --> NotificationService
    SubstitutionService --> Database
    SubstitutionService --> NotificationService
    PasswordResetService --> Database
    PasswordResetService --> NotificationService

    RoomBookingService ..> TimeRange : overlaps, weekday
    SubstitutionService ..> TimeRange : weekday
    UtilisationService ..> AttendancePlanner : percentage
    RoomBookingService ..> ValidationException : throws
    MaintenanceService ..> ValidationException : throws
    SubstitutionService ..> ValidationException : throws
    PasswordResetService ..> ValidationException : throws
    TimeRange ..> ValidationException : throws
```

**Figure 4.3** Class diagram of the service layer

| Class | Package | Responsibility | Key methods |
|---|---|---|---|
| Database | Core | Single shared PDO connection; prepared-statement helpers; transactions | `instance()`, `all()`, `one()`, `value()`, `run()`, `insert()`, `transaction()`, `useConnection()` |
| Session | Core | Secure session cookie (HttpOnly, SameSite, Secure on HTTPS); idle timeout | `start()` |
| ValidationException | Core | Signals a broken business rule with a user-readable message | - |
| RateLimiter | Security | Sliding-window counting of failed attempts per bucket and key | `tooMany()`, `count()`, `hit()`, `clear()` |
| Container | Services | Registry and dependency injection for all services | `bookings()`, `maintenance()`, `substitutions()`, `passwordResets()`, `notifications()`, `utilisation()`, `conflicts()`, `generator()`, `rateLimiter()`, `reset()` |
| RoomBookingService | Services | Booking validation, clash detection, approval, cancellation, free-room search | `findConflicts()`, `request()`, `decide()`, `cancel()`, `freeRooms()` |
| MaintenanceService | Services | Ticket reporting, lifecycle, asset status synchronisation, statistics | `report()`, `update()`, `stats()` |
| SubstitutionService | Services | Affected lectures for leave, available substitutes, assignment, duties | `affectedLectures()`, `availableSubstitutes()`, `assign()`, `remove()`, `dutiesFor()` |
| PasswordResetService | Services | Reset requests, one-time token issue and verification, password strength | `request()`, `issue()`, `issueForUser()`, `findValid()`, `complete()`, `openRequests()`, `assertStrongPassword()` |
| NotificationService | Services | In-app notifications | `send()`, `sendToRole()`, `unreadCount()`, `latest()`, `markAllRead()` |
| UtilisationService | Services | Read-only figures for the utilisation report | `rooms()`, `assetsByStatus()`, `assetsByCategory()`, `warrantyExpiring()` |
| TimetableConflictChecker | Services | Validates one manual timetable period | `check()` |
| TimetableGenerator | Services | Greedy clash-free timetable generation | `generate()`, `pickRoom()` |
| AttendancePlanner | Services | Pure attendance mathematics | `percentage()`, `plan()`, `advice()` |
| TimeRange | Services | Time normalisation, interval overlap, weekday of a date | `normalise()`, `overlaps()`, `weekday()` |

**Table 4.2** Class responsibilities

**Design patterns.** The *Singleton* pattern (`Database::instance()`) guarantees one connection per request and provides a seam (`useConnection()`) through which the tests substitute a connection to the test database. The *Registry* / *dependency-injection container* (`Container`) centralises object creation so that pages never call constructors and services can be replaced in tests (`Container::reset()`). *Constructor injection* makes each service's dependencies explicit. The procedural helpers in `includes/functions.php` act as a *Facade* that gives older page scripts a simple interface to the classes (for example `tt_conflict()` delegates to `TimetableConflictChecker::check()` and `att_plan_text()` to `AttendancePlanner::advice()`). The generic `crud()` function is a configuration-driven page template used for eleven master-data screens (departments, courses, semesters, subjects, classrooms, time slots, faculty, students, faculty-subject assignments, holidays and equipment).

## 4.3 Interaction Diagram

Interaction (sequence) diagrams show how objects collaborate over time for the most important scenarios. Four sequence diagrams and a state diagram are presented.

### 4.3.1 Room booking request and approval

The faculty member first searches for free rooms; `freeRooms()` calls `findConflicts()` for every room that has enough seats. The request is validated again on submission because the situation can change between search and request. The request is stored as *pending*, and admins are notified. When the admin approves, the clash check runs a third time, ignoring the booking itself, so that two overlapping pending requests can never both become approved.

```mermaid
sequenceDiagram
    autonumber
    actor F as Faculty
    participant FP as faculty/bookings.php
    participant RB as RoomBookingService
    participant TR as TimeRange
    participant DB as Database
    participant NS as NotificationService
    actor A as Admin
    participant AP as admin/bookings.php

    F->>FP: GET date, start, end, people
    FP->>RB: freeRooms(date, start, end, people)
    loop every classroom with capacity >= people
        RB->>RB: findConflicts(roomId, date, start, end)
    end
    RB-->>FP: list of free rooms
    FP-->>F: room cards with Request buttons
    F->>FP: POST classroom_id, date, times, attendees, title, csrf
    FP->>FP: csrf_check()
    FP->>RB: request(userId, "faculty", data)
    RB->>DB: SELECT room name and capacity
    RB->>RB: validate title, date range, time order, attendees vs capacity
    RB->>DB: is the date a holiday?
    RB->>DB: lectures in this room on this weekday
    RB->>DB: approved bookings in this room on this date
    RB->>TR: overlaps(start, end, otherStart, otherEnd)
    alt any clash
        RB-->>FP: throw ValidationException with the clash list
        FP-->>F: red message, e.g. LH-201 is not free then
    else room free
        RB->>DB: INSERT room_bookings status pending
        RB->>NS: sendToRole("admin", "New room booking request")
        NS->>DB: INSERT notifications for each active admin
        RB-->>FP: new booking id
        FP-->>F: green message - request sent
    end
    A->>AP: POST do=decide, decision=approved, note
    AP->>RB: decide(bookingId, "approved", adminId, note)
    RB->>DB: SELECT booking, must still be pending
    RB->>RB: findConflicts(..., ignoreBookingId)
    alt slot taken in the meantime
        RB-->>AP: throw ValidationException Cannot approve
        AP-->>A: red message
    else still free
        RB->>DB: UPDATE status approved, admin_note, decided_by
        RB->>NS: send(requestedBy, "Your booking ... was approved")
        AP-->>A: green message - booking approved
    end
```

**Figure 4.4** Sequence diagram: room booking request and approval

### 4.3.2 Sign-in with rate limiting

Before verifying the password, the sign-in page asks the `RateLimiter` whether the e-mail has 5 or more failures, or the IP address 20 or more, within the last 15 minutes. Only if both are below the limit is the password checked with `password_verify()`. A failure records a hit in both buckets; a success regenerates the session identifier (preventing session fixation), clears the e-mail bucket, re-hashes the password if the hashing algorithm has been upgraded and writes an activity-log entry.

```mermaid
sequenceDiagram
    autonumber
    actor U as User
    participant L as login.php
    participant RL as RateLimiter
    participant DB as Database
    participant S as PHP session

    U->>L: POST email, password, csrf
    L->>L: csrf_check()
    L->>RL: tooMany("login", email, 5, 900)
    RL->>DB: COUNT hits for email in last 15 minutes
    L->>RL: tooMany("login-ip", ip, 20, 900)
    RL->>DB: COUNT hits for IP in last 15 minutes
    alt limit reached
        L-->>U: Too many failed attempts. Please wait 15 minutes
    else allowed
        L->>DB: SELECT user WHERE email and status active
        alt user found and password_verify ok
            L->>S: session_regenerate_id(true)
            L->>S: store id, name, role
            L->>RL: clear("login", email)
            opt password_needs_rehash
                L->>DB: UPDATE users SET password = new hash
            end
            L->>DB: INSERT activity_log login
            L-->>U: redirect to role dashboard
        else wrong e-mail or password
            L->>RL: hit("login", email)
            L->>RL: hit("login-ip", ip)
            RL->>DB: INSERT rate_limit_hits
            L-->>U: Email or password is incorrect
        end
    end
    Note over S: On every later request Session.start checks last_seen and signs the user out after 30 idle minutes
```

**Figure 4.5** Sequence diagram: sign-in with rate limiting

### 4.3.3 Maintenance ticket lifecycle

Reporting runs in a database transaction: the ticket is inserted, the linked equipment item is switched from *working* to *needs repair*, and admins are notified. Each status change by the admin updates the asset condition (*in progress* to *under repair*, *resolved* or *closed* to *working*) and notifies the reporter. A ticket cannot be resolved without a resolution text, and the first resolution time is stored for the average time-to-fix statistic.

```mermaid
sequenceDiagram
    autonumber
    actor R as Reporter - student or faculty
    participant MP as maintenance.php
    participant MS as MaintenanceService
    participant DB as Database
    participant NS as NotificationService
    actor A as Admin
    participant AM as admin/maintenance.php

    R->>MP: POST title, room, equipment, priority, csrf
    MP->>MS: report(userId, data)
    MS->>MS: validate title, priority, room or asset given
    MS->>DB: BEGIN
    MS->>DB: INSERT maintenance_tickets status open
    MS->>DB: UPDATE assets SET status needs_repair WHERE status working
    MS->>NS: sendToRole("admin", "New high priority issue ...")
    MS->>DB: COMMIT
    MP-->>R: Thank you. The issue was reported
    A->>AM: POST status in_progress, assigned_to
    AM->>MS: update(ticketId, "in_progress", assignedTo, "")
    MS->>DB: UPDATE ticket, asset becomes under_repair
    MS->>NS: send(reporter, "Your issue is now in progress")
    A->>AM: POST status resolved, resolution
    AM->>MS: update(ticketId, "resolved", "", resolution)
    alt no resolution text
        MS-->>AM: throw ValidationException
    else resolution given
        MS->>DB: UPDATE ticket, set resolved_at, asset becomes working
        MS->>NS: send(reporter, "Your issue is now resolved")
    end
    AM->>MS: stats()
    MS-->>AM: open, in_progress, resolved, average hours to fix
```

**Figure 4.6** Sequence diagram: maintenance ticket lifecycle

### 4.3.4 Forgot password with one-time link

Because a college deployment may not have an e-mail server, the reset link is issued by the admin after verifying the person's identity. The token is 32 random bytes (64 hexadecimal characters) from a cryptographically secure generator; only its SHA-256 hash is stored, so a copy of the database does not reveal working links. The token expires after 60 minutes and is cleared after use.

```mermaid
sequenceDiagram
    autonumber
    actor U as User
    participant FP as forgot_password.php
    participant PR as PasswordResetService
    participant DB as Database
    actor A as Admin
    participant AR as admin/password_resets.php
    participant RP as reset_password.php

    U->>FP: POST email
    FP->>FP: rate limit 5 requests per IP per hour
    FP->>PR: request(email)
    PR->>DB: active user with this e-mail?
    opt user exists and has no open request
        PR->>DB: INSERT password_resets status requested
        PR->>DB: notify admins
    end
    FP-->>U: same message whether or not the e-mail exists
    A->>AR: Generate link after checking identity
    AR->>PR: issue(resetId)
    PR->>PR: token = 64 random hex characters
    PR->>DB: store SHA-256 hash, status issued, expires in 60 minutes
    PR-->>AR: raw token shown once
    A-->>U: hands over the link
    U->>RP: GET ?token
    RP->>PR: findValid(token)
    U->>RP: POST new password twice
    RP->>PR: complete(token, password, confirm)
    PR->>PR: assertStrongPassword - 8 chars, letter and digit, match
    PR->>DB: UPDATE users password hash, reset status used, token_hash NULL
    RP-->>U: redirect to sign-in. Reusing the link is rejected
```

**Figure 4.7** Sequence diagram: forgot password with one-time link

### 4.3.5 State diagrams

```mermaid
stateDiagram-v2
    direction LR
    state "Room booking" as RB {
        [*] --> pending : faculty request
        [*] --> approved : admin books directly
        pending --> approved : admin approves and no clash
        pending --> rejected : admin rejects
        pending --> cancelled : requester or admin cancels
        approved --> cancelled : requester or admin cancels
        rejected --> [*]
        cancelled --> [*]
        approved --> [*]
    }
    state "Maintenance ticket" as MT {
        [*] --> open : reported
        open --> in_progress : admin assigns
        in_progress --> resolved : resolution written
        open --> resolved : resolution written
        resolved --> closed
        resolved --> open : reopened
        closed --> [*]
    }
```

**Figure 4.8** State diagram: room booking and maintenance ticket

## 4.4 Activity Diagram

### 4.4.1 Automatic timetable generation

The generator implements a greedy constraint-satisfaction heuristic. Its key ideas are:

- **Most-constrained first.** Within each class, laboratory subjects are scheduled before theory subjects (they can only use laboratories) and subjects with more credits before those with fewer.
- **Busy maps.** Three in-memory maps `busyF[faculty][slot]`, `busyR[room][slot]` and `busyS[class][slot]` are pre-filled from existing periods, so each availability test is a constant-time array look-up rather than a database query.
- **Two passes.** In the first pass a subject may use each weekday only once, spreading its periods over the week; the second pass fills any remaining periods without that restriction.
- **Best-fit room.** Rooms are sorted by capacity; `pickRoom()` returns the smallest free room in the subject's pool that seats the whole class, leaving larger rooms for larger classes. Theory subjects try lecture halls before laboratories.
- **Randomisation.** Slots are shuffled in each pass so that repeated generation produces different, equally valid timetables; the tests switch shuffling off only when they need repeatability.

For `C` classes, `S` subjects per class and `T` time slots, the work is roughly `O(C x S x T x R)` look-ups in the worst case, where `R` is the number of rooms - well below a second for a college-sized data set. With the demo data (3 classes, 11 subjects, 5 rooms, 30 weekly slots) all 37 required periods are placed.

```mermaid
flowchart TD
    S(["Start - admin clicks Generate"]) --> A{"Replace existing timetable?"}
    A -- yes --> B["Delete periods of the selected classes"]
    A -- no --> C
    B --> C["Load time slots, rooms sorted by capacity, split into labs and theory rooms"]
    C --> D["Build busy maps for faculty, rooms and classes from existing periods"]
    D --> E{"Next class?"}
    E -- no more --> Z(["Return placed, unplaced, noFaculty"])
    E -- yes --> F["Count students = class strength"]
    F --> G{"Next subject? labs first, then higher credits"}
    G -- no more --> E
    G -- yes --> H{"Faculty assigned?"}
    H -- no --> H1["noFaculty + 1"] --> G
    H -- yes --> I["need = min of credits and 5, minus periods already placed"]
    I --> J["Room pool: labs only for lab subjects, otherwise theory rooms then labs"]
    J --> K["Pass 1: shuffle slots, skip days already used by this subject"]
    K --> L{"Slot where class and faculty are free?"}
    L -- no --> M{"More slots?"}
    L -- yes --> N{"Smallest free room in pool with capacity >= strength?"}
    N -- no --> M
    N -- yes --> O["INSERT period, mark class, faculty and room busy, need - 1"]
    O --> P{"need > 0?"}
    P -- no --> G
    P -- yes --> M
    M -- yes --> L
    M -- no --> Q{"Pass 1 done and need > 0?"}
    Q -- yes --> R["Pass 2: same search, same-day periods now allowed"] --> L
    Q -- no --> T["unplaced + remaining need"] --> G
```

**Figure 4.9** Activity diagram: automatic timetable generation

### 4.4.2 Room booking approval

```mermaid
flowchart TD
    S([Faculty submits booking request]) --> V1{"Room exists and title given?"}
    V1 -- no --> X1["Show error"]
    V1 -- yes --> V2{"Valid date, not past, within 180 days?"}
    V2 -- no --> X1
    V2 -- yes --> V3{"End time after start time and attendees between 1 and capacity?"}
    V3 -- no --> X1
    V3 -- yes --> C1{"Date is a holiday?"}
    C1 -- no --> C2["Collect lectures in this room on this weekday"]
    C1 -- yes --> C3
    C2 --> C3["Collect approved bookings in this room on this date"]
    C3 --> C4{"Any overlap - start before other end and other start before end?"}
    C4 -- yes --> X2["Show clash list, request not saved"]
    C4 -- no --> P["Save as pending and notify admins"]
    P --> D{"Admin decision"}
    D -- reject --> RJ["Status rejected, note saved, requester notified"]
    D -- approve --> RC{"Re-check clashes ignoring this booking"}
    RC -- clash --> X3["Cannot approve, booking stays pending"]
    RC -- free --> AP["Status approved, decided_by saved, requester notified"]
    AP --> CN{"Cancelled later by requester or admin?"}
    CN -- yes --> CC["Status cancelled, room free again"]
    CN -- no --> E([Room used on the booked date])
    RJ --> E2([End])
    CC --> E2
```

**Figure 4.10** Activity diagram: room booking approval

### 4.4.3 Student self check-in

```mermaid
flowchart TD
    S([Faculty starts a code for a subject]) --> H{"Today a holiday?"}
    H -- yes --> HX["Refuse"]
    H -- no --> G["Random 6-digit code, valid 1 to 60 minutes"]
    G --> ST([Student enters code])
    ST --> RL{"5 or more wrong codes in last 10 minutes?"}
    RL -- yes --> RLX["Too many wrong codes. Wait 10 minutes"]
    RL -- no --> F{"Code matches today, not expired, subject of the student's class?"}
    F -- no --> W["Record failed attempt and show error"]
    F -- yes --> T["In one transaction: insert check-in, upsert attendance as present"]
    T --> OK([Student marked present])
```

**Figure 4.11** Activity diagram: student self check-in

## 4.5 Data Dictionary

The database `college_resource_management` contains **29 tables**, all using the InnoDB engine and the `utf8mb4_unicode_ci` collation. The complete data dictionary - every column with type, nullability, key and constraint (including foreign-key targets and ON DELETE rules), default value and description - is given in [docs/DATA_DICTIONARY.md](DATA_DICTIONARY.md). It was generated from the `information_schema` of the running database, so it matches the implemented schema exactly. This section summarises the design.

### 4.5.1 Design decisions

1. **Normalisation.** The schema is in third normal form. Each fact is stored once: a student's class is stored only in `students.semester_id`; the course and department are reached through `semesters` and `courses`. Login data (`users`) is separated from role profiles (`faculty`, `students`) with one-to-one foreign keys, so authentication code is shared by all roles.
2. **Surrogate keys.** Every table except `settings` has an auto-increment integer primary key `id`; natural keys (e-mail, roll number, subject code, room name, asset tag, holiday date) are protected by unique constraints.
3. **Rules in the schema.** Composite unique keys enforce the timetable rules - `UQ(semester_id, timeslot_id)`, `UQ(faculty_id, timeslot_id)` and `UQ(classroom_id, timeslot_id)` on `timetable` - as well as one attendance mark per student, subject and date, one mark per exam, one substitute per period and date, and one check-in per code and student. Status values are `ENUM` columns.
4. **Referential integrity.** 45 foreign keys connect the tables. `ON DELETE CASCADE` is used where a child row has no meaning without its parent (attendance of a deleted student); `ON DELETE SET NULL` where history should survive (activity log of a deleted user, a ticket whose asset was disposed of, an asset whose room was removed).
5. **Indexes for frequent look-ups.** Besides the indexes created for keys, `idx_booking_room_date(classroom_id, booking_date)` speeds up clash checks, `idx_notif_user(user_id, is_read)` the notification bell, `idx_rate(bucket, hit_key, created_at)` the rate limiter, `idx_reset_token(token_hash)` reset-link look-up and `idx_ticket_status(status)` the maintenance lists.
6. **Security in the schema.** Passwords are stored as hashes (`VARCHAR(255)` for future algorithms); reset tokens only as SHA-256 hashes (`CHAR(64)`); uploaded files under random names with the original name kept separately.

### 4.5.2 Tables and key fields

| No. | Table | Primary key | Foreign keys | Other important fields / unique keys |
|---|---|---|---|---|
| 1 | users | id | - | email (UNI), password (hash), role ENUM(admin, faculty, student), status |
| 2 | settings | skey | - | svalue |
| 3 | departments | id | - | name (UNI), code (UNI) |
| 4 | courses | id | department_id -> departments | name, duration_years; UQ(department_id, name) |
| 5 | semesters | id | course_id -> courses | number, name; UQ(course_id, number) |
| 6 | subjects | id | semester_id -> semesters | code (UNI), name, credits, needs_lab |
| 7 | faculty | id | user_id -> users (UNI), department_id -> departments | designation, phone |
| 8 | students | id | user_id -> users (UNI), semester_id -> semesters | roll_no (UNI), phone |
| 9 | faculty_subjects | id | faculty_id -> faculty, subject_id -> subjects | UQ(faculty_id, subject_id) |
| 10 | classrooms | id | - | name (UNI), capacity, type |
| 11 | timeslots | id | - | day ENUM(Mon..Sat), start_time, end_time; UQ(day, start_time) |
| 12 | timetable | id | semester_id, subject_id, faculty_id, classroom_id, timeslot_id | UQ(semester_id, timeslot_id), UQ(faculty_id, timeslot_id), UQ(classroom_id, timeslot_id) |
| 13 | holidays | id | - | hdate (UNI), title |
| 14 | attendance | id | student_id, subject_id, faculty_id | att_date, status ENUM(present, absent); UQ(student_id, subject_id, att_date) |
| 15 | attendance_codes | id | faculty_id, subject_id | att_date, code CHAR(6), expires_at |
| 16 | attendance_checkins | id | code_id -> attendance_codes, student_id | UQ(code_id, student_id) |
| 17 | marks | id | student_id, subject_id | exam_name, marks, max_marks; UQ(student_id, subject_id, exam_name) |
| 18 | notes | id | faculty_id, subject_id | title, file_name (random), original_name |
| 19 | notices | id | author_id -> users, semester_id -> semesters (nullable) | title, body, audience ENUM(all, students, faculty, class) |
| 20 | feedback | id | student_id, subject_id, faculty_id | rating 1-5, comment; UQ(student_id, subject_id) |
| 21 | leave_requests | id | faculty_id -> faculty | from_date, to_date, reason, status ENUM(pending, approved, rejected), admin_note |
| 22 | substitutions | id | timetable_id, original_faculty_id, substitute_faculty_id, leave_id (nullable) | sub_date; UQ(timetable_id, sub_date) |
| 23 | room_bookings | id | classroom_id, requested_by -> users, decided_by -> users (nullable) | booking_date, start_time, end_time, attendees, status ENUM(pending, approved, rejected, cancelled) |
| 24 | assets | id | classroom_id (nullable) | asset_tag (UNI), name, category, status ENUM(working, needs_repair, under_repair, retired), warranty_until, cost |
| 25 | maintenance_tickets | id | classroom_id, asset_id (both nullable), reported_by -> users | title, priority ENUM(low, medium, high), status ENUM(open, in_progress, resolved, closed), assigned_to, resolution, resolved_at |
| 26 | notifications | id | user_id -> users | message, link, is_read |
| 27 | password_resets | id | user_id -> users | token_hash CHAR(64), status ENUM(requested, issued, used, closed), expires_at, used_at |
| 28 | rate_limit_hits | id | - | bucket, hit_key, created_at |
| 29 | activity_log | id | user_id -> users (nullable) | action, detail, ip, created_at |

**Table 4.3** Database tables and key fields

### 4.5.3 Entity-relationship diagram

```mermaid
erDiagram
    users ||--o| faculty : "has profile"
    users ||--o| students : "has profile"
    departments ||--o{ courses : offers
    courses ||--o{ semesters : "divided into"
    semesters ||--o{ subjects : contains
    semesters ||--o{ students : enrols
    departments |o--o{ faculty : employs
    faculty ||--o{ faculty_subjects : teaches
    subjects ||--o{ faculty_subjects : "taught by"
    semesters ||--o{ timetable : attends
    subjects ||--o{ timetable : scheduled
    faculty ||--o{ timetable : takes
    classrooms ||--o{ timetable : hosts
    timeslots ||--o{ timetable : "occurs in"
    students ||--o{ attendance : "is marked"
    subjects ||--o{ attendance : "for"
    faculty ||--o{ attendance : records
    faculty ||--o{ attendance_codes : starts
    subjects ||--o{ attendance_codes : "for"
    attendance_codes ||--o{ attendance_checkins : "used in"
    students ||--o{ attendance_checkins : "checks in"
    students ||--o{ marks : scores
    subjects ||--o{ marks : "for"
    faculty ||--o{ notes : uploads
    subjects ||--o{ notes : "for"
    users ||--o{ notices : posts
    semesters |o--o{ notices : "targeted at"
    faculty ||--o{ leave_requests : applies
    students ||--o{ feedback : gives
    subjects ||--o{ feedback : "about"
    faculty ||--o{ feedback : receives
    users |o--o{ activity_log : performs
    classrooms ||--o{ room_bookings : "booked as"
    users ||--o{ room_bookings : requests
    users |o--o{ room_bookings : decides
    classrooms |o--o{ assets : houses
    classrooms |o--o{ maintenance_tickets : "problem in"
    assets |o--o{ maintenance_tickets : "problem with"
    users ||--o{ maintenance_tickets : reports
    timetable ||--o{ substitutions : "covered by"
    faculty ||--o{ substitutions : "original"
    faculty ||--o{ substitutions : "substitute"
    leave_requests |o--o{ substitutions : causes
    users ||--o{ notifications : receives
    users ||--o{ password_resets : requests

    users {
        int id PK
        varchar name
        varchar email UK
        varchar password
        enum role
        enum status
        timestamp created_at
    }
    settings {
        varchar skey PK
        varchar svalue
    }
    departments {
        int id PK
        varchar name UK
        varchar code UK
    }
    courses {
        int id PK
        int department_id FK
        varchar name
        tinyint duration_years
    }
    semesters {
        int id PK
        int course_id FK
        tinyint number
        varchar name
    }
    subjects {
        int id PK
        int semester_id FK
        varchar code UK
        varchar name
        tinyint credits
        tinyint needs_lab
    }
    faculty {
        int id PK
        int user_id FK
        int department_id FK
        varchar designation
        varchar phone
    }
    students {
        int id PK
        int user_id FK
        int semester_id FK
        varchar roll_no UK
        varchar phone
    }
    classrooms {
        int id PK
        varchar name UK
        int capacity
        varchar type
    }
    timeslots {
        int id PK
        enum day
        time start_time
        time end_time
    }
    faculty_subjects {
        int id PK
        int faculty_id FK
        int subject_id FK
    }
    timetable {
        int id PK
        int semester_id FK
        int subject_id FK
        int faculty_id FK
        int classroom_id FK
        int timeslot_id FK
    }
    attendance {
        int id PK
        int student_id FK
        int subject_id FK
        int faculty_id FK
        date att_date
        enum status
    }
    attendance_codes {
        int id PK
        int faculty_id FK
        int subject_id FK
        date att_date
        char code
        datetime expires_at
    }
    attendance_checkins {
        int id PK
        int code_id FK
        int student_id FK
        timestamp created_at
    }
    marks {
        int id PK
        int student_id FK
        int subject_id FK
        varchar exam_name
        decimal marks
        decimal max_marks
    }
    notes {
        int id PK
        int faculty_id FK
        int subject_id FK
        varchar title
        varchar file_name
        varchar original_name
    }
    notices {
        int id PK
        int author_id FK
        varchar title
        text body
        enum audience
        int semester_id FK
    }
    holidays {
        int id PK
        date hdate UK
        varchar title
    }
    leave_requests {
        int id PK
        int faculty_id FK
        date from_date
        date to_date
        varchar reason
        enum status
        varchar admin_note
    }
    feedback {
        int id PK
        int student_id FK
        int subject_id FK
        int faculty_id FK
        tinyint rating
        varchar comment
    }
    activity_log {
        int id PK
        int user_id FK
        varchar action
        varchar detail
        varchar ip
    }
    room_bookings {
        int id PK
        int classroom_id FK
        int requested_by FK
        varchar title
        date booking_date
        time start_time
        time end_time
        int attendees
        enum status
        int decided_by FK
    }
    assets {
        int id PK
        varchar asset_tag UK
        varchar name
        varchar category
        int classroom_id FK
        enum status
        date warranty_until
        decimal cost
    }
    maintenance_tickets {
        int id PK
        int classroom_id FK
        int asset_id FK
        int reported_by FK
        varchar title
        enum priority
        enum status
        varchar resolution
        datetime resolved_at
    }
    substitutions {
        int id PK
        int timetable_id FK
        date sub_date
        int original_faculty_id FK
        int substitute_faculty_id FK
        int leave_id FK
    }
    notifications {
        int id PK
        int user_id FK
        varchar message
        varchar link
        tinyint is_read
    }
    password_resets {
        int id PK
        int user_id FK
        char token_hash
        enum status
        datetime expires_at
        datetime used_at
    }
    rate_limit_hits {
        int id PK
        varchar bucket
        varchar hit_key
        datetime created_at
    }
```

**Figure 4.12** Entity-relationship diagram

---


# Chapter 5. Development

## 5.1 Development Approach

The project followed an **Agile, iterative and incremental** approach based on Scrum. The choice was driven by three observations made during requirement gathering: (1) users found it easier to react to working screens than to describe requirements in the abstract; (2) the riskiest part, the timetable generator, needed to be built and tried early; (3) the course evaluation itself happens in stages, so the product had to be demonstrable at every review.

**Roles.** The team leader acted as Scrum master; the internal guide acted as a proxy product owner who accepted or rejected stories at the sprint reviews; all members were developers and testers.

**Artefacts.** A product backlog of 35 user stories with acceptance criteria and story points was maintained (see [docs/USER_STORIES.md](USER_STORIES.md)). Each sprint had a sprint goal and a sprint backlog; the Definition of Done required code that follows the coding standards, CSRF protection and role checks on every page, business rules in a service class with tests where non-trivial, a passing test run, a demonstration in the browser and updated documentation.

**Events.** Sprint planning at the start of each sprint, short stand-ups three times a week, a sprint review with a demonstration at the end, and a retrospective that produced one or two concrete improvements (for example, "write the automated test before wiring a new rule into a page").

| Sprint | Period (2026) | Sprint goal | Main increments | Points |
|---|---|---|---|---|
| 0 | 1 - 12 July | Understand the problem and design the solution | Requirements, feasibility, ER model, UI sketches, tool set-up | - |
| 1 | 13 July - 9 August | An admin can sign in and set up the whole college | Authentication and portals, generic CRUD, faculty/student accounts, CSV import, promotion, dashboard | 27 |
| 2 | 10 August - 13 September | The college runs on a generated, clash-free timetable and attendance is recorded | Generator and conflict checker, Day/Week/Month views, attendance, check-in codes, planner, reports, marks, notes, notices, holidays | 49 |
| 3 | 14 September - 18 October | Rooms, equipment and staff absences are managed as shared resources | Room booking, free-room finder, inventory, maintenance tickets, leave, substitutions, utilisation report, notifications | 45 |
| 4 | 19 October - 22 November | Secure, tested and documented | Password reset, rate limiting, session hardening, protected downloads, service layer, 42 automated tests, documentation | 35 |

**Table 5.1** Sprint summary

**Evolution of the architecture.** The early increments were written as procedural page scripts that contained their SQL and rules directly. As the resource-management features grew, rules started to be needed in more than one place (for example, the clash test is used by the faculty request, the admin approval and the free-room finder) and became hard to test through the browser alone. In Sprint 4 the rules were therefore moved into the `src/` service layer, with constructor injection and a container, and older helpers were turned into thin facades over the new classes. This refactoring was done in small steps and protected by the new automated tests, which illustrates the iterative approach: design was allowed to improve as understanding grew.

## 5.2 Coding Standards Followed

The full standards are documented in [docs/CODING_STANDARDS.md](CODING_STANDARDS.md). The main points are:

1. **Structure.** One page script per screen in the portal folders; business rules in `src/Services`; infrastructure in `src/Core`; shared layout and helpers in `includes/`; secrets only in the git-ignored `config/local.php`.
2. **PSR-12-based style for classes.** Namespaces `App\Core`, `App\Security`, `App\Services`; one `final` class per file named after the class; four-space indentation; typed properties, parameters and return types; braces on their own line for classes and methods; visibility always declared; constants in `UPPER_SNAKE_CASE`.
3. **Naming.** PascalCase classes (`RoomBookingService`), camelCase methods and variables (`findConflicts`, `$ignoreBookingId`), snake_case helper functions (`csrf_check`, `render_timetable`), plural snake_case tables and `<entity>_id` foreign keys, status values in lower snake case.
4. **Documentation.** A docblock on every class explaining its rules; `@param` / `@return` with array shapes where useful; comments that explain *why* rather than *what*.
5. **Database access.** Only prepared statements through `Database` or the `q()` facades; transactions for multi-row changes; schema changes in both the full SQL file and an upgrade script.
6. **Output and requests.** Every dynamic value escaped with `e()`; every POST form with `csrf_field()` and every handler with `csrf_check()`; Post/Redirect/Get after every successful POST; `require_role()` at the top of every portal page.
7. **Errors.** Business-rule violations throw `ValidationException` with an actionable message; unexpected errors are logged with `error_log()` and shown to the user only as a generic message unless `APP_DEBUG` is on.
8. **Testing.** Every non-trivial rule has at least one positive and one negative automated test; tests are named as sentences describing behaviour.
9. **Version control.** Imperative commit subjects with explanatory bodies; feature branches and pull requests recommended for team work.

Example of the standard applied (from `src/Services/TimeRange.php`):

```php
/** True when [aStart, aEnd) and [bStart, bEnd) share at least one minute. Touching ranges do not overlap. */
public static function overlaps(string $aStart, string $aEnd, string $bStart, string $bEnd): bool
{
    $aStart = self::normalise($aStart); $aEnd = self::normalise($aEnd);
    $bStart = self::normalise($bStart); $bEnd = self::normalise($bEnd);
    return $aStart < $bEnd && $bStart < $aEnd;
}
```

## 5.3 GitHub Repository Details

| Item | Details |
|---|---|
| Repository URL | `https://github.com/<username>/college-resource-management` |
| Visibility | [Public / Private with the guide added as collaborator] |
| Default branch | `main` |
| Licence | Academic project (see README) |
| Ignored files | `config/local.php`, `config/ai.local.php`, uploaded notes, logs, OS files, `/vendor/` |
| Documentation in repository | `README.md`, `docs/PROJECT_REPORT.md`, `docs/UML.md`, `docs/DATA_DICTIONARY.md`, `docs/TEST_CASES.md`, `docs/CODING_STANDARDS.md`, `docs/USER_STORIES.md`, `docs/screenshots/` |
| Files under version control | 119 (before the documentation commit) |

### Commit history summary

The Git repository was initialised with a baseline import of the existing code (version 8, developed in the earlier sprints), after which the work of the final sprint was committed in logical steps:

| No. | Commit | Date | Summary | Size |
|---|---|---|---|---|
| 1 | `521da0a` | 09-12-2026 | Baseline: College Resource Management v8 (import of existing code) - portals, CRUD, timetable generator, attendance, check-in, marks, notes, notices, holidays, leave, assistant | 69 files, 3,791 insertions |
| 2 | `7b96450` | 09-12-2026 | Introduce OOP service layer and v9 schema - `src/Core`, `src/Security`, `src/Services`, autoloader, new tables, helpers turned into facades | 23 files, 1,645 insertions, 63 deletions |
| 3 | `929a837` | 09-12-2026 | Add resource management features and security hardening - room booking, inventory, maintenance, substitutions, lab rule, utilisation, notifications, password reset, rate limiting, protected downloads, session and header hardening, `router.php` | 39 files, 812 insertions, 83 deletions |
| 4 | `b92bd04` | 09-12-2026 | Add automated test suite (42 tests) - dependency-free runner, test database bootstrap, seven test classes | 10 files, 638 insertions |
| 5 | (this commit) | [date] | Documentation: README, project report, UML, data dictionary, test cases, coding standards, user stories, screenshots | - |

**Table 5.2** Commit history

Commit messages follow the convention of an imperative subject line and a body that lists the changes under headings such as *Features* and *Security*. Commits created with the help of the AI assistant carry a `Co-Authored-By` trailer, so the history itself discloses where AI assistance was used. For future work the team will use feature branches (`feature/<name>`) merged into `main` through pull requests with peer review, and will tag the versions submitted for each evaluation.

## 5.4 AI Tools, Libraries and APIs Used

| Tool / library / API | Type | Where and how it was used |
|---|---|---|
| **Claude (Anthropic)** | AI coding assistant | Used during development to suggest code, propose refactorings (for example, extracting the service layer), draft automated tests, review code for security issues and draft documentation. Every suggestion was read, run and tested by the team before it was kept, and the team members can explain the resulting code. Commits made with its help carry a `Co-Authored-By` trailer. |
| **Anthropic Claude Messages API** | External web API (optional, runtime) | Used by the in-app AI assistant (`includes/chatbot.php`) only when `CLAUDE_API_KEY` is configured. The request (`POST https://api.anthropic.com/v1/messages`, model from `CLAUDE_MODEL`, 500 max tokens, 25-second timeout) contains a system prompt and a compact fact sheet built only from the signed-in user's own data; the last eight messages of the conversation are kept in the session. On any error the assistant falls back to built-in rule-based answers from the database. |
| **Google Fonts** (Schibsted Grotesk) | Web font service | Typeface of the user interface, loaded from `fonts.googleapis.com`. |
| PHP standard extensions | Runtime libraries | PDO / pdo_mysql (database), mbstring (multibyte strings), cURL (only for the optional API), `random_bytes` / `random_int` (tokens and codes), `password_hash` (bcrypt). |
| XAMPP 8.2 | Development stack | Apache, MariaDB 10.4, PHP 8.2 and phpMyAdmin on Windows. |
| Git and GitHub | Version control | Source history, collaboration, documentation hosting (GitHub renders the Mermaid diagrams). |
| Mermaid | Diagram notation | All UML, ER and Gantt diagrams in the documentation. |
| Visual Studio Code, Chrome DevTools | Development tools | Editing, debugging, checking network requests and console errors. |

**Table 5.3** Tools, libraries and APIs

No third-party PHP or JavaScript libraries are used: charts are drawn with HTML and CSS, the table filter, confirmation dialogs, dark mode and chat widget are written in plain JavaScript, and the test runner and autoloader are custom. This keeps the system installable on a bare XAMPP system and makes every line of code part of the evaluated work.

## 5.5 Screenshots and Implementation Details

This section describes how each major module is implemented, with the classes and algorithms involved, followed by a screenshot of the running application (demo data, 9 December 2026). Screens not yet captured are marked with a placeholder.

### 5.5.1 Bootstrap, authentication and session security

Every page begins by including `config/db.php`. The bootstrap loads `config/app.php` (which first includes the git-ignored `config/local.php` so that local values win, and falls back to environment variables), registers the PSR-4 style autoloader from `src/autoload.php`, sets the time zone and calls `Session::start(SESSION_IDLE_MINUTES)`. The session cookie is named `CRMSESSID` and is `HttpOnly`, `SameSite=Lax` and `Secure` when the site runs over HTTPS. `Session::start()` stores the time of the last request and, if more than 30 minutes have passed, empties the session, regenerates its identifier and leaves a message explaining the sign-out. The bootstrap then sends `X-Frame-Options`, `X-Content-Type-Options` and `Referrer-Policy` headers, installs a global exception handler that logs the error and shows details only when `APP_DEBUG` is true, computes the base URL so that the application works in a sub-folder of `htdocs`, and opens the database connection through `Database::configure()` and `Database::instance()`. The MySQL session time zone is set to PHP's offset so that `NOW()` and PHP's `date()` agree.

`login.php` implements the sequence of Figure 4.5 with two rate-limit buckets (`login` keyed by e-mail and `login-ip` keyed by IP address). The `RateLimiter` stores each failed attempt in `rate_limit_hits` and counts rows whose `created_at` is within the window - a *sliding window* rather than fixed intervals, so an attacker cannot make 5 attempts at the end of one window and 5 more at the start of the next. Keys are lower-cased, trimmed and truncated to 190 characters before use, so `X@Test.com ` and `x@test.com` are the same key. Each portal page then calls `require_role('admin' | 'faculty' | 'student')`, which redirects a signed-out user to the sign-in page and a user of another role to their own dashboard.

![Figure 5.1 Sign-in page](screenshots/01-login.jpg)

**Figure 5.1** Sign-in page (demo accounts are shown only while `APP_DEMO` is true)

### 5.5.2 Dashboards and master data

The admin dashboard shows twelve counters (students, faculty, departments, courses, subjects, classrooms, scheduled periods, pending leaves, pending bookings, open maintenance issues, equipment items, password-reset requests) that link to their pages, followed by attendance by class with coloured bars, the number of students below the minimum, quick actions, a ten-day attendance trend, faculty workload and students per class. The charts are produced by `chart_bars()` and `chart_hbars()` in `functions.php` using only HTML elements whose heights or widths are percentages - no charting library is required.

Master-data screens use the generic `crud(array $cfg)` function. A page supplies the table name, the form fields (label, type, options as an array or as an SQL query, required flag, default) and the list query; `crud()` then renders the searchable list, the add/edit form, the delete button with a confirmation dialog, and handles the POST with CSRF validation, required-field checks and prepared INSERT/UPDATE/DELETE statements. For faculty and students (`user_role` set) it also creates or updates the linked `users` row inside the same transaction and enforces the password-strength rule. Duplicate keys and foreign-key violations (`SQLSTATE 23000`) become the friendly message "That record already exists, or it is still used by other records."

![Figure 5.2 Admin dashboard](screenshots/02-admin-dashboard.jpg)

**Figure 5.2** Admin dashboard

### 5.5.3 Timetable generation, conflict checking and views

`TimetableGenerator::generate(array $semesterIds, bool $replace, bool $shuffle = true)` implements the greedy algorithm of Figure 4.9. It loads all time slots ordered by weekday and time, all rooms ordered by capacity, splits rooms into laboratories and theory rooms, and fills the three busy maps from the existing timetable. For each class it counts the students (class strength) and loads the subjects with their first assigned faculty member, laboratory subjects first and higher credits first. For each subject it computes the number of periods still needed, chooses the room pool (laboratories only, or theory rooms followed by laboratories) and makes up to two passes over the shuffled slots, as described in Section 4.4. Each successful placement is inserted immediately and recorded in the busy maps. The method returns the numbers of placed and unplaced periods and of subjects without faculty, which the page shows as a message such as "Scheduled 37 period(s)."

Manual editing on `admin/timetable.php` validates a new period in three steps: the subject must belong to the selected class, the faculty member must be assigned to the subject, and `TimetableConflictChecker::check()` must return an empty string. The checker looks for an existing period of the same room, the same faculty member or the same class in that slot, compares the room capacity with the number of students and applies the laboratory rule, returning a sentence that names the conflicting faculty member, class or room. Because the `timetable` table also has the three composite unique keys, even a race between two administrators cannot create a clash; the insert would fail and be reported.

`render_timetable()` provides the Day, Week and Month views for all roles. The week view (`timetable_grid()`) is a grid of time slots by weekday with real dates; the month view is a calendar where each date shows up to three lectures and a "+n more" link to its day view; holidays from the `holidays` table replace lectures with the holiday name. The admin can view the timetable by class, by room or by faculty, and every view prints cleanly.

![Figure 5.3 Generated timetable](screenshots/03-timetable.jpg)

**Figure 5.3** Generated timetable, week view

### 5.5.4 Room booking and free-room finder

`RoomBookingService` is the heart of the resource-booking module. `findConflicts($roomId, $date, $start, $end, $ignoreBookingId)` first normalises the times with `TimeRange::normalise()`, then (unless the date is a holiday) loads the timetable lectures held in that room on the weekday of the date (`TimeRange::weekday()`), and finally loads approved bookings of that room on that date, excluding the booking being approved. Each candidate is tested with `TimeRange::overlaps()`, which treats intervals as half-open `[start, end)`: two intervals overlap exactly when `aStart < bEnd` and `bStart < aEnd`. A booking from 10:00 to 11:00 therefore does not clash with a lecture from 09:00 to 10:00, which matches how rooms are used in practice. The method returns human-readable descriptions of every clash, which are joined into the error message, for example "LH-201 is not free then: Lecture CE102 (...) 10:00-11:00."

`request()` validates the room, title, date format, that the date is not in the past and not more than 180 days ahead, that the end is after the start and that the number of attendees is between 1 and the room capacity, then calls `findConflicts()`. Faculty requests are stored as *pending* and all admins are notified through `NotificationService::sendToRole()`; admin bookings are stored as *approved* immediately. `decide()` accepts only pending bookings and re-runs the clash check before approval; `cancel()` lets the requester (or an admin) cancel a pending or approved booking. `freeRooms()` returns every room with enough seats for which `findConflicts()` finds nothing; it powers the faculty "Find a free room" step, which then offers a one-click request form per room, and the admin "Free on a date" finder, whose results link to a pre-filled booking form. A simpler slot-based finder ("Right now") lists rooms without a lecture in the current or chosen weekly slot.

![Figure 5.4 Room bookings](screenshots/04-room-bookings.jpg)

**Figure 5.4** Room bookings: pending requests with approve / reject, and direct booking by the admin

[Screenshot: Faculty - Book a room - docs/screenshots/09-faculty-bookings.jpg]

### 5.5.5 Equipment inventory

The inventory is managed with the generic CRUD page configured for the `assets` table: unique asset tag, name/model, category (projector, smart board, computer, air conditioner, networking, audio, lab instrument, furniture, other), location (a classroom or the store room), condition (working, needs repair, under repair, retired), purchase date, warranty end date, cost and notes. Above the list, `UtilisationService::assetsByStatus()` shows how many items are in each condition. Equipment is linked to maintenance tickets, so the condition column is normally updated automatically rather than by hand.

![Figure 5.5 Equipment inventory](screenshots/05-equipment.jpg)

**Figure 5.5** Equipment inventory

### 5.5.6 Maintenance tickets

Students and faculty report problems through a shared page (`render_maintenance_page()` and `handle_maintenance_post()` in `functions.php`); admins can also log issues. `MaintenanceService::report()` validates that there is a title, a valid priority and at least a room or an equipment item; if only the equipment is given, the room is taken from the equipment's location. Inside one transaction it inserts the ticket, changes a *working* asset to *needs repair* and notifies all admins. `update()` enforces the allowed statuses, requires a resolution text before a ticket is resolved or closed, keeps the first resolution time, maps the ticket status to the asset condition (open to needs repair, in progress to under repair, resolved or closed to working; retired assets are never changed) and notifies the reporter whenever the status changes. `stats()` returns the counts by status and the average time to fix in hours, computed in SQL with `AVG(TIMESTAMPDIFF(MINUTE, created_at, resolved_at)) / 60`. The admin list is ordered by status and then by priority (high first), so urgent open problems are always at the top.

![Figure 5.6 Maintenance tickets](screenshots/06-maintenance.jpg)

**Figure 5.6** Maintenance tickets with status counters and average time to fix

### 5.5.7 Resource utilisation report

`UtilisationService::rooms()` computes, for every room, the number of weekly timetable periods, the occupancy percentage (periods divided by the number of weekly slots), the approved bookings in the next 30 days, the number of non-retired equipment items and the open tickets, and sorts rooms by occupancy. The page shows the average occupancy, the number of rooms used less than 20 % of the time (with a suggestion to use them for bookings or exams), open maintenance issues, equipment by category with total value, and assets whose warranty ends within 60 days (`warrantyExpiring(60)`), so that warranty repairs can be claimed in time. The room table can be exported to CSV for further analysis.

![Figure 5.7 Utilisation report](screenshots/07-utilisation.jpg)

**Figure 5.7** Resource utilisation report

### 5.5.8 Leave and substitute faculty

Faculty apply for leave with a date range and reason; the admin approves or rejects with an optional note, the faculty member is notified, and after an approval the admin is taken directly to the substitution page for that leave. `SubstitutionService::affectedLectures($leaveId)` walks through each date of the approved leave (at most 31 days), skips holidays, and lists the absent faculty member's timetable periods on that weekday together with any substitute already assigned. `availableSubstitutes($timetableId, $date)` is a single SQL query with three `NOT EXISTS` sub-queries: the candidate must be active, must not be the original teacher, must have no own lecture in that time slot, must not be on approved leave on that date and must not already be substituting another lecture in the same slot on that date. Candidates are ordered by same department first, then by lowest weekly load, then by name. `assign()` re-checks that the chosen person is still in that list (so a stale form cannot assign a busy teacher), stores the substitution with an upsert on the unique key `(timetable_id, sub_date)`, and notifies the substitute, who sees the duty on the faculty dashboard through `dutiesFor()`.

![Figure 5.8 Substitutions](screenshots/08-substitutions.jpg)

**Figure 5.8** Substitute faculty assignment for an approved leave

### 5.5.9 Attendance, check-in codes and the attendance planner

Faculty choose one of their assigned subjects and a date. The save handler accepts only students of that subject's class, refuses future dates, holidays and dates older than the `attendance_lock_days` setting, and writes all marks in one transaction using `INSERT ... ON DUPLICATE KEY UPDATE`, so saving again corrects marks instead of duplicating them.

For self check-in, the faculty member starts a code generated with `random_int(100000, 999999)`, valid for a chosen 1 to 60 minutes. A student's entry is accepted only if the code exists for today, has not expired and belongs to a subject of the student's own class; the check-in and the *present* attendance mark are then written in one transaction. Each wrong entry is recorded in the `checkin` rate-limit bucket keyed by the student, and after five wrong codes in ten minutes the student must wait - which reduces the chance of guessing a valid code from roughly 1 in 900,000 per try to a negligible number within the code's lifetime.

`AttendancePlanner::plan($present, $total, $minPercent)` solves two small inequalities. If the student is at or above the minimum, the largest number `m` of further classes that can be missed satisfies `present / (total + m) >= min/100`, giving `m = floor(present x 100 / min - total)`. If the student is below the minimum, the smallest number `n` of consecutive classes needed satisfies `(present + n) / (total + n) >= min/100`, giving `n = ceil((min x total - 100 x present) / (100 - min))`; with a 100 % requirement a student below it can never recover. `advice()` turns the result into sentences such as "You can miss 2 more class(es) and stay at 75%" or "Attend the next 3 class(es) in a row to reach 75%".

[Screenshot: Faculty - Take attendance - docs/screenshots/10-faculty-attendance.jpg]

[Screenshot: Student - My attendance with planner - docs/screenshots/11-student-attendance.jpg]

[Screenshot: Student - Check in - docs/screenshots/12-student-checkin.jpg]

### 5.5.10 Marks, notes, notices and feedback

Marks are entered per subject and exam name; values outside 0 to the maximum are skipped and counted in the message. Notes are uploaded with an extension allow-list, a 10 MB limit and a random stored file name (`bin2hex(random_bytes(8))` plus the extension). The `uploads/notes` folder is denied by `.htaccess` (and by `router.php` under the built-in server); files are served only by `download.php`, which allows the admin, the uploading faculty member or a faculty member assigned to the subject, and students whose class is the subject's class, and sends the file as an attachment with a sanitised name and `nosniff`. Notices are targeted (`visible_notices()` filters by role and class). Student feedback stores a 1-5 rating and optional comment per subject; the admin sees averages per faculty member and subject, and faculty never see student names.

### 5.5.11 Password reset

The three steps of Figure 4.7 are implemented by `forgot_password.php`, `admin/password_resets.php` and `reset_password.php` on top of `PasswordResetService`. `request()` silently ignores unknown e-mails, so the page cannot be used to discover accounts, and the page itself is limited to five requests per IP per hour. `issue()` creates a 64-character token, stores `hash('sha256', $token)` and an expiry time, and returns the raw token for one-time display; `findValid()` looks up the hash and checks status and expiry; `complete()` checks password strength and, in one transaction, stores the new `password_hash()` and marks the reset as used with the hash removed. The admin can also start a reset directly for a person at the office counter (`issueForUser()`), which closes any older open request.

### 5.5.12 Notifications, assistant, dark mode and administration utilities

`NotificationService` writes rows for single users or all active users of a role; the bell in the top bar shows the unread count and `notifications.php` lists the latest 60 and marks them read. The assistant (`chat.php` with `includes/chatbot.php`) accepts JSON requests protected by the CSRF token and answers from the database with keyword rules per role (attendance and plan, today's and next class, marks, notes, notices, holidays, leave status, counts, free rooms, defaulters), or through Claude when a key is configured. The admin also has settings, an activity log of the latest 200 actions with user and IP, a global search across students, faculty, subjects and rooms, CSV student import with per-row error reporting, semester promotion and a one-click SQL backup that exports the structure and data of every table. A dark theme is applied through CSS custom properties and remembered in `localStorage`.

[Screenshot: AI assistant - docs/screenshots/13-assistant.jpg]

[Screenshot: Dark mode - docs/screenshots/14-dark-mode.jpg]

### 5.5.13 Testing results

The automated suite (`php tests/run.php`) rebuilds a separate test database from the production schema before every database test and runs 49 tests in eight classes. The latest run on 9 December 2026 reported **49 passed, 0 failed in 25.0 s**. In addition, the main end-to-end flows were executed in Chrome: faculty booking request and admin approval with a note; a booking over a timetable lecture rejected with "LH-201 is not free then: Lecture CE102 ..."; timetable generation placing 37 of 37 periods; substitute assignment; a maintenance ticket resolved with the asset returning to *working* and the average fix time displayed; a password-reset link issued, used once and rejected on reuse; check-in locked after five wrong codes; an issue reported by a student; dark mode; and no JavaScript console errors. The full list of automated tests and 48 manual test cases is in [docs/TEST_CASES.md](TEST_CASES.md).

| Test class | Kind | Tests | Result |
|---|---|---|---|
| AttendancePlannerTest | Unit | 7 | All passed |
| TimeRangeTest | Unit | 5 | All passed |
| RoomBookingServiceTest | Integration | 10 | All passed |
| TimetableTest | Integration | 5 | All passed |
| MaintenanceServiceTest | Integration | 5 | All passed |
| SubstitutionServiceTest | Integration | 4 | All passed |
| SecurityTest | Integration / security | 6 | All passed |
| LeaveServiceTest | Integration | 7 | All passed |
| **Total** | | **49** | **49 passed, 0 failed** |

**Table 5.4** Automated test summary

---


# Chapter 6. Proposed Enhancements

The current version satisfies the requirements defined for this semester. During development, user feedback and our own testing identified many directions in which the system can grow. They are listed below in approximate order of value to the college.

1. **E-mail and SMS notifications.** Notifications are currently in-app only, and password-reset links are handed over by the admin. Integrating an SMTP service (for example through PHPMailer) and an SMS gateway would deliver booking decisions, substitution duties, attendance warnings and reset links directly, with user-level preferences for which events to receive.
2. **Progressive Web App and mobile application.** The responsive interface works on phones, but a Progressive Web App with a manifest, offline caching of the timetable and push notifications - or a native Flutter/Android application consuming a JSON API - would make daily use by students and faculty more convenient.
3. **QR-code attendance and geofencing.** The six-digit check-in code could be complemented by a rotating QR code displayed on the classroom projector, optionally combined with location or Wi-Fi network checks, to make proxy attendance harder.
4. **Smarter timetable optimisation.** The greedy generator guarantees feasibility but not optimality. A second phase using local search, simulated annealing or an integer-programming solver could minimise gaps in teachers' days, balance daily load, honour teacher preferences and unavailable times, keep laboratory sessions in consecutive double periods and handle divisions, batches and elective groups.
5. **Date-specific timetable changes.** Allow rescheduling, cancelling or swapping a single lecture on a specific date (not only through bookings), with automatic notification of the class.
6. **Examination module and seating arrangement.** Exam timetables, invigilation duties planned with the same conflict engine, and automatic seating plans that use room capacities and avoid seating students of the same subject together.
7. **Library management.** Catalogue, issue and return, due-date reminders and fines, linked to the same student accounts.
8. **Fees and accounts.** Fee structures per course, online payment through a payment gateway, receipts and dues reports.
9. **Parent portal.** Read-only access for parents to attendance, marks and notices, with alerts when attendance falls below the minimum.
10. **Hostel and transport.** Room allocation in hostels and bus-route management as further shared resources.
11. **Preventive maintenance and asset lifecycle.** Scheduled servicing (for example, projector lamp hours, AC servicing every six months), vendor and contract records, depreciation and disposal workflow, barcode or QR labels for asset tags scanned from a phone.
12. **Self-service account deactivation and bulk operations.** User interface to deactivate accounts (the `users.status` column already supports it), bulk edits and CSV import for faculty, rooms and equipment.
13. **Migration to a framework.** Porting the application to Laravel (routing, Eloquent ORM, Blade templates, queues for notifications, built-in authentication and authorisation policies) would make further growth easier. The existing service classes and tests would map naturally onto Laravel services and PHPUnit feature tests.
14. **Continuous integration and deployment.** A GitHub Actions workflow could start a MySQL service, run `php tests/run.php` on every push and pull request, and run static analysis (PHPStan) and a coding-standard checker (PHP_CodeSniffer, PSR-12). Containerising the application with Docker would make deployment repeatable.
15. **Multi-campus and multi-institute support.** Add a campus/institute dimension to rooms, departments and users so that one installation can serve several campuses, with campus-level administrators and cross-campus resource sharing.
16. **Single sign-on and two-factor authentication.** Sign-in through the university's identity provider (SAML/OAuth 2.0) and optional TOTP-based second factor for administrators.
17. **Analytics and prediction.** Trend dashboards across semesters, prediction of students at risk of attendance shortage, and forecasts of equipment failure from maintenance history.
18. **Accessibility and localisation.** A full WCAG 2.1 AA audit and Gujarati and Hindi user-interface translations (the assistant already accepts some Hindi and Gujarati keywords).

---

# Chapter 7. Conclusion

The project set out to replace the fragmented, manual handling of a college's shared resources with a single, secure, rule-enforcing web application, and it has achieved that aim. College Resource Management provides three role-based portals over a normalised 29-table database and covers the complete cycle of resource use: defining rooms, time slots, subjects and staff; generating a clash-free weekly timetable; booking rooms for additional activities without conflicts; recording and repairing equipment; covering lectures when teachers are on leave; and recording attendance, marks and notes while keeping every user informed through dashboards and notifications.

From a technical perspective, the project demonstrates several important software-engineering ideas. The timetable problem was modelled as constraint satisfaction and solved with a greedy, most-constrained-first heuristic that is fast and always produces a valid timetable when resources permit, while composite unique keys guarantee the same rules at the database level. Room booking was reduced to an interval-overlap test over half-open intervals, applied consistently in searching, requesting and approving. Business rules were separated from presentation into small, single-purpose service classes connected through constructor injection and a container, and the Singleton database class provided a seam for testing. That design made it possible to write 49 automated unit and integration tests, all of which pass, against a disposable copy of the real schema. Security was treated as a requirement rather than an afterthought: prepared statements, output escaping, CSRF tokens, adaptive password hashing, sliding-window rate limiting, session hardening, hashed one-time reset tokens and protected file delivery address the most common risks identified by OWASP.

From a process perspective, the iterative Agile approach proved its value. Early, demonstrable increments produced useful feedback - for example, the need for date-based room availability and for substitute suggestions emerged from sprint reviews - and the decision to refactor towards a service layer was taken once the growing number of shared rules made it necessary, with tests protecting the change.

The system also has clear limitations: the generator does not optimise soft preferences, notifications are in-app only, and modules such as examinations, library and fees are outside the current scope. These form a natural road map, described in Chapter 6. Overall, the project delivers a working, tested and documented system that can be deployed on a standard XAMPP installation, and it has given the team practical experience of requirement analysis, database design, algorithm design, secure web development, automated testing, version control and technical documentation.

---

# Chapter 8. Bibliography

References are listed in IEEE style.

**Books**

[1] R. S. Pressman and B. R. Maxim, *Software Engineering: A Practitioner's Approach*, 9th ed. New York, NY, USA: McGraw-Hill Education, 2020.

[2] I. Sommerville, *Software Engineering*, 10th ed. Boston, MA, USA: Pearson, 2016.

[3] W. Royce, *Software Project Management: A Unified Framework*. Reading, MA, USA: Addison-Wesley, 1998.

[4] R. C. Martin, *Clean Code: A Handbook of Agile Software Craftsmanship*. Upper Saddle River, NJ, USA: Prentice Hall, 2008.

[5] E. Gamma, R. Helm, R. Johnson and J. Vlissides, *Design Patterns: Elements of Reusable Object-Oriented Software*. Reading, MA, USA: Addison-Wesley, 1994.

[6] R. Elmasri and S. B. Navathe, *Fundamentals of Database Systems*, 7th ed. Boston, MA, USA: Pearson, 2016.

[7] G. Booch, J. Rumbaugh and I. Jacobson, *The Unified Modeling Language User Guide*, 2nd ed. Boston, MA, USA: Addison-Wesley, 2005.

**Standards and bodies of knowledge**

[8] IEEE Computer Society, *Guide to the Software Engineering Body of Knowledge (SWEBOK Guide)*, Version 4.0. Los Alamitos, CA, USA: IEEE Computer Society, 2024.

[9] Project Management Institute, *A Guide to the Project Management Body of Knowledge (PMBOK Guide)*, 7th ed. Newtown Square, PA, USA: PMI, 2021.

[10] K. Schwaber and J. Sutherland, "The Scrum Guide," 2020. [Online]. Available: https://scrumguides.org/

[11] PHP Framework Interop Group, "PSR-12: Extended Coding Style," 2019. [Online]. Available: https://www.php-fig.org/psr/psr-12/

**Online documentation**

[12] The PHP Group, "PHP Manual." [Online]. Available: https://www.php.net/manual/en/ (sections on PDO, password hashing, sessions, random_bytes).

[13] MariaDB Foundation, "MariaDB Server Documentation." [Online]. Available: https://mariadb.com/kb/en/documentation/

[14] Oracle Corporation, "MySQL 8.0 Reference Manual." [Online]. Available: https://dev.mysql.com/doc/refman/8.0/en/

[15] OWASP Foundation, "OWASP Top 10: 2021." [Online]. Available: https://owasp.org/Top10/

[16] OWASP Foundation, "OWASP Cheat Sheet Series" (SQL Injection Prevention, Cross Site Scripting Prevention, Cross-Site Request Forgery Prevention, Password Storage, Session Management, Forgot Password, File Upload). [Online]. Available: https://cheatsheetseries.owasp.org/

[17] Mermaid, "Mermaid Documentation: Diagram Syntax." [Online]. Available: https://mermaid.js.org/

[18] Anthropic, "Claude API Documentation: Messages API." [Online]. Available: https://docs.anthropic.com/

[19] Mozilla, "MDN Web Docs: HTML, CSS and JavaScript." [Online]. Available: https://developer.mozilla.org/

[20] Apache Software Foundation, "Apache HTTP Server 2.4 Documentation: .htaccess files and access control." [Online]. Available: https://httpd.apache.org/docs/2.4/

**Research on timetabling**

[21] E. K. Burke and S. Petrovic, "Recent research directions in automated timetabling," *European Journal of Operational Research*, vol. 140, no. 2, pp. 266-280, 2002.

[22] A. Schaerf, "A survey of automated timetabling," *Artificial Intelligence Review*, vol. 13, no. 2, pp. 87-127, 1999.

---

*End of report.*

