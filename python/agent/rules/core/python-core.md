# Python codex: core rules

Always loaded. IDs match headings in the human codex (`python/docs/` of php-dev-codex). Cite IDs in reviews.
Stack: Python 3.15, uv, Ruff, basedpyright strict, pytest 9. Run every tool through `uv run`. A rule a tool checks
still applies when the tool is not installed.

## Project setup

- **PS1 Use the src layout**: package in `src/<package>/`, tests in `tests/` beside it, one `pyproject.toml` at the root. Never the package next to `pyproject.toml`, never tests inside the package.
- **PS2 Manage the project with uv**: `uv add`, `uv add --dev`, commit `uv.lock`, run tools with `uv run`. Never `pip install`, never `requirements.txt` as the source of truth.
- **PS3 Keep all tool config in pyproject.toml**: never `setup.cfg`, `setup.py`, `.flake8`, `mypy.ini`, `pytest.ini`, `pyrightconfig.json`, `.coveragerc`. Exception: `.pre-commit-config.yaml`.
- **PS4 Pin the Python version once**: `requires-python` in `pyproject.toml` and the same version in `.python-version`; never repeat it in a tool section.
- **PS5 Pin the quality tools**: Ruff, basedpyright and pytest are pinned exactly in the `dev` group (`ruff==0.17.8`) and upgraded in a change of their own; hooks and CI call them through `uv run`.

## Quality gate

- **QG1 Format with Ruff**: `ruff format`, line length 99. Never format by hand, never Black or isort beside it, never switch the formatter off for a block.
- **QG2 Lint with a chosen list of rule sets**: Ruff rule sets are selected by name, never `ALL`. A `# noqa` carries the rule code and the reason on the same line.
- **QG3 Pass static type checking**: `basedpyright` in `strict` mode, zero errors. Fix order: (1) fix the code; (2) narrow an untyped library value with `isinstance()`, never `cast()`; (3) install the stub package or write a stub in `stubs/`; (4) `# pyright: ignore[rule]` only for a confirmed checker or library bug, with the rule name and an issue link on the same line. Never a bare `# type: ignore`.
- **QG4 Enforce module boundaries with import-linter**: which packages may import which is an import-linter contract in `pyproject.toml`, run with `lint-imports`. Never add an ignored import to get green; move the code.
- **QG5 Measure branch coverage**: branch coverage with a `fail_under` floor. Never lower the floor, never `# pragma: no cover` on code that can run.
- **QG6 Run mutation tests on changed code**: `mutmut` on the code a change touches, before review. A surviving mutant gets a test, or `# pragma: no mutate` with the reason on the same line.
- **QG7 Audit dependencies**: `deptry` (unused, undeclared, transitive) and `pip-audit` (vulnerabilities); fix a finding in the same change.
- **QG8 Scan for secrets**: a secret scanner (`gitleaks`) runs before every commit and in CI. Never commit a key, token or password, also not in a test or an example.
- **QG9 Run the gate before every commit**: pre-commit hooks run formatter, linter, type checker and secret scan; CI runs the full gate with tests. Never `--no-verify`.

## Types and comparisons

- **TC1 Annotate every signature**: every parameter and every return value, `-> None` included.
- **TC2 Compare singletons with is**: `is` / `is not` for `None` and sentinels, `==` / `!=` for values. Never `== None`, never `is` on a number or a string.
- **TC3 Comparison order**: variable left, constant right: `value is None`, `limit > 10`; never `None is value`, `10 < limit`.
- **TC4 Use booleans directly**: `if valid:`, `return not active`; never `== True`, `is False`. Exception: a `bool | None` is compared with `is None` first.
- **TC5 Check optional values explicitly**: truthiness only for a `bool` and a collection. For `int | None`, `str | None` use `is None`; for empty string or zero use `== ""`, `== 0`. `if discount:` skips a valid `0`.
- **TC6 Avoid Any and bare containers**: never `Any`, never bare `list`, `dict`, `tuple`; write `list[Product]`, `dict[str, int]`. Unknown type: `object`, then narrow. `Never` for a function that always raises.
- **TC7 Use current type syntax**: `X | None`, `list[int]`, `type` aliases, bracket type parameters (`def first[T](...)`). Never `Optional`, `Union`, `List`, `Dict`, a module-level `TypeVar`, or `from __future__ import annotations`.
- **TC8 Accept abstract types, return concrete ones**: parameters take `Iterable`, `Sequence`, `Mapping` from `collections.abc`; return values are `list`, `dict`.

## Control flow

