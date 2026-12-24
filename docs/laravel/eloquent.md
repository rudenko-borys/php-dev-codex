# Laravel: Eloquent

Part of the [Laravel codex](README.md); the [index](../../README.md#rules) lists every rule.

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

A repository only reads ([fetch-only repository](../core/architecture.md#fetch-only-repository)). Its base class is the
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
