# evolWars v3 UI audit and frontend framework decision

**Original recommendation from the experiment, 11 December 2026.** Adopt **A, Angular Material/CDK with a product-owned design system**, for a limited Teams/Squads pilot. The work with the highest return is a shared filter bar, a field geometry contract and a row-action pattern. Approve those three changes together before changing the production UI. Keep **F, Bootstrap with ng-bootstrap**, as the alternative if the team prefers Bootstrap’s form and table conventions enough to fund a component migration.

## Decision adopted for v3

The project selected **B** for the v3 presentation layer. Angular Material and CDK own interaction and overlays. Bootstrap 5.3.9 contributes selected Sass layout mixins through a project-prefixed adapter. npm resolves Popper as Bootstrap's peer, and the SPA imports the Sass mixins only. The existing component and route structure provides the workflow boundaries for the rollout. [Layout adapter](../src/_layout.scss) · [Agent instructions](../AGENTS.md)

- Teams and Squads are the reference for page headings, aligned filter controls, pagination, and row actions. Use the shared page heading and layout field pattern. A semantic Material button, anchor or menu trigger hosts each action. The common action styles and icon registry give them a consistent appearance.
- The shared selector keeps Team/Squad IDs and hierarchy in a CDK overlay, with a search input outside the listbox. The grid retains local overflow and blocks keyboard and pointer input while busy. Page headings, action styles, dialog geometry, and form tokens apply to other routes through shared owners.
- The Eventos list condenses date and scope on narrow tables. FullCalendar gives every event its full accessible name, with the existing detail dialog available on activation. Swagger retains its own stylesheet and server selector. [Calendar adapter](../src/_calendar.scss) · [Swagger styles](../api-public/swagger/swagger-theme.css)

| Build output | Before | Variant B | Difference |
|---|---:|---:|---:|
| Initial raw payload | 724.65 kB | 747.66 kB | +23.01 kB |
| Initial estimated transfer | 164.53 kB | 166.46 kB | +1.93 kB |
| Emitted external stylesheet | 44,629 bytes | 45,251 bytes | +622 bytes |

These figures compare the production Angular builds in this workspace. The initial total includes JavaScript and CSS. The isolated experiment below compared the full Bootstrap grid distribution, whereas the production adapter compiles only the selected layout primitives. The production build fits the existing initial budget. The Bootstrap 5 Sass entry points still use Sass `@import`, which produces deprecation warnings during compilation.

At standard density in both browsers, the Squads search field went from 72 px to 40 px and its filter action from 48 px to 40 px. The desktop field, selector and action align within 1 CSS px. Row action targets grew from 18 to 32 px at standard density. The first mobile Eventos fixture row went from 161 to 86 px. [Before measurements](../artifacts/ui-evidence/variant-b/before/) · [After measurements](../artifacts/ui-evidence/variant-b/after/)

The final MCP matrix covers 144 rendered states across Teams, Squads, Eventos, evolStats, both browsers, both themes, all three densities and 390/768/1280 px. The configured Axe rules returned no findings on those states or the four sampled Squad editors. The matrix recorded no document-level horizontal overflow. Playwright also checks 320 px and both sides of the layout and navigation breakpoints.

The final Playwright run passed all 64 tests in Edge and Playwright Firefox, including the authenticated suite against an isolated Symfony and PostgreSQL instance. The live smoke checks also created and edited a Squad in each browser and verified that the PATCH body sent only the changed name. The calendar title opened with keyboard and emulated touch in both browsers. [Playwright report](../artifacts/ui-evidence/variant-b/report/index.html) · [Edge comparison](../artifacts/ui-evidence/variant-b/review-edge.png) · [Firefox comparison](../artifacts/ui-evidence/variant-b/review-firefox.png)

During the live smoke check, entering a name before the existing record detail finished loading could lose that first keystroke. The record editor still hydrates from its detail request, and the smoke check waited for the stored name before editing.

The deterministic Variant B suite exercises the rendered SPA and provides separate screenshot fixtures. The existing live suite uses an isolated PostgreSQL database and dedicated test account for browser tests that need Symfony. It captures live-route geometry and evidence. The original snapshots remain available as pre-migration references. Use the browsers configured in the project for both runs. [Variant B tests](../tests/e2e/variant-b.spec.ts) · [Live and public-page tests](../tests/e2e/visual-audit.spec.ts)

```bash
npm run build
npm run test:e2e:types
npm run test:e2e -- tests/e2e/variant-b.spec.ts
```

For the production bundle, start `npm run serve` on a free port, point it at the isolated API with `EVOLWARS_API_ORIGIN`, and set `PLAYWRIGHT_BASE_URL` to the SPA address. Provide the dedicated credentials through `E2E_USERNAME` and `E2E_PASSWORD` for the live tests. The Dev Container cannot certify native OS DPI or headed browser zoom. Viewport tests and DPR emulation cover those separate browser settings.

## Executive findings

