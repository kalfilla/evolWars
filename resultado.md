# evolWars v3 · Implementation status

## Latest implementation batch

- evolStats opens with a permission-scoped Team/Squad overview and multi-select filters; the summary endpoint aggregates selected scopes once, includes totals and awards, and rejects scope IDs the caller cannot view.
- Awards use copied legacy illustrations where they exist and local SVG artwork for the new awards. The shared `ew-all-grid` is compact and provides 10/20/50/100-row pagination with totals and page counts; API list responses enforce the same limits.
- The shared searchable `ew-group-selector` is now used for event scope, squad Team filters/assignment, announcement recipients, and evolStats. It normalizes case and accents. SPA requests omit `ciai`; API text filters default to CIAI and allow explicit `ciai=false`.
- Persistent event and record dialogs synchronize view/edit deep links and expose a shared copy-link action. Home notice, upcoming-event, and played-event panels have collapsible shared headings.
- Event RSVP can be managed by authorized organizers. User administration now enforces a strict hierarchy: only actors above a target's level can edit that user, and only roles below the actor's level can be assigned. Users can still edit their own personal profile fields.
- Profile style settings persist header background selection across browsers. Global admins can upload/select login logos and manage header backgrounds; image files live outside PostgreSQL under `EVOLWARS_CONTENT_DIR`, served through the static content route. The login and password-reset pages use the active logo endpoint.
- Event date/time fields use native controls styled by the application's theme. The duplicate `@danielmoncada/angular-datetime-picker` dependency and its global styles/providers were removed.

### Latest validation

- `npm run build`: passed after the shared selector and date/time control changes.
- PHPUnit on the disposable `evolwars_v3_test` PostgreSQL database: **17 tests, 457 assertions passed**; coverage includes overview aggregation and access checks, CIAI-default and opt-out filtering, pagination bounds/metadata, appearance assets, authentication, event results, notices, and user-level rules.
- Doctrine mapping validation passed. Migrations were applied from a fresh `_test` schema; the branding migration was rolled down and up, and the final schema matched entity mappings.
- `php -l` passed for each changed PHP file; `node --check` passed for both static serving scripts; `git diff --check` passed.
- Browser/Playwright validation was unavailable in this run: the integrated browser tool returned `Unsupported dynamic tool namespace: null`, and no local Chromium/Playwright runtime was installed. Earlier Playwright evidence remains documented below.

## Architecture

The active v3 application lives at the repository root. The Angular SPA is served on port 8080, with `/api/*` routed to the stateless Symfony REST API. Doctrine ORM and reversible Doctrine Migrations manage the new PostgreSQL schema. The historical v1 and v2 folders remain operational references on ports 8081 and 8082.

## API and domain

- JWT login, optional refresh tokens, and Google OIDC validation.
- Scoped user, team, squad, membership, invitation, announcement, and event resources with pagination and filters.
- Team/squad conversions retain event history and membership permissions. A team with historical events must be converted into a squad before it can own squads.
- Events support games, event types, maps, servers, difficulty, attendance, lineups, results, and recurrence.
- Calendar feeds and individual events are available as iCalendar. API date-times use ISO 8601 with explicit time zones and are stored in UTC.
- Announcements retain individual read receipts, timestamps, history, and read resets.
- Announcements support global, Team, and Squad scope with `admin`, `owner`, and Squad `war-arranger` management. Publishing an event creates one associated notice, protected by a unique event link. Notice priority is selected from the catalog; rich content supports HTML or Markdown, modal reading, individual or bulk receipt resets, and a persisted future-email flag. Announcement email delivery is intentionally not enabled.
- Password recovery uses expiring, single-use token digests, revokes refresh tokens, always returns a non-enumerating response, and sends through Symfony Mailer configured by `MAILER_DSN`.
- `/api/doc.json` describes the API; `/api/doc` serves Swagger UI. OpenAPI operations are grouped under List, Read, Create, Update, Delete, and Other.
- REST exception messages and API documentation are in English.

## Frontend updates

