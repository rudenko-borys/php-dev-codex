# Testing

Part of the [PHP developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Testing

### Mirror the source tree
<!-- rule: TS1 -->

Place every test under `tests/` at the same path as the class it tests, with the `Test` suffix:
`src/Application/Gps/GpsService.php` → `tests/Application/Gps/GpsServiceTest.php`. Split by kind at the top
level only when the project needs it (`tests/Unit`, `tests/Integration`, `tests/Functional`).

> **Why?** The location of a test is derivable from the class name, so nobody searches for it and nobody writes a
> second one.

### Name tests by scenario
<!-- rule: TS2 -->

Name a test method after the behaviour it proves: `test<Method><Scenario><Expectation>` in camelCase (PSR-1
applies to tests too). Never name a test after the method alone.

| ❌ Wrong:                     | ✅ Right:                                                    |
|------------------------------|-------------------------------------------------------------|
| `testCreate()`               | `testCreateWithDuplicateEmailThrowsException()`             |
| `testCreate2()`              | `testCreateAssignsDefaultRole()`                            |
| `testItWorks()`              | `testValidateRejectsExpiredToken()`                         |

> **Why?** The test name is the failure message. A scenario in the name tells the reader what broke without opening
> the test.

### Structure tests as Arrange, Act, Assert
<!-- rule: TS3 -->

Write every test in three visible blocks separated by a blank line: set up the inputs, perform exactly one call,
assert the outcome. Put shared setup in `setUp()` or a builder, not in a helper that also asserts.

**Exception:** a framework test call that declares its expectations before the run stays chained, for example
Laravel's `$this->artisan(...)->expectsOutput(...)->assertExitCode(0)`.

```php
public function testGetThrowsWhenProductIsMissing(): void
{
    $repository = $this->createStub(ProductRepositoryInterface::class);
    $repository->method('findOne')->willReturn(null);
    $manager = new ProductManager($repository);

    $this->expectException(ProductNotFoundException::class);

    $manager->get(self::MISSING_PRODUCT_ID);
}
```

> **Why?** A fixed shape makes a test readable at a glance and makes it obvious when a test is doing too much.

### Test one action per test
<!-- rule: TS4 -->

Each test calls the method under test once and asserts the result of that one call. Don't chain "create, then
update, then delete" in one test; write three tests.

**Exception:** when the repetition itself is the behaviour under test (idempotency, debounce, a second run that must
change nothing), the test calls the code twice. State that a builder can produce is still built with the builder, not
with a first call.

> **Why?** When a multi-step test fails, the name no longer says what broke. One action per test keeps the failure
> and the name aligned.

### Use data providers for variants
<!-- rule: TS5 -->

When the same assertion holds for several inputs, write one test with a `#[DataProvider]` that yields named cases.
Never copy a test and change one literal.

```php
#[DataProvider('provideInvalidEmails')]
public function testValidateRejectsInvalidEmail(string $email): void
{
    $this->expectException(InvalidEmailException::class);

    $this->validator->validate($email);
}

/** @return iterable<string, array{string}> */
public static function provideInvalidEmails(): iterable
{
    yield 'missing at sign' => ['user.example.com'];
    yield 'missing domain' => ['user@'];
}
```

> **Why?** Named cases document the edge cases in one place, and a new case is one line instead of a new method.

### Mock only boundaries
<!-- rule: TS6 -->

Replace with a test double only what crosses a boundary: repositories, HTTP clients, the clock, the mailer, the
event dispatcher. Use real instances of models, enums, and pure services. Prefer `createStub()` to
`createMock()` unless the test is about the interaction itself.

This limits the doubles of a unit test. A functional or API test runs against the real database and replaces only
what leaves the application: HTTP clients, the clock, the mailer.

**Exception: forcing a failure.** A double of an application class is allowed only when all four hold:

1. the test asserts how the code reacts to a failure (rollback, rethrow, retry), not what the doubled class does;
2. no real data, database state or faked boundary can make that failure happen;
3. the double only throws, it never returns substitute data;
4. a comment above the double says why real data cannot trigger the failure.

A double that returns data, or that stands in for a failure real data could cause (a duplicate row, a missing
record), is still a violation: build that state in the database instead.

**Exception: a race.** A single-threaded test cannot run the concurrent request that the code guards against (a
row inserted or removed between two steps). In a test of that guard only, the double may return the state that
concurrent request would leave, and nothing else; the comment above the double names that request. A double that
returns any other data is still a violation.

**The logger is no boundary.** Assert the outcome (rows, response, exception), not the log line. Assert the log only
when the entry is the requirement: a security or audit record (no token in the log, a refused account takeover), the
only trace of a skipped change or of a failure that returns no error, or a level the operator alerts on. Then assert
with a spy after the act (Laravel: `Log::spy()` and `shouldHaveReceived()`), not a mock with expectations set up
front: a mock fails on any other log call, so one added debug line breaks the test.

| ❌ Wrong:                                                | ✅ Right:                                      |
|---------------------------------------------------------|-----------------------------------------------|
| `$this->createMock(ProductCreateModel::class)`          | `new ProductCreateModel()` with properties set |
| `$this->createMock(UserCreatedEvent::class)`            | `new UserCreatedEvent($user)`                 |
| mock of a pure `PriceCalculator`                        | the real `PriceCalculator`                    |
| mock of `DomainCreator` returning a fake duplicate      | the duplicate row created in the database      |
| stub returning `null` with no comment                   | stub returning `null`, commented "the row was deleted by a concurrent request between insert and lookup" |
| `Log::shouldReceive('info')->once()` beside a DB check  | the DB check alone                             |

> **Why?** A mock of a value or a pure class tests the mock's configuration instead of the code, and breaks on every
> refactor.

### Build fixtures with builders
<!-- rule: TS7 -->

Create test data through small builder or factory helpers (`ProductBuilder::active()->withPrice(100)->build()`)
instead of repeating constructor calls or array literals in every test. One builder per model, in `tests/Builder`.

> **Why?** When a model gains a field, one builder changes instead of every test, and each test shows only the
> values that matter to it.

### Use intent-revealing test data
<!-- rule: TS8 -->

Choose values that say why they were chosen: `'user@example.com'`, `'expired-token'`, `self::MISSING_PRODUCT_ID`.
Never copy production records, real names, or real identifiers into tests. Real means yours or a third party's:
project, team and customer names, live domains, mailboxes. Invent the names and use reserved domains (`*.test`,
`*.example`).

| ❌ Wrong:                               | ✅ Right:                                  |
|----------------------------------------|-------------------------------------------|
| `$id = 48213;`                         | `$id = self::MISSING_PRODUCT_ID;`         |
| `'john.smith@acme-corp.com'`           | `'owner@example.com'`                     |
| `new DateTimeImmutable('2021-03-14')`  | `$clock->now()->modify('-1 day')` (expired) |

> **Why?** The reader should not have to guess whether a number is significant, and production data leaks private
> information into the repository.
