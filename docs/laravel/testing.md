# Laravel: testing

Part of the [Laravel codex](README.md); the [index](../../README.md#rules) lists every rule.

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
