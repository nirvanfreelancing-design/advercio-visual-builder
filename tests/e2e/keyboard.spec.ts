import { test, expect, type Page } from '@playwright/test';
import { collectErrors, newBuilderPage } from './helpers';

// Builds, edits and saves a page with the keyboard only (after opening a new page).
// Automated: it shows that the flow is possible and that focus is never lost; it is
// not a substitute for a manual screen-reader audit (see DEVELOPMENT_STATUS.md).
test('keyboard only: insert, rename inline, duplicate, undo, inspector, save', async ({ page }) => {
  const errors = collectErrors(page);
  const id = await newBuilderPage(page);
  const active = () => page.evaluate(() => {
    const a = document.activeElement as HTMLElement;
    return { tag: a.tagName, label: a.getAttribute('aria-label') ?? a.textContent?.trim() ?? '', nav: a.classList.contains('avb-nav-label'), inInspector: !!a.closest('.avb-inspector') };
  });
  const visibleFocus = () => page.evaluate(() => {
    const cs = getComputedStyle(document.activeElement as HTMLElement);
    return (cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) > 0) || cs.boxShadow !== 'none';
  });
  const headings = page.locator('.avb-canvas-scroll [data-avb-type="heading"]');

  await page.keyboard.press('Control+Shift+E');
  await expect.poll(async () => (await active()).label).toBe('Search widgets');
  await page.keyboard.type('heading');
  await page.keyboard.press('Tab');
  expect((await active()).label).toContain('Heading');
  expect(await visibleFocus()).toBe(true);
  await page.keyboard.press('Enter');
  await expect(headings).toHaveCount(1);

  await page.keyboard.press('Control+Shift+L');
  await expect.poll(async () => (await active()).nav).toBe(true);
  expect(await visibleFocus()).toBe(true);

  // Enter edits the heading text in place; Enter again commits and focus returns to the tree.
  await page.keyboard.press('Enter');
  await expect(headings.first().locator('.is-inline-editing')).toBeVisible();
  await page.keyboard.type('Keyboard title');
  await page.keyboard.press('Enter');
  await expect(headings.first()).toContainText('Keyboard title');
  await expect.poll(async () => (await active()).nav).toBe(true);

  // Escape cancels and also returns focus.
  await page.keyboard.press('Enter');
  await page.keyboard.type('discarded');
  await page.keyboard.press('Escape');
  await expect(headings.first()).toContainText('Keyboard title');
  await expect.poll(async () => (await active()).nav).toBe(true);

  await page.keyboard.press('Control+d');
  await expect(headings).toHaveCount(2);
  await page.keyboard.press('Control+z');
  await expect(headings).toHaveCount(1);

  // The inspector is reachable with Tab from the tree.
  await press(page, 'Tab', 20, async () => (await active()).inInspector);

  await page.keyboard.press('Control+s');
  await expect(page.locator('.avb-save-status')).toContainText(/saved/i);
  const saved = await page.evaluate(async (id) => {
    const cfg = window.avbEditorConfig!;
    return fetch(`${cfg.restUrl}documents/${id}`, { headers: { 'X-WP-Nonce': cfg.nonce } }).then((r) => r.json());
  }, id);
  expect(JSON.stringify(saved)).toContain('Keyboard title');
  expect(errors).toEqual([]);
});

async function press(page: Page, key: string, max: number, done: () => Promise<boolean>): Promise<void> {
  for (let i = 0; i < max; i++) {
    await page.keyboard.press(key);
    if (await done()) return;
  }
  throw new Error(`Focus did not reach the target within ${max} presses of ${key}`);
}
