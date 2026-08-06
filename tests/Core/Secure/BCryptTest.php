<?php

namespace SaToken\Tests\Core\Secure;

use PHPUnit\Framework\TestCase;
use SaToken\Secure\BCrypt;

/**
 * BCrypt 测试（1:1 移植自 Java 版 BCryptTest）
 *
 * @author click33
 */
class BCryptTest extends TestCase
{
    public function testCheckpw(): void
    {
        $hashed = BCrypt::hashpw('12345');
        self::assertTrue(BCrypt::checkpw('12345', $hashed));
        self::assertFalse(BCrypt::checkpw('123456', $hashed));
    }

    public function testGensalt(): void
    {
        $salt = BCrypt::gensalt();
        self::assertStringStartsWith('$2a$10$', $salt);

        $hashed = BCrypt::hashpwWithSalt('12345', $salt);
        self::assertTrue(BCrypt::checkpw('12345', $hashed));
        self::assertFalse(BCrypt::checkpw('123456', $hashed));
    }
}
