<?php
/**
 * ArrTest - اختبارات فئة Arr
 */

use ZFast\System\Support\Arr;
use ZFast\System\Console\TestCase;

class ArrTest extends TestCase
{
    public function testGet(): void
    {
        $arr = ['user' => ['name' => 'Ali', 'age' => 30]];
        $this->assertEquals('Ali', Arr::get($arr, 'user.name'));
        $this->assertEquals(30, Arr::get($arr, 'user.age'));
    }

    public function testGetWithDefault(): void
    {
        $arr = ['name' => 'Ali'];
        $this->assertEquals('default', Arr::get($arr, 'email', 'default'));
    }

    public function testHas(): void
    {
        $arr = ['user' => ['name' => 'Ali']];
        $this->assertTrue(Arr::has($arr, 'user.name'));
        $this->assertFalse(Arr::has($arr, 'user.email'));
    }

    public function testSet(): void
    {
        $arr = [];
        Arr::set($arr, 'user.name', 'Ali');
        $this->assertEquals('Ali', $arr['user']['name']);
    }

    public function testDot(): void
    {
        $arr = ['user' => ['name' => 'Ali', 'age' => 30]];
        $dotted = Arr::dot($arr);
        $this->assertArrayHasKey('user.name', $dotted);
        $this->assertArrayHasKey('user.age', $dotted);
        $this->assertEquals('Ali', $dotted['user.name']);
    }

    public function testFirst(): void
    {
        $arr = [1, 2, 3];
        $this->assertEquals(1, Arr::first($arr));
    }

    public function testFirstWithCallback(): void
    {
        $arr = [1, 2, 3, 4];
        $result = Arr::first($arr, fn($v) => $v > 2);
        $this->assertEquals(3, $result);
    }

    public function testPluck(): void
    {
        $arr = [
            ['name' => 'Ali', 'age' => 30],
            ['name' => 'Sara', 'age' => 25],
        ];
        $names = Arr::pluck($arr, 'name');
        $this->assertCount(2, $names);
        $this->assertContains('Ali', $names);
        $this->assertContains('Sara', $names);
    }

    public function testIsAssoc(): void
    {
        $this->assertTrue(Arr::isAssoc(['a' => 1, 'b' => 2]));
        $this->assertFalse(Arr::isAssoc([1, 2, 3]));
    }

    public function testChunk(): void
    {
        $result = Arr::chunk([1, 2, 3, 4, 5], 2);
        $this->assertCount(3, $result);
        $this->assertCount(2, $result[0]);
    }

    public function testDepth(): void
    {
        $this->assertEquals(1, Arr::depth([1, 2, 3]));
        $this->assertEquals(2, Arr::depth([1, [2, 3]]));
        $this->assertEquals(3, Arr::depth([1, [2, [3]]]));
    }
}
