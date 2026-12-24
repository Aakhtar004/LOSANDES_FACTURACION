import { test, expect } from '@playwright/test';
import { FacturaFormPage } from '../pages/FacturaFormPage';
import { FacturaDetailPage } from '../pages/FacturaDetailPage';
import { FacturasPage } from '../pages/FacturasPage';
import { authState, loadSeed, uniqueTag } from '../helpers/seed';

const seed = loadSeed();

test.describe('Facturación CRUD, 9 costos de ingreso y combobox de clientes', () => {
  test.use({ storageState: authState('admin') });

  test('CMB-001 Combobox: búsqueda por nombre, RUC, navegación por teclado, Enter, Esc y limpiar', async ({ page }) => {
    const form = new FacturaFormPage(page);
    await form.gotoCreate();

    const input = page.locator('#id_cliente_search');
    await input.click();
    await expect(page.locator('#form-cliente-listbox')).toBeVisible();

    // Buscar por RUC
    await input.fill(seed.clientes.b.ruc);
    await expect(page.locator('#form-cliente-listbox [role="option"]')).toHaveCount(1);
    await expect(page.locator('#form-cliente-listbox')).toContainText(seed.clientes.b.nombre);

    // Navegar y seleccionar con Enter
    await input.press('ArrowDown');
    await input.press('Enter');
    await expect(input).toHaveValue(seed.clientes.b.nombre);
    await expect(page.locator('input[name="id_cliente"]')).toHaveValue(String(seed.clientes.b.id));

    // Limpiar con botón ×
    await page.getByRole('button', { name: 'Limpiar cliente' }).click();
    await expect(input).toHaveValue('');
    await expect(page.locator('input[name="id_cliente"]')).toHaveValue('');

    // Sin resultados
    await input.fill('CLIENTEINEXISTENTE999');
    await expect(page.locator('#form-cliente-listbox .audit-empty')).toBeVisible();

    // Cerrar con Escape
    await input.press('Escape');
    await expect(page.locator('#form-cliente-listbox')).toBeHidden();
  });

  test('CMB-002 Prevención de guardado sin cliente válido seleccionado', async ({ page }) => {
    const form = new FacturaFormPage(page);
    await form.gotoCreate();
    await page.locator('#id_cliente_search').fill('Texto sin seleccionar');
    await form.setIngresoCost('balanza', 10);
    await form.submit();
    await expect(page).toHaveURL(/\/facturas\/create/);
    await expect(page.locator('.validation[role="alert"]')).toContainText('Selecciona un cliente');
  });

  test('FAC-001 @smoke Crear, persistir, editar y eliminar lógicamente con los 9 costos de ingreso', async ({ page }) => {
    const form = new FacturaFormPage(page);
    const detail = new FacturaDetailPage(page);
    const list = new FacturasPage(page);
    const nroIngreso = uniqueTag('ING-9C');
    const mic = uniqueTag('MIC-9C');

    // Los 9 costos exactos: 10+20+5+100+15+30+12.50+25+32.50 = 250.00
    const costos = {
      balanza: 10,
      zofra: 20,
      formato: 5,
      descarga: 100,
      hora_extra: 15,
      tramite: 30,
      tarja: 12.5,
      rampa: 25,
      montacarga: 32.5,
    };

    await form.gotoCreate();
    await form.selectCliente(seed.clientes.a.nombre);
    await page.locator('input[name="nro_ingreso"]').fill(nroIngreso);
    await page.locator('input[name="mic_referencia"]').fill(mic);
    await page.locator('input[name="cant_bulto"]').fill('18');
    await page.locator('#nota').fill('Prueba integral 9 costos ingreso');

    for (const [k, v] of Object.entries(costos)) {
      await form.setIngresoCost(k, v);
    }

    await expect(page.getByTestId('invoice-total-summary')).toContainText('250.00');
    await expect(page.getByTestId('invoice-status')).toHaveText('PENDIENTE');

    await form.submit();
    await expect(page).toHaveURL(/\/facturas\/\d+$/);
    const facturaId = detail.currentId();
    await expect(page.getByRole('status')).toContainText('Factura creada');
    expect(await detail.statValue('Importe total')).toContain('250.00');

    // Recargar para comprobar persistencia real en MariaDB
    await page.reload();
    expect(await detail.statValue('Importe total')).toContain('250.00');
    await expect(page.getByText(nroIngreso).first()).toBeVisible();

    // Editar costo rampa 25 -> 45 (+20 => total 270.00)
    await form.gotoEdit(facturaId);
    await expect(page.locator('#id_cliente_search')).toHaveValue(seed.clientes.a.nombre);
    await form.setIngresoCost('rampa', 45);
    await page.locator('#motivo').fill('Ajuste de rampa E2E');
    await expect(page.getByTestId('invoice-total-summary')).toContainText('270.00');
    await form.submit();
    await expect(page).toHaveURL(new RegExp(`/facturas/${facturaId}$`));
    expect(await detail.statValue('Importe total')).toContain('270.00');

    // Eliminar lógicamente y confirmar que ya no aparece en listado
    await detail.deleteInvoice();
    await list.goto({ sort_by: 'nro_ingreso', search_term: nroIngreso });
    await expect(page.locator('table.data-table tbody')).toContainText('No se encontraron facturas');
  });

  test('FAC-002 Subtotal de tarjeta de ingreso no debe incluir salidas/almacenaje (verificación de etiqueta)', async ({ page }) => {
    const form = new FacturaFormPage(page);
    await form.gotoCreate();
    await form.setIngresoCost('balanza', 100);
    await form.addSalida('SAL-CHK', { balanza: 50 });
    await expect(page.getByTestId('invoice-total-summary')).toContainText('150.00');
    // Verificación estricta: la etiqueta dice "Subtotal costos de ingreso"
    // Si falla porque muestra 150.00 en vez de 100.00, queda documentado como hallazgo real.
    await expect(page.getByTestId('invoice-total')).toContainText('100.00');
  });
});
