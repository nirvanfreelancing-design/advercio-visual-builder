import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { createPageWithDocument } from './helpers';

/**
 * Visual regression of the SAME document on the frontend and in the editor
 * canvas at each device width. Baselines are environment-specific (see
 * TESTING.md); never regenerate them just to make a failing run pass.
 */
const doc = JSON.parse(readFileSync(new URL('./fixtures/visual-document.json', import.meta.url), 'utf8'));

const viewports = {
  desktop: { width: 1440, height: 900 },
  tablet: { width: 820, height: 1180 },
  mobile: { width: 390, height: 844 },
} as const;

let pageId = 0;

test.beforeAll(async ({ browser }) => {
  const ctx = await browser.newContext({ storageState: 'test-results/.auth/admin.json' });
  const page = await ctx.newPage();
  pageId = await createPageWithDocument(page, 'Visual regression fixture', doc);
  await ctx.close();
});

for (const [device, viewport] of Object.entries(viewports)) {
  test(`frontend ${device}`, async ({ browser }) => {
    const ctx = await browser.newContext({ viewport }); // anonymous visitor
    const page = await ctx.newPage();
    await page.goto(`/?page_id=${pageId}`);
    // Site chrome (theme or builder header/footer) varies per site and shifts the
    // document by fractional pixels; hide it so only the document is compared.
    await page.addStyleTag({ content: '.wp-site-blocks > header, .wp-site-blocks > footer, .avb-site-header, .avb-site-footer, #wpadminbar { display: none !important; }' });
    const root = page.locator(`.avb-doc-${pageId}`);
    await expect(root).toBeVisible();
    await page.evaluate(() => document.fonts.ready);
    // No horizontal overflow from long unbroken tokens.
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
    await expect(root.locator('.avb-el-vcard003')).toBeVisible({ visible: device !== 'mobile' });
    await expect(root).toHaveScreenshot(`frontend-${device}.png`);
    await ctx.close();
  });

  test(`editor canvas ${device}`, async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 2200 }); // tall enough that the canvas never scrolls
    await page.goto(`/wp-admin/admin.php?page=avb-editor&post=${pageId}`);
    await expect(page.locator('[data-avb-id="vhead001"]')).toBeVisible();
    if (device !== 'desktop') {
      await page.click(`.avb-toolbar [role="radio"][title^="${device[0].toUpperCase()}${device.slice(1)}"]`);
    }
    await page.mouse.move(0, 0);
    await page.evaluate(() => document.fonts.ready);
    await expect(page.locator('.avb-canvas-viewport .avb-root')).toHaveScreenshot(`editor-${device}.png`);
  });
}
