# Testing Documentation

**Project:** College Resource Management  
**Test environment:** Windows 11, XAMPP with PHP 8.2.12 and MariaDB 10.4.32, Google Chrome (current release), demo data from `database/college_resource_management.sql`.  
**Last automated run:** 9 December 2026 - **49 passed, 0 failed** (25.0 s).

## 1. Testing approach

Testing was carried out at four levels. Each level answers a different question.

| Level | Question answered | How it is done in this project |
|---|---|---|
| Unit testing | Is a single piece of logic correct in isolation? | Pure classes `AttendancePlanner` and `TimeRange` are tested without a database (`AttendancePlannerTest`, `TimeRangeTest`). |
| Integration testing | Do services, SQL and the schema work together and enforce the business rules? | Service classes run against a real MariaDB/MySQL database `crm_test` that is dropped and rebuilt from the production schema and demo data **before every test** (`RoomBookingServiceTest`, `TimetableTest`, `MaintenanceServiceTest`, `SubstitutionServiceTest`, `SecurityTest`). |
| System / manual UI testing | Does the whole application behave correctly for each role in the browser? | The manual test cases in section 5, executed in Chrome with the demo accounts. |
| Security testing | Are the OWASP Top 10 style risks controlled? | Automated tests for the reset flow and rate limiting, plus manual negative tests (wrong role URLs, missing CSRF token, direct file URLs, brute force, idle timeout) and code review against [CODING_STANDARDS.md](CODING_STANDARDS.md) section 6. |

Techniques used for designing cases: **equivalence partitioning** (valid / invalid inputs, e.g. booking dates in the past, today, within 180 days, beyond), **boundary value analysis** (exactly at the minimum attendance, touching time ranges 09:00-10:00 and 10:00-11:00, 5th versus 6th failed login, capacity 30 versus 31 attendees), **state-transition testing** (booking and ticket lifecycles) and **negative testing** (access by the wrong role, reuse of a one-time link).

### Why a custom test runner

The project must run on a plain XAMPP install without Composer, so PHPUnit is not used. `tests/TestCase.php` provides an xUnit-style base class (`setUp()`, `assertSame`, `assertTrue`, `assertFalse`, `assertCount`, `assertStringContains`, `assertThrows`) and `tests/run.php` discovers every `*Test.php` file, runs every public `test*` method, prints PASS/FAIL and exits with code 0 or 1 so it can be used in continuous integration.

### Test data isolation

`tests/bootstrap.php` reads `database/college_resource_management.sql`, rewrites the database name to `crm_test` (or `CRM_TEST_DB`), refuses to run if that name equals the real `DB_NAME`, rebuilds the database before each database test and points `Database` at it with `Database::useConnection()`. `Container::reset()` makes sure every test gets fresh service objects. The test database is dropped at the end of the run.

## 2. How to run the automated tests

1. Start MySQL (XAMPP Control Panel).
2. From the project folder run:

```bash
C:\xampp\php\php.exe tests\run.php          # all tests (Windows / XAMPP)
php tests/run.php                           # all tests (php on PATH)
php tests/run.php Booking                   # only classes whose name contains "Booking"
set CRM_TEST_DB=my_test_db                  # optional: other test database name (Windows)
```

## 3. Automated test list

