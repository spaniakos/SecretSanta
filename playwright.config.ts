import { defineConfig } from '@playwright/test';
export default defineConfig({
  testDir: './tests/Browser',
  fullyParallel: false,
  workers: 1,
  retries: 0,
  use: { baseURL: 'http://127.0.0.1:8000', trace: 'retain-on-failure' },
  projects: [
    { name: 'desktop', use: { viewport: {width:1280,height:900} } },
    ...[320,375,390,768].map(width => ({name: 'width-'+width, use:{viewport:{width,height:844},reducedMotion:'reduce' as const}})),
  ],
  webServer: { command: 'php artisan serve --host=127.0.0.1 --port=8000', url: 'http://127.0.0.1:8000/up', reuseExistingServer: false },
});
