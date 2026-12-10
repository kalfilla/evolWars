import AxeBuilder from '@axe-core/playwright';
import { mkdir } from 'node:fs/promises';
import { dirname } from 'node:path';
import { expect, test } from './fixtures';

const themes = ['light', 'dark'] as const;
const densities = ['standard', 'comfortable', 'compact'] as const;
const viewports = [
  { width: 1280, height: 900 },
  { width: 768, height: 1024 },
  { width: 390, height: 844 },
] as const;

async function applyDisplaySettings(page: import('@playwright/test').Page, theme: string, density: string): Promise<void> {
  await page.evaluate(({ theme, density }) => {
    const root = document.documentElement;
    root.classList.toggle('evol-dark-theme', theme === 'dark');
    root.classList.toggle('evol-light-theme', theme === 'light');
    root.dataset['density'] = density;
  }, { theme, density });
}

async function measureViewport(page: import('@playwright/test').Page) {
  return page.evaluate(() => {
    const viewport = document.documentElement.clientWidth;
    const main = document.querySelector('main');
    const mainBox = main?.getBoundingClientRect();
    const controls = [...document.querySelectorAll<HTMLElement>(
      'main input, main select, main textarea, main button, main ew-action-button, main mat-form-field, main ew-group-selector',
    )].filter(element => element.getClientRects().length > 0 && !element.closest('.grid-scroll')).map(element => {
      const box = element.getBoundingClientRect();
      const style = getComputedStyle(element);
      return { tag: element.tagName.toLowerCase(), x: box.x, y: box.y, width: box.width, height: box.height,
        fontSize: style.fontSize, margin: style.margin, padding: style.padding, right: box.right, bottom: box.bottom };
    });
    return {
      viewport,
      documentWidth: document.documentElement.scrollWidth,
      main: mainBox ? { x: mainBox.x, right: mainBox.right, width: mainBox.width } : null,
      devicePixelRatio: window.devicePixelRatio,
      browserZoomCss: getComputedStyle(document.documentElement).zoom,
      controls,
    };
  });
}

test.describe.configure({ timeout: 120_000 });

test('login visual regression across theme, density, and responsive widths', async ({ page }, testInfo) => {
  const measurements: unknown[] = [];
  for (const theme of themes) {
    for (const density of densities) {
      for (const viewport of viewports) {
        await page.setViewportSize(viewport);
        await page.goto('/login');
        await applyDisplaySettings(page, theme, density);
        await expect(page.getByRole('heading', { name: 'Iniciar sesión' })).toBeVisible();
        const layout = await measureViewport(page);
        expect(layout.documentWidth, `${theme}/${density}/${viewport.width}px horizontal overflow`).toBeLessThanOrEqual(viewport.width + 1);
        expect(layout.main?.right ?? viewport.width, `${theme}/${density}/${viewport.width}px main outside viewport`).toBeLessThanOrEqual(viewport.width + 1);
        measurements.push({ theme, density, viewport, layout });

        const imagePath = testInfo.outputPath('visual-evidence', testInfo.project.name, `login-${theme}-${density}-${viewport.width}.png`);
        await mkdir(dirname(imagePath), { recursive: true });
        await page.screenshot({ path: imagePath, fullPage: true, animations: 'disabled' });
        await expect(page).toHaveScreenshot(`login-${theme}-${density}-${viewport.width}.png`, {
          fullPage: true,
          animations: 'disabled',
        });
      }
    }
  }
  const metricsPath = testInfo.outputPath('login-layout-measurements.json');
  await mkdir(dirname(metricsPath), { recursive: true });
  await import('node:fs/promises').then(fs => fs.writeFile(metricsPath, JSON.stringify(measurements, null, 2)));
  await testInfo.attach('login-layout-measurements', { path: metricsPath, contentType: 'application/json' });
});

