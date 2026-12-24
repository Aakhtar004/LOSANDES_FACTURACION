import { test, expect } from '@playwright/test';
import { AuditoriaPage } from '../pages/AuditoriaPage';
import { FacturaFormPage } from '../pages/FacturaFormPage';
import { FacturaDetailPage } from '../pages/FacturaDetailPage';
import { authState, loadSeed, uniqueTag } from '../helpers/seed';

const seed = loadSeed();

test.describe('Auditoría de costos V05', () => {
  test('AUD-001 @smoke Administrador consulta eventos de auditoría, filtra y abre detalles', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: authState('admin') });
    const page = await ctx.newPage();
    const aud = new AuditoriaPage(page);
    await aud.goto();

    await expect(aud.events().first()).toBeVisible();
    await aud.filterBy({ tipo: 'Creación' });
    await expect(aud.events().first()).toContainText('Creación');

    const firstDetail = page.getByTestId('audit-detail').first();
    await expect(firstDetail).toBeVisible();
    await firstDetail.locator('summary').click();
    await expect(firstDetail).toHaveAttribute('open', '');
    await ctx.close();
  });

  test('AUD-002 Operador sin ROL_ADMIN recibe 403 en /auditoria', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: authState('operador1') });
    const page = await ctx.newPage();
    const res = await page.goto('/auditoria');
    expect(res?.status()).toBe(403);
    await ctx.close();
  });

  test('AUD-003 Selector desplegable filtrable de auditoría encuentra factura por ingreso', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: authState('admin') });
    const page = await ctx.newPage();
    const aud = new AuditoriaPage(page);
    await aud.goto();
    await page.waitForLoadState('networkidle');

    const toggle = page.locator('#auditComboToggle');
    await toggle.scrollIntoViewIfNeeded();
    await toggle.click();
    await page.getByLabel('Buscar factura, ingreso o cliente').fill('E2E-ING-003');
    const option = page.locator('.audit-option:visible').filter({ hasText: 'E2E-ING-003' }).first();
    await expect(option).toBeVisible();
    await option.click();
    await expect(page).toHaveURL(new RegExp(`id_factura=${seed.facturas.adeudado}`));
    await expect(aud.events().first()).toContainText(`Factura #${seed.facturas.adeudado}`);
    await ctx.close();
  });

  test('AUD-004 Edición con motivo persiste detalle campo a campo y eliminación genera evento', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: authState('admin') });
    const page = await ctx.newPage();
    const form = new FacturaFormPage(page);
    const detail = new FacturaDetailPage(page);
    const aud = new AuditoriaPage(page);
    const nro = uniqueTag('AUD-EDIT');
    const motivo = uniqueTag('Motivo auditado');

    await form.gotoCreate();
    await form.selectCliente(seed.clientes.a.nombre);
    await page.locator('input[name="nro_ingreso"]').fill(nro);
    await form.setIngresoCost('balanza', 20);
    await form.setIngresoCost('montacarga', 15);
    await form.submit();
    const id = detail.currentId();

    await form.gotoEdit(id);
    await form.setIngresoCost('montacarga', 65);
    await page.locator('#motivo').fill(motivo);
    await form.submit();
    await expect(page).toHaveURL(new RegExp(`/facturas/${id}$`));

    await aud.goto({ id_factura: String(id), tipo: 'Actualización' });
    await expect(aud.events().first()).toContainText(motivo);
    await expect(page.getByTestId('audit-detail').filter({ hasText: /montacarga/i }).first()).toBeVisible();

    // Eliminar lógicamente y verificar evento Eliminación
    await detail.goto(id);
    await detail.deleteInvoice();
    await aud.goto({ id_factura: String(id), tipo: 'Eliminación' });
    await expect(aud.events().first()).toContainText('Eliminación');
    await ctx.close();
  });

  test('AUD-005 Guardar sin modificaciones no genera evento duplicado de actualización', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: authState('admin') });
    const page = await ctx.newPage();
    const form = new FacturaFormPage(page);
    const detail = new FacturaDetailPage(page);
    const aud = new AuditoriaPage(page);
    const nro = uniqueTag('AUD-NOOP');

    await form.gotoCreate();
    await form.selectCliente(seed.clientes.a.nombre);
    await page.locator('input[name="nro_ingreso"]').fill(nro);
    await form.setIngresoCost('balanza', 30);
    await form.submit();
    const id = detail.currentId();

    await form.gotoEdit(id);
    await form.submit();
    await expect(page).toHaveURL(new RegExp(`/facturas/${id}$`));

    await aud.goto({ id_factura: String(id), tipo: 'Actualización' });
    await expect(aud.events()).toHaveCount(0);
    await ctx.close();
  });
});
