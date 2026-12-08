import { test, expect, type Page } from '@playwright/test';
import { addWidget, collectErrors, createPageWithDocument, newBuilderPage } from './helpers';

// Right-to-left layout and keyboard behaviour on the frontend. The test site has no
// RTL language pack, so the document is switched with dir="rtl" on <html>, which is
// what WordPress outputs for an RTL locale (language_attributes()).
test.describe('right-to-left frontend', () => {
  let pageId = 0;

  test.beforeAll(async ({ browser }) => {
    const ctx = await browser.newContext({ storageState: 'test-results/.auth/admin.json' });
    const page = await ctx.newPage();
    const el = (id: string, type: string, props: Record<string, unknown> = {}) => ({ id, type, props, style: {}, advanced: {}, children: [] });
    pageId = await createPageWithDocument(page, 'RTL check', {
      schemaVersion: 1,
      type: 'page',
      settings: {},
      elements: [el('rtlprice', 'pricing-table'), el('rtltabs1', 'tabs', {
          // Three tabs: with two, "previous" and "next" from the first tab reach the same tab.
          items: ['One', 'Two', 'Three'].map((title, i) => ({ _id: `t${i}`, title, content: `<p>${title}</p>` })),
        }), el('rtlcar01', 'carousel')],
    });
    await ctx.close();
  });

  async function openRtl(page: Page): Promise<void> {
    await page.addInitScript(() => {
      document.addEventListener('readystatechange', () => document.documentElement.setAttribute('dir', 'rtl'), { once: true });
    });
    await page.goto(`/?page_id=${pageId}`);
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  }

  test('tabs: arrow keys follow the visual order', async ({ browser }) => {
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    const errors = collectErrors(page);
    await openRtl(page);
    const tabs = page.locator('.avb-tabs [role="tab"]');
    const [first, second] = await tabs.evaluateAll((els) => els.slice(0, 2).map((e) => e.getBoundingClientRect().left));
    expect(second).toBeLessThan(first); // the second tab is to the left of the first
    await tabs.first().focus();
    await page.keyboard.press('ArrowLeft');
    await expect(tabs.nth(1)).toHaveAttribute('aria-selected', 'true');
    await page.keyboard.press('ArrowRight');
    await expect(tabs.first()).toHaveAttribute('aria-selected', 'true');
    expect(errors).toEqual([]);
    await ctx.close();
  });

  test('carousel: arrows, keys and dots move in the right direction', async ({ browser }) => {
    const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
    const page = await ctx.newPage();
    const errors = collectErrors(page);
    await openRtl(page);
    const track = page.locator('.avb-carousel-track');
    // Index of the slide aligned to the track's inline start (right), once scrolling ends.
    // Polling the final position matters: dots also pass through the slides in between.
    const aligned = () =>
      track.evaluate((t) => {
        const r = t.getBoundingClientRect();
        return Array.from(t.children).findIndex((c) => Math.abs(c.getBoundingClientRect().right - r.right) < 2);
      });
    const settlesOn = (i: number) => expect.poll(aligned).toBe(i);
    await settlesOn(0);
    await page.locator('.avb-carousel-next').click();
    await settlesOn(1);
    expect(await track.evaluate((t) => t.scrollLeft)).toBeLessThan(0); // RTL scrolls towards negative values
    await page.locator('.avb-carousel-prev').click();
    await settlesOn(0);
    await track.focus();
    await page.keyboard.press('ArrowLeft'); // visually forward in RTL
    await settlesOn(1);
    await page.keyboard.press('ArrowRight');
    await settlesOn(0);
    const dots = page.locator('.avb-carousel-dots button');
    await dots.nth(2).click();
    await settlesOn(2);
    await expect(dots.nth(2)).toHaveAttribute('aria-current', 'true');
    // Arrow buttons: "previous" sits at the inline start (right).
    const prevBox = (await page.locator('.avb-carousel-prev').boundingBox())!;
    const nextBox = (await page.locator('.avb-carousel-next').boundingBox())!;
    expect(prevBox.x).toBeGreaterThan(nextBox.x);
    expect(errors).toEqual([]);
    await ctx.close();
  });

  test('pricing badge stays centred', async ({ browser }) => {
    const ctx = await browser.newContext();
    const page = await ctx.newPage();
    await openRtl(page);
    const card = (await page.locator('.avb-pricing-card').boundingBox())!;
    const badge = (await page.locator('.avb-pricing-card .avb-badge').boundingBox())!;
    expect(Math.abs(badge.x + badge.width / 2 - (card.x + card.width / 2))).toBeLessThan(1.5);
    await ctx.close();
  });

  // The editor in a right-to-left admin (WordPress sets dir="rtl" and body.rtl for an RTL user locale).
  test('editor: mirrored panels, aligned selection and toolbar, fitted tablet canvas', async ({ page }) => {
    const errors = collectErrors(page);
    await page.addInitScript(() =>
      document.addEventListener('readystatechange', () => {
        document.documentElement.dir = 'rtl';
        document.body?.classList.add('rtl');
      }, { once: true }),
    );
    await page.setViewportSize({ width: 1440, height: 900 });
    await newBuilderPage(page);
    await addWidget(page, 'heading');
    const rail = (await page.locator('.avb-rail').boundingBox())!;
    const canvas = (await page.locator('.avb-canvas-scroll').boundingBox())!;
    expect(rail.x).toBeGreaterThan(canvas.x); // the panel rail is on the right
    const heading = page.locator('.avb-canvas-scroll [data-avb-type="heading"]').first();
    const check = async () => {
      await heading.click();
      const el = (await heading.boundingBox())!;
      const box = (await page.locator('.avb-box--selected.is-primary').boundingBox())!;
      const bar = (await page.locator('.avb-el-toolbar').boundingBox())!;
      expect(Math.abs(box.x - el.x)).toBeLessThan(2);
      expect(Math.abs(box.width - el.width)).toBeLessThan(2);
      // The element toolbar is anchored to the inline start (right edge).
      expect(Math.abs(bar.x + bar.width - (el.x + el.width))).toBeLessThan(2);
    };
    await check();
    await page.click('.avb-toolbar [role="radio"][title^="Tablet"]');
    await expect.poll(() => page.locator('.avb-canvas-frame').evaluate((f) => f.offsetWidth)).toBe(768);
    await check();
    await page.setViewportSize({ width: 1200, height: 900 });
    const scroller = page.locator('.avb-canvas-scroll');
    await expect.poll(() => scroller.evaluate((s) => s.scrollWidth - s.clientWidth)).toBeLessThanOrEqual(0);
    const frame = (await page.locator('.avb-canvas-frame').boundingBox())!;
    const sBox = (await scroller.boundingBox())!;
    expect(frame.x).toBeGreaterThanOrEqual(sBox.x - 0.5);
    expect(frame.x + frame.width).toBeLessThanOrEqual(sBox.x + sBox.width + 0.5);
    await check();
    expect(errors).toEqual([]);
  });
});
