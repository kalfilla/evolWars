import { expect, test as base, type Page, type TestInfo } from '@playwright/test';

interface BrowserDiagnostics {
  consoleErrors: string[];
  pageErrors: string[];
  failedRequests: string[];
  httpFailures: string[];
  serverErrors: string[];
}

async function attachDiagnostics(page: Page, testInfo: TestInfo, diagnostics: BrowserDiagnostics): Promise<void> {
  const file = testInfo.outputPath('browser-diagnostics.json');
  await import('node:fs/promises').then(fs => fs.writeFile(file, JSON.stringify(diagnostics, null, 2)));
  await testInfo.attach('browser-diagnostics', { path: file, contentType: 'application/json' });
  expect(diagnostics.pageErrors, 'uncaught browser errors').toEqual([]);
  const unexpectedConsoleErrors = diagnostics.consoleErrors.filter(error =>
    !(error.includes('401') && diagnostics.httpFailures.some(failure => failure.includes('401 /api/auth/refresh'))));
  expect(unexpectedConsoleErrors, 'browser console errors (excluding the tested refresh-expiry response)').toEqual([]);
  expect(diagnostics.failedRequests, 'failed first-party requests').toEqual([]);
  expect(diagnostics.httpFailures.filter(failure => !failure.includes('401 /api/auth/refresh')), 'unexpected first-party HTTP errors').toEqual([]);
  expect(diagnostics.serverErrors, 'first-party server errors').toEqual([]);
}

export const test = base.extend<{ browserDiagnostics: BrowserDiagnostics }>({
  browserDiagnostics: [async ({ page }, use, testInfo) => {
    const diagnostics: BrowserDiagnostics = { consoleErrors: [], pageErrors: [], failedRequests: [], httpFailures: [], serverErrors: [] };
    const sameOrigin = (url: string) => {
      try { return new URL(url).origin === new URL(testInfo.project.use.baseURL as string).origin; }
      catch { return false; }
    };
    page.on('console', message => { if (message.type() === 'error') diagnostics.consoleErrors.push(message.text()); });
    page.on('pageerror', error => diagnostics.pageErrors.push(error.message));
    page.on('requestfailed', request => { if (sameOrigin(request.url())) diagnostics.failedRequests.push(`${request.method()} ${request.url()}: ${request.failure()?.errorText ?? 'failed'}`); });
    page.on('response', response => {
      if (response.status() >= 400 && sameOrigin(response.url())) diagnostics.httpFailures.push(`${response.status()} ${new URL(response.url()).pathname}`);
      if (response.status() >= 500 && sameOrigin(response.url())) diagnostics.serverErrors.push(`${response.status()} ${response.url()}`);
    });
    await use(diagnostics);
    await attachDiagnostics(page, testInfo, diagnostics);
  }, { auto: true }],
});

export { expect } from '@playwright/test';
