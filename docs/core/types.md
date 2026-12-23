# Types and comparisons

Part of the [PHP developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Types and comparisons

### Enable strict typing
<!-- rule: TC1 -->

Every PHP script must include the `declare(strict_types=1);` directive as the very first statement in the file.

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
<?php

namespace App\Entity;

class User
{
    // ...
}
```

</td>
<td>

```php
<?php

declare(strict_types=1);

namespace App\Entity;

class User
{
    // ...
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** To ensure type integrity across the application and to prevent type coercion bugs that are hard to detect.

### Use strict comparison operators
<!-- rule: TC2 -->

Always use strict comparison operators (`===` and `!==`) instead of loose operators (`==` and `!=`). If a type-agnostic
comparison is required, perform an explicit cast on both operands (e.g., `(string)$a === (string)$b`) before comparing
with the strict operator.

For `in_array()`, always set the third parameter (`$strict`) to `true` to ensure elements are checked for both value
and type.

| ❌ Wrong:                       | ✅ Right:                                     |
|--------------------------------|----------------------------------------------|
| `$value == null`               | `$value === null`                            |
| `in_array($needle, $haystack)` | `in_array($needle, $haystack, strict: true)` |

> **Why?** To prevent bugs caused by unexpected type conversion and to ensure the application is secure against
> type-juggling attacks.

### Comparison order
<!-- rule: TC3 -->

Put static value (`true`, `false`, `null`, `enum`) in the right of comparison operator.

| ❌ Wrong:          | ✅ Right:          |
|-------------------|-------------------|
| `null === $value` | `$value === null` |

> **Why?** "Yoda conditions" exist to catch an accidental `=` instead of `==`, which strict types and the rule
> [Avoid assignments in conditions](control-flow.md#avoid-assignments-in-conditions) already prevent. Natural reading order
> (`$value === null`) is what the sentence "value is null" sounds like.

### Compare booleans directly
<!-- rule: TC4 -->

Don't perform identity comparisons against `true` or `false` when a variable is already of type `boolean`.

| ❌ Wrong:                   | ✅ Right:          |
|----------------------------|-------------------|
| `return $valid === true;`  | `return $valid;`  |
| `return $valid === false;` | `return !$valid;` |

**Exception:** when a variable is not strictly `boolean`.

```php
return preg_match($pattern, $value) === 1;
```

> **Why?** To reduce complexity.

### Check things explicitly
<!-- rule: TC5 -->

Use only functions and conditions that match the exact intent of the check. Never use `empty()`: it treats `null`,
`false`, `0`, `0.0`, `'0'`, `''`, and `[]` as the same thing. Compare against the exact value you mean.

| ❌ Wrong:             | ✅ Right:                                  |
|----------------------|-------------------------------------------|
| `empty($value)`      | `$value === null` (or `$value === ''`)     |
| `!empty($array)`     | `$array !== []`                           |
| `!empty($items)`     | `count($items) > 0` (for `Countable`)     |
| `strlen($value) > 0` | `$value !== ''`                           |
| `if ($user)`         | `if ($user !== null)`                     |

Apply this even when the variable can only ever hold one of the conflated values.

> **Why?** Loose checks hide which case the code expects (`'0'` is a valid value, `0` is a valid count). Explicit
> checks document the intent, survive a type change of the variable, and are what static analysis can verify.

### Avoid mixed and untyped arrays
<!-- rule: TC6 -->

Declare a precise type for every parameter, property, class constant, and return value. Never use `mixed`. Use `never` as the
return type of a method that always throws. A bare `array` is not a precise type either: give it an element type in
PHPDoc, see [Document array element types with PHPDoc](comments.md#document-array-element-types-with-phpdoc).

| ❌ Wrong:                           | ✅ Right:                                                |
|------------------------------------|---------------------------------------------------------|
| `function handle(mixed $payload)`  | `function handle(OrderModel $payload)`                  |
| `function fail(string $message): void` | `function fail(string $message): never`             |
| `private const GRAMS_IN_KILOGRAM = 1000;` | `private const int GRAMS_IN_KILOGRAM = 1000;`    |

**Exception:** `mixed` in a generic boundary that really accepts anything (a serializer, a cache adapter), documented
with a PHPDoc that narrows it where possible. The same holds for a signature the framework dictates
(`ValidationRule::validate(string $attribute, mixed $value, Closure $fail)`), a generic callback documented with
`@template`, and raw external input (a queue payload, a decoded response) before it is validated or narrowed.

> **Why?** Static analysis can only verify what is declared. `mixed` turns every consumer into a guess and hides
> type errors until runtime.

### Pass static analysis
<!-- rule: TC7 -->

Code must pass [PHPStan](https://phpstan.org) 2 at the level configured in the project (`max`, i.e. level `10`,
for new projects) with zero errors and zero new baseline entries. Resolve a reported error in this order:

1. Fix the code (add the missing type, the `null` check, the return type).
2. If the untyped value comes from vendor code, narrow it with a real check that PHPStan understands:
   `if (!$result instanceof Product) { throw new UnexpectedValueException(...); }`. Fall back to `/** @var */`
   only when a check is impossible (see [Follow commenting standards](comments.md#follow-commenting-standards)).
3. If the vendor's own PHPDoc is wrong, add a stub (`phpstan/stubs/*.stub`) for that class instead of ignoring
   every call site.
4. `@phpstan-ignore` is allowed only for a confirmed PHPStan or vendor bug, with the identifier and a link to the
   issue on the same line: `// @phpstan-ignore method.notFound (https://github.com/phpstan/phpstan/issues/1234)`.

| ❌ Wrong:                                                    | ✅ Right:                                                       |
|-------------------------------------------------------------|----------------------------------------------------------------|
| `/** @phpstan-ignore-next-line */ $order->ship();`          | `if ($order !== null) { $order->ship(); }`                      |
| `/** @var Product $product */ $product = $client->fetch();` | `$product = $client->fetch(); if (!$product instanceof Product) { throw ...; }` |

> **Why?** The analyser is the only reviewer that checks every call site on every change. A suppressed error is a
> bug with a comment on it, while a runtime check narrows the type for PHPStan and protects production at the same
> time.
