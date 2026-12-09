<?php
use App\Core\Database;
use App\Core\ValidationException;
use App\Services\Container;
use App\Services\PasswordResetService;

/** Integration tests for password resets and rate limiting. */
final class SecurityTest extends TestCase
{
    protected bool $usesDatabase = true;

    public function testResetRequestForUnknownEmailIsSilent(): void
    {
        Container::passwordResets()->request('nobody@example.test');
        $this->assertSame(0, (int)Database::instance()->value("SELECT COUNT(*) FROM password_resets"));
    }

    public function testFullResetFlowChangesPasswordOnce(): void
    {
        $resets = Container::passwordResets();
        $resets->request('aarav@student.test');
        $this->assertSame(1, Container::notifications()->unreadCount(1), 'admin notified');
        $id = (int)Database::instance()->value("SELECT id FROM password_resets WHERE status = 'requested'");
        $token = $resets->issue($id);
        $this->assertSame(64, strlen($token));
        $this->assertFalse((bool)Database::instance()->value("SELECT 1 FROM password_resets WHERE token_hash = ?", [$token]), 'raw token is never stored');

        $resets->complete($token, 'NewPass123', 'NewPass123');
        $hash = (string)Database::instance()->value("SELECT password FROM users WHERE email = 'aarav@student.test'");
        $this->assertTrue(password_verify('NewPass123', $hash));
        $this->assertThrows(ValidationException::class, fn() => $resets->complete($token, 'Other1234', 'Other1234'), 'invalid or has expired');
    }

    public function testExpiredLinkIsRejected(): void
    {
        $token = Container::passwordResets()->issueForUser(6);
        Database::instance()->run("UPDATE password_resets SET expires_at = ?", [date('Y-m-d H:i:s', time() - 60)]);
        $this->assertTrue(Container::passwordResets()->findValid($token) === null);
    }

    public function testWeakPasswordsAreRejected(): void
    {
        $this->assertThrows(ValidationException::class, fn() => PasswordResetService::assertStrongPassword('short1', 'short1'), 'at least');
        $this->assertThrows(ValidationException::class, fn() => PasswordResetService::assertStrongPassword('onlyletters', 'onlyletters'), 'letter and one number');
        $this->assertThrows(ValidationException::class, fn() => PasswordResetService::assertStrongPassword('Abcdefg1', 'Abcdefg2'), 'do not match');
        PasswordResetService::assertStrongPassword('Abcdefg1', 'Abcdefg1');
        $this->assertTrue(true);
    }

    public function testRateLimiterBlocksAfterLimitAndClears(): void
    {
        $limiter = Container::rateLimiter();
        for ($i = 0; $i < 4; $i++) $limiter->hit('login', 'X@Test.com ');
        $this->assertFalse($limiter->tooMany('login', 'x@test.com', 5, 900), 'keys are case-insensitive');
        $limiter->hit('login', 'x@test.com');
        $this->assertTrue($limiter->tooMany('login', 'x@test.com', 5, 900));
        $this->assertFalse($limiter->tooMany('checkin', 'x@test.com', 5, 900), 'buckets are separate');
        $limiter->clear('login', 'x@test.com');
        $this->assertFalse($limiter->tooMany('login', 'x@test.com', 5, 900));
    }

    public function testOldHitsFallOutOfTheWindow(): void
    {
        $limiter = Container::rateLimiter();
        for ($i = 0; $i < 5; $i++) $limiter->hit('checkin', '7');
        Database::instance()->run("UPDATE rate_limit_hits SET created_at = ?", [date('Y-m-d H:i:s', time() - 700)]);
        $this->assertFalse($limiter->tooMany('checkin', '7', 5, 600));
    }
}
