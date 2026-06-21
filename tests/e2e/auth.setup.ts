import { test as setup } from '@playwright/test';
import { execSync } from 'child_process';
import * as fs from 'fs';

setup.setTimeout(120_000);

const authFile = '.playwright/auth.json';

const e2eEnv = {
    ...process.env,
    APP_ENV: 'e2e',
};

const run = (cmd: string) =>
    execSync(cmd, { cwd: process.cwd(), env: e2eEnv, stdio: 'inherit' });

setup('seed database and authenticate', async ({ page }) => {
    fs.mkdirSync('.playwright', { recursive: true });

    run('php artisan migrate:fresh --force');
    run('php artisan db:seed --class=E2ESeeder --force');

    await page.goto('/login');
    await page.fill('[name="email"]', 'e2e@condolense.com');
    await page.fill('[name="password"]', 'password');
    await page.click('button[type="submit"]');

    // Login redirects to route('dashboard') which is '/'
    await page.waitForURL((url) => !url.pathname.startsWith('/login'));

    await page.context().storageState({ path: authFile });
});
