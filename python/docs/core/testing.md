# Testing

Part of the [Python developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Testing

### Mirror the source tree
<!-- rule: TS1 -->

Test `src/catalog/product/service.py` in `tests/unit/product/test_service.py`. Split the tests by kind at the top:
`tests/unit`, `tests/integration`.

> **Why?** The test for any file is found without searching.

### Name tests by scenario
<!-- rule: TS2 -->

Name a test `test_<function>_<scenario>_<expectation>`.

| ❌ Wrong:                              | ✅ Right:                                            |
|---------------------------------------|-----------------------------------------------------|
| `test_create`, `test_create_2`        | `test_create_with_duplicate_email_raises_error`     |
| `test_it_works`                       | `test_is_expired_on_due_date_returns_false`         |

> **Why?** The name of a failing test says what broke before you open it.

### Structure tests as Arrange, Act, Assert
<!-- rule: TS3 -->

Write a test as three blocks separated by blank lines. Shared setup goes into fixtures or builders; a helper never
asserts.

```python
def test_apply_discount_with_ten_percent_reduces_price() -> None:
    order = OrderBuilder().with_total(Decimal("100.00")).build()

    discounted = apply_discount(order, percent=10)

    assert discounted.total == Decimal("90.00")
```

> **Why?** The reader sees at once what is set up, what is done and what is checked.

### Test one action per test
<!-- rule: TS4 -->

Call the code under test once per test; create, update and delete are three tests.

**Exception:** when the repetition is the behaviour under test (idempotency, a second run that must change nothing),
the test calls the code twice.

> **Why?** A failure points to one behaviour, not to a chain of them.

### Parametrize variants
<!-- rule: TS5 -->

Write the same assertion for several inputs as one test with `@pytest.mark.parametrize`, each case a
`pytest.param()` with an `id`. Never copy a test to change a literal.

```python
@pytest.mark.parametrize(
    ("price", "expected"),
    [
        pytest.param(Decimal("0"), False, id="zero price"),
        pytest.param(Decimal("-1"), False, id="negative price"),
        pytest.param(Decimal("9.99"), True, id="positive price"),
    ],
)
def test_is_valid_price_returns_expectation(price: Decimal, expected: bool) -> None:
    assert is_valid_price(price) is expected
```

> **Why?** Each case shows up by name in the report, and adding one is one line.

### Fake the boundaries, never patch
<!-- rule: TS6 -->

Replace only what leaves the process: HTTP clients, the mailer, the queue, the clock. Prefer a hand-written fake
that implements the `Protocol`; otherwise `create_autospec()`. Never a bare `MagicMock()`, and never `patch()` on a
module of the application. Use real data classes, enums and pure functions, and a real database in integration
tests.

```python
# ❌ Wrong
with patch("catalog.order.service.send_receipt") as send_receipt:
    place_order(order)

send_receipt.assert_called_once()
```

```python
# ✅ Right
mailer = FakeMailer()

place_order(order, mailer=mailer)

assert mailer.sent == [Receipt(order_id=order.id)]
```

> **Why?** A fake checks behaviour and breaks when the `Protocol` changes. A patch is tied to an import path, passes
> with any signature, and survives a refactoring that broke the code.

### Build test data with builders
<!-- rule: TS7 -->

Create test objects with one builder per data class in `tests/builders/`
(`ProductBuilder().active().with_price(100).build()`). Never repeat a raw `dict` or a long constructor call in every
test.

> **Why?** A new required field changes one builder, not fifty tests.

### Use intent-revealing test data
<!-- rule: TS8 -->

Use values that say what they are for: `"owner@example.com"`, `MISSING_PRODUCT_ID`, `now - timedelta(days=1)`.
Never copy production records, real names or real identifiers into tests: invent the names and use reserved domains
(`*.test`, `*.example`).

> **Why?** The test explains itself, and no personal data ends up in the repository.

### Test pure logic with properties
<!-- rule: TS9 -->

For a parser, a calculation or a mapper, add a Hypothesis test that states a property over generated input (a round
trip, an invariant) beside the example-based tests.

```python
@given(st.decimals(min_value=0, max_value=10_000, places=2))
def test_money_round_trip_keeps_amount(amount: Decimal) -> None:
    assert Money.parse(Money(amount).format()).amount == amount
```

> **Why?** Generated input finds the edge cases nobody thought to write down.

### Assert exceptions precisely
<!-- rule: TS10 -->

Check the exception class and its message or attributes. Never `pytest.raises(Exception)`.

| ❌ Wrong:                          | ✅ Right:                                                         |
|-----------------------------------|------------------------------------------------------------------|
| `with pytest.raises(Exception):`  | `with pytest.raises(ProductNotFoundError, match="was not found"):` |

> **Why?** A broad check passes when the code fails for the wrong reason.

### Keep fixtures narrow
<!-- rule: TS11 -->

Give a fixture the narrowest scope that works (function scope by default), tear down after a `yield`, and define it
in the lowest `conftest.py` that covers its users. Use `tmp_path` and `monkeypatch` instead of hand-written cleanup.
Never share a mutable object through a `session` or `module` fixture.

> **Why?** State that outlives a test makes the next test depend on the order they run in.

### Never force a test green
<!-- rule: TS12 -->

Never mark a test `skip` or `xfail` to make the suite pass, never loosen an assertion (an exact value to `>=`, an
exact list to a subset), and never `time.sleep()` to wait for a result. Fix the code or the test; wait on the
condition.

> **Why?** A skipped test and a loosened assertion both report success for behaviour nobody checks any more.
