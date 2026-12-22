# PHP codex for Claude Code

The agent version of the [PHP developer codex](../README.md): the same rules, rewritten for an AI coding agent.
One line per rule, keyed by the same IDs, split into files that Claude Code loads always or only when it touches
matching paths.

## What is here

| Path | Purpose | Loaded |
|------|---------|--------|
| `rules/php-core.md` | Types, control flow, parameters, strings, classes, enums, exceptions, comments | every session |
| `rules/naming.md` | General, type, method, event naming | every session |
| `rules/architecture.md` | Layers, directory tree, models, repositories, services, DI | every session |
| `rules/git.md` | Branch, commit, PR conventions | every session |
| `rules/routing.md` | Route paths, HTTP methods and status codes (`RN*`) | when editing controllers and route files, Symfony and Laravel |
| `rules/presentation.md` | Symfony commands, handlers, boundary validation | when editing `Presentation/`, controllers, commands; Symfony projects only |
| `rules/tests.md` | Test structure, naming, doubles, fixtures | when editing `tests/` |
| `rules/laravel.md` | Laravel framework rules (`LV*`), agent version of `LARAVEL.md` | every session, Laravel projects only |
| `rules/modules.md` | Laravel module architecture (`MA*`), agent version of `LARAVEL.md` | every session, Laravel projects only |

Always-on files total about 140 lines (about 240 with the two Laravel files); the docs recommend keeping `CLAUDE.md` under 200 lines and moving
everything else into `.claude/rules/`, which is what this layout does.

## Install into a project

```bash
CODEX=/path/to/php-dev-codex          # this repository
PROJECT=/path/to/your-project

mkdir -p "$PROJECT/.claude/rules"
cp "$CODEX"/agent/rules/*.md            "$PROJECT/.claude/rules/"
```

In a project that is not Laravel, delete `laravel.md` and `modules.md` after copying. In a Laravel project keep them
and delete `presentation.md`: its paths and naming rules are for Symfony, and `laravel.md` covers the same ground.
`routing.md` stays in both: `laravel.md` cites its rules (RN2, RN4).

Then add a pointer to the project's own `CLAUDE.md` so the rules are applied and cited:

```markdown
## Code rules

Coding rules live in `.claude/rules/` (PHP developer codex) and apply to every PHP file. Cite rule IDs
(`CM5`, `AD1`) when reviewing or explaining a change.
```

Commit all of it.

To stay on the latest codex instead of copying, add this repository as a git submodule and symlink:

```bash
git submodule add git@github.com:rudenko-borys/php-dev-codex.git tools/codex
ln -s ../../tools/codex/agent/rules .claude/rules/codex
```

Claude Code follows symlinks inside `.claude/rules/`. Keep project-specific rules in separate files next to the
symlink (`.claude/rules/project.md`).

## Adjust per project

- `rules/routing.md`, `rules/presentation.md` and `rules/tests.md`: edit the `paths:` globs if the project layout differs.
- PHPStan level: the rules say "project level, `max` for new projects"; set the real one in `phpstan.neon` and run
  it in the project's quality gate (CI, pre-commit, or your agent framework's gates).
- `rules/git.md`: skip it when the project already has a git workflow (a skill, `CONTRIBUTING.md`, or an agent
  framework that owns branches, commits, and worktrees); two sources for the commit format is one too many.
- Drop a rule file you don't need (a project without Messenger can delete `SN2` lines); run
  `php bin/check-sync.php` in this repository only, not in the project.

## How the agent version is written

- **One line per rule**, `- **ID Heading**: instruction.` The ID lets reviews cite the human codex.
- **Numbers over adjectives**: "max 3 parameters", "level max", "never nest deeper than 2".
- **Every carve-out inline** as `Exception:`; agents don't infer exceptions.
- **Prohibition + replacement**: "never `empty()`; use `$value === null`".
- **No Why paragraphs, no TOC, no HTML tables**: each of those costs tokens on every turn and adds nothing an agent
  acts on. The first sentence of the human `Why` is kept only where it changes behaviour in unseen cases.
- **Enforce with tools where possible**: php-cs-fixer, PHPStan, and tests run in the project's quality gate; the
  prose covers only what tools can't check (naming semantics, architecture, test design).
- **Emphasis is rare**: a single `IMPORTANT` line is noticed, ten are ignored. If a project keeps violating a rule,
  repeat that one rule in its `CLAUDE.md`, not the whole list.

## Keep in sync

`README.md` and `LARAVEL.md` are the source of truth. After changing a rule there, change the matching line here and
run:

```bash
php bin/check-sync.php
```

It fails when an ID exists on one side only, appears twice, or a table of contents is stale. It also fails when the two
sides name different code: an identifier in backticks in an agent line that its rule never mentions, or a call,
attribute or member named in a rule's text that its agent line lacks.
