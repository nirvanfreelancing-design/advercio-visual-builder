/**
 * Builds languages/advercio-visual-builder.pot from the PHP and TypeScript sources.
 *
 *   node scripts/make-pot.mjs          write the file
 *   node scripts/make-pot.mjs --check  exit 1 if the committed file is out of date
 *
 * Why not `wp i18n make-pot`: it cannot parse TypeScript, and in the minified
 * bundles the `__()` wrapper is renamed. Strings from src/editor and src/admin
 * are therefore referenced as assets/editor.js and assets/admin.js, the files
 * WordPress loads, so `wp i18n make-json` produces the JSON translations that
 * wp_set_script_translations() looks for.
 */
import { readdirSync, readFileSync, writeFileSync, existsSync, mkdirSync } from 'node:fs';
import { join, relative, sep } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = fileURLToPath(new URL('..', import.meta.url));
const DOMAIN = 'advercio-visual-builder';
const OUT = join(root, 'languages', `${DOMAIN}.pot`);

/** Argument roles per PHP function: msgid, plural, context, domain (index into args). */
const PHP_FUNCS = {
  __: { id: 0, domain: 1 },
  _e: { id: 0, domain: 1 },
  esc_html__: { id: 0, domain: 1 },
  esc_html_e: { id: 0, domain: 1 },
  esc_attr__: { id: 0, domain: 1 },
  esc_attr_e: { id: 0, domain: 1 },
  _x: { id: 0, ctx: 1, domain: 2 },
  _ex: { id: 0, ctx: 1, domain: 2 },
  esc_html_x: { id: 0, ctx: 1, domain: 2 },
  esc_attr_x: { id: 0, ctx: 1, domain: 2 },
  _n: { id: 0, plural: 1, domain: 3 },
  _nx: { id: 0, plural: 1, ctx: 3, domain: 4 },
  _n_noop: { id: 0, plural: 1, domain: 2 },
};

function walk(dir, exts, out = []) {
  if (!existsSync(dir)) return out;
  for (const entry of readdirSync(dir, { withFileTypes: true })) {
    const p = join(dir, entry.name);
    if (entry.isDirectory()) walk(p, exts, out);
    else if (exts.some((e) => entry.name.endsWith(e))) out.push(p);
  }
  return out.sort();
}

/** Read a PHP or JS string literal starting at `i`. Returns [value, endIndex] or null. */
export function readString(src, i, lang) {
  const q = src[i];
  if (q !== "'" && q !== '"') return null;
  let out = '';
  for (let j = i + 1; j < src.length; j++) {
    const ch = src[j];
    if (ch === q) return [out, j + 1];
    if (ch !== '\\') {
      if (lang === 'php' && q === '"' && ch === '$') return null; // interpolation: not a constant
      out += ch;
      continue;
    }
    const next = src[++j];
    if (lang === 'php' && q === "'") {
      out += next === "'" || next === '\\' ? next : '\\' + next;
    } else {
      const map = { n: '\n', t: '\t', r: '\r', '\\': '\\', "'": "'", '"': '"', $: '$', '0': '\0' };
      out += next in map ? map[next] : '\\' + next;
    }
  }
  return null;
}

/** Split call arguments at top-level commas; each arg is a constant string or null. */
export function readArgs(src, start, lang) {
  const args = [];
  let i = start;
  let depth = 0;
  let parts = [];
  let constant = true;
  const push = () => {
    args.push(constant && parts.length ? parts.join('') : null);
    parts = [];
    constant = true;
  };
  while (i < src.length) {
    const ch = src[i];
    if (ch === "'" || ch === '"') {
      const s = readString(src, i, lang);
      if (!s) {
        constant = false;
        i++;
        continue;
      }
      if (depth === 0) parts.push(s[0]);
      else constant = false;
      i = s[1];
      continue;
    }
    if (ch === '(' || ch === '[' || ch === '{') depth++;
    else if (ch === ')' || ch === ']' || ch === '}') {
      if (depth === 0) {
        push();
        return { args, end: i + 1 };
      }
      depth--;
    } else if (ch === ',' && depth === 0) {
      push();
      i++;
      continue;
    } else if (!/\s/.test(ch) && !(depth === 0 && ch === '.' && lang === 'php')) {
      if (depth === 0) constant = false;
    }
    i++;
  }
  return { args, end: i };
}

function lineOf(src, index) {
  let n = 1;
  for (let i = 0; i < index; i++) if (src[i] === '\n') n++;
  return n;
}

/** Translator comments: `/* translators: … *\/` or `// translators: …`, with their end offsets. */
function translatorComments(src) {
  const out = [];
  const re = /\/\*\s*translators:([\s\S]*?)\*\/|\/\/\s*translators:([^\n]*)/gi;
  let m;
  while ((m = re.exec(src))) out.push({ end: m.index + m[0].length, text: 'translators:' + (m[1] ?? m[2]).replace(/\s*\n\s*\*?\s*/g, ' ').trimEnd() });
  return out;
}

const entries = new Map();
function add({ id, plural, ctx, ref, comment }) {
  const key = `${ctx ?? ''}\u0004${id}`;
  const e = entries.get(key) ?? { id, plural, ctx, refs: new Set(), comments: new Set() };
  if (plural && !e.plural) e.plural = plural;
  e.refs.add(ref);
  if (comment) e.comments.add(comment);
  entries.set(key, e);
}

