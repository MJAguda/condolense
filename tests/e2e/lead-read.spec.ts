import { test, expect, type Page, type Locator } from '@playwright/test';

// The bell badge — x-text="leadsCount" is unique to this element in the nav layout
const BADGE = 'span[x-text="leadsCount"]';

// Lead card root elements have x-data="{ open: false }" — unique to lead cards
function leadCard(page: Page, contentPattern: RegExp): Locator {
    return page.locator('div[x-data="{ open: false }"]').filter({ hasText: contentPattern }).first();
}

// The status select inside a card uses wire:change="updateStatus(...)"
function statusSelect(card: Locator): Locator {
    return card.locator('select[wire\\:change*="updateStatus"]');
}

async function waitForBadge(page: Page): Promise<void> {
    // Alpine fetches /api/leads/unread-count async on init — wait for it to settle
    await expect(page.locator(BADGE)).toBeVisible({ timeout: 8_000 });
}

async function getBadgeCount(page: Page): Promise<number> {
    return parseInt(await page.locator(BADGE).innerText());
}

// Tests use leads isolated from inbox tests:
//   Ortigas (score 72)      → status-change and double-decrement tests
//   Mandaluyong (score 68)  → draft test

test('badge decrements when status changes on a lead', async ({ page }) => {
    await page.goto('/leads', { waitUntil: 'networkidle' });
    await waitForBadge(page);
    const countBefore = await getBadgeCount(page);

    const lw = page.waitForResponse(r => r.url().includes('livewire') && r.url().includes('/update'));
    await statusSelect(leadCard(page, /ortigas/i)).selectOption('contacted');
    await lw;

    // Livewire dispatches 'lead-read' → Alpine decrements badge locally
    if (countBefore === 1) {
        await expect(page.locator(BADGE)).toBeHidden();
    } else {
        await expect(page.locator(BADGE)).toHaveText(String(countBefore - 1));
    }
});

test('badge decrements when draft is generated', async ({ page }) => {
    await page.goto('/leads', { waitUntil: 'networkidle' });
    await waitForBadge(page);
    const countBefore = await getBadgeCount(page);

    // Mandaluyong has drafted_message = null → button label is "Draft Outreach"
    const card = leadCard(page, /mandaluyong/i);
    const lw = page.waitForResponse(r => r.url().includes('livewire') && r.url().includes('/update'));
    await card.getByRole('button', { name: /draft outreach/i }).click();
    await lw;

    if (countBefore === 1) {
        await expect(page.locator(BADGE)).toBeHidden();
    } else {
        await expect(page.locator(BADGE)).toHaveText(String(countBefore - 1));
    }
});

test('does not double-decrement if lead is already read', async ({ page }) => {
    await page.goto('/leads', { waitUntil: 'networkidle' });

    const card = leadCard(page, /ortigas/i);

    // First status change — marks as read (or no-op if already read from a prior run)
    let lw = page.waitForResponse(r => r.url().includes('livewire') && r.url().includes('/update'));
    await statusSelect(card).selectOption('contacted');
    await lw;

    const isVisibleAfterFirst = await page.locator(BADGE).isVisible();
    const countAfterFirst = isVisibleAfterFirst
        ? parseInt(await page.locator(BADGE).innerText())
        : 0;

    // Second status change on the same (now definitely read) lead — badge must NOT change
    lw = page.waitForResponse(r => r.url().includes('livewire') && r.url().includes('/update'));
    await statusSelect(card).selectOption('qualified');
    await lw;

    const isVisibleAfterSecond = await page.locator(BADGE).isVisible();
    const countAfterSecond = isVisibleAfterSecond
        ? parseInt(await page.locator(BADGE).innerText())
        : 0;

    expect(countAfterSecond).toBe(countAfterFirst);
});
