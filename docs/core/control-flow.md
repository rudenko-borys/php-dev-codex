# Control flow

Part of the [PHP developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Control flow

### Prefer match expressions
<!-- rule: CF1 -->

Use `match` instead of `switch` to simplify conditional logic and reduce the "cognitive load" required to read the code.
Unlike the `switch` statement, which is used for executing blocks of code, `match` is an expression that returns a
value.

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
switch ($statusCode) {
    case 200:
    case 300:
        $message = null;

        break;
    case 400:
        $error = $this->getErrorMessage();

        if ($error !== null) {
            $message = $error;
        } else {
            $message = 'bad request';

            $this->logger->error('bad request');
        }

        break;
    case 500:
        $message = 'server error';

        break;
    default:
        $message = 'unknown status code';

        break;
}
```

</td>
<td>

```php
$message = match ($statusCode) {
    200, 300 => null,
    400 => $this->getBadRequestMessage(),
    500 => 'server error',
    default => 'unknown status code',
};
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** `match` compares strictly, returns a value instead of assigning in every branch, and throws
> `UnhandledMatchError` for an unexpected subject instead of silently falling through, so a missing case cannot go
> unnoticed.

### Avoid assignments in conditions
<!-- rule: CF2 -->

Don't perform assignments within conditional statements. All variable assignments must be completed as independent
statements before the condition is evaluated.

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
if (
    ($action = $process->getAction()) !== null 
    && ($result = $action->getResult()) !== null
) {
    return $result->getData();
}

// ...
```

</td>
<td>

```php
$action = $process->getAction();
$result = $action?->getResult();

if ($result !== null) {
    return $result->getData();
}

// ...
```

</td>
        </tr>
    </tbody>
</table>

**Exception:** in a while loop condition.

> **Why?** Assignments in conditions perform two distinct actions (assignment and comparison) in a single line, making
> the code harder to read, maintain, and debug.

### Avoid unnecessary nesting
<!-- rule: CF3 -->

Avoid nested conditions when a single condition is enough.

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
if ($first) {
    if ($second) {
        do();
    }
}
```

</td>
<td>

```php
if ($first && $second) {
    do();
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** To reduce code complexity. Nested conditions are harder to read and reason about.

### Keep if statements simple
<!-- rule: CF4 -->

Keep every `if` short and flat. Apply these in order:

- Replace `if`/`else` that only picks a value with a ternary or a `match`.
- Use `match (true)` instead of an `if`/`elseif` chain when there are three or more branches; extract each branch
  body into a method so that every arm is a single call.
- Return early from guard clauses (`if (!$condition) { return ...; }`) instead of wrapping the rest of the method in
  the `if`.
- Invert heavy blocks: when the `if` body is longer than its `else`, reverse the condition so the long path is the
  top-level code.
- Never nest deeper than two levels; extract a method instead. A loop counts as a level: a `foreach` in a `foreach`
  with an `if` inside is three.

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
if ($condition) {
    return $value;
} else {
    return null;
}
```

</td>
<td>

```php
return $condition ? $value : null;
```

</td>
        </tr>
        <tr>
<td>

```php
if ($first) {
    // a lot of code
    // ...
    // ...
} elseif ($second) {
    // a lot of code
    // ...
    // ...
} else {
    // a lot of code
    // ...
    // ...
}
```

</td>
<td>

```php
match (true) {
    $first => $this->doFirst(),
    $second => $this->doSecond(),
    default => $this->doDefault(),
};
```

</td>
        </tr>
        <tr>
<td>

```php
if ($condition) {
    // a lot of code
    // ...
    // ...

    return $result;
}

return null;
```

</td>
<td>

```php
if (!$condition) {
    return null;
}

// a lot of code
// ...
// ...

return $result;
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** Simpler control flow is easier to read, test, and maintain.
