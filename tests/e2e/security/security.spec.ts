import { test, expect } from '@playwright/test';
import { FacturaFormPage } from '../pages/FacturaFormPage';
import { FacturaDetailPage } from '../pages/FacturaDetailPage';
import { authState, loadSeed, uniqueTag } from '../helpers/seed';

const seed = loadSeed();

test.describe('Seguridad funcional y autorización', () => {
  test('SEC-001 @smoke Restricciones IDOR entre usuarios (show, edit, pdf, update, delete)', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: authState('operador1') });
    const page = await ctx.newPage();

    expect((await page.goto(`/facturas/${seed.facturas.op2}`))?.status()).toBe(403);
    expect((await page.goto(`/facturas/${seed.facturas.op2}/edit`))?.status()).toBe(403);
    expect((await page.request.get(`/facturas/${seed.facturas.op2}/pdf`)).status()).toBe(403);

    await page.goto('/facturas');
    const csrf = await page.locator('meta[name="csrf-token"]').getAttribute('content');

    const delRes = await page.request.post(`/facturas/${seed.facturas.op2}`, {
      form: { _token: csrf || '', _method: 'DELETE' },
    });
    expect(delRes.status()).toBe(403);

    const bulkRes = await page.request.post('/facturas/bulk-estado', {
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf || '' },
      data: { factura_ids: JSON.stringify([seed.facturas.op2]), estado_factura: 'CANCELADO' },
    });
    expect(bulkRes.status()).toBe(200);
    const bulkBody = await bulkRes.json();
    expect(bulkBody.updated).toBe(0);

    await ctx.close();
  });

  test('SEC-002 Rechazo de id_salida perteneciente a otra factura al editar', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: authState('operador1') });
    const page = await ctx.newPage();
    await page.goto(`/facturas/${seed.facturas.op1}/edit`);
    const csrf = await page.locator('meta[name="csrf-token"]').getAttribute('content');

    const res = await page.request.post(`/facturas/${seed.facturas.op1}`, {
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf || '' },
      data: {
        _method: 'PUT',
        id_cliente: seed.clientes.a.id,
        fecha_emision: '2026-12-24',
        costo_ing_balanza: 10,
        salidas: [{ id_salida: seed.facturas.op2SalidaId, nro_salida: 'FORGED', costo_sal_balanza: 999 }],
      },
    });
    expect(res.status()).toBe(422);
    await ctx.close();
  });

  test('SEC-003 Backend recalcula total ignorando monto_total_calculado manipulado', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: authState('operador1') });
    const page = await ctx.newPage();
    await page.goto('/facturas/create');
    const csrf = await page.locator('meta[name="csrf-token"]').getAttribute('content');
    const nro = uniqueTag('SEC-TOT');

    const res = await page.request.post('/facturas', {
      headers: { 'X-CSRF-TOKEN': csrf || '' },
      form: {
        _token: csrf || '',
        id_cliente: String(seed.clientes.a.id),
        fecha_emision: '2026-12-24',
        nro_ingreso: nro,
        costo_ing_balanza: '40',
        costo_ing_zofra: '10',
        monto_total_calculado: '0.01',
      },
    });
    expect(res.status()).toBe(200);
    await expect(page.goto(res.url())).resolves.toBeTruthy();
    await expect(page.locator('.stat').filter({ hasText: 'Importe total' }).locator('strong')).toContainText('50.00');
    await ctx.close();
  });

  test('SEC-004 Escape XSS en nota y nro_ingreso', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: authState('admin') });
    const page = await ctx.newPage();
    const form = new FacturaFormPage(page);
    const detail = new FacturaDetailPage(page);
    let xssTriggered = false;
    page.on('dialog', async d => {
      if (d.message() === 'XSS') xssTriggered = true;
      await d.dismiss();
    });

    await form.gotoCreate();
    await form.selectCliente(seed.clientes.a.nombre);
    await page.locator('input[name="nro_ingreso"]').fill(uniqueTag('XSS'));
    await page.locator('#nota').fill('<script>alert("XSS")</script><b>safe</b>');
    await form.submit();
    await expect(page).toHaveURL(/\/facturas\/\d+$/);
    expect(xssTriggered).toBe(false);
    await expect(page.getByText('<script>alert("XSS")</script>')).toBeVisible();
    await detail.goto(detail.currentId());
    expect(xssTriggered).toBe(false);
    await ctx.close();
  });

  test('SEC-005 Protección CSRF rechaza POST sin token', async ({ request }) => {
    const res = await request.post('/facturas', {
      form: { id_cliente: String(seed.clientes.a.id), fecha_emision: '2026-12-24' },
    });
    expect([419, 302]).toContain(res.status());
  });
});
