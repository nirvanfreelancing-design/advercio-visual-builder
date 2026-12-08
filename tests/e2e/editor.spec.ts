import { test, expect } from '@playwright/test';
import { COLUMN, addWidget, collectErrors, newBuilderPage, publish } from './helpers';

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
