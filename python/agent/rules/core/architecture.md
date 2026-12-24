# Python codex: architecture

Always loaded. IDs match the human codex.

- **AD1 Keep business logic out of entry points**: a route function, command or queue task reads input, calls the business logic, shapes the output. No business rule and no query there: `order_service.cancel(session=session, order_id=order_id)`.
- **AD2 Pass dependencies explicitly**: session, HTTP client, clock and settings arrive as arguments (`def cancel(*, session: Session, order_id: int) -> Order:`). Never a module-level session, a global client or a thread-local.
- **AD3 Read settings once**: one typed settings class (`class Settings(BaseSettings)`), built once at startup, passed as an argument. Never `os.environ` or `os.getenv()` outside it.
- **AD4 Separate transport schemas from stored models**: a request or response class is never the table model; one schema per direction (`ProductCreate`, `ProductRead`), converted at the entry point.
