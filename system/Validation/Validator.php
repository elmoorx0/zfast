<?php
/**
 * Validator - نظام تحقق مستقل وخفيف من المدخلات
 *
 * مُحسّن:
 * - بدون Reflection
 * - قواعد مع expressiveness عالية
 * - يدعم رسائل خطأ مخصصة (بالعربية افتراضياً)
 * - يعيد مصفوفة أخطاء مهيكلة
 *
 * @package ZFast\System\Validation
 */

namespace ZFast\System\Validation;

final class Validator
{
    private array $data;
    private array $rules;
    private array $messages;
    private array $errors = [];
    private bool  $stopOnFirstError = false;

    /**
     * الرسائل الافتراضية (بالعربية)
     */
    private array $defaultMessages = [
        'required'   => 'حقل :attribute مطلوب',
        'string'     => 'حقل :attribute يجب أن يكون نصاً',
        'int'        => 'حقل :attribute يجب أن يكون رقماً صحيحاً',
        'numeric'    => 'حقل :attribute يجب أن يكون رقماً',
        'email'      => 'حقل :attribute يجب أن يكون بريداً إلكترونياً صحيحاً',
        'url'        => 'حقل :attribute يجب أن يكون رابطاً صحيحاً',
        'min'        => 'حقل :attribute يجب أن يكون على الأقل :min',
        'max'        => 'حقل :attribute يجب ألا يتجاوز :max',
        'between'    => 'حقل :attribute يجب أن يكون بين :min و :max',
        'in'         => 'حقل :attribute غير صالح',
        'not_in'     => 'حقل :attribute غير صالح',
        'confirmed'  => 'تأكيد حقل :attribute غير مطابق',
        'regex'      => 'صيغة حقل :attribute غير صحيحة',
        'date'       => 'حقل :attribute يجب أن يكون تاريخاً صحيحاً',
        'alpha'      => 'حقل :attribute يجب أن يحتوي على أحرف فقط',
        'alpha_num'  => 'حقل :attribute يجب أن يحتوي على أحرف وأرقام فقط',
        'alpha_dash' => 'حقل :attribute يجب أن يحتوي على أحرف وأرقام و - _ فقط',
        'uuid'       => 'حقل :attribute يجب أن يكون UUID صحيحاً',
        'ip'         => 'حقل :attribute يجب أن يكون عنوان IP صحيحاً',
        'json'       => 'حقل :attribute يجب أن يكون JSON صحيحاً',
        'slug'       => 'حقل :attribute يجب أن يكون slug صحيحاً',
    ];

    public function __construct(array $data, array $rules, array $messages = [])
    {
        $this->data     = $data;
        $this->rules    = $rules;
        $this->messages = array_merge($this->defaultMessages, $messages);
    }

    /**
     * إنشاء validator جديد (Fluent)
     */
    public static function make(array $data, array $rules, array $messages = []): self
    {
        return new self($data, $rules, $messages);
    }

    /**
     * تنفيذ التحقق
     */
    public function validate(): bool
    {
        $this->errors = [];

        foreach ($this->rules as $field => $ruleString) {
            $rules = is_string($ruleString) ? explode('|', $ruleString) : $ruleString;
            $value = $this->data[$field] ?? null;

            foreach ($rules as $rule) {
                $params = [];
                $ruleName = $rule;

                // قواعد بمعاملات (min:3, max:255, in:a,b,c)
                if (strpos($rule, ':') !== false) {
                    $parts = explode(':', $rule, 2);
                    $ruleName = $parts[0];
                    $params = explode(',', $parts[1]);
                }

                $error = $this->validateRule($field, $value, $ruleName, $params);

                if ($error !== null) {
                    $this->errors[$field][] = $error;

                    if ($this->stopOnFirstError) {
                        return false;
                    }
                    break; // انتقل للحقل التالي
                }
            }
        }

        return empty($this->errors);
    }

