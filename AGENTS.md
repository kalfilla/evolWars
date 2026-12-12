# evolWars v3 Agent Instructions

## Scope and language

- The active v3 application is in the repository root. Keep `evolWars_v1` and `evolWars_v2` unchanged; they are legacy references on ports 8081 and 8082. V3 uses port 8080.
- Instructions and code comments for v3 are in English. Product labels and user-facing messages are in Spanish (Spain). API errors and OpenAPI descriptions are in English.
- Use the product names consistently: **Teams**, **Squads**, **Eventos**, and **evolStats**. Do not use `evoStats`.
- When documentation conflicts with active code, check routes, entities, migrations, and current UI before changing behavior.

## Planning and execution

- Read the whole request and inspect relevant code before editing.
- For multi-part requests, form one global plan covering dependencies (Entities/Migrations -> Repositories/Services -> Controllers/DTOs -> Frontend/Docs/Tests), shared components, affected areas, and validation. Do not execute tasks in isolation.
- Summarize the plan once, then implement related work in grouped batches; do not handle each sentence as a separate task or stop for approval unless approval is genuinely required.
- Prefer unified, reusable architecture and shared component solutions over isolated patches. Validate after coherent batches and iterate on concrete failures.
- Keep progress updates concise and tied to meaningful milestones.
- Respect explicit approval gates and scope. Report unrelated defects rather than silently expanding the task.

## Architecture and data

- V3 is an Angular SPA and stateless Symfony REST API in the repository root. Route `/api/*` to Symfony and serve the SPA from `/` on port 8080.
- The Dev Container provides Composer, PHP extensions for Symfony/PostgreSQL, and Node.js; its startup runs Angular on port 8080 and proxies `/api/*` to the Symfony API on port 8083.
- Use the existing Dev Container with PHP 8.6, PostgreSQL, Composer, and Node.js. Use Doctrine ORM and Migrations, not Liquibase.
- Keep the new database isolated from historical schemas `legacy_v1` and `legacy_v2`. Preserve historical data whose source values are unknown.
- Use resource IDs in update URLs and send only changed writable fields in PATCH bodies. Omitted fields retain their values. Skip empty updates in the SPA. Document nullable clears and nested merge semantics in OpenAPI.
- During v3 development, requirements may change or remove existing v3 data, schema, and API contracts. Migrate meaningful values once to the canonical model and remove superseded columns, API properties, UI controls, and compatibility branches in the same change. Document what is transferred or discarded. Use finished, visible matches with explicitly recorded results for evolStats.
- Store instants in UTC and accept/return API date-times as ISO 8601 with an explicit time zone. Validate event end times against start times.
- The API uses JWT/OIDC, OpenAPI at `/api/doc.json`, and Swagger UI at `/api/doc`. Document CRUD operations under List, Read, Create, Update, Delete, and Other.
- Enforce scoped permissions: `war-arranger` is assigned only to squads; team admins and owners inherit management permissions for their squads; global administrators manage every scope.
- Use parameterized Doctrine queries. Add a new Doctrine migration for each schema change and keep applied migrations intact. Verify on a fresh database and an isolated copy with representative data. Document any irreversible downgrade.

## Symfony backend standards and conventions

### Backend module layout and endpoint discovery

