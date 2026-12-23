# Classes, enums, and exceptions

Part of the [PHP developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Classes and methods

### Control scope via visibility
<!-- rule: CM1 -->

Adhere to the principle of least privilege by applying the most restrictive access modifier to all class members.

- Use `private` for all internal implementation details.
- Use `protected` only when a member is intended to be accessible by, or overridable in, subclasses.
- Use `public` exclusively for members called from outside the class.

> **Why?** Restrictive visibility limits the scope of changes and allows the IDE to detect unused methods and
> properties.

### Write small and understandable methods
<!-- rule: CM2 -->

To minimize a cognitive load, favor small, encapsulated methods that are easy to reason about. Implement
self-explanatory logic by utilizing expressive naming conventions that communicate the method's intent clearly.

To prevent "God Methods", maintain a maximum threshold of `50` lines per function.

**Exception:** in cases of high-density declarative configuration (such as schema definitions or form layouts), where
line count increases due to structural complexity rather than procedural logic.

> **Why?** Small, well-named methods are easier to read, test, and reuse.

### Use immutable dates
<!-- rule: CM3 -->

All date and time operations must utilize `DateTimeImmutable` instead of `DateTime`.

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
$startedAt = new DateTime();

$finishedAt = clone $startedAt;
$finishedAt->modify('+1 day');
```

</td>
<td>

```php
$startedAt = $this->clock->now();

$finishedAt = $startedAt->modify('+1 day');
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** To ensure that the date remains constant across different layers of the application and to eliminate the
> need for "defensive cloning".

### Use readonly classes and properties
<!-- rule: CM4 -->

Prefer using `readonly` classes and properties.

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
final class Coordinates
{
    private float $latitude;

    private float $longitude;

    public function getLatitude(): float
    {
        return $this->latitude;
    }

    public function setLatitude(float $latitude): void
    {
        $this->latitude = $latitude;
    }

    public function getLongitude(): float
    {
        return $this->longitude;
    }

    public function setLongitude(float $longitude): void
    {
        $this->longitude = $longitude;
    }
}
```

</td>
<td>

```php
final readonly class Coordinates
{
    public function __construct(
        public float $latitude,
        public float $longitude,
    ) {
    }
}
```

</td>
        </tr>
    </tbody>
</table>

**Exception:** when a class requires internal state mutation (e.g., for memoization, caching, or tracking internal
lifecycle changes), and Models (DTOs) whose properties are filled from outside after construction (see
[Model without defaults](architecture.md#model-without-defaults)): a `readonly` property can only be initialised from inside its
class, so such models stay non-readonly. Classes the framework mutates after construction (a form request, a
queued job, a console command) and classes without instance state (only static methods or constants) stay
non-readonly too: there `readonly` changes nothing or breaks the framework.

When only one property needs internal mutation, drop `readonly` from the class, mark every other property `readonly`
one by one, and declare the mutating one with asymmetric visibility (`public private(set)`). A `readonly` class makes
every property readonly, so it cannot hold that property.

```php
final class Counter
{
    public private(set) int $hits = 0;

    public function __construct(public readonly string $name)
    {
    }

    public function hit(): void
    {
        $this->hits++;
    }
}
```

> **Why?** Readonly modifier prevents accidental mutation after initialization and disallows dynamic property creation.

### Make classes final
<!-- rule: CM5 -->

Declare every class `final` unless it is explicitly designed for extension (an `Abstract*` base or a Doctrine
entity). Prefer composition and interfaces over inheritance.

| ❌ Wrong:                      | ✅ Right:                              |
|-------------------------------|---------------------------------------|
| `class ProductManager`        | `final class ProductManager`          |
| `readonly class UserService`  | `final readonly class UserService`    |

**Exception:** classes a framework must subclass, and Doctrine entities while the project generates proxy classes
(a proxy extends the entity). With native lazy objects (`enableNativeLazyObjects(true)`, Doctrine ORM 3.4+ on
PHP 8.4+) no proxy class exists, and entities are `final` too.

> **Why?** A class that nobody extends has no hidden subclasses to break when it changes. Removing `final` later is
> free; adding it later breaks downstream code.

### Use constructor property promotion
<!-- rule: CM6 -->

Declare dependencies and constructor-initialised fields as promoted constructor properties. Don't duplicate a property
declaration and an assignment in the constructor body.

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
final class ProductService
{
    private ProductManager $manager;

    public function __construct(ProductManager $manager)
    {
        $this->manager = $manager;
    }
}
```

</td>
<td>

```php
final readonly class ProductService
{
    public function __construct(
        private ProductManager $manager,
    ) {
    }
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** One declaration instead of three keeps the dependency list in one place and makes a wrong assignment
> impossible.

### Order class members
<!-- rule: CM7 -->

Declare class members in this order, each group separated by one blank line:

1. Constants (`public`, then `protected`, then `private`)
2. Properties (non-promoted, same visibility order)
3. Constructor
4. Public methods
5. Protected methods
6. Private methods

Within a group, place a method directly below the first method that calls it (the "stepdown" order), so a reader
can go top to bottom.

> **Why?** A fixed order lets a reader find the public API without scanning, and the stepdown order reads like a
> newspaper: headline first, detail below.

### Separate commands from queries
<!-- rule: CM8 -->

A method either changes state and returns `void` (a command), or returns a value and changes nothing (a query).
Never both.

| ❌ Wrong:                                        | ✅ Right:                                                  |
|-------------------------------------------------|-----------------------------------------------------------|
| `function activate(User $user): bool` (saves, returns success) | `function activate(User $user): void` (throws on failure) |
| `function getOrCreate(string $key): Item`       | `find(string $key): ?Item` + `create(string $key): Item`  |

**Exception:** `create()` methods return the created entity, because the caller needs the generated identifier. This
covers `Manager::create()` and the composite service method that delegates to it; nothing else returns from a
command.

> **Why?** A caller of a query can call it any number of times without side effects, and a caller of a command knows
> that nothing else needs to be checked in the return value.

### Inject the clock
<!-- rule: CM9 -->

Never call `new DateTimeImmutable()`, `time()`, or `date()` inside a service. Inject `Psr\Clock\ClockInterface`
(Symfony `Clock` component) and call `$this->clock->now()`.

| ❌ Wrong:                                 | ✅ Right:                                  |
|------------------------------------------|-------------------------------------------|
| `$expiresAt = new DateTimeImmutable('+1 day');` | `$expiresAt = $this->clock->now()->modify('+1 day');` |
| `if (time() > $token->getExpiry())`      | `if ($this->clock->now() > $token->getExpiresAt())` |

**Exception:** timestamps set inside Doctrine lifecycle callbacks (`#[ORM\PrePersist]` in the entity itself), and
console output that only displays the time. A `createdAt` assigned to a model inside a service is not an exception;
it uses the clock.

> **Why?** A service that reads the system clock cannot be tested for "yesterday" or "at midnight". A `MockClock`
> makes every time-dependent test deterministic.

### Use attributes instead of annotations
<!-- rule: CM10 -->

Configure routes, Doctrine mappings, validation, and serialization with PHP 8 attributes (`#[Route]`, `#[ORM\Column]`,
`#[Assert\NotBlank]`). Never use `@Route` / `@ORM` docblock annotations.

| ❌ Wrong:                                 | ✅ Right:                                      |
|------------------------------------------|-----------------------------------------------|
| `/** @ORM\Column(type="string") */`      | `#[ORM\Column(type: Types::STRING)]`          |
| `/** @Route("/v1/products", methods={"GET"}) */` | `#[Route('/v1/products', methods: ['GET'])]` |

> **Why?** Attributes are real PHP syntax: the parser, the IDE, and static analysis validate them, while an
> annotation is a string that fails at runtime.

### Chain on new without extra parentheses
<!-- rule: CM12 -->

Call a method or access a property on a freshly created object directly: `new Foo()->bar()`. Never wrap the
constructor call in parentheses, and always keep the constructor's own parentheses even without arguments.

| ❌ Wrong:                                   | ✅ Right:                               |
|--------------------------------------------|----------------------------------------|
| `(new ArrayObject($items))->count()`       | `new ArrayObject($items)->count()`     |
| `(new Builder)->withName($name)->build()`  | `new Builder()->withName($name)->build()` |

> **Why?** Since PHP 8.4 the wrapping parentheses are noise, and the constructor parentheses keep `new Foo()` visually
> distinct from a constant or class reference.

### Mark overriding methods
<!-- rule: CM13 -->

Add `#[Override]` to every method that overrides a parent method or implements an interface method.

| ❌ Wrong:                                  | ✅ Right:                                               |
|-------------------------------------------|--------------------------------------------------------|
| `public function supports(...): bool` in a voter | `#[Override]` above `public function supports(...): bool` |

> **Why?** When the parent method is renamed or removed, PHP stops with an error instead of leaving a method that
> nothing calls. The attribute also shows a reader that the signature is not the class's own to change.

## Enums

### Use backed enums for persisted values
<!-- rule: EN1 -->

Any value stored in a database, sent over an API, or read from configuration must be a backed enum. Choose the
backing type per enum: `string` when people or external systems read the value (API payloads, logs, configuration,
raw SQL), `int` when the value is numeric by nature (priority, level) or the column sits in a hot path where index
size matters. In both cases the enum is the single map between the case name and the stored value.

| ❌ Wrong:                                   | ✅ Right:                                                  |
|--------------------------------------------|-----------------------------------------------------------|
| `public const STATUS_ACTIVE = 'active';`   | `enum StatusEnum: string { case Active = 'active'; }`     |
| `enum StatusEnum { case Active; }` (stored) | `enum StatusEnum: string { case Active = 'active'; }`     |
| `public const PRIORITY_HIGH = 3;`          | `enum PriorityEnum: int { case High = 3; }`               |

> **Why?** A backed enum is both a closed set the type system checks and a stable external representation.
> Constants give you neither. A `string` value stays readable outside the code; an `int` value is smaller and
> faster to index but means nothing without the enum, so it is reserved for the cases where that cost pays off.

### Convert enums at the boundaries
<!-- rule: EN2 -->

Let the framework turn raw input into the enum at the entrypoint: an enum-typed property on the request Model
mapped with `#[MapRequestPayload]` / `#[MapQueryString]`, `EnumType` in forms, `EnumRequirement` in routes (in
Laravel: enum casts and the `Enum` validation rule), an enum-typed `#[Argument]` or `#[Option]` in a console command.
Call `tryFrom()` yourself only where no mapping exists (a third-party payload) and treat `null` as a validation error. Inside the application pass the enum, never
its backing value. Match on enums exhaustively, without `default`.

| ❌ Wrong:                                              | ✅ Right:                                                    |
|-------------------------------------------------------|-------------------------------------------------------------|
| `$this->service->update($id, $request->get('status'))` | `public StatusEnum $status;` on the request Model, mapped by `#[MapRequestPayload]` |
| `$this->service->update($id, $input->getArgument('status'))` | `#[Argument] StatusEnum $status` in the command's `__invoke()` |
| `$this->service->update($id, $payload['status'])` (vendor webhook) | `StatusEnum::tryFrom($payload['status']) ?? throw new InvalidArgumentException(...)` |
| `$this->repository->findByStatus($status->value)`     | `$this->repository->findByStatus($status)`                  |
| `match ($status) { ..., default => '' }`               | `match ($status) { StatusEnum::Active => ..., StatusEnum::Archived => ... }` |

> **Why?** Converting once at the edge means every inner method receives a valid case, and the framework already
> reports a wrong value as a validation error. An exhaustive `match` makes adding a case a compile-time to-do list
> (static analysis reports every unhandled match).

## Exceptions

### Throw specific exceptions
<!-- rule: EX1 -->

Never throw the base `Exception` class.

- For domain logic: Create custom exceptions that extend the appropriate SPL exception. They may remain empty; their
  value lies in their type.
- For standard errors: Utilize existing SPL exceptions for common error states.

| ❌ Wrong:                                | ✅ Right:                                            |
|-----------------------------------------|-----------------------------------------------------|
| `throw new Exception('Invalid token.')` | `throw new InvalidTokenException('Invalid token.')` |
| `throw new Exception('Bad input.')`     | `throw new InvalidArgumentException('Bad input.')`  |

> **Why?** Specific exceptions make it easier to identify the error type, handle it precisely, and keep error handling
> organized.

### Catch specific exceptions
<!-- rule: EX2 -->

Always catch the most specific exception type available. Never catch base `Exception` or `Throwable` classes.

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
    $this->someDeepMethod();
} catch (Exception) {
    return null;
}
```

</td>
<td>

```php
try {
    $this->someDeepMethod();
} catch (EntityNotFoundException $exception) {
    throw new ProductNotFoundException('Product was not found.', previous: $exception);
} catch (UnknownProductTypeException $exception) {
    throw new ProductImportException('Unknown product type.', previous: $exception);
}
```

</td>
        </tr>
    </tbody>
</table>

**Exception:** a base class may be caught in two places only:

- around vendor code that throws the base `Exception` class;
- at an entry point nothing above will handle (a queued job, a queued listener, an auth callback): `catch (Throwable)`
  that logs the context and rethrows or fails the job. It never returns a value in place of the error.

> **Why?** Catching specific exceptions makes it clear what error is expected and where it comes from.

### Extract try catch blocks
<!-- rule: EX3 -->

Extract the bodies of the `try` and `catch` blocks out into functions of their own. Try/catch blocks confuse the
structure of the code and mix error processing with normal processing.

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
    // a lot of code
    // ...
    // ...
} catch (UnknownTypeException $exception) {
    // a lot of code
    // ...
    // ...
}
```

