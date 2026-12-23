# Laravel: HTTP boundary

Part of the [Laravel codex](README.md); the [index](../../README.md#rules) lists every rule.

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
([LV30](infrastructure.md#pass-the-current-user-down)) to `Gate::forUser()`; it calls the policy, so it is not an inline check. Never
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
