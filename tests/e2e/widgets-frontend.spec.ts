import { test, expect } from '@playwright/test';
import { addWidget, collectErrors, newBuilderPage, publish } from './helpers';

test.describe.serial('interactive widgets', () => {
  let pageId = 0;

  test('adds news grid, tabs, form, accordion and counter in the editor', async ({ page }) => {
    const errors = collectErrors(page);
    pageId = await newBuilderPage(page);
    for (const w of ['news-grid', 'tabs', 'form', 'accordion', 'counter']) {
      await page.keyboard.press('Escape');
      await page.keyboard.press('Escape');
      await addWidget(page, w);
    }
    await expect(page.locator('[data-avb-type="news-grid"] .avb-server-preview')).toBeVisible();
    await expect(page.locator('[data-avb-type="form"] form')).toBeVisible();
    await publish(page);
    expect(errors).toEqual([]);
  });

  test('frontend tabs keyboard, accordion, and form validation + submission', async ({ browser }) => {
    const ctx = await browser.newContext();
    const p = await ctx.newPage();
    const errors = collectErrors(p);
    await p.goto(`/?page_id=${pageId}`);

    const tabs = p.locator('.avb-tabs [role="tab"]');
    await tabs.first().focus();
    await p.keyboard.press('ArrowRight');
    await expect(tabs.nth(1)).toHaveAttribute('aria-selected', 'true');
    await expect(tabs.nth(1)).toBeFocused();

    // Accordion is native <details>/<summary>: works with and without JavaScript.
    const item = p.locator('.avb-accordion details').nth(1);
    await expect(item).not.toHaveAttribute('open', /.*/);
    await item.locator('summary').click();
    await expect(item).toHaveAttribute('open', /.*/);

    const form = p.locator('form.avb-form');
    await form.locator('button[type="submit"]').click();
    await expect(form.locator('[aria-invalid="true"]').first()).toBeVisible();

    await p.waitForTimeout(2100); // the server rejects forms filled faster than 2 s as bots
    const inputs = form.locator('.avb-field input:not([type=hidden]):not([name=_avb_hp]), .avb-field textarea');
    for (let i = 0; i < (await inputs.count()); i++) {
      const el = inputs.nth(i);
      const type = await el.getAttribute('type');
      if (type === 'checkbox' || type === 'radio') await el.check();
      else await el.fill(type === 'email' ? 'tester@example.com' : 'Hello from e2e — नमस्ते');
    }
    await form.locator('button[type="submit"]').click();
    await expect(p.locator('.avb-form-status.is-success')).toBeVisible();
    await ctx.close();
    expect(errors).toEqual([]);
  });
});
