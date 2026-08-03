<?php
/**
 * CollectionTest - اختبارات فئة Collection
 */

use ZFast\System\Support\Collection;
use ZFast\System\Console\TestCase;

class CollectionTest extends TestCase
{
    public function testMake(): void
    {
        $col = Collection::make([1, 2, 3]);
        $this->assertCount(3, $col->all());
    }

    public function testCount(): void
    {
        $col = new Collection([1, 2, 3, 4, 5]);
        $this->assertEquals(5, $col->count());
    }

    public function testIsEmpty(): void
    {
        $this->assertTrue((new Collection([]))->isEmpty());
        $this->assertFalse((new Collection([1]))->isEmpty());
    }

    public function testMap(): void
    {
        $col = new Collection([1, 2, 3]);
        $result = $col->map(fn($x) => $x * 2);
        $this->assertEquals([2, 4, 6], $result->all());
    }

    public function testFilter(): void
    {
        $col = new Collection([1, 2, 3, 4, 5]);
        $result = $col->filter(fn($x) => $x > 2);
        $this->assertEquals([3, 4, 5], array_values($result->all()));
    }

    public function testSum(): void
    {
        $col = new Collection([1, 2, 3, 4, 5]);
        $this->assertEquals(15, $col->sum());
    }

    public function testAvg(): void
    {
        $col = new Collection([10, 20, 30]);
        $this->assertEquals(20, $col->avg());
    }

    public function testMax(): void
    {
        $col = new Collection([3, 7, 1, 9, 2]);
        $this->assertEquals(9, $col->max());
    }

    public function testMin(): void
    {
        $col = new Collection([3, 7, 1, 9, 2]);
        $this->assertEquals(1, $col->min());
    }

    public function testFirst(): void
    {
        $col = new Collection([1, 2, 3]);
        $this->assertEquals(1, $col->first());
    }

    public function testLast(): void
    {
        $col = new Collection([1, 2, 3]);
        $this->assertEquals(3, $col->last());
    }

    public function testTake(): void
    {
        $col = new Collection([1, 2, 3, 4, 5]);
        $this->assertEquals([1, 2, 3], $col->take(3)->all());
    }

    public function testChunk(): void
    {
        $col = new Collection([1, 2, 3, 4, 5]);
        $chunks = $col->chunk(2);
        $this->assertCount(3, $chunks->all());
    }

    public function testPluck(): void
    {
        $col = new Collection([
            ['name' => 'Ali', 'age' => 30],
            ['name' => 'Sara', 'age' => 25],
        ]);
        $names = $col->pluck('name');
        $this->assertEquals(['Ali', 'Sara'], $names->all());
    }

    public function testUnique(): void
    {
        $col = new Collection([1, 2, 2, 3, 3, 3, 4]);
        $unique = $col->unique();
        $this->assertCount(4, $unique->all());
    }

    public function testReverse(): void
    {
        $col = new Collection([1, 2, 3]);
        $reversed = $col->reverse();
        $this->assertEquals([3, 2, 1], array_values($reversed->all()));
    }

    public function testImplode(): void
    {
        $col = new Collection(['a', 'b', 'c']);
        $this->assertEquals('a,b,c', $col->implode(','));
    }
}
