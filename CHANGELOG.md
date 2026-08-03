# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-08-01

### 🔥 Major Framework Overhaul (Routing + Database + Security + Support)

#### Added - JWT Authentication
- **Jwt class** (`system/Auth/Jwt.php`) - JSON Web Tokens without external dependencies
  - `Jwt::encode(claims, ttl)` - Generate JWT tokens (HS256)
  - `Jwt::decode(token)` - Decode and verify tokens
  - `Jwt::verify(token)` - Verify token validity
  - `Jwt::refresh(token, ttl)` - Refresh an existing token
  - `Jwt::claim(token, key)` - Get specific claim from token
  - `Jwt::isExpired(token)` - Check if token is expired
  - `Jwt::timeToExpire(token)` - Get seconds until expiration
  - `Jwt::fromAuthorizationHeader()` - Extract from Bearer header
  - `Jwt::fromQuery()` - Extract from ?token=...
  - `Jwt::extract()` - Auto-extract from any source
  - Standard claims: `iss`, `iat`, `exp`, `nbf`, `jti`
- **JwtAuthMiddleware** (`system/Http/JwtAuthMiddleware.php`)
  - Protects routes with JWT authentication
  - Returns JSON 401 for missing/invalid tokens
  - Stores payload in session for controller access

#### Added - Middleware Aliases
- **MiddlewareAliasRegistry** (`system/Http/MiddlewareAliasRegistry.php`)
  - Use short names in routes: `->middleware('auth')` instead of `->middleware(AuthMiddleware::class)`
  - Supports parameters: `'throttle:60,1'`
  - Default aliases: `auth`, `jwt.auth`, `csrf`, `cors`, `maintenance`, `throttle`
  - `register(name, middleware)` - Register a single alias
  - `registerMany(aliases)` - Register multiple aliases
  - `resolve(name)` - Resolve alias to middleware class/instance
  - `has(name)` - Check if alias exists

#### Added - Model Relationships
- **HasOne** - One-to-one relationship
- **HasMany** - One-to-many relationship
- **BelongsTo** - Inverse relationship (Post belongs to User)
- **BelongsToMany** - Many-to-many via pivot table
- **load(relation)** - Lazy load a relationship
- **loadMany(relations)** - Load multiple relationships
- **getRelation(name)** - Get a loaded relation
- **toArrayWithRelations(relations)** - Convert to array with relations

#### Added - Response Methods
- `Response::download(file, name, headers)` - File download response
- `Response::inline(file, headers)` - Inline file display
- `Response::stream(callback, status, headers)` - Streaming response (SSE, large files)
- `Response::csv(data, filename)` - CSV export response
- `Response::xml(xml, status, headers)` - XML response
- `Response::view(template, data, status)` - View response
- `Response::noContent()` - 204 No Content response

#### Added - Collection Methods (25+ new)
- `each(callback)` - Iterate without modifying
- `reduce(callback, initial)` - Reduce to single value
- `chunk(size)` - Split into chunks
- `merge(items)` - Merge with another collection/array
- `intersect(items)` - Intersection
- `diff(items)` - Difference
- `unique()` - Remove duplicates
- `take(limit)` - Take first/last N items
- `skip(offset)` - Skip first N items
- `forPage(page, perPage)` - Pagination
- `sum(key)` / `avg(key)` / `min(key)` / `max(key)` - Aggregates
- `contains(value, callback)` - Check existence
- `first(callback, default)` / `last(callback, default)` - First/last match
- `pluck(value, key)` - Extract values (with optional keying)
- `groupBy(key)` - Group by key
- `sort(callback)` / `sortBy(key)` / `sortByDesc(key)` - Sorting
- `implode(glue)` - Join to string
- `isEmpty()` / `isNotEmpty()` - Check emptiness
- `values()` - Re-index keys
- `keys()` - Get keys only
- `toJson(options)` - Convert to JSON
- `dump()` - Debug dump

