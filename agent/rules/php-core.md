# PHP codex: core rules

Always loaded. IDs match headings in the human codex (README.md of php-dev-codex). Cite IDs in reviews.
Stack: PHP 8.5, Symfony 7.4 LTS, PHPUnit 13, PHPStan 2. Use current syntax where a rule names it: `private(set)`, `new Foo()->bar()`, `array_find/any/all/first/last`.

## Types and comparisons

- **TC1 Enable strict typing**: `declare(strict_types=1);` is the first statement of every PHP file.
- **TC2 Use strict comparison operators**: only `===` / `!==`; cast both operands first if types differ. `in_array(..., strict: true)` always.
- **TC3 Comparison order**: variable on the left, constant on the right: `$value === null`, never `null === $value`.
- **TC4 Compare booleans directly**: `return $valid;` not `return $valid === true;`. Exception: non-bool values (`preg_match($pattern, $value) === 1`).
- **TC5 Check things explicitly**: never `empty()`. Use `$value === null`, `$array !== []`, `$string !== ''`, `$object !== null`, `count($countable) > 0`.
- **TC6 Avoid mixed and untyped arrays**: no `mixed`; every class constant has a type (`private const int GRAMS_IN_KILOGRAM = 1000;`); a method that always throws returns `never`; bare `array` needs an element-type PHPDoc (CO2). `mixed` stays in four places: a generic boundary that really accepts anything (a serializer, a cache adapter), a signature the framework dictates (`ValidationRule::validate(string $attribute, mixed $value, Closure $fail)`), a generic callback documented with `@template`, and raw external input before it is validated or narrowed.
- **TC7 Pass static analysis**: code passes PHPStan 2 at the project level (`max` = level 10 for new projects) with zero errors. Resolve in order: fix the code → narrow untyped vendor values with `if (!$value instanceof T) { throw new UnexpectedValueException(...); }` (`/** @var */` only when a check is impossible) → stub file for wrong vendor PHPDoc → `@phpstan-ignore` only for a confirmed PHPStan/vendor bug with identifier + issue link on the same line.

## Control flow

- **CF1 Prefer match expressions**: `match` instead of `switch`; `match` is an expression returning a value, strict comparison, throws `UnhandledMatchError` on unexpected subject.
- **CF2 Avoid assignments in conditions**: assign on its own line, then test. Exception: `while` condition.
- **CF3 Avoid unnecessary nesting**: `if ($first && $second)` instead of nested `if`s.
- **CF4 Keep if statements simple**: value-only `if/else` → ternary or `match`; 3+ single-expression branches → `match (true)`; guard clauses return early; invert when the `if` body is longer than the `else`; never nest deeper than 2 levels, extract a method; a loop counts as a level (`foreach` in `foreach` with an `if` inside is three).

## Variables and parameters

- **VP1 Avoid unnecessary variables**: no `$result = ...; return $result;` (search loops: see VP9). Keep a variable only when it names a complex condition.
- **VP2 Don't reuse variables for different states**: each transformation gets a new descriptive name (`$name`, `$fullName`, `$filteredFullName`).
- **VP3 Reduce function parameters**: max 3 parameters; group more into a Model. Exception: constructors with promoted dependencies; a specific service with more than 5 dependencies is split, a composite service has no limit.
- **VP4 Use named arguments**: required for multiline calls and for every boolean argument. Exception: variadic parameters (`sprintf`, `max`, `array_merge`), and a boolean that is the value a query builder condition compares with (`->where('is_active', true)`): naming it would give `operator: true`.
- **VP5 Name numbers and complex regexes**: magic numbers and regexes become `self::` constants (`GRAMS_IN_KILOGRAM`, `E164_PHONE_PATTERN`).
- **VP6 Avoid flag arguments**: no `bool` parameter that switches behaviour; split into two methods or pass an enum. Exception: a boolean that is data (`active: true`) passed as a named argument.
- **VP7 Avoid output arguments**: return results; no `&` references, no "pass a model in to fill it". Exception: built-ins like `preg_match`.
- **VP8 Use null-safe operators**: `$user?->getEmail()`, `$options['limit'] ?? 10` instead of `isset`/ternary/`if` for null. Max two `?->` in a chain.
- **VP9 Use array search functions**: `array_find()`, `array_find_key()`, `array_any()`, `array_all()`, `array_first()`, `array_last()` instead of a `foreach` that searches and breaks or `reset()`/`end()`; `array_first()`/`array_last()` give `null` for an empty array where `reset()`/`end()` gave `false`, so update a check against `false`. Plain membership stays `in_array(..., strict: true)`.
- **VP10 Pipe chains of nested calls**: 3+ nested calls where each step takes the previous result as its only argument → `$title |> mb_trim(...) |> mb_strtolower(...) |> rawurlencode(...)`, one step per line. Never wrap a step in a closure to fit the pipe (a step with a second argument keeps the chain nested); never pipe two calls.
- **VP11 Mark secret parameters as sensitive**: `#[SensitiveParameter]` on every parameter that carries a password, token, API key or other secret (`#[SensitiveParameter] string $password`), so a stack trace shows `SensitiveParameterValue`, not the value.

## Strings and formatting

- **SF1 Use quotes properly**: single quotes by default; double only for `'` inside or escapes like `\n`; never interpolate variables, use `sprintf`. Exception: PSR-3 log messages use `{placeholder}` + context array: `$this->logger->error('User {id} not found', ['id' => $id])`.
- **SF2 Prefer sprintf for string concatenation**: `sprintf('/v1/%s?%s', $id, $query)` instead of `.` chains.
- **SF3 Add trailing comma**: in every multiline array, argument list, and parameter list.