- Keep backend code organized by responsibility under `src/Core` and `src/Feature`, following the same core/shared/feature separation used by the Angular SPA.
- `src/Core` contains cross-feature infrastructure only: HTTP/API primitives and generic CRUD, date-time normalization, Doctrine extensions, and authorization helpers. Do not place event, Team, announcement, or other business workflows here.
- Each `src/Feature/<Name>` owns its controllers, application services, entities, and infrastructure adapters. Use subfolders that fit the feature; avoid empty boilerplate folders.
- Put an endpoint in the feature that owns its behavior. Collection endpoints with domain-specific behavior must have an explicit feature controller and route. For example, `GET /api/events` is `src/Feature/Events/Controller/EventCollectionController.php`; recurring-series expansion is delegated to the Calendar application service. Do not hide discoverable domain endpoints inside a generic resource switch or repository helper.
- Keep generic `users`, `teams`, `squads`, and `announcements` CRUD in the Core API resource controller only while behavior remains genuinely generic. Move feature-specific validation, workflows, and authorization into the owning feature as they grow.
- Keep Doctrine entities in each feature's `Entity` folder, and register each entity namespace explicitly in `config/packages/app.yaml`. Keep migrations in `migrations/`; never move schema history into a feature folder.
- Route imports are centralized in `config/routes.yaml`; dependency wiring is centralized in `config/services.yaml`. When moving code, update namespaces, entity relations, test imports, Doctrine mappings, security providers, and service configuration as one change.
- Document the source path and responsibility of each feature in [Backend Architecture](docs/backend-architecture.md). Add concise English PHPDoc to controllers, non-obvious application workflows, and public APIs. Comments should explain intent, invariants, or decisions rather than restating the next line.
- Keep controllers thin: parse and validate HTTP input, enforce endpoint access, call an application service, and shape the response (`JsonResponse`). Put query composition and business rules in feature services; keep shared API serialization in Core only when multiple features use it.
- Preserve stable route paths, response shapes, OpenAPI operation grouping, and database table names when reorganizing PHP files. Physical moves alone must not create schema migrations.

Follow Symfony Coding Standards (PSR-12 / PSR-4) and Symfony Best Practices.

### PHP typing and syntax

- Add `declare(strict_types=1);` immediately after the opening PHP tag in every new PHP file.
- Declare explicit types on all arguments, properties, and return values where PHP permits them.
- Use strict comparisons (`===`, `!==`) and Yoda conditions when comparing against literals or `null` (e.g., `if (null === $event)` or `if ('published' === $status)`).
- Always include a trailing comma in multiline arrays, parameters, and argument lists.

### Naming conventions

- Classes, interfaces, traits, and enums: `UpperCamelCase` (`EventController`, `EventVoter`, `EventStatus`).
- Required suffixes and prefixes: `*Interface`, `*Trait`, `*Exception`, `*Controller`, `*Repository`, `*Voter`, `*Command`, and `Abstract*` for abstract classes.
- Methods and variables: `camelCase` (`$currentUser`, `publishEvent()`).
- Route names and configuration parameters: `snake_case` (`api_events_publish`).
- Constants: `SCREAMING_SNAKE_CASE` (`STATUS_PUBLISHED`).
- Enum cases: `UpperCamelCase` (`EventStatus::Published`).

### Class structure and architecture

- Member order: Constants -> Properties -> `__construct()` -> public -> protected -> private methods.
- Use constructor promotion (`private readonly EntityManagerInterface $em`) for dependency injection instead of accessing the container directly.
- Use native attributes (`#[Route]`, `#[ORM\Entity]`, `#[IsGranted]`, `#[MapRequestPayload]`) where applicable instead of YAML/XML metadata; preserve centralized route imports and service wiring.
- Handle complex authorization using Symfony Voters (`Security\Voter`) and `#[IsGranted]` attributes.

## Frontend architecture and design

### Angular standards and conventions

- Use standalone components, directives, and pipes by default (without `NgModule`). Import dependencies directly in the component's `imports` array.
- Use `inject()` instead of constructor injection, `input()` / `output()` instead of `@Input()` / `@Output()`, and Signals (`signal()`, `computed()`, `effect()`) for reactive local state.
- Use built-in template control flow (`@if`, `@for` with explicit `track`, `@switch`) instead of `*ngIf`, `*ngFor`.
- Match `kebab-case` file names to `UpperCamelCase` class names without redundant `.component` or `.service` suffixes on new files (e.g., `war-detail.ts` -> `WarDetail`, `wars-api.ts` -> `WarsApi`). Maintain consistency when editing legacy v3 folders. Use the `ew-` prefix for component selectors.
- Class member order: Injected dependencies -> Inputs/Outputs -> Signals and state (`readonly` / `protected` / `private`) -> Lifecycle hooks -> Action/event methods named after the action (`saveWar()`, not `onButtonClick()`).
- Avoid `any`; define explicit interfaces/types under `models/` for API payloads and view models.