- The header displays `evolWars 3.0b` in the supplied LVDC-Common2 font and original gold color; navigation links and header action icons use the gold accent.
- The statistics navigation and page label consistently use `evolStats`.
- Multi-part work is planned as one grouped implementation before editing, as documented in `AGENTS.md`.
- FullCalendar toolbar controls now use theme-aware foreground/background tokens in both color themes; the active view keeps a dark foreground on its yellow fill.
- All feature dialogs use the shared `ew-dialog` shell with projected header actions, content, and optional footer actions. Shared action buttons and dialog headers use external HTML and CSS files.
- The selected header link has a fully rounded outline, and action buttons keep a measured icon-to-label gap of about 6px at compact modal scale.
- Shared `ew-action-button`, `ew-dialog-header`, and `ew-all-grid` components provide common actions, modal headers, and tables.
- Global typography, spacing, density, radius, border, surface, and shadow tokens are shared by feature stylesheets. Standard, comfortable, and compact density scale interface dimensions and text together.
- Event detail actions sit at the lower right. Modal close and cancel actions confirm before discarding a dirty form.
- Event detail content is divided by horizontal separators and colored headings. Past event details use a muted grayscale treatment.
- Calendar view omits the Agenda selector, uses the legacy yellow contrast color, and inherits the application font and density.
- List view groups events by day, game, team, or squad and includes separate Team and Squad columns.
- The selected event view is saved to the signed-in user's settings and follows the account across browsers.
- User administration includes profile fields in the requested order and a separate password-change action for accounts not linked to Google.
- `evolStats` shows wins, losses, draws, confirmation and participation ratios, player rankings, match history, and per-player match evolution.
- Spanish `DatePipe` locale data is registered centrally so dates render without interrupting sibling grids or component change detection.
- The changelog is Markdown and loads from the API only when its footer link is opened.

## Validation for the latest changes

- `npm run build`: passed.
- Playwright checked the header at desktop and mobile widths: the custom font loads, the brand text and navigation use the original gold, and the responsive menu opens.
- A clean PostgreSQL `evolwars_results_test` schema migrated up, rolled back, and migrated up again; Doctrine mapping and schema validation passed after fixtures.
- PHPUnit passed on the isolated `_test` database: 17 tests and 438 assertions, including password reset expiry/use-once behavior and refresh-token revocation, CIAI search, role scope, event/result operations, rich notice sanitization, event-notice idempotency, bulk read resets, and Team/Squad conversions.
- PHP syntax validation passed for PHP files under `src`, `migrations`, `tests`, and `config`; OpenAPI JSON includes password recovery, bulk receipt reset, and the configurable `ciai` list parameter.
- The current environment did not expose a Playwright browser or a runnable browser binary. Existing Playwright evidence from the prior UI pass remains above; the latest Angular build passed after adding shared notice editor/rendering components.
- SPA smoke checks against the production server on port 8084 verified `200` for `/`, deep-route fallback, and proxied `/api/doc.json`; port 8080 was already occupied by the session host. The Dev Container is configured to start the Angular development server on 8080 after rebuild.
- Playwright checked the shared density tokens in dark and light themes at 1440 px and 390 px: standard/comfortable/compact rendered body text at 16/13.6/11.2 px, and the calendar toolbar, controls, and header dimensions reduced with the selected density without horizontal overflow.
- Playwright checked FullCalendar control text and active yellow contrast in both themes.
- Playwright ran at desktop and mobile widths against the local SPA with mocked API responses: event action order and modal close passed; dirty-form close prompted for confirmation; the calendar had no Agenda option and inherited the theme font; the changelog loaded only after clicking its link and showed a single title.
- Playwright checked FullCalendar control contrast and active-view contrast in dark and light themes, plus shared-dialog close/actions and action-button icon spacing at desktop and mobile widths.
- Playwright ran evolStats at desktop and mobile widths with mocked API responses: summary grid, two evolution points, dates, and match history all rendered.
- Live Google OIDC and public calendar subscriptions remain external checks requiring configured credentials and HTTPS.

## Results and advanced evolStats

- Editors send changed fields only. Event result PATCH operations can update the score, merge individual half scores, and update or explicitly remove individual player entries.
- Counter-Strike events can specify starting side and official or PCW mode. Players and rounds with incomplete breakdowns remain in the overall match statistics, and side and half statistics show their sample sizes.
- evolStats derives K/D, KPR, DPR, win and round trends, MVPs, map and opponent standings, lineup synergies and awards from finished visible matches. The default ranking cutoff is 30% of matches. Positive K/D with zero deaths is shown as infinity.
- The development database received the v1 reconciliation and demo dataset. The 15 source results have 68 player entries, 9 wins, 1 draw, 5 losses, and 236–167 rounds. An additional score entered in v3 was preserved. Only two historical player entries have split statistics, and the historical source has no round splits or starting sides.
- The demo provides 20 completed player entries across four scored matches and a finished match ready for result entry. `php bin/console evolwars:demo seed --env=dev` and `php bin/console evolwars:demo remove --env=dev` manage that dataset independently.
- Validation covered the production build, PHP syntax, Doctrine mapping and migration rollback, repeated import, demo cleanup, 17 PHPUnit tests with 438 assertions, and the available earlier Playwright runs against the SPA and API.

## Known limits

- Google OIDC against Google's live issuer and external Google Calendar/Outlook subscriptions require configured public credentials and an HTTPS URL.
- API integration tests must use an isolated `_test` database before they can run.
