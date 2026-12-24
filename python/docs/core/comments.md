# Comments and docstrings

Part of the [Python developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Comments and docstrings

### Eliminate redundant docstrings
<!-- rule: CO1 -->

Don't write a docstring that repeats the signature, and never put types in a docstring: types live in annotations.
Write a docstring when the name and the types don't tell the whole story: a side effect, an exception, a unit, a
non-obvious rule.

```python
# ❌ Wrong
def find_one(product_id: int) -> Product | None:
    """Find one product.

    Args:
        product_id (int): The product id.

    Returns:
        Product | None: The product.
    """
```

```python
# ✅ Right
def find_one(product_id: int) -> Product | None: ...
```

> **Why?** A docstring that restates the signature goes out of date silently and buries the ones that matter.

### Write docstrings in Google style
<!-- rule: CO2 -->

When you write a docstring, use the Google convention: a one-line summary in the imperative mood, then `Args:`,
`Returns:` and `Raises:` only for what is not obvious.

```python
def reserve(order: Order) -> Reservation:
    """Reserve stock for every line of the order.

    Raises:
        OutOfStockError: When any line cannot be reserved; nothing is reserved then.
    """
```

> **Why?** One format that tools, editors and readers all parse the same way.

### Follow commenting standards
<!-- rule: CO3 -->

A comment explains why, not what. Never commit commented-out code, and never reference a task, a pull request or a
person in a comment.

| ❌ Wrong:                                  | ✅ Right:                                                            |
|-------------------------------------------|---------------------------------------------------------------------|
| `# increment the counter`                 | no comment                                                          |
| `# fixed in the review of the last task`  | `# The provider counts pages from 1, the API from 0.`               |

> **Why?** Version control keeps old code and the history of a change. A comment should hold only what the code
> cannot say.

### Refactor instead of explaining
<!-- rule: CO4 -->

Turn a comment that explains how a block works into a well-named function.

```python
# ❌ Wrong
# the user manages products
if user.role in MANAGER_ROLES and user.is_active:
    publish(product)
```

```python
# ✅ Right
if is_product_manager(user):
    publish(product)
```

> **Why?** A name is checked by every reader and every tool; a comment drifts.

### Don't commit TODO comments
<!-- rule: CO5 -->

Never commit `TODO`, `FIXME` or `XXX`. Do it now or open an issue.

> **Why?** A TODO in code is a task nobody is tracking.

### Remove dead code
<!-- rule: CO6 -->

Delete unused modules, functions, parameters, variables and imports in the same change that makes them unused.

> **Why?** Dead code still has to be read, type-checked and kept compatible.
