import { test, expect } from '@playwright/test';
import { ProfilePage } from '../pages/ProfilePage';
import { LoginPage } from '../pages/LoginPage';
import { uniqueTag } from '../helpers/seed';

test.describe('Perfil de usuario (con usuario sintético descartable)', () => {
  test('PRF-001 Actualizar nombre, cambiar contraseña, re-autenticar y eliminar cuenta sintética', async ({ page }) => {
    const email = `${uniqueTag('perfil')}@e2e.test`;
    const initialPass = 'ClavePerfil123!';
    const newPass = 'NuevaClavePerfil456!';

    // Registrar cuenta desechable
    await page.goto('/register');
    await page.locator('input[name="nombre"], input[name="name"]').first().fill('Perfil Inicial');
    await page.getByLabel('Correo electrónico').fill(email);
    await page.locator('input[name="password"]').fill(initialPass);
    await page.locator('input[name="password_confirmation"]').fill(initialPass);
    await page.locator('form').filter({ has: page.locator('input[name="password_confirmation"]') }).getByRole('button').first().click();
    await expect(page).toHaveURL(/\/dashboard/);

    // Actualizar nombre
    const profile = new ProfilePage(page);
    await profile.goto();
    await page.locator('input[name="name"]').fill('Perfil Actualizado');
    await page.getByRole('button', { name: 'Guardar perfil' }).click();
    await expect(page.getByRole('status')).toContainText('profile-updated');
    await page.reload();
    await expect(page.locator('input[name="name"]')).toHaveValue('Perfil Actualizado');

    // Cambiar contraseña
    await page.locator('input[name="current_password"]').fill(initialPass);
    const pwdForm = page.locator('form').filter({ has: page.locator('input[name="current_password"]') });
    await pwdForm.locator('input[name="password"]').fill(newPass);
    await pwdForm.locator('input[name="password_confirmation"]').fill(newPass);
    await pwdForm.getByRole('button', { name: 'Actualizar contraseña' }).click();
    await expect(page.getByRole('status')).toContainText('password-updated');

    // Cerrar sesión y volver a iniciar con la nueva contraseña
    await page.getByRole('button', { name: 'Cerrar sesión' }).click();
    await expect(page).toHaveURL(/\/login|\/$/);
    const login = new LoginPage(page);
    await login.goto();
    await login.login(email, newPass);
    await expect(page).toHaveURL(/\/dashboard/);

    // Eliminar cuenta sintética
    await profile.goto();
    const delForm = page.locator('form').filter({ has: page.getByRole('button', { name: 'Eliminar mi cuenta' }) });
    await delForm.locator('input[name="password"]').fill(newPass);
    page.once('dialog', d => d.accept());
    await delForm.getByRole('button', { name: 'Eliminar mi cuenta' }).click();
    await expect(page).toHaveURL(/\/login|\/$/);
  });
});