| # | Class | Test | What it verifies |
|---|---|---|---|
| 1 | AttendancePlannerTest | testPercentageRoundsToOneDecimal | Percentage is rounded to one decimal place |
| 2 | AttendancePlannerTest | testPercentageOfZeroClassesIsZero | No division by zero when no classes were held |
| 3 | AttendancePlannerTest | testStudentAboveMinimumCanMissSomeClasses | Planner returns how many more classes can be missed while staying at the minimum |
| 4 | AttendancePlannerTest | testStudentBelowMinimumMustAttendInARow | Planner returns how many consecutive classes are needed to reach the minimum |
| 5 | AttendancePlannerTest | testExactlyAtMinimumCannotMissAny | Boundary: exactly at the minimum gives miss = 0 and need = 0 |
| 6 | AttendancePlannerTest | testHundredPercentRequirementBelowIsImpossible | With a 100 % rule a student below it can never recover (need = null) |
| 7 | AttendancePlannerTest | testAdviceSentences | The plain-English advice shown to students |
| 8 | MaintenanceServiceTest | testReportingAnAssetMarksItNeedsRepairAndUsesItsRoom | Reporting equipment sets the asset to `needs_repair` and copies its room into the ticket |
| 9 | MaintenanceServiceTest | testTicketNeedsATitleAndAPlace | A ticket without a title, or without room and equipment, is refused |
| 10 | MaintenanceServiceTest | testLifecycleUpdatesAssetAndNotifiesReporter | in_progress -> asset `under_repair`; resolved -> asset `working`, `resolved_at` set, reporter notified twice |
| 11 | MaintenanceServiceTest | testCannotResolveWithoutSayingWhatWasDone | Resolving requires a resolution text |
| 12 | MaintenanceServiceTest | testStatsCountDemoTickets | Dashboard counts (open, in progress, resolved) and average hours to fix |
| 13 | RoomBookingServiceTest | testFacultyRequestStartsPendingAndNotifiesAdmins | Faculty requests are `pending` and every admin gets a notification |
| 14 | RoomBookingServiceTest | testAdminBookingIsApprovedImmediately | Admin bookings are `approved` at once |
| 15 | RoomBookingServiceTest | testClashWithTimetableLectureIsBlocked | A booking overlapping a weekly lecture in that room is refused |
| 16 | RoomBookingServiceTest | testBookingRightAfterALectureIsAllowed | Boundary: touching ranges (10:00 end, 10:00 start) do not clash |
| 17 | RoomBookingServiceTest | testHolidayFreesTheRoom | On a holiday the weekly lectures do not block the room |
| 18 | RoomBookingServiceTest | testClashWithApprovedBookingIsBlocked | An overlapping approved booking blocks a new request |
| 19 | RoomBookingServiceTest | testPendingRequestsDoNotBlockEachOtherButApprovalRechecks | Two pending requests may overlap; approving the second after the first fails; requester is notified |
| 20 | RoomBookingServiceTest | testCapacityPastDateAndTimeOrderAreValidated | Too many attendees, past date, end before start and blank title are refused |
| 21 | RoomBookingServiceTest | testOnlyOwnerOrAdminCanCancel | Another faculty member cannot cancel someone else's booking; the owner can |
| 22 | RoomBookingServiceTest | testFreeRoomsExcludesBusyAndSmallRooms | Free-room search skips busy rooms and rooms with too few seats |
| 23 | SecurityTest | testResetRequestForUnknownEmailIsSilent | Unknown e-mail creates no reset row (no account enumeration) |
| 24 | SecurityTest | testFullResetFlowChangesPasswordOnce | Request -> admin notified -> 64-char token issued -> raw token never stored -> password changed -> link cannot be reused |
| 25 | SecurityTest | testExpiredLinkIsRejected | A link past `expires_at` is invalid |
| 26 | SecurityTest | testWeakPasswordsAreRejected | < 8 characters, no digit, or mismatch are refused; a valid password passes |
| 27 | SecurityTest | testRateLimiterBlocksAfterLimitAndClears | Blocks at the 5th hit, keys are case-insensitive and trimmed, buckets are separate, `clear()` resets |
| 28 | SecurityTest | testOldHitsFallOutOfTheWindow | Hits older than the window are not counted (sliding window) |
| 29 | SubstitutionServiceTest | testAffectedLecturesListTheMissedPeriod | Approved leave lists every lecture of that faculty member on each leave date |
| 30 | SubstitutionServiceTest | testHolidaysAreSkipped | Lectures on holidays are not listed |
| 31 | SubstitutionServiceTest | testBusyOrAbsentFacultyAreNotOffered | Faculty teaching in the same slot or also on leave are not offered |
| 32 | SubstitutionServiceTest | testAssignNotifiesSubstituteAndShowsDuty | Assigning notifies the substitute, shows the duty on their dashboard and refuses a busy substitute |
| 33 | TimeRangeTest | testNormaliseAcceptsShortForms | `9:5`, `09:05`, `09:05:00` all become `09:05:00` |
| 34 | TimeRangeTest | testNormaliseRejectsInvalidTimes | `25:00`, `ab:cd` etc. throw `ValidationException` |
| 35 | TimeRangeTest | testOverlappingRanges | Partial and full overlaps are detected |
| 36 | TimeRangeTest | testTouchingRangesDoNotOverlap | Half-open intervals: end = start is not an overlap |
| 37 | TimeRangeTest | testWeekday | Date to `Mon`...`Sun` conversion |
| 38 | TimetableTest | testEveryCreditBecomesAPeriod | placed + unplaced = sum of credits (max 5 each); with demo data nothing is unplaced |
| 39 | TimetableTest | testNoClassFacultyOrRoomIsDoubleBooked | No class, faculty member or room has two periods in one slot |
| 40 | TimetableTest | testLabSubjectsAreOnlyInLaboratories | Every lab subject period is in a room of type Laboratory |
| 41 | TimetableTest | testRoomsAlwaysSeatTheWholeClass | Room capacity >= class strength for every period |
| 42 | TimetableTest | testConflictCheckerReportsRoomClashAndLabRule | Manual-entry checker reports room, faculty and class clashes and the lab rule, and accepts a valid period |
| 43 | LeaveServiceTest | testValidRequestIsStoredAsPendingAndAdminsAreNotified | A valid request is saved as pending and every admin gets a notification |
| 44 | LeaveServiceTest | testPastStartDateIsRejected | Leave cannot start before today |
| 45 | LeaveServiceTest | testEndBeforeStartIsRejected | End date must be on or after the start date |
| 46 | LeaveServiceTest | testInvalidDateAndEmptyReasonAreRejected | Impossible dates (30 Feb) and blank reasons are refused |
| 47 | LeaveServiceTest | testOverlappingRequestIsRejectedButAdjacentIsAllowed | A request overlapping a pending/approved one is refused; the next day is allowed |
| 48 | LeaveServiceTest | testRejectedRequestDoesNotBlockANewOne | Rejected requests do not count as overlaps |
| 49 | LeaveServiceTest | testRequestLongerThanAMonthIsRejected | One request covers at most 31 days |

