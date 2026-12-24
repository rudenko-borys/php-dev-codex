# Python codex for Claude Code

The agent version of the [Python developer codex](../README.md): the same rules, one line per rule, keyed by the same
IDs. [agent/README.md](../../agent/README.md) of the PHP codex explains how agent rules are written; the same holds
here.

| Path | Purpose | Loaded |
|------|---------|--------|
| `rules/core/python-core.md` | Project setup, quality gate, types, control flow, parameters, strings, classes, enums, exceptions, comments, async, security | every session |
| `rules/core/naming.md` | General, type, function and event naming | every session |
| `rules/core/architecture.md` | Entry points, explicit dependencies, settings, schemas | every session |
| `rules/core/tests.md` | Test structure, naming, fakes, fixtures | when editing `tests/` |

## Install into a project

```bash
CODEX=/path/to/php-dev-codex          # this repository
PROJECT=/path/to/your-project

mkdir -p "$PROJECT/.claude/rules"
cp -R "$CODEX/python/agent/rules/core" "$PROJECT/.claude/rules/"
cp "$CODEX/python/config/pyproject.toml" "$CODEX/python/config/.pre-commit-config.yaml" "$PROJECT/"   # new project only
```

The git rules are shared with the PHP codex: copy `agent/rules/core/git.md` from the repository root too, unless the
project has its own git workflow.

## Keep in sync

The pages under `python/docs/` are the source of truth. After changing a rule there, change the matching line here
and run:

```bash
php bin/check-sync.php python
```
