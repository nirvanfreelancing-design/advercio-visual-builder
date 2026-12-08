import { test, expect } from '@playwright/test';
import { COLUMN, addWidget, collectErrors, createPageWithDocument, newBuilderPage, publish } from './helpers';

test.describe.serial('editor: build, style, undo, publish', () => {
  let postId = 0;
  let errors: string[] = [];

  test('builds a two-column layout with inline-edited Hindi/English heading', async ({ page }) => {
    errors = collectErrors(page);
    postId = await newBuilderPage(page);

    await page.click('.avb-canvas-empty button:has-text("2 columns")');
    const cols = page.locator(COLUMN);
    await expect(cols).toHaveCount(2);

    await cols.nth(0).click({ position: { x: 20, y: 20 } });
    await page.click('.avb-widget-tile button[data-widget="heading"]');
    const heading = page.locator('[data-avb-type="heading"]').first();
    await expect(cols.nth(0).locator('[data-avb-type="heading"]')).toHaveCount(1);

    await heading.locator('[data-avb-inline]').dblclick();
    await page.keyboard.press('Control+A');
    await page.keyboard.type('नमस्ते Advercio — Hindi & English heading');
    await page.keyboard.press('Enter');
    await expect(heading).toContainText('नमस्ते Advercio');

    // HTML5 drag and drop from the widget panel into column 2.
    await page.locator('.avb-widget-tile button[data-widget="button"]').dragTo(cols.nth(1), { targetPosition: { x: 60, y: 40 } });
    await expect(cols.nth(1).locator('[data-avb-type="button"]')).toHaveCount(1);

    await addWidget(page, 'text');
    await expect(page.locator('[data-avb-type="text"]')).toHaveCount(1);

    // Style colour, then undo / redo.
    await heading.click();
    await page.click('[role="tab"]:has-text("Style")');
    const field = page.locator('.avb-field:has(label:text-is("Text colour")) input.avb-input').first();
    await field.fill('#b91c1c');
    await field.press('Enter');
    await expect(heading).toHaveCSS('color', 'rgb(185, 28, 28)');
    await page.keyboard.press('Escape');
    await page.keyboard.press('Control+z');
    await expect(heading).not.toHaveCSS('color', 'rgb(185, 28, 28)');
    await page.keyboard.press('Control+Shift+z');
    await expect(heading).toHaveCSS('color', 'rgb(185, 28, 28)');

    // Mobile preview stacks the columns.
    await page.click('.avb-toolbar [role="radio"][title^="Mobile"]');
    await expect(async () => {
      const tops = await cols.evaluateAll((els) => els.map((e) => e.getBoundingClientRect().top));
      expect(tops[1]).toBeGreaterThan(tops[0]);
    }).toPass();
    await page.click('.avb-toolbar [role="radio"][title^="Desktop"]');

    await publish(page);
    expect(errors).toEqual([]);
  });

  test('renders the published page on the frontend', async ({ page }) => {
    const res = await page.goto(`/?page_id=${postId}`);
    expect(res?.status()).toBe(200);
    const heading = page.locator('.avb-w-heading').first();
    await expect(heading).toContainText('नमस्ते Advercio — Hindi & English heading');
    await expect(heading).toHaveCSS('color', 'rgb(185, 28, 28)');
    await expect(page.locator('.avb-w-button a')).toHaveCount(1);
  });

  test('reload shows the saved document without a false recovery prompt', async ({ page }) => {
    await page.goto(`/wp-admin/admin.php?page=avb-editor&post=${postId}`);
    await expect(page.locator('[data-avb-type="heading"]')).toBeVisible();
    await expect(page.locator('.avb-modal')).toHaveCount(0);
  });
});

