# evolWars v3 Agent Instructions

## Scope and language

- The active v3 application is in the repository root. Keep `evolWars_v1` and `evolWars_v2` unchanged; they are legacy references on ports 8081 and 8082. V3 uses port 8080.
- Instructions and code comments for v3 are in English. Product labels and user-facing messages are in Spanish (Spain). API errors and OpenAPI descriptions are in English.
- Use the product names consistently: **Teams**, **Squads**, **Eventos**, and **evolStats**. Do not use `evoStats`.
- When documentation conflicts with the active code, check the routes, entities, migrations, and current UI before changing behavior.

## Planning and execution

- Read the whole request and inspect the relevant code before editing.
- For multi-part requests, form one plan covering dependencies, shared components, affected areas, and validation. Summarize the plan once, then implement related work in grouped batches; do not handle each sentence as a separate task or stop for approval unless approval is genuinely required.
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

## Frontend architecture and design

- Build reusable Angular components under `src/app/shared` and reuse them across screens instead of duplicating markup, behavior, or styles.
- Organize code by responsibility: `core` for application-wide state and API infrastructure, `layout` for the shell, `shared` for reusable UI and utilities, and `features/<domain>` for user-facing capabilities. Put changelog under `features/changelog`.
- When creating or materially refactoring an application component, put its template and styles in separate external `.html` and `.css` (or `.scss`) files. Avoid inline component templates and styles.
- Keep component-specific styles beside their component. Limit `styles.scss` to theme tokens, browser resets, Material/CDK overlay overrides, and library styles that must cross Angular component boundaries.
- Use the shared `ew-action-button`, `ew-all-grid`, and `ew-dialog` components as the standard controls. `ew-dialog` owns the shared header, content area, and optional footer/action slot; feature dialogs should project their content and actions into it instead of recreating dialog structure.
- Use `ew-action-button` for icon-only and icon-plus-text actions. Keep icons centered and provide a clear, consistent gap between icon and label. Tooltips must be readable, opaque, and positioned so they do not obscure nearby controls.
- Keep dialog close controls in the shared header. Ask for confirmation before closing or cancelling a dirty form. Put dialog-specific actions in the shared header or footer slots, not in ad hoc chrome.
- Organize long forms with horizontal separators and clearly colored section headings; avoid heavy boxed panels for every section. Use green, gold/yellow, or accessible derivatives with sufficient contrast.
- Keep theme and density settings cascading through the whole interface, including controls, spacing, and typography. Standard density is `1em`, comfortable is `0.85em`, and compact is `0.7em`; reduce spacing as well as text size.
- Use black and gray surfaces for dark mode, gray/white surfaces for light mode, green for brand/success emphasis, and yellow/gold for contrast. Keep FullCalendar controls and selected states legible in both themes and do not expose its Agenda view.
- The header brand is the text `evolWars 3.0b`, styled with the supplied LVDC-Common2 font and its original gold color. Header navigation and action icons use the gold accent; the selected navigation item has rounded corners on every side.
- Use horizontal separators and green, gold, or accessible contrasting headings to organize forms. Profile forms begin with the avatar, then nickname/email, name, personal details, description, and any privileged-only level controls.
- Event forms keep title optional, require an opponent for official matches, and use one description/comments field. Recurrence is opt-in. Preserve event history, attendance, and results when changing event or team/squad scope.
- Announcement priority colors apply to the whole notice. Preserve per-user read receipts with timestamps, audit history, reset actions, and a way to collapse/minimize long notice lists.
- Announcements may target global, Team, or Squad audiences; scoped admins, owners, and Squad war-arrangers manage their scope. Rich notices support safe HTML or Markdown and modal reading. Persist the future email-request flag without sending announcement email in this delivery. Publishing an event creates one associated notice and must remain idempotent.
- Password recovery uses one-time expiring tokens, a non-enumerating response, and Symfony Mailer configured through `MAILER_DSN`; tests use the null mail transport.
- Use `ew-all-grid` for reusable tabular views. Keep table actions aligned and use the shared action button for row actions.
- Persist cross-browser user preferences in the signed-in user's settings JSON. Keep state in browser storage only when it is intentionally device-specific.
- Keep the changelog in Markdown and load it from the API only when the user opens it.
- Prefix every v3 changelog entry with an uppercase tag in square brackets before the message. Use `[ADD]` for additions, `[FIX]` for applied corrections, `[BUG]` for known unresolved defects, `[SECURITY]` for security changes, `[PERF]` for performance improvements, `[REFACTOR]` for internal changes that preserve behavior, `[DOCS]` for documentation, `[TEST]` for tests, `[BREAKING]` for incompatible changes, `[REMOVE]` for removals, and `[DEPRECATE]` for announced removals. Preserve historical tags and capitalization.

## Legacy validation boundary

- This file's validation workflow applies to v3 at the repository root. Do not run v2 counter-validation, regression checks, health checks, or validation scripts during v3 work.
- Validate `evolWars_v2` only when a request explicitly targets v2. Do not modify either historical version as part of routine v3 validation.

## Validation

- After frontend changes, run `npm run build`.
- After backend changes, run PHPUnit and relevant focused tests against a disposable PostgreSQL database whose name ends in `_test`. Run `php -l` for each changed PHP file; after entity or migration changes, validate Doctrine mappings and the migrated test schema.
- When the full schema is intentionally consolidated, verify that a clean `_test` database migrates up, rolls back, and migrates up again before running fixtures and the API suite. Keep migration history in the configured `ew_system_migration_versions` table.
- For UI changes, use `http://localhost:8080` and Playwright at desktop and mobile sizes when available. Check both color themes when changing shared theme or calendar styles.
- Do not put credentials in logs, screenshots, or source files. Report checks that could not run and the concrete reason.
- Run `git diff --check` before completing code changes.
