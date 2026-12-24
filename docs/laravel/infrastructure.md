# Laravel: container, config, and infrastructure

Part of the [Laravel codex](README.md); the [index](../../README.md#rules) lists every rule.

## Container, config, and infrastructure

### Inject through the constructor
<!-- rule: LV27 -->

Never call `app()`, `resolve()`, or `App::make()` inside controllers, managers, repositories, clients, or a job's
`handle()` body; type-hint the dependency instead. Facades are allowed for framework services: `Log`, `Cache`, `DB`,
`Http`, `Storage`, `Event`, `Gate`. `Storage`, `Cache`, and `Log` through the facade mean the default disk, store, or
channel; a named one is injected ([LV29](#inject-values-with-contextual-attributes)).

`app()` stays in three places where the framework offers no injection: a job's `failed()` method (Laravel calls it
with the exception only, and a serialized job cannot hold services in its constructor), a trait used by an Eloquent
model, and a form request's `prepareForValidation()` (Laravel calls it without the container). Everything else in a
form request is injected: `rules()` and `authorize()` take dependencies as parameters, and a rule takes its
repositories through the constructor. Keep the `app()` call in one private method with a declared return type.

A resource takes what it needs through its constructor; the controller decides and passes it.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `$manager = app(TagManager::class);` | `public function __construct(private TagManager $manager)` |

> **Why?** A constructor lists everything a class needs; a `resolve()` call hides a dependency in the middle of a method
> where neither the reader nor static analysis looks for it.

### Read config, never env
<!-- rule: LV28 -->

The Laravel form of [Inject configuration values](../core/architecture.md#inject-configuration-values). Never call
`env()` outside a config file. Inject values with `#[Config]`
([LV29](#inject-values-with-contextual-attributes)); the typed getters (`config()->string()`, `integer()`,
`boolean()`, `array()`) are only for the places that rule lists as having nothing to inject into. Keep a module's
settings in its own config file, `app/Modules/<Module>/config/<key>.php`, merged by the module provider with
`mergeConfigFrom(__DIR__ . '/config/storefront.php', 'storefront')`.

`env()` is allowed in a module's `config/` folder, because `mergeConfigFrom()` puts its values into the cached
config. Add `app/Modules/*/config` to Larastan's `configDirectories` instead of ignoring
`noEnvCallsOutsideOfConfig`. A config file published by a package stays in the root `config/` even when a single
module reads it.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `env('STOREFRONT_TOKEN')` in a client | `#[Config('storefront.token')] private string $token` in its constructor |
| `config('storefront.timeout')` in a static method or an enum | `config()->integer('storefront.timeout')` |

> **Why?** Once the configuration is cached, `env()` returns `null` everywhere except in config files, so the code works
> locally and breaks after deploy.

### Inject values with contextual attributes
<!-- rule: LV29 -->

Use `#[Config]`, `#[Storage]`, `#[Cache]`, and `#[Log]` on constructor parameters instead of calling `config()`,
`Storage::disk('s3')`, `Cache::store('redis')`, or `Log::channel()` inside the class, so the constructor shows every
value the class depends on. The default disk, store, or channel stays on the facade
([LV27](#inject-through-the-constructor)). In a test, call `Storage::fake('s3')` before the class is resolved: the
attribute takes the disk at construction.

Use `#[CurrentUser]` and `#[RouteParameter]` only on a controller action or a form request method parameter, never on
a constructor: a class built once would keep the first request's user
([LV30](#pass-the-current-user-down)).

**Exception:** `config()` with a typed getter stays where nothing can be injected: a static method, an enum, a data
class, a config or route file, and the constructor of a queued job (it is serialized; inject in `handle()` instead).

<table>
    <thead>
        <tr>
            <th>❌ Wrong</th>
            <th>✅ Right</th>
        </tr>
    </thead>
    <tbody>
        <tr>
<td>

```php
public function __construct()
{
    $this->disk = Storage::disk('s3');
    $this->token = config('storefront.token');
}
```

</td>
<td>

```php
public function __construct(
    #[Storage('s3')] private Filesystem $disk,
    #[Config('storefront.token')] private string $token,
) {
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** The dependency becomes visible in the signature and replaceable in a test without faking a facade.

### Pass the current user down
<!-- rule: LV30 -->

Take the user in the controller from the request or `#[CurrentUser]` and pass it to the manager as a typed argument.
Never call `auth()` or `Auth::` in a manager, a repository, or a validation rule.

A form request hands the user to a rule through the rule's constructor. It takes the user in `rules()` as
`#[CurrentUser] ?User $user`: nullable, because API docs generators call `rules()` with no user. A rule that gets
no user fails the field. The user never enters any other constructor.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `$this->repository->findForUser(auth()->id())` | `$this->repository->findForUser($user->id)` |

> **Why?** A manager that reads the session cannot run from a job, a command, or a test without pretending to be an HTTP
> request.

### Call external APIs through the HTTP client
<!-- rule: LV31 -->

Always make outbound calls with `Http::` inside a `Clients/` class, with `timeout()`, `connectTimeout()`, and
`retry()`, and take the base URL and credentials from config. Never use raw Guzzle or cURL.

- `retry()` throws after the last attempt; add `throw()` only to a call without `retry()`.
- `retry()` repeats on any 4xx or 5xx. A call that is not idempotent passes `when:` and retries only a
  `ConnectionException`.

```php
return Http::baseUrl($this->baseUrl)
    ->withToken($this->token)
    ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
    ->timeout(self::TIMEOUT_SECONDS)
    ->retry(
        times: 3,
        sleepMilliseconds: 200,
        when: static fn (Throwable $exception): bool => $exception instanceof ConnectionException,
    )
    ->post('/api/clear-cache', ['product_id' => $productId]);
```

> **Why?** The framework client has timeouts, retries, and `Http::fake()` built in; a call without a timeout hangs a
> worker until the remote side gives up.

### Cache with the framework primitives
<!-- rule: LV32 -->

Use `Cache::remember()`, `Cache::flexible()` for stale-while-revalidate, `Cache::lock()` for mutual exclusion, and
`once()` or `Cache::memo()` for per-request memoization. Never memoize in a static property. Keep keys and TTLs in
named constants.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `private static ?Currency $default = null;` | `once(fn (): Currency => $this->repository->findDefault())` |
| `Cache::remember('currencies', 3600, ...)` | `Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, ...)` |

> **Why?** A static property survives between requests under Octane and between tests; the framework primitives are
> scoped and can be flushed.

### Defer and parallelize deliberately
<!-- rule: LV33 -->

Use `defer()` for work that must not delay the response and needs no retry, and `Http::pool()` for parallel requests.
Work that must not be lost is a queued job, not `defer()`.

- `defer()` runs only after a successful response, command, or job; chain `->always()` when it must run after a 4xx
  or 5xx too. Import it with `use function Illuminate\Support\defer;`: with the Swoole extension installed, the
  global `defer()` is Swoole's.
- Use `Concurrency::run()` only for slow independent work that is neither HTTP nor a query: its default driver
  serializes each closure and boots the application in a new process. A closure never captures `$this`.

```php
defer(fn () => $this->metrics->recordView($productId));

$responses = Http::pool(fn (Pool $pool): array => [
    $pool->as('clicks')->get($this->clicksUrl),
    $pool->as('impressions')->get($this->impressionsUrl),
]);
```

> **Why?** Each tool has a different guarantee; picking by name states whether the work may be lost, must be retried, or
> only has to be fast.

### Read time from the framework
<!-- rule: LV34 -->

Always take the current time from `now()` or `Date::now()`. Never use `new DateTimeImmutable()`, `time()`, `date()`,
or `Carbon::now()`.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `new DateTimeImmutable()` | `now()` |
| `date('Y-m-d')` | `now()->toDateString()` |

> **Why?** `now()` goes through the `Date` factory, so it returns the immutable type and moves with `travelTo()`.
> `Carbon::now()` returns a mutable instance, and `new DateTimeImmutable()`, `time()`, and `date()` ignore the test
> clock.

### Map errors outside controllers
<!-- rule: LV35 -->

Throw domain exceptions from managers. Put the HTTP mapping on the exception (`render()`, `report()`, or
`ShouldntReport`) or in `withExceptions()` in `bootstrap/app.php`. Never `try/catch` in a controller to build a JSON
error and never call `abort()` below the controller.

<table>
    <thead>
        <tr>
            <th>❌ Wrong</th>
            <th>✅ Right</th>
        </tr>
    </thead>
    <tbody>
        <tr>
<td>

```php
try {
    $tag = $this->manager->create($name);
} catch (DuplicateTagException $exception) {
    return response()->json(
        ['message' => $exception->getMessage()],
        409,
    );
}
```

</td>
<td>

```php
final class DuplicateTagException extends TagException
{
    public function render(): JsonResponse
    {
        return response()->json(
            ['message' => $this->getMessage()],
            Response::HTTP_CONFLICT,
        );
    }
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** The exception is thrown from many places but mapped once, so the same error always produces the same
> response.

### Log with placeholders and context
<!-- rule: LV36 -->

Always log with a `{placeholder}` message and a context array. Put cross-cutting IDs (request, tenant, job) into
`Context::add()` once instead of repeating them in every call. A custom log channel needs
`'replace_placeholders' => true`, or the placeholder is left in the message.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `Log::info("Site $id synced")` | `Log::info('Site {site} synced.', ['site' => $id])` |

> **Why?** A constant message can be grouped and searched in the log system; an interpolated one is a different string
> every time.
