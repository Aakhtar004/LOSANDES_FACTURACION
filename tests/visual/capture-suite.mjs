import { chromium } from 'playwright-core';
import { mkdir, writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const label = process.argv[2] || 'actual';
const root = resolve(import.meta.dirname, '../..');
const output = resolve(root, 'docs/evidencias-v04', label);
const executablePath = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const base = process.env.VISUAL_BASE_URL || 'http://127.0.0.1:8012';
const viewports = {
    desktop: { width: 1440, height: 1000 },
    tablet: { width: 820, height: 1180 },
    mobile: { width: 390, height: 844 },
};
const screens = [
    ['dashboard', '/dashboard'],
    ['facturas', '/facturas'],
    ['factura-crear', '/facturas/create'],
    ['factura-editar', '/facturas/1/edit'],
    ['factura-detalle', '/facturas/1'],
    ['clientes', '/clientes'],
    ['cliente-crear', '/clientes/create'],
    ['cliente-editar', '/clientes/1/edit'],
    ['auditoria', '/auditoria'],
    ['logs', '/logs'],
    ['perfil', '/profile'],
];

await mkdir(output, { recursive: true });
const browser = await chromium.launch({ headless: true, executablePath });
const report = { label, base, pages: [], consoleErrors: [], failedRequests: [] };

function watch(page, scope) {
    page.on('console', message => {
        if (message.type() === 'error') report.consoleErrors.push({ scope, message: message.text() });
    });
    page.on('requestfailed', request => {
        report.failedRequests.push({ scope, method: request.method(), url: request.url(), error: request.failure()?.errorText });
    });
}

async function captureLogin(viewportName, viewport) {
    const context = await browser.newContext({ viewport, colorScheme: 'light', locale: 'es-PE' });
    const page = await context.newPage();
    const scope = viewportName + ':login';
    watch(page, scope);
    const response = await page.goto(base + '/login', { waitUntil: 'networkidle', timeout: 60000 });
    report.pages.push({ scope, status: response?.status(), url: page.url() });
    await page.screenshot({ path: resolve(output, viewportName + '-login.png'), fullPage: true });
    await page.evaluate(() => localStorage.setItem('losandes.dark', '1'));
    await page.reload({ waitUntil: 'networkidle' });
    await page.screenshot({ path: resolve(output, viewportName + '-login-dark.png'), fullPage: true });
    await context.close();
}

async function captureAuthenticated(viewportName, viewport) {
    const context = await browser.newContext({ viewport, colorScheme: 'light', locale: 'es-PE' });
    const page = await context.newPage();
    watch(page, viewportName);
    await page.goto(base + '/login', { waitUntil: 'domcontentloaded', timeout: 60000 });
    await page.locator('input[name="email"]').fill('visual@example.test');
    await page.locator('input[name="password"]').fill('Visual123!');
    await Promise.all([
        page.waitForURL(/dashboard/, { timeout: 60000 }),
        page.locator('form').filter({ has: page.locator('input[name="password"]') }).locator('button').first().click(),
    ]);

    for (const [name, path] of screens) {
        const response = await page.goto(base + path, { waitUntil: 'networkidle', timeout: 60000 });
        report.pages.push({ scope: viewportName + ':' + name, status: response?.status(), url: page.url() });
        await page.screenshot({ path: resolve(output, viewportName + '-' + name + '.png'), fullPage: true });
        if (name === 'factura-editar') {
            await page.evaluate(() => scrollTo(0, 760));
            await page.waitForTimeout(150);
            await page.screenshot({ path: resolve(output, viewportName + '-factura-editar-sticky.png') });
        }
        if (name === 'dashboard') {
            await page.evaluate(() => localStorage.setItem('losandes.dark', '1'));
            await page.reload({ waitUntil: 'networkidle' });
            await page.screenshot({ path: resolve(output, viewportName + '-dashboard-dark.png'), fullPage: true });
            await page.evaluate(() => localStorage.removeItem('losandes.dark'));
            await page.reload({ waitUntil: 'networkidle' });
            if (viewport.width < 920) {
                await page.locator('.mobile-menu').click();
                await page.waitForTimeout(100);
                await page.screenshot({ path: resolve(output, viewportName + '-menu.png') });
            }
        }
    }
    await context.close();
}

for (const [name, viewport] of Object.entries(viewports)) {
    await captureLogin(name, viewport);
    await captureAuthenticated(name, viewport);
}

await browser.close();
await writeFile(resolve(output, 'report.json'), JSON.stringify(report, null, 2));

const badStatus = report.pages.filter(page => !page.status || page.status >= 400);
if (badStatus.length || report.consoleErrors.length || report.failedRequests.length) {
    console.error(JSON.stringify({ badStatus, consoleErrors: report.consoleErrors, failedRequests: report.failedRequests }, null, 2));
    process.exitCode = 1;
} else {
    console.log('Suite visual guardada en ' + output + ' (' + report.pages.length + ' páginas HTTP verificadas).');
}
