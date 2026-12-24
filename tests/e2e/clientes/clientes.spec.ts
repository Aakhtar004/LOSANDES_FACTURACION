import { test, expect } from '@playwright/test';
import { ClientesPage } from '../pages/ClientesPage';
import { FacturaFormPage } from '../pages/FacturaFormPage';
import { authState, loadSeed, uniqueRuc, uniqueTag } from '../helpers/seed';

const seed = loadSeed();

test.describe('Gestión de clientes y consulta RUC', () => {
  test.use({ storageState: authState('admin') });

  test('CLI-001 @smoke Ciclo completo: crear, buscar, editar, desactivar y reactivar cliente', async ({ page }) => {
    const clientes = new ClientesPage(page);
    const ruc = uniqueRuc();
    const nombre = uniqueTag('E2E EMPRESA');
    const nombreEditado = `${nombre} EDITADA`;

    // Crear
    await clientes.gotoCreate();
    await clientes.fillAndSubmit(ruc, nombre);
    await expect(page).toHaveURL(/\/clientes$/);
    await expect(page.getByRole('status')).toContainText('Cliente creado');

    // Buscar por RUC y recargar
    await clientes.search(ruc);
    await expect(clientes.row(ruc)).toContainText(nombre);
    await page.reload();
    await expect(clientes.row(ruc)).toContainText(nombre);

    // Editar
    await clientes.row(ruc).getByRole('link', { name: 'Editar' }).click();
    await expect(page.locator('input[name="nombre_cliente"]')).toHaveValue(nombre);
    await page.locator('input[name="nombre_cliente"]').fill(nombreEditado);
    await page.getByRole('button', { name: 'Actualizar cliente' }).click();
    await expect(page).toHaveURL(/\/clientes$/);
    await clientes.search(ruc);
    await expect(clientes.row(ruc)).toContainText(nombreEditado);

    // Desactivar y comprobar ausencia en nueva factura
    page.once('dialog', d => d.accept());
    await clientes.row(ruc).getByRole('button', { name: 'Desactivar' }).click();
    await expect(clientes.row(ruc)).toContainText('Inactivo');

    const form = new FacturaFormPage(page);
    await form.gotoCreate();
    await page.locator('#id_cliente_search').click();
    await page.locator('#id_cliente_search').fill(nombreEditado);
    await expect(page.locator('#form-cliente-listbox .audit-empty')).toBeVisible();

    // Reactivar y comprobar disponibilidad
    await clientes.goto();
    await clientes.search(ruc);
    page.once('dialog', d => d.accept());
    await clientes.row(ruc).getByRole('button', { name: 'Reactivar' }).click();
    await expect(clientes.row(ruc)).toContainText('Activo');

    await form.gotoCreate();
    await page.locator('#id_cliente_search').click();
    await page.locator('#id_cliente_search').fill(nombreEditado);
    await expect(page.locator('#form-cliente-listbox [role="option"]').filter({ hasText: nombreEditado })).toBeVisible();
  });

  test('CLI-002 Rechazo de RUC duplicado', async ({ page }) => {
    const clientes = new ClientesPage(page);
    await clientes.gotoCreate();
    await clientes.fillAndSubmit(seed.clientes.a.ruc, 'DUPLICADO E2E SAC');
    await expect(page.getByRole('alert')).toBeVisible();
  });

  test('CLI-003 Validación de RUC inválido y razón social vacía', async ({ page }) => {
    const clientes = new ClientesPage(page);
    await clientes.gotoCreate();
    await page.locator('#ruc_cliente').fill('12345');
    await page.locator('input[name="nombre_cliente"]').fill('');
    await page.locator('form button.primary').click();
    await expect(page).toHaveURL(/\/clientes\/create/);
  });

  test('CLI-004 Búsqueda por nombre y ordenamiento en directorio', async ({ page }) => {
    const clientes = new ClientesPage(page);
    await clientes.goto();
    await clientes.search('PACIFICO', 'created_at');
    await expect(clientes.row(seed.clientes.b.ruc)).toBeVisible();
    await expect(clientes.row(seed.clientes.a.ruc)).toHaveCount(0);
  });

  test('RUC-001 Consulta válida de RUC simulada (autocompleta razón social)', async ({ page }) => {
    await page.route('**/api/ruc/20555666777', async route => {
      await route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ success: true, data: { nombre: 'EMPRESA SIMULADA GRAPHPERU SAC' } }),
      });
    });

    const clientes = new ClientesPage(page);
    await clientes.gotoCreate();
    await page.locator('#ruc_cliente').fill('20555666777');
    await page.locator('form').getByRole('button', { name: 'Buscar' }).click();
    await expect(page.locator('input[name="nombre_cliente"]')).toHaveValue('EMPRESA SIMULADA GRAPHPERU SAC');
    await expect(page.getByRole('status')).toContainText('Razón social encontrada');
  });

  test('RUC-002 Error controlado de servicio RUC permite continuar manualmente', async ({ page }) => {
    await page.route('**/api/ruc/20555666778', async route => {
      await route.fulfill({
        status: 422,
        contentType: 'application/json',
        body: JSON.stringify({ success: false, error: 'El servicio de consulta RUC no está disponible.' }),
      });
    });

    const clientes = new ClientesPage(page);
    await clientes.gotoCreate();
    await page.locator('#ruc_cliente').fill('20555666778');
    await page.locator('form').getByRole('button', { name: 'Buscar' }).click();
    await expect(page.getByRole('status')).toContainText('no está disponible');

    // Puede ingresar manualmente
    await page.locator('input[name="nombre_cliente"]').fill('MANUAL FALLBACK SAC');
    await expect(page.locator('input[name="nombre_cliente"]')).toHaveValue('MANUAL FALLBACK SAC');
  });

  test('RUC-003 Validación en cliente cuando el RUC no tiene 11 dígitos', async ({ page }) => {
    const clientes = new ClientesPage(page);
    await clientes.gotoCreate();
    await page.locator('#ruc_cliente').fill('1234');
    await page.locator('form').getByRole('button', { name: 'Buscar' }).click();
    await expect(page.getByRole('status')).toContainText('11 dígitos');
  });

  test('RUC-004 Endpoint backend /api/ruc rechaza RUC inválido con 422', async ({ request }) => {
    const res = await request.get('/api/ruc/abc123');
    expect(res.status()).toBe(422);
    const body = await res.json();
    expect(body.success).toBe(false);
  });
});
