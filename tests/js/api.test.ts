import { describe, expect, it } from 'vitest';
import { joinRestUrl } from '../../src/shared/api';

describe('joinRestUrl', () => {
  it('works with pretty permalinks', () => {
    expect(joinRestUrl('https://x.test/wp-json/avb/v1/', 'lookup?kind=menu&search=a')).toBe('https://x.test/wp-json/avb/v1/lookup?kind=menu&search=a');
    expect(joinRestUrl('https://x.test/wp-json/avb/v1/', '/documents/5')).toBe('https://x.test/wp-json/avb/v1/documents/5');
  });
  it('works with plain permalinks (?rest_route=)', () => {
    expect(joinRestUrl('https://x.test/index.php?rest_route=/avb/v1/', 'lookup?kind=menu&search=a')).toBe('https://x.test/index.php?rest_route=/avb/v1/lookup&kind=menu&search=a');
    expect(joinRestUrl('https://x.test/index.php?rest_route=/avb/v1/', 'settings')).toBe('https://x.test/index.php?rest_route=/avb/v1/settings');
  });
});
