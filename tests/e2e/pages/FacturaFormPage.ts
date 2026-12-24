import { expect, type Page } from '@playwright/test';

export class FacturaFormPage {
  constructor(private readonly page: Page) {}

  async gotoCreate() {
    await this.page.goto('/facturas/create');
    await expect(this.page.getByRole('heading', { name: 'Nueva factura' })).toBeVisible();
  }

  async gotoEdit(id: number) {
    await this.page.goto(`/facturas/${id}/edit`);
    await expect(this.page.getByRole('heading', { name: `Editar factura #${id}` })).toBeVisible();
  }

  async selectCliente(query: string, matchText?: string) {
    const input = this.page.locator('#id_cliente_search');
    await input.click();
    await input.fill(query);
    const option = this.page.locator('#form-cliente-listbox [role="option"]').filter({ hasText: matchText || query }).first();
    await expect(option).toBeVisible();
    await option.click();
  }

  async setIngresoCost(key: string, value: string | number) {
    await this.page.getByTestId(`invoice-cost-${key}`).fill(String(value));
  }

  async addSalida(nroSalida: string, costs: Record<string, string | number> = {}) {
    await this.page.getByRole('button', { name: /Agregar salida/ }).click();
    const nroInputs = this.page.locator('input[name^="salidas["][name$="[nro_salida]"]');
    const idx = (await nroInputs.count()) - 1;
    await nroInputs.nth(idx).fill(nroSalida);
    for (const [key, val] of Object.entries(costs)) {
      await this.page.locator(`input[name="salidas[${idx}][costo_sal_${key}]"]`).fill(String(val));
    }
    return idx;
  }

  async addPago(monto: string | number, moneda: 'PEN' | 'USD' = 'PEN', tipoCambio?: string | number, notas?: string) {
    await this.page.getByRole('button', { name: /Agregar pago/ }).click();
    const montoInputs = this.page.locator('input[name^="pagos["][name$="[monto]"]');
    const idx = (await montoInputs.count()) - 1;
    await this.page.locator(`select[name="pagos[${idx}][moneda]"]`).selectOption(moneda);
    await montoInputs.nth(idx).fill(String(monto));
    if (moneda === 'USD' && tipoCambio !== undefined) {
      await this.page.locator(`#pago-tc-${idx}`).fill(String(tipoCambio));
    }
    if (notas) {
      await this.page.locator(`input[name="pagos[${idx}][notas]"]`).fill(notas);
    }
    return idx;
  }

  async generateAlmacenaje(
    inicio: string,
    fin: string,
    moneda: 'PEN' | 'USD' = 'PEN',
    tc?: string | number,
    compartido = false
  ) {
    await this.page.locator('#alm-inicio').fill(inicio);
    await this.page.locator('#alm-fin').fill(fin);
    await this.page.locator('#alm-moneda').selectOption(moneda);
    if (moneda === 'USD' && tc !== undefined) {
      await this.page.locator('#alm-tc').fill(String(tc));
    }
    const check = this.page.getByLabel('Usar inicio compartido entre períodos');
    if (compartido) {
      await check.check();
    } else {
      await check.uncheck();
    }
    await this.page.getByRole('button', { name: /Generar \/ actualizar períodos/ }).click();
  }

  async summaryTotal(): Promise<string> {
    return (await this.page.getByTestId('invoice-total-summary').textContent())?.trim() ?? '';
  }

  async summarySuggestedStatus(): Promise<string> {
    return (await this.page.getByTestId('invoice-status').textContent())?.trim() ?? '';
  }

  async submit() {
    await this.page.locator('.form-final-actions button.primary').click();
  }
}
