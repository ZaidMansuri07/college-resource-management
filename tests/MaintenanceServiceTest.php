<?php
use App\Core\Database;
use App\Core\ValidationException;
use App\Services\Container;

/** Integration tests for maintenance tickets and the equipment status they drive. */
final class MaintenanceServiceTest extends TestCase
{
    protected bool $usesDatabase = true;

    private const STUDENT_USER = 6;

    private function assetStatus(int $id): string
    {
        return (string)Database::instance()->value("SELECT status FROM assets WHERE id = ?", [$id]);
    }

    public function testReportingAnAssetMarksItNeedsRepairAndUsesItsRoom(): void
    {
        $id = Container::maintenance()->report(self::STUDENT_USER, ['title' => 'Projector flickers', 'asset_id' => 1, 'priority' => 'high']);
        $this->assertSame('needs_repair', $this->assetStatus(1));
        $this->assertSame(1, (int)Database::instance()->value("SELECT classroom_id FROM maintenance_tickets WHERE id = ?", [$id]), 'room taken from the asset');
    }

    public function testTicketNeedsATitleAndAPlace(): void
    {
        $this->assertThrows(ValidationException::class, fn() => Container::maintenance()->report(self::STUDENT_USER, ['title' => '', 'classroom_id' => 1]));
        $this->assertThrows(ValidationException::class, fn() => Container::maintenance()->report(self::STUDENT_USER, ['title' => 'Broken']), 'room or the equipment');
    }

    public function testLifecycleUpdatesAssetAndNotifiesReporter(): void
    {
        $s = Container::maintenance();
        $id = $s->report(self::STUDENT_USER, ['title' => 'Projector flickers', 'asset_id' => 1]);
        $s->update($id, 'in_progress', 'IT support');
        $this->assertSame('under_repair', $this->assetStatus(1));
        $s->update($id, 'resolved', '', 'Replaced lamp');
        $this->assertSame('working', $this->assetStatus(1));
        $this->assertTrue(Database::instance()->value("SELECT resolved_at FROM maintenance_tickets WHERE id = ?", [$id]) !== null);
        $this->assertSame(2, Container::notifications()->unreadCount(self::STUDENT_USER));
    }

    public function testCannotResolveWithoutSayingWhatWasDone(): void
    {
        $id = Container::maintenance()->report(self::STUDENT_USER, ['title' => 'Fan noisy', 'classroom_id' => 2]);
        $this->assertThrows(ValidationException::class, fn() => Container::maintenance()->update($id, 'resolved'), 'what was done');
    }

    public function testStatsCountDemoTickets(): void
    {
        $stats = Container::maintenance()->stats();
        $this->assertSame(1, $stats['open']);
        $this->assertSame(1, $stats['in_progress']);
        $this->assertSame(1, $stats['resolved']);
        $this->assertTrue($stats['avg_hours'] !== null && $stats['avg_hours'] > 0);
    }
}
