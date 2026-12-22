# Laravel codex

[![PHP](https://img.shields.io/badge/v8.5-blue?logo=php&labelColor=grey&logoColor=white)](https://www.php.net)
[![Laravel](https://img.shields.io/badge/v13-blue?logo=laravel&labelColor=grey)](https://laravel.com/docs)

---

## About

Rules for writing Laravel applications: how to use the framework's own features and how to structure an application
as modules. This file extends the [PHP developer codex](README.md); every rule there applies here too, and where
both speak about the same thing the Laravel form in this file wins.

Rules follow [RULE_FORMAT](RULE_FORMAT.md). IDs use the prefixes `LV` (framework) and `MA` (module architecture).
The agent version is `agent/rules/laravel.md` (framework rules) and `agent/rules/modules.md` (module architecture);
`bin/check-sync.php` checks both.

Target stack for all examples: PHP 8.5, Laravel 13, PHPUnit 13.

**Where the Laravel form replaces a codex rule**

| Codex rule | In a Laravel application |
|---|---|
| [Layered architecture](README.md#layered-architecture), [Directory tree](README.md#directory-tree) | [Module architecture](#module-architecture) |
| [Composite service](README.md#composite-service) | the module service: [Expose a module through its service](#expose-a-module-through-its-service) |
| [Inject the clock](README.md#inject-the-clock) | [Read time from the framework](#read-time-from-the-framework) |
| [Convert enums at the boundaries](README.md#convert-enums-at-the-boundaries) | [Map enums through the framework](#map-enums-through-the-framework) |
| [Validate at the presentation layer](README.md#validate-at-the-presentation-layer) | [Validate with form requests](#validate-with-form-requests) |
| [Build fixtures with builders](README.md#build-fixtures-with-builders) | [Build data with factories](#build-data-with-factories) |
| [Event subscriber naming](README.md#event-subscriber-naming) | suffix `Listener`: [Name jobs, listeners, and commands](#name-jobs-listeners-and-commands) |
| [Model without defaults](README.md#model-without-defaults), [Model without logic](README.md#model-without-logic), the `Model` suffix in [Class naming](README.md#class-naming) | they describe a data class in `Data/`; an Eloquent model in `Models/` follows [Keep models to mapping](#keep-models-to-mapping) |
| [Fetch-only repository](README.md#fetch-only-repository): `Manager::get()` as the one place that throws | the repository `findOneOrFail()` throws: [Look models up through the repository](#look-models-up-through-the-repository) |
| [Inject dependencies through the constructor](README.md#inject-dependencies-through-the-constructor): an interface for every Infrastructure dependency | an interface only at a boundary: [Write interfaces only at a boundary](#write-interfaces-only-at-a-boundary) |

---

## Table of contents

- [HTTP boundary](#http-boundary)
    * [Keep controllers thin](#keep-controllers-thin)
    * [Validate with form requests](#validate-with-form-requests)
    * [Read typed input](#read-typed-input)
    * [Write rules as arrays of rule objects](#write-rules-as-arrays-of-rule-objects)
    * [Map enums through the framework](#map-enums-through-the-framework)
    * [Authorize with policies](#authorize-with-policies)
    * [Shape responses with API resources](#shape-responses-with-api-resources)
    * [Return status codes by constant](#return-status-codes-by-constant)
    * [Look models up through the repository](#look-models-up-through-the-repository)
    * [Define routes declaratively](#define-routes-declaratively)
    * [Paginate every collection](#paginate-every-collection)
- [Eloquent](#eloquent)
    * [Keep models to mapping](#keep-models-to-mapping)
    * [Use model attributes instead of boilerplate](#use-model-attributes-instead-of-boilerplate)
    * [Cast dates to immutable](#cast-dates-to-immutable)
    * [Guard mass assignment](#guard-mass-assignment)
    * [Prevent N+1 queries](#prevent-n1-queries)
    * [Let the database do the work](#let-the-database-do-the-work)
    * [Stream large result sets](#stream-large-result-sets)
    * [Prefer collections and helpers](#prefer-collections-and-helpers)
    * [Query through the model](#query-through-the-model)
- [Transactions and side effects](#transactions-and-side-effects)
    * [Wrap the use case in a transaction](#wrap-the-use-case-in-a-transaction)
    * [Dispatch side effects after commit](#dispatch-side-effects-after-commit)
    * [Queue slow and external work](#queue-slow-and-external-work)
    * [Decouple modules with events](#decouple-modules-with-events)
    * [Name jobs, listeners, and commands](#name-jobs-listeners-and-commands)
    * [Keep the schedule in one file](#keep-the-schedule-in-one-file)
- [Container, config, and infrastructure](#container-config-and-infrastructure)
    * [Inject through the constructor](#inject-through-the-constructor)
    * [Read config, never env](#read-config-never-env)
    * [Inject values with contextual attributes](#inject-values-with-contextual-attributes)
    * [Pass the current user down](#pass-the-current-user-down)
    * [Call external APIs through the HTTP client](#call-external-apis-through-the-http-client)
    * [Cache with the framework primitives](#cache-with-the-framework-primitives)
    * [Defer and parallelize deliberately](#defer-and-parallelize-deliberately)
    * [Read time from the framework](#read-time-from-the-framework)
    * [Map errors outside controllers](#map-errors-outside-controllers)
    * [Log with placeholders and context](#log-with-placeholders-and-context)
- [Migrations and generators](#migrations-and-generators)
    * [Write safe migrations](#write-safe-migrations)
    * [Generate only global files](#generate-only-global-files)
    * [Generate model PHPDoc](#generate-model-phpdoc)
- [Testing](#testing)
    * [Test features through HTTP](#test-features-through-http)
    * [Build data with factories](#build-data-with-factories)
    * [Fake the edges, not the application](#fake-the-edges-not-the-application)
    * [Control time in tests](#control-time-in-tests)
    * [Test both sides of authorization](#test-both-sides-of-authorization)
    * [Write PHPUnit tests](#write-phpunit-tests)
- [Module architecture](#module-architecture)
    * [Group code by module](#group-code-by-module)
    * [Use the closed folder vocabulary](#use-the-closed-folder-vocabulary)
    * [Follow the call direction](#follow-the-call-direction)
    * [Return domain types from managers](#return-domain-types-from-managers)
    * [Type manager input](#type-manager-input)
    * [Separate entity managers from job services](#separate-entity-managers-from-job-services)
    * [Write interfaces only at a boundary](#write-interfaces-only-at-a-boundary)
    * [Expose a module through its service](#expose-a-module-through-its-service)
    * [Import only the public surface](#import-only-the-public-surface)
    * [Read models of lower modules only](#read-models-of-lower-modules-only)
    * [Keep dependencies one-way](#keep-dependencies-one-way)
    * [Publish events as completed facts](#publish-events-as-completed-facts)
    * [Let the writer own the table](#let-the-writer-own-the-table)
    * [Keep the shared module tiny](#keep-the-shared-module-tiny)
    * [Keep support classes pure](#keep-support-classes-pure)
    * [Wire a module in its provider](#wire-a-module-in-its-provider)
    * [Keep schema and tests global](#keep-schema-and-tests-global)
    * [Move without changing behaviour](#move-without-changing-behaviour)
    * [Split by responsibility, not by size](#split-by-responsibility-not-by-size)
- [Tooling](#tooling)
- [Sources](#sources)

---

## HTTP boundary

### Keep controllers thin
<!-- rule: LV1 -->

Always limit a controller action to three steps: take a form request, call one manager, wrap the result in a
resource. Max 10 lines per action. Never put queries, business `if`s, or `try/catch` in a controller.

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
public function store(Request $request): JsonResponse
{
    $data = $request->validate(['name' => 'required']);

    if (Tag::where('name', $data['name'])->exists()) {
        return response()->json(['error' => 'Exists.'], 409);
    }

    return response()->json(Tag::create($data), 201);
}
```

</td>
<td>

```php
public function store(TagCreateRequest $request): JsonResponse
{
    $tag = $this->manager->create(
        $request->string('name')->toString(),
    );

    return TagResource::make($tag)
        ->response()
        ->setStatusCode(Response::HTTP_CREATED);
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** A thin action can be read in one glance and its logic can be reused from a job or a command, because none of
> it lives in the HTTP layer.

### Validate with form requests
<!-- rule: LV2 -->

Always validate and authorize input in a `FormRequest`. Never call `Validator::make()` or `$request->validate()` in a
controller, and never read `$request->all()` or `$request->input()` past the boundary.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `$request->validate(['name' => 'required'])` | `public function store(TagCreateRequest $request)` |
| `$manager->handle($request->all())` | `$manager->handle($request->string('name')->toString())` |

> **Why?** A form request gives validation one home, runs before the action body, and keeps unvalidated keys from
> leaking into the application.

### Read typed input
<!-- rule: LV3 -->

Always read validated input with `validated()`, `safe()->only([...])`, or a typed accessor: `string()`, `integer()`,
`boolean()`, `date()`, `enum()`, `collect()`. Pass the validated array or typed values to the manager, never
unvalidated input.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `$request->input('per_page')` | `$request->integer('per_page')` |
| `$request->get('status')` | `$request->enum('status', StatusEnum::class)` |
| `$manager->create($request->all())` | `$manager->create($request->validated())` |

> **Why?** Typed accessors convert once at the boundary, so inner code works with `int`, `bool`, and enums instead of
> strings that happen to look like them.

### Write rules as arrays of rule objects
<!-- rule: LV4 -->

Always write validation rules as arrays, never pipe strings. Use `Rule::enum()`, `Rule::in()`, `Rule::unique()`,
`Rule::exists()`, `Rule::anyOf()`, and `Password::defaults()`; never build an `in:` string by hand. Put a reusable
check into a class in `Rules/`.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `'status' => 'in:' . implode(',', Status::values())` | `'status' => ['required', Rule::enum(StatusEnum::class)]` |
| `'email' => 'unique:users,email,' . $id` | `'email' => [Rule::unique('users')->ignore($id)]` |

> **Why?** Rule objects are checked by the IDE and static analysis and cannot be broken by a value that contains `,` or
> `|`.

### Map enums through the framework
<!-- rule: LV5 -->

Always let Laravel convert enums: validate with `Rule::enum()`, read with `$request->enum()`, cast on the model
(`AsEnumCollection::of()` for a list of cases), and type-hint the enum in a route for binding. Pass enum cases straight into `where`, `whereIn`, `update`, and `insert`.
Never map to `->value` by hand and never keep a `values()` helper for queries.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `->whereIn('status', array_column(StatusEnum::cases(), 'value'))` | `->whereIn('status', StatusEnum::cases())` |
| `in_array($value, StatusEnum::values(), strict: true)` | `StatusEnum::tryFrom($value) !== null` |
| `->where('status', StatusEnum::Active->value)` | `->where('status', StatusEnum::Active)` |

> **Why?** The framework already unwraps backed enums everywhere, so hand-written conversion is duplicate code that can
> drift from the enum.

### Authorize with policies
<!-- rule: LV6 -->

Always express permission checks as a `Policy` and call it through the form request's `authorize()`,
`->can('create', Post::class)` on the route for a check that needs no model, or `Gate::forUser($user)->authorize()`
where the model is loaded. Never write an inline role or permission `if` in a controller or manager. Link a module
model to its policy with `#[UsePolicy]`.

A check on a model runs in the manager, because the model is first loaded there and the controller has only the id
([LV9](#look-models-up-through-the-repository)). The manager passes the user it received
([LV30](#pass-the-current-user-down)) to `Gate::forUser()`; it calls the policy, so it is not an inline check. Never
call `Gate::authorize()` in a manager: it reads the user from the session guard. Never write `->can('update', 'post')`
on a route: without route model binding the gate gets the raw id, finds no policy, and denies everyone.

Narrowing a list to what the user may see is not an authorization check and stays in the manager
(`if (!$user->hasAllProjectAccess()) { $payload['user_id'] = $user->id; }` before the repository call): a policy
answers yes or no for one model and cannot filter a list.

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
if (!$user->hasRole('editor') && $post->user_id !== $user->id) {
    abort(403);
}
```

</td>
<td>

```php
// in the manager, after the repository loaded $post
Gate::forUser($user)->authorize('update', $post);

// on the route, for a check that needs no model
Route::post('/posts', StorePostController::class)
    ->can('create', Post::class);
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** A policy keeps the rule for one entity in one class, so a change in who may do what is one edit instead of a
> search through every controller.

### Shape responses with API resources
<!-- rule: LV7 -->

Always return JSON through a `JsonResource` or a resource collection. Never return a model, `->toArray()`, or
`response()->json($model)`. Use `whenLoaded()` for relations, `whenCounted()` for counts, and `when()` for optional
fields. A resource never runs a query.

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
return response()->json($product->load('brand'));
```

</td>
<td>

```php
return ProductResource::make($product);

// ProductResource
'brand' => BrandResource::make($this->whenLoaded('brand')),
'variants_count' => $this->whenCounted('variants'),
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** A resource is the single place where the public shape is decided, so a renamed column or a new hidden
> attribute does not silently change the API.

### Return status codes by constant
<!-- rule: LV8 -->

Always set non-`200` statuses explicitly with `Response::HTTP_*` constants: `201` through
`->response()->setStatusCode(Response::HTTP_CREATED)`, `204` through `response()->noContent()`. Never write a bare
number.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `response()->json($data, 201)` | `->response()->setStatusCode(Response::HTTP_CREATED)` |
| `response()->json(null, 204)` | `response()->noContent()` |

> **Why?** A named constant states the intent and can be searched for; `201` and `204` scattered through controllers
> cannot.

### Look models up through the repository
<!-- rule: LV9 -->

Always take the route key as `int $id` in the action and pass it to the manager; the manager loads the model through
the repository, which throws the not-found exception. Never type-hint a model in an action (route model binding) and
never call `findOrFail()` in a controller.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `public function show(Tag $tag)` | `public function show(int $id)` with `$this->manager->show($id)` |
| `public function show(int $id) { $tag = Tag::findOrFail($id); }` | `$this->repository->findOneOrFail($id)` in the manager |

> **Why?** One explicit lookup path covers every case, including a lookup that depends on who is asking, and the
> repository loads the relations the use case needs in the same query instead of a second one after binding. The cost
> is deliberate: no `scopeBindings()`, no route `->can()` on a model, no `#[Authorize]`, and no `missing()` handler.

### Define routes declaratively
<!-- rule: LV10 -->

Write every route out: HTTP method, path, controller action, name, and middleware. Don't use `Route::apiResource()`.
A resource controller holds the CRUD actions of its resource. Non-CRUD actions of one resource that call the same
manager may share a controller; an action that stands alone gets an invokable controller. Group routes with
`Route::prefix()->middleware()->group()`, and always register middleware aliases and global middleware in
`bootstrap/app.php`. Never put `#[Middleware]` or `#[Authorize]` on a controller: route middleware belongs to the
route file, and `#[Authorize]` needs a bound model, which [LV9](#look-models-up-through-the-repository) rules out.

```php
Route::prefix('v1/tags')
    ->name('tags.')
    ->middleware('auth:sanctum')
    ->group(function (): void {
        Route::get('', [TagController::class, 'index'])->middleware('can:tag_view')->name('index');
        Route::post('', [TagController::class, 'store'])->middleware('can:tag_create')->name('store');
        Route::post('{id}/archive', [TagStatusController::class, 'archive'])->middleware('can:tag_edit')->name('archive');
        Route::post('{id}/restore', [TagStatusController::class, 'restore'])->middleware('can:tag_edit')->name('restore');
        Route::get('options', TagOptionController::class)->name('options');
    });
```

> **Why?** One line per endpoint shows the whole surface of a module on one screen: method, path, action, name, and the
> permission it needs. `Route::apiResource()` hides the list behind a convention, and with a permission per action it
> grows `only()`, `parameters()`, and `middlewareFor()` calls that are harder to read than the routes they replace. A
> middleware attribute on the controller splits the answer to "what runs before this endpoint" over two files.

### Paginate every collection
<!-- rule: LV11 -->

Always return collections through `paginate()` or `cursorPaginate()` wrapped in a resource collection. Never return
an unbounded `get()` from an endpoint.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `TagResource::collection(Tag::query()->get())` | `TagResource::collection(Tag::query()->paginate($perPage))` |

> **Why?** An unbounded list works on day one and takes the endpoint down when the table grows.

---

## Eloquent

### Keep models to mapping
<!-- rule: LV12 -->

A model holds table mapping, a `casts()` method (never the `$casts` property), relations with return types, and
accessors built with `Attribute::make()`. Never put business logic, HTTP concerns, query scopes (`#[Scope]`,
`scopeX()`), or queries on other models into a model; a reusable query condition is a private method of the repository.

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
protected $casts = ['status' => ProductStatusEnum::class];

public function publish(): void
{
    $this->status = ProductStatusEnum::Published;
    $this->save();
    Http::post(config('storefront.url'), ['id' => $this->id]);
}
```

</td>
<td>

```php
protected function casts(): array
{
    return ['status' => ProductStatusEnum::class];
}

/** @return BelongsTo<Brand, $this> */
public function brand(): BelongsTo
{
    return $this->belongsTo(Brand::class);
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** A model that only maps data stays small and safe to load anywhere; behaviour in a manager can differ per use
> case and be tested without the model.

### Use model attributes instead of boilerplate
<!-- rule: LV13 -->

Use `#[UseFactory]`, `#[UsePolicy]`, `#[ObservedBy]`, `#[ScopedBy]`, and `#[CollectedBy]` on the model. Never
register the same thing in a service provider or override a method for it. `#[Table]`, `#[Fillable]`, `#[Hidden]`,
`#[Touches]`, and `#[WithoutTimestamps]` replace the matching properties; use one form across the project's models, never both.
Don't use `#[UseEloquentBuilder]`: a custom builder is a home for query methods, and those belong to the repository
([LV12](#keep-models-to-mapping), [LV20](#query-through-the-model)).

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
protected static function newFactory(): TagFactory
{
    return TagFactory::new();
}

// AppServiceProvider
Gate::policy(Tag::class, TagPolicy::class);
Tag::observe(TagObserver::class);
```

</td>
<td>

```php
#[UseFactory(TagFactory::class)]
#[UsePolicy(TagPolicy::class)]
#[ObservedBy(TagObserver::class)]
final class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use HasFactory;
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** The attribute sits on the class it configures, so opening the model shows everything attached to it; provider
> lines are invisible from there and easy to forget.

### Cast dates to immutable
<!-- rule: LV14 -->

Always cast date columns to `immutable_datetime` or `immutable_date`, and call `Date::use(CarbonImmutable::class)` in
`AppServiceProvider::boot()`. Never use mutable `Carbon`.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `'published_at' => 'datetime'` | `'published_at' => 'immutable_datetime'` |

> **Why?** A mutable date changed by `->addDay()` in one place changes the model attribute everywhere; an immutable one
> cannot. With `Date::use(CarbonImmutable::class)` a plain `datetime` cast already returns an immutable date, so the
> `immutable_` cast changes nothing at runtime: it states the intent on the model and keeps it if the global call is
> removed.

### Guard mass assignment
<!-- rule: LV15 -->

Always write through `create()`, `fill()`, or `update()` with validated data against an explicit `$fillable` list.
Never call `forceFill()` with request data and never call `Model::unguard()`.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `$tag->forceFill($request->all())->save()` | `$tag->fill($request->validated())->save()` |

> **Why?** An explicit fillable list is what stops a request from setting `is_admin` or `team_id`.

### Prevent N+1 queries
<!-- rule: LV16 -->

Always eager-load what the response needs in the repository with `with()`, `withCount()`, `withExists()`, or
`loadMissing()`, and constrain eager loads with closures. Code must stay correct under strict mode: no lazy loading
and no access to unselected attributes. Switch it on outside production in `AppServiceProvider::boot()` with
`Model::shouldBeStrict(!$this->app->isProduction())`.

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
$products = Product::query()->paginate();

// ProductResource
'brand' => $this->brand->name,
```

</td>
<td>

```php
$products = Product::query()
    ->with('brand:id,name')
    ->withCount('variants')
    ->paginate();
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** One lazy relation in a resource turns a page of 50 rows into 51 queries, and nothing fails until production
> load.

### Let the database do the work
<!-- rule: LV17 -->

Prefer a query that returns the answer over loading rows and computing in PHP: `exists()` instead of `count() > 0`,
`value()` and `pluck()` instead of hydrate-then-map, `withCount()` and `withSum()` instead of counting loops,
`whereRelation()`, `whereBelongsTo()`, `whereAny()`, and `whereLike()` instead of hand-written joins and `orWhere`
chains, and
`increment()`, `upsert()`, `updateOrCreate()`, `firstOrCreate()`, `insertOrIgnore()` instead of read-then-write.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `Tag::query()->where(...)->count() > 0` | `Tag::query()->where(...)->exists()` |
| `Tag::all()->map(fn (Tag $tag) => $tag->name)` | `Tag::query()->pluck('name')` |
| `$row = Stat::find($id); $row->hits++; $row->save();` | `Stat::query()->whereKey($id)->increment('hits')` |

> **Why?** The database does it in one round trip and atomically; the PHP version is slower and has a race between the
> read and the write.

### Stream large result sets
<!-- rule: LV18 -->

Always use `chunkById()` or `lazyById()` for anything unbounded: commands, jobs, exports. Never call `all()` or
`get()` and then loop. Use `cursor()` only when no relation is needed: it cannot eager-load, and on MySQL PDO still
buffers the whole raw result.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `foreach (Domain::all() as $domain)` | `foreach (Domain::query()->lazyById() as $domain)` |

> **Why?** `all()` loads the whole table into memory, so the command works in development and dies with the production
> data set.

### Prefer collections and helpers
<!-- rule: LV19 -->

Transform Eloquent results with collection methods (`map`, `filter`, `keyBy`, `groupBy`, `partition`, `sum`) and use
`Str::`, `Arr::`, `Number::`, and `Uri` instead of manual string and array plumbing.

**Exception:** a single native call (`array_key_exists()`, `str_contains()`, one `array_map()`) is not plumbing and
stays. Plumbing is a loop that builds a string or an array, or native calls nested in each other.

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
$byWarehouse = [];

foreach ($variants as $variant) {
    $byWarehouse[$variant->warehouse_id][] = $variant;
}
```

</td>
<td>

```php
$byWarehouse = $variants->groupBy('warehouse_id');
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** A named collection method says what happens to the data; a loop makes the reader work it out.

### Query through the model
<!-- rule: LV20 -->

Always start a query with `Model::query()`; inside a repository start from `$this->model->newQuery()`. Never use
`DB::table()` for a table that has a model. Use raw SQL only through `selectRaw()` or `whereRaw()` with bindings.

**Exception:** `DB::table()` stays for a reporting query with joins or a self-join alias that selects columns no
model has. An update that must not write `updated_at` runs inside `Model::withoutTimestamps(fn () => ...)`, which keeps
the model's table, connection, and casts.

A repository only reads ([fetch-only repository](README.md#fetch-only-repository)). Its base class is the
application's own, never a third-party repository package. A manager writes one row through the model
(`Product::query()->create()`, `$product->fill($data)->save()`, `$product->delete()`) and many rows through one statement
(`ProductTag::query()->where('product_id', $id)->delete()`). A write is the only query a manager builds; every read is a
repository method.

A query built on a relation (`$product->tags()->get()`, `$brand->products()->exists()`) is a read like any other and goes to
the repository; reading the loaded relation (`$product->tags`) is not a query. A policy follows the same rule: it injects
its own module's repository, or another module's service, through its constructor.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `DB::table('tags')->where('name', $name)->first()` | `Tag::query()->where('name', $name)->first()` |
| `->whereRaw("name = '$name'")` | `->whereRaw('LOWER(name) = ?', [$name])` |
| `$this->repository->create($payload)` | `Tag::query()->create($payload)` in the manager |

> **Why?** Going through the model keeps casts, scopes, and soft deletes applied, and bindings keep user input out of
> the SQL string.

---

## Transactions and side effects

### Wrap the use case in a transaction
<!-- rule: LV21 -->

Always open the transaction in the manager with the closure form `DB::transaction(function () { ... })`. Never call
`beginTransaction()` and `commit()` by hand. Use `lockForUpdate()` or `Cache::lock()` for row races.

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

> **Why?** The closure form cannot forget the rollback or the commit, and it retries on deadlock when asked to.

### Dispatch side effects after commit
<!-- rule: LV22 -->

Always dispatch an event, job, mail, or notification raised inside a transaction after the commit. Set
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

> **Why?** A job that starts before the commit reads rows that are not there yet, and one dispatched from a transaction
> that rolls back announces something that never happened.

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

---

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

Never call `env()` outside a config file. Inject values with `#[Config]`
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

---

## Migrations and generators

### Write safe migrations
<!-- rule: LV37 -->

Always create a migration with `php artisan make:migration` and a descriptive name. Never edit a merged migration.
When modifying a column, repeat every attribute it already has. Give every foreign key an index and an explicit
`onDelete` behaviour. A migration holds only the schema change of its task.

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
$table->string('name', 100)->change();
```

</td>
<td>

```php
$table->string('name', 100)
    ->nullable()
    ->default(null)
    ->comment('Display name')
    ->change();
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** `change()` rebuilds the column from the new definition only, so an attribute that is not repeated is silently
> dropped.

### Generate only global files
<!-- rule: LV38 -->

Use `php artisan make:migration`, `make:factory`, `make:seeder`, and `make:test` with `--no-interaction`. In a module
application, create controllers, requests, resources, managers, models, jobs, and commands directly in the module
folder by copying the nearest sibling.

> **Why?** `make:controller` and `make:model` write to `app/Http` and `app/Models`, which do not exist in a module
> application; the generated file lands outside every module.

### Generate model PHPDoc
<!-- rule: LV39 -->

Always regenerate model PHPDoc with the project's IDE-helper script after changing a model's columns or relations.
Never hand-write `@property` blocks. Declare what the generator cannot read from the schema (a `withCount()` alias, an
array shape, a relation that is never null) in the generator's config and let a hook of the generator write it; never
fix a generated docblock by hand.

> **Why?** Generated PHPDoc matches the schema; hand-written PHPDoc matches what someone remembered about it.

---

## Testing

### Test features through HTTP
<!-- rule: LV40 -->

Always test an endpoint through its route with `getJson()` or `postJson()` and assert with the named status
assertion (`assertCreated()`, `assertConflict()`, `assertForbidden()`, `assertUnprocessable()`; `assertStatus()` only
for a status that has none), `assertJsonPath()`, `assertJsonStructure()`, `assertDatabaseHas()`, and
`assertModelMissing()`. One test class per
endpoint or use case, mirrored under `tests/Feature/<Module>/`.

```php
public function testStoreWithDuplicateNameReturnsConflict(): void
{
    Tag::factory()->create(['name' => 'news']);

    $response = $this->actingAs($this->editor)->postJson('/api/v1/tags', ['name' => 'news']);

    $response->assertConflict();
    $this->assertDatabaseCount('tags', 1);
}
```

> **Why?** A feature test exercises routing, middleware, validation, the manager, and the database together, which is
> exactly what a structural refactoring must not break.

### Build data with factories
<!-- rule: LV41 -->

Always give every model a factory with named states, and build graphs with `for()`, `has()`, and `recycle()`. Never
insert rows by hand and never repeat attribute arrays across tests.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `Product::factory()->create(['status' => 1, 'published_at' => now()])` | `Product::factory()->published()->for($brand)->create()` |

> **Why?** A named state says why the row looks that way, and a new required column is added in one place instead of in
> every test.

### Fake the edges, not the application
<!-- rule: LV42 -->

Use the framework fakes: `Http::fake()` with `Http::preventStrayRequests()`, `Queue::fake()`, `Bus::fake()`,
`Event::fake()`, `Mail::fake()`, `Notification::fake()`, `Storage::fake()`, `Exceptions::fake()`, `Sleep::fake()`.
Mock only an interface in `Clients/`, plus the failure and race exceptions of TS6. Use the real database with the project's refresh trait and factories.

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
$repository = $this->mock(TagRepository::class);
$repository->shouldReceive('findAll')
    ->andReturn(collect([$tag]));
```

</td>
<td>

```php
Http::preventStrayRequests();
Http::fake([
    'storefront.test/*' => Http::response(status: 204),
]);

Tag::factory()->create(['name' => 'news']);
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** A mocked repository proves that the mock works; a real query against a test database proves that the feature
> works.

### Control time in tests
<!-- rule: LV43 -->

Always move the clock with `$this->travelTo()`, `$this->travel()`, or `$this->freezeTime()`. Never call `sleep()` and
never depend on the real time.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `sleep(2);` | `$this->travel(2)->seconds();` |

> **Why?** A frozen clock makes the test fast and gives the same result at midnight, on the last day of the month, and
> in CI.

### Test both sides of authorization
<!-- rule: LV44 -->

Always authenticate with `$this->actingAs()` and a factory user that holds the needed role or permission. Write one
test for the allowed case and one that ends in `assertForbidden()` for a user without it.

> **Why?** Only the forbidden case proves that the check exists; a suite of allowed cases still passes when the policy
> is deleted.

### Write PHPUnit tests
<!-- rule: LV45 -->

Always write tests as PHPUnit classes created with `php artisan make:test --phpunit`, using attributes
(`#[DataProvider]`, `#[Test]`). Never use docblock annotations or Pest.

> **Why?** One test framework and one syntax keep every test readable by every developer and every tool in the pipeline.

---

## Module architecture

A module application groups code by business capability under `app/Modules/`. These rules define what a module
contains, what it exposes, and what may depend on what. They follow the practices described in the
[sources](#sources) and name the places where this codex deliberately differs.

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
calls only managers. Repositories read and managers write ([Query through the model](#query-through-the-model));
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
> This is the [composite service](README.md#composite-service) of the codex, used as the module's public API.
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
> deliberately relaxes the DTO-only advice of the [sources](#sources).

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

---

## Tooling

A rule that a tool can check is checked by the tool in the project's quality gate; review covers what is left. These
are the tools and the settings that match this codex.

| Tool | Setting | Checks |
|---|---|---|
| [Pint](https://laravel.com/docs/pint) | preset `laravel` with the overrides below | formatting of the [PHP developer codex](README.md) |
| [Larastan](https://github.com/larastan/larastan) | `noEnvCallsOutsideOfConfig` (on by default) with `app/Modules/*/config` in `configDirectories` | [Read config, never env](#read-config-never-env) |
| Larastan | `noImplicitQueryBuilderCall: true` | `Model::query()` in [Query through the model](#query-through-the-model) |
| Larastan | `checkOctaneCompatibility: true`, for an application that runs on Octane | request state kept in a singleton |
| [phpstan-strict-rules](https://github.com/phpstan/phpstan-strict-rules), [dead-code-detector](https://github.com/shipmonk-rnd/dead-code-detector) | included in `phpstan.neon` | [Pass static analysis](README.md#pass-static-analysis), [Remove dead code](README.md#remove-dead-code) |
| [phpstan-disallowed-calls](https://github.com/spaze/phpstan-disallowed-calls) | the ban list below | `app()` in [Inject through the constructor](#inject-through-the-constructor), `auth()` in [Pass the current user down](#pass-the-current-user-down), `time()` and `date()` in [Read time from the framework](#read-time-from-the-framework), manual transactions in [Wrap the use case in a transaction](#wrap-the-use-case-in-a-transaction) |
| [Deptrac](https://deptrac.github.io/deptrac/) | per module: one layer for the public folders (`Contracts`, `Data`, `Enums`, `Events`, `Exceptions`), one for the models, resources, and rules, one for the rest; the ruleset lists which modules each module may use | [Import only the public surface](#import-only-the-public-surface), [Read models of lower modules only](#read-models-of-lower-modules-only), [Keep dependencies one-way](#keep-dependencies-one-way) |
| `Model::shouldBeStrict()` | switched on outside production, so the test suite runs under it | [Prevent N+1 queries](#prevent-n1-queries) |
| [Infection](https://infection.github.io/) | optional; managers and policies only, because feature tests make a full run slow | [Test both sides of authorization](#test-both-sides-of-authorization): a surviving mutant in a policy is a missing `403` test |

Pint's `laravel` preset differs from the codex in three places. Override them in `pint.json`:

```json
{
    "preset": "laravel",
    "rules": {
        "not_operator_with_successor_space": false,
        "cast_spaces": {"space": "none"},
        "declare_strict_types": true
    }
}
```

The ban list for phpstan-disallowed-calls, in `phpstan.neon`. `allowExceptIn` bans a call only in the listed folders.
Larastan resolves the `DB` facade to the connection, so the connection class is the one to name.

```neon
includes:
    - vendor/spaze/phpstan-disallowed-calls/extension.neon

parameters:
    disallowedFunctionCalls:
        -
            function: ['app()', 'resolve()']
            message: 'type-hint the dependency instead'
            allowExceptIn:
                - app/Modules/*/Controllers/*
                - app/Modules/*/Managers/*
                - app/Modules/*/Services/*
                - app/Modules/*/Repositories/*
                - app/Modules/*/Clients/*
        -
            function: 'auth()'
            message: 'take the user as an argument'
            allowExceptIn:
                - app/Modules/*/Managers/*
                - app/Modules/*/Services/*
                - app/Modules/*/Repositories/*
                - app/Modules/*/Clients/*
                - app/Modules/*/Rules/*
        -
            function: ['time()', 'date()']
            message: 'use now()'

    disallowedStaticCalls:
        -
            method: 'Illuminate\Support\Facades\App::make()'
            message: 'type-hint the dependency instead'
            allowExceptIn:
                - app/Modules/*/Controllers/*
                - app/Modules/*/Managers/*
                - app/Modules/*/Services/*
                - app/Modules/*/Repositories/*
                - app/Modules/*/Clients/*
        -
            method: 'Illuminate\Support\Facades\Auth::*()'
            message: 'take the user as an argument'
            allowExceptIn:
                - app/Modules/*/Managers/*
                - app/Modules/*/Services/*
                - app/Modules/*/Repositories/*
                - app/Modules/*/Clients/*
                - app/Modules/*/Rules/*
        -
            method:
                - 'Carbon\Carbon::now()'
                - 'Carbon\CarbonImmutable::now()'
                - 'Illuminate\Support\Carbon::now()'
            message: 'use now()'
        -
            method:
                - 'Illuminate\Database\Connection::beginTransaction()'
                - 'Illuminate\Database\Connection::commit()'
                - 'Illuminate\Database\Connection::rollBack()'
            message: 'use the closure form DB::transaction()'
```

Deptrac sees imports, not queries: it cannot tell a read of another module's model from a write, so
[Let the writer own the table](#let-the-writer-own-the-table) stays a review rule. Generate `deptrac.yaml` from the
module folders, so a new module is covered without a hand edit.

---

## Sources

Laravel documents no module structure, so the module rules rest on talks and articles by practitioners.

- Wendell Adriel, [Modular Monoliths: Creating Real Boundaries Before Reaching for Microservices](https://wendelladriel.com/blog/modular-monoliths-creating-real-boundaries-before-reaching-for-microservices)
  (2026): public contracts and internal implementation, calls for answers and events for facts, table and transaction
  ownership, a small shared kernel.
- Steve McDougall, [Building modular systems in Laravel](https://www.juststeveking.com/articles/building-modular-systems-in-laravel-a-practical-guide/)
  (2025): Laravel-style folders inside a module, a service behind an interface as the cross-module contract, modules
  by business domain.
- Mateus Guimarães, [Unveiling the Modular Monolith](https://speakerdeck.com/mateusjatenee/unveiling-the-modular-monolith-laracon-eu-2024)
  (Laracon EU 2024): grouping by context, data classes as contracts, module services and events.
- Mohamed Said, [Modular Monolith in Laravel: Enforcing Bounded Contexts Without a Framework](https://msaied.com/articles/modular-monolith-in-laravel-enforcing-bounded-contexts-without-a-framework)
  (2026): contracts, events, and the container as the only channels between modules.
- [avosalmon/modular-monolith-laravel](https://github.com/avosalmon/modular-monolith-laravel) (Laracon Online 2022):
  a module may depend on other modules' `Contracts/` and nothing else.
- Kirsten Westeinde, [Deconstructing the Monolith](https://shopify.engineering/deconstructing-monolith-designing-software-maximizes-developer-productivity)
  (Shopify, 2019): move files first, isolate behind public APIs second, enforce last.

**Where this codex deliberately differs**

- Eloquent models, resources, and validation rules cross a module boundary downward and read-only
  ([Read models of lower modules only](#read-models-of-lower-modules-only)); the sources allow data classes only.
- Migrations, factories, and tests stay global ([Keep schema and tests global](#keep-schema-and-tests-global));
  several sources keep them inside each module.
- Modules use Laravel's own folder names and a fixed call direction
  ([Follow the call direction](#follow-the-call-direction)) instead of `Application/Domain/Infrastructure/Presentation`
  folders.
