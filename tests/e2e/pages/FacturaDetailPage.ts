import { expect, type Page } from '@playwright/test';

export class FacturaDetailPage {
  constructor(private readonly page: Page) {}

  async goto(id: number) {
    await this.page.goto(`/facturas/${id}`);
    await expect(this.page.getByRole('heading', { name: `Factura #${id}` })).toBeVisible();
  }

  currentId(): number {
    const match = this.page.url().match(/\/facturas\/(\d+)/);
    if (!match) throw new Error(`Not on invoice detail URL: ${this.page.url()}`);
    return Number(match[1]);
  }

  async statValue(label: string): Promise<string> {
    const card = this.page.locator('.stat').filter({ hasText: label }).first();
    return (await card.locator('strong').textContent())?.trim() ?? '';
  }

  async deleteInvoice() {
    this.page.once('dialog', d => d.accept());
    await this.page.getByRole('button', { name: /Eliminar factura/ }).click();
    await this.page.waitForURL(/\/facturas$/);
  }
}