#### Added - Console Commands (8 new)
- `make:request` - Create FormRequest class (with validation rules)
- `make:job` - Create Queue job class
- `make:command` - Create custom console command
- `make:resource` - Create API resource class
- `cache:clear` - Clear all caches (routes, config, classmap, app)
- `cache:forget <key>` - Forget specific cache key
- `route:clear` - Clear route cache only
- `config:clear` - Clear config cache only
- `key:generate` - Generate new APP_KEY and save to .env

#### Added - FormRequest Pattern
- FormRequest classes encapsulate validation logic
- `rules()` method defines validation rules
- `messages()` method defines custom error messages
- `validate()` method runs validation
- `passes()` / `fails()` - Check validation status
- `errors()` - Get all errors
- `firstError()` - Get first error
- `validated()` - Get validated data
- `responseErrors()` - JSON response for API errors (422)

#### Added - API Resource Pattern
- Resource classes transform data for API responses
- `toArray()` method defines the transformation
- `collection(items)` static method for collections
- `toResponse()` - Convert to JSON Response
- `__toString()` - JSON string conversion

#### Changed - Api Controller
- Now uses JWT class for authentication (was custom implementation)
- Added `register()` endpoint - user registration with JWT
- Added `logout()` endpoint - logout (with blacklist note)
- `/me` endpoint now reads from session (set by JwtAuthMiddleware)
- Routes reorganized: public auth endpoints + JWT-protected endpoints

#### Changed - Routes
- API routes now use nested groups with `jwt.auth` middleware
- Auth endpoints (login, register) are public
- User endpoints (me, logout, posts CRUD) are JWT-protected



#### Fixed - Routing Critical Bugs
- **Router::addRoute()** — Fixed "Undefined variable `$mw`" notice when no group is active
- **Router::matchRuntime()** — Fixed critical bug where Closures executed BEFORE middleware (security issue)
- **Router::matchRuntime()** — Fixed inconsistency: `defaults()` are now applied (was only applied in production)
- **RouteCompiler::compileUri()** — Fixed regex escaping bug where `/` inside user patterns was incorrectly escaped
- **RouteCompiler::compileUri()** — Fixed optional parameter matching: `/posts/{page?}` now correctly matches both `/posts` and `/posts/5`
- **RouteCompiler::compileUri()** — Added support for inline patterns with `{N}` quantifiers (e.g., `{code:[A-Z]{3}}`)
- **Router::route()** — Fixed `preg_replace` backreference vulnerability when generating URLs with special characters
- **Router::getNamedRoutes()** — Fixed bug where named routes weren't registered (because `->name()` is called after `addRoute()`)

#### Fixed - Database Layer
- **QueryBuilder** — Added identifier quoting (backticks) for table/column names to prevent SQL injection in identifiers
- **QueryBuilder::where()** — Added operator validation (whitelist of allowed operators)
- **QueryBuilder::join()** — Added JOIN type validation (INNER, LEFT, RIGHT, FULL, CROSS only)
- **QueryBuilder::insert()** — Now properly quotes column names
- **QueryBuilder::update()** — Fixed: now properly merges WHERE bindings (was duplicate)
- **QueryBuilder::delete()** — Fixed: now uses WHERE bindings correctly
- **QueryBuilder::count()** — Refactored as `aggregate()` (supports COUNT, SUM, AVG, MIN, MAX)
- **QueryBuilder::raw()** — Now properly binds values with correct types (was using default `execute()`)
- **Model** — Completely rewritten as ActiveRecord pattern (was static-only)
- **Model** — Added instance methods: `save()`, `delete()`, `update()`, `refresh()`, `fill()`, `toArray()`, `toJson()`
- **Model** — Added Soft Deletes support (`withTrashed()`, `onlyTrashed()`, `restore()`, `forceDelete()`)
- **Model** — Added Casts (auto type conversion: int, float, bool, array, json, datetime)
- **Model** — Added Accessors/Mutators (`getFooAttribute()`, `setFooAttribute()`)
- **Model** — Added timestamps auto-management (created_at, updated_at)
- **Model** — Added `find()`, `findOrFail()`, `findBy()`, `first()`, `count()` static methods
- **Model** — Magic `__get`, `__set`, `__isset`, `__toString` for attribute access

