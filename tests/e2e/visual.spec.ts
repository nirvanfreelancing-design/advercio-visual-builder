import { test, expect, type Page } from '@playwright/test';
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

/**
 * Text is rendered with fonts served by the test itself (Inter and Noto Sans
 * Devanagari subsets, see fixtures/fonts/README.md), not with whatever the machine resolves `sans-serif`
 * or the wp-admin system stack to. Without this the baselines differ between a
 * developer machine and the CI runner by their installed fonts alone.
 */
const DEVANAGARI = 'U+0900-097F,U+1CD0-1CFF,U+200C-200D,U+20B9,U+25CC,U+A8E0-A8FF';
const fontFaces = (
  [
    ['Inter-Regular', 400, 'normal', ''],
    ['Inter-SemiBold', 600, 'normal', ''],
    ['Inter-Bold', 700, 'normal', ''],
    ['Inter-Italic', 400, 'italic', ''],
    ['NotoSansDevanagari-Regular', 400, 'normal', DEVANAGARI],
    ['NotoSansDevanagari-SemiBold', 600, 'normal', DEVANAGARI],
    ['NotoSansDevanagari-Bold', 700, 'normal', DEVANAGARI],
  ] as const
)
  .map(([file, weight, style, range]) => {
    const data = readFileSync(new URL(`./fixtures/fonts/${file}.woff2`, import.meta.url)).toString('base64');
    return `@font-face{font-family:"AVB Visual Sans";font-weight:${weight};font-style:${style};${range ? `unicode-range:${range};` : ''}src:url(data:font/woff2;base64,${data}) format("woff2")}`;
  })
  .join('');

async function pinFonts(page: Page): Promise<void> {
  // The document root also gets a fixed base size, line height and weight, so text that
  // inherits them does not depend on the theme version (theme.json presets differ between
  // releases). Elements with their own typography keep it.
  await page.addStyleTag({
    content: `${fontFaces}*,*::before,*::after{font-family:"AVB Visual Sans"!important}.avb-root{font-size:16px;line-height:1.6;font-weight:400;letter-spacing:normal}`,
  });
  await page.evaluate(async () => {
    const specs = ['400 16px', '600 16px', '700 16px', 'italic 400 16px'];
    // Load both the Latin and the Devanagari faces of every weight before the screenshot.
    await Promise.all(specs.flatMap((f) => [document.fonts.load(`${f} "AVB Visual Sans"`, 'Aa'), document.fonts.load(`${f} "AVB Visual Sans"`, 'हि')]));
    await document.fonts.ready;
  });
}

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
    await pinFonts(page);
    // No horizontal overflow from long unbroken tokens.
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
    await expect(root.locator('.avb-el-vcard003')).toBeVisible({ visible: device !== 'mobile' });
    await expect(root).toHaveScreenshot(`frontend-${device}.png`);
    await ctx.close();
  });

  test(`editor canvas ${device}`, async ({ page }) => {
    // Wide enough that the 768 px tablet canvas plus its padding fits beside both
    // panels (at 1440 px it scrolls sideways and the inspector would end up in the
    // element screenshot), and tall enough that the canvas never scrolls.
    await page.setViewportSize({ width: 1600, height: 2200 });
    await page.goto(`/wp-admin/admin.php?page=avb-editor&post=${pageId}`);
    await expect(page.locator('[data-avb-id="vhead001"]')).toBeVisible();
    if (device !== 'desktop') {
      await page.click(`.avb-toolbar [role="radio"][title^="${device[0].toUpperCase()}${device.slice(1)}"]`);
    }
    await page.mouse.move(0, 0);
    await pinFonts(page);
    // The whole document must be visible inside the canvas scroller, not clipped by it.
    const fits = await page.evaluate(() => {
      const root = document.querySelector('.avb-canvas-viewport .avb-root')!.getBoundingClientRect();
      const box = document.querySelector('.avb-canvas-scroll')!.getBoundingClientRect();
      return root.left >= box.left && root.right <= box.right && root.top >= box.top && root.bottom <= box.bottom;
    });
    expect(fits).toBe(true);
    await expect(page.locator('.avb-canvas-viewport .avb-root')).toHaveScreenshot(`editor-${device}.png`);
  });
}
