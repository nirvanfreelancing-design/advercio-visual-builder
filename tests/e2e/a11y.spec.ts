import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { addWidget, createPageWithDocument, newBuilderPage, publish } from './helpers';

/**
 * Automated accessibility checks (axe-core, WCAG 2.0/2.1/2.2 A + AA rules).
 * Automated tools find only part of WCAG issues; this is not a full audit.
 */
const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

function summarise(violations: Awaited<ReturnType<AxeBuilder['analyze']>>['violations']): string[] {
  return violations.map((v) => `${v.id} (${v.impact}): ${v.nodes.length}× ${v.nodes.slice(0, 2).map((n) => n.target.join(' ')).join(' | ')}`);
}

async function scan(page: Page, include: string) {
  return (await new AxeBuilder({ page }).include(include).withTags(TAGS).analyze()).violations;
}

test('frontend widgets have no axe violations', async ({ page, browser }) => {
  const id = await newBuilderPage(page);
  for (const w of ['heading', 'text', 'button', 'tabs', 'accordion', 'form', 'news-grid', 'counter', 'icon-list', 'image', 'video', 'gallery', 'testimonial', 'pricing-table', 'countdown', 'social-icons', 'progress', 'table', 'faq', 'toggle', 'search', 'breadcrumbs']) {
    await page.keyboard.press('Escape');
    await page.keyboard.press('Escape');
    await addWidget(page, w);
  }
  await publish(page);
  const ctx = await browser.newContext();
  const visitor = await ctx.newPage();
  await visitor.goto(`/?page_id=${id}`);
  await visitor.waitForLoadState('networkidle');
  const violations = await scan(visitor, `.avb-doc-${id}`);
  expect(summarise(violations)).toEqual([]);
  await ctx.close();
});

test('visual fixture page (colours, contrast) has no axe violations', async ({ page, browser }) => {
  const doc = (await import('./fixtures/visual-document.json', { with: { type: 'json' } })).default;
  const id = await createPageWithDocument(page, 'A11y fixture', doc);
  const ctx = await browser.newContext();
  const visitor = await ctx.newPage();
  await visitor.goto(`/?page_id=${id}`);
  expect(summarise(await scan(visitor, `.avb-doc-${id}`))).toEqual([]);
  await ctx.close();
});

test('editor UI (toolbar, panels, inspector) has no axe violations', async ({ page }) => {
  await newBuilderPage(page);
  await addWidget(page, 'heading');
  await page.locator('[data-avb-type="heading"]').first().click();
  const results: string[] = [];
  for (const region of ['.avb-toolbar', '.avb-left', '.avb-inspector']) {
    results.push(...summarise(await scan(page, region)));
  }
  await page.click('[role="tab"]:has-text("Style")');
  results.push(...summarise(await scan(page, '.avb-inspector')));
  expect(results).toEqual([]);
});
