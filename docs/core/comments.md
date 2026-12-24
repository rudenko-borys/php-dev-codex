# Comments

Part of the [PHP developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Comments

### Eliminate redundant PHPDoc
<!-- rule: CO1 -->

Don't add PHPDoc to methods that are already fully type-hinted.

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
/**
 * @param string $email
 *
 * @return Notification
 */
function send(string $email): Notification {
    // ...
}
```

</td>
<td>

```php
function send(string $email): Notification {
    // ...
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** To reduce maintenance debt and cognitive load. If PHPDoc does not add any additional information, it merely
> duplicates the information already provided.

### Document array element types with PHPDoc
<!-- rule: CO2 -->

Add PHPDoc to describe element types when using `arrays` or `Collections` as arguments, properties, or return
types. Use `list<T>` for sequential arrays, `array<K, V>` for maps, and `array{...}` shapes for fixed keys.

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
public function getProducts(): Collection;

public function findByIds(array $ids): array;
```

</td>
<td>

```php
/**
 * @return Collection<int, Product>
 */
public function getProducts(): Collection;

/**
 * @param list<int> $ids
 *
 * @return array<int, Product>
 */
public function findByIds(array $ids): array;
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** IDEs use this information to provide auto-completion and type warnings.

### Follow commenting standards
<!-- rule: CO3 -->

Use the right comment syntax depending on what you are documenting.

- Use multi-line `/** */` comments for method, property, and class annotations.
- Use single-line `/** @var Class $object */` comments for local variables if type is missing in vendor code.
- Use `//` for single line comments.
- Don't use `/* */` or `#` comments at all.
- Never leave commented-out code. If code is no longer needed, delete it. Use VCS to revert if needed.

> **Why?** Consistent comment styles make code easier to read and process with tooling.

### Refactor instead of explaining
<!-- rule: CO4 -->

Prefer code refactoring over lazy commenting to explain its behavior. Code that explains itself needs no comments.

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
// Check if the user is a product manager
if (
    $user->getRole() === RoleEnum::Manager
    && $user->hasSpecialAccess()
    && $user->isAllowedToManageProducts()
    && $user->isActive()
) {
    // ...
}
```

</td>
<td>

```php
if ($this->isProductManager($user)) {
    // ...
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** Comments that explain "how" code works are technical debt. They create a maintenance burden where every
> future change to the logic requires a corresponding update to the comment to prevent misleading information.

### Don't commit TODO comments
<!-- rule: CO5 -->

Never commit `TODO`, `FIXME`, or `XXX` comments. Either do the work in the same change, or create an issue and
reference nothing in the code.

| ❌ Wrong:                                    | ✅ Right:                                   |
|---------------------------------------------|--------------------------------------------|
| `// TODO: handle timeouts`                  | handle timeouts, or open `JIRA-456`        |

> **Why?** A `TODO` is a bug report that no tracker shows, no sprint plans, and no one is assigned to.

### Remove dead code
<!-- rule: CO6 -->

Delete unused classes, methods, parameters, and properties in the same change that makes them unused. Don't keep
code "in case", don't guard it with a feature flag that is never enabled, and don't deprecate what has no external
consumer.

> **Why?** Dead code is read, searched, refactored, and tested like live code, but delivers nothing. Version control
> keeps it if it is ever needed again.
