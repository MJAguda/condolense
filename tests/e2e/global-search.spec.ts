import { test, expect } from '@playwright/test';
import { GlobalSearchPage } from './pages/GlobalSearchPage';

test.beforeEach(async ({ page }) => {
    await page.goto('/', { waitUntil: 'networkidle' });
});

test('search bar is visible in nav', async ({ page }) => {
    const search = new GlobalSearchPage(page);
    await expect(search.searchInput).toBeVisible();
});

test('typing fewer than 2 characters shows no results', async ({ page }) => {
    const search = new GlobalSearchPage(page);
    await search.search('S');
    await expect(search.moduleHeader('LEADS')).not.toBeVisible();
});

test('typing 2+ characters matching author_name shows result under Leads header', async ({ page }) => {
    const search = new GlobalSearchPage(page);
    await search.search('Sea');
    await expect(search.moduleHeader('LEADS')).toBeVisible();
    await expect(page.getByRole('link', { name: 'SearchableUser' })).toBeVisible();
});

test('clicking a result navigates to /leads', async ({ page }) => {
    const search = new GlobalSearchPage(page);
    await search.search('Sea');
    await page.getByRole('link', { name: 'SearchableUser' }).click();
    await page.waitForURL('**/leads');
    await expect(page).toHaveURL(/\/leads/);
});

test('pressing Escape closes the dropdown', async ({ page }) => {
    const search = new GlobalSearchPage(page);
    await search.search('Sea');
    await expect(search.moduleHeader('LEADS')).toBeVisible();
    await search.searchInput.press('Escape');
    await expect(search.moduleHeader('LEADS')).not.toBeVisible();
});
