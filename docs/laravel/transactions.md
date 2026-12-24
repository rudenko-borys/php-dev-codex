# Laravel: transactions and side effects

Part of the [Laravel codex](README.md); the [index](../../README.md#rules) lists every rule.

## Transactions and side effects

### Wrap the use case in a transaction
<!-- rule: LV21 -->

The Laravel form of [Wrap a use case in one transaction](../core/architecture.md#wrap-a-use-case-in-one-transaction):
the manager opens it with `DB::transaction(function () { ... })`. Use `lockForUpdate()` or `Cache::lock()` for row
races.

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
DB::beginTransaction();

try {
    $product = Product::create($attributes);
    $product->variants()->createMany($variants);
    DB::commit();
} catch (Throwable $exception) {
    DB::rollBack();

    throw $exception;
}
```

</td>
<td>

```php
$product = DB::transaction(function () use ($attributes, $variants): Product {
    $product = Product::create($attributes);
    $product->variants()->createMany($variants);

    return $product;
});
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** `DB::transaction()` is the closure form the framework ships: it rolls back on any exception and retries on
> deadlock when asked to.

### Dispatch side effects after commit
<!-- rule: LV22 -->

The Laravel form of [Run side effects after the commit](../core/architecture.md#run-side-effects-after-the-commit):
the framework holds an event, job, mail, or notification raised inside a transaction until the commit, so the code
does not move the dispatch itself. Set
`'after_commit' => true` on every queue connection in `config/queue.php`: it covers queued jobs, queued listeners,
mail, and notifications, so they need no `ShouldQueueAfterCommit` or `->afterCommit()`. Mark what does not go through
the queue: implement `ShouldDispatchAfterCommit` on an event with sync listeners and `ShouldHandleEventsAfterCommit`
on an observer.

```php
final class ProductPublishedEvent implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly int $productId,
    ) {
    }
}
```

> **Why?** The setting and the two interfaces make the framework wait for the commit everywhere at once; a dispatch
> moved by hand is forgotten in the next manager.

### Queue slow and external work
<!-- rule: LV23 -->

Always run outbound HTTP, mail, exports, and fan-out in a `ShouldQueue` job, never inline in a request. A job is
idempotent, takes models or IDs (never large arrays), declares tries, backoff, and timeout, implements
`failed()`, and uses `ShouldBeUnique` or `WithoutOverlapping` when a duplicate run is harmful. Use `Bus::chain()` and
`Bus::batch()` for multi-step work.

- A release by `WithoutOverlapping` or `RateLimited` counts as an attempt, so `tries` must allow for them.
- A `ShouldBeUnique` job sets how long it stays unique, or a crashed worker leaves the lock forever.
- A job that takes a model says what a deleted row means: `#[DeleteWhenMissingModels]` drops the job quietly; without
  it the job fails with `ModelNotFoundException`.
- When `tries` is raised only to absorb releases, `#[MaxExceptions]` caps real failures. `#[FailOnTimeout]` fails a
  timed-out job at once instead of releasing it.
- Declare the values with `#[Tries]`, `#[Timeout]`, `#[Backoff]`, and `#[UniqueFor]`, not with properties.

```php
#[Tries(3)]
#[Timeout(120)]
#[Backoff(10, 60, 300)]
#[UniqueFor(3600)]
final class SyncSiteMetricsJob implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public function __construct(
        public readonly int $siteId,
    ) {
    }

    public function uniqueId(): string
    {
        return (string)$this->siteId;
    }

    public function handle(SiteSynchronizer $synchronizer): void
    {
        $synchronizer->handle($this->siteId);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Site {site} metrics sync failed.', ['site' => $this->siteId, 'exception' => $exception]);
    }
}
```

> **Why?** A queued job survives a slow or failing third party with retries; the same call inline makes the user wait
> and turns the third party's outage into yours.

### Decouple modules with events
<!-- rule: LV24 -->

Publish a past-tense event class when another module must react to a change, and put the listener in the reacting
module. Call the other module's service when you need an answer now. Always register module listeners in the module
provider with `Event::listen()`, not through global discovery.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `$this->storefrontCacheManager->clear($product->id)` | `ProductPublishedEvent::dispatch($product->id)` |

> **Why?** The publisher does not have to know who reacts, so a new reaction is a new listener and not an edit to the
> code that publishes.

### Name jobs, listeners, and commands
<!-- rule: LV25 -->

Name a job as a verb phrase with the `Job` suffix, a listener after the action it performs with the `Listener`
suffix, and a command class as a verb phrase with the `Command` suffix. A command signature is `<module>:<action>` in
kebab-case. Declare it with `#[Signature]` and the description with `#[Description]`, never with the `$signature` and
`$description` properties.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `SiteMetricsJob` | `SyncSiteMetricsJob` |
| `ProductPublishedListener` | `ClearStorefrontCacheListener` |
| `#[Signature('importProducts')]` | `#[Signature('products:import-from-sheet')]` |
| `protected $signature = 'products:import-from-sheet';` | `#[Signature('products:import-from-sheet')]` on the class |

> **Why?** The name says what will run without opening the class, and the signature prefix groups a module's commands in
> `artisan list`.

### Keep the schedule in one file
<!-- rule: LV26 -->

Always define schedule entries in `routes/console.php`, each with `withoutOverlapping()` and, on a multi-server
deploy, `onOneServer()`. Never schedule from a service provider.

**Exception:** `Schedule::alwaysOnOneServer()` in `AppServiceProvider::boot()` replaces the per-entry `onOneServer()`.
Both locks need a cache store with atomic locks (`redis`, `database`, `memcached`, `dynamodb`).

```php
Schedule::command('stores:resync-stock')
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer();
```

> **Why?** One file answers "what runs when" for the whole application; overlap protection stops a slow run from
> stacking on the next one.
