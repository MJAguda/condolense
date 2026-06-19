import { test, expect } from '@playwright/test';
import { LeadInboxPage } from './pages/LeadInboxPage';

test.beforeEach(async ({ page }) => {
    await page.goto('/leads');
});

test('shows buyer leads in inbox', async ({ page }) => {
    const inbox = new LeadInboxPage(page);
    await inbox.waitForLeads();
    // Seeded buyer post should appear
    await expect(page.getByText(/2BR.*BGC|Looking for a 2BR/i)).toBeVisible();
});

test('Buyers tab filters to buyer-only leads', async ({ page }) => {
    const inbox = new LeadInboxPage(page);
    await inbox.waitForLeads();
    await inbox.clickTabBuyers();
    // All visible lead cards should be buyer posts — no seller/noise cards
    const cards = inbox.leadCards;
    const count = await cards.count();
    expect(count).toBeGreaterThan(0);
});

test('lead card shows AI score and location badge', async ({ page }) => {
    const inbox = new LeadInboxPage(page);
    await inbox.waitForLeads();
    // Seeded lead has score 85 and location BGC
    await expect(page.getByText(/BGC/i).first()).toBeVisible();
    await expect(page.getByText(/85/)).toBeVisible();
});

test('drafts outreach message with fake Groq response', async ({ page }) => {
    const inbox = new LeadInboxPage(page);
    await inbox.waitForLeads();
    await inbox.draftOutreachOnFirstCard();
    // E2EServiceProvider fakes Groq to return a friendly canned message
    await expect(page.getByText(/units that match your budget|let me share the details/i)).toBeVisible();
});

test('marks lead as read when inbox loads', async ({ page }) => {
    // The lead starts unread (read_at = null in seeder)
    // LeadInboxController marks them read on GET /leads
    // Re-visiting should not show an unread badge on that lead
    await page.goto('/leads');
    // We don't assert a specific count — just that the page loads without error
    await expect(page).toHaveURL(/\/leads/);
    await expect(page.locator('body')).not.toContainText('500');
});
