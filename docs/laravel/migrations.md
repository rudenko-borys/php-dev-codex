# Laravel: migrations and generators

Part of the [Laravel codex](README.md); the [index](../../README.md#rules) lists every rule.

## Migrations and generators

### Write safe migrations
<!-- rule: LV37 -->

Always create a migration with `php artisan make:migration` and a descriptive name. Never edit a merged migration.
When modifying a column, repeat every attribute it already has. Give every foreign key an index and an explicit
`onDelete` behaviour. A migration holds only the schema change of its task.

<table>
    <thead>
        <tr>
            <th>❌ Wrong</th>
            <th>✅ Right</th>
        </tr>
    </thead>
    <tbody>
        <tr>
<td>

```php
$table->string('name', 100)->change();
```

</td>
<td>

```php
$table->string('name', 100)
    ->nullable()
    ->default(null)
    ->comment('Display name')
    ->change();
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** `change()` rebuilds the column from the new definition only, so an attribute that is not repeated is silently
> dropped.

### Generate only global files
<!-- rule: LV38 -->

Use `php artisan make:migration`, `make:factory`, `make:seeder`, and `make:test` with `--no-interaction`. In a module
application, create controllers, requests, resources, managers, models, jobs, and commands directly in the module
folder by copying the nearest sibling.

> **Why?** `make:controller` and `make:model` write to `app/Http` and `app/Models`, which do not exist in a module
> application; the generated file lands outside every module.

### Generate model PHPDoc
<!-- rule: LV39 -->

Always regenerate model PHPDoc with the project's IDE-helper script after changing a model's columns or relations.
Never hand-write `@property` blocks. Declare what the generator cannot read from the schema (a `withCount()` alias, an
array shape, a relation that is never null) in the generator's config and let a hook of the generator write it; never
fix a generated docblock by hand.

> **Why?** Generated PHPDoc matches the schema; hand-written PHPDoc matches what someone remembered about it.
