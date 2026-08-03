<?php
/**
 * اختبارات لفئة QueryBuilder (SQL Building)
 *
 * لا تتطلب اتصال DB - تختبر بناء SQL فقط.
 *
 * تشغيل: php zfast test Unit/QueryBuilderTest
 */

use ZFast\System\Database\QueryBuilder;

class QueryBuilderTest extends ZFast\System\Console\TestCase
{
    /**
     * Helper: اعتراض SQL من تنفيذ (mock)
     * ملاحظة: نستخدم Reflection لتعديل الـ buildSelectQuery للـ testing
     */
    private function getSql(QueryBuilder $qb): array
    {
        // نستخدم toSql() التي أنشأناها خصيصاً للاختبار
        return $qb->toSql();
    }

    public function testBasicSelect(): void
    {
        $qb = QueryBuilder::table('users');
        $result = $this->getSql($qb);

        $this->assertStringContains('SELECT * FROM `users`', $result['sql']);
        $this->assertTrue(empty($result['bindings']));
    }

    public function testSelectWithColumns(): void
    {
        $qb = QueryBuilder::table('users')->select('id', 'name', 'email');
        $result = $this->getSql($qb);

        $this->assertStringContains('SELECT `id`, `name`, `email` FROM `users`', $result['sql']);
    }

    public function testWhereBasic(): void
    {
        $qb = QueryBuilder::table('users')->where('id', 1);
        $result = $this->getSql($qb);

        $this->assertStringContains('WHERE `id` = ?', $result['sql']);
        $this->assertEquals([1], $result['bindings']);
    }

    public function testWhereWithOperator(): void
    {
        $qb = QueryBuilder::table('users')->where('age', '>', 18);
        $result = $this->getSql($qb);

        $this->assertStringContains('WHERE `age` > ?', $result['sql']);
        $this->assertEquals([18], $result['bindings']);
    }

    public function testWhereIn(): void
    {
        $qb = QueryBuilder::table('users')->whereIn('id', [1, 2, 3]);
        $result = $this->getSql($qb);

        $this->assertStringContains('WHERE `id` IN (?, ?, ?)', $result['sql']);
        $this->assertEquals([1, 2, 3], $result['bindings']);
    }

    public function testWhereInEmpty(): void
    {
        $qb = QueryBuilder::table('users')->whereIn('id', []);
        $result = $this->getSql($qb);

        // whereIn empty = 1 = 0 (always false)
        $this->assertStringContains('1 = 0', $result['sql']);
    }

    public function testWhereLike(): void
    {
        $qb = QueryBuilder::table('users')->whereLike('name', '%ali%');
        $result = $this->getSql($qb);

        $this->assertStringContains('WHERE `name` LIKE ?', $result['sql']);
        $this->assertEquals(['%ali%'], $result['bindings']);
    }

    public function testWhereNull(): void
    {
        $qb = QueryBuilder::table('users')->whereNull('deleted_at');
        $result = $this->getSql($qb);

        $this->assertStringContains('WHERE `deleted_at` IS NULL', $result['sql']);
    }

    public function testWhereNotNull(): void
    {
        $qb = QueryBuilder::table('users')->whereNotNull('email');
        $result = $this->getSql($qb);

        $this->assertStringContains('WHERE `email` IS NOT NULL', $result['sql']);
    }

    public function testOrderBy(): void
    {
        $qb = QueryBuilder::table('users')->orderBy('name', 'DESC');
        $result = $this->getSql($qb);

        $this->assertStringContains('ORDER BY `name` DESC', $result['sql']);
    }

    public function testLimit(): void
    {
        $qb = QueryBuilder::table('users')->limit(10);
        $result = $this->getSql($qb);

        $this->assertStringContains('LIMIT 10', $result['sql']);
    }

    public function testOffset(): void
    {
        $qb = QueryBuilder::table('users')->limit(10)->offset(20);
        $result = $this->getSql($qb);

        $this->assertStringContains('LIMIT 10', $result['sql']);
        $this->assertStringContains('OFFSET 20', $result['sql']);
    }

    public function testForPage(): void
    {
        $qb = QueryBuilder::table('users')->forPage(3, 15);
        $result = $this->getSql($qb);

        // page 3, perPage 15 → offset = (3-1) * 15 = 30, limit = 15
        $this->assertStringContains('LIMIT 15', $result['sql']);
        $this->assertStringContains('OFFSET 30', $result['sql']);
    }

    public function testJoin(): void
    {
        $qb = QueryBuilder::table('posts')
            ->join('users', 'users.id', '=', 'posts.user_id');

        $result = $this->getSql($qb);

        $this->assertStringContains('INNER JOIN `users` ON `users`.`id` = `posts`.`user_id`', $result['sql']);
    }

