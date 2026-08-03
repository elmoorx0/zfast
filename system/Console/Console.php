<?php
/**
 * Console - أداة CLI لإدارة الإطار
 *
 * الأوامر المتاحة:
 *   php zfast build              - تجميع للإنتاج
 *   php zfast build:dev          - العودة لوضع التطوير
 *   php zfast build:status       - حالة الكاش
 *   php zfast migrate            - تنفيذ الترحيلات
 *   php zfast migrate:rollback   - تراجع عن آخر batch
 *   php zfast migrate:reset      - إعادة تعيين كل الترحيلات
 *   php zfast migrate:status     - حالة الترحيلات
 *   php zfast make:migration     - إنشاء ترحيل جديد
 *   php zfast serve              - تشغيل خادم التطوير
 *   php zfast routes             - عرض كل المسارات
 *   php zfast info               - معلومات الإطار
 *
 * @package ZFast\System\Console
 */

namespace ZFast\System\Console;

use ZFast\System\Database\Migration;
use ZFast\System\Database\Connection;
use ZFast\System\Database\QueryBuilder;

final class Console
{
    private string $basePath;
    private array $args;

    public function __construct(string $basePath, array $args)
    {
        $this->basePath = rtrim($basePath, '/\\');
        // إزالة اسم السكريبت من args
        $this->args = array_slice($args, 1);
    }

    /**
     * تشغيل Console
     */
    public function run(): int
    {
        $command = $this->args[0] ?? 'help';

        $this->printHeader();

        try {
            return match ($command) {
                'build'           => $this->build(),
                'build:dev'       => $this->buildDev(),
                'build:status'    => $this->buildStatus(),
                'migrate'         => $this->migrate(),
                'migrate:rollback'=> $this->migrateRollback(),
                'migrate:reset'   => $this->migrateReset(),
                'migrate:status'  => $this->migrateStatus(),
                'make:migration'  => $this->makeMigration(),
                'seed'            => $this->seed(),
                'make:controller' => $this->makeController(),
                'make:model'      => $this->makeModel(),
                'make:seeder'     => $this->makeSeeder(),
                'make:middleware' => $this->makeMiddleware(),
                'make:request'    => $this->makeRequest(),
                'make:job'        => $this->makeJob(),
                'make:command'    => $this->makeCommand(),
                'make:resource'   => $this->makeResource(),
                'route:clear'     => $this->routeClear(),
                'config:clear'    => $this->configClear(),
                'cache:clear'     => $this->cacheClear(),
                'cache:forget'    => $this->cacheForget(),
                'key:generate'    => $this->keyGenerate(),
                'backup'          => $this->backup(),
                'backup:list'     => $this->backupList(),
                'backup:restore'  => $this->backupRestore(),
                'schedule:run'    => $this->scheduleRun(),
                'schedule:list'   => $this->scheduleList(),
                'maintenance:on'  => $this->maintenanceOn(),
                'maintenance:off' => $this->maintenanceOff(),
                'logs'            => $this->logs(),
                'logs:tail'       => $this->logsTail(),
                'logs:clear'      => $this->logsClear(),
                'queue:work'      => $this->queueWork(),
                'queue:size'      => $this->queueSize(),
                'queue:failed'    => $this->queueFailed(),
                'queue:retry'     => $this->queueRetry(),
                'queue:flush'     => $this->queueFlush(),
                'test'            => $this->runTests(),
                'serve'           => $this->serve(),
                'routes'          => $this->listRoutes(),
                'info'            => $this->printSystemInfo(),
                'help', '--help', '-h' => $this->help(),
                default           => $this->unknownCommand($command),
            };
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return 1;
        }
    }

    /**
     * تنفيذ build.php
     */
    private function build(): int
    {
        $this->info("Running build...");
        $buildFile = $this->basePath . '/build.php';
        if (!is_file($buildFile)) {
            $this->error("build.php not found");
            return 1;
        }

        // تنفيذ عبر include (مع re-defines)
        passthru("php {$buildFile}");
        return 0;
    }

    private function buildDev(): int
    {
        $buildFile = $this->basePath . '/build.php';
        passthru("php {$buildFile} --dev");
        return 0;
    }

    private function buildStatus(): int
    {
        $buildFile = $this->basePath . '/build.php';
        passthru("php {$buildFile} --status");
        return 0;
    }

    /**
     * تنفيذ الترحيلات
     */
    private function migrate(): int
    {
        $this->info("Running migrations...");
        $this->initDatabase();

        $migration = new Migration($this->basePath . '/database/migrations');
        $ran = $migration->migrate();

        if (empty($ran)) {
            $this->info("Nothing to migrate. All up to date.");
        } else {
            $this->success("Migrated " . count($ran) . " file(s):");
            foreach ($ran as $name) {
                $this->info("  ✓ {$name}");
            }
        }

        return 0;
    }

    private function migrateRollback(): int
    {
        $this->info("Rolling back last batch...");
        $this->initDatabase();

        $migration = new Migration($this->basePath . '/database/migrations');
        $rolled = $migration->rollback();

        if (empty($rolled)) {
            $this->info("Nothing to roll back.");
        } else {
            $this->success("Rolled back " . count($rolled) . " file(s):");
            foreach ($rolled as $name) {
                $this->info("  ✓ {$name}");
            }
        }

        return 0;
    }

    private function migrateReset(): int
    {
        $this->warning("This will reset ALL migrations. Continue? (y/N) ");
        $confirm = strtolower(trim(fgets(STDIN) ?: ''));
        if ($confirm !== 'y') {
            $this->info("Aborted.");
            return 0;
        }

        $this->initDatabase();
        $migration = new Migration($this->basePath . '/database/migrations');
        $reset = $migration->reset();

        $this->success("Reset " . count($reset) . " file(s).");
        return 0;
    }

    private function migrateStatus(): int
    {
        $this->initDatabase();
        $migration = new Migration($this->basePath . '/database/migrations');
        $status = $migration->status();

        if (empty($status)) {
            $this->info("No migrations found.");
            return 0;
        }

        printf("%-50s %-10s %-25s\n", 'Migration', 'Status', 'Executed At');
        echo str_repeat('-', 90) . "\n";

        foreach ($status as $row) {
            printf(
                "%-50s %-10s %-25s\n",
                $row['migration'],
                $row['executed'] ? 'YES' : 'NO',
                $row['executed_at'] ?? '-'
            );
        }

        return 0;
    }

