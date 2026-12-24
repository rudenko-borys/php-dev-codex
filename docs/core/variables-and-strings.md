# Variables, parameters, and strings

Part of the [PHP developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Variables and parameters

### Avoid unnecessary variables
<!-- rule: VP1 -->

Avoid temporary variables when they don't clarify the code.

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
function getValue(): int
{
    // ...

    $value = $this->get();

    return $value;
}

function isEditable(Product $product): bool
{
    $editable = !$product->isLocked();

    return $editable;
}
```

</td>
<td>

```php
function getValue(): int
{
    // ...

    return $this->get();
}

function isEditable(Product $product): bool
{
    return !$product->isLocked();
}
```

</td>
        </tr>
    </tbody>
</table>

**Exception:** use variables when they improve readability or help explain a complex condition.

```php
function canModify(Product $product): bool
{
    $rightsGranted = $this->isAdmin() || $this->isOwner($product);
    $productEditable = $this->isNew($product) && !$this->isLocked($product);

    return $rightsGranted && $productEditable;
}
```

> **Why?** Extra variables add noise, but useful variables can make the code easier to understand.

### Don't reuse variables for different states
<!-- rule: VP2 -->

Don't assign different states or representations of a value to the same variable. Introduce a new, descriptive variable
for each state.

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
$name = 'John';
$name = sprintf('%s %s', $name, $lastName);
$name = preg_replace($pattern, '', $name);
```

</td>
<td>

```php
$name = 'John';
$fullName = sprintf('%s %s', $name, $lastName);
$filteredFullName = preg_replace($pattern, '', $fullName);
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** Reusing a variable for different states hides the data flow and makes the code harder to follow and debug.

### Reduce function parameters
<!-- rule: VP3 -->

The maximum number of function parameters should be three. Every parameter you add to a function signature makes that
function harder to understand. If more parameters are needed, group them into a dedicated object.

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
function createUser(
    string $name,
    string $email,
    int $age,
    string $country,
): User {
    // ...
}
```

</td>
<td>

```php
function createUser(UserCreateModel $model): User {
    // ...
}
```

</td>
        </tr>
    </tbody>
</table>

**Exception:** constructors that receive injected dependencies through promoted properties. Don't wrap dependencies
into a holder object. A specific service with more than five dependencies is doing too much and must be split; a
[composite service](architecture.md#composite-service) is exempt from that limit, because its only job is to hold the specific
services it delegates to.

> **Why?** Every parameter is one more thing the caller must order and remember. A named object turns the list into
> a documented structure, and the limit keeps the signature readable at the call site.

### Use named arguments
<!-- rule: VP4 -->

Use named arguments for:

1. Multiline method calls.
2. Any boolean argument.

You can skip named arguments when the method can be called on a single line and has no boolean argument.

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
$this->createUser($name, $email, true);
```

</td>
<td>

```php
$this->createUser(
    name: $name,
    email: $email,
    active: true,
);
```

</td>
        </tr>
    </tbody>
</table>

**Exception:** variadic parameters (`sprintf`, `max`, `array_merge`) cannot be named; pass them positionally. A boolean
that is the value a query builder condition compares with (`->where('is_active', true)`) also stays positional: naming
it would give `operator: true`.

> **Why?** Named arguments document the meaning of each value at the call site, especially for booleans and long
> argument lists.

### Name numbers and complex regexes
<!-- rule: VP5 -->

Extract magic numbers used in formulas into named constants. Apply the same approach to complex regular expressions,
unless the variable name already explains the regex purpose.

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
$weightKg = $weightGrams / 1000;
```

</td>
<td>

```php
$weightKg = $weightGrams / self::GRAMS_IN_KILOGRAM;
```

</td>
        </tr>
        <tr>
<td>

```php
preg_match('/^\+?[1-9]\d{7,14}$/', $phone);
```

</td>
<td>

```php
preg_match(self::E164_PHONE_PATTERN, $phone);
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** Named constants make formulas self-explanatory and prevent the meaning of a value from being lost.

### Avoid flag arguments
<!-- rule: VP6 -->

Never add a `bool` parameter that switches a method between two behaviours. Split the method in two, or pass an enum
when there are more than two modes.

| ❌ Wrong:                                      | ✅ Right:                                              |
|-----------------------------------------------|-------------------------------------------------------|
| `render(Template $template, bool $asPdf)`     | `renderHtml(Template $template)` / `renderPdf(Template $template)` |
| `export(Report $report, bool $compressed)`    | `export(Report $report, ExportFormatEnum $format)`    |

**Exception:** a boolean that is data, not a mode (`active: true` as a field value), passed as a named argument.

> **Why?** A flag means the method does two things. The caller has to read the implementation to learn which, and
> every new flag doubles the paths to test.

### Avoid output arguments
<!-- rule: VP7 -->

Return results; never mutate an argument to pass data back to the caller. Don't use `&` references, and don't pass a
model into a method only to have it filled.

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
function fillTotals(Order $order, array &$totals): void
{
    $totals['net'] = $order->getNet();
}
```

</td>
<td>

```php
function calculateTotals(Order $order): OrderTotals
{
    return new OrderTotals(net: $order->getNet());
}
```

</td>
        </tr>
    </tbody>
</table>

**Exception:** `preg_match()` and other built-ins that have no alternative; wrap them if used more than once.

> **Why?** A reader expects data to flow in through arguments and out through the return value. An argument that
> changes after the call is a hidden second return.

### Use null-safe operators
<!-- rule: VP8 -->

Use `?->` to call through a nullable value and `??` to supply a default, instead of nested `if` checks or the
ternary with `isset`.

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
$email = $user !== null ? $user->getEmail() : null;
```

</td>
<td>

```php
$email = $user?->getEmail();
```

</td>
        </tr>
        <tr>
<td>

```php
$limit = isset($options['limit']) ? $options['limit'] : 10;
```

</td>
<td>

```php
$limit = $options['limit'] ?? 10;
```

</td>
        </tr>
        <tr>
<td>

```php
if ($order !== null) {
    $id = $order->getId();
} else {
    $id = self::NONE;
}
```

</td>
<td>

```php
$id = $order?->getId() ?? self::NONE;
```

</td>
        </tr>
    </tbody>
</table>

**Exception:** don't chain `?->` more than twice; a long nullable chain is a sign that the data should be fetched
by a dedicated method instead.

> **Why?** The operators express "maybe absent" in one token and remove a branch that exists only for `null`.

### Use array search functions
<!-- rule: VP9 -->

Use `array_find()`, `array_find_key()`, `array_any()`, `array_all()`, `array_first()`, and `array_last()` instead of
a `foreach` that searches and breaks, or `reset()`/`end()` tricks to reach the first or last element.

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
foreach ($items as $item) {
    if ($item->isActive()) {
        return $item;
    }
}

return null;
```

</td>
<td>

```php
return array_find($items, static fn (Item $item) => $item->isActive());
```

</td>
        </tr>
        <tr>
<td>

```php
foreach ($orders as $order) {
    if ($order->isOverdue()) {
        return true;
    }
}

return false;
```

</td>
<td>

```php
return array_any($orders, static fn (Order $order) => $order->isOverdue());
```

</td>
        </tr>
        <tr>
<td>

```php
$first = reset($rows);
```

</td>
<td>

```php
$first = array_first($rows);
```

</td>
        </tr>
    </tbody>
</table>

Use `in_array($needle, $haystack, strict: true)` for a plain membership test; `array_any` is for a predicate.
`array_first()` and `array_last()` return `null` for an empty array where `reset()` and `end()` returned `false`:
update a check that compared the result with `false`.

> **Why?** The function name states the intent (find one, check any, check all) that a loop with a `break` forces the
> reader to reconstruct, and there is no loop variable or flag left behind.

### Pipe chains of nested calls
<!-- rule: VP10 -->

Use the pipe operator `|>` when three or more calls are nested and every step takes the previous result as its only
argument: write each step as a first-class callable on its own line. Never wrap a step in a closure only to make it fit
the pipe, and never pipe two calls.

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
$slug = rawurlencode(mb_strtolower(mb_trim($title)));
```

</td>
<td>

```php
$slug = $title
    |> mb_trim(...)
    |> mb_strtolower(...)
    |> rawurlencode(...);
```

</td>
        </tr>
        <tr>
<td>

```php
$path = $value
    |> mb_trim(...)
    |> mb_strtolower(...)
    |> (static fn(string $path): string => mb_rtrim($path, '/'));
```

</td>
<td>

```php
$path = mb_rtrim(mb_strtolower(mb_trim($value)), '/');
```

</td>
        </tr>
    </tbody>
</table>

**Exception:** a chain where a step needs a second argument stays nested, as in the second row.

> **Why?** A pipe reads top to bottom in the order the calls run, while nested calls read inside out. A closure wrapper
> adds more noise than the nesting it removes, and an IDE conversion can silently swap a step for another callable.

### Mark secret parameters as sensitive
<!-- rule: VP11 -->

Always add `#[SensitiveParameter]` to a parameter that carries a password, token, API key, or other secret.

| ❌ Wrong: | ✅ Right: |
|---|---|
| `public function login(string $email, string $password): Session` | `public function login(string $email, #[SensitiveParameter] string $password): Session` |

> **Why?** A stack trace prints the arguments of every frame, so an exception thrown below the call writes the secret to
> the log and the error tracker. With the attribute PHP prints a `SensitiveParameterValue` object instead.

## Strings and formatting

### Use quotes properly
<!-- rule: SF1 -->

Use single quotes for strings by default. Use double quotes only when the string contains single quotes or requires
escape characters such as `\n`. Never embed variables directly in strings - use `sprintf` instead.

| ❌ Wrong:                    | ✅ Right:                      |
|-----------------------------|-------------------------------|
| `"Hello, World!"`           | `'Hello, World!'`             |
| `'It\'s a beautiful day'`   | `"It's a beautiful day"`      |
| `'First line\nSecond line'` | `"First line\nSecond line"`   |
| `"Hello $name!"`            | `sprintf('Hello %s!', $name)` |

**Exception:** PSR-3 log messages use `{placeholder}` tokens with a context array, never `sprintf`:
`$this->logger->error('User {id} not found', ['id' => $id]);`.

> **Why?** To keep quotes usage consistent. Single quotes signal that the string is plain text - no variables, no
> escape sequences - making it faster to read and safer to edit. Log placeholders keep the message searchable and the
> context structured.

### Prefer sprintf for string concatenation
<!-- rule: SF2 -->

Use formatted templates (`sprintf`) to ensure that data injection is explicit and easy to trace during debugging.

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
$url = '/v1/templates/' . $template->getTemplateFamily()->getId() . '/ingredients?' . http_build_query($queryParams);
```

</td>
<td>

```php
$url = sprintf(
    '/v1/templates/%s/ingredients?%s',
    $template->getTemplateFamily()->getId(),
    http_build_query($queryParams),
);
```

</td>
        </tr>
    </tbody>
</table>

**Exception:** PSR-3 log messages (see [Use quotes properly](#use-quotes-properly)).

> **Why?** To separate the string template from its values, making long strings easier to read.

### Add trailing comma
<!-- rule: SF3 -->

Always add a trailing comma in multiline arrays, objects, functions, etc.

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
public function create(
    ProductCreateModel $model,
    User $user
): Product {
    $data = [
        'name' => $model->name,
        'type' => $model->type
    ];

    // ...
}
```

</td>
<td>

```php
public function create(
    ProductCreateModel $model,
    User $user,
): Product {
    $data = [
        'name' => $model->name,
        'type' => $model->type,
    ];

    // ...
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** This leads to cleaner git diffs and simplifies adding and removing items.
