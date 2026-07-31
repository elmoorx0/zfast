<?php
/**
 * HashTest - اختبارات فئة Hash
 */

use ZFast\System\Security\Hash;
use ZFast\System\Console\TestCase;

class HashTest extends TestCase
{
    public function testMake(): void
    {
        $hash = Hash::make('password123');
        $this->assertTrue(!empty($hash));
        $this->assertTrue(str_starts_with($hash, '$2y$'));
    }

    public function testVerify(): void
    {
        $hash = Hash::make('password123');
        $this->assertTrue(Hash::verify('password123', $hash));
    }

    public function testVerifyWrongPassword(): void
    {
        $hash = Hash::make('password123');
        $this->assertFalse(Hash::verify('wrongpassword', $hash));
    }

    public function testRandomToken(): void
    {
        $token = Hash::randomToken(32);
        $this->assertEquals(64, strlen($token)); // hex doubles length
        $this->assertNotEquals($token, Hash::randomToken(32));
    }

    public function testUuid(): void
    {
        $uuid = Hash::uuid();
        $this->assertEquals(36, strlen($uuid));
        // UUID v4 format
        $this->assertTrue((bool)preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid));
    }

    public function testSha256(): void
    {
        $hash = Hash::sha256('test');
        $this->assertEquals(64, strlen($hash));
        // known sha256('test')
        $this->assertEquals('9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08', $hash);
    }

    public function testHmac(): void
    {
        $hmac1 = Hash::hmac('data', 'secret');
        $hmac2 = Hash::hmac('data', 'secret');
        $hmac3 = Hash::hmac('data', 'different');

        $this->assertEquals($hmac1, $hmac2);
        $this->assertNotEquals($hmac1, $hmac3);
    }

    public function testEquals(): void
    {
        $this->assertTrue(Hash::equals('abc', 'abc'));
        $this->assertFalse(Hash::equals('abc', 'abd'));
    }
}
