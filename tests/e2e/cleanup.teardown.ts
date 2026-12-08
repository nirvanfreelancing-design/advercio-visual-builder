import { test as teardown, expect } from '@playwright/test';
import { existsSync, readFileSync, rmSync } from 'node:fs';
import { CREATED_FILE } from './helpers';

/**
 * Runs after every project that depends on `setup` and permanently deletes the
 * pages the tests created (recorded by trackCreated in helpers.ts). Set
 * AVB_E2E_KEEP=1 to keep them for inspection.
 */
teardown('delete pages created by the tests', async ({ page }) => {
  if (process.env.AVB_E2E_KEEP || !existsSync(CREATED_FILE)) return;
  const ids = Array.from(new Set(readFileSync(CREATED_FILE, 'utf8').split('\n').map(Number).filter((n) => n > 0)));
  await page.goto('/wp-admin/admin.php?page=avb');
  await page.waitForFunction(() => !!window.avbAdminConfig);
  const failed = await page.evaluate(async (ids) => {
    const cfg = window.avbAdminConfig!;
    const bad: string[] = [];
    for (const id of ids) {
      // The REST base can be `…/?rest_route=/` (no pretty permalinks), so add the query with the right separator.
      const url = `${cfg.wpRestUrl}wp/v2/pages/${id}`;
      const res = await fetch(`${url}${url.includes('?') ? '&' : '?'}force=true`, { method: 'DELETE', headers: { 'X-WP-Nonce': cfg.nonce } });
      if (res.ok) continue;
      const body = (await res.json().catch(() => ({}))) as { code?: string };
      // Only a page that no longer exists counts as done.
      if (!(res.status === 404 && body.code === 'rest_post_invalid_id')) bad.push(`${id}: ${res.status} ${body.code ?? ''}`);
    }
    return bad;
  }, ids);
  expect(failed).toEqual([]);
  rmSync(CREATED_FILE, { force: true });
});
