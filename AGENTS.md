# evolWars v3 Agent Instructions

## Scope and language

- The active v3 application is in the repository root. Keep `evolWars_v1` and `evolWars_v2` unchanged; they are legacy references on ports 8081 and 8082. V3 uses port 8080.
- Instructions and code comments for v3 are in English. Product labels and user-facing messages are in Spanish (Spain). API errors and OpenAPI descriptions are in English.
- Use the product names consistently: **Teams**, **Squads**, **Eventos**, and **evolStats**. Do not use `evoStats`.
- When documentation conflicts with the active code, check the routes, entities, migrations, and current UI before changing behavior.

## Planning and execution

- Read the whole request and inspect the relevant code before editing.
- For multi-part requests, do not execute tasks sequentially or in isolation. Form one global plan covering dependencies (e.g., Entities/Migrations -> Repositories/Services -> Controllers/DTOs -> Frontend/Docs/Tests), shared components, affected areas, and validation.
- Seek a unified, reusable architecture that solves the whole requirement cleanly rather than applying isolated per-task patches.
- Summarize the plan once, then implement related work in grouped batches; do not handle each sentence as a separate task or stop for approval unless approval is genuinely required.
- Prefer a shared design or component solution over repeated screen-specific patches. Validate after a coherent batch, then iterate on concrete failures.
- Keep progress updates concise and tied to meaningful milestones.

## Architecture and data

- V3 is an Angular SPA and stateless Symfony REST API in the repository root. Route `/api/*` to Symfony and serve the SPA from `/` on port 8080.
- The Dev Container provides Composer, PHP extensions for Symfony/PostgreSQL, and Node.js; its startup runs Angular on port 8080 and proxies `/api/*` to the Symfony API on port 8083.
- Use the existing Dev Container with PHP 8.6, PostgreSQL, Composer, and Node.js. Use Doctrine ORM and reversible Doctrine Migrations for the new v3 schema; do not use Liquibase for v3.
- Keep the new database isolated from historical schemas `legacy_v1` and `legacy_v2`. Preserve historical data whose source values are unknown.
- Use resource IDs in update URLs and send only changed writable fields in PATCH bodies. Omitted fields retain their values. Skip empty updates in the SPA. Document nullable clears and nested merge semantics in OpenAPI.
- Preserve unknown historical result fields as null. Use finished, visible matches for evolStats and keep example results separate from the historical dataset.
- Store instants in UTC and accept/return API date-times as ISO 8601 with an explicit time zone. Validate event end times against start times.
- The API uses JWT/OIDC, OpenAPI at `/api/doc.json`, and Swagger UI at `/api/doc`. Document CRUD operations under List, Read, Create, Update, Delete, and Other.
- Enforce scoped permissions: `war-arranger` is assigned only to squads; team admins and owners inherit management permissions for their squads; global administrators manage every scope.
- Use parameterized Doctrine queries. Add schema changes as new reversible migrations and never rewrite migrations that may already have run.

## Symfony backend standards and conventions

### Backend module layout and endpoint discovery

- Keep backend code organized by responsibility under `src/Core` and `src/Feature`, following the same core/shared/feature separation used by the Angular SPA.
- `src/Core` contains cross-feature infrastructure only: HTTP/API primitives and generic CRUD, date-time normalization, Doctrine extensions, and authorization helpers. Do not place event, Team, announcement, or other business workflows here.
- Each `src/Feature/<Name>` owns its controllers, application services, entities, and infrastructure adapters. Use the subfolders that fit the feature; avoid empty boilerplate folders.
- Put an endpoint in the feature that owns its behavior. Collection endpoints with domain-specific behavior must have an explicit feature controller and route. For example, `GET /api/events` is `src/Feature/Events/Controller/EventCollectionController.php`; recurring-series expansion is delegated to the Calendar application service. Do not hide discoverable domain endpoints inside a generic resource switch or repository helper.
- Keep generic `users`, `teams`, `squads`, and `announcements` CRUD in the Core API resource controller only while the behavior remains genuinely generic. Move feature-specific validation, workflows, and authorization into the owning feature as they grow.
- Keep Doctrine entities in each feature's `Entity` folder, and register each entity namespace explicitly in `config/packages/app.yaml`. Keep migrations in `migrations/`; never move schema history into a feature folder.
- Route imports are centralized in `config/routes.yaml`; dependency wiring is centralized in `config/services.yaml`. When moving code, update namespaces, entity relations, test imports, Doctrine mappings, security providers, and service configuration as one change.
- Document the source path and responsibility of each feature in [Backend Architecture](docs/backend-architecture.md). Add concise English PHPDoc to controllers, non-obvious application workflows, and public APIs. Comments should explain intent, invariants, or decisions rather than restating the next line.
- Keep controllers thin: parse and validate HTTP input, enforce endpoint access, call an application service, and shape the response. Put query composition and business rules in feature services; keep shared API serialization in Core only when multiple features use it.
- Preserve stable route paths, response shapes, OpenAPI operation grouping, and database table names when reorganizing PHP files. Physical moves alone must not create schema migrations.

