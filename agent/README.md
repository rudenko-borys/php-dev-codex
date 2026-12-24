# PHP codex for Claude Code

The agent version of the [PHP developer codex](../README.md): the same rules, rewritten for an AI coding agent.
One line per rule, keyed by the same IDs, split into files that Claude Code loads always or only when it touches
matching paths.

## What is here

| Path | Purpose | Loaded |
|------|---------|--------|
| `rules/core/php-core.md` | Types, control flow, parameters, strings, classes, enums, exceptions, comments | every session |
| `rules/core/naming.md` | General, type, method, event naming | every session |
| `rules/core/architecture.md` | Layers, directory tree, models, repositories, services, DI | every session |
| `rules/core/git.md` | Branch, commit, PR conventions | every session |
| `rules/core/routing.md` | Route paths, HTTP methods and status codes (`RN*`) | when editing controllers and route files |
| `rules/core/tests.md` | Test structure, naming, doubles, fixtures | when editing `tests/` |
| `rules/symfony/presentation.md` | Symfony commands, handlers, boundary validation | when editing `Presentation/`, controllers, commands |
| `rules/laravel/framework.md` | Laravel framework rules (`LV*`), agent version of `docs/laravel/` | every session |
| `rules/laravel/modules.md` | Laravel module architecture (`MA*`), agent version of `docs/laravel/modules.md` | every session |

A project takes `core/` and the folder of its framework. Always-on files total about 140 lines (about 240 with the two
Laravel files); the docs recommend keeping `CLAUDE.md` under 200 lines and moving everything else into
`.claude/rules/`, which is what this layout does.

## Install into a project

```bash
CODEX=/path/to/php-dev-codex          # this repository
PROJECT=/path/to/your-project
FRAMEWORK=symfony                     # or laravel

mkdir -p "$PROJECT/.claude/rules"
cp -R "$CODEX/agent/rules/core" "$CODEX/agent/rules/$FRAMEWORK" "$PROJECT/.claude/rules/"
```

Claude Code reads `.claude/rules/` with its subfolders. `core/routing.md` serves both frameworks:
`laravel/framework.md` cites its rules (RN2, RN4).

Then add a pointer to the project's own `CLAUDE.md` so the rules are applied and cited:

```markdown
## Code rules

Coding rules live in `.claude/rules/` (PHP developer codex) and apply to every PHP file. Cite rule IDs
(`CM5`, `AD1`) when reviewing or explaining a change.
```

Commit all of it.

To stay on the latest codex instead of copying, add this repository as a git submodule and symlink the two folders:

```bash
git submodule add git@github.com:rudenko-borys/php-dev-codex.git tools/codex
ln -s ../../tools/codex/agent/rules/core .claude/rules/codex-core
ln -s ../../tools/codex/agent/rules/symfony .claude/rules/codex-symfony   # or laravel
```

Claude Code follows symlinks inside `.claude/rules/`. Keep project-specific rules in separate files next to the
symlinks (`.claude/rules/project.md`): a rule the project overrides is written there with the ID it replaces, and the
codex folders stay untouched, so updating the codex is a copy or a submodule bump.

## Adjust per project

- `rules/core/routing.md`, `rules/symfony/presentation.md` and `rules/core/tests.md`: edit the `paths:` globs if the
  project layout differs.
- PHPStan level: the rules say "project level, `max` for new projects"; set the real one in `phpstan.neon` and run
  it in the project's quality gate (CI, pre-commit, or your agent framework's gates).
- `rules/core/git.md`: skip it when the project already has a git workflow (a skill, `CONTRIBUTING.md`, or an agent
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

The pages under `docs/` are the source of truth. After changing a rule there, change the matching line here and
run:

```bash
php bin/check-sync.php
```

It fails when an ID exists on one side only, appears twice, the index in `README.md` is stale, or a link points
nowhere. It also fails when the two
sides name different code: an identifier in backticks in an agent line that its rule never mentions, or a call,
attribute or member named in a rule's text that its agent line lacks.
