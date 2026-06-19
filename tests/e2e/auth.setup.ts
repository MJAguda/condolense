import { test as setup } from '@playwright/test';
import { execSync } from 'child_process';
import * as path from 'path';
import * as fs from 'fs';

// Migrations + webServer startup can be slow; give the setup test plenty of room
setup.setTimeout(120_000);

const authFile = '.playwright/auth.json';
const dbPath = '/tmp/condolense_e2e.sqlite';

const e2eEnv = {
    ...process.env,
    APP_ENV: 'e2e',
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: dbPath,
};

const run = (cmd: string) =>
    execSync(cmd, { cwd: process.cwd(), env: e2eEnv, stdio: 'inherit' });

setup('seed database and authenticate', async ({ page }) => {
    fs.mkdirSync(path.dirname(authFile), { recursive: true });

    // SQLite requires the file to exist before artisan can open it
    if (!fs.existsSync(dbPath)) {
        fs.writeFileSync(dbPath, '');
    }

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
