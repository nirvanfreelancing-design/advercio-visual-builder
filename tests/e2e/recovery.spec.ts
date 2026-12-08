import { test, expect } from '@playwright/test';
import { addWidget, newBuilderPage, publish } from './helpers';

test('crash recovery offers unsaved local changes, and restoring is undoable', async ({ page }) => {
  const id = await newBuilderPage(page);
  await addWidget(page, 'counter');
  await addWidget(page, 'heading');
  await publish(page);

  await page.locator('[data-avb-type="counter"]').click();
  await page.keyboard.press('Delete');
  await page.waitForTimeout(800); // local mirror is debounced
  page.once('dialog', (d) => d.accept()); // "leave page with unsaved changes?"
  await page.goto(`/wp-admin/admin.php?page=avb-editor&post=${id}`);

  await expect(page.locator('.avb-modal')).toBeVisible();
  await page.click('.avb-modal button:has-text("Restore changes")');
  await expect(page.locator('[data-avb-type="counter"]')).toHaveCount(0);
  await page.keyboard.press('Control+z');
  await expect(page.locator('[data-avb-type="counter"]')).toHaveCount(1);
});

test('a stale save is refused with a conflict dialog (never overwrites silently)', async ({ page, context }) => {
  const id = await newBuilderPage(page);
  await addWidget(page, 'heading');
  await addWidget(page, 'text');
  await publish(page);

  const other = await context.newPage();
  await other.goto(`/wp-admin/admin.php?page=avb-editor&post=${id}`);
  await other.locator('[data-avb-type="heading"]').click();
  await other.keyboard.press('Control+d');
  await other.keyboard.press('Control+s');
  await expect(other.locator('.avb-save-status.is-saved')).toBeVisible();
  await other.close();

  await page.locator('[data-avb-type="text"]').click();
  await page.keyboard.press('Control+d');
  await page.keyboard.press('Control+s');
  await expect(page.locator('.avb-modal')).toContainText('changed elsewhere');
});