export function extractPhp(src, file) {
  const found = [];
  const comments = translatorComments(src);
  const re = new RegExp(`(?<![\\w$>:\\\\])(${Object.keys(PHP_FUNCS).join('|')})\\s*\\(`, 'g');
  let m;
  let lastCallEnd = 0;
  while ((m = re.exec(src))) {
    const spec = PHP_FUNCS[m[1]];
    const { args, end } = readArgs(src, re.lastIndex, 'php');
    if (args[spec.domain] !== DOMAIN || typeof args[spec.id] !== 'string' || args[spec.id] === '') continue;
    // A translators comment applies to the next call after it, as in WordPress tooling.
    const comment = comments.filter((c) => c.end <= m.index && c.end >= lastCallEnd).pop()?.text;
    lastCallEnd = m.index;
    found.push({
      id: args[spec.id],
      plural: spec.plural !== undefined ? args[spec.plural] ?? undefined : undefined,
      ctx: spec.ctx !== undefined ? args[spec.ctx] ?? undefined : undefined,
      ref: `${file}:${lineOf(src, m.index)}`,
      comment,
    });
    re.lastIndex = Math.max(re.lastIndex, end);
  }
  return found;
}

/** The TS wrapper in src/shared/i18n.ts takes only the text: `__('Text')`. */
export function extractTs(src, ref) {
  const found = [];
  const re = /(?<![\w$.])__\(\s*/g;
  while (re.exec(src)) {
    const s = readString(src, re.lastIndex, 'js');
    if (s && /^\s*\)/.test(src.slice(s[1])) && s[0] !== '') found.push({ id: s[0], ref });
  }
  return found;
}

function poString(s) {
  const esc = s.replace(/\\/g, '\\\\').replace(/"/g, '\\"').replace(/\t/g, '\\t').replace(/\r/g, '\\r');
  if (!esc.includes('\n') || esc === '\n') return `"${esc.replace(/\n/g, '\\n')}"`;
  const lines = esc.split('\n');
  return '""\n' + lines.map((l, i) => `"${l}${i < lines.length - 1 ? '\\n' : ''}"`).filter((l) => l !== '""').join('\n');
}

export function build({ date = new Date() } = {}) {
  entries.clear();
  const main = readFileSync(join(root, `${DOMAIN}.php`), 'utf8');
  const header = (name) => main.match(new RegExp(`^\\s*\\*\\s*${name}:\\s*(.+)$`, 'm'))?.[1].trim() ?? '';
  add({ id: header('Plugin Name'), ref: `${DOMAIN}.php`, comment: 'Plugin Name of the plugin' });
  add({ id: header('Description'), ref: `${DOMAIN}.php`, comment: 'Description of the plugin' });
  add({ id: header('Author'), ref: `${DOMAIN}.php`, comment: 'Author of the plugin' });

  const php = [join(root, `${DOMAIN}.php`), join(root, 'uninstall.php'), ...walk(join(root, 'includes'), ['.php']), ...walk(join(root, 'templates'), ['.php'])].filter(existsSync);
  for (const f of php) {
    const rel = relative(root, f).split(sep).join('/');
    for (const e of extractPhp(readFileSync(f, 'utf8'), rel)) add(e);
  }
  for (const [dir, bundle] of [['src/editor', 'assets/editor.js'], ['src/admin', 'assets/admin.js']]) {
    for (const f of walk(join(root, dir), ['.ts', '.tsx'])) {
      for (const e of extractTs(readFileSync(f, 'utf8'), bundle)) add(e);
    }
  }

  const version = header('Version');
  const stamp = date.toISOString().replace('T', ' ').replace(/:\d\d\.\d+Z$/, '+0000');
  let out = `# Copyright (C) ${date.getUTCFullYear()} ${header('Author')}
# This file is distributed under the ${header('License')}.
msgid ""
msgstr ""
"Project-Id-Version: ${header('Plugin Name')} ${version}\\n"
"Report-Msgid-Bugs-To: ${header('Plugin URI')}/issues\\n"
"POT-Creation-Date: ${stamp}\\n"
"MIME-Version: 1.0\\n"
"Content-Type: text/plain; charset=UTF-8\\n"
"Content-Transfer-Encoding: 8bit\\n"
"PO-Revision-Date: YEAR-MO-DA HO:MI+ZONE\\n"
"Last-Translator: FULL NAME <EMAIL@ADDRESS>\\n"
"Language-Team: LANGUAGE <LL@li.org>\\n"
"X-Domain: ${DOMAIN}\\n"
`;
  for (const e of entries.values()) {
    out += '\n';
    for (const c of e.comments) out += `#. ${c}\n`;
    out += `#: ${Array.from(e.refs).join(' ')}\n`;
    if (/%(\d+\$)?[sdf]/.test(e.id)) out += Array.from(e.refs).some((r) => r.endsWith('.js')) ? '#, javascript-format\n' : '#, php-format\n';
    if (e.ctx) out += `msgctxt ${poString(e.ctx)}\n`;
    out += `msgid ${poString(e.id)}\n`;
    if (e.plural) out += `msgid_plural ${poString(e.plural)}\nmsgstr[0] ""\nmsgstr[1] ""\n`;
    else out += 'msgstr ""\n';
  }
  return { pot: out, count: entries.size };
}

const strip = (pot) => pot.replace(/^"POT-Creation-Date: .*\n/m, '').replace(/^# Copyright \(C\) \d+/m, '');

if (process.argv[1] && fileURLToPath(import.meta.url) === process.argv[1]) {
  const { pot, count } = build();
  if (process.argv.includes('--check')) {
    const current = existsSync(OUT) ? readFileSync(OUT, 'utf8') : '';
    if (strip(current) !== strip(pot)) {
      console.error(`${relative(root, OUT)} is out of date: run node scripts/make-pot.mjs`);
      process.exit(1);
    }
    console.log(`${relative(root, OUT)} is up to date (${count} strings)`);
  } else {
    mkdirSync(join(root, 'languages'), { recursive: true });
    writeFileSync(OUT, pot);
    console.log(`wrote ${relative(root, OUT)} (${count} strings)`);
  }
}
