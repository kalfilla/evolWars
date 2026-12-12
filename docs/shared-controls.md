# evolWars v3 shared controls

The SPA uses Angular Material and CDK for interactive primitives, the Bootstrap Sass grid adapter for layout, and local Bootstrap Icons for application glyphs. Colors, geometry, and density come from the existing semantic tokens. The Angular style guide's feature-oriented structure governs both feature and shared components.

| Pattern | Consumers and implementation |
| --- | --- |
| Icons and actions | The shell, Inicio, Teams, Squads, Usuarios, Eventos, evolStats, Avisos, Perfil, Maestros, and administration tools share the semantic icon map and Material button states. Icon-only controls have an accessible name, a visible default border, hover feedback, and keyboard focus. FullCalendar uses the same previous and next glyphs through its toolbar API. |
| Dialogs | The common dialog owns its title, close and copy-link actions, content, and optional footer. Consumers include event editors and details, calendar subscription, match result, records, Team and Squad management, and the changelog. Width tokens are 860 px for standard dialogs, 960 px for dense content, and 440 px for short confirmations. Escape routes through the same close handler where changes can require confirmation. |
| Feedback | Shared inline feedback covers session expiration and application-level errors. Form-specific validation remains next to its control. Closing a form with unsaved changes and destructive operations use a shared Material confirmation. |
| Team and Squad picker | A CDK tree renders the hierarchy for the event editor, announcement audience, Squads filters and editor, and evolStats. It preserves value IDs across search, filters, and collapse. Context-only Teams can expose their Squads without becoming selectable. |
| Form fields and dates | Material outline labels float consistently. The shared date field uses the Material calendar and keeps local date-time editing separate from API serialization. It covers event start and recurrence, announcement expiry, profile birth date, and evolStats ranges. Map search uses Material autocomplete and only commits catalogue choices. |
| Tables and pager | The grid composes Material buttons and select so pagination keeps the shared icon treatment, page count, supported page sizes, focus, and heading scroll for both server and client paging. The pager lives under the grid. The event table and management-specific dialogs live under their owning screens. |
| Rich announcement content | The source editor preserves Markdown or HTML on unrelated edits. The Tiptap visual editor loads on demand. A user confirms conversion of existing content. Markdown round trips are bounded by the editor schema. The persisted HTML is sanitized in the API and the rendered content uses Angular sanitization. |
| Vendor and browser controls | FullCalendar and Swagger keep their integration adapters. The SVG in the evolStats trend chart describes data geometry. Native file inputs, small checkbox filters, and avatar crop sliders use their browser semantics. |

## Validation and evidence

Run the production build and the TypeScript checks with `npm run build`, `npx tsc --noEmit -p tsconfig.json`, and `npm run test:e2e:types`. Run the PHP suite against a migrated PostgreSQL fixture database ending in `_test`. The workspace's previous API tests were read from Git history into ignored evidence because the current checkout excludes `tests/`.

The local regression specifications are `tests/e2e/shared-controls.spec.ts` and `tests/e2e/shared-controls-save.spec.ts`. After setting up the isolated v3 test application with `evolwars:fixtures`, run:

```bash
PLAYWRIGHT_BASE_URL=http://127.0.0.1:8180 npm run test:e2e -- --workers=3 tests/e2e/shared-controls.spec.ts tests/e2e/shared-controls-save.spec.ts
```

The matrix covers Edge and Playwright Firefox in both themes at all three densities and at 390, 768, and 1280 CSS px. It covers hierarchy navigation and selection, editor format conversion, date and date-time calendars, icon centering within 1 CSS px, footer actions, and scoped Axe checks. Focused API scenarios cover audience permissions, deduplication, and acknowledgement idempotence. The Eventos and Perfil scenarios cover default servers, map selection, and invalid civil dates. Browser-side profile checks inspect the submitted civil date in two time zones.

The ignored `artifacts/ui-evidence/shared-controls/` directory contains the original and updated MCP captures, browser screenshots, measurements, and validation logs. Local screenshot references for the announcement editor are separated by project, theme, density, and viewport. Native browser zoom and operating-system DPI were outside the browser runs.


The final runs passed 44 Playwright cases and 17 PHP tests with 457 assertions. Playwright MCP measured the representative standard-density fields at 40 CSS px at 390 and 1280 CSS px across Teams, Squads, Eventos, and evolStats. It found no page-wide overflow or Axe violations in those 16 samples. The production build reported 935.52 kB of initial files against a 900 kB warning threshold and retained the Bootstrap Sass import deprecation warnings. The isolated migration completed in both directions and its rollback guard stopped the downgrade while a multi-destination notice existed.
