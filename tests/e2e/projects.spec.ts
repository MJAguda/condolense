import { test, expect } from '@playwright/test';
import { ProjectsPage } from './pages/ProjectsPage';
import { ProjectDetailPage } from './pages/ProjectDetailPage';

test('shows seeded project in the list', async ({ page }) => {
    const projects = new ProjectsPage(page);
    await projects.goto();
    await expect(projects.projectCard('BGC Tower E2E')).toBeVisible();
});

test('creates a new project via the add form', async ({ page }) => {
    const projects = new ProjectsPage(page);
    await projects.goto();
    await projects.openAddForm();
    await projects.fillProjectForm('Playwright Test Tower', 'Test Developer', 'Ortigas, Pasig');
    await projects.submitProjectForm();
    await expect(projects.projectCard('Playwright Test Tower')).toBeVisible();
});

test('adds a unit manually to a project', async ({ page }) => {
    const detail = new ProjectDetailPage(page);
    await detail.gotoByName('BGC Tower E2E');
    await detail.openUnitForm();

    // Fill required fields directly (no AI)
    await page.selectOption('[wire\\:model*="unitType"], select[name*="unit_type"]', '2br');
    await page.fill('[wire\\:model*="floorArea"], input[name*="floor_area"]', '70');
    await page.fill('[wire\\:model*="totalContractPrice"], input[name*="total_contract_price"]', '9000000');

    const lw = page.waitForResponse('**/livewire/update');
    await page.getByRole('button', { name: /save unit|add unit|approve/i }).click();
    await lw;

    await expect(page.getByText(/9,000,000|9000000/)).toBeVisible();
});

test('AI extracts unit details from pasted text and shows amber banner', async ({ page }) => {
    const detail = new ProjectDetailPage(page);
    await detail.gotoByName('BGC Tower E2E');
    await detail.openUnitForm();

    const rawText = `
Unit Number: 12A
Type: 2 Bedroom
Floor Area: 65.5 sqm
Floor: 12
Building: Tower A
Total Contract Price: 8,500,000
Payment Scheme: 20% down, balance via bank financing
Monthly Amortization: 35,000
Downpayment: 1,700,000
Downpayment Terms: 24 months
    `.trim();

    await detail.extractFromText(rawText);

    // E2EServiceProvider returns the canned extract response
    await expect(detail.aiFilledBanner).toBeVisible();
});

test('approves and saves AI-extracted unit', async ({ page }) => {
    const detail = new ProjectDetailPage(page);
    await detail.gotoByName('BGC Tower E2E');
    await detail.openUnitForm();

    await detail.extractFromText('Unit Type: 2BR, Floor: 5, Area: 50sqm, Price: 7,000,000');
    await expect(detail.aiFilledBanner).toBeVisible();

    await detail.approveAndSave();

    // After saving, the form closes and the unit list updates
    await expect(detail.aiFilledBanner).not.toBeVisible();
    await expect(page.getByText(/8,500,000|Tower A|12A/)).toBeVisible();
});
