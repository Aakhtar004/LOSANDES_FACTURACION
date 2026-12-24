import { expect, type Page } from '@playwright/test';

export class DashboardPage {
  constructor(private readonly page: Page) {}

  async goto() {
    await this.page.goto('/dashboard');
    await expect(this.page.getByRole('heading', { name: 'Panel de control' })).toBeVisible();
  }

  async statValue(label: string): Promise<string> {
    const escaped = label.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const card = this.page.locator('.stat').filter({
      has: this.page.locator('label', { hasText: new RegExp(`^${escaped}$`) }),
    });
    return (await card.locator('strong').textContent())?.trim() ?? '';
  }
}
