<?php
/**
 * اختبارات لفئة Collection (Extended)
 *
 * تشغيل: php zfast test Unit/CollectionExtendedTest
 */

use ZFast\System\Support\Collection;

class CollectionExtendedTest extends ZFast\System\Console\TestCase
{
    public function testMake(): void
    {
        $c = Collection::make([1, 2, 3]);
        $this->assertEquals(3, $c->count());
    }

    public function testEach(): void
    {
        $c = Collection::make([1, 2, 3]);
        $sum = 0;
        $c->each(function ($item) use (&$sum) {
            $sum += $item;
        });
        $this->assertEquals(6, $sum);
    }

    public function testReduce(): void
    {
        $c = Collection::make([1, 2, 3, 4]);
        $result = $c->reduce(fn($carry, $item) => $carry + $item, 0);
        $this->assertEquals(10, $result);
    }

    public function testChunk(): void
    {
        $c = Collection::make([1, 2, 3, 4, 5, 6, 7]);
        $chunks = $c->chunk(3);
        $this->assertEquals(3, $chunks->count());
        $this->assertEquals([1, 2, 3], $chunks->all()[0]);
    }

    public function testMerge(): void
    {
        $c1 = Collection::make([1, 2, 3]);
        $c2 = Collection::make([4, 5, 6]);
        $merged = $c1->merge($c2);

        $this->assertEquals(6, $merged->count());
        $this->assertEquals([1, 2, 3, 4, 5, 6], $merged->all());
    }

    public function testUnique(): void
    {
        $c = Collection::make([1, 2, 2, 3, 3, 3, 4]);
        $unique = $c->unique();

        $this->assertEquals(4, $unique->count());
        $this->assertEquals([1, 2, 3, 4], $unique->values()->all());
    }

    public function testTake(): void
    {
        $c = Collection::make([1, 2, 3, 4, 5]);

        $this->assertEquals([1, 2, 3], $c->take(3)->all());
        $this->assertEquals([4, 5], $c->take(-2)->all());
    }

    public function testSkip(): void
    {
        $c = Collection::make([1, 2, 3, 4, 5]);
        $this->assertEquals([3, 4, 5], $c->skip(2)->all());
    }

    public function testForPage(): void
    {
        $c = Collection::make([1, 2, 3, 4, 5, 6, 7, 8, 9, 10]);

        $page1 = $c->forPage(1, 3);
        $page2 = $c->forPage(2, 3);
        $page3 = $c->forPage(3, 3);

        $this->assertEquals([1, 2, 3], $page1->all());
        $this->assertEquals([4, 5, 6], $page2->all());
        $this->assertEquals([7, 8, 9], $page3->all());
    }

    public function testSum(): void
    {
        $c = Collection::make([1, 2, 3, 4, 5]);
        $this->assertEquals(15, $c->sum());

        $c2 = Collection::make([
            ['price' => 10],
            ['price' => 20],
            ['price' => 30],
        ]);
        $this->assertEquals(60, $c2->sum('price'));
    }

    public function testAvg(): void
    {
        $c = Collection::make([1, 2, 3, 4, 5]);
        $this->assertEquals(3, $c->avg());

        $c2 = Collection::make([
            ['price' => 10],
            ['price' => 20],
            ['price' => 30],
        ]);
        $this->assertEquals(20, $c2->avg('price'));
    }

    public function testMin(): void
    {
        $c = Collection::make([3, 1, 4, 1, 5, 9, 2, 6]);
        $this->assertEquals(1, $c->min());

        $c2 = Collection::make([
            ['age' => 30],
            ['age' => 25],
            ['age' => 40],
        ]);
        $this->assertEquals(25, $c2->min('age'));
    }

    public function testMax(): void
    {
        $c = Collection::make([3, 1, 4, 1, 5, 9, 2, 6]);
        $this->assertEquals(9, $c->max());

        $c2 = Collection::make([
            ['age' => 30],
            ['age' => 25],
            ['age' => 40],
        ]);
        $this->assertEquals(40, $c2->max('age'));
    }

