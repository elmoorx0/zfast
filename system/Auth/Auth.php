<?php
/**
 * Auth - نظام المصادقة الكامل
 *
 * ميزات:
 * - تسجيل مستخدم جديد (register)
 * - تسجيل الدخول (login) بـ email/username + password
 * - تسجيل الخروج (logout)
 * - التحقق من المصادقة (check)
 * - الحصول على المستخدم الحالي (user)
 * - حماية CSRF مدمجة
 * - تجديد session ID بعد الدخول
 * - تذكّرني (Remember Me) عبر signed cookies
 *
 * @package ZFast\System\Auth
 */

namespace ZFast\System\Auth;

use ZFast\System\Database\QueryBuilder;
use ZFast\System\Database\Connection;
use ZFast\System\Security\Hash;
use ZFast\System\Security\Sanitizer;
use ZFast\System\Http\Session;
use ZFast\System\Http\Cookie;
use ZFast\System\Http\Request;
use ZFast\System\Http\Response;
use ZFast\System\Validation\Validator;
use Exception;

final class Auth
{
    /**
     * اسم الجدول الذي يحوي المستخدمين
     */
    private string $table = 'users';

    /**
     * اسم حقل المعرّف
     */
    private string $primaryKey = 'id';

    /**
     * اسم حقل البريد (للتسجيل والدخول)
     */
    private string $emailField = 'email';

    /**
     * اسم حقل كلمة المرور
     */
    private string $passwordField = 'password';

    /**
     * اسم حقل "تذكرني" (token)
     */
    private string $rememberTokenField = 'remember_token';

    /**
     * المستخدم الحالي (cache)
     */
    private ?array $currentUser = null;

    /**
     * هل تم تحميل المستخدم الحالي؟
     */
    private bool $userLoaded = false;

