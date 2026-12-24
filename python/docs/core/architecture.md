# Architecture

Part of the [Python developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Architecture

### Keep business logic out of entry points
<!-- rule: AD1 -->

An entry point (a route function, a command, a queue task) reads its input, calls the business logic, and shapes the
output. It holds no business rule and no query, so the same logic runs from HTTP, a command and a worker.

```python
# ❌ Wrong
@router.post("/orders/{order_id}/cancel")
def cancel_order(order_id: int, session: SessionDep) -> OrderRead:
    order = session.get(Order, order_id)
    if order is None or order.status is OrderStatus.SHIPPED:
        raise HTTPException(status_code=409)
    order.status = OrderStatus.CANCELLED
    session.commit()
    return OrderRead.model_validate(order)
```

```python
# ✅ Right
@router.post("/orders/{order_id}/cancel")
def cancel_order(order_id: int, session: SessionDep) -> OrderRead:
    order = order_service.cancel(session=session, order_id=order_id)

    return OrderRead.model_validate(order)
```

> **Why?** A rule written inside a route cannot be reused by a command or a worker, and can only be tested through
> HTTP.

### Pass dependencies explicitly
<!-- rule: AD2 -->

Everything a function or a class works with arrives as an argument: the database session, an HTTP client, the clock,
settings. Never reach for a module-level session, a global client or a thread-local.

| ❌ Wrong:                                             | ✅ Right:                                                   |
|------------------------------------------------------|------------------------------------------------------------|
| `from catalog.database import session` inside a service | `def cancel(*, session: Session, order_id: int) -> Order:` |

> **Why?** The signature then lists what the code touches, and a test passes a fake without patching anything.

### Read settings once
<!-- rule: AD3 -->

Declare configuration as one typed settings class, build it once at startup, and pass it, or the single value a
function needs, as an argument. Never read `os.environ` or call `os.getenv()` outside that class.

| ❌ Wrong:                                           | ✅ Right:                                                    |
|----------------------------------------------------|-------------------------------------------------------------|
| `timeout = int(os.environ["STOREFRONT_TIMEOUT"])` in a client | `class Settings(BaseSettings):` with `storefront_timeout: int` |

> **Why?** A missing or malformed variable fails at startup with its name, not in the middle of a request, and every
> setting has one place and one type.

### Separate transport schemas from stored models
<!-- rule: AD4 -->

A class that describes a request or a response is never the class that maps a table. Keep a schema for each
direction (`ProductCreate`, `ProductRead`) and convert at the entry point.

| ❌ Wrong:                                          | ✅ Right:                                                        |
|---------------------------------------------------|-----------------------------------------------------------------|
| `def create(product: Product) -> Product:` in a route, with `Product` the table model | `def create(payload: ProductCreate) -> ProductRead:` |

> **Why?** A new column otherwise becomes writable and readable through the API the day it is added, and a change
> of the API shape forces a change of the table.
