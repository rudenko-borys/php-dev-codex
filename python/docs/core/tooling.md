# Tooling

Part of the [Python developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

A rule that a tool can check is checked by the tool in the quality gate; review covers what is left. The
[`config/`](../../config) folder holds a ready [`pyproject.toml`](../../config/pyproject.toml) and
[`.pre-commit-config.yaml`](../../config/.pre-commit-config.yaml): copy them to the project root and replace the
package name. A comment in the config names the rule a setting serves.

| Job | Tool | Command |
|---|---|---|
| Dependencies and virtual environment | [uv](https://docs.astral.sh/uv/) | `uv sync` |
| Formatting | [Ruff](https://docs.astral.sh/ruff/) formatter | `uv run ruff format --check` |
| Lint | Ruff linter | `uv run ruff check` |
| Static types | [basedpyright](https://docs.basedpyright.com/), `strict` | `uv run basedpyright` |
| Tests and branch coverage | [pytest](https://docs.pytest.org/), pytest-cov | `uv run pytest --cov` |
| Module boundaries | [import-linter](https://import-linter.readthedocs.io/) | `uv run lint-imports` |
| Mutation testing | [mutmut](https://github.com/boxed/mutmut) | `uv run mutmut run` |
| Dependency audit | [deptry](https://deptry.com/), [pip-audit](https://github.com/pypa/pip-audit) | `uv run deptry src`, `uv run pip-audit` |
| Secret scan | [gitleaks](https://github.com/gitleaks/gitleaks) | pre-commit hook |

**What the tools check**

Each line was confirmed by running Ruff 0.17.8 and basedpyright 1.40.2 with the shipped config on code that breaks
the rule.

| Rule | Checked by |
|---|---|
| [Annotate every signature](types.md#annotate-every-signature) | Ruff `ANN001`, `ANN201` |
| [Compare singletons with is](types.md#compare-singletons-with-is) | Ruff `E711`, `F632` |
| [Comparison order](types.md#comparison-order) | Ruff `SIM300`, for a constant on the left; `None is value` is left to review |
| [Use booleans directly](types.md#use-booleans-directly) | Ruff `E712` |
| [Avoid Any and bare containers](types.md#avoid-any-and-bare-containers) | basedpyright `reportExplicitAny`, `reportAny`, `reportMissingTypeArgument` |
| [Use current type syntax](types.md#use-current-type-syntax) | Ruff `UP006`, `UP035`, `UP045`, and `TID251` for the `__future__` import |
| [Prefer match for enums and shapes](control-flow.md#prefer-match-for-enums-and-shapes) | basedpyright `reportMatchNotExhaustive` |
| [Avoid unnecessary nesting](control-flow.md#avoid-unnecessary-nesting) | Ruff `SIM102` |
| [Build collections with comprehensions](control-flow.md#build-collections-with-comprehensions) | Ruff `PERF401`, for the loop that appends |
| [Open resources with a context manager](control-flow.md#open-resources-with-a-context-manager) | Ruff `SIM115` |
| [Avoid unnecessary variables](variables-and-strings.md#avoid-unnecessary-variables) | Ruff `RET504` |
| [Don't reuse variables for different states](variables-and-strings.md#dont-reuse-variables-for-different-states) | Ruff `PLW2901`, for a loop variable |
| [Reduce function parameters](variables-and-strings.md#reduce-function-parameters) | Ruff `PLR0913` |
| [Make options keyword-only](variables-and-strings.md#make-options-keyword-only) | Ruff `FBT001`, for a `bool` |
| [Name magic numbers](variables-and-strings.md#name-magic-numbers) | Ruff `PLR2004`, in comparisons only |
| [Avoid mutable defaults and output arguments](variables-and-strings.md#avoid-mutable-defaults-and-output-arguments) | Ruff `B006` |
| [Use get for optional keys](variables-and-strings.md#use-get-for-optional-keys) | Ruff `SIM401` |
| [Unpack instead of indexing](variables-and-strings.md#unpack-instead-of-indexing) | Ruff `B905`, for `zip()` |
| [Use f-strings for interpolation](variables-and-strings.md#use-f-strings-for-interpolation) | Ruff `UP031`, `UP032`, `G004` |
| [Use pathlib for paths](variables-and-strings.md#use-pathlib-for-paths) | Ruff `PTH` |
| [Control scope with underscores](classes.md#control-scope-with-underscores) | Ruff `SLF001`, for access to a private member |
| [Write small functions](classes.md#write-small-functions) | Ruff `PLR0915`, `PLR0912`, `C901` |
| [Use timezone-aware datetimes](classes.md#use-timezone-aware-datetimes) | Ruff `DTZ003`, `DTZ005` |
| [Mark overriding methods](classes.md#mark-overriding-methods) | basedpyright `reportImplicitOverride` |
| [Keep modules free of side effects](classes.md#keep-modules-free-of-side-effects) | Ruff `PLW0603`, for `global` |
| [Log through a module logger](classes.md#log-through-a-module-logger) | Ruff `T201`, `TRY400` |
| [Raise specific exceptions](classes.md#raise-specific-exceptions) | Ruff `TRY002` |
| [Catch specific exceptions](classes.md#catch-specific-exceptions) | Ruff `E722`, `BLE001` |
| [Never swallow exceptions](classes.md#never-swallow-exceptions) | Ruff `S110`, `B904`, and `TID251` for `contextlib.suppress` |
| [Follow commenting standards](comments.md#follow-commenting-standards) | Ruff `ERA001`, for commented-out code |
| [Don't commit TODO comments](comments.md#dont-commit-todo-comments) | Ruff `FIX002` |
| [Remove dead code](comments.md#remove-dead-code) | Ruff `F401`, `F841`, `ARG001` |
| [Follow PEP 8 casing](naming.md#follow-pep-8-casing), [Exception naming](naming.md#exception-naming) | Ruff `N` |
| [Don't shadow builtins](naming.md#dont-shadow-builtins) | Ruff `A001`, `A002` |
| [Never block the event loop](async-and-security.md#never-block-the-event-loop) | Ruff `ASYNC230`, `ASYNC251` |
| [Run concurrent work in a task group](async-and-security.md#run-concurrent-work-in-a-task-group) | Ruff `TID251`, for `asyncio.gather` |
| [Set a timeout on every outbound call](async-and-security.md#set-a-timeout-on-every-outbound-call) | Ruff `S113`, for `requests` |
| [Never execute or unpickle untrusted input](async-and-security.md#never-execute-or-unpickle-untrusted-input) | Ruff `S301`, `S307` |
| [Pass subprocess arguments as a list](async-and-security.md#pass-subprocess-arguments-as-a-list) | Ruff `S602`, `PLW1510` |
| [Pass static type checking](project.md#pass-static-type-checking) | Ruff `TID251`, for `cast()`; basedpyright `reportUnnecessaryTypeIgnoreComment` |

The [Architecture](architecture.md) rules have no check yet: the package layout they need for import-linter contracts is
not fixed. Every other rule is checked in review. Among them: [Check optional values explicitly](types.md#check-optional-values-explicitly),
the nesting depth of [Keep if statements simple](control-flow.md#keep-if-statements-simple),
[Keep try blocks narrow](classes.md#keep-try-blocks-narrow), the naming rules beyond casing, and the testing rules
beyond [Assert exceptions precisely](testing.md#assert-exceptions-precisely).