test('keyboard: copy/paste, duplicate, delete and shortcuts dialog', async ({ page }) => {
  await newBuilderPage(page);
  await page.click('.avb-canvas-empty button:has-text("1 column")');
  // The inserted single-column section is selected, so click-to-add goes inside it.
  await page.click('.avb-widget-tile button[data-widget="heading"]');
  await expect(page.locator('.avb-root > [data-avb-type="container"] [data-avb-type="heading"]')).toHaveCount(1);
  const headings = page.locator('[data-avb-type="heading"]');
  await headings.first().click();
  await page.keyboard.press('Control+d');
  await expect(headings).toHaveCount(2);
  await page.keyboard.press('Control+c');
  await page.keyboard.press('Control+v');
  await expect(headings).toHaveCount(3);
  await page.keyboard.press('Delete');
  await expect(headings).toHaveCount(2);
  await page.keyboard.press('Control+z');
  await expect(headings).toHaveCount(3);
  await page.keyboard.press('?');
  await expect(page.locator('.avb-modal')).toContainText('Keyboard shortcuts');
  await page.keyboard.press('Escape');
  await expect(page.locator('.avb-modal')).toHaveCount(0);
});

test('tablet canvas is scaled to fit a narrow window, and selection still lines up', async ({ page }) => {
  const errors = collectErrors(page);
  await page.setViewportSize({ width: 1280, height: 800 });
  await newBuilderPage(page);
  await addWidget(page, 'heading');
  await page.click('.avb-toolbar [role="radio"][title^="Tablet"]');
  const scroller = page.locator('.avb-canvas-scroll');
  const frame = page.locator('.avb-canvas-frame');
  // The layout inside the canvas is the 768 px tablet layout (after the width transition).
  await expect.poll(() => frame.evaluate((f) => f.offsetWidth)).toBe(768);
  // No sideways scrolling; the whole 768 px device is visible, scaled down.
  await expect.poll(() => scroller.evaluate((s) => s.scrollWidth - s.clientWidth)).toBeLessThanOrEqual(0);
  const sBox = (await scroller.boundingBox())!;
  const fBox = (await frame.boundingBox())!;
  expect(fBox.x).toBeGreaterThanOrEqual(sBox.x);
  expect(fBox.x + fBox.width).toBeLessThanOrEqual(sBox.x + sBox.width + 0.5);
  expect(fBox.width).toBeLessThan(768);
  // Toolbar groups must not overlap at this width (the end group used to spill over the zoom buttons).
  const zoomIn = (await page.locator('.avb-zoom .avb-icon-btn').last().boundingBox())!;
  const undo = (await page.locator('.avb-toolbar-end .avb-icon-btn').first().boundingBox())!;
  expect(undo.x).toBeGreaterThanOrEqual(zoomIn.x + zoomIn.width);
  const label = await page.locator('.avb-zoom-value').innerText();
  expect(parseInt(label, 10)).toBeLessThan(100);
  // Clicking the scaled heading selects it, and the selection box matches it.
  const heading = page.locator('[data-avb-type="heading"]').first();
  await page.keyboard.press('Escape');
  await heading.click();
  const hBox = (await heading.boundingBox())!;
  const sel = (await page.locator('.avb-box--selected.is-primary').boundingBox())!;
  expect(Math.abs(sel.x - hBox.x)).toBeLessThan(2);
  expect(Math.abs(sel.width - hBox.width)).toBeLessThan(2);
  // A wide window needs no scaling.
  await page.setViewportSize({ width: 1700, height: 900 });
  await expect(page.locator('.avb-zoom-value')).toHaveText('100%');
  expect(errors).toEqual([]);
});

