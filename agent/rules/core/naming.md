# PHP codex: naming rules

Always loaded. IDs match the human codex.

## General naming

- **GN1 Favor full names**: `$entityManager` not `$em`, `$exception` not `$e`, `deleteMessage` not `delMsg`. Exception: established acronyms (`GPS`, `SQL`, `URL`).
- **GN2 Avoid uppercased abbreviations**: `getGpsSql()`, `$userId`, `ApiClient`; never `getGPSSQL()`, `$userID`, `APIClient`.
- **GN3 Context duplication in naming**: drop the entity prefix, keep the role: inside `FileCategoryService` the property is `$manager`, not `$fileCategoryManager`; inside `OrderService` it is `$repository`, not `$orderRepository`; inside `LoadManagerInterface` the methods are `get()`, `create()`, `update()`, not `getLoad()`, `createNewLoad()`, `updateLoadByModel()`.
- **GN4 Avoid double plural constructions**: `$driverLoads`, not `$driversLoads`; pluralise only the last noun.
- **GN5 Constant and enum case naming**: constants `UPPER_SNAKE_CASE`, shared prefix first (`LIMIT_DEFAULT`, `LIMIT_MAX`); enum cases `PascalCase` (`case Active`, `case InProgress`), never `case ACTIVE`.

## Type naming

- **TN1 Class naming**: entity = bare noun (`Product`), model = `<Entity><Action>Model` (`ProductCreateModel`, `UserUpdateModel`); specific service = entity + job `er` noun (`ProductManager`, `ProductNormalizer`, `ProductResolver`); composite service = entity + `Service` (`ProductService`). Never `Helper`, `Util`, `Logic`. Exception: commands and messages are verb phrases (SN1, SN2).
- **TN2 Interface naming**: suffix `Interface`, always (`ContainerAwareInterface`).
- **TN3 Abstract class naming**: prefix `Abstract` (`AbstractController`).
- **TN4 Trait naming**: suffix `Trait`.
- **TN5 Enum naming**: suffix `Enum` (`ImportTypeEnum`).
- **TN6 Property naming**: nouns or adjectives only: `$valid`, `$checkNeeded`; never `$isValid`, `$check`.

## Method and symbol naming

- **MN1 Method naming**: verbs for actions; boolean methods start with `is`/`are`/`has`/`can`/`must`, have no side effects. Entities: `is`/`are` for bool getters, `get`, `set`, `add`, `remove`. Make a real English phrase: `areTaxesIncluded()`, `canBeChecked()`, never `getIsValid()`, `isNeedsChecking()`.
- **MN2 Repository method naming**: public repository methods start with `find`, `count`, `sum`, or `exists` only; single entity = `findOne`. Never `get*`/`save*` in a repository (responsibility rule: AD5).
- **MN3 Filler and provider method naming**: fillers expose only `fill*` (`fill()`, `fillFromEntity()`), providers only `provide*` (`provideActive()`); never `create*`/`build*`/`get*`/`load*` there; a filler takes the source and returns a new Model, never the Model to fill (VP7).
- **MN4 Event naming**: class = resource + past-tense verb + `Event` (`UserCreatedEvent`, never `UserCreateEvent`, `UserCreated`, `CreatedUserEvent`); one class per event (`UserCreatedEvent` + `UserDeletedEvent`, never one `UserEvent`). The class is the event's only name: no name constant, no name passed to `dispatch()`.
- **MN6 Event subscriber naming**: a subscriber or a listener is named after the action it performs + `Subscriber` / `Listener`: `SendWelcomeEmailSubscriber`, `ResetPasswordListener`; a listener is a one-action class with `#[AsEventListener]`, a subscriber is for one action on several events; never after the event (`UserCreatedSubscriber`) or the entity (`UserSubscriber`).