#### Fixed - Validation
- **Validator** — Added `/u` flag to regex validation (UTF-8 support)
- **Validator** — Added 15+ new rules: `boolean`, `array`, `phone`, `username`, `strong_password`, `date_format`, `before`, `after`, `different`, `same`, `gt`, `lt`, `gte`, `lte`, `required_if`
- **Validator** — Added aliases: `integer` (= `int`), `bool` (= `boolean`)
- **Validator** — Added custom placeholders for new rules (`:value`, `:other`, `:date`, `:format`)
- **Validator::checkStrongPassword()** — Validates 8+ chars, uppercase, lowercase, digit, special char
- **Validator::checkRequiredIf()** — Conditional required rule

#### Fixed - Security
- **Sanitizer::int()** — Fixed nullable parameter type (was `int $min = null`, now `?int $min = null`)
- **Sanitizer::float()** — Same fix
- **SecurityHeaders** — Added Cross-Origin-Opener-Policy (COOP)
- **SecurityHeaders** — Added Cross-Origin-Resource-Policy (CORP)
- **SecurityHeaders** — Added HSTS preload directive
- **SecurityHeaders** — Enhanced CSP with `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`
- **SecurityHeaders** — Expanded Permissions-Policy (payment, usb, magnetometer, gyroscope, etc.)
- **SecurityHeaders::applyWithNonce()** — New method for CSP with nonces
- **SecurityHeaders::generateNonce()** — Generate random nonces for CSP
- **SecurityHeaders::noCache()** — Disable caching completely (for sensitive pages)
- **SecurityHeaders::cacheFor()** — Set cache duration for static assets
- **Cookie::setSigned()** — Now uses APP_KEY from .env (was using hardcoded default)
- **Cookie::getSigningKey()** — New helper that reads from .env with safe fallback
- **Cookie::getSigned()** — Now uses `getSigningKey()` (consistent with `setSigned()`)

#### Fixed - Queue
- **Job** — Added missing `namespace ZFast\System\Queue;` (was global namespace - critical bug!)
- **Job** — Added `getMaxAttempts()`, `setMaxAttempts()`, `setRetryAfter()`, `getQueue()`, `onQueue()`, `getDelay()`, `delay()`
- **Job** — Added `getData()`, `setData()` methods
- **Job** — Added lifecycle hooks: `beforeHandle()`, `afterHandle()`, `onFailure()`
- **Job::dispatch()** — Send job to queue with configured queue name and delay
- **Job::push()** — Static helper for dispatching

#### Fixed - Jobs (App)
- **SendEmailJob** — Added missing `namespace App\Jobs;` and `use ZFast\System\Queue\Job;`
- **CleanupJob** — Added missing `namespace App\Jobs;` and proper imports
- **CleanupJob** — Fixed Logger usage (was calling non-existent `Logger::getInstance()`)

#### Fixed - HttpClient
- **HttpClient::streamRequest()** — Fixed operator precedence bug in `error_get_last()` (same bug as Request::url())
- **HttpClient::curlRequest()** — Now properly captures response headers (was passing request headers as response)
- **HttpClient** — Added `RuntimeException` instead of generic `Exception`
- **HttpClientResponse** — Now properly stores response headers (was storing request headers)
- **HttpClientResponse::header()** — Case-insensitive header lookup
- **HttpClientResponse::jsonGet()** — Added dot notation support for nested keys
- **HttpClientResponse** — Added `redirect()`, `clientError()`, `serverError()`, `status()`, `statusIn()`
- **HttpClientResponse** — Added `isJson()`, `isHtml()`, `contentType()`
- **HttpClientResponse** — Added `throw()`, `onSuccess()`, `onFailure()` fluent methods

#### Fixed - Notification
- **Notification** — Added missing `use ZFast\System\Database\Connection;` import (was causing fatal error)

#### Fixed - ApiDoc
- **ApiDoc** — Added missing `namespace ZFast\System\Support;` (was in global namespace - critical bug!)