    public function testContains(): void
    {
        $c = Collection::make([1, 2, 3, 4, 5]);

        $this->assertTrue($c->contains(3));
        $this->assertFalse($c->contains(10));
        $this->assertTrue($c->contains(fn($item) => $item > 4));
        $this->assertFalse($c->contains(fn($item) => $item > 10));
    }

    public function testFirst(): void
    {
        $c = Collection::make([1, 2, 3, 4, 5]);

        $this->assertEquals(1, $c->first());
        $this->assertEquals(3, $c->first(fn($item) => $item > 2));
        $this->assertNull($c->first(fn($item) => $item > 100));
        $this->assertEquals('default', $c->first(fn($item) => $item > 100, 'default'));
    }

    public function testLast(): void
    {
        $c = Collection::make([1, 2, 3, 4, 5]);

        $this->assertEquals(5, $c->last());
        $this->assertEquals(4, $c->last(fn($item) => $item < 5));
    }

    public function testPluck(): void
    {
        $c = Collection::make([
            ['id' => 1, 'name' => 'Ali'],
            ['id' => 2, 'name' => 'Sara'],
            ['id' => 3, 'name' => 'Mohamed'],
        ]);

        $names = $c->pluck('name');
        $this->assertEquals(['Ali', 'Sara', 'Mohamed'], $names->all());

        $keyed = $c->pluck('name', 'id');
        $this->assertEquals([1 => 'Ali', 2 => 'Sara', 3 => 'Mohamed'], $keyed->all());
    }

    public function testGroupBy(): void
    {
        $c = Collection::make([
            ['department' => 'IT', 'name' => 'Ali'],
            ['department' => 'HR', 'name' => 'Sara'],
            ['department' => 'IT', 'name' => 'Mohamed'],
            ['department' => 'HR', 'name' => 'Fatima'],
        ]);

        $grouped = $c->groupBy('department');

        $this->assertEquals(2, $grouped->count());
        $this->assertEquals(2, $grouped['IT']->count());
        $this->assertEquals(2, $grouped['HR']->count());
    }

    public function testSortBy(): void
    {
        $c = Collection::make([
            ['name' => 'Charlie', 'age' => 30],
            ['name' => 'Alice', 'age' => 25],
            ['name' => 'Bob', 'age' => 35],
        ]);

        $sorted = $c->sortBy('age');
        $this->assertEquals('Alice', $sorted->first()['name']);
        $this->assertEquals('Bob', $sorted->last()['name']);

        $sortedDesc = $c->sortByDesc('age');
        $this->assertEquals('Bob', $sortedDesc->first()['name']);
    }

    public function testImplode(): void
    {
        $c = Collection::make(['Hello', 'World', 'PHP']);
        $this->assertEquals('Hello,World,PHP', $c->implode(','));
    }

    public function testIsEmpty(): void
    {
        $c = Collection::make([]);
        $this->assertTrue($c->isEmpty());
        $this->assertFalse($c->isNotEmpty());

        $c2 = Collection::make([1]);
        $this->assertFalse($c2->isEmpty());
        $this->assertTrue($c2->isNotEmpty());
    }

    public function testToJson(): void
    {
        $c = Collection::make(['name' => 'Ali', 'age' => 30]);
        $json = $c->toJson();

        $this->assertTrue(str_contains($json, '"name":"Ali"'));
        $this->assertTrue(str_contains($json, '"age":30'));
    }

    public function testIntersect(): void
    {
        $c = Collection::make([1, 2, 3, 4, 5]);
        $result = $c->intersect([2, 4, 6]);

        $this->assertEquals([2, 4], $result->values()->all());
    }

    public function testDiff(): void
    {
        $c = Collection::make([1, 2, 3, 4, 5]);
        $result = $c->diff([2, 4]);

        $this->assertEquals([1, 3, 5], $result->values()->all());
    }
}
