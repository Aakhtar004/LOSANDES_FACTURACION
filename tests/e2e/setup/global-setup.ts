import { chromium, type FullConfig } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import { existsSync, readFileSync, mkdirSync } from 'node:fs';
import { resolve } from 'node:path';

const root = resolve(import.meta.dirname, '../../..');
const authDir = resolve(root, 'tests/e2e/.auth');

export default async function globalSetup(config: FullConfig) {
  // 1. Ensure Vite assets are built
  if (!existsSync(resolve(root, 'public/build/manifest.json'))) {
    execFileSync('npm', ['run', 'build'], { cwd: root, stdio: 'inherit', shell: true });
  }

  // 2. Recreate & seed isolated MariaDB database
  execFileSync('php', [resolve(root, 'tests/e2e/setup/bootstrap-db.php')], {
    cwd: root,
    stdio: 'inherit',
  });

  mkdirSync(authDir, { recursive: true });
  const seed = JSON.parse(readFileSync(resolve(authDir, 'seed.json'), 'utf8'));
  const baseURL = config.projects[0]?.use?.baseURL || seed.baseUrl;

  // 3. Authenticate and persist storageState per synthetic role
  const browser = await chromium.launch({
    headless: true,
    channel: 'chrome',
  });

  try {
    for (const role of ['admin', 'operador1', 'operador2'] as const) {
      const user = seed.users[role];
      const context = await browser.newContext({ baseURL, locale: 'es-PE' });
      const page = await context.newPage();

      await page.goto('/login', { waitUntil: 'domcontentloaded', timeout: 60000 });
      await page.getByLabel('Correo electrónico').fill(user.email);
      await page.getByLabel('Contraseña').fill(seed.password);
      await Promise.all([
        page.waitForURL(/\/dashboard/, { timeout: 60000 }),
        page.getByRole('button', { name: 'Ingresar' }).click(),
      ]);

      await context.storageState({ path: resolve(authDir, `${role}.json`) });
      await context.close();
    }
  } finally {
    await browser.close();
  }
}
