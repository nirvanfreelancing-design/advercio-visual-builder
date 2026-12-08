import { test, expect } from '@playwright/test';
import { addWidget, collectErrors, createPageWithDocument, newBuilderPage, publish } from './helpers';

test.describe.serial('interactive widgets', () => {
  let pageId = 0;

  test('adds news grid, tabs, form, accordion and counter in the editor', async ({ page }) => {
    const errors = collectErrors(page);
    pageId = await newBuilderPage(page);
    for (const w of ['news-grid', 'tabs', 'form', 'accordion', 'counter']) {
      await page.keyboard.press('Escape');
      await page.keyboard.press('Escape');
      await addWidget(page, w);
    }
    await expect(page.locator('[data-avb-type="news-grid"] .avb-server-preview')).toBeVisible();
    await expect(page.locator('[data-avb-type="form"] form')).toBeVisible();

    // Widget-internal responsive CSS (frontend.css media queries) follows the selected
    // device, not the editor window: the 50% Name/Email fields stack in Mobile mode.
    const fields = page.locator('[data-avb-type="form"] .avb-field');
    const stacked = async () => {
      const [a, b] = await fields.evaluateAll((els) => els.slice(0, 2).map((e) => e.getBoundingClientRect().top));
      return b > a;
    };
    expect(await stacked()).toBe(false);
    await page.click('.avb-toolbar [role="radio"][title^="Mobile"]');
    await expect.poll(stacked).toBe(true);
    await page.click('.avb-toolbar [role="radio"][title^="Desktop"]');
    await expect.poll(stacked).toBe(false);
    // A narrow editor *window* in Desktop mode must not trigger the phone rules either.
    await page.setViewportSize({ width: 760, height: 900 });
    await page.waitForTimeout(100);
    expect(await stacked()).toBe(false);
    await page.setViewportSize({ width: 1280, height: 720 });
    await publish(page);
    expect(errors).toEqual([]);
  });

  test('built-in widget rules follow custom breakpoints on the frontend', async ({ page, browser }) => {
    await page.goto('/wp-admin/admin.php?page=avb');
    await page.waitForFunction(() => !!window.avbAdminConfig);
    const setBreakpoints = (bps: Record<string, number> | null) =>
      page.evaluate(async (bps) => {
        const cfg = window.avbAdminConfig!;
        const headers = { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce };
        const current = await fetch(`${cfg.restUrl}settings`, { headers }).then((r) => r.json());
        const settings = { ...current, breakpoints: bps ?? { laptop: 1366, tablet: 1024, mobile: 767 } };
        const res = await fetch(`${cfg.restUrl}settings`, { method: 'POST', headers, body: JSON.stringify({ settings }) });
        if (!res.ok) throw new Error(`settings ${res.status}`);
      }, bps);
    const fieldsStackAt = async (width: number) => {
      const ctx = await browser.newContext({ viewport: { width, height: 900 } });
      const p = await ctx.newPage();
      await p.goto(`/?page_id=${pageId}`);
      const tops = await p.locator('form.avb-form .avb-field').evaluateAll((els) => els.slice(0, 2).map((e) => e.getBoundingClientRect().top));
      await ctx.close();
      return tops[1] > tops[0];
    };
    try {
      expect(await fieldsStackAt(700)).toBe(true); // default mobile breakpoint 767
      await setBreakpoints({ laptop: 1280, tablet: 900, mobile: 600 });
      expect(await fieldsStackAt(700)).toBe(false);
      expect(await fieldsStackAt(560)).toBe(true);
    } finally {
      await setBreakpoints(null);
    }
  });

  test('frontend tabs keyboard, accordion, and form validation + submission', async ({ browser }) => {
    const ctx = await browser.newContext();
    const p = await ctx.newPage();
    const errors = collectErrors(p);
    await p.goto(`/?page_id=${pageId}`);

    const tabs = p.locator('.avb-tabs [role="tab"]');
    await tabs.first().focus();
    await p.keyboard.press('ArrowRight');
    await expect(tabs.nth(1)).toHaveAttribute('aria-selected', 'true');
    await expect(tabs.nth(1)).toBeFocused();

    // Accordion is native <details>/<summary>: works with and without JavaScript.
    const item = p.locator('.avb-accordion details').nth(1);
    await expect(item).not.toHaveAttribute('open', /.*/);
    await item.locator('summary').click();
    await expect(item).toHaveAttribute('open', /.*/);

    const form = p.locator('form.avb-form');
    await form.locator('button[type="submit"]').click();
    await expect(form.locator('[aria-invalid="true"]').first()).toBeVisible();

    await p.waitForTimeout(2100); // the server rejects forms filled faster than 2 s as bots
    const inputs = form.locator('.avb-field input:not([type=hidden]):not([name=_avb_hp]), .avb-field textarea');
    for (let i = 0; i < (await inputs.count()); i++) {
      const el = inputs.nth(i);
      const type = await el.getAttribute('type');
      if (type === 'checkbox' || type === 'radio') await el.check();
      else await el.fill(type === 'email' ? 'tester@example.com' : 'Hello from e2e — नमस्ते');
    }
    await form.locator('button[type="submit"]').click();
    await expect(p.locator('.avb-form-status.is-success')).toBeVisible();
    await ctx.close();
    expect(errors).toEqual([]);
  });

  test('map loads Google only after the visitor clicks, and remembers it for the tab', async ({ page, browser }) => {
    const id = await createPageWithDocument(page, 'Map consent', {
      schemaVersion: 1,
      type: 'page',
      settings: {},
      elements: [
        { id: 'mapc1234', type: 'map', props: { address: 'Paris' }, style: {}, advanced: {}, children: [] },
        { id: 'mapc5678', type: 'map', props: { address: 'Lyon' }, style: {}, advanced: {}, children: [] },
      ],
    });
    const ctx = await browser.newContext();
    const google: string[] = [];
    await ctx.route(/google\.com/, (route) => {
      google.push(route.request().url());
      return route.fulfill({ status: 200, contentType: 'text/html', body: '<p>map</p>' });
    });
    const p = await ctx.newPage();
    await p.goto(`/?page_id=${id}`);
    await expect(p.locator('.avb-map-consent')).toHaveCount(2);
    await expect(p.locator('.avb-map-link').first()).toHaveAttribute('href', /google\.com\/maps\/search/);
    expect(google).toEqual([]);
    // One click loads every map on the page.
    await p.locator('.avb-map-load').first().click();
    await expect(p.locator('iframe.avb-map-frame')).toHaveCount(2);
    await expect(p.locator('iframe.avb-map-frame').first()).toHaveAttribute('src', /^https:\/\/maps\.google\.com\/maps\?q=Paris/);
    await expect.poll(() => google.length).toBeGreaterThan(0);
    // The choice holds for the rest of the browser session in this tab ...
    await p.reload();
    await expect(p.locator('iframe.avb-map-frame')).toHaveCount(2);
    await expect(p.locator('.avb-map-consent')).toHaveCount(0);
    // ... but a new tab asks again (sessionStorage is per tab).
    const other = await ctx.newPage();
    await other.goto(`/?page_id=${id}`);
    await expect(other.locator('.avb-map-consent')).toHaveCount(2);
    await ctx.close();
  });
});
