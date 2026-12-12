# Inicio and event workflow

Inicio is the destination for the former Eventos menu entry. Existing event URLs resolve to the same dialog on Inicio. Announcements, upcoming events, calendar and previous encounters retain their collapsible sections.

The shared Team and Squad picker places the type filter before search, uses a viewport-bounded 24 rem panel, and gives a selected Squad its qualified Team name. Long selections keep the full accessible name while the trigger maintains its height. Notice fields align at 40 CSS px at standard density on both desktop browsers. Calendar fields use one native input and keep civil dates as strings.

Usuarios exposes Nickname, Email, Usuario and available row actions. Its edit route preloads the user and lookups and opens the shared profile form directly in the dialog content.

## Data changes

Event scopes are canonical relations. Creation is atomic, and the optional independent mode makes one record and recurrence series for each selection. A shared event has one audience and cannot receive results. The server validates result eligibility and permissions before accepting explicit score entry.

Game field definitions live in Maestros and are snapshotted on each event. The migration replaces the old scope and starting-side columns. It moves known Counter-Strike sides from previously scored events to the result field and discards planned sides on events without a result. An isolated upgrade test checked both outcomes and all three removed columns. The local v3 development database was migrated after exporting the affected columns to a private file under `var/backups/`.

## Verification

- The production build and TypeScript checks passed. The desktop Playwright runs tested Edge and Firefox, both themes, all three densities, native dates, selector keyboard interaction, notice creation, preloaded user editing and an explicit score with a dynamic starting side.
- The API smoke checks covered protected announcement pagination, atomic permission failures, one shared event, independent recurrence series, per-scope visibility, rejection of a shared result, required game fields, versioned field definitions and starting-side statistics.
- Playwright MCP captured Inicio, Teams, Squads and evolStats at 1280 CSS px, with no Axe violations in those samples. Browser-native date picker popups are outside screenshot comparisons. The active E2E matrix excludes mobile.
- See `artifacts/ui-evidence/home-events/` for the MCP captures, browser evidence and API and migration logs. The current checkout ignores `tests/`, so the updated desktop specifications and visual baselines are local fixtures.
