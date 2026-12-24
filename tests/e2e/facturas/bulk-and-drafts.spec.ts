import { test, expect } from '@playwright/test';
import { FacturasPage } from '../pages/FacturasPage';
import { FacturaFormPage } from '../pages/FacturaFormPage';
import { authState, loadSeed, uniqueTag } from '../helpers/seed';

const seed = loadSeed();

test.describe('Acciones masivas y borradores locales', () => {
  test.use({ storageState: authState('admin') });

  test('BLK-001 Selección masiva, deshabilitación sin selección y cambio de estado en lote', async ({ page }) => {
    const list = new FacturasPage(page);
    const form = new FacturaFormPage(page);

    // Crear 2 facturas sintéticas para no alterar las base
    const nro1 = uniqueTag('BLK-1');
    const nro2 = uniqueTag('BLK-2');
    for (const nro of [nro1, nro2]) {
      await form.gotoCreate();
      await form.selectCliente(seed.clientes.a.nombre);
      await page.locator('input[name="nro_ingreso"]').fill(nro);
      await form.setIngresoCost('balanza', 25);
      await form.submit();
      await expect(page).toHaveURL(/\/facturas\/\d+$/);
    }

    await list.goto({ sort_by: 'nro_ingreso', search_term: 'BLK-' });
    await list.startSelection('status');
    await expect(page.getByRole('button', { name: 'Aplicar estado' })).toBeDisabled();

    await list.row(nro1).locator('input[type="checkbox"]').check();
    await list.row(nro2).locator('input[type="checkbox"]').check();
    await expect(page.locator('.bulk-strip')).toContainText('2 seleccionada(s)');

    await page.locator('.bulk-strip select').selectOption('CANCELADO');
    page.once('dialog', d => d.accept());
    await page.getByRole('button', { name: 'Aplicar estado' }).click();
    await expect(list.row(nro1)).toContainText('CANCELADO');
    await expect(list.row(nro2)).toContainText('CANCELADO');

    // Cancelar selección limpia modo
    await list.startSelection('pdf');
    await page.locator('.bulk-strip').getByRole('button', { name: 'Cancelar' }).click();
    await expect(page.locator('.bulk-strip')).toBeHidden();
  });

  test('DRF-001 Borrador local se guarda, se ofrece al recargar, se recupera y se descarta', async ({ page }) => {
    const form = new FacturaFormPage(page);
    const nro = uniqueTag('DRF');

    await form.gotoCreate();
    await page.evaluate(() => localStorage.clear());
    await page.reload();

    await page.locator('input[name="nro_ingreso"]').fill(nro);
    await form.setIngresoCost('balanza', 77.5);
    await expect(page.getByText('Borrador guardado en este navegador.')).toBeVisible();

    await page.reload();
    await expect(page.getByText('Hay un borrador local de esta factura.')).toBeVisible();
    await page.getByRole('button', { name: 'Recuperar' }).click();
    await expect(page.locator('input[name="nro_ingreso"]')).toHaveValue(nro);
    await expect(page.getByTestId('invoice-cost-balanza')).toHaveValue('77.5');

    // Descartar borrador
    await page.reload();
    await page.getByRole('button', { name: 'Descartar' }).click();
    await expect(page.getByText('Borrador descartado.')).toBeVisible();
  });

  test('DRF-002 Borrador se elimina automáticamente tras guardar correctamente', async ({ page }) => {
    const form = new FacturaFormPage(page);
    const nro = uniqueTag('DRF-CLR');

    await form.gotoCreate();
    await form.selectCliente(seed.clientes.a.nombre);
    await page.locator('input[name="nro_ingreso"]').fill(nro);
    await form.setIngresoCost('balanza', 55);
    await expect(page.getByText('Borrador guardado en este navegador.')).toBeVisible();

    await form.submit();
    await expect(page).toHaveURL(/\/facturas\/\d+$/);

    await form.gotoCreate();
    await expect(page.getByText('Hay un borrador local de esta factura.')).toBeHidden();
  });
});
