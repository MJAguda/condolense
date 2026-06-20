import { test, expect } from '@playwright/test';
import { SalesPage } from './pages/SalesPage';

test('sales page loads with stat bar', async ({ page }) => {
    const sales = new SalesPage(page);
    await sales.goto();
    await expect(sales.statBar).toBeVisible();
    await expect(page.getByText('Units Sold')).toBeVisible();
    await expect(page.getByText('Sales Value')).toBeVisible();
    await expect(page.getByText('Earnings', { exact: true })).toBeVisible();
});

test('opens add sale form and shows required fields', async ({ page }) => {
    const sales = new SalesPage(page);
    await sales.goto();
    await sales.openAddForm();
    await expect(page.locator('input[wire\\:model="client_name"]')).toBeVisible();
    await expect(page.locator('input[wire\\:model="project_name"]')).toBeVisible();
    await expect(page.locator('select[wire\\:model="unit_type"]')).toBeVisible();
    await expect(page.locator('input[wire\\:model="tcp_per_unit"]')).toBeVisible();
    await expect(page.locator('input[wire\\:model="commission_rate"]')).toBeVisible();
});

test('records a new sale and shows it in the table', async ({ page }) => {
    const sales = new SalesPage(page);
    await sales.goto();
    await sales.openAddForm();
    await sales.fillSaleForm({
        clientName: 'E2E Test Client',
        projectName: 'Playwright Residences',
        unitType: '2br',
        units: '1',
        tcp: '5000000',
        commissionRate: '5',
        incentive: '0',
    });
    await sales.submitForm();
    await expect(sales.saleRow('E2E Test Client')).toBeVisible();
});

test('live preview shows commission and total while filling form', async ({ page }) => {
    const sales = new SalesPage(page);
    await sales.goto();
    await sales.openAddForm();
    await sales.fillSaleForm({
        clientName: 'Preview Test',
        projectName: 'Some Project',
        units: '1',
        tcp: '4000000',
        commissionRate: '5',
        incentive: '100000',
    });
    // commission = 4M * 1 * 5% = ₱200,000; total = 200k + 100k = ₱300,000
    await expect(page.getByText(/₱200,000/)).toBeVisible();
    await expect(page.getByText(/₱300,000/)).toBeVisible();
});
