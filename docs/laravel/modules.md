# Laravel: module architecture

Part of the [Laravel codex](README.md); the [index](../../README.md#rules) lists every rule.

## Module architecture

A module application groups code by business capability under `app/Modules/`. These rules define what a module
contains, what it exposes, and what may depend on what. They follow the practices described in the
[sources](tooling.md#sources) and name the places where this codex deliberately differs.

The rules are grouped by topic, not by number: MA18 and MA19 were added later and sit after MA13, because IDs are
never renumbered.

### Group code by module
<!-- rule: MA1 -->

Always place application code in `app/Modules/<Module>/`: one PascalCase singular folder per business capability
(`Billing`, `Catalog`). Never create a module per table or per model, and never a module named after a layer
(`Models`, `Repositories`, `Helpers`). Don't keep type-grouped folders at the `app/` root (`app/Models`, `app/Http`,
`app/Jobs`, `app/Data`, `app/Support`); `app/Providers/` holds framework-level providers only.

```text
app/
  Modules/
    Shared/
    Brand/
    Product/
    Storefront/
  Providers/
```

> **Why?** Code that changes together sits together, so a feature is one folder to read and one folder to review instead
> of a slice through six type folders.

### Use the closed folder vocabulary
<!-- rule: MA2 -->

Inside a module use only these folders, plus `<Module>ServiceProvider.php` at the module root. Create a folder only
when it has a class. Never invent a new folder name locally.

| Folder | Holds |
|---|---|
| `Routes/` | `api.php`, `web.php` |
| `Controllers/`, `Requests/`, `Resources/`, `Middleware/`, `Policies/`, `Rules/` | the HTTP boundary |
| `Managers/` | use cases: entity managers and job-named services |
| `Services/` | the module service: the public API for other modules |
| `Repositories/` | queries |
| `Models/`, `Enums/`, `Data/`, `Exceptions/` | entities, enums, data classes, the module's exceptions |
| `Contracts/` | the module service interface and client interfaces |
| `Clients/` | outbound HTTP and SDK wrappers |
| `Support/` | pure stateless helpers |
| `Jobs/`, `Commands/`, `Events/`, `Listeners/` | as named |
| `config/` | the module's config files |

> **Why?** A fixed vocabulary means every module is navigated the same way and a `Services/` or `Helpers/` grab-bag
> cannot start.

### Follow the call direction
<!-- rule: MA3 -->

Always call in one direction inside a module: `Controller → Manager → Repository / Client → Model`. A controller
calls only managers. Repositories read and managers write ([Query through the model](eloquent.md#query-through-the-model));
only clients touch the network.

> **Why?** A fixed direction gives every kind of code exactly one place, which is the same separation that layered
> folders give, without the extra nesting.

### Return domain types from managers
<!-- rule: MA4 -->

A manager returns a model, a `Collection`, a paginator, a data class, or a scalar. Never return `Responsable`,
`JsonResource`, `JsonResponse`, or `response()` from a manager; only the controller wraps a result in a resource.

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
public function list(int $perPage): AnonymousResourceCollection
{
    return TagResource::collection(
        $this->repository->findPage($perPage),
    );
}
```

</td>
<td>

```php
/** @return LengthAwarePaginator<int, Tag> */
public function list(int $perPage): LengthAwarePaginator
{
    return $this->repository->findPage($perPage);
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** A manager that returns an HTTP response cannot be reused from a job, a command, or another module without
> dragging the HTTP layer along.

### Type manager input
<!-- rule: MA5 -->

Accept `array $payload` in a manager only when the array comes from `FormRequest::validated()`. The form request is
the single description of its fields, so never repeat them in a data class. Keep route IDs and models as separate
typed parameters. Input that does not come from a form request (a queue message, a console command, another module)
uses typed parameters or a class in `Data/`.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `$manager->update([...$request->validated(), 'id' => $id])` | `$manager->update($id, $request->validated())` |
| `public function handle(array $message): void` in a queue consumer | `public function handle(SiteRemovedData $data): void` |

> **Why?** A data class next to a form request repeats every field and needs hand-written mapping between the two. An
> array without a form request has no description at all, so there the types must carry it.

### Separate entity managers from job services
<!-- rule: MA6 -->

`Managers/` is the use-case layer: what the Laravel community calls an Action, Clean Architecture a use case
interactor, and CQRS a command handler. It holds two kinds of class, named as the codex names specific services (`TN1`):

- `<Entity>Manager` is the CRUD of one entity, one public method each: `list()`, `options()`, `show()`, `create()`,
  `update()`, `delete()`.
- `<Entity><Job>er` is every other use case, one job per class, usually a single `handle()`: `ProductDuplicator`,
  `StockLevelSynchronizer`, `BrandOptionProvider`, `FileUploader`.

Move a CRUD action out of the manager into its own class (`StockLevelCreator`) only when it needs a dependency the
other methods never touch. Never repeat the module name in front of the entity and never use a bare `Manager`,
`Handler`, or `Processor`.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `TagCreateManager::handle()` and `TagUpdateManager::handle()` | `TagManager::create()` and `TagManager::update()` |
| `ProductDuplicationManager` | `ProductDuplicator` |
| `ProductManager::syncFromSheet()` | `ProductSheetImporter::handle()` |
| `Gsc\Managers\GscSiteSyncManager` | `Gsc\Managers\SiteSynchronizer` |

> **Why?** A class per CRUD action leaves most classes as a one-line call to the repository and repeats the code that
> create and update share. When `Manager` also names every other use case, the suffix says nothing; a job noun tells
> you what the class does before you open it.

### Write interfaces only at a boundary
<!-- rule: MA7 -->

Write an interface only when two implementations exist today, when it is an outbound boundary a test fakes
(`Clients/`), or when it is the module service that other modules call. Otherwise inject the concrete class. Never
write an interface per manager or per repository.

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
$this->app->bind(TagListManagerInterface::class, TagListManager::class);
$this->app->bind(TagCreateManagerInterface::class, TagCreateManager::class);
$this->app->bind(TagRepositoryInterface::class, TagRepository::class);
```

</td>
<td>

```php
$this->app->bind(TagServiceInterface::class, TagService::class);
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** An interface with one implementation that is never swapped doubles the file count and the cost of every
> signature change while providing no seam.

### Expose a module through its service
<!-- rule: MA8 -->

Other modules call a module only through its service: `Contracts/<Module>ServiceInterface`, implemented by
`Services/<Module>Service` (`CatalogServiceInterface` ← `CatalogService`). A module has one service. The service
holds no logic: every method delegates to one manager or repository. Create it when the first foreign consumer
appears. Split it by capability (`CatalogImportServiceInterface`) only when its methods serve different consumers or
different scenarios; methods the same consumers use together stay in one service. Ten public methods is a signal to
review the service, not a limit. Use the `Service` suffix for this role only; a class with logic is a manager.

```php
final readonly class CatalogService implements CatalogServiceInterface
{
    public function __construct(
        private BrandRepository $repository,
        private BrandMergeManager $mergeManager,
    ) {
    }

    public function findBrand(int $brandId): ?BrandData
    {
        return $this->repository->findOneAsData($brandId);
    }

    public function mergeBrands(int $sourceId, int $targetId): void
    {
        $this->mergeManager->handle($sourceId, $targetId);
    }
}
```

> **Why?** One small entry point is a contract the owning module can keep stable while it changes everything behind it.
> This is the [composite service](../core/architecture.md#composite-service) of the codex, used as the module's public API.
> No source sets a size for a module's API: it grows with real use cases and splits into focused contracts, never into
> [one giant facade with fifty unrelated methods](https://wendelladriel.com/blog/modular-monoliths-creating-real-boundaries-before-reaching-for-microservices).
> The ten comes from the [PHPMD `TooManyPublicMethods`](https://phpmd.org/rules/codesize.html) default, which marks a
> class as a refactoring suspect, so it triggers a review; splitting by count alone would scatter one consumer's calls.

### Import only the public surface
<!-- rule: MA9 -->

From another module import only `Contracts/`, `Data/`, `Enums/`, `Events/`, and `Exceptions/`. Service methods take
and return data classes, enums, scalars, and IDs, and may take and return a model of their own module (`create(): Brand`,
`delete(Brand $brand)`); the caller only reads that model and hands it back to the service. Never import another module's
`Controllers/`, `Requests/`, `Routes/`, `Middleware/`, `Managers/`, `Services/`, `Repositories/`, `Clients/`,
`Jobs/`, `Listeners/`, `Policies/`, or `Support/`.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `use App\Modules\Gsc\Repositories\SiteRepository;` | `use App\Modules\Gsc\Contracts\GscServiceInterface;` |
| `use App\Modules\Gsc\Managers\SiteSynchronizer;` | `use App\Modules\Gsc\Data\SiteData;` |

> **Why?** Whatever another module imports becomes an API the owner can no longer change freely; a small public surface
> keeps the rest of the module private.

### Read models of lower modules only
<!-- rule: MA10 -->

A module may type-hint, relate to, and eager-load a `Models/` class of a module below it in the dependency graph,
embed that module's `Resources/` (`BrandResource::make()`), and reuse its `Rules/`. Reading through a relation
(`$product->brand`, `with('brand')`) is fine. Never write that model (`save`, `update`, `delete`, `create`), never
query it directly (`Brand::query()`, `Brand::where()`, `DB::table('brands')`), and never add a scope or accessor to
it; anything beyond reading a relation goes through the owner's service. Modules that are not related in the data
model exchange IDs and data classes.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `Brand::query()->where('active', true)->get()` | `$this->catalogService->findActiveBrands()` |
| `$product->brand->update(['name' => $name])` | `$this->catalogService->renameBrand($product->brand_id, $name)` |

> **Why?** Eloquent relations between a parent and a child entity are the application, not leakage; fencing them to
> "downward and read-only" keeps the benefit of the ORM without letting one module change another's data. This
> deliberately relaxes the DTO-only advice of the [sources](tooling.md#sources).

### Keep dependencies one-way
<!-- rule: MA11 -->

Modules form a graph without cycles: `Shared ← base modules ← integrations ← read models`. Before importing another
module (`use App\Modules\<Other>\...`), check that it does not already depend on yours. Call the lower module's service when you need an answer now;
when the lower module needs the upper one to react, it publishes an event.

> **Why?** A cycle makes two modules one module with two folders: neither can be understood, tested, or changed without
> the other.

### Publish events as completed facts
<!-- rule: MA12 -->

A cross-module event is a past-tense class in the publisher's `Events/` that carries IDs, enums, and values, never an
Eloquent model, and is dispatched after commit. Listeners live in the reacting module and are idempotent. Never
publish an event that asks for work (`StartSyncRequested`) and never replace a call whose result the caller needs.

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
final class SyncStorefrontRequestedEvent
{
    public function __construct(
        public readonly Product $product,
    ) {
    }
}
```

</td>
<td>

```php
final class ProductPublishedEvent implements ShouldDispatchAfterCommit
{
    public function __construct(
        public readonly int $productId,
        public readonly int $geoId,
    ) {
    }
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** A fact with IDs stays valid whoever listens; a model in the payload hands the listener another module's
> internals, and a "requested" event is a hidden call that is harder to follow than the call it replaced.

### Let the writer own the table
<!-- rule: MA13 -->

The module that writes a table owns its model, factory, repository, and transaction. Never write another module's
table, and never update another module's rows inside your transaction.

Another module that needs a row written calls the owner's service (`$this->brandService->create($name)`), never the
owner's model or repository (`Brand::query()->create()`, `BrandRepositoryInterface`).

> **Why?** One owner per table means one place where its invariants are enforced; two writers means two sets of rules
> that drift apart.

### Keep the shared module tiny
<!-- rule: MA18 -->

`Shared/` holds only what two or more modules use and what carries no business rule: the base service provider,
shared data classes, pure helpers. Move a helper to `Shared/Support/` when a second module needs it; never import it
sideways. Prefer two copies of similar logic over a shared abstraction in `Shared/`.

A second cross-cutting module (for example audit logging) may be declared shared next to `Shared/`; it then follows
the same terms: every class is public, it depends on no other module, and it holds no business rule.

> **Why?** A shared folder is a dependency magnet: everything depends on it, so every change to it is a change to every
> module.

### Keep support classes pure
<!-- rule: MA19 -->

A class in `Support/` takes values and returns values. Never access the database, cache, network, filesystem, clock,
logger, config, or container from it.

> **Why?** Pure code is unit-tested without booting the framework, and the rule is what stops `Support/` from decaying
> into a grab-bag.

### Wire a module in its provider
<!-- rule: MA14 -->

Every module has its own `<Module>ServiceProvider`, listed in `bootstrap/providers.php` in dependency order. It binds
the module service and client interfaces, loads the module's routes, registers commands with `$this->commands()`,
listeners with `Event::listen()`, and merges module config. Never wire a module in `AppServiceProvider`, and never
bind with `#[Bind]`, `#[Singleton]`, or `#[Scoped]` on an interface or class.

When every provider would repeat the same wiring (a route group with the shared middleware), move it to one method of
a shared base provider. A provider that needs none of it extends `ServiceProvider` directly.

```php
final class TagServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/config/tag.php', 'tag');
        $this->app->bind(TagServiceInterface::class, TagService::class);
    }

    public function boot(): void
    {
        Route::middleware(['api', 'auth:sanctum'])->prefix('api')->group(__DIR__ . '/Routes/api.php');
        $this->commands([SyncTagsCommand::class]);
        Event::listen(SiteRemovedEvent::class, DetachSiteTagsListener::class);
    }
}
```

> **Why?** Everything a module adds to the application is visible in one file, and removing the provider line removes
> the module. A binding attribute spreads the wiring over every interface and makes a contract import its own
> implementation.

### Keep schema and tests global
<!-- rule: MA15 -->

Keep `database/migrations`, `database/factories`, `database/seeders`, the schedule in `routes/console.php`, and
`tests/` at the application root; tests mirror the module path. Name a module model's factory with `#[UseFactory]`.

> **Why?** The schema belongs to the application as a whole, and a migration often touches tables of two modules; there
> is no correct module folder for it.

### Move without changing behaviour
<!-- rule: MA16 -->

A structural move changes no URL, response, table, or queue name, and the feature suite passes unchanged before and
after. Never mix a move with a behaviour change in one commit.

> **Why?** A commit that only moves files can be reviewed by its test result; one that also changes behaviour hides the
> change inside hundreds of renamed lines.

### Split by responsibility, not by size
<!-- rule: MA17 -->

Set no line limit for a class. A controller action validates, calls one manager and builds the response.
A repository serves one aggregate. A model keeps casts and relations, and its query scopes move to the repository.
A `Support/` class does one job. Split a manager when a method needs a dependency the other methods never touch.

> **Why?** A line count says nothing about cohesion: a long repository of one aggregate is fine, and a short class with two jobs is not.