#### Fixed - Flash
- **Flash::render()** — Fixed unused variable `$this_e` (was assigning but not using properly)
- **Flash::render()** — Now properly escapes both type and message with `ENT_QUOTES`

#### Fixed - Schema
- **database/schema.sql** — Added missing `migrations` table (was only created by Migration class at runtime)
- **database/schema.sql** — Added `remember_token`, `last_login`, `permissions` columns to users table
- **database/schema.sql** — Added `excerpt` column to posts table
- **database/schema.sql** — Added `editor` to users role ENUM
- **database/schema.sql** — Added index on `users.remember_token`
- **database/schema.sql** — Now records all migrations as executed (prevents re-running)
- **migration 000005** — Added `permissions` column and `remember_token` index

#### Fixed - .env.example
- **.env.example** — Expanded from 24 to 100+ lines with comprehensive settings
- Added: `APP_TIMEZONE`, `APP_LOCALE`, `APP_URL`
- Added: `SESSION_NAME`, `SESSION_LIFETIME`, `SESSION_SAMESITE`
- Added: `TRUSTED_PROXIES`, `MAINTENANCE_BYPASS_TOKEN`
- Added: `API_RATE_LIMIT`, `WEBHOOK_SECRET`
- Added: `CACHE_DEFAULT_TTL`, `UPLOAD_MAX_SIZE`
- Added: `QUEUE_MAX_ATTEMPTS`, `LOG_LEVEL`, `LOG_MAX_SIZE`
- Added: `DISPLAY_ERRORS`, `MEMORY_LIMIT`, `MAX_EXECUTION_TIME`
- Added comprehensive section comments in Arabic

#### Fixed - .htaccess (root)
- **.htaccess** — Added protection for `.env` file (was accessible directly!)
- **.htaccess** — Added protection for `.git`, `.htaccess` itself (hidden files)
- **.htaccess** — Added protection for `database/`, `tests/`, `vendor/` directories
- **.htaccess** — Added `Options -ExecCGI -Includes` for additional security
- **.htaccess** — Added basic security headers (X-Content-Type-Options, X-Frame-Options, etc.)
- **.htaccess** — Added `ServerSignature Off`
- **.htaccess** — Improved redirect for protected directories (301 to / instead of /public/)

#### Added - HttpClient New Features
- **`postJson()`** / **`putJson()`** — Explicit JSON request helpers
- **`head()`** / **`options()`** — HEAD and OPTIONS methods
- **`withCookies(cookieFile)`** — File-based cookie persistence
- **`retry(times, delayMs)`** — Automatic retry on failure
- **`maxRedirects(n)`** — Configure max redirects
- **`withoutSslVerification()`** — Disable SSL verification
- **Bearer token type customization** — `withToken(token, type)`

#### Added - Routing New Features
- **HEAD method** — Auto-added when registering GET routes (per HTTP spec)
- **OPTIONS method** — Native support with automatic `Allow` header
- **`$router->match()`** — Register a route for multiple specific methods
- **`$router->redirect()`** — Register a redirect route (302 by default)
- **`$router->permanentRedirect()`** — Register a permanent redirect (301)
- **`$router->fallback()`** — Register a fallback route (404 handler, only matched when no other route matches)
- **`$router->resource()`** — RESTful resource routing (auto-generates index/create/store/show/edit/update/destroy)
- **Method Override** — `POST + _method=PUT` (form) or `X-HTTP-Method-Override` header (REST clients)
- **Route::where()** — Apply regex constraints on parameters (also available at group level)
- **Route::defaults()** — Now merges with existing defaults (was overwriting)
- **Route::domain()** — Domain-based routing with `{sub}.example.com` pattern support (multi-tenant)
- **Route::scheme() / secure()** — Force HTTPS for specific routes
- **Route Groups** — Now support `namespace`, `domain`, `where` (in addition to `prefix`, `middleware`)
- **Nested Groups** — Properly merge prefixes, middleware, wheres, namespaces, domains
- **Middleware Pipeline** — New `next` callable pattern (Laravel-style) with backward compatibility for legacy `handle(Request, Container)`
- **DI Container** — Controllers resolved through Container (supports constructor dependency injection)