- A and B delivered the same 40 px filter controls and 47.4 px table rows in the desktop reference. Bootstrap’s grid worked with Material. It added 51,518 bytes of CSS to this build, and the extra layout vocabulary brought little benefit to this particular toolbar.
- In the current Squads list, six rows generated **24 Axe target-size findings**. Each row action has an 18 × 18 px hit area. The rule that sets that size belongs to evolWars. Changing widget vendors would leave the underlying design decision unresolved.
- **D had the densest table**, at 37 px per row. **E had the smallest production bundle**, at 79.5 kB Brotli. **F** provided 40 px controls, conventional native inputs and a managed modal at 86.3 kB Brotli. Each is a credible choice for a different priority. PrimeNG 22 also displays a visible licensing notice in this environment.
- There is already a design system in the code. Its 143 CSS custom-property names and 11 shared components provide a foundation. The gaps are in the composition of complete screens and in ownership of typography, spacing and interactive targets across native, Material and product controls.
- The six applications run side by side in the [local comparison gallery](http://localhost:4180/). The original SPA, API, database, legacy versions, root dependencies and existing user baselines were outside the write scope.

## What was compared

The reference is the working directory supplied for review, including existing edits to administration, evolStats, the group selector, global styles and visual tests. The Dev Container already served Angular on port 8080. The official Microsoft Playwright MCP navigated the actual application routes, opened the administration menu, opened and closed the Squad editor and switched Eventos to FullCalendar. The browser intercepted API traffic and returned deterministic fictional records and a local superadmin fixture. This measures the rendered v3 UI with its real components, routing, overlays and typography. Server authorization, production data distributions and database performance are outside these results. [MCP capture script](../experiments/ui-frameworks/audit/current.mjs)

The six prototypes use the global Squads list. They share twelve fictional Squads, three Teams, exact-name matching with case and accent normalization, a searchable Team filter, stable IDs, empty results, pagination, a result count, create/edit, required fields, dirty-form confirmation and save feedback. Team selection is locked when editing an existing Squad, as in v3. Records live only in browser memory. The product navigation links back to v3 for the other domains. The production list has no per-Squad lifecycle status column. The comparison uses the result count, validation and save feedback as status indicators. The production list also offers membership, conversion and deletion workflows. Those workflows, server pagination, permissions, deep links, server/sala assignment and FullCalendar were excluded from the prototypes. This isolates a useful decision about list and form design and limits conclusions about complex screens. [Visual brief written before implementation](../experiments/ui-frameworks/DESIGN.md)

## Audit of the current application

The standalone root shell owns the header, router outlet and footer. Routes lazy-load feature components. Teams and Squads share the generic administration screen. Inicio and Eventos share the dashboard with different compositions. evolStats has its own overview, scope selectors, query form and result sections. Signals hold local state and RxJS manages HTTP and route streams. Shared controls already cover actions, grids, pagination, dialog shell and header, icons, collapsible headings, rich content and group selection. Keeping those Angular contracts preserves the highest-value investment when testing any renderer. [Routes](../src/main.ts) · [Shared components](../src/app/shared) · [Preferences](../src/app/core/preferences.ts)

| Observed symptom | Evidence and technical cause | Ownership and proposed response |
|---|---|---|
| Small row icons are difficult to target even at standard density | Both browsers measured 18 × 18 px on Teams, Squads and Eventos. On Teams Axe flagged nine targets for three rows, on Squads 24 for six. The action button fixes both the icon and the button at 18 px inside grid actions. The grid also sets 18 px variables. | **Product implementation and duplicated sizing.** Keep an 18 px glyph inside a larger button. Move infrequent management and destructive actions to a labelled menu. Check keyboard access and actual target spacing. [Button CSS](../src/app/shared/action-button/action-button.css) · [Grid CSS](../src/app/shared/all-grid/all-grid.css) · [WCAG target-size exceptions](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html) |
| The filter field, selector and submit action have different surfaces | The Squads text field’s filled wrapper is 72 px high, the submit control is 48 px. On desktop the field starts at y=197.6 and the action at y=220.6. A global minimum height on the **nested input** is combined with Material wrapper padding. The layout centres the button against the whole form-field slot including its supporting-text space. | **Implementation and CSS architecture.** Size the outer field through public form-field tokens. Reserve helper/error space explicitly. The lab reproduced this failure, then achieved 40/40/40 px using the outer control contract. [Global density styles](../src/styles.scss) · [Administration layout](../src/app/features/administration/management/management.css) |
| Management allocates unnecessary space above data on narrow screens | At 390 px, the first Teams row begins at y=394.5 and the first Squads row at y=480.5. The auto-fit form gives the search action its own track, with a large icon-only control and a separate supporting-text slot on each field. A single filter on wide Teams stretches to 593.4 px. | **Missing shared filter composition.** Give name, scope and submit slots explicit roles. Keep the action readable and fields proportionate. Reflow by content width. [Management template](../src/app/features/administration/management/management.html) |
| Mobile Eventos needs substantial vertical and horizontal scanning | The first event row changes from 65 px at 1280 to 161 px at 390. The same row carries type, game, date, title, opponent, server, map, Team, Squad, comments and an action. Local grid scrolling contains the page width. | **Information hierarchy.** Define a mobile priority order starting with date, title/opponent, scope and action. Preserve secondary values in the detail view or through accessible expansion. [Event row](../src/app/features/events/event-table.html) |
| evolStats section headings lose contrast in light mode | Axe reported three contrast nodes at 390 and 1280 px in each browser. Section headings use fixed brand green. The token #8be755 against white computes to 1.54:1. The dark-theme sample had no findings for evolStats. The same green caused three contrast failures in the desktop Squad editor in both browsers. Axe reported 1.31:1 for the dialog title and 1.53:1 for the section headings. | **Semantic colour gap.** Give section headings a theme-specific foreground. Apply the same mapping to dialogs and group headings. [evolStats CSS](../src/app/features/evol-stats/evol-stats.css) · [Global theme](../src/styles.scss) |
| Ranking and controls compete for attention | The totals grid occupies 492 px vertically in the fixture. The ranking moves below totals on narrow screens. Numeric cells inherit the global left alignment. Bright gold across table headers, a green gradient and layered button shadows can all compete with the values being compared. | **Visual composition.** Use right-aligned comparable values, tabular figures, a low-emphasis table header and a short totals summary. Keep accent for the current navigation item and primary action. This priority judgment is qualitative. [Overview structure](../src/app/features/evol-stats/evol-stats.html) · [Grid styling](../src/app/shared/all-grid/all-grid.css) |
| Global styles know too much about particular features and vendor DOM | The global stylesheet contains notice, attendance, profile and recurrence rules as well as tokens, resets and overlays. Density blocks repeat Material typography mappings. Light and dark select-arrow rules have identical declarations. Some consumers refer to undeclared names such as `--text` and `--heading`. | **CSS ownership.** Keep semantic roles in one map, component styles beside their owner and library integration in named adapters. Move rendered layout before deleting stale rules. [Global styles](../src/styles.scss) · [Record-detail styles](../src/app/features/administration/record-detail.css) |
| Header and overlay sizing need different mechanisms | The sticky header starts at 83 px at standard density in both widths. Scroll changes header content and avatar size, and navigation collapses at 1050 px. Four `!important` declarations all concern the navigation toggle. The Squad editor measured 760 × 473 px on desktop and 358 × 561 px at 390. Its shared header, scroll area and footer already give a workable dialog structure. | **Implementation plus a useful existing abstraction.** Keep the dialog, focus and deep-link contracts. Set visibility at one owner and document the shell breakpoints. [Header](../src/app/layout/site-header.css) · [Dialog](../src/app/shared/dialog/dialog.html) |
| Calendar integration has a separate palette and DOM boundary | The dashboard loads v7 day grid, list and classic plugins and configures the month toolbar. The adapter maps classic CSS variables to evolWars colours, alongside broad descendant selectors and a structural list selector. Event colours are also literals in the TypeScript mapping. The toolbar grew from 40 to 88 px at 390 px in both browsers. The 36 px event label clipped the fixture title, which used 75–79 px of text width. | **Third-party integration.** Centralize semantic event colours and v7 theme variables. Test month navigation, event click, title wrapping and toolbar contrast on either architecture. [Dashboard options](../src/app/features/events/dashboard/dashboard.ts) · [Mobile calendar measurements](../artifacts/ui-evidence/framework-review/current/msedge-calendar-390.json) · [FullCalendar Angular connector](https://fullcalendar.io/docs/angular) |

**Where Material matters.** Filled labels, internal padding, density steps, form-field supporting text and body-level overlays are real integration constraints. V3 even restores labels at compact density. Material supplies public tokens and overlay behaviour. The 18 px grid actions, generic column priorities, fixed light-theme heading colour, gradients and filter track choices are owned by evolWars. [Material theming](https://material.angular.dev/guide/theming)

**Source inventory.** In `src/app` and `src/styles.scss`, the scan found 34 Angular components, 35 stylesheets, 888 physical stylesheet lines, 456 in the global sheet, seven `::ng-deep` occurrences, four `!important` declarations and 24 lines selecting MDC/Material internals. There is one literal HTML style for an action’s size and one style binding for the dynamic header image. Component templates and styles are external. Search and global counts exclude dependencies and both legacy versions. Repeated typography mappings and unresolved semantic roles merit more attention than the raw line count. [Reproducible inventory](../experiments/ui-frameworks/audit/metrics.mjs)

### Current interface evidence

![Current Teams, Squads, Eventos and evolStats at desktop width](../artifacts/ui-evidence/framework-review/edge-current-1280.png)

![Current Teams, Squads, Eventos and evolStats at mobile width](../artifacts/ui-evidence/framework-review/edge-current-390.png)

The Firefox equivalents and full-resolution originals include the calendar and editor states. [Firefox desktop](../artifacts/ui-evidence/framework-review/firefox-current-1280.png) · [Firefox mobile](../artifacts/ui-evidence/framework-review/firefox-current-390.png) · [Mobile calendar](../artifacts/ui-evidence/framework-review/current/msedge-calendar-390.png) · [Mobile editor](../artifacts/ui-evidence/framework-review/current/firefox-squad-editor-390.png) · [Originals and measurements](../artifacts/ui-evidence/framework-review/current/)

## Compatibility and dependencies

The installed baseline is **Angular core/common/forms/router/Material/CDK 22.3.2**, CLI/build 22.3.0, compiler-cli 22.3.2, **TypeScript 6.0.3**, **Node 24.24.0**, npm 11.21.3 and RxJS 7.8.2. The runtime fits Angular 22’s Node 24 range starting at 24.15.0, the compiler’s TS range is ≥6.0 and <6.1. FullCalendar and its Angular connector are both 7.1.5, with temporal-polyfill 1.0.9 installed. The connector explicitly accepts Angular 16–22. Browser tooling is Playwright Test 1.66.0, official MCP 0.0.86 and @axe-core/playwright 4.14.1. [Angular version matrix](https://angular.dev/reference/versions) · [Compiler manifest](https://registry.npmjs.org/@angular/compiler-cli/22.3.2) · [FullCalendar connector manifest](https://registry.npmjs.org/@fullcalendar/angular/7.1.5)

| Option | Version and integration actually built | Compatibility and maintenance boundary |
|---|---|---|
| A | Material/CDK 22.3.2. Outlined Material fields, Material buttons and MatDialog with a semantic product table. | Material pins the matching CDK version and accepts Angular 22. Upgrade the Angular family together. Public theming mixins provided the geometry adjustments. [Manifest](https://registry.npmjs.org/@angular/material/22.3.2) |
| B | A plus Bootstrap 5.3.9 **grid distribution only**. Row, column, gutter and alignment utilities are used in the filter bar. | CSS has no Angular/TS runtime peer. Neither Bootstrap JavaScript nor Reboot is loaded. A production import needs a decision about v3’s existing global `.row` name and grid negative gutters. [Grid documentation](https://getbootstrap.com/docs/5.3/layout/grid/) · [Manifest](https://registry.npmjs.org/bootstrap/5.3.9) |
| C | @tabler/core 1.8.2 compiled CSS with its bundled Bootstrap foundation. The Angular modal is ng-bootstrap 21.0.0. | Tabler requires Node ≥20. Its optional vanilla-calendar-pro peer is unused. Tabler vendors Bootstrap into its sources. Loading the two full CSS distributions together would duplicate foundations. C/F share the same Angular adapter to isolate the skin. [Tabler upstream explanation](https://tabler.io/blog/tabler-1.5) · [Manifest](https://registry.npmjs.org/@tabler/core/1.8.2) |
| D | PrimeNG 22.1.6, @primeuix/themes 3.1.1 and an Aura semantic preset. Actual p-table, button directive, input directive and p-dialog. | Angular/CDK/forms/router peers are ^22.1.0, RxJS accepts ^7.8.1. All resolve locally. The package brings PrimeUI styling, motion, icons and license management. The gallery preserves the missing-key notice. Production adoption needs the team’s eligibility/key or commercial license decision. [Manifest](https://registry.npmjs.org/primeng/22.1.6) · [Installation](https://primeng.dev/installation) · [Styled themes](https://primeng.dev/theming/styled) · [Licenses](https://primeui.dev/licenses) |
| E | Tailwind CSS and its CLI 4.3.5 compile local utilities at build time. CDK Dialog 22.3.2 supplies the overlay, focus and accessibility primitives. | The CSS compiler is independent of Angular/TS. CDK tracks Angular. The native toolchain built on this Linux/Node combination. Future styled controls, menus, date fields and complex selection behaviour need product ownership. [Angular integration](https://tailwindcss.com/docs/installation/framework-guides/angular) · [CLI manifest](https://registry.npmjs.org/@tailwindcss/cli/4.3.5) |
| F | Bootstrap 5.3.9 + ng-bootstrap 21.0.0, @angular/localize 22.3.2 and Popper 2.11.8. NgbModal owns the lifecycle. | ng-bootstrap requires Angular/common/forms/localize ^22.0.0 and Popper ^2.11.8. Upstream’s tested CSS is **5.3.8**. We exercised 5.3.9 in both browsers for this screen. Other widgets still need their own checks. [Upstream compatibility table](https://github.com/ng-bootstrap/ng-bootstrap#dependencies) · [Manifest](https://registry.npmjs.org/@ng-bootstrap/ng-bootstrap/21.0.0) |

All six compiled with strict Angular template checking. The experiment has its own npm lock and uses the root’s existing CLI/builder and browser tooling. A fresh duplicate install of the builder with strict peers encountered a transitive optional WASM peer conflict. Reusing the pinned builder avoided that dependency tree. The lab packages installed with `--strict-peer-deps`. Published manifests plus the production builds and browser runs establish compatibility for the tested configurations. [Lab lockfile](../experiments/ui-frameworks/package-lock.json) · [Build configurations](../experiments/ui-frameworks/angular.json)

## Prototype results

![Six equivalent Squads lists, Edge, 1280 × 900, light](../artifacts/ui-evidence/framework-review/edge-comparison-1280-claro.png)

![Six equivalent Squads lists, Edge, 390 × 844, light](../artifacts/ui-evidence/framework-review/edge-comparison-390-claro.png)

![Six equivalent edit dialogs, Firefox, 390 × 844, dark](../artifacts/ui-evidence/framework-review/firefox-comparison-390-oscuro-dialog.png)

Use the original PNGs at 100% to inspect focus, label alignment and target size. [Firefox desktop](../artifacts/ui-evidence/framework-review/firefox-comparison-1280-claro.png) · [Firefox mobile](../artifacts/ui-evidence/framework-review/firefox-comparison-390-claro.png) · [Edge mobile dialogs](../artifacts/ui-evidence/framework-review/edge-comparison-390-oscuro-dialog.png) · [All original PNGs and per-state Axe output](../artifacts/ui-evidence/framework-review/prototypes/)

### Measured results

Production JS includes entry modules and polyfills. CSS is the emitted external stylesheet. Angular and PrimeNG can also ship component styles in JavaScript. Brotli sums independently compressed JS and CSS assets using Node defaults. These are isolated Squads entry costs. The production v3 application has different features and lazy boundaries. Its build reported 724.65 kB of initial files.

| Option | JS + CSS, raw kB | External CSS, kB | JS + CSS, Brotli kB | DOM elements | Row height, px | First ten rows and font ready, median ms, Edge / Firefox |
|---|---:|---:|---:|---:|---:|---:|
| A | 445.4 | 13.5 | 100.4 | 215 | 47.4 | 101 / 101 |
| B | 496.9 | 65.1 | 103.0 | 215 | 47.4 | 87 / 99 |
| C | 991.4 | 766.1 | 129.7 | 151 | 57.0 | 74 / 84 |
| D | 1,089.7 | 3.0 | 204.0 | 169 | 37.0 | 137 / 178 |
| E | 301.8 | 11.6 | 79.5 | 151 | 47.4 | 66 / 84 |
| F | 459.9 | 234.6 | 86.3 | 151 | 49.0 | 63 / 76 |

Desktop DOM and row measurements use Edge at 1280 × 900, standard/light, ten visible records. Timing is navigation start to the next animation frame after ten body rows and the local brand font became ready. Six new browser contexts per option and browser, rotating run order, local HTTP, warm server and browser process, no CPU or network throttling. Small differences such as A versus B are within run-to-run variation. There was no API latency in these measurements. [Raw timing samples](../artifacts/ui-evidence/framework-review/timing.json) · [Timing harness](../experiments/ui-frameworks/audit/timing.mjs) · [Build and source measurements](../artifacts/ui-evidence/framework-review/source-and-build.json)

| Option | Adapter TS / HTML / style nonblank lines | Authored adapter stylesheet bytes | Framework adjustments in the adapter | Feature implementation |
|---|---:|---:|---|---|
| A / B | 40 / 103 / 48 | 1,066 | 5 public Material override calls, including the compact button target | One template and modal adapter, with optional Bootstrap column classes in B |
| C / F | 28 / 103 / 33 | 732 | 7 CSS rule blocks on Bootstrap/Tabler classes or variables | Same native fields and Angular modal, different CSS distributions |
| D | 57 / 107 / 9 | 168 | 3 CSS rule blocks plus light/dark primary tokens in the TS preset | Vendor table templates and controlled dialog visibility |
| E | 28 / 100 / 19 | 537 | 3 authored button recipes plus Tailwind utilities and theme mapping | CDK modal, custom button states and semantic table |

The shared shell, list state, group choice, pagination, data and design styles add **572 nonblank lines**, of which **313 are CSS**. These counts exclude the build harness, tests, generated CSS, root entry and gallery. All adapters have zero `!important`, zero `::ng-deep` and zero private MDC selectors. The override column distinguishes Sass calls, TS tokens and CSS rule blocks because they are different kinds of maintenance. Lines depend on formatting. No agent productivity, real-user preference or engineer-hours benchmark was performed.

### Qualitative assessment

| Option | Visual quality, density and responsive layout | Tables, forms, accessibility and calendar integration | Maintenance and AI-assisted development |
|---|---|---|---|
| **A** | The quiet header and single filter surface make hierarchy clear. The form looks deliberate once outer heights align. CSS Grid expresses the three filter slots compactly. | Product table preserves existing pagination/grouping. Public field tokens and MatDialog cover the difficult interaction boundary. The v7 calendar adapter can be reused. | Lowest rewrite risk. Agents need one reference list and a small set of approved public tokens. Private MDC rules would reintroduce the current upgrade burden. |
| **B** | Visually close to A. Breakpoint columns work well when the whole form follows one grid. A second spacing scale adds little to this screen. | Same table, forms, keyboard behaviour and calendar as A. Risk concentrates in class collisions and cascading gutters. | Justified if many layouts already use a Bootstrap grid vocabulary. In this repository it would introduce another correct-looking way to implement the same pattern. |
| **C** | Recognizable management UI with distinct actions. The standard table had the tallest rows. CSS size reflects a complete kit, including capabilities unused in the test. | Native inputs and the ng-bootstrap modal work together. Tabler styling and Angular behaviour have separate owners. Calendar v7 requires explicit theming, particularly against global table/button rules. | Fast for screens covered by the kit. Template imitation can import dashboard decoration and unrelated widgets. Angular, the vendored Bootstrap foundation and Tabler each have upgrade implications. |
| **D** | Compact table and consistent widget surfaces. The preset offers a clear customization path. The most useful challenger for a future ranking with richer table interactions. | Table, forms and modal have first-class components. Product scope, calendar data and hierarchy still belong to v3. The missing-key notice occupies a mobile corner and affects visual review. | Less need to build widgets. Higher JS cost and more widget-specific APIs to learn. Validate settings, accessibility and license terms at each major upgrade. Rich data features were not benchmarked in this PoC. |
| **E** | Precise visual control and the smallest asset total. The same layout is straightforward with named recipes. Utility combinations can drift between features. | Native fields and CDK work well here. More sophisticated keyboard selection, error messaging, menus and datagrids would be product work. Calendar needs a scoped adapter around Preflight/utility effects. | Attractive if evolWars wants to maintain its own component library. Agents benefit from reusable components, while copying long utility lists increases variation. Lightweight output does not measure lifetime ownership. |
| **F** | Clear forms and familiar table/action anatomy. Slightly more row chrome than A and lower Brotli weight. Responsive columns are easy to teach. | NgbModal and native controls passed the tested keyboard flow. A dark secondary button needed a semantic colour override. Advanced tables remain product-owned. Test Bootstrap global rules against FullCalendar. | Strongest replacement candidate. Simpler native markup, a known release matrix and manageable adapter CSS. Moving current menus, selectors and dialogs is a meaningful migration even with stable API contracts. |

The browser runs exposed three costs that source comparisons would miss. The first Material prototype repeated v3’s nested-input height problem and measured 54.4/40/40 px until the shared rule targeted the outer field. The initial Bootstrap dark secondary action measured 3.31:1 contrast. Compact row buttons in C and E initially measured 23 and 22.4 px. The final adapters correct all three within the experiment. No production fixes were applied.

## Proposed evolWars design system

Keep the existing token names where their meaning is clear. Split the sources at build time into foundation, semantic theme and vendor adapter partials imported once by `src/styles.scss`. Share the resulting custom properties with the header, features and the CDK overlay container on the document root. Make the Angular shared components the normal entry point for feature authors. The experiment’s standalone CSS makes the alternatives comparable and should stay in the lab.

| Responsibility | Proposed contract and owner |
|---|---|
| Colour and elevation | Define foreground, muted foreground, page, surface, separator, input outline, selected surface, focus, destructive, warning and success **pairs** for both themes. Keep the original gold wordmark, gold navigation icons and a restrained green primary action. Give status a text label or icon as well as colour. Use a border for ordinary surfaces and one elevation token for overlays. Verify text at 4.5:1 and relevant control boundaries at 3:1. |
| Typography, scale and space | Use the supplied LVDC-Common2 only for the brand, system sans for UI and tabular figures for comparable numbers. At standard density aim for a 28–32 px page title, 20–24 px section title, 14–16 px body, 13–14 px label and 12–13 px supporting text. Use the existing 4/8/12/16/24/32/48/64 rhythm. Apply density once to each metric. Keep the existing 1/.85/.7 preference and independent hit-area and legibility floors. Preserve zoom, user text size and OS DPI as separate dimensions. |
| Shell, navigation and breakpoints | Use one content boundary for page heading, filters, table and feedback. Keep the selected route visible and named on narrow screens. Derive named shell breakpoints from navigation fit and use container queries for filter and editor layouts. The current header changes at 600/1050 px. The lab uses a 42rem shell transition and a 48rem filter transition. Verify both sides before choosing final values. |
| Page and section headings | Create a shared page-heading component with an h1, optional scoped context and one primary action slot. Reuse `ew-section-heading` for collapsible sections. Keep lists and calendar titles on the same left edge. Place counts and pagination by the data they describe. |
| Fields and filters | One shared field layout owns the external label, control surface, helper and error tracks. At standard density equivalent inputs, date controls, selectors and adjacent actions share a 40 px outer height. A shared filter-bar component projects named fields and actions, groups Team/Squad hierarchically and preserves IDs. Keep long labels, invalid values and recoverable errors visible. Use the native date picker or existing date adapter through an accessible field contract. |
| Tables and actions | Extend `ew-all-grid` with column alignment/priority metadata where necessary. Keep local horizontal scrolling, default 10 rows and 10/20/50/100 options. Use right-aligned numeric headers and cells. Keep the principal row action directly accessible and use a named overflow menu for less frequent actions. Use `ew-action-button` with the shared icon registry. Distinguish an 18 px glyph from its larger focusable surface. |
| Dialogs and menus | Keep `ew-dialog` with one title, shared header close and copy-link slots, scrollable content and reachable footer. Choose width by task. Give the first useful input focus, trap focus, restore it, and confirm dismissal of dirty forms. Preserve resource URLs. Anchor menus to named buttons with keyboard navigation, visible selection and focus restoration. Scope library adapters to a public panel class for body-level overlays. |
| Feedback and notifications | Success uses a polite status message, a failed request uses an actionable alert with retry, and zero rows names the active filter condition. Blocking grid loads keep dimensions stable, set aria-busy, prevent conflicting keyboard and pointer actions and announce completion. Keep notices visually grouped by priority and preserve collapse, read state, timestamps and history. |
| Calendar and cross-feature libraries | Keep the v7 calendar adapter responsible for colour, typography, toolbar geometry, selected/hover states and today. Check calendar/date-input behaviour separately from the table pilot. Keep Swagger’s theme adapter independent and test shared brand assets in both contexts. |
| Reference implementations | Maintain one reviewed administration list, one validated editor and one dense statistics view in the visual suite. Build new features by composing those patterns. Give each shared component a small documented API, representative usage and a visual check across more than one consumer. |

### Proposed additions to AGENTS.md

The following text is a proposal for the next approved change.

> Before adding feature CSS for a field, filter bar, page heading, table action or dialog, identify its shared component and the production reference screen that demonstrates the required behaviour.
>
> Design tokens have one owner. Map theme-dependent foreground/background pairs and vendor public tokens at the theme boundary. Keep feature selectors out of global styles. Document any necessary library DOM selector with its consumer, installed version and regression assertion.
>
> Measure the visible field wrapper, trigger and button as separate controls. Use the 1 CSS px geometry tolerance across both configured browsers. Reserve helper and error space within the field layout. Test compact hit areas independently of icon size.
>
> Use shared column alignment and priority metadata for numbers, dates and mobile summaries. Keep one direct primary action and group secondary actions according to frequency and scope. Provide an accessible button for every row operation.
>
> For changes to shared primitives, include before/after evidence for two consumers, light and dark, density extremes, intermediate width and breakpoint boundaries. Record keyboard, overflow, target sizing and Axe results. Review intended pixel differences by browser before updating a named reference.
>
> Treat new styling frameworks, global resets and utility distributions as architecture changes. Record the concrete behaviour they provide, interaction with existing tokens, CSS size and one isolated working comparison before introducing a root dependency.

## Regression strategy and executed coverage

| Surface | Executed | Interpretation |
|---|---|---|
| Real v3 routes via official MCP | Teams, Squads, Eventos, evolStats × Edge/Playwright Firefox × 1280/768/390 × light/dark × standard/comfortable/compact. **144 measured route states**. Standard/light desktop and mobile captures. Additional month-calendar and Squad-editor captures in both widths and both browsers. Administration menu open and Escape checked. Four calendar geometry samples and four editor Axe scans supplement the route matrix. | Neither browser showed page-wide horizontal overflow in this matrix. Local table scrolling still occurs. Both browsers found the same row target and light-heading issues. [Edge measurements](../artifacts/ui-evidence/framework-review/current/msedge-matrix.json) · [Firefox measurements](../artifacts/ui-evidence/framework-review/current/firefox-matrix.json) |
| Six prototype builds | Six production/AOT builds, strict templates, successful installed dependency-tree check. v3 production build to an isolated output directory, root E2E type check and lab test type check. A clean install from the lab lockfile also passed strict peer resolution. | The lab uses the installed Angular and TS versions. No API or schema changes were needed. |
| Targeted v3 regression | **8 existing tests passed** across Edge and Firefox for login accessibility, DPR, remembered-session renewal and expiry. | The renewal and expiry checks use the repository’s local session fixtures. They complement the rendered-route audit. [Browser evidence](../artifacts/ui-evidence/framework-review/v3-regression/) |
| Prototype interactions | **48 Playwright tests passed** across Edge 158.0.4370.61 and Playwright Firefox 162.0. Accent-insensitive search, explicit Team search, zero rows, paging, add, invalid save, edit, immutable parent Team, dirty cancel/confirm, modal Tab/Shift+Tab containment, Escape and focus return. Gallery switch, full comparison frame load, theme and density switches checked separately in both browsers. | These are client-side fixture workflows. Production authentication and writes were outside the tests. |
| Prototype visual and accessibility checks | Six variants × two browsers × two themes × three viewports × list/editor = **144 screenshots and 144 tagged Axe scans**, all at standard density. No returned violations for the configured WCAG tags. The scanned page also checks for uncaught errors, console errors and failed requests. | Axe is an automated sample, not a conformance certification. Geometry assertions require aligned desktop input/action origins and equal outer heights within 1 CSS px for fractional layout. [Test source](../experiments/ui-frameworks/audit/framework.spec.ts) · [HTML report](../artifacts/ui-evidence/framework-review/report/index.html) |
| Breakpoints and small targets | Per variant and browser, the dark list runs all three densities at 320, 671, 672, 767, 768, 769, 1050 and 1051 px. Checks cover root sizing, first row action height ≥24 px and page overflow ≤1 px. | The lab uses a root-relative density emulation. Production uses a density multiplier on tokens. The native runtime matrix above exercises the actual production mechanism. |
| Checked-in references | **24 reviewed Linux fixtures** across both browsers. Each variant has a standard-density 1280 px light list and 390 px dark dialog. `toHaveScreenshot()` compared them in the final run. All other images, diagnostics and timing samples are regenerable artifacts. | Keep fixtures separate by platform, browser, viewport, state, density and theme. Review changes alongside a geometry assertion and the user-visible reason for the difference. [Lab fixtures](../experiments/ui-frameworks/audit/visual/linux/) |

The lab fixes locale to es-ES, time zone to UTC, the displayed clock to 11 December 2026, DPR to 1, reduced motion and a local brand font. It waits for the rendered record, font readiness and dialog focus. Production regression should also freeze authenticated seed data, dates, assets, preferences and browser/font versions. Keep the existing root Playwright Test projects and official Playwright MCP for diagnosis. Use the root suite’s delayed network response to test grid loading in a dedicated E2E environment. [Existing E2E tests](../tests/e2e/visual-audit.spec.ts) · [Playwright projects](../playwright.config.ts) · [MCP configuration](../.vscode/mcp.json)

The next approved pilot should add geometry for baseline/label alignment, validation messages, calendar toolbar wrapping, focus on scroll, forced long labels, native date entry and horizontal table scroll. Test 200% text size and real browser zoom on a headed machine. OS DPI, native zoom, physical touch, screen readers, independent application-scale settings, every Swagger flow, all permission combinations and the full authenticated root regression suite were outside this run. The current v3 preferences expose theme and density, with no separate application-scale setting. Keep native-device results distinct from viewport and DPR emulation.

## Migration decision and effort

These are **planning estimates in engineer-days**, including visual review and both-browser QA, for one experienced Angular engineer with product review available. They are not measured implementation times. The estimate covers the four audited areas and shared consumers they touch. Profile, notices, rich content, appearance administration and a full application migration would need a separate inventory.

| Direction | Estimated effort | Main risk or condition |
|---|---:|---|
| A, approved pilot through four audited areas | 7–12 days | Shared style changes have a large consumer surface. Keep old paths usable screen by screen. |
| B, same scope | 8–15 days | Establish one grid vocabulary and isolate Bootstrap’s row/gutter rules from existing layouts. |
| C | 16–30 days | Rebuild admin patterns and overlay adapters while controlling Tabler’s global CSS footprint. |
| D | 18–32 days | Verify licensing, table parity, scope-selector semantics and lazy-loaded runtime cost. |
| E | 20–38 days | Budget ownership of input, menu, date and selection behaviour plus ongoing accessibility testing. |
| F | 15–28 days | Replace Material field, selector and modal integration while preserving Angular workflows. |

1. **Approve a direction and a reference.** Review A, D and F side by side at 390 and 1280 px. Decide whether the compact ranking/table or native form appearance changes the priority enough to justify migration. Keep the screenshots and recorded measurements as the decision record.
2. **Pilot A on Teams and Squads, about 3–5 days.** Add semantic foreground pairs, an outer field contract and a scoped filter layout. Migrate one list and its editor at a time behind the existing shared APIs. Preserve URL state, permission-gated actions, data and dirty-form behaviour. These changes remain reversible at the component boundary.
3. **Extend to Eventos and evolStats, about 3–5 days.** Apply column priorities, numeric alignment, heading contrast and calendar adapter tokens. Exercise dense statistics, long event names and mobile navigation before reviewing references.
4. **Review shared consumers, about 1–2 days.** Inspect profile, notices, dialogs and header overlays affected by shared tokens. Compare both browsers and obtain product approval for each intended baseline change. If the pilot misses its geometry, accessibility or design goals, retain the current production components and reopen F/D using the same acceptance tests.

**Conclusion.** Bootstrap and Material can coexist when Bootstrap supplies a deliberately bounded layout layer. The experiment found no visual gain large enough to justify that layer for Squads. A reached the same geometry and passed the same interaction checks while retaining the existing feature contracts. F is the strongest alternative for a team adopting native Bootstrap forms across the product. D makes sense if advanced data-table workflows become decisive and its deployment terms are acceptable. The proposed next investment is the shared list/form pilot, subject to the user’s approval.

## Run and inspect the experiment

Use the repository’s Dev Container with the root dependencies and Playwright browsers installed. The existing root CLI and browser tooling are intentional dependencies of the lab. If v3 is stopped, run `npm start` at the repository root in another terminal. If the configured browsers are missing, use the repository’s `npm run test:e2e:install` setup.

```bash
cd experiments/ui-frameworks
npm ci --strict-peer-deps
npm run build
npm start
```

Open the gallery on port 4180. Compare two independently running builds and use **Abrir a tamaño completo** for the measured viewport. The six direct entries are [A](http://localhost:4180/a/), [B](http://localhost:4180/b/), [C](http://localhost:4180/c/), [D](http://localhost:4180/d/), [E](http://localhost:4180/e/) and [F](http://localhost:4180/f/). The query `?tema=oscuro&densidad=compacta` opens the dark compact view. Reload restores fixtures. Forward 4180 from the Dev Container alongside 8080 when using a remote browser.

From a second terminal in the lab directory, run the following to regenerate local evidence. The contact-sheet command uses Python 3, Pillow and the Dev Container’s Liberation Sans font. The current-UI commands require v3 on port 8080. The comparison and timing commands use the gallery on 4180.

```bash
npm test
npm run audit:current
npm run audit:current -- --extended
node audit/metrics.mjs
node audit/timing.mjs
python3 audit/contact-sheets.py
```

The report’s evidence links point into the repository’s ignored `artifacts/ui-evidence/framework-review/` directory and become available on another checkout after these commands. The reviewed screenshot fixtures are included with the experiment. No production architecture decision is applied by building, serving or testing the gallery.
