import { test, expect } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import { resolve } from 'node:path';
import { authState, loadSeed } from '../helpers/seed';

const seed = loadSeed();
const out = resolve(import.meta.dirname, '../../../docs/evidencias-playwright/responsive');

test.describe('Responsive, modo oscuro, consola y red', () => {
  test.beforeAll(() => {
    mkdirSync(out, { recursive: true });
  });

  for (const vp of [
    { name: 'desktop', width: 1440, height: 900 },
    { name: 'tablet', width: 820, height: 1180 },
    { name: 'mobile', width: 390, height: 844 },
  ]) {
    test(`RSP-${vp.name} Sin errores JS, red fallida ni desborde horizontal en pantallas clave`, async ({ browser }) => {
      const ctx = await browser.newContext({
        storageState: authState('admin'),
        viewport: { width: vp.width, height: vp.height },
      });
      const page = await ctx.newPage();
      const consoleErrors: string[] = [];
      const failedRequests: string[] = [];
      page.on('console', m => {
        if (m.type() === 'error') consoleErrors.push(m.text());
      });
      page.on('requestfailed', r => failedRequests.push(`${r.method()} ${r.url()}`));

      for (const route of ['/dashboard', '/facturas', '/facturas/create', `/facturas/${seed.facturas.adeudado}`, '/clientes', '/auditoria']) {
        await page.goto(route, { waitUntil: 'networkidle' });
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
        expect(overflow, `Overflow horizontal en ${route} (${vp.name})`).toBeLessThanOrEqual(2);
      }

      // Captura facturas y combobox móvil
      await page.goto('/facturas', { waitUntil: 'networkidle' });
      await page.screenshot({ path: resolve(out, `${vp.name}-facturas.png`), fullPage: true });

      await page.goto('/facturas/create', { waitUntil: 'networkidle' });
      await page.locator('#id_cliente_search').click();
      await expect(page.locator('#form-cliente-listbox')).toBeVisible();
      await page.screenshot({ path: resolve(out, `${vp.name}-factura-create-combobox.png`) });

      if (vp.name === 'mobile') {
        await page.goto('/dashboard', { waitUntil: 'networkidle' });
        await page.locator('.mobile-menu').click();
        await expect(page.locator('.sidebar')).toHaveClass(/open/);
        await page.locator('.mobile-scrim').click({ position: { x: 370, y: 300 } });
      }

      if (vp.name === 'desktop') {
        await page.goto('/dashboard', { waitUntil: 'networkidle' });
        await page.getByLabel('Cambiar tema').click();
        await expect(page.locator('body')).toHaveClass(/dark/);
        await page.screenshot({ path: resolve(out, 'desktop-dashboard-dark.png') });
        await page.getByLabel('Cambiar tema').click();
      }

      expect(consoleErrors, JSON.stringify(consoleErrors)).toHaveLength(0);
      expect(failedRequests, JSON.stringify(failedRequests)).toHaveLength(0);
      await ctx.close();
    });
  }
});