#### Added - QueryBuilder New Features
- **`distinct()`** — SELECT DISTINCT
- **`whereNotIn()`**, **`whereNotLike()`**, **`whereBetween()`**, **`whereNotBetween()`**
- **`whereDate()`** — Compare dates only
- **`whereColumn()`** — Compare two columns
- **`whereGroup()`** / **`orWhereGroup()`** — Grouped WHERE clauses (parentheses)
- **`orWhereRaw()`** — OR raw WHERE
- **`rightJoin()`**, **`crossJoin()`**
- **`orderByRaw()`**, **`groupByRaw()`**, **`havingRaw()`**
- **`reorder()`** — Clear ORDER BY clauses
- **`pluck()`** — Get array of values from one column
- **`sum()`**, **`avg()`**, **`min()`**, **`max()`** — Aggregate functions
- **`doesntExist()`** — Negation of `exists()`
- **`increment()`** / **`decrement()`** — Atomic counter updates (with optional extra fields)
- **`insertOrIgnore()`** — INSERT IGNORE for duplicate handling
- **`truncate()`** — Empty table quickly
- **`lockForUpdate()`** / **`sharedLock()`** — Row-level locking (FOR UPDATE / FOR SHARE)
- **`toSql()`** — Get SQL + bindings for debugging (without executing)
- **`clone()`** — Clone the builder for branching queries

#### Added - HTTP Layer
- **Request::expectsJson()** — Check if request expects JSON response
- **Request::isSafe()** — Check if request is safe (GET/HEAD/OPTIONS)
- **Request::isSecure() / isPut() / isDelete() / isPatch() / isHead() / isOptions()** — New method checkers
- **Request::basicAuth()** — Parse Basic Auth credentials
- **Request::headers()** — Get all headers (uses `getallheaders()` if available)
- **Request::fullUrlWithoutQuery()** — URL without query string
- **Request::isSameOrigin()** — Check same-origin via Referer
- **Request::setTrustedProxies()** — Configure trusted proxy IPs
- **Response::redirectPermanent()** — 301 redirect helper
- **Response::redirectWithMethod()** — 307/308 redirect (preserves HTTP method)
- **Response::methodNotAllowed()** — 405 with `Allow` header
- **Response::withCookie()** — Cookie with SameSite, Secure, HttpOnly options
- **Response** — Now supports HTTP/2 protocol detection
- **Response** — Properly suppresses body for HEAD requests (per HTTP spec)
- **Response** — Supports multiple headers with same name (Set-Cookie)

#### Added - Str New Methods
- **Str::isUuid()**, **isEmail()**, **isUrl()**, **isJson()** — Type validators
- **Str::stripTags()**, **padLeft()**, **padRight()**, **padBoth()** — String utilities
- **Str::bbcode()** — Simple BBCode to HTML converter
- **Str::mask()** — Mask sensitive data (e.g., credit cards)
- **Str::humanDuration()** — Convert milliseconds to "1d 2h 3m 4s"
- **Str::humanBytes()** — Convert bytes to "1.5 KB"
- **Str::base64UrlEncode() / base64UrlDecode()** — URL-safe base64
- **Str::truncate()** — UTF-8 safe truncation
- **Str::ascii()** — Convert to ASCII (transliteration)
- **Str::wordCount()** — Count words (strips HTML)
- **Str::keywords()** — Extract keywords from text

#### Changed
- **Route::$method** (string) → **Route::$methods** (array) — More efficient, no more `explode('|')`
- **Middleware interface** — Updated to `handle(Request, callable $next, Container)` (with backward compat)
- **RouteCompiler output** — Now produces 3 indexes: `routes`, `byMethod` (for fast method-based lookup), `named`
- **Router::dispatch()** — Now properly returns 405 Method Not Allowed when path matches but method doesn't
- **Router::dispatch()** — Returns JSON 404 for AJAX/API requests, HTML for regular requests
- **QueryBuilder** — All identifier names now wrapped in backticks (security)
- **QueryBuilder** — All operators validated against whitelist (security)

