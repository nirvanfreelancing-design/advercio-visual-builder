import { defineConfig, devices } from '@playwright/test';

/**
 * End-to-end tests run against a REAL WordPress site with the plugin active.
 * They are not mocked. Configure with:
 *   AVB_E2E_BASE_URL (default http://127.0.0.1:8889)
 *   AVB_E2E_USER / AVB_E2E_PASS (default admin / admin)
 * See TESTING.md for the environment matrix the baselines were made in.
 */
const baseURL = process.env.AVB_E2E_BASE_URL ?? 'http://127.0.0.1:8889';

export default defineConfig({
  testDir: 'tests/e2e',
  outputDir: 'test-results',
  snapshotPathTemplate: '{testDir}/__screenshots__/{projectName}/{testFilePath}/{arg}{ext}',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  timeout: 60_000,
  expect: { timeout: 10_000, toHaveScreenshot: { maxDiffPixelRatio: 0.01, animations: 'disabled', caret: 'hide' } },
  reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
  use: { baseURL, trace: 'off', screenshot: 'only-on-failure', locale: 'en-US', timezoneId: 'UTC' },
  projects: [
    { name: 'setup', testMatch: /auth\.setup\.ts/, teardown: 'cleanup' },
    { name: 'cleanup', testMatch: /cleanup\.teardown\.ts/, use: { storageState: 'test-results/.auth/admin.json' } },
    {
      name: 'chromium',
      dependencies: ['setup'],
      testIgnore: /visual\.spec\.ts/,
      use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 900 }, storageState: 'test-results/.auth/admin.json' },
    },
    // Firefox and WebKit run the same functional specs (not the visual ones) when asked:
    //   AVB_E2E_BROWSERS=firefox,webkit npx playwright test --project=setup --project=firefox
    ...(process.env.AVB_E2E_BROWSERS ?? '')
      .split(',')
      .map((b) => b.trim())
      .filter((b): b is 'firefox' | 'webkit' => b === 'firefox' || b === 'webkit')
      .map((name) => ({
        name,
        dependencies: ['setup'],
        testIgnore: /visual\.spec\.ts/,
        use: {
          ...devices[name === 'firefox' ? 'Desktop Firefox' : 'Desktop Safari'],
          viewport: { width: 1440, height: 900 },
          storageState: 'test-results/.auth/admin.json',
        },
      })),
    {
      name: 'visual',
      dependencies: ['setup'],
      testMatch: /visual\.spec\.ts/,
      use: {
        ...devices['Desktop Chrome'],
        deviceScaleFactor: 1,
        storageState: 'test-results/.auth/admin.json',
        // Glyph rasterisation must not follow the machine's fontconfig hinting/LCD settings,
        // which change glyph advances and therefore line wrapping (see TESTING.md).
        launchOptions: { args: ['--font-render-hinting=none', '--disable-lcd-text'] },
      },
    },
  ],
});