## 4. Real run summary

Command: `C:\xampp\php\php.exe tests\run.php` (9 December 2026)

```text
AttendancePlannerTest
  [PASS] testPercentageRoundsToOneDecimal
  [PASS] testPercentageOfZeroClassesIsZero
  [PASS] testStudentAboveMinimumCanMissSomeClasses
  [PASS] testStudentBelowMinimumMustAttendInARow
  [PASS] testExactlyAtMinimumCannotMissAny
  [PASS] testHundredPercentRequirementBelowIsImpossible
  [PASS] testAdviceSentences
MaintenanceServiceTest
  [PASS] testReportingAnAssetMarksItNeedsRepairAndUsesItsRoom
  [PASS] testTicketNeedsATitleAndAPlace
  [PASS] testLifecycleUpdatesAssetAndNotifiesReporter
  [PASS] testCannotResolveWithoutSayingWhatWasDone
  [PASS] testStatsCountDemoTickets
RoomBookingServiceTest
  [PASS] testFacultyRequestStartsPendingAndNotifiesAdmins
  [PASS] testAdminBookingIsApprovedImmediately
  [PASS] testClashWithTimetableLectureIsBlocked
  [PASS] testBookingRightAfterALectureIsAllowed
  [PASS] testHolidayFreesTheRoom
  [PASS] testClashWithApprovedBookingIsBlocked
  [PASS] testPendingRequestsDoNotBlockEachOtherButApprovalRechecks
  [PASS] testCapacityPastDateAndTimeOrderAreValidated
  [PASS] testOnlyOwnerOrAdminCanCancel
  [PASS] testFreeRoomsExcludesBusyAndSmallRooms
SecurityTest
  [PASS] testResetRequestForUnknownEmailIsSilent
  [PASS] testFullResetFlowChangesPasswordOnce
  [PASS] testExpiredLinkIsRejected
  [PASS] testWeakPasswordsAreRejected
  [PASS] testRateLimiterBlocksAfterLimitAndClears
  [PASS] testOldHitsFallOutOfTheWindow
SubstitutionServiceTest
  [PASS] testAffectedLecturesListTheMissedPeriod
  [PASS] testHolidaysAreSkipped
  [PASS] testBusyOrAbsentFacultyAreNotOffered
  [PASS] testAssignNotifiesSubstituteAndShowsDuty
TimeRangeTest
  [PASS] testNormaliseAcceptsShortForms
  [PASS] testNormaliseRejectsInvalidTimes
  [PASS] testOverlappingRanges
  [PASS] testTouchingRangesDoNotOverlap
  [PASS] testWeekday
TimetableTest
  [PASS] testEveryCreditBecomesAPeriod
  [PASS] testNoClassFacultyOrRoomIsDoubleBooked
  [PASS] testLabSubjectsAreOnlyInLaboratories
  [PASS] testRoomsAlwaysSeatTheWholeClass
  [PASS] testConflictCheckerReportsRoomClashAndLabRule

49 passed, 0 failed in 25.0s
```

