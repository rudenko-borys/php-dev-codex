# PHP developer codex

This repository is a coding style guide, not an application. Three deliverables must stay in sync:

- `docs/`: the human codex, one page per topic. Every rule follows `RULE_FORMAT.md` exactly (heading,
  `<!-- rule: ID -->`, description, optional example, `> **Why?**`). Pages in `docs/core/` are the core, for
  every PHP project; `docs/symfony/` and `docs/laravel/` hold the rules of one framework. `docs/laravel/README.md`
  lists the core rules the Laravel form replaces. Laravel rules are `LV*` (framework) and `MA*` (module architecture).
- `README.md`: the index, every rule with its ID and a link to its page.
- `agent/rules/`: the Claude Code version, one line per rule with the same ID, in `core/`, `symfony/` and `laravel/`.
  `agent/README.md` explains the layout and the writing style for agent rules.

`python/` is the Python developer codex, a separate set of rules with the same three deliverables in the same layout
(`python/docs/`, `python/README.md`, `python/agent/rules/`, `python/config/`). Its target stack: Python 3.15, uv, Ruff,
basedpyright strict, pytest 9. Check it with `php bin/check-sync.php python`.

`config/` holds the PHP_CodeSniffer and PHPStan configs that `docs/core/tooling.md` points to; a comment above a sniff names
the rule it checks.

## Working on rules

- Read `RULE_FORMAT.md` before adding or editing a rule.
- A new rule needs: an entry on its page under `docs/` with the next free ID in its section, a line in the index in
  `README.md`, and a matching `- **ID Heading**: ...` line in the right file under `agent/rules/`.
- Never renumber or reuse IDs.
- Examples must be behaviour-preserving: the Right side keeps every side effect of the Wrong side.
- Target stack for all examples: PHP 8.5, Symfony 7.4 LTS, PHPUnit 13, PHPStan 2. Examples use
  current syntax (`new Foo()->bar()`, `private(set)`, `array_find()`), never workarounds for older PHP. Laravel
  examples target PHP 8.5 and Laravel 13.

## Verify before finishing

```bash
php bin/check-sync.php
```

Must print `OK`. It checks IDs, duplicates, the index in `README.md`, every relative link, and page ↔ agent parity,
including the code each side names: an identifier in an agent line must appear in its rule, and a call, attribute or
member named in a rule's text must appear in its agent line.