test('Swagger brand, server selector contrast, and both theme references', async ({ page }, testInfo) => {
  await page.goto('/api/doc');
  const brand = page.getByText('evolWARS 3.0b · API', { exact: true });
  await expect(brand).toBeVisible();
  await expect.poll(() => brand.evaluate(element => getComputedStyle(element).fontFamily)).toContain('LVDC-Common2');
  await expect.poll(() => page.evaluate(() => document.fonts.check('16px LVDC-Common2'))).toBe(true);

  const themeToggle = page.getByRole('button', { name: /Cambiar a tema (claro|oscuro)/i });
  for (const theme of themes) {
    const activeTheme = await page.locator('html').getAttribute('data-theme');
    if (activeTheme !== theme) await themeToggle.click();
    await expect.poll(() => page.locator('html').getAttribute('data-theme')).toBe(theme);
    const server = page.locator('.swagger-ui .servers select');
    await expect(server).toBeVisible();
    const selectStyle = await server.evaluate(element => {
      const style = getComputedStyle(element);
      return { color: style.color, background: style.backgroundColor, image: style.backgroundImage };
    });
    expect(selectStyle.color).not.toBe(selectStyle.background);
    expect(selectStyle.image).toContain('data:image/svg+xml');
    const screenshotPath = testInfo.outputPath('visual-evidence', testInfo.project.name, `swagger-${theme}.png`);
    await mkdir(dirname(screenshotPath), { recursive: true });
    await page.screenshot({ path: screenshotPath, animations: 'disabled' });
    await expect(page).toHaveScreenshot(`swagger-${theme}.png`, { animations: 'disabled' });
  }

  // Swagger UI nests its own path anchors inside summary buttons; scope Axe to contrast and named form controls here.
  const axe = await new AxeBuilder({ page }).withRules(['color-contrast', 'select-name']).analyze();
  const serious = axe.violations.filter(issue => issue.impact === 'serious' || issue.impact === 'critical');
  expect(serious, JSON.stringify(serious.map(issue => ({ id: issue.id, description: issue.description, nodes: issue.nodes.map(node => node.target) })), null, 2)).toEqual([]);
});

test('login has no serious accessibility violations and browser zoom remains measurable', async ({ page, browser }, testInfo) => {
  await page.goto('/login');
  const axe = await new AxeBuilder({ page }).analyze();
  const serious = axe.violations.filter(issue => issue.impact === 'serious' || issue.impact === 'critical');
  expect(serious, JSON.stringify(serious.map(issue => ({ id: issue.id, nodes: issue.nodes.map(node => node.target) })), null, 2)).toEqual([]);

  const before = await measureViewport(page);
  const beforeWidth = await page.evaluate(() => innerWidth);
  await page.keyboard.press('Control+-');
  const after = await measureViewport(page);
  const afterWidth = await page.evaluate(() => innerWidth);
  const zoom = { browser: testInfo.project.name, supported: beforeWidth !== afterWidth
      || before.devicePixelRatio !== after.devicePixelRatio || before.browserZoomCss !== after.browserZoomCss,
    note: 'Headless browser keyboard zoom may be unavailable; device scale and responsive viewport are tested separately.',
    before: { innerWidth: beforeWidth, ...before }, after: { innerWidth: afterWidth, ...after } };
  await testInfo.attach('browser-zoom-capability', { body: JSON.stringify(zoom, null, 2), contentType: 'application/json' });

  for (const deviceScaleFactor of [1, 1.25, 2]) {
    const context = await browser.newContext({ viewport: { width: 390, height: 844 }, deviceScaleFactor });
    const scaledPage = await context.newPage();
    await scaledPage.goto('/login');
    const scaled = await scaledPage.evaluate(() => ({ dpr: devicePixelRatio, width: document.documentElement.clientWidth,
      scrollWidth: document.documentElement.scrollWidth }));
    expect(scaled.dpr).toBe(deviceScaleFactor);
    expect(scaled.scrollWidth).toBeLessThanOrEqual(scaled.width + 1);
    await context.close();
  }
});

