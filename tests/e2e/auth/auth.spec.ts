import { test, expect } from '@playwright/test';
import { LoginPage } from '../pages/LoginPage';
import { authState, loadSeed, uniqueTag } from '../helpers/seed';

const seed = loadSeed();

test.describe('Autenticación y sesiones', () => {
  test('AUTH-001 @smoke Inicio de sesión correcto como administrador', async ({ page }) => {
    const loginPage = new LoginPage(page);
    await loginPage.goto();
    await loginPage.login(seed.users.admin.email, seed.password);
    await expect(page).toHaveURL(/\/dashboard/);
    await expect(page.getByRole('heading', { name: 'Panel de control' })).toBeVisible();
  });

  test('AUTH-002 Rechazo de credenciales incorrectas', async ({ page }) => {
    const loginPage = new LoginPage(page);
    await loginPage.goto();
    await loginPage.login(seed.users.admin.email, 'ClaveIncorrecta999!');
    await expect(page).toHaveURL(/\/login/);
    await loginPage.expectError();
  });

  test('AUTH-003 Validación HTML/backend de campos obligatorios y correo inválido', async ({ page }) => {
    await page.goto('/login');
    await page.getByLabel('Correo electrónico').fill('no-es-correo');
    await page.getByLabel('Contraseña').fill('abc');
    await page.getByRole('button', { name: 'Ingresar' }).click();
    await expect(page).toHaveURL(/\/login/);
  });

  test('AUTH-004 Redirección de rutas protegidas sin autenticación', async ({ page }) => {
    for (const route of ['/dashboard', '/facturas', '/clientes', '/auditoria', '/logs', '/profile']) {
      await page.goto(route);
      await expect(page).toHaveURL(/\/login/);
    }
  });

  test('AUTH-005 @smoke Cierre de sesión invalida el acceso', async ({ browser }) => {
    // Iniciar sesión propia para no invalidar el storageState compartido de operador1
    const context = await browser.newContext();
    const page = await context.newPage();
    const loginPage = new LoginPage(page);
    await loginPage.goto();
    await loginPage.login(seed.users.operador1.email, seed.password);
    await expect(page).toHaveURL(/\/dashboard/);

    await page.getByRole('button', { name: 'Cerrar sesión' }).click();
    await expect(page).toHaveURL(/\/login|\/$/);
    await page.goto('/facturas');
    await expect(page).toHaveURL(/\/login/);
    await context.close();
  });

  test('AUTH-006 Registro de nuevo usuario sintético y acceso al dashboard', async ({ page }) => {
    const email = `${uniqueTag('reg')}@e2e.test`;
    await page.goto('/register');
    await page.locator('input[name="nombre"], input[name="name"]').first().fill('Usuario Registro E2E');
    await page.getByLabel('Correo electrónico').fill(email);
    await page.locator('input[name="password"]').fill('NuevaClave123!');
    await page.locator('input[name="password_confirmation"]').fill('NuevaClave123!');
    await page.locator('form').filter({ has: page.locator('input[name="password_confirmation"]') }).getByRole('button').first().click();
    await expect(page).toHaveURL(/\/dashboard/);
  });

  test('AUTH-007 Pantalla de recuperación de contraseña accesible y valida correo', async ({ page }) => {
    await page.goto('/forgot-password');
    await expect(page.locator('input[name="email"]')).toBeVisible();
    await page.locator('input[name="email"]').fill('noexiste@e2e.test');
    await page.locator('form button').first().click();
    await expect(page.locator('.validation, .flash, [role="alert"], [role="status"]').first()).toBeVisible();
  });

  test('AUTH-008 Diferencias de menú por rol (admin vs operador)', async ({ browser }) => {
    const adminCtx = await browser.newContext({ storageState: authState('admin') });
    const adminPage = await adminCtx.newPage();
    await adminPage.goto('/dashboard');
    await expect(adminPage.locator('.sidebar').getByRole('link', { name: /Auditoría/i })).toBeVisible();
    await expect(adminPage.locator('.sidebar').getByRole('link', { name: /Logs/i })).toBeVisible();
    await adminCtx.close();

    const opCtx = await browser.newContext({ storageState: authState('operador1') });
    const opPage = await opCtx.newPage();
    await opPage.goto('/dashboard');
    await expect(opPage.locator('.sidebar').getByRole('link', { name: /Auditoría/i })).toHaveCount(0);
    await expect(opPage.locator('.sidebar').getByRole('link', { name: /Logs/i })).toHaveCount(0);
    await opCtx.close();
  });
});