- **CF1 Prefer match for enums and shapes**: `match` for an enum, a type or a data shape with 3+ cases. No `case _:` on an enum: the type checker reports the missing member. Plain value to value: a `dict`.
- **CF2 Assign in a condition only with a lone walrus**: `:=` only when the whole condition is the assignment and its test (`if (match := PATTERN.search(line)) is not None:`, `while chunk := stream.read(CHUNK_SIZE):`). Never inside a larger expression, a comprehension or a call argument.
- **CF3 Avoid unnecessary nesting**: join nested `if` with `and` when neither has an `else`.
- **CF4 Keep if statements simple**: guard clauses, no `else` after `return` or `raise`, conditional expression for a value-only `if`/`else`. Never nest deeper than 2 levels (a loop counts); extract a function.
- **CF5 Build collections with comprehensions**: comprehension instead of a loop that only appends; one `for`, at most one `if`, no side effects. More than that is a loop or a function.
- **CF6 Open resources with a context manager**: files, locks, connections, temporary directories open in `with`; never `close()` by hand.

## Variables and parameters

- **VP1 Avoid unnecessary variables**: `return repository.find_one(product_id)`, not assign-then-return. Keep a variable only when its name explains a complex expression.
- **VP2 Don't reuse variables for different states**: a new name per transformation (`full_name`, then `clean_name`); never overwrite a loop variable, never rebind a name to another type.
- **VP3 Reduce function parameters**: max 5 parameters, `self` and `cls` not counted; group more into a dataclass.
- **VP4 Make options keyword-only**: a `*` before every option; every `bool` parameter is keyword-only: `def export(rows, path, *, overwrite: bool, batch_size: int)`, called with `overwrite=True`.
- **VP5 Name magic numbers**: a number with a meaning is a module-level `Final` constant (`GRAMS_IN_KILOGRAM: Final = 1000`). Exception: `0`, `1`, literals in tests.
- **VP6 Avoid flag arguments**: no `bool` that switches behaviour; two functions (`send()`, `send_reminder()`) or an enum. Exception: a boolean that is data (`is_active=True`), by keyword.
- **VP7 Avoid mutable defaults and output arguments**: never `[]`, `{}`, `set()` as a default; use `None` or an immutable value (`tags: Sequence[str] = ()`). Return a result, never mutate an argument.
- **VP8 Use get for optional keys**: `options.get("limit", 10)`, not a membership test first; `[key]` when the key must exist.
- **VP9 Use built-in search functions**: `any()`, `all()`, `next()` with a default, `in`; never a loop that searches and breaks.
- **VP10 Unpack instead of indexing**: unpack tuples, `enumerate()` instead of a counter, `zip(..., strict=True)`.

## Strings and formatting

- **SF1 Use f-strings for interpolation**: never `%`, `.format()` or `+`. Exception: logging passes values as arguments (`logger.info("Imported %s rows", count)`), never an f-string.
- **SF2 Let the formatter choose quotes**: `ruff format` writes double quotes; never choose by hand.
- **SF3 Keep the magic trailing comma**: every multi-line collection, argument list and parameter list ends with a comma.
- **SF4 Use pathlib for paths**: `pathlib.Path` everywhere (`base_dir / "exports" / name`, `path.read_text()`); never `os.path`, string joins or bare `open(path)`.

## Classes and functions

- **CM1 Control scope with underscores**: `_` prefix on every module-level name, attribute and method outside the public API (`_normalize_row()`); never touch another object's `_` member (`order._lines`); start private.
- **CM2 Write small functions**: max 30 statements, 10 branches, cyclomatic complexity 10. Exception: declarative code (schemas, settings, route tables).
- **CM3 Use timezone-aware datetimes**: `datetime.now(UTC)`; never `datetime.now()` or `datetime.utcnow()`. Store and compute in UTC, convert for display only.
- **CM4 Make data classes immutable**: a class that carries data is `@dataclass(frozen=True, slots=True, kw_only=True)`. Never an `__init__` that only copies arguments to `self`, never a `tuple` or `dict` for related values. Exception: a class with internal mutable state is not frozen.
- **CM5 Mark overriding methods**: `@override` on every method that overrides a base method or implements a method of a `Protocol` the class inherits from.
- **CM6 Describe a dependency with a Protocol**: a dependency with more than one implementation (a test fake counts) is typed with a `Protocol`; `ABC` only for a base class that carries shared code.
- **CM7 Separate commands from queries**: a function changes state and returns `None`, or returns a value with no side effects. Never a `bool` or optional id as a success signal; raise. Exception: a function that creates something returns it.
- **CM8 Keep the clock out of business logic**: never `datetime.now()` or `time.time()` in business logic; take `now: datetime` as a keyword parameter or call an injected `Clock`. Only an entry point reads the real clock.
- **CM9 Keep modules free of side effects**: a module defines constants, functions and classes only. No connection, settings read or work at import time (`create_engine()` at module level), never `global`. Script code sits in `main()` under `if __name__ == "__main__":`.
- **CM10 Prefer a function to a static method**: module-level function instead of `@staticmethod`; `@classmethod` only for a named constructor (`Money.from_cents()`).
- **CM11 Log through a module logger**: never `print()`. `logger = logging.getLogger(__name__)` per module; `logger.exception()` inside `except`, not `logger.error()` with the exception as an argument; never log a secret or a whole request body.

