<?php
namespace App\Services;

use App\Core\Database;
use App\Security\RateLimiter;

/**
 * Creates each service once and shares it (Registry / simple dependency-injection container).
 * Pages call Container::bookings() instead of wiring constructors themselves.
 */
final class Container
{
    /** @var array<string, object> */
    private static array $made = [];

    public static function reset(): void
    {
        self::$made = [];
    }

    public static function db(): Database
    {
        return Database::instance();
    }

    public static function notifications(): NotificationService
    {
        return self::$made[__FUNCTION__] ??= new NotificationService(self::db());
    }

    public static function bookings(): RoomBookingService
    {
        return self::$made[__FUNCTION__] ??= new RoomBookingService(self::db(), self::notifications());
    }

    public static function maintenance(): MaintenanceService
    {
        return self::$made[__FUNCTION__] ??= new MaintenanceService(self::db(), self::notifications());
    }

    public static function substitutions(): SubstitutionService
    {
        return self::$made[__FUNCTION__] ??= new SubstitutionService(self::db(), self::notifications());
    }

    public static function passwordResets(): PasswordResetService
    {
        return self::$made[__FUNCTION__] ??= new PasswordResetService(self::db(), self::notifications());
    }

    public static function utilisation(): UtilisationService
    {
        return self::$made[__FUNCTION__] ??= new UtilisationService(self::db());
    }

    public static function conflicts(): TimetableConflictChecker
    {
        return self::$made[__FUNCTION__] ??= new TimetableConflictChecker(self::db());
    }

    public static function generator(): TimetableGenerator
    {
        return self::$made[__FUNCTION__] ??= new TimetableGenerator(self::db());
    }

    public static function leaves(): LeaveService
    {
        return self::$made[__FUNCTION__] ??= new LeaveService(self::db(), self::notifications());
    }

    public static function rateLimiter(): RateLimiter
    {
        return self::$made[__FUNCTION__] ??= new RateLimiter(self::db());
    }
}
