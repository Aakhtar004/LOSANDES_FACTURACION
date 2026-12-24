import { test, expect } from '@playwright/test';
import { DashboardPage } from '../pages/DashboardPage';
import { authState } from '../helpers/seed';

test.describe('Panel de control', () => {
  test('DASH-001 @smoke Indicadores, hero corporativo y accesos rápidos visibles para admin', async ({ browser }) => {
    const context = await browser.newContext({ storageState: authState('admin') });
    const page = await context.newPage();
    const dashboard = new DashboardPage(page);
    await dashboard.goto();

    await expect(page.locator('.corporate-hero')).toBeVisible();
    const cantidad = Number(await dashboard.statValue('Facturas registradas'));
    expect(cantidad).toBeGreaterThanOrEqual(5);
    await expect(page.locator('.stat').filter({ hasText: 'Monto facturado' }).locator('strong')).toContainText('S/');
    await expect(page.locator('.stat').filter({ hasText: 'Saldo por cobrar' }).locator('strong')).toContainText('S/');
    const clientesActivos = Number(await dashboard.statValue('Clientes activos'));
    expect(clientesActivos).toBeGreaterThanOrEqual(3);
    await expect(page.locator('.chartcol')).toHaveCount(5);
    await expect(page.getByRole('link', { name: 'Ver auditoría' })).toBeVisible();
    await context.close();
  });

  test('DASH-002 Operador no ve datos de facturas de otros usuarios ni enlaces admin', async ({ browser }) => {
    const context = await browser.newContext({ storageState: authState('operador1') });
    const page = await context.newPage();
    const dashboard = new DashboardPage(page);
    await dashboard.goto();

    await expect(page.getByText('E2E-OP1-001')).toBeVisible();
    await expect(page.getByText('E2E-OP2-001')).toHaveCount(0);
    await expect(page.getByText('E2E-ING-001')).toHaveCount(0);
    await expect(page.getByRole('link', { name: 'Ver auditoría' })).toHaveCount(0);
    await context.close();
  });

  test('DASH-003 Buscador superior redirige a facturas con sort_by=todos', async ({ browser }) => {
    const context = await browser.newContext({ storageState: authState('admin') });
    const page = await context.newPage();
    await page.goto('/dashboard');
    await page.locator('.searchtop input[name="search_term"]').fill('E2E-ING-003');
    await page.locator('.searchtop input[name="search_term"]').press('Enter');
    await expect(page).toHaveURL(/\/facturas\?.*sort_by=todos.*search_term=E2E-ING-003/);
    await expect(page.locator('table.data-table tbody')).toContainText('E2E-ING-003');
    await context.close();
  });
});