#### Performance
- **byMethod index** — Compiled routes are indexed by HTTP method for O(1) candidate lookup (was O(n) linear scan)
- **Lazy Database Init** — DB connection is initialized via `spl_autoload_register` only when a Database class is loaded (was eager in constructor)

### 🛠️ Other Improvements

#### Build Tool
- Shows route details (count, named, fallback, method breakdown) in `--status`
- Warns about Closure handlers in production (recommend Controllers for best performance)
- Creates `storage/sessions` directory automatically

#### Console
- `php zfast routes` — Completely rewritten with filters:
  - `--method=GET` — Filter by HTTP method
  - `--name=user` — Filter by route name
  - `--path=admin` — Filter by URI
  - `--verbose` / `-v` — Show middleware, wheres, defaults, domain

#### Security
- All middlewares updated to new `handle(Request, $next, Container)` pattern
- AuthMiddleware now returns JSON 401 for AJAX requests (was always redirect)
- VerifyCsrfToken now reads token from JSON body as fallback
- RateLimiter properly adds X-RateLimit headers to response
- Cookie signing key now reads from APP_KEY env variable (was hardcoded)
- SQL identifiers protected with backticks (defense in depth against SQL injection)
- Query operators validated against whitelist

#### Tests
- Added `tests/Unit/RouterTest.php` — Comprehensive router tests
- Added `tests/Unit/QueryBuilderTest.php` — SQL building tests (25+ tests)
- Added `tests/Unit/StrExtendedTest.php` — Extended Str tests (30+ tests)
- Added `tests/Unit/JwtTest.php` — JWT encode/decode/verify tests (12+ tests)
- Added `tests/Unit/CollectionExtendedTest.php` — Collection methods tests (20+ tests)
- Added `tests/Unit/ResponseExtendedTest.php` — Response methods tests (20+ tests)
- Python simulation tests: `scripts/test_route_regex.py` (42 tests)
- Python integration tests: `scripts/test_router_integration.py` (45 tests)
- Python syntax checker: `scripts/check_php_syntax.py` (118 files)
- All 118 PHP files pass syntax checks
- Total: 200+ tests across PHP and Python

## [1.0.0] - 2026-07-31

### 🎉 Initial Release

#### Added - Core
- **Application** kernel with Compile First philosophy
- **Container** DI with Lazy Loading
- **ClassLoader** with PSR-4 + ClassMap (O(1) lookup)
- **CommandBus** pattern (CQRS-like)
- **EventDispatcher** (Observer pattern)

#### Added - Routing & HTTP
- **Router** with compiled regex matching
- **Route** groups, named routes, parameters, middleware
- **RouteCompiler** for production cache
- **Request** with JSON, files, cookies, headers
- **Response** with JSON, HTML, redirect, file download
- **Session** file-based with flash data
- **Cookie** with signed cookies support
- **HttpClient** for external API calls (cURL + stream)
- **VerifyCsrfToken** auto-middleware
- **RateLimiter** middleware (file-based)
- **CorsMiddleware** for API
- **MaintenanceMode** middleware

#### Added - Database
- **Connection** lazy PDO with prepared statements
- **QueryBuilder** fluent interface
- **Model** base class (ActiveRecord light)
- **Repository** pattern base class
- **Migration** system with rollback
- **Seeder** system
- **Backup** system (DB + Files, with restore)

#### Added - Queue
- **Queue** file-based (no Redis needed)
- 3 priorities (high, default, low)
- Delayed jobs
- Failed job management + retry
- **Job** base class
- **SendEmailJob**, **CleanupJob** examples

#### Added - Cache & Support
- **FileCache** with atomic writes, TTL, remember()
- **Config** with dot notation
- **DotEnv** reader (no dependencies)
- **Logger** with daily rotation
- **Paginator** with HTML rendering
- **Str** helper (25+ methods)
- **Arr** helper with dot notation
- **Collection** fluent (30+ methods)
- **Number** helper (currency, percentage, fileSize)
- **FileHelper** for filesystem operations
- **DateHelper** (Carbon-like, Arabic support)
- **Flash** messages
- **Profiler** for performance analysis
- **QRCode** generator (SVG, PNG, HTML)
- **SEO** helper (Meta, OpenGraph, Twitter, Schema.org, Sitemap)
- **AssetManager** with cache busting
- **ApiDoc** OpenAPI/Swagger generator
- **HealthCheck** with 9 checks
- **LogViewer** for log files
- **ErrorReporter** with email alerts
- **Notification** system (DB + flash)
- **Translator** i18n (Arabic + English)