test('a loading grid blocks input and exposes its progress state', async ({ page }, testInfo) => {
  test.skip(!e2eUsername || !e2ePassword, 'Set E2E_USERNAME and E2E_PASSWORD to a dedicated account in the isolated E2E database.');
  await page.goto('/login');
  await page.getByLabel('Usuario').fill(e2eUsername!);
  await page.getByLabel('Contraseña').fill(e2ePassword!);
  await page.getByRole('button', { name: 'Entrar' }).click();
  await expect(page).toHaveURL(/\/$/);
  let release!: () => void;
  const gate = new Promise<void>(resolve => { release = resolve; });
  await page.route('**/api/teams*', async route => { await gate; await route.continue(); });
  const teamsRequest = page.waitForRequest(request => request.url().includes('/api/teams?'));
  await page.goto('/teams');
  await teamsRequest;
  const grid = page.getByRole('region', { name: 'Teams' });
  await expect(grid).toHaveAttribute('aria-busy', 'true');
  await expect(page.getByRole('status', { name: 'Cargando Teams' })).toBeVisible();
  const hit = await grid.evaluate(region => {
    const box = region.getBoundingClientRect();
    const target = document.elementFromPoint(box.x + Math.min(box.width / 2, 20), box.y + 24);
    return target?.closest('.grid-loading') !== null;
  });
  expect(hit).toBe(true);
  await saveScreenshot(page, testInfo.outputPath('visual-evidence', testInfo.project.name, 'teams-loading-overlay.png'), false);
  release();
  await expect(grid).toHaveAttribute('aria-busy', 'false');
});

test('remembered session renews before expiry', async ({ page }) => {
  let refreshes = 0;
  await mockSessionApi(page, {
    expirySeconds: 4,
    refresh: async route => {
      refreshes++;
      await route.fulfill({ json: { accessToken: fakeJwt(900), refreshToken: `rotated-${refreshes}`, expiresIn: 900, user: testUser } });
    },
  });
  await page.goto('/login');
  await page.getByLabel('Usuario').fill('e2e-session');
  await page.getByLabel('Contraseña').fill('e2e-session');
  await page.getByRole('checkbox', { name: 'Recordar sesión' }).check();
  await page.getByRole('button', { name: 'Entrar' }).click();
  await expect(page).toHaveURL(/\/$/);
  await expect.poll(() => refreshes, { timeout: 5000 }).toBeGreaterThan(0);
  await expect(page.getByRole('alert', { name: /sesión ha caducado/i })).toHaveCount(0);
});

test('failed remembered-session refresh warns and returns to login with the current route', async ({ page }) => {
  await mockSessionApi(page, {
    expirySeconds: 4,
    refresh: route => route.fulfill({ status: 401, json: { detail: 'Refresh expired' } }),
  });
  await page.goto('/login');
  await page.getByLabel('Usuario').fill('e2e-session');
  await page.getByLabel('Contraseña').fill('e2e-session');
  await page.getByRole('checkbox', { name: 'Recordar sesión' }).check();
  await page.getByRole('button', { name: 'Entrar' }).click();
  await expect(page).toHaveURL(/\/login\?caducada=1&volver=%2F/);
  await expect(page.getByRole('alert')).toContainText('Tu sesión ha caducado');
});

test('a session without remember-me shows an expiry warning', async ({ page }) => {
  await mockSessionApi(page, {
    expirySeconds: 4,
    refresh: route => route.fulfill({ status: 401, json: { detail: 'No refresh token expected' } }),
  });
  await page.goto('/login');
  await page.getByLabel('Usuario').fill('e2e-session');
  await page.getByLabel('Contraseña').fill('e2e-session');
  await page.getByRole('button', { name: 'Entrar' }).click();
  await expect(page).toHaveURL(/\/login\?caducada=1&volver=%2F/);
  await expect(page.getByRole('alert')).toContainText('Tu sesión ha caducado');
});

const authenticatedScreens = [
  { path: '/', name: 'home', heading: 'Avisos' },
  { path: '/events', name: 'events', heading: 'Eventos' },
  { path: '/users', name: 'users', heading: 'Usuarios' },
  { path: '/teams', name: 'teams', heading: 'Teams' },
  { path: '/squads', name: 'squads', heading: 'Squads' },
  { path: '/announcements', name: 'announcements', heading: 'Avisos' },
  { path: '/stats', name: 'stats', heading: 'evolStats' },
  { path: '/profile', name: 'profile', heading: 'Editar perfil' },
  { path: '/masters', name: 'masters', heading: 'Maestros' },
  { path: '/appearance', name: 'appearance', heading: 'Fondos y logos' },
] as const;
const e2eUsername = process.env['E2E_USERNAME'];
const e2ePassword = process.env['E2E_PASSWORD'];

