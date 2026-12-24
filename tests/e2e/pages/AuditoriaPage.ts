import { expect, type Page } from '@playwright/test';

export class AuditoriaPage {
  constructor(private readonly page: Page) {}

  async goto(params?: Record<string, string>) {
    const qs = params ? '?' + new URLSearchParams(params).toString() : '';
    await this.page.goto('/auditoria' + qs);
    await expect(this.page.getByTestId('audit-page')).toBeVisible();
  }

  events() {
    return this.page.getByTestId('audit-event');
  }

  async filterBy(opts: { q?: string; tipo?: string; desde?: string; hasta?: string }) {
    if (opts.q !== undefined) await this.page.locator('#audit-q').fill(opts.q);
    if (opts.tipo !== undefined) await this.page.locator('select[name="tipo"]').selectOption(opts.tipo);
    if (opts.desde !== undefined) await this.page.locator('input[name="desde"]').fill(opts.desde);
    if (opts.hasta !== undefined) await this.page.locator('input[name="hasta"]').fill(opts.hasta);
    await this.page.getByTestId('audit-filter-submit').click();
  }
}
