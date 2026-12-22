# PHP developer codex

This repository is a coding style guide, not an application. Two deliverables must stay in sync:

- `README.md`: the human codex. Every rule follows `RULE_FORMAT.md` exactly (heading, `<!-- rule: ID -->`,
  description, optional example, `> **Why?**`).
- `agent/rules/*.md`: the Claude Code version, one line per rule with the same ID. `agent/README.md` explains the
  layout and the writing style for agent rules.

`config/` holds the PHP_CodeSniffer and PHPStan configs that the Tooling section of `README.md` points to; a comment
above a sniff names the rule it checks.

`LARAVEL.md` is a third document: Laravel framework rules (`LV*`) and module architecture rules (`MA*`) in the same
`RULE_FORMAT.md` format, with its own table of contents. Its agent version is `agent/rules/laravel.md` (`LV*`) and
`agent/rules/modules.md` (`MA*`), and `bin/check-sync.php` checks it the same way as `README.md`. Its examples target
PHP 8.5 and Laravel 13.

## Working on rules

- Read `RULE_FORMAT.md` before adding or editing a rule.
- A new rule needs: an entry in `README.md` or `LARAVEL.md` with the next free ID in its section, a table-of-contents
  line, and a matching `- **ID Heading**: ...` line in the right `agent/rules/` file.
- Never renumber or reuse IDs.
- Examples must be behaviour-preserving: the Right side keeps every side effect of the Wrong side.
- Target stack for all examples: PHP 8.5, Symfony 7.4 LTS, PHPUnit 13, PHPStan 2. Examples use
  current syntax (`new Foo()->bar()`, `private(set)`, `array_find()`), never workarounds for older PHP.

## Verify before finishing

```bash
php bin/check-sync.php
```

Must print `OK`. It checks IDs, duplicates, the tables of contents, and README/LARAVEL ↔ agent parity, including the
code each side names: an identifier in an agent line must appear in its rule, and a call, attribute or member named
in a rule's text must appear in its agent line.