    public function testLeftJoin(): void
    {
        $qb = QueryBuilder::table('posts')
            ->leftJoin('users', 'users.id', '=', 'posts.user_id');

        $result = $this->getSql($qb);

        $this->assertStringContains('LEFT JOIN `users`', $result['sql']);
    }

    public function testDistinct(): void
    {
        $qb = QueryBuilder::table('users')->distinct();
        $result = $this->getSql($qb);

        $this->assertStringContains('SELECT DISTINCT', $result['sql']);
    }

    public function testGroupBy(): void
    {
        $qb = QueryBuilder::table('orders')
            ->select('user_id', 'COUNT(*) as total')
            ->groupBy('user_id');

        $result = $this->getSql($qb);

        $this->assertStringContains('GROUP BY `user_id`', $result['sql']);
    }

    public function testMultipleWheres(): void
    {
        $qb = QueryBuilder::table('users')
            ->where('active', 1)
            ->where('age', '>', 18);

        $result = $this->getSql($qb);

        $this->assertStringContains('WHERE `active` = ? AND `age` > ?', $result['sql']);
        $this->assertEquals([1, 18], $result['bindings']);
    }

    public function testOrWhere(): void
    {
        $qb = QueryBuilder::table('users')
            ->where('active', 1)
            ->orWhere('admin', 1);

        $result = $this->getSql($qb);

        $this->assertStringContains('WHERE `active` = ? OR `admin` = ?', $result['sql']);
        $this->assertEquals([1, 1], $result['bindings']);
    }

    public function testIdentifierQuoting(): void
    {
        // تأكد من أن أسماء الجداول والأعمدة مُحاطة بـ backticks
        $qb = QueryBuilder::table('users')->select('id', 'name');
        $result = $this->getSql($qb);

        $this->assertStringContains('`users`', $result['sql']);
        $this->assertStringContains('`id`', $result['sql']);
        $this->assertStringContains('`name`', $result['sql']);
    }

    public function testTableColumnQuoting(): void
    {
        // table.column format
        $qb = QueryBuilder::table('posts')->select('posts.id', 'users.name');
        $result = $this->getSql($qb);

        $this->assertStringContains('`posts`.`id`', $result['sql']);
        $this->assertStringContains('`users`.`name`', $result['sql']);
    }

    public function testRawExpressionNotQuoted(): void
    {
        // Raw expressions يجب ألا تُحاط بـ backticks
        $qb = QueryBuilder::table('orders')
            ->selectRaw('COUNT(*) as total');

        $result = $this->getSql($qb);

        $this->assertStringContains('COUNT(*) as total', $result['sql']);
    }

    public function testOperatorValidation(): void
    {
        // operator غير صالح يجب أن يعود إلى =
        $qb = QueryBuilder::table('users')->where('id', 'INVALID_OP', 1);
        $result = $this->getSql($qb);

        $this->assertStringContains('`id` = ?', $result['sql']);
    }

    public function testLockForUpdate(): void
    {
        $qb = QueryBuilder::table('users')->lockForUpdate();
        $result = $this->getSql($qb);

        $this->assertStringContains('FOR UPDATE', $result['sql']);
    }

    public function testSharedLock(): void
    {
        $qb = QueryBuilder::table('users')->sharedLock();
        $result = $this->getSql($qb);

        $this->assertStringContains('FOR SHARE', $result['sql']);
    }

    public function testWhereBetween(): void
    {
        $qb = QueryBuilder::table('users')->whereBetween('age', 18, 65);
        $result = $this->getSql($qb);

        $this->assertStringContains('WHERE `age` BETWEEN ? AND ?', $result['sql']);
        $this->assertEquals([18, 65], $result['bindings']);
    }

    public function testWhereColumn(): void
    {
        $qb = QueryBuilder::table('users')
            ->whereColumn('password', '!=', 'old_password');

        $result = $this->getSql($qb);

        $this->assertStringContains('WHERE `password` != `old_password`', $result['sql']);
    }

    public function testReorder(): void
    {
        $qb = QueryBuilder::table('users')
            ->orderBy('name')
            ->orderBy('email')
            ->reorder()
            ->orderBy('id');

        $result = $this->getSql($qb);

        // يجب أن يكون فقط ORDER BY id، بدون name و email
        $this->assertStringContains('ORDER BY `id`', $result['sql']);
        $this->assertFalse(strpos($result['sql'], '`name`') !== false);
    }

    // Helper: assertStringContains
    private function assertStringContains(string $needle, string $haystack, string $message = ''): void
    {
        if (strpos($haystack, $needle) === false) {
            throw new AssertionError($message ?: "Expected '{$needle}' in SQL: {$haystack}");
        }
    }
}
