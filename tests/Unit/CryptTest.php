<?php
/**
 * CryptTest - اختبارات فئة Crypt
 */

use ZFast\System\Security\Crypt;
use ZFast\System\Console\TestCase;

class CryptTest extends TestCase
{
    private Crypt $crypt;

    protected function setUp(): void
    {
        $this->crypt = new Crypt('test-encryption-key-32-bytes-long!');
    }

    public function testEncryptDecrypt(): void
    {
        $original = 'Hello World';
        $encrypted = $this->crypt->encrypt($original);

        $this->assertNotEquals($original, $encrypted);
        $this->assertTrue(!empty($encrypted));

        $decrypted = $this->crypt->decrypt($encrypted);
        $this->assertEquals($original, $decrypted);
    }

    public function testEncryptArabic(): void
    {
        $original = 'مرحبا بالعالم';
        $encrypted = $this->crypt->encrypt($original);
        $decrypted = $this->crypt->decrypt($encrypted);

        $this->assertEquals($original, $decrypted);
    }

    public function testEncryptArray(): void
    {
        $data = ['name' => 'Ali', 'age' => 30, 'items' => [1, 2, 3]];
        $encrypted = $this->crypt->encryptArray($data);

        $decrypted = $this->crypt->decryptArray($encrypted);
        $this->assertEquals($data, $decrypted);
    }

    public function testDecryptInvalid(): void
    {
        $result = $this->crypt->decrypt('invalid-encrypted-data');
        $this->assertNull($result);
    }

    public function testDifferentEncryptions(): void
    {
        $text = 'same text';
        $enc1 = $this->crypt->encrypt($text);
        $enc2 = $this->crypt->encrypt($text);

        // نفس النص لكن تشفير مختلف (بسبب IV عشوائي)
        $this->assertNotEquals($enc1, $enc2);

        // لكن كلاهما يفك التشفير لنفس القيمة
        $this->assertEquals($text, $this->crypt->decrypt($enc1));
        $this->assertEquals($text, $this->crypt->decrypt($enc2));
    }
}
