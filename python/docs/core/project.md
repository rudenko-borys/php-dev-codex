# Project setup and quality gate

Part of the [Python developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Project setup

### Use the src layout
<!-- rule: PS1 -->

Put the package in `src/<package>/` and the tests in `tests/` beside it, with one `pyproject.toml` at the root. Never
put the package next to `pyproject.toml`, and never put tests inside the package.

```text
catalog/
├── pyproject.toml
├── uv.lock
├── src/
│   └── catalog/
└── tests/
```

> **Why?** Tests then import the installed package, not the working folder, so a file missing from the build fails in
> CI instead of in production.

### Manage the project with uv
<!-- rule: PS2 -->

Add dependencies with `uv add` and development tools with `uv add --dev`, commit `uv.lock`, and run every tool
through `uv run`. Never `pip install` into a shared interpreter, and never keep a `requirements.txt` as the source of
truth.

| ❌ Wrong:                              | ✅ Right:          |
|---------------------------------------|-------------------|
| `pip install httpx`                   | `uv add httpx`    |
| `pip install -r requirements-dev.txt` | `uv sync`         |
| `pytest`                              | `uv run pytest`   |

> **Why?** One lockfile gives every machine and every CI run the same versions.

### Keep all tool config in pyproject.toml
<!-- rule: PS3 -->

Configure every tool in `pyproject.toml`. Never add `setup.cfg`, `setup.py`, `.flake8`, `mypy.ini`, `pytest.ini`,
`pyrightconfig.json`, or `.coveragerc`.

**Exception:** `.pre-commit-config.yaml`, which pre-commit reads only from its own file.

> **Why?** There is one file to review when a quality setting changes, and no tool silently reads a stale config from
> a second file.

### Pin the Python version once
<!-- rule: PS4 -->

Set `requires-python` in `pyproject.toml` and the same version in `.python-version`. Don't repeat it in tool sections:
Ruff and basedpyright read it from `requires-python`.

> **Why?** With a single source for the version, the linter, the type checker and the runtime never disagree about
> which syntax is allowed.

### Pin the quality tools
<!-- rule: PS5 -->

Pin Ruff, basedpyright and pytest to an exact version in the `dev` dependency group (`ruff==0.17.8`), and upgrade
them in a change of their own. Run them in hooks and in CI through `uv run`, so the version comes from `uv.lock`
everywhere.

> **Why?** A new release of a linter or a type checker adds checks. With a floating version the gate turns red on
> code nobody touched, on a different day for each developer.

## Quality gate

### Format with Ruff
<!-- rule: QG1 -->

Format every file with `ruff format`, at a line length of 99. Never format by hand, never run Black or isort beside
Ruff, and never switch the formatter off for a block.

> **Why?** Formatting stops being a review topic: the diff shows only changes in behaviour.

### Lint with a chosen list of rule sets
<!-- rule: QG2 -->

Select Ruff rule sets by name; the list in [`config/pyproject.toml`](../../config/pyproject.toml) is the starting
point. Never select `ALL`. A `# noqa` names the rule code and gives the reason on the same line.

| ❌ Wrong:                          | ✅ Right:                                                            |
|-----------------------------------|---------------------------------------------------------------------|
| `select = ["ALL"]`                | `select = ["A", "ANN", "ARG", ...]`                                 |
| `data = pickle.loads(blob)  # noqa` | `data = pickle.loads(blob)  # noqa: S301 -- our own signed cache file` |

> **Why?** Every rule set in the list is a decision somebody made. `ALL` switches on whatever the next release adds,
> including rules that contradict this codex.

### Pass static type checking
<!-- rule: QG3 -->

Code passes `basedpyright` in `strict` mode with zero errors. Resolve a reported error in this order:

1. Fix the code: add the missing annotation, the `None` check, the return type.
2. If the untyped value comes from a library, narrow it with a real check (`isinstance()`). Never use `cast()`.
3. If the library ships no types, install its stub package or write a stub in `stubs/`.
4. `# pyright: ignore[rule]` is allowed only for a confirmed bug of the checker or the library, with the rule name
   and a link to the issue on the same line.

| ❌ Wrong:                                  | ✅ Right:                                                                  |
|-------------------------------------------|---------------------------------------------------------------------------|
| `order.ship()  # type: ignore`            | `if order is not None: order.ship()`                                      |
| `product = cast(Product, client.fetch())` | `if not isinstance(product, Product): raise TypeError(...)` after the call |

> **Why?** The type checker is the only reviewer that checks every call site on every change, and a runtime check
> protects production as well as satisfying the checker.

### Enforce module boundaries with import-linter
<!-- rule: QG4 -->

Describe which packages may import which as import-linter contracts in `pyproject.toml` and run `lint-imports` in
the gate. Never add an ignored import to a contract to get the build green; move the code.

> **Why?** An import rule that lives only in a document is broken by the first hurried import. A contract fails the
> build.

### Measure branch coverage
<!-- rule: QG5 -->

Run the tests with branch coverage and a `fail_under` floor. Never lower the floor to merge a change, and never add
`# pragma: no cover` to code that can run.

> **Why?** Line coverage counts an `if` without an `else` test as covered. Branch coverage shows the path nobody ran.

### Run mutation tests on changed code
<!-- rule: QG6 -->

Run `mutmut` on the code a change touches before asking for review, not on the whole project in every CI run. A
surviving mutant gets a test that kills it, or a `# pragma: no mutate` comment with the reason on the same line.

> **Why?** Coverage proves that a line ran. A surviving mutant proves that no test would notice if the line were
> wrong.

### Audit dependencies
<!-- rule: QG7 -->

Run `deptry` to catch dependencies that are declared but unused, imported but undeclared, or only transitive, and
`pip-audit` to catch known vulnerabilities. Fix a finding in the same change.

> **Why?** A transitive import works until the package that brought it drops it, and an unused dependency is attack
> surface with no benefit.

### Scan for secrets
<!-- rule: QG8 -->

Run a secret scanner (`gitleaks`) before every commit and in CI. Never commit a key, a token or a password, also not
in a test or an example; a leaked secret is revoked, not deleted from the history.

> **Why?** A secret in a commit is public to everyone who can read the repository, forever.

### Run the gate before every commit
<!-- rule: QG9 -->

Install the pre-commit hooks so the formatter, the linter, the type checker and the secret scan run before each
commit, and run the full gate, tests included, in CI. Never commit with `--no-verify`.

> **Why?** A failure caught before the commit costs seconds; the same failure caught in CI costs a round trip.
