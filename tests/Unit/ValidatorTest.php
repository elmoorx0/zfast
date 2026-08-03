<?php
/**
 * ValidatorTest - اختبارات فئة Validator
 */

use ZFast\System\Validation\Validator;
use ZFast\System\Console\TestCase;

class ValidatorTest extends TestCase
{
    public function testRequired(): void
    {
        $v = new Validator(['name' => ''], ['name' => 'required']);
        $this->assertFalse($v->validate());

        $v = new Validator(['name' => 'Ali'], ['name' => 'required']);
        $this->assertTrue($v->validate());
    }

    public function testEmail(): void
    {
        $v = new Validator(['email' => 'invalid'], ['email' => 'email']);
        $this->assertFalse($v->validate());

        $v = new Validator(['email' => 'user@example.com'], ['email' => 'email']);
        $this->assertTrue($v->validate());
    }

    public function testMin(): void
    {
        $v = new Validator(['name' => 'ab'], ['name' => 'min:3']);
        $this->assertFalse($v->validate());

        $v = new Validator(['name' => 'Ali'], ['name' => 'min:3']);
        $this->assertTrue($v->validate());
    }

    public function testMax(): void
    {
        $v = new Validator(['name' => 'verylongname'], ['name' => 'max:5']);
        $this->assertFalse($v->validate());

        $v = new Validator(['name' => 'Ali'], ['name' => 'max:5']);
        $this->assertTrue($v->validate());
    }

    public function testInt(): void
    {
        $v = new Validator(['age' => 'not-int'], ['age' => 'int']);
        $this->assertFalse($v->validate());

        $v = new Validator(['age' => '25'], ['age' => 'int']);
        $this->assertTrue($v->validate());
    }

    public function testBetween(): void
    {
        $v = new Validator(['age' => 5], ['age' => 'between:18:120']);
        $this->assertFalse($v->validate());

        $v = new Validator(['age' => 25], ['age' => 'between:18:120']);
        $this->assertTrue($v->validate());
    }

    public function testIn(): void
    {
        $v = new Validator(['status' => 'unknown'], ['status' => 'in:active,inactive']);
        $this->assertFalse($v->validate());

        $v = new Validator(['status' => 'active'], ['status' => 'in:active,inactive']);
        $this->assertTrue($v->validate());
    }

    public function testConfirmed(): void
    {
        $v = new Validator(
            ['password' => 'secret', 'password_confirmation' => 'different'],
            ['password' => 'confirmed']
        );
        $this->assertFalse($v->validate());

        $v = new Validator(
            ['password' => 'secret', 'password_confirmation' => 'secret'],
            ['password' => 'confirmed']
        );
        $this->assertTrue($v->validate());
    }

    public function testUrl(): void
    {
        $v = new Validator(['url' => 'not-a-url'], ['url' => 'url']);
        $this->assertFalse($v->validate());

        $v = new Validator(['url' => 'https://example.com'], ['url' => 'url']);
        $this->assertTrue($v->validate());
    }

    public function testMultipleRules(): void
    {
        $v = new Validator(
            ['name' => 'A', 'email' => 'invalid', 'age' => 5],
            [
                'name'  => 'required|min:3|max:50',
                'email' => 'required|email',
                'age'   => 'required|int|between:18:120',
            ]
        );
        $this->assertFalse($v->validate());
        $errors = $v->errors();
        $this->assertArrayHasKey('name', $errors);
        $this->assertArrayHasKey('email', $errors);
        $this->assertArrayHasKey('age', $errors);
    }

    public function testFirstError(): void
    {
        $v = new Validator(['name' => ''], ['name' => 'required|min:3']);
        $v->validate();
        $this->assertNotNull($v->firstError());
    }
}
