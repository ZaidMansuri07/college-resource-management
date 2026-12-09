<?php
use App\Core\Database;
use App\Core\ValidationException;
use App\Services\Container;

/** Integration tests for room bookings against the test database. */
final class RoomBookingServiceTest extends TestCase
{
    protected bool $usesDatabase = true;

    private const ADMIN = 1;
    private const MEERA = 2;   // faculty user
    private const RAHUL = 3;   // faculty user

    /** Put one lecture in room 1 (LH-101) on Monday 09:00-10:00 and return that Monday's date. */
    private function mondayLectureInRoom1(): string
    {
        $slot = (int)Database::instance()->value("SELECT id FROM timeslots WHERE day = 'Mon' AND start_time = '09:00:00'");
        Database::instance()->run("INSERT INTO timetable (semester_id, subject_id, faculty_id, classroom_id, timeslot_id) VALUES (1, 2, 4, 1, ?)", [$slot]);
        return self::nextWeekday('Mon');
    }

    private function booking(array $override = []): array
    {
        return $override + ['classroom_id' => 2, 'booking_date' => self::nextWeekday('Tue'), 'start_time' => '16:00', 'end_time' => '17:00', 'title' => 'Extra lecture', 'attendees' => 30];
    }

    public function testFacultyRequestStartsPendingAndNotifiesAdmins(): void
    {
        $id = Container::bookings()->request(self::MEERA, 'faculty', $this->booking());
        $this->assertSame('pending', Database::instance()->value("SELECT status FROM room_bookings WHERE id = ?", [$id]));
        $this->assertSame(1, Container::notifications()->unreadCount(self::ADMIN));
    }

    public function testAdminBookingIsApprovedImmediately(): void
    {
        $id = Container::bookings()->request(self::ADMIN, 'admin', $this->booking());
        $this->assertSame('approved', Database::instance()->value("SELECT status FROM room_bookings WHERE id = ?", [$id]));
    }

    public function testClashWithTimetableLectureIsBlocked(): void
    {
        $monday = $this->mondayLectureInRoom1();
        $this->assertThrows(ValidationException::class, fn() => Container::bookings()->request(self::MEERA, 'faculty',
            $this->booking(['classroom_id' => 1, 'booking_date' => $monday, 'start_time' => '09:30', 'end_time' => '10:30'])), 'not free');
    }

    public function testBookingRightAfterALectureIsAllowed(): void
    {
        $monday = $this->mondayLectureInRoom1();
        $id = Container::bookings()->request(self::MEERA, 'faculty', $this->booking(['classroom_id' => 1, 'booking_date' => $monday, 'start_time' => '10:00', 'end_time' => '11:00']));
        $this->assertTrue($id > 0);
    }

    public function testHolidayFreesTheRoom(): void
    {
        $monday = $this->mondayLectureInRoom1();
        Database::instance()->run("INSERT INTO holidays (hdate, title) VALUES (?, 'Test holiday')", [$monday]);
        $this->assertCount(0, Container::bookings()->findConflicts(1, $monday, '09:00', '10:00'));
    }

    public function testClashWithApprovedBookingIsBlocked(): void
    {
        Container::bookings()->request(self::ADMIN, 'admin', $this->booking());
        $this->assertThrows(ValidationException::class, fn() => Container::bookings()->request(self::RAHUL, 'faculty',
            $this->booking(['start_time' => '16:30', 'end_time' => '17:30'])), 'not free');
    }

    public function testPendingRequestsDoNotBlockEachOtherButApprovalRechecks(): void
    {
        $a = Container::bookings()->request(self::MEERA, 'faculty', $this->booking());
        $b = Container::bookings()->request(self::RAHUL, 'faculty', $this->booking(['start_time' => '16:30', 'end_time' => '17:30']));
        Container::bookings()->decide($a, 'approved', self::ADMIN);
        $this->assertThrows(ValidationException::class, fn() => Container::bookings()->decide($b, 'approved', self::ADMIN), 'Cannot approve');
        $this->assertSame(1, Container::notifications()->unreadCount(self::MEERA), 'requester told about the decision');
    }

    public function testCapacityPastDateAndTimeOrderAreValidated(): void
    {
        $s = Container::bookings();
        $this->assertThrows(ValidationException::class, fn() => $s->request(self::MEERA, 'faculty', $this->booking(['classroom_id' => 4, 'attendees' => 31])), 'seats');
        $this->assertThrows(ValidationException::class, fn() => $s->request(self::MEERA, 'faculty', $this->booking(['booking_date' => date('Y-m-d', strtotime('-1 day'))])), 'past');
        $this->assertThrows(ValidationException::class, fn() => $s->request(self::MEERA, 'faculty', $this->booking(['start_time' => '17:00', 'end_time' => '16:00'])), 'after');
        $this->assertThrows(ValidationException::class, fn() => $s->request(self::MEERA, 'faculty', $this->booking(['title' => ' '])), 'title');
    }

    public function testOnlyOwnerOrAdminCanCancel(): void
    {
        $id = Container::bookings()->request(self::MEERA, 'faculty', $this->booking());
        $this->assertThrows(ValidationException::class, fn() => Container::bookings()->cancel($id, self::RAHUL, false));
        Container::bookings()->cancel($id, self::MEERA, false);
        $this->assertSame('cancelled', Database::instance()->value("SELECT status FROM room_bookings WHERE id = ?", [$id]));
    }

    public function testFreeRoomsExcludesBusyAndSmallRooms(): void
    {
        $monday = $this->mondayLectureInRoom1();
        $free = array_column(Container::bookings()->freeRooms($monday, '09:00', '10:00', 50), 'name');
        $this->assertFalse(in_array('LH-101', $free, true), 'LH-101 has a lecture');
        $this->assertFalse(in_array('Lab-1', $free, true), 'Lab-1 seats only 30');
        $this->assertTrue(in_array('LH-102', $free, true), 'LH-102 is free and big enough');
    }
}
