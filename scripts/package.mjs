/**
 * Builds dist/advercio-visual-builder.zip:
 *   - production asset build (npm run build must have run, or pass --build)
 *   - plugin PHP, templates, languages, built assets, readme/changelog
 *   - vendor/ limited to the Plugin Update Checker (production dependency only)
 * Refuses to package if anything looks like a secret.
 */
import { execFileSync } from 'node:child_process';
import { cpSync, existsSync, mkdirSync, readFileSync, readdirSync, rmSync, statSync } from 'node:fs';
import { join, relative } from 'node:path';

const root = new URL('..', import.meta.url).pathname;
const slug = 'advercio-visual-builder';
const dist = join(root, 'dist');
const stage = join(dist, slug);

if (process.argv.includes('--build')) execFileSync('npm', ['run', 'build'], { cwd: root, stdio: 'inherit' });
for (const f of ['editor.js', 'admin.js', 'frontend.js', 'editor.css', 'admin.css', 'frontend.css', 'frontend-responsive.css']) {
  if (!existsSync(join(root, 'assets', f))) throw new Error(`assets/${f} missing: run npm run build`);
}

const ignore = readFileSync(join(root, '.distignore'), 'utf8')
  .split('\n')
  .map((l) => l.trim())
  .filter((l) => l && !l.startsWith('#'));
const ignored = (rel) =>
  ignore.some((p) => {
    if (p.startsWith('*.')) return rel.endsWith(p.slice(1));
    const clean = p.replace(/^\//, '');
    return rel === clean || rel.startsWith(clean + '/');
  });

rmSync(dist, { recursive: true, force: true });
mkdirSync(stage, { recursive: true });
for (const entry of readdirSync(root)) {
  if (ignored(entry)) continue;
  cpSync(join(root, entry), join(stage, entry), { recursive: true, filter: (src) => !ignored(relative(root, src)) });
}

// Production vendor: install --no-dev into the stage, keep only PUC + autoloader.
cpSync(join(root, 'composer.json'), join(stage, 'composer.json'));
if (existsSync(join(root, 'composer.lock'))) cpSync(join(root, 'composer.lock'), join(stage, 'composer.lock'));
execFileSync('composer', ['install', '--no-dev', '--no-interaction', '--no-progress', '--optimize-autoloader', '--quiet'], { cwd: stage, stdio: 'inherit' });
rmSync(join(stage, 'composer.json'));
rmSync(join(stage, 'composer.lock'), { force: true });
const vendorDirs = readdirSync(join(stage, 'vendor')).filter((d) => !['yahnis-elsts', 'composer', 'autoload.php'].includes(d));
if (vendorDirs.length) throw new Error(`Unexpected production dependencies: ${vendorDirs.join(', ')}`);

// Secret scan: never ship tokens.
const SECRET = /(ghp_[A-Za-z0-9]{20,}|github_pat_[A-Za-z0-9_]{20,}|AKIA[0-9A-Z]{16}|-----BEGIN [A-Z ]*PRIVATE KEY-----|xox[baprs]-[A-Za-z0-9-]{10,})/;
const walk = (dir) =>
  readdirSync(dir).flatMap((n) => {
    const p = join(dir, n);
    return statSync(p).isDirectory() ? walk(p) : [p];
  });
for (const file of walk(stage)) {
  if (statSync(file).size > 5_000_000) continue;
  if (SECRET.test(readFileSync(file, 'latin1'))) throw new Error(`Possible secret in ${relative(stage, file)}`);
}

const version = /Version:\s*([0-9][^\s]*)/.exec(readFileSync(join(stage, `${slug}.php`), 'utf8'))?.[1];
execFileSync('zip', ['-qr', `${slug}.zip`, slug], { cwd: dist });
console.log(`dist/${slug}.zip (version ${version}, ${walk(stage).length} files)`);