    /**
     * التحقق من قاعدة واحدة
     */
    private function validateRule(string $field, mixed $value, string $rule, array $params): ?string
    {
        $isEmpty = $value === null || $value === '' || (is_string($value) && trim($value) === '');

        if ($rule === 'required') {
            if ($isEmpty) {
                return $this->formatMessage('required', $field, ['attribute' => $field]);
            }
            return null;
        }

        if ($isEmpty) {
            return null;
        }

        $result = match ($rule) {
            'string'     => is_string($value),
            'int'        => filter_var($value, FILTER_VALIDATE_INT) !== false,
            'numeric'    => is_numeric($value),
            'email'      => filter_var($value, FILTER_VALIDATE_EMAIL) !== false,
            'url'        => filter_var($value, FILTER_VALIDATE_URL) !== false,
            'alpha'      => preg_match('/^[\pL\pM]+$/u', (string)$value) === 1,
            'alpha_num'  => preg_match('/^[\pL\pM\pN]+$/u', (string)$value) === 1,
            'alpha_dash' => preg_match('/^[\pL\pM\pN_-]+$/u', (string)$value) === 1,
            'uuid'       => preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', (string)$value) === 1,
            'ip'         => filter_var($value, FILTER_VALIDATE_IP) !== false,
            'json'       => json_decode((string)$value, true) !== null,
            'slug'       => preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', (string)$value) === 1,
            'date'       => strtotime((string)$value) !== false,

            'min'        => $this->checkMin($value, (int)($params[0] ?? 0)),
            'max'        => $this->checkMax($value, (int)($params[0] ?? PHP_INT_MAX)),
            'between'    => $this->checkBetween($value, (int)($params[0] ?? 0), (int)($params[1] ?? PHP_INT_MAX)),
            'in'         => in_array($value, $params, true),
            'not_in'     => !in_array($value, $params, true),
            'regex'      => preg_match('/' . str_replace('/', '\/', $params[0] ?? '') . '/', (string)$value) === 1,
            'confirmed'  => $value === ($this->data[$field . '_confirmation'] ?? null),

            default      => true,
        };

        if (!$result) {
            $placeholders = ['attribute' => $field];
            if ($rule === 'min' || $rule === 'max') {
                $placeholders[$rule] = $params[0] ?? '';
            } elseif ($rule === 'between') {
                $placeholders['min'] = $params[0] ?? '';
                $placeholders['max'] = $params[1] ?? '';
            }
            return $this->formatMessage($rule, $field, $placeholders);
        }

        return null;
    }

    private function checkMin(mixed $value, int $min): bool
    {
        if (is_string($value)) return mb_strlen($value) >= $min;
        if (is_array($value))  return count($value) >= $min;
        if (is_numeric($value)) return $value >= $min;
        return false;
    }

    private function checkMax(mixed $value, int $max): bool
    {
        if (is_string($value)) return mb_strlen($value) <= $max;
        if (is_array($value))  return count($value) <= $max;
        if (is_numeric($value)) return $value <= $max;
        return false;
    }

    private function checkBetween(mixed $value, int $min, int $max): bool
    {
        return $this->checkMin($value, $min) && $this->checkMax($value, $max);
    }

    private function formatMessage(string $rule, string $field, array $placeholders): string
    {
        $template = $this->messages[$rule] ?? $this->messages["{$field}.{$rule}"] ?? "Validation failed for :attribute";

        foreach ($placeholders as $key => $value) {
            $template = str_replace(":{$key}", (string)$value, $template);
        }

        return $template;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstErrors(): array
    {
        $first = [];
        foreach ($this->errors as $field => $errors) {
            $first[$field] = $errors[0] ?? '';
        }
        return $first;
    }

    public function firstError(): ?string
    {
        foreach ($this->errors as $errors) {
            if (!empty($errors)) return $errors[0];
        }
        return null;
    }

    public function stopOnFirst(bool $stop = true): self
    {
        $this->stopOnFirstError = $stop;
        return $this;
    }

    public static function check(array $data, array $rules, array $messages = []): array
    {
        $v = self::make($data, $rules, $messages);
        $v->validate();
        return $v->errors();
    }
}
