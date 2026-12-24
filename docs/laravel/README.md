# Laravel codex

[![PHP](https://img.shields.io/badge/v8.5-blue?logo=php&labelColor=grey&logoColor=white)](https://www.php.net)
[![Laravel](https://img.shields.io/badge/v13-blue?logo=laravel&labelColor=grey)](https://laravel.com/docs)

---

## About

Rules for writing Laravel applications: how to use the framework's own features and how to structure an application
as modules. These pages extend the core of the [PHP developer codex](../../README.md); every core rule applies here
too, and where both speak about the same thing the Laravel form wins.

Rules follow [RULE_FORMAT](../../RULE_FORMAT.md). IDs use the prefixes `LV` (framework) and `MA` (module architecture).
The agent version is `agent/rules/laravel/framework.md` (framework rules) and `agent/rules/laravel/modules.md`
(module architecture); `bin/check-sync.php` checks both.

Target stack for all examples: PHP 8.5, Laravel 13, PHPUnit 13.

**Where the Laravel form replaces a codex rule**

| Codex rule | In a Laravel application |
|---|---|
| [Layered architecture](../core/architecture.md#layered-architecture), [Directory tree](../core/architecture.md#directory-tree) | [Module architecture](modules.md#module-architecture) |
| [Composite service](../core/architecture.md#composite-service) | the module service: [Expose a module through its service](modules.md#expose-a-module-through-its-service) |
| [Inject the clock](../core/classes.md#inject-the-clock) | [Read time from the framework](infrastructure.md#read-time-from-the-framework) |
| [Convert enums at the boundaries](../core/classes.md#convert-enums-at-the-boundaries) | [Map enums through the framework](http-boundary.md#map-enums-through-the-framework) |
| [Validate at the presentation layer](../core/architecture.md#validate-at-the-presentation-layer) | [Validate with form requests](http-boundary.md#validate-with-form-requests) |
| [Wrap a use case in one transaction](../core/architecture.md#wrap-a-use-case-in-one-transaction) | `DB::transaction()` in the manager: [Wrap the use case in a transaction](transactions.md#wrap-the-use-case-in-a-transaction) |
| [Run side effects after the commit](../core/architecture.md#run-side-effects-after-the-commit) | the framework waits for the commit: [Dispatch side effects after commit](transactions.md#dispatch-side-effects-after-commit) |
| [Inject configuration values](../core/architecture.md#inject-configuration-values) | `#[Config]`: [Read config, never env](infrastructure.md#read-config-never-env) |
| [Build fixtures with builders](../core/testing.md#build-fixtures-with-builders) | [Build data with factories](testing.md#build-data-with-factories) |
| [Event subscriber naming](../core/naming.md#event-subscriber-naming) | suffix `Listener`: [Name jobs, listeners, and commands](transactions.md#name-jobs-listeners-and-commands) |
| [Model without defaults](../core/architecture.md#model-without-defaults), [Model without logic](../core/architecture.md#model-without-logic), the `Model` suffix in [Class naming](../core/naming.md#class-naming) | they describe a data class in `Data/`; an Eloquent model in `Models/` follows [Keep models to mapping](eloquent.md#keep-models-to-mapping) |
| [Fetch-only repository](../core/architecture.md#fetch-only-repository): `Manager::get()` as the one place that throws | the repository `findOneOrFail()` throws: [Look models up through the repository](http-boundary.md#look-models-up-through-the-repository) |
| [Inject dependencies through the constructor](../core/architecture.md#inject-dependencies-through-the-constructor): an interface for every Infrastructure dependency | an interface only at a boundary: [Write interfaces only at a boundary](modules.md#write-interfaces-only-at-a-boundary) |

## Pages

| Page | Covers |
|---|---|
| [HTTP boundary](http-boundary.md) | controllers, form requests, resources, routes, pagination, authorization |
| [Eloquent](eloquent.md) | models, casts, queries, repositories |
| [Transactions and side effects](transactions.md) | transactions, after-commit dispatch, queued work, events, the schedule |
| [Container, config, and infrastructure](infrastructure.md) | injection, config, the current user, HTTP clients, cache, time, errors, logging |
| [Migrations and generators](migrations.md) | safe migrations, generators, model PHPDoc |
| [Testing](testing.md) | feature tests, factories, fakes, time, authorization |
| [Module architecture](modules.md) | the `MA` rules: how an application is split into modules |
| [Tooling](tooling.md) | the tools that check these rules, and the sources |
