import { test, expect } from '@playwright/test';
import { FacturaFormPage } from '../pages/FacturaFormPage';
import { FacturaDetailPage } from '../pages/FacturaDetailPage';
import { authState, loadSeed, uniqueTag } from '../helpers/seed';

const seed = loadSeed();

test.describe('Salidas múltiples, almacenaje, pagos y estados', () => {
  test.use({ storageState: authState('admin') });

  test('SAL-001 @smoke Múltiples salidas con los 8 conceptos, edición y eliminación parcial', async ({ page }) => {
    const form = new FacturaFormPage(page);
    const detail = new FacturaDetailPage(page);
    const nro = uniqueTag('SAL-M');

    await form.gotoCreate();
    await form.selectCliente(seed.clientes.a.nombre);
    await page.locator('input[name="nro_ingreso"]').fill(nro);
    await form.setIngresoCost('balanza', 10);

    // Salida 1: 10+20+5+50+10+15+20+30 = 160
    await form.addSalida('S-001', {
      balanza: 10,
      zofra: 20,
      formato: 5,
      carga: 50,
      hora_extra: 10,
      tramite: 15,
      rampa: 20,
      montacarga: 30,
    });

    // Salida 2: 25+15 = 40
    await form.addSalida('S-002', {
      balanza: 25,
      rampa: 15,
    });

    await expect(page.getByTestId('invoice-total-summary')).toContainText('210.00');
    await expect(page.getByTestId('invoice-status')).toHaveText('ADEUDADO');

    await form.submit();
    await expect(page).toHaveURL(/\/facturas\/\d+$/);
    const id = detail.currentId();
    expect(await detail.statValue('Importe total')).toContain('210.00');
    await expect(page.getByText('Salida S-001')).toBeVisible();
    await expect(page.getByText('Salida S-002')).toBeVisible();

    // Editar: eliminar Salida S-002, conservar Salida S-001
    await form.gotoEdit(id);
    await page.getByRole('button', { name: 'Salida S-002' }).click();
    page.once('dialog', d => d.accept());
    await page.getByRole('button', { name: /Eliminar salida/ }).click();
    await expect(page.getByTestId('invoice-total-summary')).toContainText('170.00');
    await form.submit();
    await expect(page).toHaveURL(new RegExp(`/facturas/${id}$`));
    expect(await detail.statValue('Importe total')).toContain('170.00');
    await expect(page.getByText('Salida S-001')).toBeVisible();
    await expect(page.getByText('Salida S-002')).toHaveCount(0);
  });

  test('SAL-002 Visualización de factura histórica legacy sin filas en tb_facturas_salida', async ({ page }) => {
    const detail = new FacturaDetailPage(page);
    await detail.goto(seed.facturas.legacy);
    await expect(page.getByText('No se registraron salidas múltiples')).toBeVisible();
    await expect(page.getByText('registro anterior').first()).toBeVisible();
  });

  test('ALM-001 Períodos tradicionales vs inicio compartido y cálculo en USD', async ({ page }) => {
    const form = new FacturaFormPage(page);
    const detail = new FacturaDetailPage(page);
    const nro = uniqueTag('ALM-USD');

    await form.gotoCreate();
    await form.selectCliente(seed.clientes.b.nombre);
    await page.locator('input[name="nro_ingreso"]').fill(nro);

    // 2026-01-01 a 2026-03-05 -> modo tradicional = 3 períodos (30, 30, 4 días)
    await form.generateAlmacenaje('2026-01-01', '2026-03-05', 'USD', 3.5, false);
    await expect(page.locator('.period')).toHaveCount(3);

    // Rellenar monto 100 USD en los dos primeros y excluir el tercero
    const periodInputs = page.locator('.period input[type="number"]');
    await periodInputs.nth(0).fill('100');
    await periodInputs.nth(1).fill('100');
    await periodInputs.nth(2).fill('50');
    await page.locator('.period').nth(2).getByLabel('Incluir').uncheck();

    // 200 USD * 3.5 = 700.00 PEN
    await expect(page.getByTestId('invoice-total-summary')).toContainText('700.00');
    await form.submit();
    await expect(page).toHaveURL(/\/facturas\/\d+$/);
    expect(await detail.statValue('Importe total')).toContain('700.00');
    await expect(page.getByText('US$ 100.00').first()).toBeVisible();
  });

  test('ALM-002 Modo inicio compartido y validación de fechas invertidas', async ({ page }) => {
    const form = new FacturaFormPage(page);
    await form.gotoCreate();

    // Fecha invertida muestra error
    await form.generateAlmacenaje('2026-05-10', '2026-05-01', 'PEN');
    await expect(page.locator('.validation[role="alert"]')).toContainText('rango de fechas válido');

    // Inicio compartido: 2026-01-01 a 2026-02-01 (32 días)
    await form.generateAlmacenaje('2026-01-01', '2026-02-01', 'PEN', undefined, true);
    await expect(page.locator('.period')).toHaveCount(2);
    // El segundo período empieza el mismo día que termina el primero (30/01/2026)
    await expect(page.locator('.period').nth(1)).toContainText('30/01/2026');
  });

  test('PAG-001 Pagos en PEN y USD recalculan saldo y transición de estado', async ({ page }) => {
    const form = new FacturaFormPage(page);
    const detail = new FacturaDetailPage(page);
    const nro = uniqueTag('PAG-EST');

    // Total = 500 (200 ingreso + 300 salida)
    await form.gotoCreate();
    await form.selectCliente(seed.clientes.c.nombre);
    await page.locator('input[name="nro_ingreso"]').fill(nro);
    await form.setIngresoCost('descarga', 200);
    await form.addSalida('SAL-P1', { carga: 300 });
    await expect(page.getByTestId('invoice-status')).toHaveText('ADEUDADO');

    // Pago parcial: 50 USD * 3.80 = 190.00 PEN -> saldo 310.00 ADEUDADO
    await form.addPago(50, 'USD', 3.8, 'Adelanto USD');
    await expect(page.getByTestId('invoice-total-summary')).toContainText('500.00');
    await expect(page.getByTestId('invoice-status')).toHaveText('ADEUDADO');
    await form.submit();
    const id = detail.currentId();
    expect(await detail.statValue('Saldo pendiente')).toContain('310.00');
    await expect(page.locator('.stat').filter({ hasText: 'Estado' })).toContainText('ADEUDADO');

    // Completar pago: 310 PEN -> saldo 0.00 CANCELADO
    await form.gotoEdit(id);
    await form.addPago(310, 'PEN', 1, 'Cancelación saldo');
    await expect(page.getByTestId('invoice-status')).toHaveText('CANCELADO');
    await form.submit();
    expect(await detail.statValue('Saldo pendiente')).toContain('0.00');
    await expect(page.locator('.stat').filter({ hasText: 'Estado' })).toContainText('CANCELADO');
  });

  test('EST-001 Override manual de estado se conserva al editar', async ({ page }) => {
    const form = new FacturaFormPage(page);
    const detail = new FacturaDetailPage(page);
    const nro = uniqueTag('EST-MAN');

    await form.gotoCreate();
    await form.selectCliente(seed.clientes.a.nombre);
    await page.locator('input[name="nro_ingreso"]').fill(nro);
    await form.setIngresoCost('balanza', 100);
    await page.locator('#estado_factura').selectOption('PAGADO');
    await form.submit();
    const id = detail.currentId();
    await expect(page.locator('.stat').filter({ hasText: 'Estado' })).toContainText('PAGADO');
    await expect(page.locator('.stat').filter({ hasText: 'Estado' })).toContainText('Manual');

    // Retorno a modo automático -> debe volver a PENDIENTE (sin salidas, sin pagos)
    await form.gotoEdit(id);
    await page.locator('#estado_factura').selectOption('');
    await form.submit();
    await expect(page.locator('.stat').filter({ hasText: 'Estado' })).toContainText('PENDIENTE');
    await expect(page.locator('.stat').filter({ hasText: 'Estado' })).toContainText('Automático');
  });
});
