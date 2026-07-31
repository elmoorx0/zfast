<?php
/**
 * BaseController - المتحكم الأساسي (اختياري)
 *
 * يوفر دوال مساعدة شائعة. الوراثة اختيارية - يمكن للمتحكمات
 * العمل بدونها مباشرة.
 *
 * @package App\Modules
 */

namespace App\Modules;

use ZFast\System\Http\Request;
use ZFast\System\Http\Response;

abstract class BaseController
{
    /**
     * عرض قالب مع بيانات
     */
    protected function view(string $template, array $data = [], int $status = 200): Response
    {
        return view($template, $data, $status);
    }

    /**
     * استجابة JSON
     */
    protected function json(mixed $data, int $status = 200, array $headers = []): Response
    {
        return Response::json($data, $status, $headers);
    }

    /**
     * إعادة توجيه
     */
    protected function redirect(string $url, int $status = 302): Response
    {
        return Response::redirect($url, $status);
    }

    /**
     * التحقق من صحة المدخلات (Validator بسيط)
     *
     * @param array $data
     * @param array $rules
     * @return array  أخطاء التحقق (فارغة = صحيح)
     */
    protected function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $rule) {
            $ruleParts = explode('|', $rule);
            $value     = $data[$field] ?? null;

            foreach ($ruleParts as $rulePart) {
                $parts = explode(':', $rulePart);
                $type  = $parts[0];
                $param = $parts[1] ?? null;

                switch ($type) {
                    case 'required':
                        if ($value === null || $value === '') {
                            $errors[$field][] = "هذا الحقل مطلوب";
                        }
                        break;

                    case 'string':
                        if (!is_string($value)) {
                            $errors[$field][] = "يجب أن يكون نصاً";
                        }
                        break;

                    case 'int':
                        if (!is_numeric($value)) {
                            $errors[$field][] = "يجب أن يكون رقماً";
                        }
                        break;

                    case 'email':
                        if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field][] = "بريد إلكتروني غير صحيح";
                        }
                        break;

                    case 'min':
                        if ($param && mb_strlen((string)$value) < (int)$param) {
                            $errors[$field][] = "الحد الأدنى {$param} حرفاً";
                        }
                        break;

                    case 'max':
                        if ($param && mb_strlen((string)$value) > (int)$param) {
                            $errors[$field][] = "الحد الأقصى {$param} حرفاً";
                        }
                        break;

                    case 'in':
                        if ($param) {
                            $allowed = explode(',', $param);
                            if (!in_array($value, $allowed)) {
                                $errors[$field][] = "قيمة غير صالحة";
                            }
                        }
                        break;
                }
            }
        }

        return $errors;
    }
}
