import { expect, type Page } from '@playwright/test';
import { appendFileSync, mkdirSync } from 'node:fs';

/** Pages created by the tests, deleted by cleanup.teardown.ts after the run. */
export const CREATED_FILE = 'test-results/.created-pages';

export function trackCreated(id: number): void {
  mkdirSync('test-results', { recursive: true });
  appendFileSync(CREATED_FILE, `${id}\n`);
}

export const COLUMN = '.avb-root > [data-avb-type="container"] .avb-container-inner > [data-avb-type="container"]';

/** Console errors that come from the sandbox network, not from the plugin. */
const IGNORED = [/ERR_TUNNEL/, /gravatar/i, /ERR_NAME_NOT_RESOLVED/];

export function collectErrors(page: Page): string[] {
  const errors: string[] = [];
  page.on('pageerror', (e) => errors.push(`pageerror: ${e.message}`));
  page.on('console', (m) => {
    if (m.type() === 'error' && !IGNORED.some((r) => r.test(m.text()))) errors.push(`console: ${m.text()} @ ${m.location().url}`);
  });
  return errors;
}

/** Opens a fresh builder page via the admin "New page" link. */
export async function newBuilderPage(page: Page): Promise<number> {
  await page.goto('/wp-admin/admin.php?page=avb');
  await page.click('text=New page with Advercio');
  await page.waitForSelector('.avb-editor');
  const id = await page.evaluate(() => window.avbEditorConfig!.postId);
  trackCreated(id);
  return id;
}

/** Creates and publishes a builder page from a document through the REST API. */
export async function createPageWithDocument(page: Page, title: string, document: unknown): Promise<number> {
  await page.goto('/wp-admin/admin.php?page=avb');
  await page.waitForFunction(() => !!window.avbAdminConfig);
  const id = await page.evaluate(
    async ({ title, document }) => {
      const cfg = window.avbAdminConfig!;
      const headers = { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce };
      const created = await fetch(`${cfg.wpRestUrl}wp/v2/pages`, { method: 'POST', headers, body: JSON.stringify({ title, status: 'draft' }) }).then((r) => r.json());
      const res = await fetch(`${cfg.restUrl}documents/${created.id}`, { method: 'POST', headers, body: JSON.stringify({ document, status: 'publish', force: true }) });
      if (!res.ok) throw new Error(`save failed ${res.status}: ${await res.text()}`);
      return created.id as number;
    },
    { title, document },
  );
  trackCreated(id);
  return id;
}

export async function publish(page: Page): Promise<void> {
  await page.click('.avb-save-group button:has-text("Publish"), .avb-save-group button:has-text("Update")');
  await expect(page.locator('.avb-save-status.is-saved')).toBeVisible({ timeout: 10_000 });
}

export async function addWidget(page: Page, type: string, search = type.replace(/-/g, ' ')): Promise<void> {
  await page.fill('.avb-search input', search);
  await page.click(`.avb-widget-tile button[data-widget="${type}"]`);
  await page.fill('.avb-search input', '');
}
