<?php
/**
 * StrTest - اختبارات فئة Str
 */

use ZFast\System\Support\Str;
use ZFast\System\Console\TestCase;

class StrTest extends TestCase
{
    public function testCamel(): void
    {
        $this->assertEquals('helloWorld', Str::camel('hello-world'));
        $this->assertEquals('helloWorld', Str::camel('hello_world'));
        $this->assertEquals('helloWorld', Str::camel('Hello World'));
    }

    public function testSnake(): void
    {
        $this->assertEquals('hello_world', Str::snake('HelloWorld'));
        $this->assertEquals('hello_world', Str::snake('hello-world'));
    }

    public function testKebab(): void
    {
        $this->assertEquals('hello-world', Str::kebab('HelloWorld'));
    }

    public function testStudly(): void
    {
        $this->assertEquals('HelloWorld', Str::studly('hello-world'));
        $this->assertEquals('HelloWorld', Str::studly('hello_world'));
    }

    public function testSlug(): void
    {
        $slug = Str::slug('Hello World!');
        $this->assertEquals('hello-world', $slug);
    }

    public function testSlugArabic(): void
    {
        $slug = Str::slug('مرحبا بالعالم');
        $this->assertTrue(!empty($slug));
    }

    public function testLimit(): void
    {
        $result = Str::limit('Hello World', 5);
        $this->assertStringContains('Hello', $result);
        $this->assertStringContains('...', $result);
    }

    public function testLimitShortString(): void
    {
        $result = Str::limit('Hi', 10);
        $this->assertEquals('Hi', $result);
    }

    public function testStartsWith(): void
    {
        $this->assertTrue(Str::startsWith('Hello World', 'Hello'));
        $this->assertFalse(Str::startsWith('Hello World', 'World'));
    }

    public function testEndsWith(): void
    {
        $this->assertTrue(Str::endsWith('Hello World', 'World'));
        $this->assertFalse(Str::endsWith('Hello World', 'Hello'));
    }

    public function testContains(): void
    {
        $this->assertTrue(Str::contains('Hello World', 'lo Wo'));
        $this->assertFalse(Str::contains('Hello', 'xyz'));
    }

    public function testRandom(): void
    {
        $str = Str::random(16);
        $this->assertEquals(16, strlen($str));
        $this->assertNotEquals(Str::random(16), Str::random(16));
    }

    public function testUuid(): void
    {
        $uuid = Str::uuid();
        $this->assertEquals(36, strlen($uuid));
        $this->assertStringContains('-', $uuid);
    }

    public function testUpper(): void
    {
        $this->assertEquals('HELLO', Str::upper('hello'));
    }

    public function testLower(): void
    {
        $this->assertEquals('hello', Str::lower('HELLO'));
    }

    public function testIsEmpty(): void
    {
        $this->assertTrue(Str::isEmpty(''));
        $this->assertTrue(Str::isEmpty(null));
        $this->assertTrue(Str::isEmpty('   '));
        $this->assertFalse(Str::isEmpty('text'));
    }
}
