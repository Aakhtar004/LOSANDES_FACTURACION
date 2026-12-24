import { expect, type Page } from '@playwright/test';

export class LogsPage {
  constructor(private readonly page: Page) {}

  async goto(q?: string) {
    await this.page.goto(q ? `/logs?q=${encodeURIComponent(q)}` : '/logs');
    await expect(this.page.getByRole('heading', { name: 'Logs del sistema' })).toBeVisible();
  }

  rows() {
    return this.page.locator('table.data-table tbody tr');
  }
}
