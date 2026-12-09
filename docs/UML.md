# UML and Design Diagrams

**Project:** College Resource Management  
All diagrams are written in [Mermaid](https://mermaid.js.org/), which GitHub renders directly. Class names, method names, table names and statuses are taken from the source code (`src/`, `includes/`, `admin/`, `faculty/`, `student/`) and from `database/college_resource_management.sql`.

## Contents

1. [Use case diagram](#1-use-case-diagram)
2. [Component / package diagram](#2-component--package-diagram)
3. [Class diagram](#3-class-diagram)
4. [Sequence diagrams](#4-sequence-diagrams)
   - 4.1 Room booking request and approval
   - 4.2 Sign-in with rate limiting
   - 4.3 Maintenance ticket lifecycle
   - 4.4 Forgot password with admin-issued one-time link
5. [Activity diagrams](#5-activity-diagrams)
   - 5.1 Automatic timetable generation
   - 5.2 Room booking approval
   - 5.3 Student self check-in
6. [State diagrams](#6-state-diagrams)
7. [Entity-relationship diagram](#7-entity-relationship-diagram)

---

## 1. Use case diagram

Mermaid has no native use case notation, so actors are drawn as circles and use cases as rounded boxes inside the system boundary. Dotted arrows marked `include` show behaviour that is always executed as part of another use case.

<!-- D:uc -->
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

| Actor | Description |
|---|---|
| Admin | College office / administrator. Owns master data, scheduling, resources, approvals and system settings. |
| Faculty | Teaching staff. Works only with the subjects assigned to them, their own bookings, notes, notices and leave. |
| Student | Sees only their own class (semester), own attendance, marks, notes and notices. |

---

## 2. Component / package diagram

<!-- D:comp -->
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

---

## 3. Class diagram

All classes are `final`. `Database` is a Singleton; `Container` is a static registry that creates every service once and injects its dependencies. `AttendancePlanner` and `TimeRange` are stateless utility classes with static methods. Services signal broken business rules by throwing `ValidationException`.

<!-- D:class -->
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

**Procedural layer.** Pages do not call constructors themselves; they use `Container::bookings()` etc., or the helper facades in `includes/functions.php`: `q()`, `q1()`, `qv()` (delegate to `Database::all/one/value`), `tt_conflict()` (delegates to `TimetableConflictChecker::check`), `pct()`, `att_need()`, `att_plan_text()` (delegate to `AttendancePlanner`), `handle_action()` (turns a `ValidationException` into a red flash message), `crud()` (generic list/add/edit/delete page), `render_timetable()` (Day/Week/Month views), `csrf_token()`, `csrf_field()`, `csrf_check()` and `e()`.

---

## 4. Sequence diagrams

### 4.1 Room booking request and approval

<!-- D:seq_booking -->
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

### 4.2 Sign-in with rate limiting

<!-- D:seq_login -->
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

### 4.3 Maintenance ticket lifecycle

<!-- D:seq_maint -->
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

### 4.4 Forgot password with admin-issued one-time link

<!-- D:seq_reset -->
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

---

## 5. Activity diagrams

### 5.1 Automatic timetable generation

`TimetableGenerator::generate()` is a greedy constraint-satisfaction algorithm with two passes.

<!-- D:act_tt -->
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

### 5.2 Room booking approval

<!-- D:act_booking -->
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

### 5.3 Student self check-in

<!-- D:act_checkin -->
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

---

## 6. State diagrams

<!-- D:state -->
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

Asset status follows the ticket: `open` sets the asset to `needs_repair`, `in_progress` to `under_repair`, `resolved` or `closed` back to `working`; a `retired` asset is never changed. Password reset rows move `requested` to `issued` to `used`, or to `closed` when an admin starts a new reset for the same user. Leave requests move `pending` to `approved` or `rejected`.

---

## 7. Entity-relationship diagram

All 29 tables with their keys. `PK` = primary key, `FK` = foreign key, `UK` = unique key. Full column details are in [DATA_DICTIONARY.md](DATA_DICTIONARY.md).

<!-- D:er -->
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

`settings`, `holidays` and `rate_limit_hits` have no foreign keys: `settings` is a key/value store, `holidays` is checked by date, and rate-limit keys may be e-mail addresses that do not belong to any account.
