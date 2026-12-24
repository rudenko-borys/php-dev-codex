---
paths:
  - "tests/**/*.py"
---

# Python codex: testing

Loaded when editing tests. IDs match the human codex. pytest, plain test functions.

- **TS1 Mirror the source tree**: `src/catalog/product/service.py` → `tests/unit/product/test_service.py`; kinds split at the top (`tests/unit`, `tests/integration`).
- **TS2 Name tests by scenario**: `test_<function>_<scenario>_<expectation>` (`test_create_with_duplicate_email_raises_error`); never `test_create`, `test_create_2`, `test_it_works`.
- **TS3 Structure tests as Arrange, Act, Assert**: three blocks separated by blank lines; shared setup in fixtures or builders; a helper never asserts.
- **TS4 Test one action per test**: one call to the code under test. Exception: when repetition is the behaviour (idempotency), the test calls it twice.
- **TS5 Parametrize variants**: `@pytest.mark.parametrize` with `pytest.param(..., id="...")` per case; never copy a test to change a literal.
- **TS6 Fake the boundaries, never patch**: replace only what leaves the process (HTTP clients, mailer, queue, clock). Hand-written fake of the `Protocol` (`FakeMailer`) first, else `create_autospec()`. Never a bare `MagicMock()`, never `patch()` on an application module. Real data classes, enums, pure functions; real database in integration tests.
- **TS7 Build test data with builders**: one builder per data class in `tests/builders/` (`ProductBuilder().active().with_price(100).build()`); never a repeated raw `dict` or long constructor call.
- **TS8 Use intent-revealing test data**: `"owner@example.com"`, `MISSING_PRODUCT_ID`, `now - timedelta(days=1)`. Never production records, real names or identifiers; invented names, reserved domains (`*.test`, `*.example`).
- **TS9 Test pure logic with properties**: for a parser, calculation or mapper add a Hypothesis `@given` test of a property (round trip, invariant) beside the examples.
- **TS10 Assert exceptions precisely**: `pytest.raises(ProductNotFoundError, match="was not found")`; never `pytest.raises(Exception)`.
- **TS11 Keep fixtures narrow**: narrowest scope (function by default), teardown after `yield`, lowest `conftest.py`; `tmp_path` and `monkeypatch` instead of manual cleanup; never a mutable object in a `session` or `module` fixture.
- **TS12 Never force a test green**: no `skip` or `xfail` to pass, no loosened assertion (exact value to `>=`), no `time.sleep()` to wait; fix the code or the test, wait on the condition.
