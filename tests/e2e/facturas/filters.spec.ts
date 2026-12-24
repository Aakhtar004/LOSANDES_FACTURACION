import { test, expect } from '@playwright/test';
import { FacturasPage } from '../pages/FacturasPage';
import { authState, loadSeed } from '../helpers/seed';

const seed = loadSeed();

test.describe('Buscador y filtros dinámicos de facturas', () => {
  test.use({ storageState: authState('admin') });

  test('FLT-001 @smoke Búsqueda general (todos) por ingreso, RUC y caracteres especiales', async ({ page }) => {
    const list = new FacturasPage(page);
    await list.goto();

    await page.locator('#search_term').fill('E2E-ING-001');
    await list.submitFilter();
    await expect(page.locator('table.data-table tbody')).toContainText('E2E-ING-001');
    await expect(page.locator('table.data-table tbody')).not.toContainText('E2E-ING-002');

    // Por RUC
    await page.locator('#search_term').fill(seed.clientes.c.ruc);
    await list.submitFilter();
    await expect(page.locator('table.data-table tbody')).toContainText('E2E-ING-004');
    await expect(page.locator('table.data-table tbody')).not.toContainText('E2E-ING-001');

    // Caracteres especiales (no debe romper ni coincidir todo)
    await page.locator('#search_term').fill('%_');
    await list.submitFilter();
    await expect(page.locator('table.data-table tbody')).toContainText('No se encontraron facturas');
  });

  test('FLT-002 Filtro dinámico por cliente usando combobox y persistencia en URL', async ({ page }) => {
    const list = new FacturasPage(page);
    await list.goto();

    await list.selectClienteInFilter('FRONTERA', seed.clientes.c.nombre);
    await list.submitFilter();
    await expect(page).toHaveURL(new RegExp(`sort_by=cliente.*search_term=${seed.clientes.c.id}`));
    await expect(page.locator('table.data-table tbody')).toContainText('E2E-ING-004');
    await expect(page.locator('table.data-table tbody')).not.toContainText('E2E-ING-001');
    await expect(page.locator('#cliente_search')).toHaveValue(seed.clientes.c.nombre);
  });

  test('FLT-003 Filtro por nro_ingreso y mic_referencia (búsqueda parcial)', async ({ page }) => {
    const list = new FacturasPage(page);
    await list.goto();

    await list.selectSortBy('nro_ingreso');
    await page.locator('#search_term').fill('ING-002');
    await list.submitFilter();
    await expect(page.locator('table.data-table tbody')).toContainText('E2E-ING-002');
    await expect(page.locator('table.data-table tbody')).not.toContainText('E2E-ING-003');

    await list.selectSortBy('mic_referencia');
    await page.locator('#search_term').fill('MIC-003');
    await list.submitFilter();
    await expect(page.locator('table.data-table tbody')).toContainText('E2E-ING-003');
    await expect(page.locator('table.data-table tbody')).not.toContainText('E2E-ING-002');
  });

  test('FLT-004 Filtro por estado_factura', async ({ page }) => {
    const list = new FacturasPage(page);
    await list.goto();

    await list.selectSortBy('estado_factura');
    await page.locator('#estado_factura_filter').selectOption('ADEUDADO');
    await list.submitFilter();
    await expect(page.locator('table.data-table tbody')).toContainText('E2E-ING-003');
    await expect(page.locator('table.data-table tbody')).not.toContainText('E2E-ING-001');
  });

  test('FLT-005 Filtro por rango de fechas y rechazo de rango invertido', async ({ page }) => {
    const list = new FacturasPage(page);
    await list.goto();

    await list.selectSortBy('fecha_emision');
    await expect(page.locator('#fecha_desde')).toBeVisible();
    await expect(page.locator('#fecha_hasta')).toBeVisible();

    // Rango invertido vía URL para probar validación backend sin límite HTML min
    await list.goto({ sort_by: 'fecha_emision', fecha_desde: '2026-12-20', fecha_hasta: '2026-12-01' });
    await expect(page.locator('.validation[role="alert"]')).toContainText('Hasta');
  });

  test('FLT-006 Opción updated_at oculta campos de búsqueda y botón Limpiar resetea', async ({ page }) => {
    const list = new FacturasPage(page);
    await list.goto();

    await list.selectSortBy('updated_at');
    await expect(page.locator('#search_term')).toBeHidden();
    await expect(page.locator('#cliente_search')).toBeHidden();
    await expect(page.locator('#fecha_desde')).toBeHidden();
    await expect(page.locator('#estado_factura_filter')).toBeHidden();

    await list.selectSortBy('nro_ingreso');
    await page.locator('#search_term').fill('E2E-ING-001');
    await list.submitFilter();
    await page.locator('form.filterbar').getByRole('link', { name: 'Limpiar' }).click();
    await expect(page).toHaveURL(/\/facturas$/);
  });

  test('FLT-007 Cambio rápido de tipo de filtro no deja bloques visibles simultáneamente', async ({ page }) => {
    const list = new FacturasPage(page);
    await list.goto();
    await list.selectSortBy('cliente');
    await expect(page.locator('#cliente_search')).toBeVisible();
    await expect(page.locator('#search_term')).toBeHidden();

    await list.selectSortBy('fecha_emision');
    await expect(page.locator('#fecha_desde')).toBeVisible();
    await expect(page.locator('#cliente_search')).toBeHidden();
    await expect(page.locator('#search_term')).toBeHidden();
  });

  test('FLT-008 Aislamiento por propietario en listado y filtros', async ({ page }) => {
    const list = new FacturasPage(page);
    await list.goto({ sort_by: 'todos', search_term: 'E2E-OP2-001' });
    await expect(page.locator('table.data-table tbody')).toContainText('No se encontraron facturas');
  });
});