test("canvas uses the theme's global styles, the editor UI does not", async ({ page, browser }) => {
  const errors = collectErrors(page);
  const id = await createPageWithDocument(page, 'Theme styles', {
    schemaVersion: 1,
    type: 'page',
    settings: {},
    elements: [{ id: 'thstext1', type: 'text', props: { content: '<p>Body copy</p>' }, style: {}, advanced: {}, children: [] }],
  });
  const ctx = await browser.newContext();
  const front = await ctx.newPage();
  await front.goto(`/?page_id=${id}`);
  const frontFont = await front.locator('.avb-el-thstext1 p').evaluate((p) => getComputedStyle(p).fontFamily);
  await ctx.close();

  await page.goto(`/wp-admin/admin.php?page=avb-editor&post=${id}`);
  await page.waitForSelector('.avb-editor');
  const canvasFont = await page.locator('[data-avb-id="thstext1"] p').evaluate((p) => getComputedStyle(p).fontFamily);
  expect(canvasFont).toBe(frontFont);
  // The theme's body font must not leak into the editor chrome.
  const uiFont = await page.locator('.avb-toolbar').evaluate((t) => getComputedStyle(t).fontFamily);
  expect(uiFont).not.toBe(frontFont);
  expect(errors).toEqual([]);
});

test("classic theme: the canvas uses the theme's style.css, the editor UI does not", async ({ page, browser }) => {
  const activate = async (slug: string) => {
    await page.goto('/wp-admin/themes.php');
    const href = await page.locator(`a.activate[href*="stylesheet=${slug}&"]`).first().getAttribute('href');
    await page.goto(new URL(href!, page.url()).toString());
    await expect(page.locator('.theme.active')).toHaveAttribute('data-slug', slug);
  };
  // On a multisite network a site can only activate network-enabled themes.
  const networkToggle = async (slug: string, action: 'enable' | 'disable') => {
    await page.goto('/wp-admin/network/themes.php');
    const link = page.locator(`tr[data-slug="${slug}"] .${action} a`);
    if (await link.count()) {
      // Not followed: the redirect after this action loops under PHP's built-in server.
      const res = await page.request.get(new URL((await link.first().getAttribute('href'))!, page.url()).toString(), { maxRedirects: 0 });
      expect(res.status()).toBe(302);
      return true;
    }
    return false;
  };
  await page.goto('/wp-admin/');
  const multisite = await page.evaluate(() => document.body.classList.contains('multisite') || !!document.querySelector('#wp-admin-bar-my-sites'));
  const enabledHere = multisite ? await networkToggle('avb-classic-test', 'enable') : false;
  try {
    await activate('avb-classic-test');
    const id = await createPageWithDocument(page, 'Classic theme styles', {
      schemaVersion: 1,
      type: 'page',
      settings: {},
      elements: [{ id: 'clsthem1', type: 'text', props: { content: '<p>Body copy <a href="#x">link</a></p>' }, style: {}, advanced: {}, children: [] }],
    });
    const read = (p: import('@playwright/test').Page, sel: string) =>
      p.locator(sel).evaluate((el) => {
        const cs = getComputedStyle(el);
        return { font: cs.fontFamily, link: getComputedStyle(el.querySelector('a')!).textDecorationLine };
      });
    const ctx = await browser.newContext();
    const front = await ctx.newPage();
    await front.goto(`/?page_id=${id}`);
    const onFront = await read(front, '.avb-el-clsthem1 p');
    await ctx.close();
    expect(onFront.font).toContain('AVB Classic'); // the theme's font, not the builder default
    expect(onFront.link).toBe('underline');

    await page.goto(`/wp-admin/admin.php?page=avb-editor&post=${id}`);
    await page.waitForSelector('.avb-editor');
    expect(await read(page, '[data-avb-id="clsthem1"] p')).toEqual(onFront);
    // The @font-face was hoisted out of @scope and its relative url() made absolute, so the font loads.
    await expect.poll(() => page.evaluate(() => document.fonts.check('16px "AVB Classic"') && [...document.fonts].some((f) => f.family.replace(/"/g, '') === 'AVB Classic' && f.status === 'loaded'))).toBe(true);
    expect(await page.locator('.avb-toolbar').evaluate((t) => getComputedStyle(t).fontFamily)).not.toBe(onFront.font);
  } finally {
    await activate('twentytwentyfive');
    if (enabledHere) await networkToggle('avb-classic-test', 'disable');
  }
});
