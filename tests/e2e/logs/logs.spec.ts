import { test, expect } from '@playwright/test';
import { LogsPage } from '../pages/LogsPage';
import { authState } from '../helpers/seed';

test.describe('Logs del sistema', () => {
  test('LOG-001 @smoke Administrador consulta y filtra logs sin exponer credenciales', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: authState('admin') });
    const page = await ctx.newPage();
    const logs = new LogsPage(page);
    await logs.goto();

    await expect(logs.rows().first()).toBeVisible();
    const bodyText = await page.locator('table.data-table').innerText();
    expect(bodyText).not.toContain('E2ePassword123!');
    expect(bodyText).not.toContain('$2y$');

    await logs.goto('Creación');
    await expect(logs.rows().first()).toContainText('Creación');
    await ctx.close();
  });

  test('LOG-002 Operador sin ROL_ADMIN recibe 403 en /logs', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: authState('operador1') });
    const page = await ctx.newPage();
    const res = await page.goto('/logs');
    expect(res?.status()).toBe(403);
    await ctx.close();
  });
});
