---
paths:
  - "src/**/Presentation/**/*.php"
  - "src/**/Controller/**/*.php"
  - "src/**/Command/**/*.php"
  - "src/**/MessageHandler/**/*.php"
  - "src/**/Messenger/Handler/**/*.php"
  - "config/routes*"
---

# PHP codex: presentation layer (Symfony)

Loaded when editing controllers, commands, handlers. IDs match the human codex. Routing rules: `routing.md`.

## Symfony naming

- **SN1 Console command naming**: `app:<domain>:<action>` lowercase with hyphens (`app:import:pull-templates`); class `<Action><Domain>Command` (`PullTemplatesImportCommand`). The class is invokable: `#[AsCommand]` on the class, the work in `__invoke()`, arguments and options as its parameters with `#[Argument]` / `#[Option]` (a backed enum parameter is mapped by the framework); never `configure()` + `execute()` on a `Command` subclass.
- **SN2 Message handler naming**: message named after what should happen (`SendInvoiceMessage`), handler = same stem + `Handler` (`SendInvoiceHandler`); one handler per message; handler lives in `Presentation/Messenger/Handler` and only delegates to an Application service.

## Boundary duties (see architecture rules)

- Enums come from the framework mapping (enum-typed Model property, `EnumType`, `EnumRequirement`, enum-typed `#[Argument]` / `#[Option]`); `tryFrom()` only for vendor payloads, `null` is a validation error (EN2).
- Map request/CLI input into a Model and validate it here; services receive valid Models (AD10).
- Controllers and handlers inject the composite `*Service`, or the lone specific service when the entity has no composite; never a specific service behind a composite, never a repository (AD6).
