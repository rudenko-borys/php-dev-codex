# Architecture

Part of the [PHP developer codex](../../README.md); the [index](../../README.md#rules) lists every rule.

## ADRs

It stands for **Architectural Decision Record**, but in this case it's just **Any Decision Record** to make it simple.
It's the rules you decide to apply to your project.

I work on projects based on Service-Oriented Architecture (SOA), so ADRs are directly related to it.
Services are responsible for the business logic of one specific entity or discrete unit of functionality.
For example, `UserService` is responsible for all the logic related to the user entity, while `SecurityService` is
responsible for all the logic related to the authentication functionality.

### Layered architecture
<!-- rule: AD1 -->

We follow a Domain-Driven Design (DDD) approach with five layers:

- **Application** - holds business and complex logic flows. It is a high-level layer called only from the
  `Presentation` layer, and it may call services from the `Domain` layer. Classes usually end in
  `Service`/`Puller`/`Decider`/`Pusher`/`Processor`/`<anything>er`. Their goal is to trigger a chain of
  business-connected actions and act as an entrypoint for the `Presentation` layer.
- **Domain** - holds `Models`/`Enums`/`Exceptions`/`Interfaces`. These classes know only the business aspects of the
  domain, nothing about the framework or specific tools. Service interfaces here (`*ManagerInterface`,
  `*RepositoryInterface`) are the API that the `Infrastructure` layer implements. This layer depends on nothing else.
- **Infrastructure** - holds the implementation of everything that requires a specific tool, and implements the
  interfaces provided by the `Domain` layer. A service responsible for CRUD actions on a domain entity must always be
  called `Manager` and implements `get`/`create`/`update`/`delete`, where `get` throws a not-found exception and
  never returns `null`.
- **Framework** - holds framework-specific logic like `CompilerPass`/`Extensions`/`Bundles`/etc.
- **Presentation** - holds the entrypoints for accessing the application from the outside, split into sublayers:
    - **Cli** - `Commands` and anything callable from the terminal.
    - **Ui** - `Controllers`/`Ui Services`/`Content Preparators`/`Frontend Resources`/`Datatables`/`Forms`/`Validators`.
    - **Api** - the API layer of the application.
    - **Messenger** - message `Handlers`, each delegating to one `Application` service.

Dependencies point inwards only. A class may `use` classes from its own layer or from a layer to the right of it:

```
Presentation → Application → Domain ← Infrastructure
                                 ↑
                             Framework (wires everything, depends on all)
```

`Application` and `Presentation` never reference `Infrastructure` classes directly; they depend on `Domain`
interfaces and get the implementation through dependency injection.

> **Why?** Clear layer boundaries keep business logic independent from frameworks and tools, which makes the code
> easier to test, replace, and reason about. A single dependency direction makes a violation visible in the `use`
> block.

### Directory tree
<!-- rule: AD2 -->

There are two structures depending on the project type.

**1. Monolith (bundle-based).** A large monolith that may be split into microservices later treats each bundle as a
domain:

```
📂 /ImportBundle
├── 📂 /Application
│   └── 📂 /Service
│       └── 📄 ImportTemplateService.php
├── 📂 /Domain
│   ├── 📂 /Model
│   │   └── 📄 ImportHistoryModel.php
│   ├── 📂 /Enum
│   │   └── 📄 ImportTypeEnum.php
│   ├── 📂 /Exception
│   │   └── 📄 ImportException.php
│   ├── 📂 /Service
│   │   └── 📄 ImportManagerInterface.php
│   └── 📂 /Repository
│       ├── 📄 ImportHistoryRepositoryInterface.php
│       └── 📄 ImportTemplateRepositoryInterface.php
├── 📂 /Infrastructure
│   ├── 📂 /Doctrine
│   │   ├── 📂 /Entity
│   │   │   └── 📄 ImportTemplate.php
│   │   ├── 📂 /Model
│   │   │   └── 📄 ImportHistoryFillerModel.php
│   │   ├── 📂 /Repository
│   │   │   ├── 📄 ImportHistoryRepository.php
│   │   │   └── 📄 ImportTemplateRepository.php
│   │   └── 📂 /Service
│   │       ├── 📄 ImportManager.php
│   │       └── 📄 ImportHistoryFiller.php
│   └── 📂 /Messenger
│       └── 📂 /Transport
├── 📂 /Framework
│   ├── 📂 /CompilerPass
│   ├── 📂 /EventSubscriber
│   ├── 📂 /Kernel
│   └── 📄 ImportBundle.php
└── 📂 /Presentation
    ├── 📂 /Cli
    │   └── 📂 /Command
    ├── 📂 /Ui
    │   ├── 📂 /Controller
    │   ├── 📂 /Validator
    │   ├── 📂 /Form
    │   │   ├── 📂 /DataTransformer
    │   │   └── 📄 ImportTemplateType.php
    │   ├── 📂 /Resources
    │   │   ├── 📂 /assets
    │   │   └── 📂 /views
    │   ├── 📂 /Service
    │   │   └── 📄 UiImportTemplatePreparator.php
    │   └── 📂 /DataTable
    │       └── 📄 ImportHistoryDataTable.php
    ├── 📂 /Api
    │   └── 📂 /Controller
    └── 📂 /Messenger
        └── 📂 /Handler
            └── 📄 SendImportReportHandler.php
```

Classes shared between domains live in a `Platform` folder. Tool-specific models that never leave the
`Infrastructure` layer (such as a filler model built from a Doctrine entity) live next to their tool
(`Infrastructure/Doctrine/Model`), while models that cross layers live in `Domain/Model`.

**2. Microservice.** There are no bundles, so the five layers sit at the top and contain the domain folders:

```
📂 /src
├── 📂 /Application
│   ├── 📂 /Gps
│   │   └── 📄 GpsService.php
│   └── 📂 /Shared
│       ├── 📄 FeedPuller.php
│       └── 📄 HistoryFeedPuller.php
├── 📂 /Domain
│   ├── 📂 /DataProvider
│   │   ├── 📂 /Model
│   │   ├── 📂 /Repository
│   │   │   └── 📄 DataProviderRepositoryInterface.php
│   │   ├── 📂 /Service
│   │   │   └── 📄 DataProviderManagerInterface.php
│   │   └── 📂 /Strategy
│   │       └── 📄 DataProviderPullStrategyInterface.php
│   └── 📂 /Gps
│       ├── 📂 /Repository
│       │   └── 📄 GpsRepositoryInterface.php
│       └── 📂 /Service
│           └── 📄 GpsManagerInterface.php
├── 📂 /Infrastructure
│   ├── 📂 /DataProvider
│   │   └── 📂 /Samsara
│   │       └── 📄 SamsaraPullStrategy.php
│   ├── 📂 /Gps
│   │   ├── 📂 /Clickhouse
│   │   │   └── 📄 GpsRepository.php
│   │   └── 📂 /Service
│   │       └── 📄 GpsManager.php
│   └── 📂 /Shared
├── 📂 /Framework
│   ├── 📂 /CompilerPass
│   ├── 📂 /EventListener
│   └── 📂 /Kernel
└── 📂 /Presentation
    ├── 📂 /DataProvider
    │   └── 📂 /Cli
    │       └── 📄 PullLatestDataProviderCommand.php
    ├── 📂 /Gps
    │   └── 📂 /Api
    │       └── 📄 GpsApiController.php
    └── 📂 /Shared
        └── 📂 /Api
            └── 📂 /Controller
                └── 📄 TmsApiController.php
```

> **Why?** A predictable directory layout makes the layer of any class obvious from its path and keeps domains
> isolated from each other.

### Model without defaults
<!-- rule: AD3 -->

Model[^1] properties mustn't contain default values. Service must handle the model properties.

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
class UserUpdateModel
{
    public string $name;

    public bool $active = true;

    public ?SplFileInfo $image = null;
}
```

</td>
<td>

```php
final class UserUpdateModel
{
    public string $name;

    public bool $active;

    public ?SplFileInfo $image;
}
```

</td>
        </tr>
    </tbody>
</table>

**Background**

For example, we have a service that updates a user, which depends on the data in the model that it receives.
Let's consider two cases that lead to problems.

**In the first case**, the application will have several sources for updating the user: the endpoint, the admin panel,
and the console command. When updating a user through the admin panel, there are no problems, because the model
receives all the data that the user entity already had. But a console command that updates one particular field will
overwrite other fields with default values. Exactly the same situation for the endpoint, the client application may
simply not pass some field that will be overwritten by the default value.

**In the second case**, the developer who needed to make an optional field simply made it nullable and assigned `null`
by default. In the service, he added an `isset` check that will never set the value to `null`. But how can a user who
wants to remove an avatar do it now? Some developers add a separate endpoint for such purposes, which is fundamentally
wrong. The correct solution in this case would be to check if this property is initialised in the model. We can
conditionally divide the `$image` property into 3 states:

1. Not initialised - service mustn't do anything
2. Initialised with `null` value - service must assign `null` and delete the image
3. Initialised with a new value - service must assign a new value and delete the old image

Detect state 1 with `new ReflectionProperty($model, 'image')->isInitialized($model)`. `isset($model->image)` cannot
do it: it is `false` for state 1 and state 2 alike.

> **Why?** Without defaults the service can distinguish "not provided" from "set to empty", which prevents partial
> updates from silently overwriting existing data.

### Model without logic
<!-- rule: AD4 -->

Model[^1] mustn't contain any logic, including static factory methods and property hooks (`get`/`set` blocks on a
property are logic). A model is built in exactly two places: the
`Presentation` layer maps external input into it (form, serializer, command arguments), and a filler service (see
[Filler and provider method naming](naming.md#filler-and-provider-method-naming)) builds it from entities or other internal
data (plus test builders, see [Build fixtures with builders](testing.md#build-fixtures-with-builders)). Managers and
composite services consume models; they never build one from a raw array.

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
class RenderQueueModel
{
    public string $format;

    public string $videoCodec;

    public string $audioCodec;
    
    public static function createFromTemplate(Template $template): self
    {
        // ...
    }
}
```

</td>
<td>

```php
final class RenderQueueModel
{
    public string $format;

    public string $videoCodec;

    public string $audioCodec;
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** A model is a plain data carrier that many services may build and consume differently. Logic inside it
> would tie every consumer to one construction path and cannot be replaced per context.

### Fetch-only repository
<!-- rule: AD5 -->

Use the repository class only for fetching objects from the database. The repository mustn't manage entities and
mustn't contain business logic, this is the responsibility of services.

Repository methods return `null` or an empty collection when nothing matches. The `get` method of the entity's
`Manager` is the single place that converts a missing entity into a not-found exception.

| ❌ Wrong:                                                | ✅ Right:                                      |
|---------------------------------------------------------|-----------------------------------------------|
| `$repository->findOneOrFail($id)`                       | `$manager->get($id)` (throws)                 |
| `$repository->save($product)`                           | `$manager->create($model)`                    |
| `$repository->findActiveAndNotify()`                    | `$repository->findActive()` + service logic   |

> **Why?** Any logic not related to fetching objects violates the Single Responsibility Principle and Service-Oriented
> Architecture. One throwing entry point (`get`) keeps the "missing entity" decision in one place.

### Composite service
<!-- rule: AD6 -->

Don't concentrate all business logic in one service. Create multiple services to perform specific tasks and combine
them into one composite service. For example, the composite `UserService` would be composed of the specific
`UserManager` and `UserSynchronizer` services.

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
final readonly class UserService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function create(UserCreateModel $model): User
    {
        $user = new User();
        $user->name = $model->name;
        // ...
    }

    public function synchronize(User $user): void
    {
        $products = $user->getProducts();
        // ...
    }
}
```

</td>
<td>

```php
final readonly class UserService
{
    public function __construct(
        private UserManagerInterface $manager,
        private UserSynchronizer $synchronizer,
    ) {
    }

    public function create(UserCreateModel $model): User
    {
        return $this->manager->create($model);
    }

    public function synchronize(User $user): void
    {
        $this->synchronizer->synchronize($user);
    }
}
```

</td>
        </tr>
    </tbody>
</table>

**Background**

All business logic in one service is a bad idea. Such a service would contain a huge amount of code and would be
difficult to maintain. It also violates the Single Responsibility Principle.

But using a huge number of specific services in controllers, normalizers, event subscribers, etc. is also not
convenient. The classes will have a lot of dependencies, and it will be hard to keep track of the usage of the
business logic.

Creating a composite service that will contain several specific services solves these problems. Such a service simply
delegates tasks to specific services and serves as an interface for interacting with other classes. Controllers,
subscribers, handlers, and other composites inject the composite, or the lone specific service when the entity has
no composite; they never reach past a composite to the specific service behind it.

The split is required as soon as an entity has more than one specific service. A single specific service may stand
alone under its job name (`OrderManager`); a class named `<Entity>Service` must always be a composite that holds no
logic of its own.

> **Why?** Splitting logic into focused services and exposing them through a composite keeps each class small and
> respects the Single Responsibility Principle.

### Service interaction
<!-- rule: AD7 -->

Services responsible for the business logic of different entities must interact with each other through the event
system. The service responsible for the business logic of the user mustn't contain the service responsible for the
authorization logic and vice versa. Otherwise, you will get one interconnected service instead of two independent ones.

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
final readonly class UserManager
{
    public function __construct(
        private SecurityService $securityService,
    ) {
    }

    public function create(UserCreateModel $model): User
    {
        // ...

        $this->securityService->generateResetToken($user);

        return $user;
    }
}
```

</td>
<td>

```php
final readonly class UserManager
{
    public function __construct(
        private EventDispatcherInterface $eventDispatcher,
    ) {
    }

    public function create(UserCreateModel $model): User
    {
        // ...

        $this->eventDispatcher->dispatch(new UserCreatedEvent($user));

        return $user;
    }
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** To avoid circular dependency and to keep services loosely coupled.

### Inject dependencies through the constructor
<!-- rule: AD8 -->

Pass every dependency as a constructor argument, typed against the `Domain` interface whenever the implementation
lives in `Infrastructure` (a class of the same layer may be injected directly). Never use setter injection,
`#[Required]`, a service locator, or the container inside a service. Never instantiate a service with `new`.

| ❌ Wrong:                                         | ✅ Right:                                       |
|--------------------------------------------------|------------------------------------------------|
| `$this->container->get(ProductManager::class)`   | `private ProductManagerInterface $manager`     |
| `public function setLogger(LoggerInterface $logger)` | `private LoggerInterface $logger` in constructor |
| `$mailer = new SmtpMailer($dsn);`                | `private MailerInterface $mailer`              |

> **Why?** A constructor signature is the complete, type-checked list of what a class needs. Anything else hides a
> dependency and makes the class impossible to construct in a test.

### Wrap third-party code
<!-- rule: AD9 -->

Never call a vendor SDK, HTTP client, or library API from `Application` or `Domain`. Define an interface in
`Domain` that describes what you need, implement it in `Infrastructure` around the vendor code, and write a boundary
test for the implementation.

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
// Application layer
final readonly class GpsService
{
    public function __construct(
        private SamsaraClient $client,
    ) {
    }
}
```

</td>
<td>

```php
// Domain layer
interface GpsProviderInterface
{
    /** @return list<GpsPointModel> */
    public function provideLatest(): array;
}

// Infrastructure layer
final readonly class SamsaraGpsProvider implements GpsProviderInterface
{
    public function __construct(
        private SamsaraClient $client,
    ) {
    }
    // ...
}
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** The vendor can change its API, pricing, or existence. An interface shaped around your needs localises
> that change to one class.

### Validate at the presentation layer
<!-- rule: AD10 -->

Validate and convert raw input (request bodies, CLI arguments, form data) in the `Presentation` layer, before it
becomes a Model. Services receive fully typed, already valid models and never re-check basic shape. For a response of
a third-party service the boundary is its client class: it returns a typed object, and a service never inspects the
raw response array.

| ❌ Wrong:                                                      | ✅ Right:                                                           |
|---------------------------------------------------------------|--------------------------------------------------------------------|
| `$service->create($request->toArray())`                       | controller maps request to `ProductCreateModel`, validates, then calls `$service->create($model)` |
| `if (!is_string($model->name)) throw ...` inside a service    | `public string $name` on the model, validated by `#[Assert\NotBlank]` |

> **Why?** One validation point per entrypoint keeps services free of defensive checks and makes every invalid input
> fail with the same error shape.

### Bind query parameters
<!-- rule: AD11 -->

Never concatenate or interpolate a value into SQL, DQL, or a query builder expression. Use parameter binding
(`setParameter`, `?` or `:name` placeholders) for every value, including values that come from your own code.
Bind an enum as the enum in DQL, the ORM query builder, and `findBy()`. A DBAL query (`Connection::executeQuery()`,
the DBAL query builder) cannot convert an enum: bind `$status->value` there.

| ❌ Wrong:                                                  | ✅ Right:                                                                 |
|-----------------------------------------------------------|--------------------------------------------------------------------------|
| `"SELECT * FROM product WHERE id = $id"`                  | `'SELECT * FROM product WHERE id = :id'` + `['id' => $id]`               |
| `->where(sprintf("p.status = '%s'", $status))`           | `->where('p.status = :status')->setParameter('status', $status)`          |

> **Why?** Binding is the only reliable defence against SQL injection, and it lets the database cache the query plan.

### Wrap a use case in one transaction
<!-- rule: AD12 -->

Run a use case that makes more than one write in a single database transaction. Open it in the class that runs the
use case, with the closure form the framework provides (Doctrine: `wrapInTransaction()`). Never call
`beginTransaction()`, `commit()`, and `rollBack()` by hand, and never open a transaction in a controller or a
repository.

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
$this->entityManager->beginTransaction();

try {
    $order = $this->orderManager->create($model);
    $this->stockManager->reserve($order);
    $this->entityManager->commit();
} catch (Throwable $exception) {
    $this->entityManager->rollBack();

    throw $exception;
}
```

</td>
<td>

```php
$order = $this->entityManager->wrapInTransaction(function () use ($model): Order {
    $order = $this->orderManager->create($model);
    $this->stockManager->reserve($order);

    return $order;
});
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** A use case that stops halfway leaves data no code path expects, and the closure form cannot forget the
> rollback. The class that runs the use case is the only one that knows where it starts and ends.

### Run side effects after the commit
<!-- rule: AD13 -->

Always send what leaves the process (a queued message, a mail, a notification, a call to another system) after the
transaction commits, never inside it. Collect what to send while the transaction runs and dispatch it when the closure
has returned, or use the mechanism the framework ties to the commit.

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
$this->entityManager->wrapInTransaction(function () use ($model): void {
    $order = $this->orderManager->create($model);
    $this->messageBus->dispatch(new SendOrderReceiptMessage($order->getId()));
    $this->stockManager->reserve($order);
});
```

</td>
<td>

```php
$order = $this->entityManager->wrapInTransaction(function () use ($model): Order {
    $order = $this->orderManager->create($model);
    $this->stockManager->reserve($order);

    return $order;
});

$this->messageBus->dispatch(new SendOrderReceiptMessage($order->getId()));
```

</td>
        </tr>
    </tbody>
</table>

> **Why?** A worker that picks the message up before the commit reads rows that are not there yet, and a message sent
> from a transaction that rolls back announces something that never happened.

### Inject configuration values
<!-- rule: AD14 -->

Never read the environment in application code: no `getenv()`, `$_ENV`, or `$_SERVER`. Declare the value in the
framework's configuration and inject it as a typed constructor parameter (Symfony: `#[Autowire]`).

| ❌ Wrong:                                  | ✅ Right:                                                                  |
|-------------------------------------------|---------------------------------------------------------------------------|
| `(int)getenv('STOREFRONT_TIMEOUT')` in a client | `#[Autowire(env: 'int:STOREFRONT_TIMEOUT')] private int $timeout` in its constructor |
| `$_ENV['STOREFRONT_TOKEN']` in a service  | `#[Autowire(env: 'STOREFRONT_TOKEN')] private string $token` in the client that sends it |

> **Why?** A constructor parameter is typed, visible in the class signature, and replaced by a literal in a test. A
> read from the environment is a hidden global: it fails only at the moment the code path runs, and with a cached
> configuration it may return nothing at all.

[^1]:_Model_ - aka DTO, used for moving data, that enters the application, around functionality.