    private function makeMigration(): int
    {
        $name = $this->args[1] ?? '';
        if ($name === '') {
            $this->error("Migration name required. Usage: php zfast make:migration create_users_table");
            return 1;
        }

        $migration = new Migration($this->basePath . '/database/migrations');
        $path = $migration->create($name);

        $this->success("Created migration: " . basename($path));
        return 0;
    }

    /**
     * تنفيذ seeders
     */
    private function seed(): int
    {
        $this->info("Running seeders...");
        $this->initDatabase();

        require_once $this->basePath . '/system/Database/Seeder.php';
        $seeder = new \ZFast\System\Database\Seeder($this->basePath . '/database/seeders');

        $specific = $this->args[1] ?? null;

        try {
            $ran = $seeder->run($specific);

            if (empty($ran)) {
                $this->info("No seeders found or specified seeder not found.");
            } else {
                $this->success("Seeded " . count($ran) . " file(s):");
                foreach ($ran as $name) {
                    $this->info("  ✓ {$name}");
                }
            }
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return 1;
        }

        return 0;
    }

    /**
     * إنشاء Controller جديد
     */
    private function makeController(): int
    {
        $name = $this->args[1] ?? '';
        if ($name === '') {
            $this->error("Controller name required. Usage: php zfast make:controller UserController");
            return 1;
        }

        $name = str_replace(['/', '\\'], '/', $name);
        $className = str_replace('/', '\\', $name);

        if (!str_ends_with($className, 'Controller')) {
            $className .= 'Controller';
        }

        $parts       = explode('\\', $className);
        $fileBaseName = array_pop($parts);
        $subPath     = implode('/', $parts);
        $dir         = $this->basePath . '/app/Modules' . ($subPath ? '/' . $subPath : '') . '/Controllers';
        $path        = $dir . '/' . $fileBaseName . '.php';

        if (is_file($path)) {
            $this->error("Controller already exists");
            return 1;
        }

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $namespace = 'App\\Modules' . ($subPath ? '\\' . str_replace('/', '\\', $subPath) : '') . '\\Controllers';
        $viewPath  = ($subPath ? $subPath . '/' : '') . 'Views/index';

        $template = "<?php\n";
        $template .= "/**\n * {$fileBaseName}\n */\n\n";
        $template .= "namespace {$namespace};\n\n";
        $template .= "use ZFast\\System\\Http\\Request;\n";
        $template .= "use ZFast\\System\\Http\\Response;\n";
        $template .= "use App\\Modules\\BaseController;\n\n";
        $template .= "class {$fileBaseName} extends BaseController\n{\n";
        $template .= "    public function index(Request \$request, array \$params): Response\n";
        $template .= "    {\n";
        $template .= "        return \$this->view('{$viewPath}', ['title' => '{$fileBaseName}']);\n";
        $template .= "    }\n\n";
        $template .= "    public function show(Request \$request, array \$params): Response\n";
        $template .= "    {\n";
        $template .= "        return \$this->json(['id' => \$params['id'] ?? null]);\n";
        $template .= "    }\n\n";
        $template .= "    public function store(Request \$request, array \$params): Response\n";
        $template .= "    {\n";
        $template .= "        return \$this->json(['method' => 'store', 'data' => \$request->all()]);\n";
        $template .= "    }\n\n";
        $template .= "    public function delete(Request \$request, array \$params): Response\n";
        $template .= "    {\n";
        $template .= "        return \$this->json(['method' => 'delete', 'id' => \$params['id'] ?? null]);\n";
        $template .= "    }\n";
        $template .= "}\n";

        file_put_contents($path, $template);
        $this->success("Created controller: " . substr($path, strlen($this->basePath) + 1));
        return 0;
    }

