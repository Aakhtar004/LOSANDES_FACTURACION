import { expect, type Page } from '@playwright/test';

export class ClientesPage {
  constructor(private readonly page: Page) {}

  async goto() {
    await this.page.goto('/clientes');
    await expect(this.page.getByRole('heading', { name: 'Clientes' })).toBeVisible();
  }

  async gotoCreate() {
    await this.page.goto('/clientes/create');
    await expect(this.page.getByRole('heading', { name: 'Datos del cliente' })).toBeVisible();
  }

  async search(term: string, sortBy?: 'nombre_cliente' | 'created_at') {
    await this.page.locator('#search_term').fill(term);
    if (sortBy) {
      await this.page.locator('#sort_by').selectOption(sortBy);
    }
    await this.page.locator('form.filterbar').getByRole('button', { name: 'Buscar' }).click();
  }

  async fillAndSubmit(ruc: string, nombre: string) {
    await this.page.locator('#ruc_cliente').fill(ruc);
    await this.page.locator('input[name="nombre_cliente"]').fill(nombre);
    await this.page.locator('form').filter({ has: this.page.locator('#ruc_cliente') }).locator('button[type="submit"], button:not([type])').click();
  }

  row(text: string) {
    return this.page.locator('table.data-table tbody tr').filter({ hasText: text });
  }
}