### Structure, shared components, and domain rules

- Follow the [Angular style guide](https://angular.dev/style-guide). Keep a component's TypeScript, template, and styles together. Place a subcomponent used only by one parent under that parent's folder. Use a separate shared folder for controls with independent consumers. Inline a private subcomponent when it has no independent behavior or consumer.
- Build reusable Angular components under `src/app/shared`; reuse markup, behavior, and styles across screens.
- Organize code by responsibility: `core` for application-wide state and API infrastructure, `layout` for the shell, `shared` for reusable UI and utilities, and `features/<domain>` for user-facing capabilities. Put changelog under `features/changelog`.
- When creating or materially refactoring an application component, put templates and styles in separate external `.html` and `.css` (or `.scss`) files. Avoid inline component templates and styles.
- Keep component-specific styles beside their component. Limit `styles.scss` to theme tokens, browser resets, Material/CDK overlay overrides, and library styles that must cross Angular component boundaries.
- Use shared page headings, filters, fields, actions, grids, dialogs, and feedback patterns. Main views, including Home, use the same shared content surfaces and section hierarchy; do not introduce feature-specific visual exceptions or duplicate shared styles. The shared dialog owns the header, content area, and optional footer/action slot. Feature dialogs project content and actions. Preserve behavior across consumers when rebuilding shared markup or APIs.
- Use shared searchable `ew-group-selector` for every Team and Squad selection or filter. Preserve hierarchy, keyboard navigation, and stable selected IDs when searching, filtering, or collapsing a branch. Eventos selects one or more scopes during creation. Avisos can select several scopes, with a mutually exclusive Global option gated by permissions. Never expose numeric foreign keys as user-facing choices.
- Persistent record dialogs use readable deep links (`/:resource/:id/:slug/:view|edit`). Keep route state synchronized with dialog state and expose the shared copy-link action.
- `ew-all-grid` owns client/server pagination: default 10 rows and supported sizes 10/20/50/100. API list responses return `page`, `limit`, `total`, and `pages`; list endpoints reject other page sizes. Pagination changes scroll to the grid heading.
- API text filters are case- and accent-insensitive by default (`ciai=true`). Clients should omit `ciai`; only API consumers may opt out with `ciai=false`.
- Keep dialog close controls in the shared header. Ask for confirmation before closing or cancelling a dirty form. Put dialog-specific actions in shared header or footer slots.
- Profile forms begin with the avatar, then nickname/email, name, personal details, description, and any privileged-only level controls.
- Event forms keep title optional, require an opponent for official matches, and use one description/comments field. Recurrence is opt-in. Store event scopes through the canonical relations. A shared event has one attendance list and cannot receive results. An independent batch creates a distinct event and series per selected scope in one transaction. Game fields retain their event-time schema. Display scores only after explicit result entry.
- Announcement priority colors apply to the whole notice. Keep per-user read status separate from explicit acknowledgement, preserve timestamps and audit history, and provide reset actions and collapsible lists. Sanitize rich content and preserve its original source when unrelated fields change.
- Home notice, upcoming-event, and played-event sections use the shared collapsible section heading with the collapse control before the title.
- Branding images are stored outside PostgreSQL on `EVOLWARS_CONTENT_DIR` and served from the configured static content origin. Store only asset metadata in Doctrine; make the upload directory writable by PHP and static-content processes.

### Layout and shared UI

- Prefer the supported Angular Material or CDK primitive for interaction patterns, including menus, overlays, calendars, trees, and autocomplete. Document the domain behavior that justifies each additional shared wrapper. Angular Material and CDK own interactive controls and overlays. Bootstrap is a build-time layout dependency. Load selected Sass grid mixins through one adapter that emits only evolWars-prefixed layout selectors. Exclude Bootstrap JavaScript, Reboot, component CSS, and the general utility bundle.
- Use the local Bootstrap Icons package through the shared semantic icon mapping. Prefer filled or legible glyphs. Label icon-only controls, hide decorative glyphs from assistive technology, and keep the visual glyph separate from its interaction target.
- Use one token system across both themes and all densities.
- Use Teams and Squads as the reference for page headings, filter bars and row actions. Verify shared changes on a reference screen and another consumer in both configured browsers. Keep FullCalendar and Swagger in dedicated adapters. Review screenshot differences per browser and state, and preserve existing user changes to visual fixtures.

## UI/UX design system

- Visual quality is mandatory across the SPA, shared components, overlays, calendars and Swagger. Centralize semantic colors, typography, spacing, dimensions, icons, radii, shadows, breakpoints, density, scale and layering in existing design tokens. Fix root causes in shared components; avoid arbitrary offsets, negative margins, unjustified absolute positioning or `!important`.
- Reference values at standard density (not mandatory overrides): spacing 4/8/12/16/24/32/48/64 CSS px; page titles 28–32 px, section titles 20–24 px, component titles 16–18 px, body 14–16 px, labels 13–14 px, controls 14 px, supporting text 12–13 px; control height 40 px and icon size 18 px. Use relative units and adequate line height; do not introduce a competing token system.

### Screens and forms

- Maintain a recognizable shell and common content boundaries for headings, actions, filters, forms, cards and grids. Use breadcrumbs/descriptions only when useful; distinguish Inicio from Eventos through content hierarchy. Avoid redundant panels, heavy borders, excessive whitespace and nested scrolling. Keep headers and avatars proportionate, including on scroll.
- Use Grid/Flexbox, flexible widths, `min-width: 0` where appropriate and content-driven breakpoints. Prefer one column for simple or narrow forms; group related fields in multiple columns when space permits. Reflow rather than shrink content; constrain prose width, not data grids unnecessarily.
- Align labels, control edges, text baselines, icons and actions. Equivalent inputs, selects, autocomplete, date/time and numeric controls and adjacent buttons share outer height, typography, padding, borders and gaps. Center checkbox/radio/switch controls without forcing identical dimensions on different control types. Use the shared native date field for calendar dates and local date-times. Store date-only values as YYYY-MM-DD. Convert local date-times with an explicit time zone at the API boundary.
- Place associated labels above fields by default; never substitute placeholders for labels. Identify required fields consistently. Size fields by expected content. Use shared wrappers/grid tracks to accommodate wrapped labels, helper text and errors without misaligning adjacent controls or clipping text. Associate errors accessibly, use non-color cues and preserve entered values on recoverable errors.
- Organize long forms with horizontal separators and accessible green/gold section headings instead of heavy boxed panels. Keep actions grouped, aligned and proportionate; avoid unjustified full-width buttons.

### Density, scale and proportions

- Preserve the existing density contract: standard `1em`, comfortable `0.85em`, compact `0.7em`. Reduce spacing and text according to the existing mechanism without compromising legibility or interaction. Inspect implementation before changing tokens; do not invert the density contract or compound scaling in nested components.
- Treat density, application scale, user text size, browser zoom, OS DPI, viewport and device pixel ratio separately. Use relative units and flexible layouts; avoid global `transform: scale()` as a layout fix.
- Keep buttons, icons, avatars, inputs, badges, chips, headers, menus, dialogs, cards, rows and spinners proportionate. Compact availability buttons reduce padding/surface rather than unnecessarily shrinking text. Preserve accessible interaction targets, particularly for touch and icon-only actions.

### Actions, dialogs and data grids

- Use Material directives on native buttons for commands, native anchors for navigation, and Material triggers for menus. Share tokens, iconography and visual states across these elements. Keep each interaction on the element or directive that owns it. Keep one primary action per logical group; consistent dimensions, centered icons and icon/label gaps. Support normal, hover, focus, active, disabled and loading states; accessible names for icon-only controls and opaque, readable, unobtrusive tooltips.
- Constrain `ew-dialog` to the viewport and keep actions reachable while content scrolls. Use the shared width tokens by purpose: 440 px for short confirmations, 860 px for standard forms and details, and 960 px for dense content. Apply form rules; manage initial focus, focus containment, keyboard dismissal and focus restoration.
- Align grid headers with columns, text left and comparable numbers right; use tabular numerals where helpful. Size columns by content; maintain consistent rows, padding, actions and selection indicators. Allow local horizontal scrolling for wide tables, not page-wide overflow.
- Align and reflow filters with the grid; preserve Team/Squad hierarchy and stable selected IDs. Synchronize totals/rankings with active filters and prevent stale responses overwriting newer results. Provide loading, empty, error and success states; blocking `ew-all-grid` loads use a neutral overlay and centered spinner, prevent conflicting interaction and expose accessible loading state without unnecessary layout shifts. Long notices/descriptions wrap or offer accessible expansion.

### Themes, branding and accessibility

- Use black/gray dark surfaces, gray/white light surfaces, green brand/success and yellow/gold contrast through semantic tokens. Header brand `evolWARS 3.0b` uses supplied LVDC-Common2 and original gold; navigation/action icons use gold and selected navigation has rounded corners on all sides. Keep FullCalendar controls legible in both themes; exclude Agenda view. Keep Swagger typography and server selection readable without changing API contracts.
- Target WCAG 2.2 AA: normal text contrast 4.5:1, large text 3:1 and relevant non-text UI 3:1, subject to standard exceptions. Provide visible focus, logical tab order, semantic labels, non-color cues, usable targets and reduced-motion support. Check keyboard interaction, text enlargement and reflow; automated scans supplement manual checks.

## Playwright testing and acceptance

- Use official [Microsoft Playwright MCP](https://github.com/microsoft/playwright-mcp) for exploration/diagnosis and Playwright Test with TypeScript for repeatable functional and visual assertions. Inspect configuration and browser availability; use Edge channel `msedge` and Playwright Firefox (not stock Firefox certification). Document setup, reproducible commands and unavailable scenarios.
- Before editing, inspect affected routes with MCP and capture evidence. Reproduce defects with tests where practical; measure bounding boxes, computed styles, font sizes, heights, gaps, baselines and overflow using meaningful component-specific assertions and documented fractional-pixel tolerances. Diagnose root causes, fix in-scope defects and rerun after coherent batches; check other consumers of shared components.
- Run targeted checks in both desktop browsers. Cover the affected themes, densities and desktop viewport boundaries. Mobile is outside the active E2E matrix. Include forms, validation, long labels, date inputs, dialogs, grids, filters, hierarchy selection, loading, navigation, scrolling headers and Swagger as relevant. Broaden coverage for shared changes; document executed and omitted combinations. Test native browser zoom and OS DPI when possible; viewport, CSS scaling and DPR emulation are not substitutes.
- Use semantic locators, automatic waiting, deterministic isolated test accounts/data, stable clocks/fonts where needed and `@axe-core/playwright` where compatible. Avoid arbitrary sleeps and fragile selectors. Use non-production environments, clean up test records and protect credentials, tokens and sensitive data in evidence.
- Use `toHaveScreenshot()` with reviewed baseline fixtures separated by browser and relevant theme/density/scale/platform. Never update baselines to conceal defects; review differences and approve only intentional verified changes. Store generated before/after screenshots, diffs, HTML reports, videos and traces in ignored `artifacts/ui-evidence/`, separate from baseline fixtures. Review console/network failures, distinguishing expected negative tests.
- **Definition of done:** relevant build, type checks and functional tests pass; both browsers are validated visually and functionally with documented coverage; equivalent controls are aligned and proportionate, with no unintended clipping, overlap, overflow, illegible text or inaccessible actions in tested scenarios. Verify shared consumers, preserve domain behavior/permissions/navigation, review visual differences and accessibility results. Report changes, root causes, checks, evidence and blockers; never claim unexecuted tests passed. A successful build alone is insufficient.
