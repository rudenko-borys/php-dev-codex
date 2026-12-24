# PHP developer codex 📔

[![PHP](https://img.shields.io/badge/v8.5-blue?logo=php&labelColor=grey&logoColor=white)](https://www.php.net)
[![Symfony](https://img.shields.io/badge/v7.4-blue?logo=symfony&labelColor=grey)](https://symfony.com/doc/7.4/index.html)

<a href="https://github.com/vshymanskyy/StandWithUkraine/blob/main/docs/README.md">
  <img src="https://raw.githubusercontent.com/vshymanskyy/StandWithUkraine/main/banner2-no-action.svg" alt="Stand With Ukraine" />
</a>

---

## About

A set of opinionated rules and conventions for writing consistent, readable, and maintainable PHP code.

PHP code style extends [PSR-1](https://www.php-fig.org/psr/psr-1) and
[PER Coding Style 3.0](https://www.php-fig.org/per/coding-style/), the successor of PSR-12, so code must also follow
these standards to be compatible with this codex.

The codex has three parts. A project takes the first and the one for its framework:

| Part | Pages | Applies to |
|---|---|---|
| Core | [`docs/core/`](docs/core) | every PHP project |
| Symfony | [`docs/symfony/`](docs/symfony) | Symfony projects |
| Laravel | [`docs/laravel/`](docs/laravel/README.md) | Laravel projects; its start page lists the core rules it replaces |

This page is the index: every rule with its ID, linked to the page that explains it with examples and a reason.
To let agents and reviews point at a specific rule, every rule carries a stable ID in an invisible comment under its
heading (`<!-- rule: XX -->`). [RULE_FORMAT](RULE_FORMAT.md) describes how to write a rule.

For AI coding agents there is a dedicated version of this codex, one line per rule under the same IDs: see
[agent/README.md](agent/README.md). The tools that check the rules, and ready configs for them, are in
[Tooling](docs/core/tooling.md) and, for Laravel, in [Laravel tooling](docs/laravel/tooling.md).

Python has a codex of its own in the same repository: the [Python developer codex](python/README.md).

---

## Rules

**Core: every PHP project**

- [Types and comparisons](docs/core/types.md#types-and-comparisons)
    * `TC1` [Enable strict typing](docs/core/types.md#enable-strict-typing)
    * `TC2` [Use strict comparison operators](docs/core/types.md#use-strict-comparison-operators)
    * `TC3` [Comparison order](docs/core/types.md#comparison-order)
    * `TC4` [Compare booleans directly](docs/core/types.md#compare-booleans-directly)
    * `TC5` [Check things explicitly](docs/core/types.md#check-things-explicitly)
    * `TC6` [Avoid mixed and untyped arrays](docs/core/types.md#avoid-mixed-and-untyped-arrays)
    * `TC7` [Pass static analysis](docs/core/types.md#pass-static-analysis)
- [Control flow](docs/core/control-flow.md#control-flow)
    * `CF1` [Prefer match expressions](docs/core/control-flow.md#prefer-match-expressions)
    * `CF2` [Avoid assignments in conditions](docs/core/control-flow.md#avoid-assignments-in-conditions)
    * `CF3` [Avoid unnecessary nesting](docs/core/control-flow.md#avoid-unnecessary-nesting)
    * `CF4` [Keep if statements simple](docs/core/control-flow.md#keep-if-statements-simple)
- [Variables and parameters](docs/core/variables-and-strings.md#variables-and-parameters)
    * `VP1` [Avoid unnecessary variables](docs/core/variables-and-strings.md#avoid-unnecessary-variables)
    * `VP2` [Don't reuse variables for different states](docs/core/variables-and-strings.md#dont-reuse-variables-for-different-states)
    * `VP3` [Reduce function parameters](docs/core/variables-and-strings.md#reduce-function-parameters)
    * `VP4` [Use named arguments](docs/core/variables-and-strings.md#use-named-arguments)
    * `VP5` [Name numbers and complex regexes](docs/core/variables-and-strings.md#name-numbers-and-complex-regexes)
    * `VP6` [Avoid flag arguments](docs/core/variables-and-strings.md#avoid-flag-arguments)
    * `VP7` [Avoid output arguments](docs/core/variables-and-strings.md#avoid-output-arguments)
    * `VP8` [Use null-safe operators](docs/core/variables-and-strings.md#use-null-safe-operators)
    * `VP9` [Use array search functions](docs/core/variables-and-strings.md#use-array-search-functions)
    * `VP10` [Pipe chains of nested calls](docs/core/variables-and-strings.md#pipe-chains-of-nested-calls)
    * `VP11` [Mark secret parameters as sensitive](docs/core/variables-and-strings.md#mark-secret-parameters-as-sensitive)
- [Strings and formatting](docs/core/variables-and-strings.md#strings-and-formatting)
    * `SF1` [Use quotes properly](docs/core/variables-and-strings.md#use-quotes-properly)
    * `SF2` [Prefer sprintf for string concatenation](docs/core/variables-and-strings.md#prefer-sprintf-for-string-concatenation)
    * `SF3` [Add trailing comma](docs/core/variables-and-strings.md#add-trailing-comma)
- [Classes and methods](docs/core/classes.md#classes-and-methods)
    * `CM1` [Control scope via visibility](docs/core/classes.md#control-scope-via-visibility)
    * `CM2` [Write small and understandable methods](docs/core/classes.md#write-small-and-understandable-methods)
    * `CM3` [Use immutable dates](docs/core/classes.md#use-immutable-dates)
    * `CM4` [Use readonly classes and properties](docs/core/classes.md#use-readonly-classes-and-properties)
    * `CM5` [Make classes final](docs/core/classes.md#make-classes-final)
    * `CM6` [Use constructor property promotion](docs/core/classes.md#use-constructor-property-promotion)
    * `CM7` [Order class members](docs/core/classes.md#order-class-members)
    * `CM8` [Separate commands from queries](docs/core/classes.md#separate-commands-from-queries)
    * `CM9` [Inject the clock](docs/core/classes.md#inject-the-clock)
    * `CM10` [Use attributes instead of annotations](docs/core/classes.md#use-attributes-instead-of-annotations)
    * `CM12` [Chain on new without extra parentheses](docs/core/classes.md#chain-on-new-without-extra-parentheses)
    * `CM13` [Mark overriding methods](docs/core/classes.md#mark-overriding-methods)
- [Enums](docs/core/classes.md#enums)
    * `EN1` [Use backed enums for persisted values](docs/core/classes.md#use-backed-enums-for-persisted-values)
    * `EN2` [Convert enums at the boundaries](docs/core/classes.md#convert-enums-at-the-boundaries)
- [Exceptions](docs/core/classes.md#exceptions)
    * `EX1` [Throw specific exceptions](docs/core/classes.md#throw-specific-exceptions)
    * `EX2` [Catch specific exceptions](docs/core/classes.md#catch-specific-exceptions)
    * `EX3` [Extract try catch blocks](docs/core/classes.md#extract-try-catch-blocks)
    * `EX4` [Create a base exception per domain](docs/core/classes.md#create-a-base-exception-per-domain)
    * `EX5` [Never swallow exceptions](docs/core/classes.md#never-swallow-exceptions)
    * `EX6` [Write exception messages consistently](docs/core/classes.md#write-exception-messages-consistently)
- [Comments](docs/core/comments.md#comments)
    * `CO1` [Eliminate redundant PHPDoc](docs/core/comments.md#eliminate-redundant-phpdoc)
    * `CO2` [Document array element types with PHPDoc](docs/core/comments.md#document-array-element-types-with-phpdoc)
    * `CO3` [Follow commenting standards](docs/core/comments.md#follow-commenting-standards)
    * `CO4` [Refactor instead of explaining](docs/core/comments.md#refactor-instead-of-explaining)
    * `CO5` [Don't commit TODO comments](docs/core/comments.md#dont-commit-todo-comments)
    * `CO6` [Remove dead code](docs/core/comments.md#remove-dead-code)
- [General naming](docs/core/naming.md#general-naming)
    * `GN1` [Favor full names](docs/core/naming.md#favor-full-names)
    * `GN2` [Avoid uppercased abbreviations](docs/core/naming.md#avoid-uppercased-abbreviations)
    * `GN3` [Context duplication in naming](docs/core/naming.md#context-duplication-in-naming)
    * `GN4` [Avoid double plural constructions](docs/core/naming.md#avoid-double-plural-constructions)
    * `GN5` [Constant and enum case naming](docs/core/naming.md#constant-and-enum-case-naming)
- [Type naming](docs/core/naming.md#type-naming)
    * `TN1` [Class naming](docs/core/naming.md#class-naming)
    * `TN2` [Interface naming](docs/core/naming.md#interface-naming)
    * `TN3` [Abstract class naming](docs/core/naming.md#abstract-class-naming)
    * `TN4` [Trait naming](docs/core/naming.md#trait-naming)
    * `TN5` [Enum naming](docs/core/naming.md#enum-naming)
    * `TN6` [Property naming](docs/core/naming.md#property-naming)
- [Method and symbol naming](docs/core/naming.md#method-and-symbol-naming)
    * `MN1` [Method naming](docs/core/naming.md#method-naming)
    * `MN2` [Repository method naming](docs/core/naming.md#repository-method-naming)
    * `MN3` [Filler and provider method naming](docs/core/naming.md#filler-and-provider-method-naming)
    * `MN4` [Event naming](docs/core/naming.md#event-naming)
    * `MN6` [Event subscriber naming](docs/core/naming.md#event-subscriber-naming)
- [Routing naming](docs/core/routing.md#routing-naming)
    * `RN1` [Route path naming](docs/core/routing.md#route-path-naming)
    * `RN2` [HTTP methods for actions](docs/core/routing.md#http-methods-for-actions)
    * `RN3` [Nest resources one level deep](docs/core/routing.md#nest-resources-one-level-deep)
    * `RN4` [Filter, sort and paginate through query parameters](docs/core/routing.md#filter-sort-and-paginate-through-query-parameters)
    * `RN5` [Name non-CRUD actions as sub-resources](docs/core/routing.md#name-non-crud-actions-as-sub-resources)
- [ADRs](docs/core/architecture.md#adrs)
    * `AD1` [Layered architecture](docs/core/architecture.md#layered-architecture)
    * `AD2` [Directory tree](docs/core/architecture.md#directory-tree)
    * `AD3` [Model without defaults](docs/core/architecture.md#model-without-defaults)
    * `AD4` [Model without logic](docs/core/architecture.md#model-without-logic)
    * `AD5` [Fetch-only repository](docs/core/architecture.md#fetch-only-repository)
    * `AD6` [Composite service](docs/core/architecture.md#composite-service)
    * `AD7` [Service interaction](docs/core/architecture.md#service-interaction)
    * `AD8` [Inject dependencies through the constructor](docs/core/architecture.md#inject-dependencies-through-the-constructor)
    * `AD9` [Wrap third-party code](docs/core/architecture.md#wrap-third-party-code)
    * `AD10` [Validate at the presentation layer](docs/core/architecture.md#validate-at-the-presentation-layer)
    * `AD11` [Bind query parameters](docs/core/architecture.md#bind-query-parameters)
    * `AD12` [Wrap a use case in one transaction](docs/core/architecture.md#wrap-a-use-case-in-one-transaction)
    * `AD13` [Run side effects after the commit](docs/core/architecture.md#run-side-effects-after-the-commit)
    * `AD14` [Inject configuration values](docs/core/architecture.md#inject-configuration-values)
- [Testing](docs/core/testing.md#testing)
    * `TS1` [Mirror the source tree](docs/core/testing.md#mirror-the-source-tree)
    * `TS2` [Name tests by scenario](docs/core/testing.md#name-tests-by-scenario)
    * `TS3` [Structure tests as Arrange, Act, Assert](docs/core/testing.md#structure-tests-as-arrange-act-assert)
    * `TS4` [Test one action per test](docs/core/testing.md#test-one-action-per-test)
    * `TS5` [Use data providers for variants](docs/core/testing.md#use-data-providers-for-variants)
    * `TS6` [Mock only boundaries](docs/core/testing.md#mock-only-boundaries)
    * `TS7` [Build fixtures with builders](docs/core/testing.md#build-fixtures-with-builders)
    * `TS8` [Use intent-revealing test data](docs/core/testing.md#use-intent-revealing-test-data)
- [Git](docs/core/git.md#git)
    * `GT1` [Branch naming](docs/core/git.md#branch-naming)
    * `GT2` [Meaningful commits](docs/core/git.md#meaningful-commits)
    * `GT3` [Pull request naming](docs/core/git.md#pull-request-naming)
    * `GT4` [Use rebase](docs/core/git.md#use-rebase)
    * `GT5` [Squash](docs/core/git.md#squash)

**Symfony projects**

- [Symfony naming](docs/symfony/naming.md#symfony-naming)
    * `SN1` [Console command naming](docs/symfony/naming.md#console-command-naming)
    * `SN2` [Message handler naming](docs/symfony/naming.md#message-handler-naming)

**Laravel projects**

- [HTTP boundary](docs/laravel/http-boundary.md#http-boundary)
    * `LV1` [Keep controllers thin](docs/laravel/http-boundary.md#keep-controllers-thin)
    * `LV2` [Validate with form requests](docs/laravel/http-boundary.md#validate-with-form-requests)
    * `LV3` [Read typed input](docs/laravel/http-boundary.md#read-typed-input)
    * `LV4` [Write rules as arrays of rule objects](docs/laravel/http-boundary.md#write-rules-as-arrays-of-rule-objects)
    * `LV5` [Map enums through the framework](docs/laravel/http-boundary.md#map-enums-through-the-framework)
    * `LV6` [Authorize with policies](docs/laravel/http-boundary.md#authorize-with-policies)
    * `LV7` [Shape responses with API resources](docs/laravel/http-boundary.md#shape-responses-with-api-resources)
    * `LV8` [Return status codes by constant](docs/laravel/http-boundary.md#return-status-codes-by-constant)
    * `LV9` [Look models up through the repository](docs/laravel/http-boundary.md#look-models-up-through-the-repository)
    * `LV10` [Define routes declaratively](docs/laravel/http-boundary.md#define-routes-declaratively)
    * `LV11` [Paginate every collection](docs/laravel/http-boundary.md#paginate-every-collection)
- [Eloquent](docs/laravel/eloquent.md#eloquent)
    * `LV12` [Keep models to mapping](docs/laravel/eloquent.md#keep-models-to-mapping)
    * `LV13` [Use model attributes instead of boilerplate](docs/laravel/eloquent.md#use-model-attributes-instead-of-boilerplate)
    * `LV14` [Cast dates to immutable](docs/laravel/eloquent.md#cast-dates-to-immutable)
    * `LV15` [Guard mass assignment](docs/laravel/eloquent.md#guard-mass-assignment)
    * `LV16` [Prevent N+1 queries](docs/laravel/eloquent.md#prevent-n1-queries)
    * `LV17` [Let the database do the work](docs/laravel/eloquent.md#let-the-database-do-the-work)
    * `LV18` [Stream large result sets](docs/laravel/eloquent.md#stream-large-result-sets)
    * `LV19` [Prefer collections and helpers](docs/laravel/eloquent.md#prefer-collections-and-helpers)
    * `LV20` [Query through the model](docs/laravel/eloquent.md#query-through-the-model)
- [Transactions and side effects](docs/laravel/transactions.md#transactions-and-side-effects)
    * `LV21` [Wrap the use case in a transaction](docs/laravel/transactions.md#wrap-the-use-case-in-a-transaction)
    * `LV22` [Dispatch side effects after commit](docs/laravel/transactions.md#dispatch-side-effects-after-commit)
    * `LV23` [Queue slow and external work](docs/laravel/transactions.md#queue-slow-and-external-work)
    * `LV24` [Decouple modules with events](docs/laravel/transactions.md#decouple-modules-with-events)
    * `LV25` [Name jobs, listeners, and commands](docs/laravel/transactions.md#name-jobs-listeners-and-commands)
    * `LV26` [Keep the schedule in one file](docs/laravel/transactions.md#keep-the-schedule-in-one-file)
- [Container, config, and infrastructure](docs/laravel/infrastructure.md#container-config-and-infrastructure)
    * `LV27` [Inject through the constructor](docs/laravel/infrastructure.md#inject-through-the-constructor)
    * `LV28` [Read config, never env](docs/laravel/infrastructure.md#read-config-never-env)
    * `LV29` [Inject values with contextual attributes](docs/laravel/infrastructure.md#inject-values-with-contextual-attributes)
    * `LV30` [Pass the current user down](docs/laravel/infrastructure.md#pass-the-current-user-down)
    * `LV31` [Call external APIs through the HTTP client](docs/laravel/infrastructure.md#call-external-apis-through-the-http-client)
    * `LV32` [Cache with the framework primitives](docs/laravel/infrastructure.md#cache-with-the-framework-primitives)
    * `LV33` [Defer and parallelize deliberately](docs/laravel/infrastructure.md#defer-and-parallelize-deliberately)
    * `LV34` [Read time from the framework](docs/laravel/infrastructure.md#read-time-from-the-framework)
    * `LV35` [Map errors outside controllers](docs/laravel/infrastructure.md#map-errors-outside-controllers)
    * `LV36` [Log with placeholders and context](docs/laravel/infrastructure.md#log-with-placeholders-and-context)
- [Migrations and generators](docs/laravel/migrations.md#migrations-and-generators)
    * `LV37` [Write safe migrations](docs/laravel/migrations.md#write-safe-migrations)
    * `LV38` [Generate only global files](docs/laravel/migrations.md#generate-only-global-files)
    * `LV39` [Generate model PHPDoc](docs/laravel/migrations.md#generate-model-phpdoc)
- [Testing](docs/laravel/testing.md#testing)
    * `LV40` [Test features through HTTP](docs/laravel/testing.md#test-features-through-http)
    * `LV41` [Build data with factories](docs/laravel/testing.md#build-data-with-factories)
    * `LV42` [Fake the edges, not the application](docs/laravel/testing.md#fake-the-edges-not-the-application)
    * `LV43` [Control time in tests](docs/laravel/testing.md#control-time-in-tests)
    * `LV44` [Test both sides of authorization](docs/laravel/testing.md#test-both-sides-of-authorization)
    * `LV45` [Write PHPUnit tests](docs/laravel/testing.md#write-phpunit-tests)
- [Module architecture](docs/laravel/modules.md#module-architecture)
    * `MA1` [Group code by module](docs/laravel/modules.md#group-code-by-module)
    * `MA2` [Use the closed folder vocabulary](docs/laravel/modules.md#use-the-closed-folder-vocabulary)
    * `MA3` [Follow the call direction](docs/laravel/modules.md#follow-the-call-direction)
    * `MA4` [Return domain types from managers](docs/laravel/modules.md#return-domain-types-from-managers)
    * `MA5` [Type manager input](docs/laravel/modules.md#type-manager-input)
    * `MA6` [Separate entity managers from job services](docs/laravel/modules.md#separate-entity-managers-from-job-services)
    * `MA7` [Write interfaces only at a boundary](docs/laravel/modules.md#write-interfaces-only-at-a-boundary)
    * `MA8` [Expose a module through its service](docs/laravel/modules.md#expose-a-module-through-its-service)
    * `MA9` [Import only the public surface](docs/laravel/modules.md#import-only-the-public-surface)
    * `MA10` [Read models of lower modules only](docs/laravel/modules.md#read-models-of-lower-modules-only)
    * `MA11` [Keep dependencies one-way](docs/laravel/modules.md#keep-dependencies-one-way)
    * `MA12` [Publish events as completed facts](docs/laravel/modules.md#publish-events-as-completed-facts)
    * `MA13` [Let the writer own the table](docs/laravel/modules.md#let-the-writer-own-the-table)
    * `MA18` [Keep the shared module tiny](docs/laravel/modules.md#keep-the-shared-module-tiny)
    * `MA19` [Keep support classes pure](docs/laravel/modules.md#keep-support-classes-pure)
    * `MA14` [Wire a module in its provider](docs/laravel/modules.md#wire-a-module-in-its-provider)
    * `MA15` [Keep schema and tests global](docs/laravel/modules.md#keep-schema-and-tests-global)
    * `MA16` [Move without changing behaviour](docs/laravel/modules.md#move-without-changing-behaviour)
    * `MA17` [Split by responsibility, not by size](docs/laravel/modules.md#split-by-responsibility-not-by-size)
