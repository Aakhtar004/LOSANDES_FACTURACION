import { chromium } from 'playwright-core';
import { mkdir, writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '../..');
const output = resolve(root, 'output/pdf');
const base = process.env.VISUAL_BASE_URL || 'http://127.0.0.1:8012';
const executablePath = 'C:/Program Files/Google/Chrome/Application/chrome.exe';

await mkdir(output, { recursive: true });
const browser = await chromium.launch({ headless: true, executablePath });
const context = await browser.newContext({ locale: 'es-PE' });
const page = await context.newPage();

await page.goto(base + '/login', { waitUntil: 'domcontentloaded', timeout: 60000 });
await page.locator('input[name="email"]').fill('visual@example.test');
await page.locator('input[name="password"]').fill('Visual123!');
await Promise.all([
    page.waitForURL(/dashboard/, { timeout: 60000 }),
    page.locator('form').filter({ has: page.locator('input[name="password"]') }).locator('button').first().click(),
]);

const individual = await context.request.get(base + '/facturas/1/pdf');
if (!individual.ok() || !individual.headers()['content-type']?.includes('application/pdf')) {
    throw new Error('PDF individual inválido: HTTP ' + individual.status());
}
await writeFile(resolve(output, 'los-andes-factura-v04.pdf'), await individual.body());

const csrf = await page.locator('meta[name="csrf-token"]').getAttribute('content');
const multiple = await context.request.post(base + '/facturas/pdf-multiple', {
    form: { _token: csrf, factura_ids: JSON.stringify(['1', '1', '1', '1']) },
    headers: { Accept: 'application/pdf', 'X-CSRF-TOKEN': csrf },
});
if (!multiple.ok() || !multiple.headers()['content-type']?.includes('application/pdf')) {
    throw new Error('PDF múltiple inválido: HTTP ' + multiple.status() + ' ' + (await multiple.text()).slice(0, 300));
}
await writeFile(resolve(output, 'los-andes-facturas-cuatro-por-a4-v04.pdf'), await multiple.body());

await browser.close();
console.log(JSON.stringify({ individual: individual.status(), multiple: multiple.status(), output }, null, 2));
