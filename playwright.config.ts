import { defineConfig, devices } from '@playwright/test';

// Use port 8001 to avoid conflicting with Docker's artisan serve on 8000
const BASE_URL = process.env.PLAYWRIGHT_BASE_URL ?? 'http://localhost:8001';

export default defineConfig({
    testDir: './tests/e2e',
    timeout: 30_000,
    retries: process.env.CI ? 1 : 0,
    workers: process.env.CI ? 1 : undefined,
    reporter: [['list'], ['html', { open: 'never' }]],

    use: {
        baseURL: BASE_URL,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },

    projects: [
        {
            name: 'setup',
            testMatch: /auth\.setup\.ts/,
        },
        {
            name: 'chromium',
            use: {
                ...devices['Desktop Chrome'],
                storageState: '.playwright/auth.json',
            },
            dependencies: ['setup'],
        },
    ],

    webServer: {
        command: 'APP_ENV=e2e php artisan config:clear --quiet && php artisan serve --host=127.0.0.1 --port=8001',
        url: BASE_URL,
        reuseExistingServer: true,
        timeout: 300_000,
        env: {
            APP_ENV: 'e2e',
            APP_URL: 'http://127.0.0.1:8001',
            DB_CONNECTION: 'sqlite',
            DB_DATABASE: '/tmp/condolense_e2e.sqlite',
            // .env.example uses SESSION_DRIVER=database and CACHE_STORE=database.
            // The sessions/cache tables don't exist until migrations run (inside the
            // setup test), so every health-check request would 500 and Playwright
            // would never see the server as "ready". Use file drivers instead.
            SESSION_DRIVER: 'file',
            CACHE_STORE: 'file',
            GROQ_API_KEY: process.env.GROQ_API_KEY ?? 'fake-key-e2e',
        },
    },
});
