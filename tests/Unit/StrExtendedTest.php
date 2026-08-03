<?php
/**
 * اختبارات إضافية لفئة Str
 *
 * تشغيل: php zfast test Unit/StrExtendedTest
 */

use ZFast\System\Support\Str;

class StrExtendedTest extends ZFast\System\Console\TestCase
{
    public function testCamel(): void
    {
        $this->assertEquals('helloWorld', Str::camel('hello_world'));
        $this->assertEquals('helloWorld', Str::camel('hello-world'));
        $this->assertEquals('helloWorld', Str::camel('hello world'));
    }

    public function testSnake(): void
    {
        $this->assertEquals('hello_world', Str::snake('HelloWorld'));
        $this->assertEquals('hello-world', Str::snake('HelloWorld', '-'));
    }

    public function testKebab(): void
    {
        $this->assertEquals('hello-world', Str::kebab('HelloWorld'));
    }

    public function testStudly(): void
    {
        $this->assertEquals('HelloWorld', Str::studly('hello_world'));
        $this->assertEquals('HelloWorld', Str::studly('hello-world'));
    }

    public function testSlug(): void
    {
        $this->assertEquals('hello-world', Str::slug('Hello World!'));
        $this->assertEquals('hello-world-123', Str::slug('Hello World 123'));
        $this->assertEquals('hello-world', Str::slug('  Hello   World  '));
    }

    public function testLimit(): void
    {
        $this->assertEquals('Hello...', Str::limit('Hello World', 5));
        $this->assertEquals('Hello World', Str::limit('Hello World', 100));
    }

    public function testWords(): void
    {
        $this->assertEquals('one two three...', Str::words('one two three four five', 3));
        $this->assertEquals('one two three', Str::words('one two three', 10));
    }

    public function testStartsWith(): void
    {
        $this->assertTrue(Str::startsWith('Hello World', 'Hello'));
        $this->assertFalse(Str::startsWith('Hello World', 'World'));
        $this->assertTrue(Str::startsWith('Hello', ['Hi', 'Hello']));
    }

    public function testEndsWith(): void
    {
        $this->assertTrue(Str::endsWith('Hello World', 'World'));
        $this->assertFalse(Str::endsWith('Hello World', 'Hello'));
        $this->assertTrue(Str::endsWith('file.php', ['.php', '.html']));
    }

    public function testContains(): void
    {
        $this->assertTrue(Str::contains('Hello World', 'World'));
        $this->assertFalse(Str::contains('Hello', 'world')); // case-sensitive
        $this->assertTrue(Str::contains('Hello World', ['foo', 'World']));
    }

    public function testRandom(): void
    {
        $str = Str::random(16);
        $this->assertEquals(16, strlen($str));

        $str2 = Str::random(16);
        $this->assertTrue($str !== $str2); // عشوائي
    }

    public function testIsUuid(): void
    {
        $this->assertTrue(Str::isUuid('12345678-1234-1234-1234-123456789012'));
        $this->assertFalse(Str::isUuid('not-a-uuid'));
        $this->assertFalse(Str::isUuid('12345678-1234-1234-1234')); // short
    }

    public function testIsEmail(): void
    {
        $this->assertTrue(Str::isEmail('user@example.com'));
        $this->assertFalse(Str::isEmail('invalid-email'));
        $this->assertFalse(Str::isEmail('@example.com'));
    }

    public function testIsUrl(): void
    {
        $this->assertTrue(Str::isUrl('https://example.com'));
        $this->assertTrue(Str::isUrl('http://example.com/path'));
        $this->assertFalse(Str::isUrl('not-a-url'));
    }

    public function testIsJson(): void
    {
        $this->assertTrue(Str::isJson('{"key":"value"}'));
        $this->assertTrue(Str::isJson('[1,2,3]'));
        $this->assertFalse(Str::isJson('not-json'));
        $this->assertFalse(Str::isJson(''));
    }

    public function testMask(): void
    {
        $this->assertEquals('******7890', Str::mask('1234567890', 0, 4));
        $this->assertEquals('1234******', Str::mask('1234567890', 4, 0));
        $this->assertEquals('12******90', Str::mask('1234567890', 2, 2));
        $this->assertEquals('**********', Str::mask('1234567890', 0, 0));
    }

    public function testHumanBytes(): void
    {
        $this->assertEquals('0 B', Str::humanBytes(0));
        $this->assertEquals('1 B', Str::humanBytes(1));
        $this->assertStringContains('KB', Str::humanBytes(1536));
        $this->assertStringContains('MB', Str::humanBytes(1048576));
    }