test.describe('authenticated visual and functional audit', () => {
  test.skip(!e2eUsername || !e2ePassword, 'Set E2E_USERNAME and E2E_PASSWORD to a dedicated account in the isolated E2E database.');

  test.beforeEach(async ({ page }) => {
    // Keep shared team selectors and management screenshots deterministic even when the local seed database changes.
    await page.route('**/api/teams**', async route => {
      if (route.request().method() !== 'GET' || new URL(route.request().url()).pathname !== '/api/teams') {
        await route.continue();
        return;
      }
      const teams = [
        { id: 1, name: 'Equipo de pruebas', gameIds: [], serverIds: [], standalone: false, hasOrganizers: false, hasEvents: false },
        { id: 4, name: 'natural-evolUTION', gameIds: [11], serverIds: [], standalone: false, hasOrganizers: false, hasEvents: false },
        { id: 7, name: 'evol Solo · Demo', gameIds: [11], serverIds: [], standalone: true, hasOrganizers: false, hasEvents: true },
        { id: 8, name: 'natural-evolUTION · Demo', gameIds: [10, 11], serverIds: [], standalone: false, hasOrganizers: false, hasEvents: false },
      ];
      await route.fulfill({ json: { items: teams, page: 1, limit: 100, total: teams.length, pages: 1 } });
    });
    await page.goto('/login');
    await page.getByLabel('Usuario').fill(e2eUsername!);
    await page.getByLabel('Contraseña').fill(e2ePassword!);
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/$/);
    await page.waitForLoadState('networkidle');
  });

  test('Inicio and Eventos render distinct route content and keep the header compact on scroll', async ({ page }, testInfo) => {
    await page.setViewportSize({ width: 1280, height: 600 });
    await expect(page.getByRole('heading', { name: 'Avisos' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Próximos encuentros' })).toBeVisible();
    await page.getByRole('link', { name: /Eventos/ }).click();
    await expect(page).toHaveURL(/\/events$/);
    await expect(page.getByRole('heading', { name: 'Eventos' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Avisos' })).toHaveCount(0);
    await page.waitForLoadState('networkidle');

    await expect.poll(() => page.evaluate(() => document.documentElement.scrollHeight - window.innerHeight)).toBeGreaterThan(24);
    await page.mouse.move(640, 300);
    await page.mouse.wheel(0, 700);
    await expect.poll(() => page.evaluate(() => window.scrollY)).toBeGreaterThan(24);
    await expect(page.locator('header#arriba')).toHaveClass(/compact/);
    const sizes = await page.locator('header#arriba').evaluate(header => {
      const brand = header.querySelector('.brand')!.getBoundingClientRect();
      const avatar = header.querySelector('.avatar')!.getBoundingClientRect();
      return { headerHeight: header.getBoundingClientRect().height, brandHeight: brand.height, avatarHeight: avatar.height };
    });
    expect(sizes.headerHeight).toBeLessThanOrEqual(sizes.brandHeight + 28);
    expect(sizes.avatarHeight).toBeLessThan(64);
    await saveScreenshot(page, testInfo.outputPath('visual-evidence', testInfo.project.name, 'header-compact-scroll.png'));
  });

  test('Team/Squad filter is hierarchical, filters both kinds, and overview ranking follows selected scopes', async ({ page }, testInfo) => {
    await page.route('**/api/squads**', async route => {
      if (route.request().method() !== 'GET' || new URL(route.request().url()).pathname !== '/api/squads') {
        await route.continue();
        return;
      }
      const squads = [
        { id: 1, name: 'Escuadra de pruebas', teamId: 1, teamName: 'Equipo de pruebas', serverIds: [] },
        { id: 8, name: 'evolA', teamId: 4, teamName: 'natural-evolUTION', serverIds: [] },
        { id: 10, name: 'DoD', teamId: 4, teamName: 'natural-evolUTION', serverIds: [] },
      ];
      await route.fulfill({ json: { items: squads, page: 1, limit: 100, total: squads.length, pages: 1 } });
    });
    await page.goto('/stats');
    await expect(page.getByRole('heading', { name: 'evolStats' })).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Ranking' })).toBeVisible();
    await expect(page.getByRole('region', { name: 'Totales de evolStats' })).toBeVisible();
    const heading = await page.getByRole('heading', { name: 'evolStats' }).boundingBox();
    const picker = await page.locator('.scope-picker').boundingBox();
    expect(heading && picker && heading.y + heading.height).toBeLessThan(picker?.y ?? 0);
    const totals = page.getByRole('region', { name: 'Totales de evolStats' });
    const totalsGrid = page.locator('ew-all-grid').filter({ has: totals });
    await expect(totalsGrid.getByRole('navigation', { name: 'Paginación' })).toHaveCount(0);
    await expect(totals.locator('tbody tr')).toHaveCount(11);

    const overviewRanking = page.getByRole('region', { name: 'Ranking global de evolStats' });
    const rankingGrid = page.locator('ew-all-grid').filter({ has: overviewRanking });
    await expect(rankingGrid.getByRole('navigation', { name: 'Paginación' })).toBeVisible();
    const compactRowHeight = await overviewRanking.locator('tbody tr').first().evaluate(row => row.getBoundingClientRect().height);
    expect(compactRowHeight).toBeLessThan(32);
    await saveScreenshot(page, testInfo.outputPath('visual-evidence', testInfo.project.name, 'stats-overview-controls-and-tables.png'));

    const filter = page.getByRole('combobox', { name: 'Filtrar por tipo de grupo' });
    const scopes = page.locator('.scope-picker ew-group-selector mat-select').last();
    await scopes.click();
    const orderedOptions = (await page.getByRole('option').allTextContents()).map(label => label.trim().replace(/\s+/g, ' '));
    expect(orderedOptions).toEqual([
      'Equipo de pruebas', '↳ Escuadra de pruebas', 'evol Solo · Demo', 'natural-evolUTION',
      '↳ DoD', '↳ evolA', 'natural-evolUTION · Demo',
    ]);
    await page.keyboard.press('Escape');
    await filter.click();
    await page.getByRole('option', { name: 'Solo Squads' }).click();
    await scopes.click();
    const squadOptions = page.getByRole('option', { name: /^Squad,/ });
    await expect(squadOptions.first()).toBeVisible();
    const indentation = await squadOptions.first().evaluate(option => Number.parseFloat(getComputedStyle(option.querySelector('.mdc-list-item__primary-text')!).paddingInlineStart));
    expect(indentation).toBeGreaterThan(0);
    await saveScreenshot(page, testInfo.outputPath('visual-evidence', testInfo.project.name, 'stats-squad-filter-hierarchy.png'));
    await page.keyboard.press('Escape');
    await filter.click();
    await page.getByRole('option', { name: 'Solo Teams' }).click();
    await scopes.click();
    await expect(page.getByRole('option', { name: /^Team,/ }).first()).toBeVisible();
    await expect(page.getByRole('option', { name: /^Squad,/ })).toHaveCount(0);
  });

  test('grid pager is compact and Team actions reflect its Squads', async ({ page }, testInfo) => {
    await page.goto('/teams');
    const pager = page.getByRole('navigation', { name: 'Paginación' });
    await expect(pager.locator('.grid-total')).toContainText('registros');
    await expect(pager.locator('.grid-total')).not.toContainText('páginas');
    await expect(pager.getByLabel('Filas por página')).toBeVisible();
    await expect(pager.getByText('Filas', { exact: true })).toHaveCount(0);

    const teamsGrid = page.getByRole('region', { name: 'Teams' });
    await saveScreenshot(page, testInfo.outputPath('visual-evidence', testInfo.project.name, 'teams-actions-and-pager.png'));
    const teamWithSquads = teamsGrid.getByRole('row', { name: /Equipo de pruebas/ });
    await expect(teamWithSquads.getByRole('link', { name: 'Ver squads' })).toBeVisible();
    await expect(teamWithSquads.getByRole('button', { name: /No se puede eliminar.*Squads/ })).toBeDisabled();
    const actionSizes = await teamWithSquads.locator('.actions-cell .action-control').evaluateAll(buttons =>
      buttons.map(button => {
        const box = button.getBoundingClientRect();
        const icon = button.querySelector('ew-icon')?.getBoundingClientRect();
        return { width: box.width, height: box.height, iconWidth: icon?.width ?? 0, iconHeight: icon?.height ?? 0 };
      }));
    expect(actionSizes.every(size => size.width === 18 && size.height === 18 && size.iconWidth === 18 && size.iconHeight === 18),
      JSON.stringify(actionSizes)).toBe(true);
    const actions = teamWithSquads.locator('.grid-actions');
    const lastAction = actions.locator('.action-control').last();
    const actionBox = await actions.boundingBox();
    const lastActionBox = await lastAction.boundingBox();
    expect(Math.abs(((actionBox?.x ?? 0) + (actionBox?.width ?? 0))
      - ((lastActionBox?.x ?? 0) + (lastActionBox?.width ?? 0)))).toBeLessThanOrEqual(1);

    const standaloneTeam = teamsGrid.getByRole('row', { name: /evol Solo · Demo/ });
    await expect(standaloneTeam.getByRole('button', { name: 'Añadir squad' })).toBeVisible();
    await expect(standaloneTeam.getByRole('link', { name: 'Ver squads' })).toHaveCount(0);
  });

  test('Team Squad route has a breadcrumb, team title, clearable member search, and explicit create title', async ({ page }, testInfo) => {
    await page.goto('/teams');
    const teamRow = page.getByRole('row', { name: /Equipo de pruebas/ });
    await teamRow.getByRole('link', { name: 'Ver squads' }).click();
    await expect(page).toHaveURL(/\/teams\/1\/squads$/);
    await expect(page.getByRole('heading', { name: 'Squads de Equipo de pruebas' })).toBeVisible();
    await page.getByRole('navigation', { name: 'Migas de pan' }).getByRole('link', { name: 'Teams' }).click();
    await expect(page).toHaveURL(/\/teams$/);

    await page.getByRole('row', { name: /Equipo de pruebas/ }).getByRole('button', { name: 'Asignar jugadores' }).click();
    const members = page.getByRole('dialog');
    await members.getByLabel('Buscar usuarios').fill('jugador-inexistente');
    await expect(members.getByRole('button', { name: 'Limpiar búsqueda de usuarios' })).toBeVisible();
    await saveScreenshot(page, testInfo.outputPath('visual-evidence', testInfo.project.name, 'members-search-clear.png'));
    await members.getByRole('button', { name: 'Limpiar búsqueda de usuarios' }).click();
    await expect(members.getByLabel('Buscar usuarios')).toHaveValue('');
    await expect(members.getByRole('columnheader', { name: 'Nivel de poder' })).toBeVisible();
    await saveScreenshot(page, testInfo.outputPath('visual-evidence', 'members-and-invitations.png'));
    const memberPower = members.locator('.member-row .member-power').first();
    if (await memberPower.count()) {
      const powerHeader = await members.locator('.member-heading [role="columnheader"]').nth(2).boundingBox();
      const powerCell = await memberPower.boundingBox();
      expect(Math.abs((powerHeader?.x ?? 0) - (powerCell?.x ?? 0))).toBeLessThanOrEqual(1);
    }
    await members.getByRole('button', { name: 'Cerrar diálogo' }).click();

    const standaloneTeam = page.getByRole('row', { name: /evol Solo · Demo/ });
    await standaloneTeam.getByRole('button', { name: 'Añadir squad' }).click();
    await expect(page.getByRole('dialog').getByRole('heading', { name: 'Nuevo Squad' })).toBeVisible();
    await page.getByRole('dialog').getByRole('button', { name: 'Cerrar diálogo' }).click();
  });

  test('event form uses aligned shared controls and consistent compact attendance actions', async ({ page }, testInfo) => {
    await page.clock.install({ time: new Date('2026-12-10T12:00:00.000Z') });
    await applyDisplaySettings(page, 'dark', 'compact');
    await page.goto('/events');
    await page.getByRole('button', { name: 'Nuevo evento' }).click();
    const dialog = page.getByRole('dialog');
    await expect(dialog.getByRole('heading', { name: 'Nuevo evento' })).toBeVisible();
    await expect(dialog.getByRole('combobox', { name: 'Filtrar por tipo de grupo' })).toBeVisible();
    const closeButton = dialog.getByRole('button', { name: 'Cerrar diálogo' });
    const closeColor = await closeButton.evaluate(button => getComputedStyle(button).color);
    expect(closeColor).toBe('rgb(139, 231, 85)');
  await dialog.getByRole('combobox', { name: 'Team o squad' }).click();
  await page.getByRole('option', { name: /^Team,/ }).first().click();
  await expect(dialog.locator('input[type="datetime-local"]').first()).toBeVisible();
    const picker = dialog.locator('input[type="datetime-local"]').first();
    const indicator = await picker.evaluate(element => ({ height: element.getBoundingClientRect().height, colorScheme: getComputedStyle(element).colorScheme }));
    expect(indicator.height).toBeGreaterThan(24);
    await expect(dialog.getByRole('button', { name: 'Abrir calendario de inicio' })).toBeVisible();
    const formRows = await dialog.locator('.fields').evaluateAll(groups => groups.map(group => {
      const fields = [...group.querySelectorAll<HTMLElement>(':scope > mat-form-field')].map(field => {
        const box = field.getBoundingClientRect();
        return { top: box.top, height: box.height };
      });
      const rows = new Map<number, number[]>();
      for (const field of fields) rows.set(Math.round(field.top), [...(rows.get(Math.round(field.top)) ?? []), field.height]);
      return [...rows.values()].map(heights => ({ min: Math.min(...heights), max: Math.max(...heights) }));
    }));
    expect(formRows.flat().every(row => row.max - row.min <= 1), JSON.stringify(formRows)).toBe(true);
    await saveScreenshot(page, testInfo.outputPath('visual-evidence', testInfo.project.name, 'event-create-dialog.png'));
    await expect(dialog).toHaveScreenshot('event-create-dialog.png', { animations: 'disabled' });
    await dialog.getByRole('button', { name: /Cerrar|Cancelar/ }).first().click();
    await expect(dialog).toHaveCount(0);

    await page.locator('[aria-label="Próximos encuentros"] tbody tr').first().click();
    const detail = page.getByRole('dialog');
    await applyDisplaySettings(page, 'dark', 'standard');
    await expect(detail.getByRole('button', { name: 'Disponible', exact: true })).toBeVisible();
    const available = await Promise.all(['Disponible', 'No disponible'].map(async name => {
      const button = detail.getByRole('button', { name, exact: true });
      const box = await button.boundingBox();
      const fontSize = await button.evaluate(element => Number.parseFloat(getComputedStyle(element).fontSize));
      return { name, height: box?.height ?? 0, fontSize };
    }));
    expect(available[0].height).toBeLessThan(40);
    expect(available[1].height).toBeLessThan(40);
    expect(available[0].fontSize).toBe(available[1].fontSize);
    expect(available[0].fontSize).toBe(16);
    await saveScreenshot(page, testInfo.outputPath('visual-evidence', testInfo.project.name, 'event-detail-attendance.png'));
    await expect(detail).toHaveScreenshot('event-detail-attendance.png', { animations: 'disabled' });
  });

  test('all authenticated screens stay inside responsive viewports in every theme and density', async ({ page }, testInfo) => {
    const results: unknown[] = [];
    for (const screen of authenticatedScreens) {
      for (const theme of themes) {
        for (const density of densities) {
          await page.setViewportSize(viewports[0]);
          await page.goto(screen.path);
          await page.waitForLoadState('networkidle');
          await expect(page.getByRole('heading', { name: screen.heading }).first()).toBeVisible();
          if (screen.name === 'stats') await expect(page.getByRole('heading', { name: 'Ranking' })).toBeVisible();
          await applyDisplaySettings(page, theme, density);
          const metric = await measureViewport(page);
          expect(metric.documentWidth, `${screen.name}/${theme}/${density}: horizontal overflow`).toBeLessThanOrEqual(1281);
          expect(metric.controls.every(control => control.width > 0 && control.height > 0 && control.right <= 1281),
            `${screen.name}: malformed or off-screen control: ${JSON.stringify(metric.controls.filter(control => control.width <= 0 || control.height <= 0 || control.right > 1281))}`).toBe(true);
          results.push({ screen: screen.name, theme, density, metric });
          const screenshotName = `${screen.name}-${theme}-${density}.png`;
          const path = testInfo.outputPath('visual-evidence', testInfo.project.name, screenshotName);
          await mkdir(dirname(path), { recursive: true });
          await page.screenshot({ path, fullPage: true, animations: 'disabled' });
          await expect(page).toHaveScreenshot(screenshotName, { fullPage: true, animations: 'disabled' });
        }
      }
      for (const viewport of viewports.slice(1)) {
        await page.setViewportSize(viewport);
        await page.goto(screen.path);
        await page.waitForLoadState('networkidle');
        await expect(page.getByRole('heading', { name: screen.heading }).first()).toBeVisible();
        for (const theme of themes) for (const density of densities) {
          await applyDisplaySettings(page, theme, density);
          const metric = await measureViewport(page);
          expect(metric.documentWidth, `${screen.name}/${theme}/${density}/${viewport.width}px overflow`).toBeLessThanOrEqual(viewport.width + 1);
          expect(metric.controls.every(control => control.width > 0 && control.height > 0 && control.right <= viewport.width + 1),
            `${screen.name}: off-screen control at ${viewport.width}px: ${JSON.stringify(metric.controls.filter(control => control.width <= 0 || control.height <= 0 || control.right > viewport.width + 1))}`).toBe(true);
          results.push({ screen: screen.name, theme, density, viewport, metric });
          const imagePath = testInfo.outputPath('visual-evidence', testInfo.project.name,
            `${screen.name}-${theme}-${density}-${viewport.width}.png`);
          await saveScreenshot(page, imagePath);
        }
      }
    }
    const reportPath = testInfo.outputPath('authenticated-layout-measurements.json');
    await mkdir(dirname(reportPath), { recursive: true });
    await import('node:fs/promises').then(fs => fs.writeFile(reportPath, JSON.stringify(results, null, 2)));
    await testInfo.attach('authenticated-layout-measurements', { path: reportPath, contentType: 'application/json' });
  });
});

async function saveScreenshot(page: import('@playwright/test').Page, path: string, fullPage = true): Promise<void> {
  await mkdir(dirname(path), { recursive: true });
  await page.screenshot({ path, fullPage, animations: 'disabled' });
}

const testUser = { id: 'e2e-user', username: 'e2e-session', displayName: 'E2E session', globalRole: 'member', settings: { theme: 'dark', density: 'standard' } };

function fakeJwt(seconds: number): string {
  const payload = Buffer.from(JSON.stringify({ exp: Math.floor(Date.now() / 1000) + seconds })).toString('base64url');
  return `e2e.${payload}.signature`;
}

async function mockSessionApi(page: import('@playwright/test').Page, options: {
  expirySeconds: number;
  refresh: (route: import('@playwright/test').Route) => Promise<void>;
}): Promise<void> {
  await page.route('**/api/**', async route => {
    const request = route.request();
    const path = new URL(request.url()).pathname;
    if (path === '/api/auth/login') {
      const body = request.postDataJSON() as { remember?: boolean };
      await route.fulfill({ json: { accessToken: fakeJwt(options.expirySeconds),
        ...(body.remember ? { refreshToken: 'test-refresh' } : {}), expiresIn: options.expirySeconds, user: testUser } });
      return;
    }
    if (path === '/api/auth/refresh') {
      await options.refresh(route);
      return;
    }
    if (path === '/api/events') {
      await route.fulfill({ json: { items: [], page: 1, limit: 10, total: 0, pages: 0 } });
      return;
    }
    if (path === '/api/appearance/logo') {
      await route.fulfill({ json: { url: '/assets/branding/logo_portada.png' } });
      return;
    }
    if (path === '/api/announcements') {
      await route.fulfill({ json: { items: [], page: 1, limit: 10, total: 0, pages: 0 } });
      return;
    }
    await route.fulfill({ json: [] });
  });
}