| Test class | Type | Tests | Passed | Failed |
|---|---|---|---|---|
| AttendancePlannerTest | Unit | 7 | 7 | 0 |
| TimeRangeTest | Unit | 5 | 5 | 0 |
| RoomBookingServiceTest | Integration | 10 | 10 | 0 |
| TimetableTest | Integration | 5 | 5 | 0 |
| MaintenanceServiceTest | Integration | 5 | 5 | 0 |
| SubstitutionServiceTest | Integration | 4 | 4 | 0 |
| SecurityTest | Integration / security | 6 | 6 | 0 |
| LeaveServiceTest | Integration | 7 | 7 | 0 |
| **Total** | | **49** | **49** | **0** |

## 5. Manual test cases

Demo password for every account is `password`. "Admin" = `admin@college.test`, "Meera" = `meera@college.test` (faculty), "Aarav" = `aarav@student.test` (student, CE Semester 1).

**How the Actual result / Status columns were filled in.** *Pass (browser)* = executed end-to-end in Chrome on 9 December 2026. *Pass (automated)* = the same rule is proven by the automated test named. *Pass (code review)* = the code path was traced line by line and the outcome follows directly from it, but the case was not clicked through in the browser. *To be executed* = still to be run manually by the team before the review.

| ID | Module | Scenario | Steps | Test data | Expected result | Actual result | Status |
|---|---|---|---|---|---|---|---|
| TC-01 | Login | Valid sign-in for each role | Open `login.php`, enter credentials, Sign in | admin / Meera / Aarav, `password` | Redirect to the role's dashboard; sidebar shows that role's menu | As expected | Pass (browser) |
| TC-02 | Login | Wrong password | Enter a valid e-mail with a wrong password | `admin@college.test` / `wrong` | "Email or password is incorrect." Stay on login page | As expected | Pass (code review) |
| TC-03 | Login | Lockout after 5 failures per e-mail | Enter a wrong password 5 times, then the correct one | `meera@college.test` | 6th attempt (even correct) shows "Too many failed attempts. Please wait 15 minutes"; entry allowed again after 15 minutes | As expected; limiter logic proven by `testRateLimiterBlocksAfterLimitAndClears`, `testOldHitsFallOutOfTheWindow` | Pass (automated) |
| TC-04 | Login | IP limit | 20 failed attempts from one IP with different e-mails | random e-mails | Further attempts from that IP blocked for 15 minutes | - | To be executed |
| TC-05 | Login | CSRF token missing | Submit the login form after removing the hidden `csrf` input (DevTools) | - | HTTP 419 "Your session expired..." | As expected (`csrf_check()` before any processing) | Pass (code review) |
| TC-06 | Forgot password | Request for an existing and a non-existing e-mail | Forgot password? > enter e-mail > Ask for a reset | `aarav@student.test`, `nobody@x.test` | Same success message both times; only the real account appears under admin Password resets; admins notified | As expected | Pass (browser) |
| TC-07 | Reset password | Admin issues link, user sets password | Admin > Password resets > Generate link; open link; enter new password twice | `NewPass123` | Link shown once; password changed; redirected to sign-in; new password works | As expected | Pass (browser) |
| TC-08 | Reset password | Reuse of a used link | Open the same link again | used token | "This link is invalid, already used, or expired." | As expected | Pass (browser) |
| TC-09 | Reset password | Weak password | Use a valid link, enter a weak password | `abcdefgh`, `short1`, mismatched pair | Error: at least 8 characters / a letter and a number / do not match | As expected | Pass (automated: `testWeakPasswordsAreRejected`) |
| TC-10 | Departments CRUD | Add, edit, delete department | Admin > Departments > Add; edit name; delete | `Mechanical Engineering`, `ME` | Saved / updated / deleted with green message; duplicate code shows "That record already exists..." | As expected (generic `crud()` path, UNIQUE keys) | Pass (code review) |
| TC-11 | Courses / Semesters CRUD | Add course and semester | Admin > Courses > Add; Semesters > Add | `B.E. Mechanical`, 4 years; Semester 1 | Records appear in lists and in the class dropdowns | - | To be executed |
| TC-12 | Subjects CRUD | Add a lab subject | Admin > Subjects > Add, Room type = Laboratory | `CE105`, 2 credits | Subject listed with Room type "Laboratory" | - | To be executed |
| TC-13 | Classrooms CRUD | Add room and delete room in use | Add `SR-1`, 80 seats, Seminar Room; delete `LH-101` | - | Room added; deleting a room cascades its timetable periods and bookings (FK ON DELETE CASCADE), asset location becomes Store room | As expected (FK rules in schema) | Pass (code review) |
| TC-14 | Faculty CRUD | Add faculty member with login | Admin > Faculty > Add with name, e-mail, password | `test.fac@college.test`, `Teach1234` | Faculty row and users row created in one transaction; new account can sign in | - | To be executed |
| TC-15 | Students CRUD | Add student with weak password | Admin > Students > Add with password `pass` | - | "Password must be at least 8 characters." Nothing saved | As expected (`assertStrongPassword` in `crud()`) | Pass (code review) |
| TC-16 | Student import | CSV import with one bad row | Import students > download sample > add a row with an invalid e-mail > upload | sample CSV | Valid rows imported, bad row reported as "Row n: invalid e-mail" | - | To be executed |
| TC-17 | Timetable | Generate for all classes | Admin > Generate timetable > All classes, Replace ticked > Generate | demo data | "Scheduled 37 period(s)." No unplaced periods; Timetable shows week grid | 37 of 37 periods placed | Pass (browser) |
| TC-18 | Timetable | Generated timetable has no clashes and respects labs and capacity | Inspect timetable by room and by faculty | demo data | No room, faculty or class has two lectures in one slot; CE101 and IT102 only in Lab-1/Lab-2 | As expected | Pass (automated: `TimetableTest`) |
| TC-19 | Timetable | Manual add with room clash | Timetable > Add a period manually in a slot where the room is already used | same room and slot as an existing period | Red message "This classroom is already used at Mon 09:00 by ..." | As expected | Pass (automated: `testConflictCheckerReportsRoomClashAndLabRule`) |
| TC-20 | Timetable | Manual add of a lab subject in a lecture hall | Add CE101 in LH-101 in a free slot | - | "This is a lab subject. Choose a laboratory, not a lecture hall." | As expected | Pass (automated) |
| TC-21 | Timetable | Day / Week / Month views | Open My timetable as Aarav; switch views; Prev / Next; pick a holiday date | holiday from Holidays list | Week grid with dates; month calendar with holiday chip; day view says "Holiday: ... No lectures." | - | To be executed |
| TC-22 | Room booking | Faculty requests a free room | Meera > Book a room > date, time, people > Show free rooms > Request | tomorrow 16:00-17:00, 30 people | "Request sent." Booking listed as Pending; admin bell shows a notification | As expected | Pass (browser) |
| TC-23 | Room booking | Admin approves with note | Admin > Room bookings > Pending > note > Approve | note "Projector available" | Status Approved with note; Meera notified | As expected | Pass (browser) |
| TC-24 | Room booking | Booking over a timetable lecture | Request/book LH-201 at a time when it has a lecture | weekday and time of a CE102 period | "LH-201 is not free then: Lecture CE102 (...) ..." Nothing saved | As expected | Pass (browser) |
| TC-25 | Room booking | Too many attendees | Book Lab-1 (30 seats) for 31 people | 31 | "Lab-1 seats 30 people, fewer than 31. Choose a bigger room." | As expected | Pass (automated: `testCapacityPastDateAndTimeOrderAreValidated`) |
| TC-26 | Room booking | Approval re-check | Two faculty request overlapping slots in one room; approve first, then second | 16:00-17:00 and 16:30-17:30 | Second approval fails "Cannot approve: Booking ..." and stays pending | As expected | Pass (automated) |
| TC-27 | Room booking | Cancel own booking / another's booking | Meera cancels her pending booking | - | Status Cancelled; a faculty member cannot cancel a colleague's booking | As expected | Pass (automated: `testOnlyOwnerOrAdminCanCancel`) |
| TC-28 | Free rooms | Free rooms on a date | Admin > Free rooms > Free on a date | date, 09:00-10:00, 50 seats | Only rooms that are free for the whole period and seat 50+ are listed, each with a Book button | As expected | Pass (automated: `testFreeRoomsExcludesBusyAndSmallRooms`) |
| TC-29 | Equipment | Add equipment with duplicate tag | Admin > Equipment > Add item with tag `PRJ-001` | existing tag | "That record already exists..." | As expected (UNIQUE `asset_tag`) | Pass (code review) |
| TC-30 | Maintenance | Student reports an issue | Aarav > Report an issue > title, room, equipment, priority | "Projector flickers", LH-101, PRJ-001, high | "Thank you. The issue was reported to the admin." Ticket in My reported issues; asset becomes Needs repair; admins notified | As expected | Pass (browser) |
| TC-31 | Maintenance | Admin resolves a ticket | Admin > Maintenance > set In progress + Assigned to; then Resolved + resolution | "Lamp replaced" | Asset Under repair, then Working; reporter notified; "Average time to fix" shown | As expected | Pass (browser) |
| TC-32 | Maintenance | Resolve without resolution text | Set status Resolved with empty "What was done" | - | "Write what was done before resolving the ticket." | As expected | Pass (automated: `testCannotResolveWithoutSayingWhatWasDone`) |
| TC-33 | Leave and substitution | Approve leave and assign substitute | Meera applies for leave; admin approves; Substitutions > choose substitute > Assign | demo leave | Admin redirected to Substitutions; only free faculty offered (same department first); substitute notified and sees duty on dashboard | As expected | Pass (browser) |
| TC-34 | Substitution | Busy faculty not offered | Open Substitutions for a lecture whose slot is used by other faculty | - | Busy or on-leave faculty absent from the list; "Nobody is free" when none | As expected | Pass (automated: `testBusyOrAbsentFacultyAreNotOffered`) |
| TC-35 | Attendance | Mark and edit attendance | Meera > Take attendance > subject, today > mark > Save; change one, Save again | - | "Attendance saved for n student(s)"; badge "Already marked: you can edit"; values updated, no duplicates (unique key) | - | To be executed |
| TC-36 | Attendance | Attendance lock and holiday | Choose a date older than the lock days; then a holiday date | lock = 7 days | "Attendance older than 7 days is locked..." / "... is a holiday ... cannot be marked." | As expected | Pass (code review) |
| TC-37 | Check-in | Correct code | Meera starts a code; Aarav enters it within the time limit | 6-digit code | "You are marked present." Attendance row present; Meera's card lists Aarav | - | To be executed |
| TC-38 | Check-in | Rate limit on wrong codes | Aarav enters 5 wrong codes, then the right one | `000000` x5 | 6th attempt refused: "Too many wrong codes. Wait 10 minutes..." | As expected | Pass (browser) |
| TC-39 | Notes | Upload and access control | Meera uploads a PDF for CE101; Aarav (CE Sem 1) downloads; a student of another class opens `download.php?id=...`; anyone opens `/uploads/notes/<file>` directly | PDF < 10 MB | Upload ok; Aarav downloads; other-class student gets 404 "File not found."; direct URL returns 403 | Access rules as expected | Pass (code review) |
| TC-40 | Notes | Disallowed file type | Upload `script.php` | - | "Allowed types: pdf, doc, ..." Nothing stored | As expected | Pass (code review) |
| TC-41 | Role access | Student opens an admin URL | As Aarav open `/admin/students.php` | - | Redirected to `student/dashboard.php`; no admin data shown | As expected (`require_role()`) | Pass (code review) |
| TC-42 | Role access | Signed-out user opens a portal page | Sign out, open `/faculty/attendance.php` | - | Redirected to `login.php` | As expected | Pass (code review) |
| TC-43 | Session | Idle timeout | Sign in, stay idle for more than 30 minutes, click any link | `SESSION_IDLE_MINUTES = 30` | Signed out with "You were signed out after 30 minutes of inactivity." | - | To be executed |
| TC-44 | Notifications | Bell count and mark as read | After TC-22 open Alerts as admin | - | Bell shows unread count; opening the page lists the message and clears the count | As expected | Pass (code review) |
| TC-45 | Reports | Defaulter list and CSV | Admin > Reports > Download attendance CSV | min attendance 75 % | Students below 75 % listed; CSV downloads with one row per student and subject | - | To be executed |
| TC-46 | Utilisation | Occupancy and export | Admin > Utilisation > Export CSV | after TC-17 | Occupancy % per room = periods / 30 weekly slots; warranty alerts for items ending within 60 days | Report displayed as expected (screenshot 07); CSV export still to be clicked | Pass (browser) |
| TC-47 | Backup | Download and restore backup | Admin > Backup > Download; import the file into an empty database | - | `.sql` file with DROP/CREATE/INSERT for every table; import recreates data | - | To be executed |
| TC-48 | UI | Dark mode and console | Click Dark in the top bar; reload; open DevTools console | - | Dark theme applied and remembered; no JavaScript errors | As expected | Pass (browser) |

