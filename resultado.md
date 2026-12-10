# evolWars v3 · Implementation status

## Architecture

The active v3 application lives at the repository root. The Angular SPA is served on port 8080, with `/api/*` routed to the stateless Symfony REST API. Doctrine ORM and reversible Doctrine Migrations manage the new PostgreSQL schema. The historical v1 and v2 folders remain operational references on ports 8081 and 8082.

## API and domain

- JWT login, optional refresh tokens, and Google OIDC validation.
- Scoped user, team, squad, membership, invitation, announcement, and event resources with pagination and filters.
- Team/squad conversions retain event history and membership permissions. A team with historical events must be converted into a squad before it can own squads.
- Events support games, event types, maps, servers, difficulty, attendance, lineups, results, and recurrence.
- Calendar feeds and individual events are available as iCalendar. API date-times use ISO 8601 with explicit time zones and are stored in UTC.
- Announcements retain individual read receipts, timestamps, history, and read resets.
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
- `vendor/bin/phpunit`: passed against the isolated `evolwars_v3_test` database (15 tests, 363 assertions), including past-event authorization for scoped and global administrators.
- `php bin/console doctrine:schema:validate`: Doctrine mappings and the migrated test database are in sync.
- `npm run build`: passed.
- Playwright checked the shared density tokens in dark and light themes at 1440 px and 390 px: standard/comfortable/compact rendered body text at 16/13.6/11.2 px, and the calendar toolbar, controls, and header dimensions reduced with the selected density without horizontal overflow.
- Playwright checked FullCalendar control text and active yellow contrast in both themes.
- Playwright ran at desktop and mobile widths against the local SPA with mocked API responses: event action order and modal close passed; dirty-form close prompted for confirmation; the calendar had no Agenda option and inherited the theme font; the changelog loaded only after clicking its link and showed a single title.
- Playwright checked FullCalendar control contrast and active-view contrast in dark and light themes, plus shared-dialog close/actions and action-button icon spacing at desktop and mobile widths.
- Playwright ran evolStats at desktop and mobile widths with mocked API responses: summary grid, two evolution points, dates, and match history all rendered.
- Live Google OIDC and public calendar subscriptions remain external checks requiring configured credentials and HTTPS.

## Known limits

- Google OIDC against Google's live issuer and external Google Calendar/Outlook subscriptions require configured public credentials and an HTTPS URL.
- API integration tests must use an isolated `_test` database before they can run.