</td>
<td>

```php
try {
    $this->someDeepMethod();
} catch (UnknownTypeException $exception) {
    $this->handleError($exception);
}
```

</td>
        </tr>
    </tbody>
</table>

**Exception:** a `catch` body that is a single `return` of a fallback value, or a single `throw` of a wrapping
exception, needs no extraction. An assignment of one call (`$order = $this->manager->create($model);`) counts as a
single call in the `try` body.

> **Why?** To provide a nice separation that makes the code easier to understand and modify.

### Create a base exception per domain
<!-- rule: EX4 -->

Each domain (bundle or domain folder) declares one abstract base exception (`ImportException`) that extends the
matching SPL exception. Every concrete exception of that domain extends the base, and nothing else. Behaviour shared
across domains (how the exception is rendered as an HTTP error, whether it is reported) comes from a trait or an
interface, never from a second base class.

```php
abstract class ImportException extends RuntimeException
{
}

final class ImportFileNotFoundException extends ImportException
{
}
```

> **Why?** A caller can catch everything one domain can throw with a single type, and the exception hierarchy
> mirrors the module structure.

### Never swallow exceptions
<!-- rule: EX5 -->

A `catch` block must do at least one of: rethrow (wrapped in a domain exception), log at `error` level with the
exception in context, or return a fallback value that is part of the method's contract (a `?T` return type on a
`find*` method, an empty collection). An empty `catch`, a `catch` that only logs at `debug` level, or `return null`
from a method whose name promises a result, is forbidden.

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
    $this->client->send($message);
} catch (TransportException) {
}
```

</td>
<td>

```php
try {
    $this->client->send($message);
} catch (TransportException $exception) {
    throw new NotificationFailedException(
        message: 'Failed to send notification.',
        previous: $exception,
    );
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** A swallowed exception turns a failure into silent wrong behaviour that surfaces far from its cause.

### Write exception messages consistently
<!-- rule: EX6 -->

Write the message as a full sentence: capitalised, ending with a period, naming the failing value in quotes or
with `sprintf`. Pass structured data (IDs, codes) through constructor arguments or dedicated getters, not only
through the message.

| ❌ Wrong:                                    | ✅ Right:                                                             |
|---------------------------------------------|----------------------------------------------------------------------|
| `throw new ProductNotFoundException('not found')` | `throw new ProductNotFoundException(sprintf('Product "%d" was not found.', $id))` |
| `throw new InvalidArgumentException('bad status')` | `throw new InvalidArgumentException(sprintf('Unknown status "%s".', $status))` |

> **Why?** The message is what ends up in logs and error reports. A sentence with the value in it makes the log entry
> searchable and the failure reproducible.
