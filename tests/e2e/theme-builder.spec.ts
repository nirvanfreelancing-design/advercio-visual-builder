import { test, expect } from '@playwright/test';
import { COLUMN, addWidget, collectErrors, publish } from './helpers';

test('header template with server previews and an entire-site condition', async ({ page, browser }) => {
  const errors = collectErrors(page);
  const title = `E2E header ${Date.now()}`;
  await page.goto('/wp-admin/admin.php?page=avb');
  await expect(page.locator('.avba-table')).toBeVisible();
  await page.selectOption('#avba-new-type', 'header');
  await page.fill('#avba-new-title', title);
  await page.click('button:has-text("Create template")');
  await page.waitForSelector('.avb-editor');
  const id = await page.evaluate(() => window.avbEditorConfig!.postId);

  await page.click('.avb-canvas-empty button:has-text("2 columns")');
  const cols = page.locator(COLUMN);
  await cols.nth(0).click({ position: { x: 10, y: 10 } });
  await addWidget(page, 'site-title', 'site title');
  await cols.nth(1).click({ position: { x: 10, y: 10 } });
  await addWidget(page, 'nav-menu', 'menu');
  await expect(page.locator('[data-avb-type="site-title"] .avb-server-preview')).toBeVisible();
  await expect(page.locator('[data-avb-type="nav-menu"] .avb-server-preview')).toBeVisible();
  await publish(page);

  await page.goto('/wp-admin/admin.php?page=avb');
  const row = page.locator('tr', { hasText: title });
  await row.locator('button:has-text("Conditions")').click();
  await page.click('button:has-text("Add condition")');
  // Highest priority so this header wins deterministically over older ones.
  await page.click('button:has-text("Save conditions")');
  await expect(row).toContainText('Entire website');

  try {
    const anon = await browser.newContext();
    const p = await anon.newPage();
    await p.goto('/');
    await expect(p.locator('.avb-site-header')).toBeVisible();
    await anon.close();
  } finally {
    // Leave the site as we found it.
    await page.evaluate(async (tid) => {
      const cfg = window.avbAdminConfig!;
      await fetch(`${cfg.restUrl}templates/${tid}`, { method: 'DELETE', headers: { 'X-WP-Nonce': cfg.nonce } });
    }, id);
  }
  expect(errors).toEqual([]);
});
