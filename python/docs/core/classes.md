# Classes, functions, enums, and exceptions

Part of the [Python developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Classes and functions

### Control scope with underscores
<!-- rule: CM1 -->

Prefix with `_` every module-level name, attribute and method that is not part of the public API, and never access
another object's `_` member. Start private and make a name public only when a caller needs it.

| ❌ Wrong:                                   | ✅ Right:                                     |
|--------------------------------------------|----------------------------------------------|
| `def normalize_row(row):` used in one module | `def _normalize_row(row):`                 |
| `order._lines.append(line)`                | `order.add_line(line)`                       |

> **Why?** Python has no `private` keyword, so the underscore is the only signal of what callers may rely on.

### Write small functions
<!-- rule: CM2 -->

Max 30 statements, 10 branches and a cyclomatic complexity of 10 per function.

**Exception:** declarative code such as schemas, settings and route tables.

> **Why?** A function that fits on one screen can be understood, named and tested as one thing.

### Use timezone-aware datetimes
<!-- rule: CM3 -->

Create every `datetime` with a timezone; never a naive one. Store and compute in UTC, and convert only for display.

| ❌ Wrong:              | ✅ Right:              |
|-----------------------|-----------------------|
| `datetime.now()`      | `datetime.now(UTC)`   |
| `datetime.utcnow()`   | `datetime.now(UTC)`   |

> **Why?** A naive datetime has no meaning once it crosses a server or a daylight-saving change.

### Make data classes immutable
<!-- rule: CM4 -->

Declare a class that carries data as `@dataclass(frozen=True, slots=True, kw_only=True)`. Never write an `__init__`
that only copies arguments to `self`, and never pass related values around as a `tuple` or a `dict`.

**Exception:** a class with internal mutable state (a cache, an accumulator) is not frozen.

```python
# ❌ Wrong
class Money:
    def __init__(self, amount: Decimal, currency: str) -> None:
        self.amount = amount
        self.currency = currency
```

```python
# ✅ Right
@dataclass(frozen=True, slots=True, kw_only=True)
class Money:
    amount: Decimal
    currency: str
```

> **Why?** An object that cannot change after construction cannot be half-updated by a caller, `slots` stops a typo
> from creating a new attribute, and each field is written once with its type.

### Mark overriding methods
<!-- rule: CM5 -->

Decorate every method that overrides a method of a base class or implements a method of a `Protocol` it inherits
from with `@override`.

```python
# ❌ Wrong
class SystemClock(Clock):
    def now(self) -> datetime:
        return datetime.now(UTC)
```

```python
# ✅ Right
class SystemClock(Clock):
    @override
    def now(self) -> datetime:
        return datetime.now(UTC)
```

> **Why?** When the base method is renamed or removed, the type check fails instead of leaving a method that nothing
> calls.

### Describe a dependency with a Protocol
<!-- rule: CM6 -->

Type a dependency that has more than one implementation (the real one and a test fake count as two) with a
`Protocol`. Use an `ABC` only for a base class that carries shared code.

```python
# ❌ Wrong
class Mailer(ABC):
    @abstractmethod
    def send(self, message: Message) -> None: ...
```

```python
# ✅ Right
class Mailer(Protocol):
    def send(self, message: Message) -> None: ...
```

> **Why?** A `Protocol` describes what the caller needs and nothing more. A fake satisfies it by shape, without
> importing the production base class.

### Separate commands from queries
<!-- rule: CM7 -->

A function either changes state and returns `None`, or returns a value and has no side effects. Never return a
`bool` or an optional id as a success signal; raise on failure.

**Exception:** a function that creates something returns what it created.

| ❌ Wrong:                                     | ✅ Right:                                                   |
|----------------------------------------------|------------------------------------------------------------|
| `def deactivate(user: User) -> bool:`        | `def deactivate(user: User) -> None:`, raising on failure  |

> **Why?** A query can be called freely and cached. The effect of a command is never hidden behind a return value
> somebody forgot to check.

### Keep the clock out of business logic
<!-- rule: CM8 -->

Never call `datetime.now()` or `time.time()` inside business logic. Take the current time as a parameter, or call an
injected `Clock`. Read the real clock only at an entry point.

```python
# ❌ Wrong
def is_expired(invoice: Invoice) -> bool:
    return invoice.due_at < datetime.now(UTC)
```

```python
# ✅ Right
def is_expired(invoice: Invoice, *, now: datetime) -> bool:
    return invoice.due_at < now
```

> **Why?** A test then passes a fixed time and checks the rule without sleeping, patching or a time-freezing library.

### Keep modules free of side effects
<!-- rule: CM9 -->

A module defines constants, functions and classes only. Never open a connection, read settings or start work at
import time, and never use `global`. Put executable code of a script in `main()`, called under
`if __name__ == "__main__":`.

| ❌ Wrong:                                         | ✅ Right:                                             |
|--------------------------------------------------|------------------------------------------------------|
| `engine = create_engine(os.environ["DB_URL"])` at module level | `def create_database_engine(settings: Settings) -> Engine:` |

> **Why?** Importing a module for a test or a type check then costs nothing and changes nothing.

### Prefer a function to a static method
<!-- rule: CM10 -->

Write a module-level function instead of a `@staticmethod`. Use `@classmethod` only for a named constructor
(`Money.from_cents()`).

| ❌ Wrong:                                             | ✅ Right:                                      |
|------------------------------------------------------|-----------------------------------------------|
| `class PriceTools:` with `@staticmethod def round_price(...)` | `def round_price(...)` in `pricing.py`  |

> **Why?** A class that only groups functions is a module with extra syntax; the module already is the namespace.

### Log through a module logger
<!-- rule: CM11 -->

Never `print()` in application code. Create one logger per module (`logger = logging.getLogger(__name__)`), log an
exception with `logger.exception()` inside the `except` block, and never log a secret or a whole request body.

| ❌ Wrong:                                          | ✅ Right:                                              |
|---------------------------------------------------|-------------------------------------------------------|
| `print(f"Imported {count} rows")`                 | `logger.info("Imported %s rows", count)`              |
| `logger.error("Import failed: %s", exception)`    | `logger.exception("Import failed")`                   |

> **Why?** A log record carries a level, a module name and, for an exception, the traceback. `print()` carries none
> of them and cannot be switched off.

## Enums

### Use string enums for persisted values
<!-- rule: EN1 -->

Declare anything stored, sent or configured as a `StrEnum` with explicit values. Never `auto()`, and never a set of
string constants. Use an `IntEnum` only when the value is a number by nature.

| ❌ Wrong:                     | ✅ Right:                                            |
|------------------------------|-----------------------------------------------------|
| `STATUS_ACTIVE = "active"`   | `class ProductStatus(StrEnum):` with `ACTIVE = "active"` |
| `PAID = auto()`              | `PAID = "paid"`                                     |

> **Why?** The stored value must not change when somebody reorders or renames the members, and a closed set gets the
> type checking that loose strings never get.

### Convert enums at the boundaries
<!-- rule: EN2 -->

Let the boundary convert raw input to the enum: an enum-typed field of the request schema, an enum-typed command
option. Call `ProductStatus(raw)` yourself only where no mapping exists, and turn its `ValueError` into a validation
error. Inside the application pass the enum, never `.value`.

| ❌ Wrong:                                   | ✅ Right:                                  |
|--------------------------------------------|-------------------------------------------|
| `def activate(status: str) -> None:`       | `def activate(status: ProductStatus) -> None:` |
| `repository.find_by_status(status.value)`  | `repository.find_by_status(status)`       |

> **Why?** An invalid value is rejected once, at the edge, and the rest of the code never handles a raw string.

## Exceptions

### Raise specific exceptions
<!-- rule: EX1 -->

Never `raise Exception`. Raise a class of your own for a failure of the domain, and the fitting built-in
(`ValueError`, `TypeError`, `LookupError`) for a programming error.

| ❌ Wrong:                                  | ✅ Right:                                  |
|-------------------------------------------|-------------------------------------------|
| `raise Exception("Product not found.")`   | `raise ProductNotFoundError(product_id)`  |

> **Why?** Callers can catch exactly the failure they can handle, and nothing else.

### Catch specific exceptions
<!-- rule: EX2 -->

Never use a bare `except:` or `except Exception`.

**Exception:** the outermost boundary (an exception handler of the framework, a worker loop) may catch `Exception`
to log it with `logger.exception()` and return an error response or fail the job.

> **Why?** A broad catch also swallows the bugs nobody anticipated, a typo that raises `NameError` included.

### Keep try blocks narrow
<!-- rule: EX3 -->

Put in the `try` body only the call that can raise the exception the handler names. Code that runs only on success
goes after the block or into `else`.

```python
# ❌ Wrong
try:
    payload = client.fetch(order_id)
    order = to_order(payload)
    import_order(order)
except HTTPError as exception:
    raise OrderFetchError(order_id) from exception
```

```python
# ✅ Right
try:
    payload = client.fetch(order_id)
except HTTPError as exception:
    raise OrderFetchError(order_id) from exception

import_order(to_order(payload))
```

> **Why?** The handler then catches only the failure it was written for, not one from a line added later.

### Create a base exception per domain
<!-- rule: EX4 -->

Every domain has one base exception, and every exception of that domain subclasses it.

```python
class CatalogError(Exception):
    """Base for every catalog failure."""


class ProductNotFoundError(CatalogError):
    def __init__(self, product_id: int) -> None:
        super().__init__(f'Product "{product_id}" was not found.')
        self.product_id = product_id
```

> **Why?** A caller can catch the whole domain with one clause or one specific failure, as it needs.

### Never swallow exceptions
<!-- rule: EX5 -->

Every `except` block re-raises (wrapped, with `from exception`), logs with `logger.exception()`, or returns a
fallback that is part of the function's contract. Never `except ...: pass`, and never `contextlib.suppress()`.

| ❌ Wrong:                  | ✅ Right:                                                                         |
|---------------------------|----------------------------------------------------------------------------------|
| `except KeyError: pass`   | `except KeyError as exception: raise SettingMissingError(name) from exception`   |

> **Why?** A swallowed error turns a clear failure into wrong data found weeks later.

### Write exception messages consistently
<!-- rule: EX6 -->

Write a message as a full sentence, capitalised, ending with a period, with the value in double quotes. Build the
message inside the exception class from constructor arguments, and keep those arguments as attributes.

| ❌ Wrong:                                                      | ✅ Right:                                  |
|---------------------------------------------------------------|-------------------------------------------|
| `raise ProductNotFoundError("not found " + str(product_id))`  | `raise ProductNotFoundError(product_id)`  |

> **Why?** Messages read the same in every log, and a handler uses the attributes instead of parsing text.
