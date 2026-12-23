# Naming

Part of the [PHP developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## General naming

### Favor full names
<!-- rule: GN1 -->

Always use full, descriptive names instead of abbreviations.

| ❌ Wrong:               | ✅ Right:                                                   |
|------------------------|------------------------------------------------------------|
| `$em`                  | `$entityManager`                                           |
| `$e`                   | `$exception`                                               |
| `function delMsg($id)` | `function deleteMessage($id)` (`del` could also mean delay) |

**Exception:** established acronyms like `GPS`, `SQL`, `URL`, etc.

> **Why?** To reduce cognitive load and prevent ambiguity. Explicit names ensure that the intent of the code is clear
> to future maintainers.

### Avoid uppercased abbreviations
<!-- rule: GN2 -->

Don't fully uppercase abbreviations in class, method, property, or variable names. Treat the abbreviation as a regular
word and only capitalize its first letter.

| ❌ Wrong:          | ✅ Right:          |
|-------------------|-------------------|
| `getGPSSQL()`     | `getGpsSql()`     |
| `$userID`         | `$userId`         |
| `class APIClient` | `class ApiClient` |

> **Why?** Consistent casing keeps multi-word names readable and avoids ambiguous boundaries between stacked
> abbreviations.

### Context duplication in naming
<!-- rule: GN3 -->

Don't repeat the class context in property, folder, or method names. Keep full names for classes, but drop the
redundant context from members. This avoids unnecessary line breaks and improves readability.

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
final readonly class FileCategoryService
{
    public function __construct(
        private FileCategoryManagerInterface $fileCategoryManager,
        private FileCategorySynchronizer $fileCategorySynchronizer,
    ) {
    }
}
```

</td>
<td>

```php
final readonly class FileCategoryService
{
    public function __construct(
        private FileCategoryManagerInterface $manager,
        private FileCategorySynchronizer $synchronizer,
    ) {
    }
}
```

</td>
        </tr>
    </tbody>
</table>

The same applies to methods. For example, in `LoadManagerInterface` use `get()`, `create(LoadModel $model)` and
`update(LoadModel $model)` instead of `getLoad()`, `createNewLoad()` and `updateLoadByModel()`.

Drop only the prefix that repeats the class entity and keep the role: inside `OrderService` the
`OrderRepositoryInterface` is `$repository` and the `OrderManagerInterface` is `$manager`, but a
`UserRepositoryInterface` stays `$userRepository`, because `User` is not this class's context.

> **Why?** The class already provides the context, so repeating it in members only adds noise and unnecessary line
> breaks.

### Avoid double plural constructions
<!-- rule: GN4 -->

Don't pluralize both parts of a compound name. Pluralize only the trailing noun.

| ❌ Wrong:        | ✅ Right:       |
|-----------------|----------------|
| `$driversLoads` | `$driverLoads` |

> **Why?** Pluralizing only the trailing noun reads as natural English and keeps the meaning unambiguous.

### Constant and enum case naming
<!-- rule: GN5 -->

Constants are `UPPER_SNAKE_CASE` and start with the shared prefix, followed by the specific part. Enum cases are
`PascalCase`, like class names.

| ❌ Wrong:                      | ✅ Right:                      |
|-------------------------------|-------------------------------|
| `DEFAULT_LIMIT`, `MAX_LIMIT`  | `LIMIT_DEFAULT`, `LIMIT_MAX`  |
| `case ACTIVE = 'active';`     | `case Active = 'active';`     |
| `case in_progress;`           | `case InProgress;`            |

> **Why?** A shared prefix groups related constants visually and in auto-complete. An enum case is not a constant:
> it is a typed singleton object of its enum, so it is named like a class, and the different casing shows at the
> call site that `StatusEnum::Active` is an object while `self::LIMIT_MAX` is a scalar.

## Type naming

### Class naming
<!-- rule: TN1 -->

Use nouns for class names, following the kind of class:

- **Entity / Model** - the bare domain noun: `Product`; a Model is `<Entity><Action>Model`: `ProductCreateModel`,
  `UserUpdateModel`.
- **Specific service** - the entity plus an `er` noun that names its single job: `ProductManager`,
  `ProductNormalizer`, `ProductProvider`, `ProductUpdater`, `ProductResolver`, `ProductRegistry`.
- **Composite service** (the single entry point that delegates to specific services, see
  [Composite service](architecture.md#composite-service)) - the entity plus `Service`: `ProductService`.

| ❌ Wrong:              | ✅ Right:          |
|-----------------------|-------------------|
| `class ProductLogic`  | `class ProductService` |
| `class SyncProducts`  | `class ProductSynchronizer` |
| `class ProductHelper` | `class ProductPriceCalculator` |

**Exception:** console commands and Messenger messages are verb phrases (`PullTemplatesImportCommand`,
`SendInvoiceMessage`), see [Console command naming](../symfony/naming.md#console-command-naming) and
[Message handler naming](../symfony/naming.md#message-handler-naming).

> **Why?** A noun names the thing, and the `er` suffix communicates the job a service performs at a glance. Vague
> suffixes like `Helper`, `Util`, or `Logic` hide what the class does.

### Interface naming
<!-- rule: TN2 -->

Add suffix `Interface` to interfaces, even if interface name would be adjective.

> **Why?** If there is a base class that implements the interface, then there will be a name conflict.
> For example, `ContainerAware` and `ContainerAwareInterface`.

### Abstract class naming
<!-- rule: TN3 -->

Add the prefix `Abstract` to abstract classes.

> **Why?** If there is a base class that extends an abstract class, then there will be a name conflict.
> For example, `Controller` and `AbstractController`.

### Trait naming
<!-- rule: TN4 -->

Add the suffix `Trait` to traits, even if the trait name would be an adjective.

> **Why?** To make it clear from the name that it is a trait.

### Enum naming
<!-- rule: TN5 -->

Add the suffix `Enum` to enums: `ImportTypeEnum`.

> **Why?** To make it clear from the name that it is an enum.

### Property naming
<!-- rule: TN6 -->

Use nouns or adjectives for property names, not verbs or questions.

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
class Entity
{
    private bool $isValid;

    private bool $check;
}
```

</td>
<td>

```php
class Entity
{
    private bool $valid;

    private bool $checkNeeded;
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** Properties hold state, not actions. Nouns and adjectives describe that state, while verbs and questions
> belong to methods.

## Method and symbol naming

### Method naming
<!-- rule: MN1 -->

Use verbs for methods that perform action and/or return something, questions only for methods which return boolean.

Questions must start with `has`, `is`, `are`, `can`, `must` - these cannot make any side effect and always return boolean.

For entities use `is` or `are` for boolean getters, `get` for other getters, `set` for setters, `add` for adders
and `remove` for removers.

Make proper english phrase out of method names, it's more important than calling a method `'is' + propertyName.`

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
interface EntityInterface
{
    public function getIsValid(): bool;

    public function isCheck(): bool;

    public function isNeedsChecking(): bool;

    public function isTaxesIncluded(): bool;
}
```

</td>
<td>

```php
interface EntityInterface
{
    public function isValid(): bool;

    public function isCheckNeeded(): bool;

    public function canBeChecked(): bool;

    public function areTaxesIncluded(): bool;
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** Verb and question prefixes make a method's intent and return type predictable, and signal whether it has
> side effects.

### Repository method naming
<!-- rule: MN2 -->

Public repository methods must start with `find`, `count`, `sum`, or `exists` only. A method that returns a single
entity must be named `findOne`.

| ❌ Wrong:              | ✅ Right:           |
|-----------------------|--------------------|
| `getProduct(int $id)` | `findOne(int $id)` |
| `getActiveProducts()` | `findActive()`     |
| `getTotalAmount()`    | `sumAmount()`      |
| `hasOrders(int $id)`  | `existsByCustomer(int $id)` |

> **Why?** A consistent verb set makes it clear that the repository only fetches data and returns nothing else.

### Filler and provider method naming
<!-- rule: MN3 -->

Public filler methods must start with `fill` only. Public provider methods must start with `provide` only. A filler
receives the source (entity, array, response) and returns a new Model; it never receives the Model to fill (see
[Avoid output arguments](variables-and-strings.md#avoid-output-arguments)).

| ❌ Wrong:                                              | ✅ Right:                                                |
|-------------------------------------------------------|---------------------------------------------------------|
| `ImportHistoryFiller::createModel(ImportHistory $entity)` | `ImportHistoryFiller::fill(ImportHistory $entity)`   |
| `ImportHistoryFiller::buildFromEntity(ImportHistory $entity)` | `ImportHistoryFiller::fillFromEntity(ImportHistory $entity)` |
| `ProductProvider::getActiveProducts()`                | `ProductProvider::provideActive()`                      |
| `ProductProvider::loadByCategory(Category $category)` | `ProductProvider::provideByCategory(Category $category)` |

> **Why?** The prefix communicates the single responsibility of the class directly from the method name.

### Event naming
<!-- rule: MN4 -->

Name an event class as the resource, a past-tense verb, and the `Event` suffix: `UserCreatedEvent`. One class is one
event. The class is the only name of the event. Don't give it a name constant and don't pass a name to `dispatch()`.

| ❌ Wrong:                                                    | ✅ Right:                                            |
|-------------------------------------------------------------|-----------------------------------------------------|
| `class UserCreateEvent`                                     | `class UserCreatedEvent`                            |
| `class UserCreated`                                         | `class UserCreatedEvent`                            |
| `class CreatedUserEvent`                                    | `class UserCreatedEvent`                            |
| `class UserEvent` (created and deleted)                     | `class UserCreatedEvent` + `class UserDeletedEvent` |
| `public const string NAME = 'user.created';` in the event   | no constant, the class names the event              |

> **Why?** Events should be used only after something happened. Present tense verb would indicate that event should
> make something, which would be a misuse of event system. The suffix tells an event apart from the entity and from
> the listener, and one class per event lets a listener subscribe to exactly what it handles. The dispatcher finds
> listeners by class, so a string name is a second name that can drift from the first.

### Event subscriber naming
<!-- rule: MN6 -->

Name a subscriber or a listener after the action it performs, with the suffix `Subscriber` or `Listener`. A listener
is a class of one action marked with `#[AsEventListener]`; use a subscriber when one action reacts to several events.

| ❌ Wrong:                                   | ✅ Right:                                       |
|--------------------------------------------|------------------------------------------------|
| `class UserCreatedSubscriber`              | `class SendWelcomeEmailSubscriber`             |
| `class UserEventListener`                  | `class ResetPasswordListener`                  |
| `class UserSubscriber` (sends email, resets password) | `class SendWelcomeEmailSubscriber` + `class ResetPasswordSubscriber` |

> **Why?** A subscriber can receive many events, but with the same required action, so its name must describe the
> action it performs.
