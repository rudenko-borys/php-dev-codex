---
paths:
  - "tests/**/*.php"
---

# PHP codex: testing

Loaded when editing tests. IDs match the human codex. PHPUnit with attributes (`#[DataProvider]`); test methods keep the `test` prefix (TS2), never `#[Test]`.

- **TS1 Mirror the source tree**: `src/Application/Gps/GpsService.php` → `tests/Application/Gps/GpsServiceTest.php` (optionally under `tests/Unit|Integration|Functional`).
- **TS2 Name tests by scenario**: `test<Method><Scenario><Expectation>` (`testCreateWithDuplicateEmailThrowsException`), camelCase only. Never `testCreate`, `testCreate2`, `testItWorks`.
- **TS3 Structure tests as Arrange, Act, Assert**: three blocks separated by blank lines; shared setup in `setUp()` or builders; helpers never assert. Exception: a framework test call that declares its expectations before the run (Laravel `$this->artisan(...)->expectsOutput(...)->assertExitCode(0)`) stays chained.
- **TS4 Test one action per test**: one call to the method under test per test method; "create then update then delete" is three tests. Exception: when the repetition itself is the behaviour under test (idempotency, debounce, a second run that must change nothing), the test calls the code twice; state a builder can produce is still built with the builder, not with a first call.
- **TS5 Use data providers for variants**: same assertion for several inputs → one test + `#[DataProvider]` with named `yield 'case name' => [...]`; never copy a test and change a literal. Provider is `public static`, PHPDoc `@return iterable<string, array{...}>`.
- **TS6 Mock only boundaries**: doubles only for repositories, HTTP clients, clock, mailer, event dispatcher. Real instances for Models, enums, pure services. `createStub()`, not `createMock()`, unless the test is about the interaction. This limits a unit test; a functional or API test uses the real database and replaces only HTTP clients, clock, mailer. A double of an application class is allowed only when all four hold: (1) the test asserts how the code reacts to a failure (rollback, rethrow, retry), not what the doubled class does; (2) no real data, database state or faked boundary can make that failure happen; (3) the double only throws, it never returns substitute data; (4) a comment above the double says why real data cannot trigger the failure. A double that returns data, or that stands in for a failure real data could cause (a duplicate row, a missing record), is still a violation. Race exception: in a test of the code that handles a concurrent request (a row inserted or removed between two steps), the double may return the state that concurrent request would leave, and nothing else; the comment above it names that request. A double that returns any other data is still a violation. The logger is no boundary: assert the outcome (rows, response, exception), not the log line, unless the entry is the requirement: a security or audit record, the only trace of a skipped change or a failure that returns no error, or a level the operator alerts on. Then assert with a spy after the act (Laravel: `Log::spy()` + `shouldHaveReceived()`), not a mock with expectations set up front: a mock fails on any other log call.
- **TS7 Build fixtures with builders**: one builder per Model in `tests/Builder` (`ProductBuilder::active()->withPrice(100)->build()`); no repeated constructor calls or array literals.
- **TS8 Use intent-revealing test data**: `'owner@example.com'`, `self::MISSING_PRODUCT_ID`, `$clock->now()->modify('-1 day')`; never production records, real names, or unexplained literals. Real means yours or a third party's: project, team and customer names, live domains, mailboxes. Invent the names and use reserved domains (`*.test`, `*.example`).

Use `MockClock` (Symfony Clock) for time (CM9).