#### Added - Security
- **Csrf** protection
- **Sanitizer** for inputs
- **SecurityHeaders** (CSP, HSTS, X-Frame-Options)
- **Hash** (bcrypt, HMAC, UUID, SHA-256)
- **Crypt** AES-256-GCM encryption
- **Auth** system (register, login, logout, remember me, RBAC)
- **FileUploader** with MIME detection
- **Image** processing (resize, crop, thumbnail, watermark)

#### Added - Mail & Webhook
- **Mailer** with HTML templates
- **Webhook** system (send, receive, verify, sign)

#### Added - Console CLI (40+ commands)
- Build: `build`, `build:dev`, `build:status`
- Database: `migrate`, `migrate:rollback/reset/status`, `seed`
- Generators: `make:controller/model/seeder/middleware/migration`
- Backup: `backup`, `backup:list`, `backup:restore`
- Schedule: `schedule:run`, `schedule:list`
- Maintenance: `maintenance:on`, `maintenance:off`
- Logs: `logs`, `logs:tail`, `logs:clear`
- Queue: `queue:work`, `queue:size`, `queue:failed`, `queue:retry`, `queue:flush`
- Testing: `test`
- Other: `serve`, `routes`, `info`, `help`

#### Added - Frontend
- Native PHP **Template** engine (layouts, sections, partials)
- **ViewComposer** for shared data
- Multi-language support (Arabic + English)

#### Added - Testing
- **TestRunner** custom (no PHPUnit dependency)
- **TestCase** with 15+ assertion methods
- 7 test files, 80+ test methods:
  - StrTest (16 tests)
  - ArrTest (11 tests)
  - HashTest (8 tests)
  - CryptTest (5 tests)
  - ValidatorTest (11 tests)
  - CollectionTest (16 tests)
  - FileCacheTest (10 tests)

#### Added - Demo Application
- **HomeController** with welcome, about, health, test pages
- **PostController** with full CRUD
- **DashboardController** admin panel
- **ApiController** REST API with JWT auth
- **TestController** comprehensive test suite page
- 5 database migrations
- 2 seeders (Users, Posts)
- Sample SQL schema

#### Performance
- **Memory usage**: 2 MB per request (vs 25-40 MB in Laravel)
- **Bootstrap time**: 2-5 ms (vs 80-120 ms in Laravel)
- **Build time**: 8-14 ms for 26 routes + 55 classes
- **Response time**: 5-10 ms for typical pages
- **Files loaded**: 5-10 per request (vs 200+ in Laravel)

#### Tested
- ✅ PHP 8.1.2 on Ubuntu 22.04
- ✅ MariaDB / MySQL
- ✅ Apache + mod_rewrite
- ✅ Nginx + PHP-FPM
- ✅ 17 endpoints tested successfully
- ✅ REST API with JWT authentication
- ✅ Admin dashboard with CRUD
- ✅ Migrations + Seeders
- ✅ 80+ unit tests passing

### Security
- CSRF protection built-in
- AES-256-GCM encryption
- bcrypt password hashing
- Prepared statements (SQL injection prevention)
- Path traversal protection
- XSS prevention with auto-escaping
- Security headers by default

### Documentation
- Comprehensive README in Arabic
- QUICKSTART guide
- CONTRIBUTING guide
- API documentation via OpenAPI/Swagger
- Inline code documentation (DocBlocks)

---

## [Unreleased]

### Planned
- Redis cache driver (optional)
- Blade-like templating engine (optional)
- GraphQL support
- WebSocket support
- More translations (French, Spanish, German)
- Performance benchmarks suite
- Docker setup for development
- Laravel migration guide
