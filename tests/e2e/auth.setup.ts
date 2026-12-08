import { test as setup, expect } from '@playwright/test';

setup('log in as administrator', async ({ page }) => {
  await page.goto('/wp-login.php');
  await page.fill('#user_login', process.env.AVB_E2E_USER ?? 'admin');
  await page.fill('#user_pass', process.env.AVB_E2E_PASS ?? 'admin');
  await page.click('#wp-submit');
  await expect(page).toHaveURL(/wp-admin/);
  await page.context().storageState({ path: 'test-results/.auth/admin.json' });
});