Follow **Symfony Coding Standards** (PSR-12 / PSR-4) and **Symfony Best Practices**:

### PHP typing and syntax

- Add `declare(strict_types=1);` on the first line of every new PHP file.
- Declare explicit types on all arguments, properties, and return values.
- Use strict comparisons (`===`, `!==`) and **Yoda conditions** when comparing against literals or `null` (e.g., `if (null === $event)` or `if ('published' === $status)`).
- Always include a trailing comma in multiline arrays, parameters, and argument lists.

### Naming conventions

- **Classes, Interfaces, Traits, and Enums:** `UpperCamelCase` (`EventController`, `EventVoter`, `EventStatus`).
- **Required suffixes and prefixes:** `*Interface`, `*Trait`, `*Exception`, `*Controller`, `*Repository`, `*Voter`, `*Command`, and `Abstract*` for abstract classes.
- **Methods and variables:** `camelCase` (`$currentUser`, `publishEvent()`).
- **Route names and configuration parameters:** `snake_case` (`api_events_publish`).
- **Constants:** `SCREAMING_SNAKE_CASE` (`STATUS_PUBLISHED`).
- **Enum cases:** `UpperCamelCase` (`EventStatus::Published`).

### Class structure and architecture

- **Member order inside classes:** Constants -> Properties -> `__construct()` -> `public` methods -> `protected` methods -> `private` methods.
- **Dependency injection:** Always use constructor promotion (`private readonly EntityManagerInterface $em`) instead of accessing the container directly.
- **PHP attributes:** Use native attributes (`#[Route]`, `#[ORM\Entity]`, `#[IsGranted]`, `#[MapRequestPayload]`) instead of YAML/XML configuration.
- **Thin controllers:** Keep controllers focused on validating input, delegating business logic to services/entities, and returning HTTP responses (`JsonResponse`).
- **Security:** Handle complex authorization rules using Symfony Voters (`Security\Voter`) and `#[IsGranted]` attributes.

## Frontend architecture and design

### Angular standards and conventions

- **Standalone architecture:** Use standalone components, directives, and pipes by default (without `NgModule`). Import dependencies directly in the component's `imports` array.
- **Modern Angular APIs:** Use `inject()` instead of constructor injection, `input()` / `output()` functions instead of `@Input()` / `@Output()` decorators, and Signals (`signal()`, `computed()`, `effect()`) for reactive local state.
- **Control flow:** Use built-in template control flow (`@if`, `@for` with explicit `track`, `@switch`) instead of structural directives (`*ngIf`, `*ngFor`).
- **Naming conventions:** Match `kebab-case` file names to `UpperCamelCase` class names without redundant `.component` or `.service` suffixes on new files (e.g., `war-detail.ts` -> `export class WarDetail`, `wars-api.ts` -> `export class WarsApi`). Maintain consistency with existing files when editing legacy v3 folders. Use the `ew-` prefix for component selectors (`ew-war-detail`).
- **Class member order:** Injected dependencies -> Inputs/Outputs -> Signals and state (`readonly` / `protected` / `private`) -> Lifecycle hooks -> Action/event methods (named after the action, e.g., `saveWar()`, not `onButtonClick()`).
- **Strict TypeScript:** Avoid `any`; define explicit interfaces/types under `models/` for all API payloads and view models.

### Structure, UI components, and domain rules

