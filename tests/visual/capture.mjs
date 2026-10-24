import { chromium } from 'playwright-core';
import { mkdir, writeFile } from 'node:fs/promises';
import { resolve } from 'node:path';
import { pathToFileURL } from 'node:url';

const label = process.argv[2] || 'current';
const root = resolve(import.meta.dirname, '../..');
const output = resolve(root, 'docs/evidencias-v03', label);
const chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const base = process.env.VISUAL_BASE_URL || 'http://127.0.0.1:8012';

await mkdir(output, { recursive: true });

const browser = await chromium.launch({ headless: true, executablePath: chrome });
const report = { label, base, consoleErrors: [], failedRequests: [], metrics: {} };

const observe = page => {
    page.on('console', message => {
        if (message.type() === 'error') report.consoleErrors.push(message.text());
    });
    page.on('requestfailed', request => {
        report.failedRequests.push(request.method() + ' ' + request.url() + ' — ' + request.failure()?.errorText);
    });
};

const metrics = page => page.evaluate(() => {
    const box = selector => {
        const element = document.querySelector(selector);
        if (!element) return null;
        const rect = element.getBoundingClientRect();
        const style = getComputedStyle(element);
        return {
            x: Math.round(rect.x),
            y: Math.round(rect.y),
            width: Math.round(rect.width),
            height: Math.round(rect.height),
            display: style.display,
            position: style.position,
            top: style.top,
        };
    };

    return {
        viewport: { width: innerWidth, height: innerHeight },
        bodyWidth: document.body.scrollWidth,
        context: box('.context-dock'),
        invoiceLayout: box('.invoice-layout'),
        editor: box('.editor-main'),
        summary: box('.sticky-summary'),
        amount: box('.amountbox'),
        moneySign: box('.amountbox .money-sign'),
        amountInput: box('.amountbox input'),
    };
});

async function openPrototype(viewport, suffix) {
    const context = await browser.newContext({ viewport, colorScheme: 'light', locale: 'es-PE' });
    const page = await context.newPage();
    observe(page);
    await page.goto(pathToFileURL(resolve(root, 'LOSANDES_FACTURACION_DEMO_V03_STICKY.html')).href);
    if (viewport.width < 920) await page.locator('[data-action="mobile-menu"]').click();
    await page.locator('[data-page="facturas"]').click();
    await page.locator('[data-action="editInvoice"]').first().click();
    await page.waitForTimeout(150);
    report.metrics['prototype-' + suffix] = await metrics(page);
    await page.screenshot({ path: resolve(output, 'prototype-' + suffix + '.png'), fullPage: true });
    await page.evaluate(() => scrollTo(0, 760));
    await page.waitForTimeout(100);
    await page.screenshot({ path: resolve(output, 'prototype-' + suffix + '-sticky.png') });
    await context.close();
}

async function openLaravel(viewport, suffix) {
    const context = await browser.newContext({ viewport, colorScheme: 'light', locale: 'es-PE' });
    const page = await context.newPage();
    observe(page);
    await page.goto(base + '/login');
    await page.locator('input[name="email"]').fill('visual@example.test');
    await page.locator('input[name="password"]').fill('Visual123!');
    await Promise.all([
        page.waitForURL(/dashboard/),
        page.locator('form').filter({ has: page.locator('input[name="password"]') }).locator('button').first().click(),
    ]);
    await page.goto(base + '/facturas/1/edit', { waitUntil: 'domcontentloaded', timeout: 60000 });
    await page.waitForLoadState('networkidle');
    report.metrics['laravel-' + suffix] = await metrics(page);
    await page.screenshot({ path: resolve(output, 'laravel-' + suffix + '.png'), fullPage: true });
    await page.evaluate(() => scrollTo(0, 760));
    await page.waitForTimeout(100);
    await page.screenshot({ path: resolve(output, 'laravel-' + suffix + '-sticky.png') });
    await context.close();
}

await openPrototype({ width: 1440, height: 1000 }, 'desktop');
await openLaravel({ width: 1440, height: 1000 }, 'desktop');
await openPrototype({ width: 390, height: 844 }, 'mobile');
await openLaravel({ width: 390, height: 844 }, 'mobile');

await writeFile(resolve(output, 'metrics.json'), JSON.stringify(report, null, 2));
await browser.close();

if (report.consoleErrors.length || report.failedRequests.length) {
    console.error(JSON.stringify(report, null, 2));
    process.exitCode = 1;
} else {
    console.log('Capturas y métricas guardadas en ' + output);
}