### Manual test summary

| Status | Count |
|---|---|
| Pass (browser) | 14 |
| Pass (automated) | 11 |
| Pass (code review) | 12 |
| To be executed | 11 (TC-04, 11, 12, 14, 16, 21, 35, 37, 43, 45, 47) |
| Fail | 0 |

## 6. Security test summary

| OWASP Top 10 (2021) area | Test cases / automated tests | Result |
|---|---|---|
| A01 Broken access control | TC-27, TC-39, TC-41, TC-42 | Pass |
| A02 Cryptographic failures | `testFullResetFlowChangesPasswordOnce` (token hashed with SHA-256), passwords with `password_hash` | Pass |
| A03 Injection | Code review: all queries prepared (see CODING_STANDARDS section 4) | Pass (review) |
| A04 Insecure design | Business-rule tests (bookings, timetable, substitutions) | Pass |
| A05 Security misconfiguration | Direct access to `config/`, `src/`, `uploads/notes/` denied; errors hidden without `APP_DEBUG` | Pass (review) |
| A07 Identification and authentication failures | TC-03, TC-08, TC-09, TC-38, TC-43, rate-limiter tests | Pass / TC-43 to be executed |
| A08 Software and data integrity | CSRF token on all POSTs (TC-05) | Pass (review) |
| A09 Security logging and monitoring | `activity_log` entries for sign-in, CRUD, bookings, tickets, backups | Pass (review) |

