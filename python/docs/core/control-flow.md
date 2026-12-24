# Control flow

Part of the [Python developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Control flow

### Prefer match for enums and shapes
<!-- rule: CF1 -->

Use `match` when branching on an enum, a type or a data shape with 3 or more cases. Don't add `case _:` to a `match`
on an enum: the type checker reports a member without a branch. Map plain values to values with a `dict` instead.

```python
# ❌ Wrong
if status == OrderStatus.NEW:
    return "New"
elif status == OrderStatus.PAID:
    return "Paid"
else:
    return "Shipped"
```

```python
# ✅ Right
match status:
    case OrderStatus.NEW:
        return "New"
    case OrderStatus.PAID:
        return "Paid"
    case OrderStatus.SHIPPED:
        return "Shipped"
```

> **Why?** A new enum member fails the type check until it gets a branch. An `else` or a `case _:` swallows it and the
> code returns the wrong label.

### Assign in a condition only with a lone walrus
<!-- rule: CF2 -->

Use `:=` only where the whole condition is the assignment and its test: `if (match := PATTERN.search(line)) is not
None:`, `while chunk := stream.read(CHUNK_SIZE):`. Never use `:=` inside a larger expression, in a comprehension, or
in a call argument.

| ❌ Wrong:                                          | ✅ Right:                                                      |
|---------------------------------------------------|---------------------------------------------------------------|
| `if (total := sum(prices)) > limit and (count := len(prices)) > 1:` | `total = sum(prices)`, `count = len(prices)`, then the `if` |
| `send(payload := build(order))`                   | `payload = build(order)` then `send(payload)`                 |

> **Why?** One walrus in a condition removes a repeated call or a throwaway line. Two of them, or one buried in an
> expression, hide an assignment where no reader looks for it.

### Avoid unnecessary nesting
<!-- rule: CF3 -->

Join nested `if` statements with `and` when neither has an `else`.

```python
# ❌ Wrong
if first:
    if second:
        run()
```

```python
# ✅ Right
if first and second:
    run()
```

> **Why?** Every level of nesting is one more condition the reader holds in mind.

### Keep if statements simple
<!-- rule: CF4 -->

Return early with guard clauses, write no `else` after `return` or `raise`, and use a conditional expression for a
value-only `if`/`else`. Never nest deeper than 2 levels; a loop counts as a level. Extract a function instead.

```python
# ❌ Wrong
def label(product: Product) -> str:
    if product.is_active:
        if product.stock > 0:
            return "Available"
        else:
            return "Sold out"
    else:
        return "Hidden"
```

```python
# ✅ Right
def label(product: Product) -> str:
    if not product.is_active:
        return "Hidden"

    return "Available" if product.stock > 0 else "Sold out"
```

> **Why?** Guard clauses put the special cases first and leave the main path unindented.

### Build collections with comprehensions
<!-- rule: CF5 -->

Use a comprehension instead of a loop that only appends. A comprehension has one `for` clause, at most one `if`, and
no side effects; anything more is a loop or a function.

| ❌ Wrong:                                                          | ✅ Right:                                      |
|-------------------------------------------------------------------|-----------------------------------------------|
| `ids = []` then `for product in products: ids.append(product.id)` | `ids = [product.id for product in products]`  |
| `[send(user) for user in users]`                                  | `for user in users: send(user)`               |
| `[cell for row in rows for cell in row if cell]`                  | a loop, or a function that yields the cells   |

> **Why?** A comprehension states the result in one expression. Used for side effects it builds a list nobody reads,
> and with two `for` clauses the reader has to work out the order.

### Open resources with a context manager
<!-- rule: CF6 -->

Open a file, a lock, a connection or a temporary directory in a `with` statement. Never call `close()` by hand.

```python
# ❌ Wrong
handle = path.open()
rows = handle.readlines()
handle.close()
```

```python
# ✅ Right
with path.open() as handle:
    rows = handle.readlines()
```

> **Why?** `with` releases the resource on every path out of the block, the exception included. A `close()` after the
> work is skipped by the first error.