## Classes and methods

- **CM1 Control scope via visibility**: `private` by default, `protected` only for subclass access, `public` only for external callers.
- **CM2 Write small and understandable methods**: max 50 lines per method. Exception: declarative config (schemas, form layouts).
- **CM3 Use immutable dates**: `DateTimeImmutable` only, never `DateTime`.
- **CM4 Use readonly classes and properties**: prefer `readonly` classes and properties. Exception: classes with internal mutable state (cache, memoization), Models filled from outside (readonly props can only be set inside the class), classes the framework mutates after construction, and classes without instance state (only static methods or constants), where `readonly` changes nothing. If only one property mutates, the class is not `readonly` (a `readonly` class makes every property readonly): mark the other properties `readonly` one by one and declare that one `public private(set)`.
- **CM5 Make classes final**: `final` on every class except `Abstract*` bases, classes a framework subclasses, and Doctrine entities while the project generates proxy classes; with native lazy objects (`enableNativeLazyObjects(true)`, ORM 3.4+) entities are `final` too.
- **CM6 Use constructor property promotion**: dependencies and fields as promoted constructor properties; no separate declaration + assignment.
- **CM7 Order class members**: constants → properties → constructor → public → protected → private; callee directly below its first caller.
- **CM8 Separate commands from queries**: a method either mutates and returns `void`, or returns a value with no side effects. Exception: `create()` returns the created entity (in `Manager::create()` and in the composite service method that delegates to it); never return a nullable id or bool as a success signal.
- **CM9 Inject the clock**: never `new DateTimeImmutable()`, `time()`, `date()` in services; inject `Psr\Clock\ClockInterface` and use `$this->clock->now()`. Exception: timestamps set inside Doctrine lifecycle callbacks in the entity (`#[ORM\PrePersist]`), display-only console output. A `createdAt` set on a model in a service uses the clock.
- **CM10 Use attributes instead of annotations**: `#[Route]`, `#[ORM\Column]`, `#[Assert\NotBlank]`; never `@Route` / `@ORM` docblocks.
- **CM12 Chain on new without extra parentheses**: call straight on the new object, `new Foo()->bar()`: `new ArrayObject($items)->count()`, never `(new ArrayObject($items))->count()`; always keep the constructor `()`.
- **CM13 Mark overriding methods**: `#[Override]` (imported with `use Override;`) on every method that overrides a parent method or implements an interface method.

## Enums

- **EN1 Use backed enums for persisted values**: anything stored, sent, or configured is a backed enum. `string` backing when people/external systems read the value; `int` when numeric by nature or the column is in a hot path. Never constants for closed sets.
- **EN2 Convert enums at the boundaries**: let the framework map input to the enum (enum-typed Model property + `#[MapRequestPayload]` / `#[MapQueryString]`, `EnumType` form, `EnumRequirement` route, an enum-typed `#[Argument]` / `#[Option]` in a console command); `tryFrom()` only where no mapping exists (vendor payloads), `null` = validation error. Inside the app pass the enum, never `->value`. `match` on an enum is exhaustive, no `default`.

## Exceptions

- **EX1 Throw specific exceptions**: never `throw new Exception`; domain exceptions extend the fitting SPL exception (may be empty), standard errors use SPL directly (`InvalidArgumentException`).
- **EX2 Catch specific exceptions**: never catch `Exception` / `Throwable`. Exception: wrapping vendor code that throws the base class. Also allowed at an entry point nothing above will handle (queued job, queued listener, auth callback): `catch (Throwable)` that logs the context and rethrows or fails the job; it never returns a value in place of the error.
- **EX3 Extract try catch blocks**: `try` body and `catch` body are each a single statement: one method call (an assignment of one call counts: `$order = $this->manager->create($model);`), one `return` of a fallback, or one `throw` of a wrapping exception.
- **EX4 Create a base exception per domain**: `abstract class ImportException extends RuntimeException`; every exception of that domain extends it, and nothing else. Behaviour shared across domains (how the exception is rendered as an HTTP error, whether it is reported) comes from a trait or an interface, never from a second base class.
- **EX5 Never swallow exceptions**: every `catch` rethrows (wrapped, with `previous`), logs at `error` with the exception in context, or returns a fallback that is part of the method's contract (`?T` on a `find*`, an empty collection). No empty catch; no `return null` from a method whose name promises a result.
- **EX6 Write exception messages consistently**: full sentence, capitalised, ends with a period, value in quotes: `sprintf('Product "%d" was not found.', $id)`. Structured data goes through constructor args/getters too.

## Comments

- **CO1 Eliminate redundant PHPDoc**: no `@param`/`@return` that repeats the native type.
- **CO2 Document array element types with PHPDoc**: every `array`/`Collection` parameter, property, and return gets a PHPDoc: `list<T>` for sequential, `array<K, V>` for maps, `array{id: int}` shapes for fixed keys, `Collection<int, Product>`.
- **CO3 Follow commenting standards**: `/** */` for class/method/property docs and inline `/** @var */` for untyped vendor values; `//` for single lines; never `/* */` or `#`; never commented-out code.
- **CO4 Refactor instead of explaining**: a comment that explains *how* becomes a well-named method (`isProductManager($user)`).
- **CO5 Don't commit TODO comments**: no `TODO`/`FIXME`/`XXX`; do it now or open an issue.
- **CO6 Remove dead code**: delete unused classes, methods, parameters, properties in the same change; no "keep in case", no never-enabled flags.
