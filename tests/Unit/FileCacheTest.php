<?php
/**
 * FileCacheTest - اختبارات فئة FileCache
 */

use ZFast\System\Cache\FileCache;
use ZFast\System\Console\TestCase;

class FileCacheTest extends TestCase
{
    private FileCache $cache;
    private string $testCachePath;

    protected function setUp(): void
    {
        $this->testCachePath = sys_get_temp_dir() . '/zfast_test_cache_' . uniqid();
        $this->cache = new FileCache($this->testCachePath);
    }

    protected function tearDown(): void
    {
        // تنظيف
        $this->cache->flush();
        @rmdir($this->testCachePath);
    }

    public function testPutAndGet(): void
    {
        $this->cache->put('test_key', 'test_value', 60);
        $this->assertEquals('test_value', $this->cache->get('test_key'));
    }

    public function testGetMissing(): void
    {
        $this->assertNull($this->cache->get('missing_key'));
        $this->assertEquals('default', $this->cache->get('missing_key', 'default'));
    }

    public function testHas(): void
    {
        $this->cache->put('exists', 'value', 60);
        $this->assertTrue($this->cache->has('exists'));
        $this->assertFalse($this->cache->has('not_exists'));
    }

    public function testForget(): void
    {
        $this->cache->put('temp', 'value', 60);
        $this->assertTrue($this->cache->has('temp'));

        $this->cache->forget('temp');
        $this->assertFalse($this->cache->has('temp'));
    }

    public function testIncrement(): void
    {
        $this->cache->put('counter', 5, 60);
        $new = $this->cache->increment('counter', 3);
        $this->assertEquals(8, $new);
        $this->assertEquals(8, $this->cache->get('counter'));
    }

    public function testRemember(): void
    {
        $calls = 0;
        $result = $this->cache->remember('computed', function () use (&$calls) {
            $calls++;
            return 'computed_value_' . $calls;
        }, 60);

        $this->assertEquals('computed_value_1', $result);

        // النداء الثاني يجب أن يستخدم الكاش
        $result2 = $this->cache->remember('computed', function () use (&$calls) {
            $calls++;
            return 'computed_value_' . $calls;
        }, 60);

        $this->assertEquals('computed_value_1', $result2);
        $this->assertEquals(1, $calls);
    }

    public function testArrayData(): void
    {
        $data = ['name' => 'Ali', 'items' => [1, 2, 3]];
        $this->cache->put('array_data', $data, 60);
        $this->assertEquals($data, $this->cache->get('array_data'));
    }

    public function testFlush(): void
    {
        $this->cache->put('key1', 'value1', 60);
        $this->cache->put('key2', 'value2', 60);

        $this->cache->flush();

        $this->assertFalse($this->cache->has('key1'));
        $this->assertFalse($this->cache->has('key2'));
    }

    public function testTtlExpiry(): void
    {
        // TTL = 1 ثانية
        $this->cache->put('temp', 'value', 1);
        $this->assertTrue($this->cache->has('temp'));

        // انتظار 2 ثانية
        sleep(2);

        $this->assertFalse($this->cache->has('temp'));
    }
}
