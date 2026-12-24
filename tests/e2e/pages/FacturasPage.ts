import { expect, type Page } from '@playwright/test';

export class FacturasPage {
  constructor(private readonly page: Page) {}

  async goto(params?: Record<string, string>) {
    const qs = params ? '?' + new URLSearchParams(params).toString() : '';
    await this.page.goto('/facturas' + qs);
    await expect(this.page.getByRole('heading', { name: 'Gestión de facturas' })).toBeVisible();
  }

  async selectSortBy(value: string) {
    await this.page.locator('#sort_by').selectOption(value);
  }

  async submitFilter() {
    await this.page.locator('form.filterbar').getByRole('button', { name: 'Buscar' }).click();
  }

  async selectClienteInFilter(query: string, optionText?: string) {
    await this.selectSortBy('cliente');
    const input = this.page.locator('#cliente_search');
    await input.click();
    await input.fill(query);
    const target = optionText || query;
    const option = this.page.locator('#cliente-listbox [role="option"]').filter({ hasText: target }).first();
    await expect(option).toBeVisible();
    await option.click();
  }

  row(text: string) {
    return this.page.locator('table.data-table tbody tr').filter({ hasText: text });
  }

  async startSelection(mode: 'pdf' | 'status') {
    const name = mode === 'pdf' ? /PDF múltiple/ : /Cambiar estado/;
    await this.page.getByRole('button', { name }).click();
    await expect(this.page.locator('.bulk-strip')).toBeVisible();
  }
}