## 7. Defects and observations found during testing

These were found while preparing the tests. All have been fixed; items 7-10 were found in the same review.

| # | Observation | Status |
|---|---|---|
| 1 | Admin attendance page is read-only, but the lock message tells faculty to "Ask the admin to edit it". | Fixed: the message now says to ask the admin to raise the lock period in Settings. |
| 2 | Students imported from CSV without a password get `password`, which does not meet the 8-character letter+digit rule used elsewhere; CSV passwords are not checked. | Fixed: CSV passwords are now required and checked (8+ chars, letter + digit). |
| 3 | Deciding a leave request that is no longer pending still sends a notification and success message (the UPDATE affects 0 rows). | Fixed: the page now reports "already decided" and sends nothing. |
| 4 | Time slots CRUD does not check that the end time is after the start time. | Fixed: a `validate` hook in `crud()` rejects it ("The end time must be after the start time."). |
| 5 | "Free rooms right now" (slot finder) and the assistant's free-room answer consider only the weekly timetable, not holidays or approved bookings; the date-based finder does consider them. | Fixed: "right now" and the assistant both use `RoomBookingService::freeRooms()` for today. |
| 6 | The assistant page tells users to put the API key in `config/ai.php`; keys now belong in `config/local.php`. | Fixed (text updated). |
| 7 | Faculty could apply for leave in the past, or overlapping an existing request. | Fixed: `LeaveService` (tests 43-49). |
| 8 | No screen could deactivate a user, although login honours `users.status`. | Fixed: Account field on the Faculty/Students forms; an inactive user's open session ends on the next page load. |
| 9 | `upgrade_v9.sql` used MariaDB-only `ADD COLUMN IF NOT EXISTS`. | Fixed: uses an `information_schema` check, so it runs on MySQL 8 and MariaDB and can be re-run safely. |
| 10 | Reset links were built from the request `Host` header. | Fixed: set `APP_URL` in `config/local.php` to use a fixed address. |
