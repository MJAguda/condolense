import type { Page, Locator } from '@playwright/test';

export class LeadInboxPage {
    constructor(private page: Page) {}

    async goto() {
        await this.page.goto('/leads');
    }

    /** Wait for the Livewire component to finish its initial mount */
    async waitForLeads() {
        await this.page.waitForSelector('[wire\\:id]');
    }

    get leadCards(): Locator {
        return this.page.locator('[wire\\:key^="lead-"]');
    }

    async clickTabBuyers() {
        const lw = this.page.waitForResponse('**/livewire/update');
        await this.page.getByRole('button', { name: /buyers/i }).click();
        await lw;
    }

    async clickTabAll() {
        const lw = this.page.waitForResponse('**/livewire/update');
        await this.page.getByRole('button', { name: /^all$/i }).click();
        await lw;
    }

    async draftOutreachOnFirstCard() {
        const button = this.page.getByRole('button', { name: /draft outreach|draft message/i }).first();
        const lw = this.page.waitForResponse('**/livewire/update');
        await button.click();
        await lw;
    }

    get draftedMessage(): Locator {
        return this.page.locator('textarea, [wire\\:model*="draftedMessage"]').first();
    }

    get aiErrorMessage(): Locator {
        return this.page.locator('[wire\\:model*="aiError"], .text-red-500').first();
    }
}
