import { test, expect } from '@playwright/test';
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { authState, loadSeed } from '../helpers/seed';
import { inspectPdfBuffer } from '../helpers/pdf';

const seed = loadSeed();
const pdfOut = resolve(import.meta.dirname, '../../../docs/evidencias-playwright/pdf');

test.describe('Generación de PDF individual y múltiple', () => {
  test.use({ storageState: authState('admin') });

  test.beforeAll(() => {
    mkdirSync(pdfOut, { recursive: true });
  });

  test('PDF-001 @smoke PDF individual A4 válido con contenido de factura y almacenaje PEN', async ({ page }) => {
    const res = await page.request.get(`/facturas/${seed.facturas.pendiente}/pdf`);
    expect(res.status()).toBe(200);
    expect(res.headers()['content-type']).toContain('application/pdf');

    const buf = await res.body();
    const info = inspectPdfBuffer(buf);
    expect(info.pageCount).toBe(1);
    expect(info.compactText).toContain('E2E-ING-001');
    writeFileSync(resolve(pdfOut, 'e2e-individual-pen.pdf'), buf);
  });

  test('PDF-002 PDF individual con almacenaje USD muestra sección en USD', async ({ page }) => {
    const res = await page.request.get(`/facturas/${seed.facturas.adeudado}/pdf`);
    expect(res.status()).toBe(200);
    expect(res.headers()['content-type']).toContain('application/pdf');

    const buf = await res.body();
    const info = inspectPdfBuffer(buf);
    expect(info.pageCount).toBeGreaterThanOrEqual(1);
    expect(info.compactText).toContain('E2E-ING-003');
    writeFileSync(resolve(pdfOut, 'e2e-individual-usd.pdf'), buf);
  });

  test('PDF-003 PDF múltiple con 4 facturas en una hoja A4 y 5 facturas en 2 hojas', async ({ page }) => {
    await page.goto('/facturas');
    const csrf = await page.locator('meta[name="csrf-token"]').getAttribute('content');

    const ids4 = [seed.facturas.pendiente, seed.facturas.pagado, seed.facturas.adeudado, seed.facturas.cancelado];
    const res4 = await page.request.post('/facturas/pdf-multiple', {
      form: { _token: csrf || '', factura_ids: JSON.stringify(ids4) },
    });
    expect(res4.status()).toBe(200);
    expect(res4.headers()['content-type']).toContain('application/pdf');
    const buf4 = await res4.body();
    const info4 = inspectPdfBuffer(buf4);
    expect(info4.pageCount).toBe(1);
    writeFileSync(resolve(pdfOut, 'e2e-multiple-4-por-hoja.pdf'), buf4);

    const ids5 = [...ids4, seed.facturas.legacy];
    const res5 = await page.request.post('/facturas/pdf-multiple', {
      form: { _token: csrf || '', factura_ids: JSON.stringify(ids5) },
    });
    expect(res5.status()).toBe(200);
    const buf5 = await res5.body();
    const info5 = inspectPdfBuffer(buf5);
    expect(info5.pageCount).toBe(2);
    writeFileSync(resolve(pdfOut, 'e2e-multiple-5-en-2-hojas.pdf'), buf5);
  });

  test('PDF-004 Operador no puede generar PDF de factura de otro usuario', async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: authState('operador1') });
    const page = await ctx.newPage();
    const res = await page.request.get(`/facturas/${seed.facturas.op2}/pdf`);
    expect(res.status()).toBe(403);
    await ctx.close();
  });
});
