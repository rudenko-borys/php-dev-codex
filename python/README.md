# Python developer codex

[![Python](https://img.shields.io/badge/v3.15-blue?logo=python&labelColor=grey&logoColor=white)](https://www.python.org)

---

## About

A set of opinionated rules and conventions for writing consistent, readable, and maintainable Python code. It has
the shape of the [PHP developer codex](../README.md) in the same repository: every rule has a stable ID, a
prescriptive text, an example and a reason, and follows [RULE_FORMAT](../RULE_FORMAT.md), with `python` code blocks.
The rules themselves are Python conventions, not PHP rules translated.

Python code style extends [PEP 8](https://peps.python.org/pep-0008/) and
[PEP 257](https://peps.python.org/pep-0257/), so code must also follow them. The
[Google Python Style Guide](https://google.github.io/styleguide/pyguide.html) decides what neither a PEP nor this
codex covers.

Target stack for all examples: Python 3.15, uv, Ruff 0.17, basedpyright, pytest 9.

Two groups of rules are shared with the PHP codex and are not repeated here:
[Git](../docs/core/git.md) (`GT`) and [Routing naming](../docs/core/routing.md) (`RN`).

For AI coding agents there is a dedicated version, one line per rule under the same IDs: see
[agent/README.md](agent/README.md). The tools that check the rules, and a ready config, are in
[Tooling](docs/core/tooling.md).

---

## Rules

**Core: every Python project**

- [Project setup](docs/core/project.md#project-setup)
    * `PS1` [Use the src layout](docs/core/project.md#use-the-src-layout)
    * `PS2` [Manage the project with uv](docs/core/project.md#manage-the-project-with-uv)
    * `PS3` [Keep all tool config in pyproject.toml](docs/core/project.md#keep-all-tool-config-in-pyprojecttoml)
    * `PS4` [Pin the Python version once](docs/core/project.md#pin-the-python-version-once)
    * `PS5` [Pin the quality tools](docs/core/project.md#pin-the-quality-tools)
- [Quality gate](docs/core/project.md#quality-gate)
    * `QG1` [Format with Ruff](docs/core/project.md#format-with-ruff)
    * `QG2` [Lint with a chosen list of rule sets](docs/core/project.md#lint-with-a-chosen-list-of-rule-sets)
    * `QG3` [Pass static type checking](docs/core/project.md#pass-static-type-checking)
    * `QG4` [Enforce module boundaries with import-linter](docs/core/project.md#enforce-module-boundaries-with-import-linter)
    * `QG5` [Measure branch coverage](docs/core/project.md#measure-branch-coverage)
    * `QG6` [Run mutation tests on changed code](docs/core/project.md#run-mutation-tests-on-changed-code)
    * `QG7` [Audit dependencies](docs/core/project.md#audit-dependencies)
    * `QG8` [Scan for secrets](docs/core/project.md#scan-for-secrets)
    * `QG9` [Run the gate before every commit](docs/core/project.md#run-the-gate-before-every-commit)
- [Types and comparisons](docs/core/types.md#types-and-comparisons)
    * `TC1` [Annotate every signature](docs/core/types.md#annotate-every-signature)
    * `TC2` [Compare singletons with is](docs/core/types.md#compare-singletons-with-is)
    * `TC3` [Comparison order](docs/core/types.md#comparison-order)
    * `TC4` [Use booleans directly](docs/core/types.md#use-booleans-directly)
    * `TC5` [Check optional values explicitly](docs/core/types.md#check-optional-values-explicitly)
    * `TC6` [Avoid Any and bare containers](docs/core/types.md#avoid-any-and-bare-containers)
    * `TC7` [Use current type syntax](docs/core/types.md#use-current-type-syntax)
    * `TC8` [Accept abstract types, return concrete ones](docs/core/types.md#accept-abstract-types-return-concrete-ones)
- [Control flow](docs/core/control-flow.md#control-flow)
    * `CF1` [Prefer match for enums and shapes](docs/core/control-flow.md#prefer-match-for-enums-and-shapes)
    * `CF2` [Assign in a condition only with a lone walrus](docs/core/control-flow.md#assign-in-a-condition-only-with-a-lone-walrus)
    * `CF3` [Avoid unnecessary nesting](docs/core/control-flow.md#avoid-unnecessary-nesting)
    * `CF4` [Keep if statements simple](docs/core/control-flow.md#keep-if-statements-simple)
    * `CF5` [Build collections with comprehensions](docs/core/control-flow.md#build-collections-with-comprehensions)
    * `CF6` [Open resources with a context manager](docs/core/control-flow.md#open-resources-with-a-context-manager)
- [Variables and parameters](docs/core/variables-and-strings.md#variables-and-parameters)
    * `VP1` [Avoid unnecessary variables](docs/core/variables-and-strings.md#avoid-unnecessary-variables)
    * `VP2` [Don't reuse variables for different states](docs/core/variables-and-strings.md#dont-reuse-variables-for-different-states)
    * `VP3` [Reduce function parameters](docs/core/variables-and-strings.md#reduce-function-parameters)
    * `VP4` [Make options keyword-only](docs/core/variables-and-strings.md#make-options-keyword-only)
    * `VP5` [Name magic numbers](docs/core/variables-and-strings.md#name-magic-numbers)
    * `VP6` [Avoid flag arguments](docs/core/variables-and-strings.md#avoid-flag-arguments)
    * `VP7` [Avoid mutable defaults and output arguments](docs/core/variables-and-strings.md#avoid-mutable-defaults-and-output-arguments)
    * `VP8` [Use get for optional keys](docs/core/variables-and-strings.md#use-get-for-optional-keys)
    * `VP9` [Use built-in search functions](docs/core/variables-and-strings.md#use-built-in-search-functions)
    * `VP10` [Unpack instead of indexing](docs/core/variables-and-strings.md#unpack-instead-of-indexing)
- [Strings and formatting](docs/core/variables-and-strings.md#strings-and-formatting)
    * `SF1` [Use f-strings for interpolation](docs/core/variables-and-strings.md#use-f-strings-for-interpolation)
    * `SF2` [Let the formatter choose quotes](docs/core/variables-and-strings.md#let-the-formatter-choose-quotes)
    * `SF3` [Keep the magic trailing comma](docs/core/variables-and-strings.md#keep-the-magic-trailing-comma)
    * `SF4` [Use pathlib for paths](docs/core/variables-and-strings.md#use-pathlib-for-paths)
- [Classes and functions](docs/core/classes.md#classes-and-functions)
    * `CM1` [Control scope with underscores](docs/core/classes.md#control-scope-with-underscores)
    * `CM2` [Write small functions](docs/core/classes.md#write-small-functions)
    * `CM3` [Use timezone-aware datetimes](docs/core/classes.md#use-timezone-aware-datetimes)
    * `CM4` [Make data classes immutable](docs/core/classes.md#make-data-classes-immutable)
    * `CM5` [Mark overriding methods](docs/core/classes.md#mark-overriding-methods)
    * `CM6` [Describe a dependency with a Protocol](docs/core/classes.md#describe-a-dependency-with-a-protocol)
    * `CM7` [Separate commands from queries](docs/core/classes.md#separate-commands-from-queries)
    * `CM8` [Keep the clock out of business logic](docs/core/classes.md#keep-the-clock-out-of-business-logic)
    * `CM9` [Keep modules free of side effects](docs/core/classes.md#keep-modules-free-of-side-effects)
    * `CM10` [Prefer a function to a static method](docs/core/classes.md#prefer-a-function-to-a-static-method)
    * `CM11` [Log through a module logger](docs/core/classes.md#log-through-a-module-logger)
- [Enums](docs/core/classes.md#enums)
    * `EN1` [Use string enums for persisted values](docs/core/classes.md#use-string-enums-for-persisted-values)
    * `EN2` [Convert enums at the boundaries](docs/core/classes.md#convert-enums-at-the-boundaries)
- [Exceptions](docs/core/classes.md#exceptions)
    * `EX1` [Raise specific exceptions](docs/core/classes.md#raise-specific-exceptions)
    * `EX2` [Catch specific exceptions](docs/core/classes.md#catch-specific-exceptions)
    * `EX3` [Keep try blocks narrow](docs/core/classes.md#keep-try-blocks-narrow)
    * `EX4` [Create a base exception per domain](docs/core/classes.md#create-a-base-exception-per-domain)
    * `EX5` [Never swallow exceptions](docs/core/classes.md#never-swallow-exceptions)
    * `EX6` [Write exception messages consistently](docs/core/classes.md#write-exception-messages-consistently)
- [Comments and docstrings](docs/core/comments.md#comments-and-docstrings)
    * `CO1` [Eliminate redundant docstrings](docs/core/comments.md#eliminate-redundant-docstrings)
    * `CO2` [Write docstrings in Google style](docs/core/comments.md#write-docstrings-in-google-style)
    * `CO3` [Follow commenting standards](docs/core/comments.md#follow-commenting-standards)
    * `CO4` [Refactor instead of explaining](docs/core/comments.md#refactor-instead-of-explaining)
    * `CO5` [Don't commit TODO comments](docs/core/comments.md#dont-commit-todo-comments)
    * `CO6` [Remove dead code](docs/core/comments.md#remove-dead-code)
- [General naming](docs/core/naming.md#general-naming)
    * `GN1` [Follow PEP 8 casing](docs/core/naming.md#follow-pep-8-casing)
    * `GN2` [Favor full names](docs/core/naming.md#favor-full-names)
    * `GN3` [Capitalise acronyms the PEP 8 way](docs/core/naming.md#capitalise-acronyms-the-pep-8-way)
    * `GN4` [Avoid context duplication](docs/core/naming.md#avoid-context-duplication)
    * `GN5` [Avoid double plurals](docs/core/naming.md#avoid-double-plurals)
    * `GN6` [Don't shadow builtins](docs/core/naming.md#dont-shadow-builtins)
- [Type naming](docs/core/naming.md#type-naming)
    * `TN1` [Class naming](docs/core/naming.md#class-naming)
    * `TN2` [Protocol and implementation naming](docs/core/naming.md#protocol-and-implementation-naming)
    * `TN3` [Base class naming](docs/core/naming.md#base-class-naming)
    * `TN4` [Exception naming](docs/core/naming.md#exception-naming)
    * `TN5` [Enum naming](docs/core/naming.md#enum-naming)
    * `TN6` [Boolean naming](docs/core/naming.md#boolean-naming)
- [Function and symbol naming](docs/core/naming.md#function-and-symbol-naming)
    * `MN1` [Function naming](docs/core/naming.md#function-naming)
    * `MN2` [Event naming](docs/core/naming.md#event-naming)
- [Architecture](docs/core/architecture.md#architecture)
    * `AD1` [Keep business logic out of entry points](docs/core/architecture.md#keep-business-logic-out-of-entry-points)
    * `AD2` [Pass dependencies explicitly](docs/core/architecture.md#pass-dependencies-explicitly)
    * `AD3` [Read settings once](docs/core/architecture.md#read-settings-once)
    * `AD4` [Separate transport schemas from stored models](docs/core/architecture.md#separate-transport-schemas-from-stored-models)
- [Async](docs/core/async-and-security.md#async)
    * `AS1` [Never block the event loop](docs/core/async-and-security.md#never-block-the-event-loop)
    * `AS2` [Run concurrent work in a task group](docs/core/async-and-security.md#run-concurrent-work-in-a-task-group)
    * `AS3` [Start the event loop only at an entry point](docs/core/async-and-security.md#start-the-event-loop-only-at-an-entry-point)
- [Security](docs/core/async-and-security.md#security)
    * `SC1` [Set a timeout on every outbound call](docs/core/async-and-security.md#set-a-timeout-on-every-outbound-call)
    * `SC2` [Never execute or unpickle untrusted input](docs/core/async-and-security.md#never-execute-or-unpickle-untrusted-input)
    * `SC3` [Pass subprocess arguments as a list](docs/core/async-and-security.md#pass-subprocess-arguments-as-a-list)
    * `SC4` [Bind query parameters](docs/core/async-and-security.md#bind-query-parameters)
    * `SC5` [Keep secrets in a secret type](docs/core/async-and-security.md#keep-secrets-in-a-secret-type)
- [Testing](docs/core/testing.md#testing)
    * `TS1` [Mirror the source tree](docs/core/testing.md#mirror-the-source-tree)
    * `TS2` [Name tests by scenario](docs/core/testing.md#name-tests-by-scenario)
    * `TS3` [Structure tests as Arrange, Act, Assert](docs/core/testing.md#structure-tests-as-arrange-act-assert)
    * `TS4` [Test one action per test](docs/core/testing.md#test-one-action-per-test)
    * `TS5` [Parametrize variants](docs/core/testing.md#parametrize-variants)
    * `TS6` [Fake the boundaries, never patch](docs/core/testing.md#fake-the-boundaries-never-patch)
    * `TS7` [Build test data with builders](docs/core/testing.md#build-test-data-with-builders)
    * `TS8` [Use intent-revealing test data](docs/core/testing.md#use-intent-revealing-test-data)
    * `TS9` [Test pure logic with properties](docs/core/testing.md#test-pure-logic-with-properties)
    * `TS10` [Assert exceptions precisely](docs/core/testing.md#assert-exceptions-precisely)
    * `TS11` [Keep fixtures narrow](docs/core/testing.md#keep-fixtures-narrow)
    * `TS12` [Never force a test green](docs/core/testing.md#never-force-a-test-green)
