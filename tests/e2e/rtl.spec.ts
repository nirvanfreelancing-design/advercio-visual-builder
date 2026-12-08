import { test, expect, type Page } from '@playwright/test';
import { collectErrors, createPageWithDocument } from './helpers';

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
});