    /**
     * إنشاء Model جديد
     */
    private function makeModel(): int
    {
        $name = $this->args[1] ?? '';
        if ($name === '') {
            $this->error("Model name required. Usage: php zfast make:model User");
            return 1;
        }

        $className = str_replace(['/', '\\'], '', $name);

        $dir  = $this->basePath . '/app/Models';
        $path = $dir . '/' . $className . '.php';

        if (is_file($path)) {
            $this->error("Model already exists");
            return 1;
        }

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $table = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $className));

        $template = "<?php\n";
        $template .= "/**\n * {$className} Model\n */\n\n";
        $template .= "namespace App\\Models;\n\n";
        $template .= "use ZFast\\System\\Database\\Model;\n\n";
        $template .= "class {$className} extends Model\n{\n";
        $template .= "    protected string \$table = '{$table}';\n\n";
        $template .= "    protected string \$primaryKey = 'id';\n\n";
        $template .= "    protected array \$fillable = [\n";
        $template .= "        // 'name',\n";
        $template .= "        // 'email',\n";
        $template .= "    ];\n\n";
        $template .= "    protected array \$hidden = [\n";
        $template .= "        // 'password',\n";
        $template .= "    ];\n";
        $template .= "}\n";

        file_put_contents($path, $template);
        $this->success("Created model: app/Models/{$className}.php");
        return 0;
    }

    /**
     * إنشاء Seeder جديد
     */
    private function makeSeeder(): int
    {
        $name = $this->args[1] ?? '';
        if ($name === '') {
            $this->error("Seeder name required. Usage: php zfast make:seeder UsersSeeder");
            return 1;
        }

        require_once $this->basePath . '/system/Database/Seeder.php';
        $seeder = new \ZFast\System\Database\Seeder($this->basePath . '/database/seeders');
        $path = $seeder->create($name);

        $this->success("Created seeder: " . basename($path));
        return 0;
    }

    /**
     * إنشاء Middleware جديد
     */
    private function makeMiddleware(): int
    {
        $name = $this->args[1] ?? '';
        if ($name === '') {
            $this->error("Middleware name required. Usage: php zfast make:middleware AdminMiddleware");
            return 1;
        }

        $className = str_replace(['/', '\\'], '', $name);
        if (!str_ends_with($className, 'Middleware')) {
            $className .= 'Middleware';
        }

        $dir  = $this->basePath . '/app/Middleware';
        $path = $dir . '/' . $className . '.php';

        if (is_file($path)) {
            $this->error("Middleware already exists");
            return 1;
        }

        $template = "<?php\n";
        $template .= "/**\n * {$className}\n */\n\n";
        $template .= "namespace App\\Middleware;\n\n";
        $template .= "use ZFast\\System\\Http\\Middleware;\n";
        $template .= "use ZFast\\System\\Http\\Request;\n";
        $template .= "use ZFast\\System\\Http\\Response;\n";
        $template .= "use ZFast\\System\\Core\\Container;\n\n";
        $template .= "class {$className} implements Middleware\n{\n";
        $template .= "    public function handle(Request \$request, callable \$next, Container \$container): ?Response\n";
        $template .= "    {\n";
        $template .= "        // منطق الـ middleware هنا\n";
        $template .= "        // استدعِ \$next(\$request) للمتابعة، أو أرجع Response لإيقاف السلسلة\n";
        $template .= "        return \$next(\$request);\n";
        $template .= "    }\n";
        $template .= "}\n";

        file_put_contents($path, $template);
        $this->success("Created middleware: app/Middleware/{$className}.php");
        return 0;
    }

    /**
     * إنشاء FormRequest جديد (للتحقق المتقدم)
     */
    private function makeRequest(): int
    {
        $name = $this->args[1] ?? '';
        if ($name === '') {
            $this->error("Request name required. Usage: php zfast make:request StorePostRequest");
            return 1;
        }

        $className = str_replace(['/', '\\'], '', $name);
        if (!str_ends_with($className, 'Request')) {
            $className .= 'Request';
        }

        $dir  = $this->basePath . '/app/Http/Requests';
        $path = $dir . '/' . $className . '.php';

        if (is_file($path)) {
            $this->error("Request already exists");
            return 1;
        }

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $template = <<<PHP
<?php
/**
 * {$className} - Form Request للتحقق المتقدم
 */

namespace App\Http\Requests;

use ZFast\System\Http\Request;
use ZFast\System\Validation\Validator;
use ZFast\System\Http\Response;

class {$className}
{
    protected Request \$request;
    protected ?Validator \$validator = null;
    protected ?array \$errors = null;

    public function __construct(Request \$request)
    {
        \$this->request = \$request;
    }

    /**
     * قواعد التحقق
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            // 'name'     => 'required|string|min:3|max:255',
            // 'email'    => 'required|email',
            // 'password' => 'required|min:8',
        ];
    }

    /**
     * رسائل خطأ مخصصة
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            // 'name.required' => 'الاسم مطلوب',
        ];
    }

    /**
     * تنفيذ التحقق
     */
    public function validate(): bool
    {
        \$this->validator = new Validator(
            \$this->request->all(),
            \$this->rules(),
            \$this->messages()
        );

        \$valid = \$this->validator->validate();

        if (!\$valid) {
            \$this->errors = \$this->validator->firstErrors();
        }

        return \$valid;
    }

    /**
     * الحصول على الأخطاء
     */
    public function errors(): array
    {
        return \$this->errors ?? [];
    }

    /**
     * الحصول على أول خطأ
     */
    public function firstError(): ?string
    {
        return \$this->validator?->firstError();
    }

    /**
     * الحصول على البيانات المتحقق منها
     */
    public function validated(): array
    {
        return \$this->request->all();
    }

    /**
     * الحصول على بيانات محددة
     */
    public function input(string \$key, mixed \$default = null): mixed
    {
        return \$this->request->input(\$key, \$default);
    }

    /**
     * الحصول على الطلب الأصلي
     */
    public function request(): Request
    {
        return \$this->request;
    }

    /**
     * هل التحقق ناجح؟
     */
    public function passes(): bool
    {
        return \$this->validate();
    }

    /**
     * هل التحقق فشل؟
     */
    public function fails(): bool
    {
        return !\$this->validate();
    }

    /**
     * الحصول على استجابة JSON للأخطاء (للـ API)
     */
    public function responseErrors(): Response
    {
        return Response::json([
            'success' => false,
            'message' => 'Validation failed',
            'errors'  => \$this->errors(),
        ], 422);
    }
}

PHP;

        file_put_contents($path, $template);
        $this->success("Created request: app/Http/Requests/{$className}.php");
        return 0;
    }

    /**
     * إنشاء Job جديد
     */
    private function makeJob(): int
    {
        $name = $this->args[1] ?? '';
        if ($name === '') {
            $this->error("Job name required. Usage: php zfast make:job SendEmailJob");
            return 1;
        }

        $className = str_replace(['/', '\\'], '', $name);
        if (!str_ends_with($className, 'Job')) {
            $className .= 'Job';
        }

        $dir  = $this->basePath . '/app/Jobs';
        $path = $dir . '/' . $className . '.php';

        if (is_file($path)) {
            $this->error("Job already exists");
            return 1;
        }

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $template = <<<PHP
<?php
/**
 * {$className} - مهمة للطابور
 */

namespace App\Jobs;

use ZFast\System\Queue\Job;

class {$className} extends Job
{
    public function handle(array \$data): mixed
    {
        // منطق المهمة هنا
        // \$data يحوي البيانات الممرّرة عند الإرسال
        // يمكن إرجاع أي قيمة (تُسجّل في الـ log)

        return null;
    }
}

PHP;

        file_put_contents($path, $template);
        $this->success("Created job: app/Jobs/{$className}.php");
        return 0;
    }

    /**
     * إنشاء Custom Console Command
     */
    private function makeCommand(): int
    {
        $name = $this->args[1] ?? '';
        if ($name === '') {
            $this->error("Command name required. Usage: php zfast make:command SendEmailsCommand");
            return 1;
        }

        $className = str_replace(['/', '\\'], '', $name);
        if (!str_ends_with($className, 'Command')) {
            $className .= 'Command';
        }

        // اسم الأمر (kebab-case)
        $commandName = strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $className));

        $dir  = $this->basePath . '/app/Console/Commands';
        $path = $dir . '/' . $className . '.php';

        if (is_file($path)) {
            $this->error("Command already exists");
            return 1;
        }

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $template = <<<PHP
<?php
/**
 * {$className} - أمر مخصص
 *
 * الاستخدام: php zfast custom:{$commandName}
 */

namespace App\Console\Commands;

class {$className}
{
    /**
     * اسم الأمر
     */
    public string \$signature = 'custom:{$commandName}';

    /**
     * وصف الأمر
     */
    public string \$description = 'Description of the command';

    /**
     * تنفيذ الأمر
     *
     * @param array \$args  المعاملات
     * @return int  exit code (0 = نجاح)
     */
    public function handle(array \$args = []): int
    {
        // منطق الأمر هنا
        echo "Hello from {$className}!\\n";

        return 0;
    }
}

