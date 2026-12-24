# Async and security

Part of the [Python developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Async

### Never block the event loop
<!-- rule: AS1 -->

Inside an `async def` never call blocking I/O: no `time.sleep()`, no `open()`, no synchronous HTTP or database client.
Use the async equivalent, or move the call off the loop with `asyncio.to_thread()`.

| ❌ Wrong:                              | ✅ Right:                                         |
|---------------------------------------|--------------------------------------------------|
| `time.sleep(1)` in a coroutine        | `await asyncio.sleep(1)`                         |
| `requests.get(url)` in a coroutine    | `await client.get(url)` with an `httpx.AsyncClient` |
| `path.read_text()` in a coroutine     | `await asyncio.to_thread(path.read_text)`        |

> **Why?** One blocking call stops every other request the process is serving until it returns.

### Run concurrent work in a task group
<!-- rule: AS2 -->

Start concurrent coroutines in an `asyncio.TaskGroup`. Never `asyncio.gather()`, and never `asyncio.create_task()`
without keeping the task.

```python
# ❌ Wrong
prices, stock = await asyncio.gather(fetch_prices(sku), fetch_stock(sku))
```

```python
# ✅ Right
async with asyncio.TaskGroup() as group:
    prices_task = group.create_task(fetch_prices(sku))
    stock_task = group.create_task(fetch_stock(sku))

prices, stock = prices_task.result(), stock_task.result()
```

> **Why?** When one task fails, a task group cancels the others and raises. `gather()` leaves them running, and a task
> nobody holds can be garbage-collected in the middle of its work.

### Start the event loop only at an entry point
<!-- rule: AS3 -->

Never call `asyncio.run()` inside library or application code. Only an entry point (a command, a worker, a script's
`main()`) starts the loop; everything below it is `async def` and awaited.

> **Why?** `asyncio.run()` fails when a loop is already running, so a function that calls it cannot be used from
> async code at all.

## Security

### Set a timeout on every outbound call
<!-- rule: SC1 -->

Give every outbound HTTP call an explicit timeout, on the client or on the call. Never rely on the library default.

| ❌ Wrong:                    | ✅ Right:                                     |
|-----------------------------|----------------------------------------------|
| `httpx.AsyncClient()`       | `httpx.AsyncClient(timeout=REQUEST_TIMEOUT)` |
| `requests.get(url)`         | `requests.get(url, timeout=REQUEST_TIMEOUT)` |

> **Why?** A call without a timeout waits as long as the other side stays silent, and holds a worker with it.

### Never execute or unpickle untrusted input
<!-- rule: SC2 -->

Never pass data from outside the process to `eval()`, `exec()`, `pickle.loads()` or `yaml.load()`. Parse it with a
format that cannot run code: JSON, or `yaml.safe_load()`.

> **Why?** Each of these runs code chosen by whoever wrote the input.

### Pass subprocess arguments as a list
<!-- rule: SC3 -->

Run a subprocess with an argument list and `check=True`. Never `shell=True`, and never build a command by joining
strings.

| ❌ Wrong:                                            | ✅ Right:                                              |
|-----------------------------------------------------|-------------------------------------------------------|
| `subprocess.run("convert " + name, shell=True)`     | `subprocess.run(["convert", name], check=True)`       |

> **Why?** With a list no shell parses the value, so a file name cannot become a second command, and `check=True`
> turns a failed command into an exception instead of a result nobody reads.

### Bind query parameters
<!-- rule: SC4 -->

Never interpolate a value into SQL. Use the query builder, or `text()` with `:name` parameters, also for values from
your own code.

| ❌ Wrong:                                                 | ✅ Right:                                                              |
|----------------------------------------------------------|-----------------------------------------------------------------------|
| `text(f"SELECT * FROM product WHERE sku = '{sku}'")`     | `text("SELECT * FROM product WHERE sku = :sku").bindparams(sku=sku)`  |

> **Why?** A bound parameter makes SQL injection impossible and lets the database reuse the query plan.

### Keep secrets in a secret type
<!-- rule: SC5 -->

Read every credential from settings into a secret type (`pydantic.SecretStr`) and unwrap it only at the call that
sends it. Never hard-code a secret, and never put one in a log, an exception message or a `repr`.

| ❌ Wrong:                    | ✅ Right:                                                  |
|-----------------------------|-----------------------------------------------------------|
| `api_key: str` in settings  | `api_key: SecretStr`, read with `api_key.get_secret_value()` |

> **Why?** A secret type prints as `**********`, so a logged settings object or a traceback does not leak the value.
