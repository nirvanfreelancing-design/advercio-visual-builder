/**
 * Minimal allow-list HTML sanitiser for content shown in the editor canvas.
 * (The server applies wp_kses_post on save; this protects the editing session.)
 */
const ALLOWED_TAGS = new Set(['P', 'BR', 'STRONG', 'B', 'EM', 'I', 'U', 'S', 'A', 'UL', 'OL', 'LI', 'BLOCKQUOTE', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'SPAN', 'SUB', 'SUP', 'CODE', 'PRE', 'MARK', 'SMALL', 'HR', 'IMG', 'FIGURE', 'FIGCAPTION', 'TABLE', 'THEAD', 'TBODY', 'TR', 'TH', 'TD', 'DIV']);
const ALLOWED_ATTRS: Record<string, string[]> = { A: ['href', 'target', 'rel', 'title'], IMG: ['src', 'alt', 'width', 'height', 'loading'], TH: ['scope', 'colspan', 'rowspan'], TD: ['colspan', 'rowspan'] };

function safeUrl(url: string): boolean {
  return /^(https?:|mailto:|tel:|#|\/)/i.test(url.trim());
}

export function sanitizeHtml(html: string): string {
  if (typeof DOMParser === 'undefined') return html.replace(/<[^>]*>/g, '');
  const doc = new DOMParser().parseFromString(`<div>${html}</div>`, 'text/html');
  const root = doc.body.firstElementChild as HTMLElement | null;
  if (!root) return '';
  const clean = (node: Element) => {
    for (const child of Array.from(node.children)) {
      if (!ALLOWED_TAGS.has(child.tagName)) {
        if (['SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'TEMPLATE'].includes(child.tagName)) child.remove();
        else {
          clean(child);
          child.replaceWith(...Array.from(child.childNodes));
        }
        continue;
      }
      const allowed = ALLOWED_ATTRS[child.tagName] ?? [];
      for (const attr of Array.from(child.attributes)) {
        const name = attr.name.toLowerCase();
        if (!allowed.includes(name) && name !== 'class') child.removeAttribute(attr.name);
        else if ((name === 'href' || name === 'src') && !safeUrl(attr.value)) child.removeAttribute(attr.name);
      }
      clean(child);
    }
  };
  clean(root);
  return root.innerHTML;
}

/** Plain text from HTML (used for inline editing of single-line fields). */
export function textOf(el: HTMLElement): string {
  return (el.innerText ?? el.textContent ?? '').replace(/\u00a0/g, ' ').replace(/\n{3,}/g, '\n\n').trimEnd();
}
