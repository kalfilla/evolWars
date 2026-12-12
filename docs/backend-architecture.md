# Backend architecture

The v3 API is a stateless Symfony application. Its PHP code is organized by shared infrastructure and business feature so that a route can be found from the URL and the owning domain without searching a generic resource switch.

## Source layout

```text
src/
├── Core/
│   ├── Api/                 # Request parsing, pagination, representations, generic CRUD
│   ├── Api/Controller/      # Generic CRUD routes for resources without special collection workflows
│   ├── DateTime/            # ISO 8601 parsing and UTC normalization
│   ├── Doctrine/            # Custom DBAL types and DQL functions
│   └── Security/            # Shared voters, user checks, visibility query constraints
├── Feature/
│   ├── Announcements/       # Notice management, read receipts, and audit history
│   ├── Appearance/          # Brand assets and static-content storage
│   ├── Auth/                # Login, OIDC, password reset, and refresh tokens
│   ├── Calendar/            # Calendar feeds and recurrence expansion services
│   ├── Catalog/             # Game, map, server, event-type, priority, and difficulty masters
│   ├── Changelog/           # On-demand Markdown changelog endpoint
│   ├── DataImport/          # Historical import and development dataset workflows
│   ├── Documentation/       # OpenAPI JSON and Swagger UI
│   ├── Events/              # Event collection, attendance, publication, and results
│   ├── Stats/               # Aggregate statistics and rankings
│   ├── Teams/               # Teams, Squads, membership, permissions, and conversions
│   └── Users/               # User entity and account data
└── Command/                 # Symfony CLI commands
```

Feature subfolders are added only when needed:

- `Controller/` owns HTTP routes and translates request/response concerns.
- `Application/` owns use cases, orchestration, and domain workflows.
- `Entity/` owns Doctrine persistence models for the feature.
- `Infrastructure/` owns adapters to external resources such as filesystems or import sources.

Shared primitives belong in `Core` only when more than one feature uses them. Feature-specific behavior must remain in its feature.

## Finding an endpoint

Routes use Symfony attributes. `config/routes.yaml` imports feature controllers and the generic Core API controller. To find a route, search for its path or HTTP method under `src/Feature` and `src/Core/Api/Controller`.

For example, the event collection is implemented explicitly in:

```text
src/Feature/Events/Controller/EventCollectionController.php
```

Its `GET /api/events` action expands requested recurrence ranges through `Feature/Calendar/Application/OpenSeries`, queries visible event records through `Core/Api/Resources`, and formats rows through the shared `Core/Api/ResourcePresenter`. Event-specific actions such as attendance, publication, and result entry live in `Feature/Events/Controller/EventController.php`. Generic CRUD for event records remains in the Core resource controller.

The OpenAPI contract is assembled in `src/Feature/Documentation/Controller/DocumentationController.php`; Swagger UI is served by `SwaggerController`. Keep API descriptions in English and ensure route changes are reflected in the OpenAPI paths and tags.

## Persistence and dependency wiring

- Each Doctrine entity directory is explicitly registered in `config/packages/app.yaml`, with its feature namespace as the mapping prefix.
- `config/services.yaml` autowires application code while excluding Doctrine entities. `config/routes.yaml` imports attribute routes.
- Keep schema history in reversible Doctrine migrations under `migrations/`. A source reorganization does not change the schema and does not justify a migration.
- Keep legacy v1 and v2 schemas and source trees isolated from v3. Import legacy data through the dedicated DataImport feature.

## Code and documentation expectations

- Use PSR-12 formatting, PSR-4 namespaces, strict types for new PHP files, explicit signatures, and constructor-injected dependencies.
- Add concise English PHPDoc to controllers and non-obvious application services. Explain intent, security boundaries, recurrence behavior, and query invariants where useful.
- Keep API errors and OpenAPI descriptions in English; keep user-facing product messages in Spanish.
- Keep route names and response contracts stable during file moves. Run PHP lint, route discovery, Doctrine mapping validation, focused PHPUnit tests, and `git diff --check` after backend changes.

### Event writes and game-defined fields

`src/Feature/Events/Controller/EventWriteController.php` owns atomic creation in shared or independent mode and updates an existing event. `SaveEvent` applies scheduling options and generates occurrences. `EventScopes` supplies permission-aware scope queries without multiplying paginated rows. `GameFieldsController` and `GameFields` maintain the per-game field configuration and validate values against the schema stored on each event.
