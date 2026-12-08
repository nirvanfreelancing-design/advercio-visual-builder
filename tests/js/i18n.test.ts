import { afterEach, describe, expect, it, vi } from 'vitest';
import { __ } from '../../src/shared/i18n';

// Script translations (wp_set_script_translations) are registered under the plugin's
// text domain, so every lookup must pass it. Mocked wp.i18n; the PHP side that loads
// the JSON file is covered by tests/php/Integration/TranslationTest.php.
describe('i18n', () => {
  afterEach(() => {
    delete (globalThis as { wp?: unknown }).wp;
  });

  it('looks strings up in the plugin text domain', () => {
    const spy = vi.fn((text: string, domain?: string) => (domain === 'advercio-visual-builder' && text === 'Undo' ? 'Rückgängig' : text));
    (globalThis as { wp?: unknown }).wp = { i18n: { __: spy, sprintf: vi.fn() } };
    expect(__('Undo')).toBe('Rückgängig');
    expect(spy).toHaveBeenCalledWith('Undo', 'advercio-visual-builder');
  });

  it('returns the source string without wp.i18n', () => {
    expect(__('Undo')).toBe('Undo');
  });
});
