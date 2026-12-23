# Tooling

Part of the [PHP developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

A rule that a tool can check is checked by the tool in the project's quality gate; review covers what is left. The
[`config/`](../../config) folder holds ready configs: copy them to the project root and edit the paths.

| Tool | Config | Checks |
|---|---|---|
| [PHP_CodeSniffer](https://github.com/PHPCSStandards/PHP_CodeSniffer) with [Slevomat Coding Standard](https://github.com/slevomat/coding-standard) | [`config/phpcs.xml.dist`](../../config/phpcs.xml.dist) | [Enable strict typing](types.md#enable-strict-typing), [Comparison order](types.md#comparison-order), native types and typed constants of [Avoid mixed and untyped arrays](types.md#avoid-mixed-and-untyped-arrays), [Avoid assignments in conditions](control-flow.md#avoid-assignments-in-conditions), [Avoid unnecessary variables](variables-and-strings.md#avoid-unnecessary-variables), [Use null-safe operators](variables-and-strings.md#use-null-safe-operators), [Add trailing comma](variables-and-strings.md#add-trailing-comma), [Use constructor property promotion](classes.md#use-constructor-property-promotion), [Eliminate redundant PHPDoc](comments.md#eliminate-redundant-phpdoc), [Abstract class naming](naming.md#abstract-class-naming), [Trait naming](naming.md#trait-naming), [Constant and enum case naming](naming.md#constant-and-enum-case-naming) |
| [PHPStan](https://phpstan.org) with [strict rules](https://github.com/phpstan/phpstan-strict-rules) | [`config/phpstan.neon.dist`](../../config/phpstan.neon.dist) | [Pass static analysis](types.md#pass-static-analysis), [Use strict comparison operators](types.md#use-strict-comparison-operators), [Check things explicitly](types.md#check-things-explicitly), [Mark overriding methods](classes.md#mark-overriding-methods) |
| `php bin/check-sync.php` | this repository only | the codex and its agent version say the same thing |

A comment above each sniff in `phpcs.xml.dist` names the rule it checks. `phpcbf` fixes most of them, typed constants
included. A project on PHP-CS-Fixer with the `@Symfony` set must switch `yoda_style` off, or the fixer rewrites
`$value === null` against [Comparison order](types.md#comparison-order):

```php
'yoda_style' => ['equal' => false, 'identical' => false, 'less_and_greater' => false],
```

A Laravel project uses the tools listed in the [Laravel codex](../laravel/tooling.md).
