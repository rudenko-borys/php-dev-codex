# Symfony

Part of the [PHP developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## Symfony naming

### Console command naming
<!-- rule: SN1 -->

Name commands `app:<domain>:<action>` in lowercase with hyphens, where `<domain>` is the bundle or domain folder and
`<action>` is an imperative verb phrase. The class is `<Action><Domain>Command`.

Write a command as an invokable class: `#[AsCommand]` on the class, the work in `__invoke()`, arguments and options
as its parameters with `#[Argument]` and `#[Option]`. Don't extend `Command` to override `configure()` and
`execute()`.

```php
#[AsCommand(name: 'app:import:pull-templates', description: 'Pull templates from the provider')]
final readonly class PullTemplatesImportCommand
{
    public function __construct(private TemplateImportService $service)
    {
    }

    public function __invoke(#[Argument] ProviderEnum $provider, #[Option] bool $dryRun = false): int
    {
        $this->service->pull($provider, $dryRun);

        return Command::SUCCESS;
    }
}
```

| ❌ Wrong:                     | ✅ Right:                                                  |
|------------------------------|-----------------------------------------------------------|
| `import-templates`           | `app:import:pull-templates` (`PullTemplatesImportCommand`) |
| `app:ImportTemplates`        | `app:import:pull-templates`                               |

> **Why?** The prefix groups commands by domain in `bin/console list`, and the verb says what running it does. An
> invokable command declares its input once, typed, in the signature, where `configure()` and `getArgument()` name it
> twice as strings.

### Message handler naming
<!-- rule: SN2 -->

Name a Messenger message after the thing that should happen (`SendInvoiceMessage`) and its handler after the message
with the `Handler` suffix (`SendInvoiceHandler`). One handler per message; the handler lives in `Presentation`
(`Presentation/Messenger/Handler`) and only delegates to an `Application` service.

| ❌ Wrong:                                     | ✅ Right:                                             |
|----------------------------------------------|------------------------------------------------------|
| `InvoiceMessage` + `InvoiceMessageHandler`   | `SendInvoiceMessage` + `SendInvoiceHandler`          |
| handler with business logic inside           | handler calls `$this->invoiceService->send($id)`     |

> **Why?** The pairing is visible from the name alone, and keeping logic out of the handler makes the same action
> available synchronously.
