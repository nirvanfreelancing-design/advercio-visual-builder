#!/usr/bin/env node
/**
 * Size budget for the built assets (gzip -9 bytes). Run after `npm run build`.
 * Frontend files are what every visitor downloads, so their budgets are the tightest.
 * Raise a budget only on purpose, in the same commit as the change that needs it.
 */
import { readFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
import { fileURLToPath } from 'node:url';

const BUDGETS = {
  'assets/frontend.js': 7_000,
  'assets/frontend.css': 7_500,
  'assets/frontend-responsive.css': 1_000,
  'assets/editor.js': 48_000,
  'assets/editor.css': 7_500,
  'assets/admin.js': 7_000,
  'assets/admin.css': 1_500,
};

const root = fileURLToPath(new URL('..', import.meta.url));
let failed = false;
for (const [file, budget] of Object.entries(BUDGETS)) {
  const raw = readFileSync(root + file);
  const gz = gzipSync(raw, { level: 9 }).length;
  const over = gz > budget;
  failed ||= over;
  console.log(`${over ? 'OVER' : 'ok  '} ${file.padEnd(32)} ${String(raw.length).padStart(7)} B  gzip ${String(gz).padStart(6)} / ${budget} B`);
}
if (failed) {
  console.error('Asset size budget exceeded (scripts/check-size.mjs).');
  process.exit(1);
}