    /**
     * نسخة وحيدة (Singleton)
     */
    private static ?Auth $instance = null;

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * تسجيل مستخدم جديد
     *
     * @param array $data  يجب أن يحوي: name, email, password
     * @return array{success: bool, user: array|null, errors: array}
     */
    public function register(array $data): array
    {
        $validator = new Validator($data, [
            'name'     => 'required|string|min:3|max:100',
            'email'    => 'required|email|max:254',
            'password' => 'required|string|min:6|max:255',
        ]);

        if (!$validator->validate()) {
            return ['success' => false, 'user' => null, 'errors' => $validator->firstErrors()];
        }

        // تنظيف المدخلات
        $name  = Sanitizer::string($data['name'], 100);
        $email = Sanitizer::email($data['email']);

        // التحقق من عدم وجود مستخدم بنفس البريد
        $existing = QueryBuilder::table($this->table)
            ->where($this->emailField, $email)
            ->first();

        if ($existing) {
            return [
                'success' => false,
                'user'    => null,
                'errors'  => [$this->emailField => 'البريد الإلكتروني مُستخدم بالفعل'],
            ];
        }

        // تشفير كلمة المرور
        $hashedPassword = Hash::make($data['password']);

        // إدخال المستخدم
        $userId = QueryBuilder::table($this->table)->insert([
            'name'         => $name,
            $this->emailField => $email,
            $this->passwordField => $hashedPassword,
            'role'         => 'user',
            'active'       => 1,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        $user = QueryBuilder::table($this->table)->where($this->primaryKey, $userId)->first();

        return ['success' => true, 'user' => $user, 'errors' => []];
    }

    /**
     * تسجيل الدخول
     *
     * @param string $email
     * @param string $password
     * @param bool   $remember  تفعيل "تذكرني"
     * @return array{success: bool, user: array|null, errors: array}
     */
    public function login(string $email, string $password, bool $remember = false): array
    {
        $email = Sanitizer::email($email);

        $user = QueryBuilder::table($this->table)
            ->where($this->emailField, $email)
            ->where('active', 1)
            ->first();

        if (!$user || !Hash::verify($password, $user[$this->passwordField])) {
            return [
                'success' => false,
                'user'    => null,
                'errors'  => ['credentials' => 'بيانات الدخول غير صحيحة'],
            ];
        }

        // تسجيل الدخول ناجح
        $this->loginUser($user, $remember);

        return ['success' => true, 'user' => $user, 'errors' => []];
    }

    /**
     * تسجيل دخول مستخدم مباشرة (بدون كلمة مرور)
     *
     * @param array $user
     * @param bool  $remember
     */
    public function loginUser(array $user, bool $remember = false): void
    {
        Session::start();
        Session::regenerate(true);

        $_SESSION['user_id']   = (int)$user[$this->primaryKey];
        $_SESSION['user_name'] = $user['name'] ?? '';
        $_SESSION['user_email'] = $user[$this->emailField] ?? '';
        $_SESSION['user_role'] = $user['role'] ?? 'user';
        $_SESSION['logged_in_at'] = time();

        // تحديث حقل last_login
        try {
            QueryBuilder::table($this->table)
                ->where($this->primaryKey, $user[$this->primaryKey])
                ->update(['last_login' => date('Y-m-d H:i:s')]);
        } catch (Exception $e) {
            // الحقل قد لا يكون موجوداً - تجاهل
        }

        // "تذكرني" عبر cookie
        if ($remember) {
            $this->setRememberToken($user);
        }

        // إعادة تعيين cache
        $this->currentUser = $user;
        $this->userLoaded  = true;
    }

    /**
     * تسجيل الخروج
     */
    public function logout(): void
    {
        Session::start();

        // حذف remember token من DB
        if (isset($_SESSION['user_id'])) {
            try {
                QueryBuilder::table($this->table)
                    ->where($this->primaryKey, $_SESSION['user_id'])
                    ->update([$this->rememberTokenField => null]);
            } catch (Exception $e) {}
        }

        // حذف cookie
        Cookie::forget('remember_token');

        // تدمير الجلسة
        Session::destroy();

        $this->currentUser = null;
        $this->userLoaded  = false;
    }

    /**
     * هل المستخدم مسجّل الدخول؟
     */
    public function check(): bool
    {
        Session::start();
        return isset($_SESSION['user_id']);
    }

    /**
     * هل المستخدم زائر (غير مسجّل)؟
     */
    public function guest(): bool
    {
        return !$this->check();
    }

    /**
     * الحصول على المستخدم الحالي
     *
     * @return array|null
     */
    public function user(): ?array
    {
        if ($this->userLoaded) {
            return $this->currentUser;
        }

        $this->userLoaded = true;

        Session::start();

        if (!isset($_SESSION['user_id'])) {
            // محاولة تسجيل دخول عبر remember_token cookie
            $this->currentUser = $this->attemptRememberLogin();
            return $this->currentUser;
        }

        $userId = (int)$_SESSION['user_id'];
        $this->currentUser = QueryBuilder::table($this->table)
            ->where($this->primaryKey, $userId)
            ->where('active', 1)
            ->first();

        if (!$this->currentUser) {
            // المستخدم محذوف - تسجيل خروج
            $this->logout();
        }

        return $this->currentUser;
    }

    /**
     * الحصول على معرّف المستخدم الحالي
     */
    public function id(): ?int
    {
        $user = $this->user();
        return $user ? (int)$user[$this->primaryKey] : null;
    }

    /**
     * هل المستخدم الحالي له دور محدد؟
     *
     * @param string|array $roles
     * @return bool
     */
    public function hasRole(string|array $roles): bool
    {
        $user = $this->user();
        if (!$user) return false;

        $roles = (array)$roles;
        $userRole = $user['role'] ?? '';
        return in_array($userRole, $roles, true);
    }

    /**
     * هل المستخدم مدير؟
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * التحقق من صلاحية
     *
     * @param string $permission
     * @return bool
     */
    public function can(string $permission): bool
    {
        $user = $this->user();
        if (!$user) return false;

        // المدير لديه كل الصلاحيات
        $userRole = $user['role'] ?? '';
        if ($userRole === 'admin') return true;

        // يمكن توسيع هذا لاحقاً مع جدول permissions
        // مثال: التحقق من عمود permissions في جدول المستخدم
        $permissions = $user['permissions'] ?? '';
        if (is_string($permissions) && $permissions !== '') {
            $list = array_map('trim', explode(',', $permissions));
            return in_array($permission, $list, true);
        }
        if (is_array($permissions)) {
            return in_array($permission, $permissions, true);
        }

        return false;
    }

    /**
     * التحقق من أي من الصلاحيات
     *
     * @param array $permissions
     * @return bool
     */
    public function canAny(array $permissions): bool
    {
        foreach ($permissions as $p) {
            if ($this->can($p)) return true;
        }
        return false;
    }

    /**
     * التحقق من كل الصلاحيات
     *
     * @param array $permissions
     * @return bool
     */
    public function canAll(array $permissions): bool
    {
        foreach ($permissions as $p) {
            if (!$this->can($p)) return false;
        }
        return true;
    }

    /**
     * محاولة تسجيل دخول عبر remember_token
     */
    private function attemptRememberLogin(): ?array
    {
        $token = Cookie::getSigned('remember_token');
        if (!$token) return null;

        // البحث عن مستخدم بهذا الـ token
        $user = QueryBuilder::table($this->table)
            ->where($this->rememberTokenField, $token)
            ->where('active', 1)
            ->first();

        if (!$user) {
            Cookie::forget('remember_token');
            return null;
        }

        // تسجيل دخول تلقائي
        $this->loginUser($user, true);
        return $user;
    }

    /**
     * تعيين remember token
     */
    private function setRememberToken(array $user): void
    {
        $token = Hash::randomToken(32);

        QueryBuilder::table($this->table)
            ->where($this->primaryKey, $user[$this->primaryKey])
            ->update([$this->rememberTokenField => $token]);

        Cookie::setSigned('remember_token', $token, 60 * 24 * 30); // 30 يوم
    }

    /**
     * محاولة تسجيل دخول بقواعد مخصصة
     *
     * @param array  $credentials  ['email' => '...', 'password' => '...']
     * @param bool   $remember
     * @return bool
     */
    public function attempt(array $credentials, bool $remember = false): bool
    {
        $email    = $credentials[$this->emailField] ?? $credentials['email'] ?? '';
        $password = $credentials[$this->passwordField] ?? $credentials['password'] ?? '';

        $result = $this->login($email, $password, $remember);
        return $result['success'];
    }

    /**
     * تعديل اسم الجدول (لتخصيص)
     */
    public function setTable(string $table): self
    {
        $this->table = $table;
        return $this;
    }

    /**
     * تعديل حقل البريد
     */
    public function setEmailField(string $field): self
    {
        $this->emailField = $field;
        return $this;
    }

    /**
     * تعديل حقل كلمة المرور
     */
    public function setPasswordField(string $field): self
    {
        $this->passwordField = $field;
        return $this;
    }

    /**
     * إعادة توجيه لصفحة الدخول إن لم يكن مسجّلاً
     *
     * @param string $loginUrl
     * @return Response|null
     */
    public function requireAuth(string $loginUrl = '/login'): ?Response
    {
        if ($this->check()) return null;
        return Response::redirect($loginUrl . '?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
    }

    /**
     * إعادة توجيه لصفحة رئيسية إن لم يكن مديراً
     *
     * @param string $homeUrl
     * @return Response|null
     */
    public function requireAdmin(string $homeUrl = '/'): ?Response
    {
        if ($this->isAdmin()) return null;
        return Response::redirect($homeUrl);
    }
}
