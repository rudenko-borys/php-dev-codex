# Types and comparisons

Part of the [Python developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Types and comparisons

### Annotate every signature
<!-- rule: TC1 -->

Annotate every parameter and every return value, `-> None` included.

| ❌ Wrong:                 | ✅ Right:                                  |
|--------------------------|-------------------------------------------|
| `def find(product_id):`  | `def find(product_id: int) -> Product:`   |
| `def reset(self):`       | `def reset(self) -> None:`                |

> **Why?** The type checker skips the body of an unannotated function, so every caller of it goes unchecked too.

### Compare singletons with is
<!-- rule: TC2 -->

Use `is` and `is not` for `None` and for sentinels, and `==` and `!=` for values. Never `== None`, and never `is` on a
number or a string.

| ❌ Wrong:                 | ✅ Right:                 |
|--------------------------|--------------------------|
| `if user == None:`       | `if user is None:`       |
| `if code is "active":`   | `if code == "active":`   |

> **Why?** `==` calls `__eq__`, which a class can override. `is` on a string works by accident of interning and
> breaks on the next input.

### Comparison order
<!-- rule: TC3 -->

Put the variable on the left and the constant on the right.

| ❌ Wrong:              | ✅ Right:              |
|-----------------------|-----------------------|
| `if None is value:`   | `if value is None:`   |
| `if 10 < limit:`      | `if limit > 10:`      |

> **Why?** The condition reads the way it is said aloud, and Python already makes an assignment in a condition a
> syntax error, so the reversed form protects against nothing.

### Use booleans directly
<!-- rule: TC4 -->

Test a `bool` by itself: `if valid:`, `return valid`. Never compare it with `True` or `False`.

**Exception:** a `bool | None` value is first compared with `is None`, because `None` is a third state.

| ❌ Wrong:                  | ✅ Right:             |
|---------------------------|----------------------|
| `if valid == True:`       | `if valid:`          |
| `return active is False`  | `return not active`  |

> **Why?** Comparing a bool with a bool adds a step and hides the bug when the value is not really a bool.

### Check optional values explicitly
<!-- rule: TC5 -->

Use truthiness only for a `bool` and for a collection (`if not items:`). For `int | None`, `str | None` and any other
optional value compare with `is None`; for an empty string or zero compare with `== ""` or `== 0`.

```python
# ❌ Wrong
if discount:
    price = apply_discount(price, discount)
```

```python
# ✅ Right
if discount is not None:
    price = apply_discount(price, discount)
```

> **Why?** `if discount:` silently skips a discount of `0`, a value that is valid and different from missing.

### Avoid Any and bare containers
<!-- rule: TC6 -->

Never use `Any` or a bare `list`, `dict`, `tuple`. Give element types (`list[Product]`, `dict[str, int]`). For a value
whose type is not known yet use `object` and narrow it. Use `Never` as the return type of a function that always
raises.

| ❌ Wrong:                          | ✅ Right:                                             |
|-----------------------------------|------------------------------------------------------|
| `def load(rows: list) -> dict:`   | `def load(rows: list[Row]) -> dict[int, Product]:`   |
| `def parse(payload: Any) -> Row:` | `def parse(payload: object) -> Row:`                 |
| `def fail(message: str) -> None:` | `def fail(message: str) -> Never:`                   |

> **Why?** `Any` switches the type checker off for everything it touches, and the error then shows up far from the
> cause. `object` accepts the same values and forces a check before use.

### Use current type syntax
<!-- rule: TC7 -->

Write a union as `X | None`, a generic as `list[int]`, an alias with `type`, and a type parameter in brackets
(`def first[T](...)`). Never `Optional`, `Union`, `List`, `Dict`, a module-level `TypeVar`, or
`from __future__ import annotations`: annotations are evaluated lazily since Python 3.14.

```python
# ❌ Wrong
from typing import Optional, TypeVar

T = TypeVar("T")


def first(items: list[T]) -> Optional[T]: ...
```

```python
# ✅ Right
def first[T](items: Sequence[T]) -> T | None: ...
```

> **Why?** One way to write each type keeps signatures short and makes old code stand out in review.

### Accept abstract types, return concrete ones
<!-- rule: TC8 -->

Type a parameter with the narrowest abstract type the function needs from `collections.abc` (`Iterable`, `Sequence`,
`Mapping`), and a return value with the concrete type (`list`, `dict`).

| ❌ Wrong:                                                      | ✅ Right:                                                          |
|---------------------------------------------------------------|-------------------------------------------------------------------|
| `def active(products: list[Product]) -> Iterable[Product]:`   | `def active(products: Iterable[Product]) -> list[Product]:`       |

> **Why?** Callers can pass a tuple, a generator or a list without converting it, and still get a result they can
> index.
