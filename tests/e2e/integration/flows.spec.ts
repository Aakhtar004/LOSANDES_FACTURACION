import { test, expect } from '@playwright/test';
import { ClientesPage } from '../pages/ClientesPage';
import { FacturaFormPage } from '../pages/FacturaFormPage';
import { FacturaDetailPage } from '../pages/FacturaDetailPage';
import { AuditoriaPage } from '../pages/AuditoriaPage';
import { authState, loadSeed, uniqueRuc, uniqueTag } from '../helpers/seed';
import { inspectPdfBuffer } from '../helpers/pdf';

const seed = loadSeed();

test.describe('Flujos integrales de extremo a extremo', () => {
  test('INT-001 @smoke Flujo A: Cliente -> Factura completa -> PDF -> Auditoría', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: authState('admin') });
    const page = await ctx.newPage();
    const clientes = new ClientesPage(page);
    const form = new FacturaFormPage(page);
    const detail = new FacturaDetailPage(page);
    const aud = new AuditoriaPage(page);

    const ruc = uniqueRuc();
    const empresa = uniqueTag('FLOW-A SAC');
    const nro = uniqueTag('FLOW-ING');

    await clientes.gotoCreate();
    await clientes.fillAndSubmit(ruc, empresa);
    await expect(page).toHaveURL(/\/clientes$/);

    await form.gotoCreate();
    await form.selectCliente(ruc, empresa);
    await page.locator('input[name="nro_ingreso"]').fill(nro);
    await form.setIngresoCost('balanza', 30);
    await form.setIngresoCost('rampa', 20);
    await form.addSalida('SAL-FA-1', { balanza: 15, montacarga: 35 });
    await form.generateAlmacenaje('2026-10-01', '2026-10-15', 'PEN');
    await page.locator('.period input[type="number"]').first().fill('100');
    await form.addPago(80, 'PEN', 1, 'Pago inicial flujo A');

    // Total = 50 + 50 + 100 = 200; Pagado = 80; Saldo = 120; ADEUDADO
    await expect(page.getByTestId('invoice-total-summary')).toContainText('200.00');
    await expect(page.getByTestId('invoice-status')).toHaveText('ADEUDADO');
    await form.submit();
    const id = detail.currentId();

    await page.reload();
    expect(await detail.statValue('Importe total')).toContain('200.00');
    expect(await detail.statValue('Saldo pendiente')).toContain('120.00');

    const pdfRes = await page.request.get(`/facturas/${id}/pdf`);
    expect(pdfRes.status()).toBe(200);
    const info = inspectPdfBuffer(await pdfRes.body());
    expect(info.compactText).toContain(nro.replace(/\s+/g, ''));

    await aud.goto({ id_factura: String(id) });
    await expect(aud.events().first()).toContainText('Creación');
    await ctx.close();
  });

  test('INT-002 Flujo F: Concurrencia optimista (_version) entre dos contextos rechaza versión obsoleta', async ({ browser }) => {
    const ctx1 = await browser.newContext({ storageState: authState('admin') });
    const ctx2 = await browser.newContext({ storageState: authState('admin') });
    const page1 = await ctx1.newPage();
    const page2 = await ctx2.newPage();

    const form1 = new FacturaFormPage(page1);
    const form2 = new FacturaFormPage(page2);
    const detail1 = new FacturaDetailPage(page1);
    const nro = uniqueTag('CONC');

    await form1.gotoCreate();
    await form1.selectCliente(seed.clientes.a.nombre);
    await page1.locator('input[name="nro_ingreso"]').fill(nro);
    await form1.setIngresoCost('balanza', 10);
    await form1.submit();
    const id = detail1.currentId();

    // Ambos abren la misma versión
    await form1.gotoEdit(id);
    await form2.gotoEdit(id);

    // Contexto 1 guarda primero
    await page1.locator('#nota').fill('Edicion ganadora CTX1');
    await page1.waitForTimeout(1100); // asegurar cambio de segundo en timestamp MySQL
    await form1.submit();
    await expect(page1).toHaveURL(new RegExp(`/facturas/${id}$`));

    // Contexto 2 intenta sobrescribir con versión vieja
    await page2.locator('#nota').fill('Edicion obsoleta CTX2');
    await form2.submit();
    await expect(page2.locator('.validation[role="alert"]').first()).toContainText('modificada por otro proceso');

    // Confirmar que se preservó el cambio de CTX1
    await page1.reload();
    await expect(page1.getByText('Edicion ganadora CTX1')).toBeVisible();
    await expect(page1.getByText('Edicion obsoleta CTX2')).toHaveCount(0);

    await ctx1.close();
    await ctx2.close();
  });
});
