import { chromium } from 'playwright-core';
import { mkdir, writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '../..');
const output = resolve(root, 'docs/evidencias-v04/final');
const base = process.env.VISUAL_BASE_URL || 'http://127.0.0.1:8012';
const executablePath = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const browser = await chromium.launch({ headless: true, executablePath });
const report = { checks: [], consoleErrors: [], failedRequests: [] };
await mkdir(output, { recursive: true });

const check = (condition, name, detail = '') => {
    report.checks.push({ name, passed: Boolean(condition), detail });
    if (!condition) throw new Error(name + (detail ? ': ' + detail : ''));
};

async function login(page) {
    await page.goto(base + '/login', { waitUntil: 'domcontentloaded', timeout: 60000 });
    await page.locator('input[name="email"]').fill('visual@example.test');
    await page.locator('input[name="password"]').fill('Visual123!');
    await Promise.all([
        page.waitForURL(/dashboard/, { timeout: 60000 }),
        page.locator('form').filter({ has: page.locator('input[name="password"]') }).locator('button').first().click(),
    ]);
}

const desktop = await browser.newContext({ viewport: { width: 1440, height: 1000 }, locale: 'es-PE' });
const page = await desktop.newPage();
page.on('console', message => { if (message.type() === 'error') report.consoleErrors.push(message.text()); });
page.on('requestfailed', request => report.failedRequests.push(request.method() + ' ' + request.url()));
await login(page);

check(await page.locator('.corporate-hero').isVisible(), 'Dashboard corporativo visible');
await page.getByLabel('Cambiar tema').click();
check(await page.locator('body').evaluate(element => element.classList.contains('dark')), 'Modo oscuro operativo');
await page.getByLabel('Cambiar tema').click();

await page.goto(base + '/facturas/1/edit', { waitUntil: 'networkidle' });
const initialTotal = await page.getByTestId('invoice-total-summary').textContent();
await page.locator('input[name="costo_ing_balanza"]').fill('40');
await page.waitForTimeout(100);
const changedTotal = await page.getByTestId('invoice-total-summary').textContent();
check(initialTotal !== changedTotal && changedTotal?.includes('905.50'), 'Resumen financiero reactivo', changedTotal || '');

const exitsBefore = await page.locator('input[name^="salidas["][name$="[nro_salida]"]').count();
await page.getByRole('button', { name: /Agregar salida/ }).click();
check(await page.locator('input[name^="salidas["][name$="[nro_salida]"]').count() === exitsBefore + 1, 'Alta dinámica de salida');

const paymentsBefore = await page.locator('input[name^="pagos["][name$="[monto]"]').count();
await page.getByRole('button', { name: /Agregar pago/ }).click();
check(await page.locator('input[name^="pagos["][name$="[monto]"]').count() === paymentsBefore + 1, 'Alta dinámica de pago');
await page.locator('select[name="pagos[1][moneda]"]').selectOption('USD');
await page.locator('#pago-tc-1').fill('3.75');
check(await page.locator('input[name="pagos[1][tipo_cambio]"]').count() === 1, 'Tipo de cambio se envía una sola vez');

await page.evaluate(() => scrollTo(0, 900));
await page.waitForTimeout(200);
const dock = await page.locator('.invoice-context').boundingBox();
const summary = await page.locator('.sticky-summary').boundingBox();
check(Boolean(dock && summary && summary.y >= dock.y + dock.height - 2), 'Sticky sin superposición', JSON.stringify({ dock, summary }));

await page.goto(base + '/facturas/1', { waitUntil: 'networkidle' });
check(!(await page.getByTestId('detail-context').isVisible()), 'Contexto de detalle oculto al inicio');
await page.evaluate(() => scrollTo(0, 700));
await page.waitForTimeout(300);
const detailDock = await page.getByTestId('detail-context').boundingBox();
check(Boolean(detailDock && Math.abs(detailDock.y - 76) <= 2), 'Contexto de detalle anclado bajo el encabezado', JSON.stringify(detailDock));
check(await page.getByTestId('detail-context').getByText('Factura #1').isVisible(), 'Contexto conserva la identificación de la factura');
check(await page.getByTestId('detail-context').getByRole('link', { name: /Editar/ }).isVisible(), 'Contexto conserva las acciones principales');
await page.screenshot({ path: resolve(output, 'detalle-sticky-desktop.png') });

await page.goto(base + '/auditoria', { waitUntil: 'networkidle' });
await page.locator('#auditComboToggle').click();
await page.getByLabel('Buscar factura, ingreso o cliente').fill('0501');
check(await page.locator('.audit-option:visible').count() >= 1, 'Selector de auditoría filtrable');
await page.screenshot({ path: resolve(output, 'interaccion-auditoria.png'), fullPage: true });
await desktop.close();

const mobile = await browser.newContext({ viewport: { width: 390, height: 844 }, locale: 'es-PE' });
const mobilePage = await mobile.newPage();
mobilePage.on('console', message => { if (message.type() === 'error') report.consoleErrors.push(message.text()); });
mobilePage.on('requestfailed', request => report.failedRequests.push(request.method() + ' ' + request.url()));
await login(mobilePage);
await mobilePage.locator('.mobile-menu').click();
check(await mobilePage.locator('.sidebar').evaluate(element => element.classList.contains('open')), 'Menú móvil operativo');
await mobilePage.locator('.mobile-scrim').click({ position: { x: 380, y: 400 } });
await mobilePage.goto(base + '/facturas/1/edit', { waitUntil: 'networkidle' });
await mobilePage.evaluate(() => scrollTo(0, 900));
await mobilePage.waitForTimeout(200);
const mobileDock = await mobilePage.locator('.invoice-context').boundingBox();
check(Boolean(mobileDock && Math.abs((mobileDock.y + mobileDock.height) - 844) <= 2), 'Barra contextual móvil anclada sin desborde', JSON.stringify(mobileDock));
await mobilePage.screenshot({ path: resolve(output, 'interaccion-sticky-mobile.png') });

await mobilePage.goto(base + '/facturas/1', { waitUntil: 'networkidle' });
check(!(await mobilePage.getByTestId('detail-context').isVisible()), 'Contexto de detalle móvil oculto al inicio');
await mobilePage.evaluate(() => scrollTo(0, 700));
await mobilePage.waitForTimeout(300);
const mobileDetailDock = await mobilePage.getByTestId('detail-context').boundingBox();
check(Boolean(mobileDetailDock && Math.abs((mobileDetailDock.y + mobileDetailDock.height) - 844) <= 2), 'Contexto de detalle móvil anclado al borde inferior', JSON.stringify(mobileDetailDock));
await mobilePage.screenshot({ path: resolve(output, 'detalle-sticky-mobile.png') });
await mobile.close();

check(report.consoleErrors.length === 0, 'Sin errores de consola', JSON.stringify(report.consoleErrors));
check(report.failedRequests.length === 0, 'Sin peticiones fallidas', JSON.stringify(report.failedRequests));
await browser.close();
await writeFile(resolve(output, 'interactions.json'), JSON.stringify(report, null, 2));
console.log('Interacciones V04 verificadas: ' + report.checks.length + ' comprobaciones.');