    public function testHumanDuration(): void
    {
        $this->assertStringContains('s', Str::humanDuration(1000));
        $this->assertStringContains('m', Str::humanDuration(60000));
        $this->assertStringContains('h', Str::humanDuration(3600000));
        $this->assertStringContains('d', Str::humanDuration(86400000));
    }

    public function testBase64UrlEncode(): void
    {
        $data = 'Hello World!?';
        $encoded = Str::base64UrlEncode($data);
        $decoded = Str::base64UrlDecode($encoded);

        $this->assertEquals($data, $decoded);

        // URL-safe - لا يحوي + أو /
        $this->assertFalse(strpos($encoded, '+') !== false);
        $this->assertFalse(strpos($encoded, '/') !== false);
        $this->assertFalse(strpos($encoded, '=') !== false);
    }

    public function testTruncate(): void
    {
        $this->assertEquals('Hello', Str::truncate('Hello World', 5));
        $this->assertEquals('Hello World', Str::truncate('Hello World', 100));
        $this->assertEquals('Hello...', Str::truncate('Hello World', 5, '...'));
    }

    public function testPadLeft(): void
    {
        $this->assertEquals('007', Str::padLeft('7', 3, '0'));
        $this->assertEquals('00042', Str::padLeft('42', 5, '0'));
    }

    public function testPadRight(): void
    {
        $this->assertEquals('700', Str::padRight('7', 3, '0'));
        $this->assertEquals('hi   ', Str::padRight('hi', 5));
    }

    public function testPadBoth(): void
    {
        $this->assertEquals('  hi  ', Str::padBoth('hi', 6));
    }

    public function testUpper(): void
    {
        $this->assertEquals('HELLO', Str::upper('hello'));
        $this->assertEquals('WORLD', Str::upper('World'));
    }

    public function testLower(): void
    {
        $this->assertEquals('hello', Str::lower('HELLO'));
        $this->assertEquals('world', Str::lower('World'));
    }

    public function testTitle(): void
    {
        $this->assertEquals('Hello World', Str::title('hello world'));
        $this->assertEquals('Hello World', Str::title('HELLO WORLD'));
    }

    public function testReverse(): void
    {
        $this->assertEquals('olleh', Str::reverse('hello'));
        $this->assertEquals('dlroW olleH', Str::reverse('Hello World'));
    }

    public function testIsEmpty(): void
    {
        $this->assertTrue(Str::isEmpty(null));
        $this->assertTrue(Str::isEmpty(''));
        $this->assertTrue(Str::isEmpty('   '));
        $this->assertFalse(Str::isEmpty('content'));
    }

    public function testWordCount(): void
    {
        $this->assertEquals(2, Str::wordCount('hello world'));
        $this->assertEquals(3, Str::wordCount('one two three'));
    }

    public function testKeywords(): void
    {
        $result = Str::keywords('Hello World, PHP is great!');
        $this->assertTrue(in_array('hello', $result));
        $this->assertTrue(in_array('world', $result));
        $this->assertTrue(in_array('php', $result));
        $this->assertTrue(in_array('great', $result));

        // filtering by minLength
        $result = Str::keywords('a ab abc abcd', 2);
        $this->assertFalse(in_array('a', $result));
        $this->assertTrue(in_array('ab', $result));
        $this->assertTrue(in_array('abc', $result));
    }

    public function testReplaceFirst(): void
    {
        $this->assertEquals('hello PHP world', Str::replaceFirst('world', 'PHP', 'hello world world'));
        $this->assertEquals('hello world', Str::replaceFirst('foo', 'bar', 'hello world'));
    }

    public function testReplaceLast(): void
    {
        $this->assertEquals('hello world PHP', Str::replaceLast('world', 'PHP', 'hello world world'));
        $this->assertEquals('hello world', Str::replaceLast('foo', 'bar', 'hello world'));
    }

    public function testAscii(): void
    {
        // تحويل الأحرف الخاصة إلى ASCII
        $result = Str::ascii('café');
        $this->assertStringContains('caf', $result);
    }

    public function testStripTags(): void
    {
        $this->assertEquals('Hello World', Str::stripTags('<p>Hello World</p>'));
        $this->assertEquals('Hello World', Str::stripTags('<b>Hello</b> <i>World</i>'));
    }

    public function testBbcode(): void
    {
        $result = Str::bbcode('[b]Hello[/b] [i]World[/i]');
        $this->assertStringContains('<strong>Hello</strong>', $result);
        $this->assertStringContains('<em>World</em>', $result);
    }

    // Helper
    private function assertStringContains(string $needle, string $haystack, string $message = ''): void
    {
        if (strpos($haystack, $needle) === false) {
            throw new AssertionError($message ?: "Expected '{$needle}' in '{$haystack}'");
        }
    }
}