- Build reusable Angular components under `src/app/shared` and reuse them across screens instead of duplicating markup, behavior, or styles.
- Organize code by responsibility: `core` for application-wide state and API infrastructure, `layout` for the shell, `shared` for reusable UI and utilities, and `features/<domain>` for user-facing capabilities. Put changelog under `features/changelog`.
- When creating or materially refactoring an application component, put its template and styles in separate external `.html` and `.css` (or `.scss`) files. Avoid inline component templates and styles.
- Keep component-specific styles beside their component. Limit `styles.scss` to theme tokens, browser resets, Material/CDK overlay overrides, and library styles that must cross Angular component boundaries.
- Use the shared `ew-action-button`, `ew-all-grid`, and `ew-dialog` components as the standard controls. `ew-dialog` owns the shared header, content area, and optional footer/action slot; feature dialogs should project their content and actions into it instead of recreating dialog structure.
- Use the shared searchable `ew-group-selector` for Team/Squad selection and filtering; normalize search by case and accents. Never expose numeric foreign keys as user-facing choices.
- Persistent record dialogs use readable deep links (`/:resource/:id/:slug/:view|edit`). Keep route state synchronized with dialog state and expose the shared copy-link action.
- `ew-all-grid` owns client/server pagination: default 10 rows and supported sizes 10/20/50/100. API list responses return `page`, `limit`, `total`, and `pages`; list endpoints reject other page sizes. Pagination changes scroll to the grid heading.
- API text filters are case- and accent-insensitive by default (`ciai=true`). Clients should omit `ciai`; only API consumers may opt out with `ciai=false`.
- Use `ew-action-button` for icon-only and icon-plus-text actions. Keep icons centered and provide a clear, consistent gap between icon and label. Tooltips must be readable, opaque, and positioned so they do not obscure nearby controls.
- Keep dialog close controls in the shared header. Ask for confirmation before closing or cancelling a dirty form. Put dialog-specific actions in the shared header or footer slots, not in ad hoc chrome.
- Organize long forms with horizontal separators and clearly colored section headings; avoid heavy boxed panels for every section. Use green, gold/yellow, or accessible derivatives with sufficient contrast.
- Keep theme and density settings cascading through the whole interface, including controls, spacing, and typography. Standard density is `1em`, comfortable is `0.85em`, and compact is `0.7em`; reduce spacing as well as text size.
- Use black and gray surfaces for dark mode, gray/white surfaces for light mode, green for brand/success emphasis, and yellow/gold for contrast. Keep FullCalendar controls and selected states legible in both themes and do not expose its Agenda view.
- The header brand is the text `evolWARS 3.0b`, styled with the supplied LVDC-Common2 font and its original gold color. Header navigation and action icons use the gold accent; the selected navigation item has rounded corners on every side.
- Use horizontal separators and green, gold, or accessible contrasting headings to organize forms. Profile forms begin with the avatar, then nickname/email, name, personal details, description, and any privileged-only level controls.
- Align form fields horizontally and vertically: labels, inputs, selects, buttons, icons, checkboxes, and validation messages must use consistent heights, spacing, padding, and baselines across equivalent controls.
- Keep component proportions consistent across the shared design tokens. Check responsive widths, all supported densities and themes, browser zoom, and device-pixel emulation; avoid screen-specific arbitrary sizing fixes when a shared component or token is the source.
- Before and after visual changes, explore affected routes with the official Playwright MCP server and record screenshots/observations. Use Playwright Test with TypeScript for repeatable functional and visual regression checks in Microsoft Edge (`msedge`) and Firefox. Measure bounding boxes and computed styles, inspect console/network failures, and retain screenshots, videos, and traces under ignored `artifacts/ui-evidence/`. Keep browser-specific screenshot baselines under test fixtures; never update them automatically to conceal regressions. Run relevant routes in light/dark themes, all density settings, and representative responsive/scale scenarios. Document any browser or system-scale scenario that the environment cannot execute.
- Prefer semantic Playwright locators and automatic waiting; isolate test accounts/data, and include `@axe-core/playwright` accessibility scans where compatible. A successful build alone is not acceptance: changes need functional and visual validation in both configured browsers. Diagnose root causes and fix in-scope defects before updating expected screenshots.
- Event forms keep title optional, require an opponent for official matches, and use one description/comments field. Recurrence is opt-in. Preserve event history, attendance, and results when changing event or team/squad scope.
- Announcement priority colors apply to the whole notice. Preserve per-user read receipts with timestamps, audit history, reset actions, and a way to collapse/minimize long notice lists.
- Home notice, upcoming-event, and played-event sections use the shared collapsible section heading with the collapse control before the title.
- Branding images are stored outside PostgreSQL on `EVOLWARS_CONTENT_DIR` and served from the configured static content origin. Store only asset metadata in Doctrine; make the upload directory writable by the PHP and static-content processes.
