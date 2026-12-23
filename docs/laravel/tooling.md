# Laravel: tooling

Part of the [Laravel codex](README.md); the [index](../../README.md#rules) lists every rule.

A rule that a tool can check is checked by the tool in the project's quality gate; review covers what is left. These
are the tools and the settings that match this codex.

| Tool | Setting | Checks |
|---|---|---|
| [Pint](https://laravel.com/docs/pint) | preset `laravel` with the overrides below | formatting of the [PHP developer codex](../../README.md) |
| [Larastan](https://github.com/larastan/larastan) | `noEnvCallsOutsideOfConfig` (on by default) with `app/Modules/*/config` in `configDirectories` | [Read config, never env](infrastructure.md#read-config-never-env) |
| Larastan | `noImplicitQueryBuilderCall: true` | `Model::query()` in [Query through the model](eloquent.md#query-through-the-model) |
| Larastan | `checkOctaneCompatibility: true`, for an application that runs on Octane | request state kept in a singleton |
| [phpstan-strict-rules](https://github.com/phpstan/phpstan-strict-rules), [dead-code-detector](https://github.com/shipmonk-rnd/dead-code-detector) | included in `phpstan.neon` | [Pass static analysis](../core/types.md#pass-static-analysis), [Remove dead code](../core/comments.md#remove-dead-code) |
| [phpstan-disallowed-calls](https://github.com/spaze/phpstan-disallowed-calls) | the ban list below | `app()` in [Inject through the constructor](infrastructure.md#inject-through-the-constructor), `auth()` in [Pass the current user down](infrastructure.md#pass-the-current-user-down), `time()` and `date()` in [Read time from the framework](infrastructure.md#read-time-from-the-framework), manual transactions in [Wrap the use case in a transaction](transactions.md#wrap-the-use-case-in-a-transaction) |
| [Deptrac](https://deptrac.github.io/deptrac/) | per module: one layer for the public folders (`Contracts`, `Data`, `Enums`, `Events`, `Exceptions`), one for the models, resources, and rules, one for the rest; the ruleset lists which modules each module may use | [Import only the public surface](modules.md#import-only-the-public-surface), [Read models of lower modules only](modules.md#read-models-of-lower-modules-only), [Keep dependencies one-way](modules.md#keep-dependencies-one-way) |
| `Model::shouldBeStrict()` | switched on outside production, so the test suite runs under it | [Prevent N+1 queries](eloquent.md#prevent-n1-queries) |
| [Infection](https://infection.github.io/) | optional; managers and policies only, because feature tests make a full run slow | [Test both sides of authorization](testing.md#test-both-sides-of-authorization): a surviving mutant in a policy is a missing `403` test |

Pint's `laravel` preset differs from the codex in three places. Override them in `pint.json`:

```json
{
    "preset": "laravel",
    "rules": {
        "not_operator_with_successor_space": false,
        "cast_spaces": {"space": "none"},
        "declare_strict_types": true
    }
}
```

The ban list for phpstan-disallowed-calls, in `phpstan.neon`. `allowExceptIn` bans a call only in the listed folders.
Larastan resolves the `DB` facade to the connection, so the connection class is the one to name.

```neon
includes:
    - vendor/spaze/phpstan-disallowed-calls/extension.neon

parameters:
    disallowedFunctionCalls:
        -
            function: ['app()', 'resolve()']
            message: 'type-hint the dependency instead'
            allowExceptIn:
                - app/Modules/*/Controllers/*
                - app/Modules/*/Managers/*
                - app/Modules/*/Services/*
                - app/Modules/*/Repositories/*
                - app/Modules/*/Clients/*
        -
            function: 'auth()'
            message: 'take the user as an argument'
            allowExceptIn:
                - app/Modules/*/Managers/*
                - app/Modules/*/Services/*
                - app/Modules/*/Repositories/*
                - app/Modules/*/Clients/*
                - app/Modules/*/Rules/*
        -
            function: ['time()', 'date()']
            message: 'use now()'

    disallowedStaticCalls:
        -
            method: 'Illuminate\Support\Facades\App::make()'
            message: 'type-hint the dependency instead'
            allowExceptIn:
                - app/Modules/*/Controllers/*
                - app/Modules/*/Managers/*
                - app/Modules/*/Services/*
                - app/Modules/*/Repositories/*
                - app/Modules/*/Clients/*
        -
            method: 'Illuminate\Support\Facades\Auth::*()'
            message: 'take the user as an argument'
            allowExceptIn:
                - app/Modules/*/Managers/*
                - app/Modules/*/Services/*
                - app/Modules/*/Repositories/*
                - app/Modules/*/Clients/*
                - app/Modules/*/Rules/*
        -
            method:
                - 'Carbon\Carbon::now()'
                - 'Carbon\CarbonImmutable::now()'
                - 'Illuminate\Support\Carbon::now()'
            message: 'use now()'
        -
            method:
                - 'Illuminate\Database\Connection::beginTransaction()'
                - 'Illuminate\Database\Connection::commit()'
                - 'Illuminate\Database\Connection::rollBack()'
            message: 'use the closure form DB::transaction()'
```

Deptrac sees imports, not queries: it cannot tell a read of another module's model from a write, so
[Let the writer own the table](modules.md#let-the-writer-own-the-table) stays a review rule. Generate `deptrac.yaml` from the
module folders, so a new module is covered without a hand edit.

## Sources

Laravel documents no module structure, so the module rules rest on talks and articles by practitioners.

- Wendell Adriel, [Modular Monoliths: Creating Real Boundaries Before Reaching for Microservices](https://wendelladriel.com/blog/modular-monoliths-creating-real-boundaries-before-reaching-for-microservices)
  (2026): public contracts and internal implementation, calls for answers and events for facts, table and transaction
  ownership, a small shared kernel.
- Steve McDougall, [Building modular systems in Laravel](https://www.juststeveking.com/articles/building-modular-systems-in-laravel-a-practical-guide/)
  (2025): Laravel-style folders inside a module, a service behind an interface as the cross-module contract, modules
  by business domain.
- Mateus Guimarães, [Unveiling the Modular Monolith](https://speakerdeck.com/mateusjatenee/unveiling-the-modular-monolith-laracon-eu-2024)
  (Laracon EU 2024): grouping by context, data classes as contracts, module services and events.
- Mohamed Said, [Modular Monolith in Laravel: Enforcing Bounded Contexts Without a Framework](https://msaied.com/articles/modular-monolith-in-laravel-enforcing-bounded-contexts-without-a-framework)
  (2026): contracts, events, and the container as the only channels between modules.
- [avosalmon/modular-monolith-laravel](https://github.com/avosalmon/modular-monolith-laravel) (Laracon Online 2022):
  a module may depend on other modules' `Contracts/` and nothing else.
- Kirsten Westeinde, [Deconstructing the Monolith](https://shopify.engineering/deconstructing-monolith-designing-software-maximizes-developer-productivity)
  (Shopify, 2019): move files first, isolate behind public APIs second, enforce last.

**Where this codex deliberately differs**

- Eloquent models, resources, and validation rules cross a module boundary downward and read-only
  ([Read models of lower modules only](modules.md#read-models-of-lower-modules-only)); the sources allow data classes only.
- Migrations, factories, and tests stay global ([Keep schema and tests global](modules.md#keep-schema-and-tests-global));
  several sources keep them inside each module.
- Modules use Laravel's own folder names and a fixed call direction
  ([Follow the call direction](modules.md#follow-the-call-direction)) instead of `Application/Domain/Infrastructure/Presentation`
  folders.
