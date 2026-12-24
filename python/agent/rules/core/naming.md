# Python codex: naming rules

Always loaded. IDs match the human codex.

## General naming

- **GN1 Follow PEP 8 casing**: `snake_case` modules, functions, methods, variables, fields; `PascalCase` classes and type aliases; `UPPER_SNAKE_CASE` constants and enum members (`PAID = "paid"`).
- **GN2 Favor full names**: `exception` not `e` or `exc`, `delete_message` not `del_msg`, `index` not `i`. Exception: established acronyms (`url`, `sql`, `api`), `_` for an ignored value.
- **GN3 Capitalise acronyms the PEP 8 way**: full capitals in class names (`HTTPClient`, `GPSProvider`), lower case in `snake_case` names (`parse_gps_sql`).
- **GN4 Avoid context duplication**: in `product/service.py` the function is `create()`, not `create_product()`; on `Product` the field is `name`, not `product_name`.
- **GN5 Avoid double plurals**: `driver_loads`, never `drivers_loads`.
- **GN6 Don't shadow builtins**: never `id`, `type`, `list`, `input`, `filter`, `format` as a name; add the subject (`product_id`, `document_type`).

## Type naming

- **TN1 Class naming**: a noun that says what it is or does (`Product`, `InvoiceRenderer`, `PriceCalculator`). Never `Helper`, `Utils`, `Common`, `Misc` in a class or module name.
- **TN2 Protocol and implementation naming**: a `Protocol` is named after its role, no prefix or suffix (`Mailer`, `GPSProvider`); an implementation is technology + role (`SMTPMailer`, `SamsaraGPSProvider`). Never `IMailer`, `MailerProtocol`, `MailerInterface`.
- **TN3 Base class naming**: prefix `Base` for a base class that carries shared code (`BaseImporter`).
- **TN4 Exception naming**: suffix `Error` (`ProductNotFoundError`).
- **TN5 Enum naming**: singular noun, no suffix: `OrderStatus`, never `OrderStatusEnum` or `OrderStatuses`.
- **TN6 Boolean naming**: boolean variables, fields, parameters and functions start with `is_`, `has_`, `can_` or `should_` (`is_active`, `has_taxes()`).

## Function and symbol naming

- **MN1 Function naming**: verb phrase (`create_invoice()`). A function returning `bool` has no side effects. A `@property` is cheap and does no I/O; a query or heavy computation is a method (`find_orders()`).
- **MN2 Event naming**: event class = resource + past-tense verb (`UserCreated`, `OrderShipped`), one class per event; a handler is named after what it does (`send_welcome_email`), never after the event or the entity (`on_user_created`).
