import { describe, expect, it } from 'vitest';
import { sanitizeHtml } from '../../src/editor/sanitize-html';

describe('sanitizeHtml (jsdom)', () => {
  it('removes scripts, event handlers and dangerous URLs', () => {
    const out = sanitizeHtml('<p onclick="x()">Hi <script>alert(1)</script><a href="javascript:alert(1)">l</a><img src="data:x" onerror="y()"></p><iframe src="https://e.com"></iframe>');
    expect(out).not.toMatch(/script|onclick|onerror|javascript|iframe|data:/i);
    expect(out).toContain('<p>Hi <a>l</a><img></p>');
  });

  it('keeps allowed formatting, safe links and unicode', () => {
    const html = '<p><strong>नमस्ते</strong> <em>world</em> <a href="https://example.com" target="_blank" rel="noopener">x</a> <a href="#top">t</a></p>';
    expect(sanitizeHtml(html)).toBe(html);
  });

  it('unwraps unknown tags but keeps their text', () => {
    expect(sanitizeHtml('<p><font color="red">red <b>bold</b></font></p>')).toBe('<p>red <b>bold</b></p>');
    expect(sanitizeHtml('<style>p{}</style><p style="color:red" class="k">a</p>')).toBe('<p class="k">a</p>');
  });
});
