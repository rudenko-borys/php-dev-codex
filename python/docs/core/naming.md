# Naming

Part of the [Python developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## General naming

### Follow PEP 8 casing
<!-- rule: GN1 -->

Use `snake_case` for modules, functions, methods, variables and fields, `PascalCase` for classes and type aliases,
and `UPPER_SNAKE_CASE` for constants and enum members.

| ❌ Wrong:                          | ✅ Right:                          |
|-----------------------------------|-----------------------------------|
| `def getUser(userId):`            | `def get_user(user_id):`          |
| `Paid = "paid"` in an enum        | `PAID = "paid"`                   |

> **Why?** Every Python library uses these names, so the code reads like the ecosystem around it.

### Favor full names
<!-- rule: GN2 -->

Use full words: `exception` not `e` or `exc`, `delete_message` not `del_msg`, `index` not `i`.

**Exception:** established acronyms (`url`, `sql`, `api`) and `_` for a value you ignore.

> **Why?** Code is read far more often than it is typed, and an abbreviation has to be decoded every time.

### Capitalise acronyms the PEP 8 way
<!-- rule: GN3 -->

Write an acronym in full capitals in a class name (`HTTPClient`, `GPSProvider`) and in lower case in a `snake_case`
name (`parse_gps_sql`).

> **Why?** It matches the standard library (`HTTPServer`, `JSONDecoder`), which is what PEP 8 asks for.

### Avoid context duplication
<!-- rule: GN4 -->

Drop the prefix the context already gives: in `product/service.py` the function is `create()`, not
`create_product()`; on `Product` the field is `name`, not `product_name`.

> **Why?** The call already reads `product_service.create()`: the name stays short and is still unique where it
> is used.

### Avoid double plurals
<!-- rule: GN5 -->

Pluralise only the last noun: `driver_loads`, not `drivers_loads`.

> **Why?** One plural is enough to say it is a collection.

### Don't shadow builtins
<!-- rule: GN6 -->

Never name a variable, a parameter, a function or a module after a builtin: `id`, `type`, `list`, `input`, `filter`,
`format`. Add the subject (`product_id`, `document_type`).

| ❌ Wrong:                          | ✅ Right:                                  |
|-----------------------------------|-------------------------------------------|
| `def find_one(id: int):`          | `def find_one(product_id: int):`          |
| `list = repository.find_all()`    | `products = repository.find_all()`        |

> **Why?** The builtin stops working in that scope, and the error appears where it is called, not where it was
> shadowed.

## Type naming

### Class naming
<!-- rule: TN1 -->

Name a class as a noun that says what it is or what job it does: `Product`, `InvoiceRenderer`, `PriceCalculator`.
Never `Helper`, `Utils`, `Common` or `Misc` in a class name or a module name.

> **Why?** The name says the job, and a `utils` module is where unrelated code goes to hide.

### Protocol and implementation naming
<!-- rule: TN2 -->

Name a `Protocol` after its role, without a prefix or a suffix (`Mailer`, `GPSProvider`). Name an implementation as
the technology plus the role (`SMTPMailer`, `SamsaraGPSProvider`). Never `IMailer`, `MailerProtocol` or
`MailerInterface`.

> **Why?** Callers depend on the role name; only the place that wires the application mentions the technology.

### Base class naming
<!-- rule: TN3 -->

Prefix a base class that carries shared code with `Base`: `BaseImporter`.

> **Why?** `Base` is the prefix most Python frameworks use, so readers spot at once that the class is not used
> directly.

### Exception naming
<!-- rule: TN4 -->

End the name of every exception class with `Error`: `ProductNotFoundError`.

> **Why?** PEP 8 asks for it, and the suffix makes `raise` and `except` lines read clearly.

### Enum naming
<!-- rule: TN5 -->

Name an enum as a singular noun without a suffix: `OrderStatus`, not `OrderStatusEnum` or `OrderStatuses`.

> **Why?** The standard library and the ecosystem name enums like any other class, and `OrderStatus.PAID` reads as
> one value.

### Boolean naming
<!-- rule: TN6 -->

Start the name of a boolean variable, field, parameter and function with `is_`, `has_`, `can_` or `should_`.

| ❌ Wrong:                    | ✅ Right:                       |
|-----------------------------|--------------------------------|
| `active: bool`              | `is_active: bool`              |
| `def taxes(self) -> bool:`  | `def has_taxes(self) -> bool:` |

> **Why?** The prefix says the value is a yes or a no before the reader looks up its type.

## Function and symbol naming

### Function naming
<!-- rule: MN1 -->

Name a function as a verb phrase. A function that returns a `bool` has no side effects. A `@property` is cheap and
does no I/O; anything that queries or computes heavily is a method.

| ❌ Wrong:                                                   | ✅ Right:                                   |
|------------------------------------------------------------|--------------------------------------------|
| `def invoice(order: Order) -> Invoice:`                    | `def create_invoice(order: Order) -> Invoice:` |
| `@property` `def orders(self)` that queries the database   | `def find_orders(self) -> list[Order]:`    |

> **Why?** The name tells the caller what they get and what it costs.

### Event naming
<!-- rule: MN2 -->

Name an event class after what happened: the resource followed by a past-tense verb (`UserCreated`,
`OrderShipped`). One class is one event. Name a handler after what it does (`send_welcome_email`), never after the
event or the entity.

| ❌ Wrong:                          | ✅ Right:                    |
|-----------------------------------|-----------------------------|
| `class UserCreate:`               | `class UserCreated:`        |
| `def on_user_created(event):`     | `def send_welcome_email(event):` |

> **Why?** Events describe facts and handlers describe reactions, so a second reaction to the same event never needs
> a confusing second name.
