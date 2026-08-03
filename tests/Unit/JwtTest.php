<?php
/**
 * اختبارات لفئة Jwt
 *
 * تشغيل: php zfast test Unit/JwtTest
 */

use ZFast\System\Auth\Jwt;

class JwtTest extends ZFast\System\Console\TestCase
{
    public function testEncodeDecode(): void
    {
        $token = Jwt::encode(['user_id' => 42, 'email' => 'user@example.com'], 3600);

        $this->assertTrue(!empty($token));
        $this->assertTrue(str_contains($token, '.'));

        $parts = explode('.', $token);
        $this->assertEquals(3, count($parts), 'JWT has 3 parts');
    }

    public function testDecodeValidToken(): void
    {
        $token = Jwt::encode(['user_id' => 42, 'email' => 'user@example.com'], 3600);
        $payload = Jwt::decode($token);

        $this->assertTrue($payload !== null);
        $this->assertEquals(42, $payload['user_id']);
        $this->assertEquals('user@example.com', $payload['email']);
    }

    public function testInvalidToken(): void
    {
        $payload = Jwt::decode('invalid.token.here');
        $this->assertNull($payload);
    }

    public function testTamperedToken(): void
    {
        $token = Jwt::encode(['user_id' => 42], 3600);

        // تعديل payload
        $parts = explode('.', $token);
        $parts[1] = str_replace('NDI=', 'NDM=', $parts[1]); // change 42 to 43
        $tamperedToken = implode('.', $parts);

        $payload = Jwt::decode($tamperedToken);
        $this->assertNull($payload, 'Tampered token should fail');
    }

    public function testExpiredToken(): void
    {
        // token ينتهي فوراً (ttl = 0)
        $token = Jwt::encode(['user_id' => 42], 0);

        // ننتظر ثانية لتفادي الـ nbf
        sleep(1);

        $payload = Jwt::decode($token);
        $this->assertNull($payload, 'Expired token should fail');
    }

    public function testVerify(): void
    {
        $token = Jwt::encode(['user_id' => 42], 3600);
        $this->assertTrue(Jwt::verify($token));
        $this->assertFalse(Jwt::verify('invalid'));
    }

    public function testRefresh(): void
    {
        $token = Jwt::encode(['user_id' => 42, 'role' => 'admin'], 3600);
        $newToken = Jwt::refresh($token, 7200);

        $this->assertTrue($newToken !== null);

        $payload = Jwt::decode($newToken);
        $this->assertEquals(42, $payload['user_id']);
        $this->assertEquals('admin', $payload['role']);
    }

    public function testClaim(): void
    {
        $token = Jwt::encode(['user_id' => 42, 'email' => 'test@example.com'], 3600);

        $this->assertEquals(42, Jwt::claim($token, 'user_id'));
        $this->assertEquals('test@example.com', Jwt::claim($token, 'email'));
        $this->assertNull(Jwt::claim($token, 'nonexistent'));
        $this->assertEquals('default', Jwt::claim($token, 'nonexistent', 'default'));
    }

    public function testIsExpired(): void
    {
        $validToken = Jwt::encode(['user_id' => 42], 3600);
        $this->assertFalse(Jwt::isExpired($validToken));

        sleep(1);
        $expiredToken = Jwt::encode(['user_id' => 42], 0);
        $this->assertTrue(Jwt::isExpired($expiredToken));
    }

    public function testTimeToExpire(): void
    {
        $token = Jwt::encode(['user_id' => 42], 3600);
        $remaining = Jwt::timeToExpire($token);

        $this->assertTrue($remaining > 3500 && $remaining <= 3600);
    }

    public function testStandardClaims(): void
    {
        $token = Jwt::encode(['user_id' => 42], 3600);
        $payload = Jwt::decode($token);

        $this->assertTrue(isset($payload['iss']));
        $this->assertTrue(isset($payload['iat']));
        $this->assertTrue(isset($payload['exp']));
        $this->assertTrue(isset($payload['nbf']));
        $this->assertTrue(isset($payload['jti']));
    }

    public function testFromQuery(): void
    {
        $_GET['token'] = 'test_token_from_query';
        $this->assertEquals('test_token_from_query', Jwt::fromQuery());

        unset($_GET['token']);
        $this->assertNull(Jwt::fromQuery());
    }
}
