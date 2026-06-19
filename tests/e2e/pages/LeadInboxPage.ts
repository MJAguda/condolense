import type { Page, Locator } from '@playwright/test';

export class LeadInboxPage {
    constructor(private page: Page) {}

    async goto() {
        await this.page.goto('/leads', { waitUntil: 'networkidle' });
    }

    /** Wait until at least one lead card is visible in the DOM */
    async waitForLeads() {
        await this.page.waitForSelector('[wire\\:key]', { timeout: 15_000 });
    }

    get leadCards(): Locator {
        // lead-card components render with wire:key set to the lead ID
        return this.page.locator('[wire\\:key]');
    }

    async clickTabBuyers() {
        await this.page.getByRole('button', { name: /buyers/i }).click();
        await this.page.waitForLoadState('networkidle');
    }

    async clickTabAll() {
        await this.page.getByRole('button', { name: /^all$/i }).click();
        await this.page.waitForLoadState('networkidle');
    }

    async draftOutreachOnFirstCard() {
        // Button text is "Draft Outreach" on new leads, "Redraft" on leads with an existing draft
        await this.page.getByRole('button', { name: /draft outreach|redraft/i }).first().click();
        await this.page.waitForLoadState('networkidle');
    }

    get draftedMessage(): Locator {
        return this.page.locator('textarea, [wire\\:model*="draftedMessage"]').first();
    }
}
