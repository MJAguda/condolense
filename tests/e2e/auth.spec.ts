import { test, expect } from '@playwright/test';

// These tests check the login form itself — no storageState
test.use({ storageState: { cookies: [], origins: [] } });

test('shows login form', async ({ page }) => {
    await page.goto('/login');
    await expect(page.getByRole('heading', { name: /Sign in to CondoLense/i })).toBeVisible();
    await expect(page.locator('[name="email"]')).toBeVisible();
    await expect(page.locator('[name="password"]')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Sign In' })).toBeVisible();
});

test('rejects wrong password', async ({ page }) => {
    await page.goto('/login');
    await page.fill('[name="email"]', 'e2e@condolense.com');
    await page.fill('[name="password"]', 'wrong-password');
    await page.click('button[type="submit"]');
    await expect(page.getByText(/credentials/i)).toBeVisible();
});

test('logs in with correct credentials and lands on dashboard', async ({ page }) => {
    await page.goto('/login');
    await page.fill('[name="email"]', 'e2e@condolense.com');
    await page.fill('[name="password"]', 'password');
    await page.click('button[type="submit"]');
    // Login redirects to route('dashboard') which is '/'
    await page.waitForURL((url) => !url.pathname.startsWith('/login'));
    await expect(page).not.toHaveURL(/\/login/);
});

test('redirects unauthenticated visitor to login', async ({ page }) => {
    await page.goto('/leads');
    await page.waitForURL('**/login');
    await expect(page).toHaveURL(/\/login/);
});

test('can log out', async ({ page }) => {
    // Log in first
    await page.goto('/login');
    await page.fill('[name="email"]', 'e2e@condolense.com');
    await page.fill('[name="password"]', 'password');
    await page.click('button[type="submit"]');
    await page.waitForURL((url) => !url.pathname.startsWith('/login'));

    // Open the user dropdown (Avatar button with @click="open = !open")
    await page.locator('nav button', { hasText: /E2E Agent/i }).click();
    // Sign Out is now visible inside the dropdown
    await page.getByRole('button', { name: 'Sign Out' }).click();
    await page.waitForURL((url) => url.pathname.startsWith('/login'));
    await expect(page).toHaveURL(/\/login/);
});