PHP;

        file_put_contents($path, $template);
        $this->success("Created command: app/Console/Commands/{$className}.php");
        $this->info("To register: add to config/commands.php");
        return 0;
    }

    /**
     * إنشاء Resource (لتحويل البيانات لـ API)
     */
    private function makeResource(): int
    {
        $name = $this->args[1] ?? '';
        if ($name === '') {
            $this->error("Resource name required. Usage: php zfast make:resource UserResource");
            return 1;
        }

        $className = str_replace(['/', '\\'], '', $name);
        if (!str_ends_with($className, 'Resource')) {
            $className .= 'Resource';
        }

        $dir  = $this->basePath . '/app/Http/Resources';
        $path = $dir . '/' . $className . '.php';

        if (is_file($path)) {
            $this->error("Resource already exists");
            return 1;
        }

        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $template = <<<PHP
<?php
/**
 * {$className} - تحويل البيانات لـ API
 *
 * الاستخدام:
 *   return Response::json((new {$className}(\$user))->toArray());
 *   // أو لمجموعة:
 *   return Response::json({$className}::collection(\$users));
 */

namespace App\Http\Resources;

class {$className}
{
    public function __construct(
        protected array \$data
    ) {}

    /**
     * تحويل لـ array
     */
    public function toArray(): array
    {
        return [
            'id'   => \$this->data['id'] ?? null,
            // 'name' => \$this->data['name'] ?? null,
            // 'created_at' => \$this->data['created_at'] ?? null,
        ];
    }

    /**
     * تحويل مجموعة من البيانات
     *
     * @param array \$items
     * @return array<int, array>
     */
    public static function collection(array \$items): array
    {
        return array_map(fn(\$item) => (new self(\$item))->toArray(), \$items);
    }

    /**
     * تحويل لـ JSON response
     */
    public function toResponse(): \\ZFast\\System\\Http\\Response
    {
        return \\ZFast\\System\\Http\\Response::json(\$this->toArray());
    }

    /**
     * تحويل لـ JSON string
     */
    public function __toString(): string
    {
        return json_encode(\$this->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

PHP;

        file_put_contents($path, $template);
        $this->success("Created resource: app/Http/Resources/{$className}.php");
        return 0;
    }

    /**
     * تشغيل خادم التطوير
     */
    private function serve(): int
    {
        $host = 'localhost';
        $port = $this->args[1] ?? '8000';

        if (strpos($port, ':') !== false) {
            [$host, $port] = explode(':', $port);
        }

        $this->info("Starting development server at http://{$host}:{$port}");
        $this->info("Press Ctrl+C to stop\n");

        $docRoot = $this->basePath . '/public';

        // إعداد PHP router مخصص لتسجيل الطلبات
        $routerScript = $this->basePath . '/public/index.php';
        passthru("php -S {$host}:{$port} -t {$docRoot} {$routerScript}");

        return 0;
    }

    /**
     * مسح كاش المسارات
     */
    private function routeClear(): int
    {
        $file = $this->basePath . '/storage/cache/routes.php';
        if (is_file($file)) {
            unlink($file);
            $this->success("Route cache cleared");
        } else {
            $this->info("No route cache to clear");
        }
        return 0;
    }

    /**
     * مسح كاش الإعدادات
     */
    private function configClear(): int
    {
        $file = $this->basePath . '/storage/cache/config.php';
        if (is_file($file)) {
            unlink($file);
            $this->success("Config cache cleared");
        } else {
            $this->info("No config cache to clear");
        }
        return 0;
    }

    /**
     * مسح كل الكاش
     */
    private function cacheClear(): int
    {
        $files = [
            $this->basePath . '/storage/cache/routes.php',
            $this->basePath . '/storage/cache/config.php',
            $this->basePath . '/storage/cache/classmap.php',
        ];

        $cleared = 0;
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
                $cleared++;
            }
        }

        // مسح الكاش التطبيقي
        $cacheDir = $this->basePath . '/storage/cache';
        $appCacheFiles = glob($cacheDir . '/*.cache') ?: [];
        foreach ($appCacheFiles as $file) {
            if (is_file($file)) {
                unlink($file);
                $cleared++;
            }
        }

        $this->success("Cleared {$cleared} cache file(s)");
        return 0;
    }

    /**
     * مسح مفتاح كاش محدد
     */
    private function cacheForget(): int
    {
        $key = $this->args[1] ?? '';
        if ($key === '') {
            $this->error("Cache key required. Usage: php zfast cache:forget my_key");
            return 1;
        }

        $this->initFramework();
        cache()->forget($key);
        $this->success("Forgot cache key: {$key}");
        return 0;
    }

    /**
     * توليد APP_KEY عشوائي
     */
    private function keyGenerate(): int
    {
        $key = bin2hex(random_bytes(32));

        $envFile = $this->basePath . '/.env';
        if (!is_file($envFile)) {
            $this->error(".env file not found. Creating one...");
            file_put_contents($envFile, "APP_KEY={$key}\n");
            $this->success("Created .env with new APP_KEY");
            return 0;
        }

        $content = file_get_contents($envFile);
        if ($content === false) {
            $this->error("Could not read .env file");
            return 1;
        }

        // تحديث APP_KEY إن وُجد، أو إضافته
        if (preg_match('/^APP_KEY=.*$/m', $content)) {
            $content = preg_replace('/^APP_KEY=.*$/m', "APP_KEY={$key}", $content);
        } else {
            $content .= "\nAPP_KEY={$key}\n";
        }

        file_put_contents($envFile, $content);
        $this->success("APP_KEY generated and saved to .env");
        $this->info("Key: {$key}");
        return 0;
    }

    /**
     * تشغيل queue worker
     * Usage: php zfast queue:work [queue_name] [--once]
     */
    private function queueWork(): int
    {
        $this->initFramework();
        require_once $this->basePath . '/system/Queue/Queue.php';

        $queueName = $this->args[1] ?? 'default';
        $once = in_array('--once', array_slice($this->args, 1), true);

        $queue = new \ZFast\System\Queue\Queue();

        $this->info("Queue worker started (queue: {$queueName})");
        if ($once) {
            $this->info("  Running single job...");
        } else {
            $this->info("  Press Ctrl+C to stop");
        }

        $processed = 0;
        $failed = 0;

        while (true) {
            $job = $queue->pop($queueName);

            if ($job === null) {
                if ($once) break;
                sleep(2);
                continue;
            }

            $jobClass = $job['job'];
            $this->info("  Processing: {$jobClass} (id: {$job['id']})");

            try {
                $queue->run($job);
                $queue->complete($job['queue'], $job['id']);
                $this->success("    ✓ Completed");
                $processed++;
            } catch (\Throwable $e) {
                $queue->fail($job['queue'], $job['id'], $e->getMessage());
                $this->error("    ✗ Failed: " . $e->getMessage());
                $failed++;
            }

            if ($once) break;
        }

        $this->info("\nProcessed: {$processed}, Failed: {$failed}");
        return 0;
    }

    /**
     * عرض حجم الطوابير
     */
    private function queueSize(): int
    {
        $this->initFramework();
        require_once $this->basePath . '/system/Queue/Queue.php';

        $queue = new \ZFast\System\Queue\Queue();

        printf("%-15s %s\n", 'Queue', 'Pending Jobs');
        echo str_repeat('-', 40) . "\n";

        foreach (['high', 'default', 'low'] as $name) {
            printf("%-15s %d\n", $name, $queue->size($name));
        }

        echo "\n";
        $this->info("Failed jobs: " . $queue->failedCount());

        return 0;
    }

    /**
     * عرض المهام الفاشلة
     */
    private function queueFailed(): int
    {
        $this->initFramework();
        require_once $this->basePath . '/system/Queue/Queue.php';

        $queue = new \ZFast\System\Queue\Queue();
        $failedPath = $this->basePath . '/storage/queue/failed';

        if (!is_dir($failedPath)) {
            $this->info("No failed jobs.");
            return 0;
        }

        $files = glob($failedPath . '/*.json');
        if (empty($files)) {
            $this->info("No failed jobs.");
            return 0;
        }

        printf("%-30s %-40s %s\n", 'Job ID', 'Class', 'Error');
        echo str_repeat('-', 100) . "\n";

        foreach ($files as $file) {
            $data = json_decode(file_get_contents($file), true);
            if (!is_array($data)) continue;

            printf(
                "%-30s %-40s %s\n",
                substr($data['id'], 0, 28),
                substr($data['job'], 0, 38),
                substr($data['last_error'] ?? '', 0, 30)
            );
        }

        return 0;
    }

    /**
     * إعادة محاولة مهمة فاشلة
     * Usage: php zfast queue:retry <job_id>
     */
    private function queueRetry(): int
    {
        $jobId = $this->args[1] ?? '';
        if ($jobId === '') {
            $this->error("Job ID required. Usage: php zfast queue:retry <job_id>");
            return 1;
        }

        $this->initFramework();
        require_once $this->basePath . '/system/Queue/Queue.php';

        $queue = new \ZFast\System\Queue\Queue();

        if ($queue->retry($jobId)) {
            $this->success("Job {$jobId} moved back to queue.");
        } else {
            $this->error("Failed job not found: {$jobId}");
            return 1;
        }

        return 0;
    }

    /**
     * مسح كل المهام الفاشلة
     */
    private function queueFlush(): int
    {
        $this->initFramework();
        require_once $this->basePath . '/system/Queue/Queue.php';

        $queue = new \ZFast\System\Queue\Queue();
        $count = $queue->flushFailed();

        $this->success("Flushed {$count} failed job(s).");
        return 0;
    }

    /**
     * تشغيل الاختبارات
     * Usage: php zfast test [filter]
     */
    private function runTests(): int
    {
        $this->initFramework();
        require_once $this->basePath . '/system/Console/TestRunner.php';

        $runner = new TestRunner($this->basePath);
        $filter = $this->args[1] ?? null;

        return $runner->run($filter);
    }

    /**
     * نسخ احتياطي
     * Usage: php zfast backup [db|files|all]
     */
    private function backup(): int
    {
        $type = $this->args[1] ?? 'all';

        if (!in_array($type, ['db', 'files', 'all'], true)) {
            $this->error("Invalid backup type. Use: db, files, or all");
            return 1;
        }

        $this->info("Creating {$type} backup...");

        $this->initFramework();
        require_once $this->basePath . '/system/Support/Backup.php';

        try {
            $backup = new \ZFast\System\Support\Backup();
            $result = $backup->create($type);

            $this->success("Backup created:");
            $this->info("  Timestamp: {$result['timestamp']}");

            foreach ($result['files'] as $name => $file) {
                $size = $this->formatBytes(filesize($file) ?: 0);
                $relPath = str_replace($this->basePath . '/', '', $file);
                $this->info("  {$name}: {$relPath} ({$size})");
            }

            $totalSize = $this->formatBytes($result['size']);
            $this->info("  Total size: {$totalSize}");

        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return 1;
        }

        return 0;
    }

    /**
     * عرض النسخ الاحتياطية
     */
    private function backupList(): int
    {
        $this->initFramework();
        require_once $this->basePath . '/system/Support/Backup.php';

        $backup = new \ZFast\System\Support\Backup();
        $list = $backup->list();

        if (empty($list)) {
            $this->info("No backups found.");
            return 0;
        }

        printf("%-45s %-10s %-25s %s\n", 'Filename', 'Size', 'Date', 'Type');
        echo str_repeat('-', 100) . "\n";

        foreach ($list as $item) {
            printf(
                "%-45s %-10s %-25s %s\n",
                $item['name'],
                $this->formatBytes($item['size']),
                $item['date'],
                $item['type']
            );
        }

        $totalSize = $this->formatBytes($backup->totalSize());
        $this->info("\nTotal backups size: {$totalSize}");

        return 0;
    }

    /**
     * استعادة نسخة احتياطية
     * Usage: php zfast backup:restore <filename>
     */
    private function backupRestore(): int
    {
        $filename = $this->args[1] ?? '';
        if ($filename === '') {
            $this->error("Filename required. Usage: php zfast backup:restore db_2024-01-01_120000.sql.gz");
            return 1;
        }

        $this->warning("This will OVERWRITE current data. Continue? (y/N) ");
        $confirm = strtolower(trim(fgets(STDIN) ?: ''));
        if ($confirm !== 'y') {
            $this->info("Aborted.");
            return 0;
        }

        $this->initDatabase();
        require_once $this->basePath . '/system/Support/Backup.php';

        try {
            $backup = new \ZFast\System\Support\Backup();
            $file = $this->basePath . '/storage/backups/' . basename($filename);

            $count = $backup->restoreDatabase($file);
            $this->success("Restored {$count} queries from backup.");
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return 1;
        }

        return 0;
    }

    /**
     * تنفيذ المهام المجدولة
     */
    private function scheduleRun(): int
    {
        $this->initFramework();
        require_once $this->basePath . '/system/Console/Scheduler.php';

        $scheduler = new Scheduler();

        // تحميل schedule.php إن وُجد
        $scheduleFile = $this->basePath . '/config/schedule.php';
        if (is_file($scheduleFile)) {
            require $scheduleFile;
        }

        $results = $scheduler->dispatch();

        if (empty($results)) {
            $this->info("No scheduled tasks due.");
            return 0;
        }

        $this->info("Executed " . count($results) . " task(s):\n");

        foreach ($results as $result) {
            $task = $result['task'] ?: '(unnamed)';
            $status = $result['status'];

            if ($status === 'success') {
                $this->success("  ✓ {$task} ({$result['duration']})");
            } elseif ($status === 'skipped') {
                $this->info("  ⏭ {$task} (skipped: {$result['reason']})");
            } else {
                $this->error("  ✗ {$task}: {$result['error']}");
            }
        }

        return 0;
    }

    /**
     * عرض المهام المجدولة
     */
    private function scheduleList(): int
    {
        $this->initFramework();
        require_once $this->basePath . '/system/Console/Scheduler.php';

        $scheduler = new Scheduler();

        $scheduleFile = $this->basePath . '/config/schedule.php';
        if (is_file($scheduleFile)) {
            require $scheduleFile;
        }

        $tasks = $scheduler->getTasks();

        if (empty($tasks)) {
            $this->info("No scheduled tasks defined.");
            $this->info("Create config/schedule.php to define tasks.");
            return 0;
        }

        printf("%-30s %-20s %s\n", 'Description', 'Frequency', 'Overlapping');
        echo str_repeat('-', 70) . "\n";

        foreach ($tasks as $task) {
            $desc = $task->description ?: '(unnamed)';
            $freq = $task->everySeconds ? "{$task->everySeconds}s" : ($task->expression ?: 'manual');
            $overlap = $task->shouldNotOverlap ? 'YES' : 'NO';

            printf("%-30s %-20s %s\n", $desc, $freq, $overlap);
        }

        return 0;
    }

    /**
     * تفعيل وضع الصيانة
     */
    private function maintenanceOn(): int
    {
        $this->initFramework();
        require_once $this->basePath . '/system/Http/MaintenanceMode.php';

        $maintenance = new \ZFast\System\Http\MaintenanceMode();

        if ($maintenance->isMaintenanceMode()) {
            $this->info("Maintenance mode is already ON.");
            return 0;
        }

        if ($maintenance->enable()) {
            $this->success("Maintenance mode activated.");
            $this->info("Visitors will see the maintenance page.");
        } else {
            $this->error("Failed to activate maintenance mode.");
            return 1;
        }

        return 0;
    }

    /**
     * تعطيل وضع الصيانة
     */
    private function maintenanceOff(): int
    {
        $this->initFramework();
        require_once $this->basePath . '/system/Http/MaintenanceMode.php';

        $maintenance = new \ZFast\System\Http\MaintenanceMode();

        if (!$maintenance->isMaintenanceMode()) {
            $this->info("Maintenance mode is already OFF.");
            return 0;
        }

        if ($maintenance->disable()) {
            $this->success("Maintenance mode deactivated. Site is live.");
        } else {
            $this->error("Failed to deactivate maintenance mode.");
            return 1;
        }

        return 0;
    }

    /**
     * عرض ملفات السجلات
     */
    private function logs(): int
    {
        $this->initFramework();
        require_once $this->basePath . '/system/Support/LogViewer.php';

        $viewer = new \ZFast\System\Support\LogViewer();
        $files = $viewer->files();

        if (empty($files)) {
            $this->info("No log files found.");
            return 0;
        }

        printf("%-40s %-12s %-25s %s\n", 'Filename', 'Size', 'Modified', 'Lines');
        echo str_repeat('-', 90) . "\n";

        foreach ($files as $file) {
            printf(
                "%-40s %-12s %-25s %d\n",
                $file['name'],
                $this->formatBytes($file['size']),
                $file['modified'],
                $file['lines']
            );
        }

        return 0;
    }

    /**
     * عرض آخر N سطر من سجل
     * Usage: php zfast logs:tail [filename] [lines]
     */
    private function logsTail(): int
    {
        $filename = $this->args[1] ?? '';
        $lines = (int)($this->args[2] ?? 20);

        if ($filename === '') {
            $this->initFramework();
            require_once $this->basePath . '/system/Support/LogViewer.php';
            $viewer = new \ZFast\System\Support\LogViewer();
            $files = $viewer->files();
            if (empty($files)) {
                $this->error("No log files found.");
                return 1;
            }
            $filename = $files[0]['name'];
        }

        $this->initFramework();
        require_once $this->basePath . '/system/Support/LogViewer.php';

        $viewer = new \ZFast\System\Support\LogViewer();
        $entries = $viewer->tail($filename, $lines);

        if (empty($entries)) {
            $this->info("Log file is empty or not found: {$filename}");
            return 0;
        }

        $this->info("Last {$lines} entries from {$filename}:\n");

        // عرض بالعكس (الأحدث أولاً)
        foreach ($entries as $entry) {
            // تلوين حسب المستوى
            $colored = $entry;
            if (stripos($entry, '.ERROR:') !== false || stripos($entry, '.CRITICAL:') !== false) {
                $colored = "\033[31m{$entry}\033[0m"; // أحمر
            } elseif (stripos($entry, '.WARNING:') !== false) {
                $colored = "\033[33m{$entry}\033[0m"; // أصفر
            } elseif (stripos($entry, '.INFO:') !== false) {
                $colored = "\033[32m{$entry}\033[0m"; // أخضر
            }
            echo $colored . "\n";
        }

        return 0;
    }

    /**
     * مسح كل السجلات
     * Usage: php zfast logs:clear [filename]
     */
    private function logsClear(): int
    {
        $filename = $this->args[1] ?? '';

        $this->initFramework();
        require_once $this->basePath . '/system/Support/LogViewer.php';
        $viewer = new \ZFast\System\Support\LogViewer();

        if ($filename) {
            if ($viewer->clear($filename)) {
                $this->success("Cleared log file: {$filename}");
            } else {
                $this->error("Failed to clear: {$filename}");
                return 1;
            }
        } else {
            // مسح كل الملفات
            $files = $viewer->files();
            $count = 0;
            foreach ($files as $file) {
                if ($viewer->clear($file['name'])) {
                    $count++;
                }
            }
            $this->success("Cleared {$count} log file(s).");
        }

        return 0;
    }

    /**
     * عرض المسارات
     *
     * خيارات:
     *   php zfast routes               - عرض كل المسارات
     *   php zfast routes --method=GET  - تصفية حسب method
     *   php zfast routes --name=user   - تصفية حسب name
     *   php zfast routes --path=admin  - تصفية حسب URI
     *   php zfast routes --verbose     - عرض الـ middleware والـ wheres
     */
    private function listRoutes(): int
    {
        $cacheFile = $this->basePath . '/storage/cache/routes.php';
        $verbose   = in_array('--verbose', $this->args, true) || in_array('-v', $this->args, true);

        // فلاتر
        $methodFilter = null;
        $nameFilter   = null;
        $pathFilter   = null;
        foreach ($this->args as $arg) {
            if (str_starts_with($arg, '--method=')) {
                $methodFilter = strtoupper(substr($arg, 9));
            } elseif (str_starts_with($arg, '--name=')) {
                $nameFilter = substr($arg, 7);
            } elseif (str_starts_with($arg, '--path=')) {
                $pathFilter = substr($arg, 7);
            }
        }

        $routes = [];
        $source = '';

        if (is_file($cacheFile)) {
            $data = require $cacheFile;
            if (is_array($data) && isset($data['routes'])) {
                $routes = $data['routes'];
                $source = 'compiled';
            }
        }

        if (empty($routes)) {
            $this->warning("Routes cache not found. Loading from source...");
            $this->initFramework();

            try {
                $router = \ZFast\System\Core\Application::getInstance()->make(\ZFast\System\Routing\Router::class);
            } catch (\Throwable $e) {
                $this->error("Could not load router: " . $e->getMessage());
                return 1;
            }

            $source = 'source';
            foreach ($router->getRoutes() as $route) {
                $handler = $route->handler;
                $handlerRepr = null;

                if ($handler instanceof \Closure) {
                    $ref = new \ReflectionFunction($handler);
                    $handlerRepr = [
                        'type' => 'closure',
                        'file' => $ref->getFileName(),
                        'line' => $ref->getStartLine(),
                    ];
                } elseif (is_array($handler) && count($handler) === 2) {
                    $handlerRepr = [
                        'type'   => 'controller',
                        'class'  => $handler[0],
                        'method' => $handler[1],
                    ];
                } elseif ($handler === null && $route->isRedirect) {
                    $handlerRepr = [
                        'type' => 'redirect',
                        'target' => $route->redirectTarget,
                        'status' => $route->redirectStatus,
                    ];
                }

                if ($handlerRepr === null) continue;

                $routes[] = [
                    'methods'    => $route->methods,
                    'uri'        => $route->uri,
                    'handler'    => $handlerRepr,
                    'name'       => $route->name,
                    'middleware' => $route->middleware,
                    'wheres'     => $route->wheres,
                    'defaults'   => $route->defaults,
                    'domain'     => $route->domain,
                    'schemes'    => $route->schemes,
                    'isRedirect' => $route->isRedirect,
                    'isFallback' => $route->isFallback,
                ];
            }
        }

        if (empty($routes)) {
            $this->info("No routes defined.");
            return 0;
        }

        // تطبيق الفلاتر
        $filtered = [];
        foreach ($routes as $route) {
            // فلتر method
            if ($methodFilter !== null) {
                $methods = $route['methods'] ?? (isset($route['method']) ? explode('|', $route['method']) : []);
                if (!in_array($methodFilter, $methods, true)) continue;
            }

            // فلتر name
            if ($nameFilter !== null) {
                $name = $route['name'] ?? '';
                if (!str_contains($name, $nameFilter)) continue;
            }

            // فلتر path
            if ($pathFilter !== null) {
                $uri = $route['uri'] ?? '';
                if (!str_contains($uri, $pathFilter)) continue;
            }

            $filtered[] = $route;
        }

        if (empty($filtered)) {
            $this->info("No routes match the given filters.");
            return 0;
        }

        // عرض
        $this->info("Routes source: {$source}");
        $this->info("Total: " . count($routes) . ", Filtered: " . count($filtered));
        echo str_repeat('-', 120) . "\n";

        printf("%-12s %-40s %-45s %s\n", 'Method', 'URI', 'Handler', 'Name');
        echo str_repeat('-', 120) . "\n";

        foreach ($filtered as $route) {
            $methods = $route['methods'] ?? (isset($route['method']) ? explode('|', $route['method']) : []);
            $methodStr = implode('|', $methods);

            // اختصار إذا كان طويل
            if (strlen($methodStr) > 12) {
                $methodStr = substr($methodStr, 0, 10) . '..';
            }

            $handler = $route['handler'] ?? [];
            $handlerStr = match ($handler['type'] ?? '') {
                'controller' => ($handler['class'] ?? '') . '::' . ($handler['method'] ?? ''),
                'closure'    => 'Closure@' . basename($handler['file'] ?? '') . ':' . ($handler['line'] ?? 0),
                'redirect'   => 'Redirect → ' . ($handler['target'] ?? '') . ' [' . ($handler['status'] ?? 302) . ']',
                default      => '(none)',
            };

            // اختصار إذا كان طويل
            if (strlen($handlerStr) > 45) {
                $handlerStr = substr($handlerStr, 0, 43) . '..';
            }

            $name = $route['name'] ?? '';
            $fallbackMark = !empty($route['isFallback']) ? ' [fallback]' : '';

            printf(
                "%-12s %-40s %-45s %s%s\n",
                $methodStr,
                $route['uri'] ?? '',
                $handlerStr,
                $name,
                $fallbackMark
            );

            // في verbose mode، نعرض تفاصيل إضافية
            if ($verbose) {
                $middleware = $route['middleware'] ?? [];
                if (!empty($middleware)) {
                    echo "             ↳ Middleware: " . implode(', ', $middleware) . "\n";
                }

                $wheres = $route['wheres'] ?? [];
                if (!empty($wheres)) {
                    $whereStr = [];
                    foreach ($wheres as $k => $v) {
                        $whereStr[] = "{$k}={$v}";
                    }
                    echo "             ↳ Where: " . implode(', ', $whereStr) . "\n";
                }

                $defaults = $route['defaults'] ?? [];
                if (!empty($defaults)) {
                    $defStr = [];
                    foreach ($defaults as $k => $v) {
                        $defStr[] = "{$k}=" . (is_scalar($v) ? $v : '[' . gettype($v) . ']');
                    }
                    echo "             ↳ Defaults: " . implode(', ', $defStr) . "\n";
                }

                if (!empty($route['domain'])) {
                    echo "             ↳ Domain: " . $route['domain'] . "\n";
                }
            }
        }

        echo str_repeat('-', 120) . "\n";
        echo "Total: " . count($filtered) . " route(s)\n";

        return 0;
    }

    /**
     * طباعة معلومات النظام
     */
    private function printSystemInfo(): int
    {
        $this->printInfo();
        return 0;
    }

    private function help(): int
    {
        echo "Available commands:\n\n";

        $groups = [
            'Build & Cache' => [
                'build'             => 'Compile framework for production',
                'build:dev'         => 'Switch back to development mode',
                'build:status'      => 'Show cache status',
                'cache:clear'       => 'Clear all caches (routes, config, classmap, app)',
                'cache:forget <key>'=> 'Forget a specific cache key',
                'route:clear'       => 'Clear route cache only',
                'config:clear'      => 'Clear config cache only',
            ],
            'Database' => [
                'migrate'           => 'Run pending migrations',
                'migrate:rollback'  => 'Roll back last batch',
                'migrate:reset'     => 'Reset all migrations (with confirmation)',
                'migrate:status'    => 'Show migration status',
                'seed'              => 'Run all seeders (or: seed SeederName)',
            ],
            'Generators' => [
                'make:migration'    => 'Create new migration',
                'make:controller'   => 'Create new controller',
                'make:model'        => 'Create new model',
                'make:seeder'       => 'Create new seeder',
                'make:middleware'   => 'Create new middleware',
                'make:request'      => 'Create new FormRequest (validation)',
                'make:job'          => 'Create new Queue job',
                'make:command'      => 'Create new console command',
                'make:resource'     => 'Create new API resource',
            ],
            'Security' => [
                'key:generate'      => 'Generate new APP_KEY and save to .env',
            ],
            'Backup' => [
                'backup [type]'     => 'Create backup (db|files|all)',
                'backup:list'       => 'List all backups',
                'backup:restore <f>'=> 'Restore database from backup',
            ],
            'Schedule' => [
                'schedule:run'      => 'Run scheduled tasks',
                'schedule:list'     => 'List scheduled tasks',
            ],
            'Maintenance' => [
                'maintenance:on'    => 'Activate maintenance mode',
                'maintenance:off'   => 'Deactivate maintenance mode',
            ],
            'Logs' => [
                'logs'              => 'List all log files',
                'logs:tail [f] [n]' => 'Show last N lines from log file',
                'logs:clear [f]'    => 'Clear log file(s)',
            ],
            'Queue' => [
                'queue:work [q]'    => 'Process queue jobs (use --once for single)',
                'queue:size'        => 'Show queue sizes',
                'queue:failed'      => 'List failed jobs',
                'queue:retry <id>'  => 'Retry a failed job',
                'queue:flush'       => 'Flush all failed jobs',
            ],
            'Testing' => [
                'test [filter]'     => 'Run test suite',
            ],
            'Other' => [
                'serve [host:port]' => 'Start development server (default: localhost:8000)',
                'routes'            => 'List all routes (use --method, --name, --path, --verbose)',
                'info'              => 'Show framework info',
                'help'              => 'Show this help message',
            ],
        ];

        foreach ($groups as $groupName => $commands) {
            echo "  {$groupName}:\n";
            foreach ($commands as $cmd => $desc) {
                printf("    %-22s %s\n", $cmd, $desc);
            }
            echo "\n";
        }

        echo "Examples:\n";
        echo "  php zfast make:controller UserController\n";
        echo "  php zfast make:model Post --fillable=title,content,slug\n";
        echo "  php zfast make:request StorePostRequest\n";
        echo "  php zfast make:job SendEmailJob\n";
        echo "  php zfast routes --method=GET --verbose\n";
        echo "  php zfast serve 8080\n";
        echo "  php zfast key:generate\n";
        echo "\n";

        return 0;
    }

    private function unknownCommand(string $command): int
    {
        $this->error("Unknown command: {$command}");
        $this->help();
        return 1;
    }

    // ============================================================
    //  Helpers
    // ============================================================

    private function initDatabase(): void
    {
        $this->initFramework();

        $dbConfig = [
            'host'      => getenv('DB_HOST') ?: 'localhost',
            'port'      => (int)(getenv('DB_PORT') ?: 3306),
            'database'  => getenv('DB_NAME') ?: '',
            'username'  => getenv('DB_USER') ?: '',
            'password'  => getenv('DB_PASS') ?: '',
            'charset'   => 'utf8mb4',
        ];
        Connection::configure($dbConfig);
    }

    private function initFramework(): void
    {
        require_once $this->basePath . '/app/bootstrap.php';
        new \ZFast\System\Core\Application($this->basePath);
    }

    private function printHeader(): void
    {
        echo "\n";
        echo "========================================\n";
        echo "  ZFast Framework Console v1.0.0\n";
        echo "========================================\n\n";
    }

    private function printInfo(): void
    {
        $this->printHeader();

        echo "Framework Information:\n";
        echo str_repeat('-', 50) . "\n";
        echo "Version:        1.0.0\n";
        echo "PHP Version:    " . PHP_VERSION . "\n";
        echo "Server API:     " . php_sapi_name() . "\n";
        echo "Base Path:      {$this->basePath}\n";
        echo "Cache Compiled: " . (is_file($this->basePath . '/storage/cache/routes.php') ? 'YES' : 'NO') . "\n";
        echo "\nExtensions:\n";
        echo "  PDO MySQL:    " . (extension_loaded('pdo_mysql') ? 'YES' : 'NO') . "\n";
        echo "  OPcache:      " . (extension_loaded('opcache') ? 'YES' : 'NO') . "\n";
        echo "  MBString:     " . (extension_loaded('mbstring') ? 'YES' : 'NO') . "\n";
        echo "  OpenSSL:      " . (extension_loaded('openssl') ? 'YES' : 'NO') . "\n";
        echo "  GD:           " . (extension_loaded('gd') ? 'YES' : 'NO') . "\n";
        echo "\nMemory Limit:   " . ini_get('memory_limit') . "\n";
        echo "Max Exec Time:  " . ini_get('max_execution_time') . "s\n";
    }

    private function info(string $msg): void
    {
        echo $msg . "\n";
    }

    private function success(string $msg): void
    {
        echo "\033[32m✓ {$msg}\033[0m\n";
    }

    private function warning(string $msg): void
    {
        echo "\033[33m⚠ {$msg}\033[0m";
    }

    private function error(string $msg): void
    {
        echo "\033[31m✗ {$msg}\033[0m\n";
    }

    /**
     * تنسيق حجم البايتات
     */
    private function formatBytes(int $bytes, int $precision = 2): string
    {
        if ($bytes <= 0) return '0 B';
        $units = ['B', 'KB', 'MB', 'GB'];
        $pow   = floor(log($bytes, 1024));
        $pow   = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
