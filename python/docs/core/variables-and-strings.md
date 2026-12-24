# Variables, parameters, and strings

Part of the [Python developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Variables and parameters

### Avoid unnecessary variables
<!-- rule: VP1 -->

Return the expression instead of assigning it first. Keep a variable only when its name explains a complex
expression.

| ❌ Wrong:                                               | ✅ Right:                                |
|--------------------------------------------------------|-----------------------------------------|
| `result = repository.find_one(product_id)` then `return result` | `return repository.find_one(product_id)` |

> **Why?** A variable used once on the next line adds a name without adding meaning.

### Don't reuse variables for different states
<!-- rule: VP2 -->

Give each transformation a new descriptive name. Never overwrite a loop variable, and never rebind a name to a value
of another type.

| ❌ Wrong:                                              | ✅ Right:                                                            |
|-------------------------------------------------------|---------------------------------------------------------------------|
| `name = f"{first} {last}"` then `name = name.strip()` | `full_name = f"{first} {last}"` then `clean_name = full_name.strip()` |

> **Why?** A name that means one thing on line 3 and another on line 9 makes every read ambiguous.

### Reduce function parameters
<!-- rule: VP3 -->

Max 5 parameters per function, `self` and `cls` not counted. Group more into a dataclass.

> **Why?** A long parameter list is a missing data class, and every call site has to get the order right.

### Make options keyword-only
<!-- rule: VP4 -->

Put a `*` before every parameter that is an option and not the subject of the call, and pass those arguments by name.
Every `bool` parameter is keyword-only.

| ❌ Wrong:                                          | ✅ Right:                                                        |
|---------------------------------------------------|-----------------------------------------------------------------|
| `def export(rows, path, overwrite, batch_size):`  | `def export(rows, path, *, overwrite: bool, batch_size: int):`  |
| `export(rows, path, True, 500)`                   | `export(rows, path, overwrite=True, batch_size=500)`            |

> **Why?** `True, 500` says nothing at the call site; `overwrite=True` reads without opening the function.

### Name magic numbers
<!-- rule: VP5 -->

Move a number with a meaning to a module-level constant typed `Final`.

**Exception:** `0`, `1`, and a literal in a test, where it is the test data.

| ❌ Wrong:          | ✅ Right:                                                                |
|-------------------|-------------------------------------------------------------------------|
| `weight / 1000`   | `GRAMS_IN_KILOGRAM: Final = 1000` then `weight / GRAMS_IN_KILOGRAM`     |

> **Why?** The name of the constant explains the number, and a change of the value happens in one place.

### Avoid flag arguments
<!-- rule: VP6 -->

Never add a `bool` parameter that switches what a function does; split it into two functions or pass an enum.

**Exception:** a boolean that is data (`is_active=True`), passed by keyword.

| ❌ Wrong:                            | ✅ Right:                                  |
|-------------------------------------|-------------------------------------------|
| `send(invoice, as_reminder=True)`   | `send_reminder(invoice)` and `send(invoice)` |

> **Why?** A flag means the function does two things, and every caller has to know which.

### Avoid mutable defaults and output arguments
<!-- rule: VP7 -->

Never use a mutable default (`[]`, `{}`, `set()`); default to `None` or to an immutable value. Return a result
instead of mutating an argument.

```python
# ❌ Wrong
def add_tag(tag: str, tags: list[str] = []) -> list[str]:
    tags.append(tag)
    return tags
```

```python
# ✅ Right
def add_tag(tag: str, tags: Sequence[str] = ()) -> list[str]:
    return [*tags, tag]
```

> **Why?** A mutable default is created once and shared by every call, so state leaks between callers.

### Use get for optional keys
<!-- rule: VP8 -->

Read an optional key with `mapping.get(key, default)` instead of testing membership first. Index with `[key]` when
the key must exist, so a missing key fails loudly.

| ❌ Wrong:                                                   | ✅ Right:                             |
|------------------------------------------------------------|--------------------------------------|
| `limit = options["limit"] if "limit" in options else 10`   | `limit = options.get("limit", 10)`   |

> **Why?** One lookup instead of two, and the default sits beside the key it belongs to.

### Use built-in search functions
<!-- rule: VP9 -->

Use `any()`, `all()`, `next()` with a default, and `in` instead of a loop that searches and breaks.

```python
# ❌ Wrong
found = None
for product in products:
    if product.sku == sku:
        found = product
        break
```

```python
# ✅ Right
found = next((product for product in products if product.sku == sku), None)
```

> **Why?** The intent, find the first match, is in the function name and not spread over five lines.

### Unpack instead of indexing
<!-- rule: VP10 -->

Unpack tuples, use `enumerate()` instead of a counter, and pass `strict=True` to `zip()`.

| ❌ Wrong:                                            | ✅ Right:                                                   |
|-----------------------------------------------------|------------------------------------------------------------|
| `for i in range(len(items)): show(i, items[i])`     | `for index, item in enumerate(items): show(index, item)`   |
| `zip(names, prices)`                                | `zip(names, prices, strict=True)`                          |

> **Why?** Index arithmetic is where off-by-one bugs live, and `strict=True` turns two lists of different length into
> an error instead of a silent truncation.

## Strings and formatting

### Use f-strings for interpolation
<!-- rule: SF1 -->

Build a string with an f-string; never with `%`, `.format()` or `+`.

**Exception:** a logging call passes the values as arguments (`logger.info("Imported %s rows", count)`), never an
f-string.

| ❌ Wrong:                                  | ✅ Right:                                  |
|-------------------------------------------|-------------------------------------------|
| `"/v1/" + product_id + "?" + query`       | `f"/v1/{product_id}?{query}"`             |
| `logger.info(f"Imported {count} rows")`   | `logger.info("Imported %s rows", count)`  |

> **Why?** An f-string is the shortest readable form. Logging formats its arguments only when the record is emitted,
> and groups records by the unformatted message.

### Let the formatter choose quotes
<!-- rule: SF2 -->

Don't choose quotes by hand: `ruff format` writes double quotes.

> **Why?** Quote style is settled by the tool, so nobody spends review time on it.

### Keep the magic trailing comma
<!-- rule: SF3 -->

End every multi-line collection, argument list and parameter list with a trailing comma.

```python
product = Product(
    name=name,
    price=price,
)
```

> **Why?** Adding an item later changes one line in the diff, not two, and the formatter keeps one item per line.

### Use pathlib for paths
<!-- rule: SF4 -->

Use `pathlib.Path` for every file path; never `os.path` or string joins.

| ❌ Wrong:                                    | ✅ Right:                         |
|---------------------------------------------|----------------------------------|
| `os.path.join(base_dir, "exports", name)`   | `base_dir / "exports" / name`    |
| `open(path).read()`                         | `path.read_text()`               |

> **Why?** A path becomes a typed object with one API, and separators are right on every operating system.