## Enums

- **EN1 Use string enums for persisted values**: anything stored, sent or configured is a `StrEnum` with explicit values; never `auto()`, never string constants. `IntEnum` only when the value is a number by nature.
- **EN2 Convert enums at the boundaries**: the boundary converts raw input (enum-typed schema field or command option). `ProductStatus(raw)` only where no mapping exists, turning `ValueError` into a validation error. Inside the app pass the enum, never `.value`.

## Exceptions

- **EX1 Raise specific exceptions**: never `raise Exception`. Own class for a domain failure (`ProductNotFoundError`), built-in (`ValueError`, `TypeError`, `LookupError`) for a programming error.
- **EX2 Catch specific exceptions**: never bare `except:` or `except Exception`. Exception: the outermost boundary (framework exception handler, worker loop) catches `Exception` to log with `logger.exception()` and return an error or fail the job.
- **EX3 Keep try blocks narrow**: the `try` body holds only the call that can raise what the handler names; success code goes after the block or into `else`.
- **EX4 Create a base exception per domain**: one base per domain (`class CatalogError(Exception)`), every exception of the domain subclasses it (`ProductNotFoundError(CatalogError)`).
- **EX5 Never swallow exceptions**: an `except` re-raises with `from exception`, logs with `logger.exception()`, or returns a fallback that is part of the contract. Never `except ...: pass`, never `contextlib.suppress()`.
- **EX6 Write exception messages consistently**: full sentence, capitalised, period, value in double quotes; built inside the exception class from constructor arguments, which stay as attributes: `raise ProductNotFoundError(product_id)`.

## Comments and docstrings

- **CO1 Eliminate redundant docstrings**: no docstring that repeats the signature, no types in a docstring. Write one only for what name and types don't say: a side effect, an exception, a unit, a non-obvious rule.
- **CO2 Write docstrings in Google style**: imperative one-line summary, then `Args:`, `Returns:`, `Raises:` only for what is not obvious.
- **CO3 Follow commenting standards**: a comment says why, not what. Never commented-out code, never a reference to a task, a pull request or a person.
- **CO4 Refactor instead of explaining**: a comment that explains how a block works becomes a well-named function (`is_product_manager(user)`).
- **CO5 Don't commit TODO comments**: no `TODO`, `FIXME`, `XXX`; do it now or open an issue.
- **CO6 Remove dead code**: delete unused modules, functions, parameters, variables and imports in the same change.

## Async

- **AS1 Never block the event loop**: in `async def` no `time.sleep()`, `open()`, sync HTTP or DB client (`requests.get()`, `path.read_text()`); use the async equivalent (`asyncio.sleep()`, `httpx.AsyncClient`) or `asyncio.to_thread()`.
- **AS2 Run concurrent work in a task group**: `async with asyncio.TaskGroup() as group:` and `group.create_task()`; never `asyncio.gather()`, never `asyncio.create_task()` without keeping the task.
- **AS3 Start the event loop only at an entry point**: `asyncio.run()` only in a command, a worker or a script's `main()`; never in library or application code.

## Security

- **SC1 Set a timeout on every outbound call**: explicit timeout on the client or the call (`httpx.AsyncClient(timeout=REQUEST_TIMEOUT)`, `requests.get(url, timeout=REQUEST_TIMEOUT)`); never the library default.
- **SC2 Never execute or unpickle untrusted input**: never `eval()`, `exec()`, `pickle.loads()`, `yaml.load()` on outside data; JSON or `yaml.safe_load()`.
- **SC3 Pass subprocess arguments as a list**: `subprocess.run(["convert", name], check=True)`; never `shell=True`, never a joined command string.
- **SC4 Bind query parameters**: never interpolate a value into SQL; query builder or `text()` with `:name` parameters and `bindparams()`, also for own values.
- **SC5 Keep secrets in a secret type**: credentials are `pydantic.SecretStr` in settings, unwrapped with `get_secret_value()` only at the call that sends them. Never hard-coded, never in a log, an exception message or a `repr`.
