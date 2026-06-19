import type { Page, Locator } from '@playwright/test';

export class ProjectDetailPage {
    constructor(private page: Page) {}

    async gotoByName(name: string) {
        await this.page.goto('/projects', { waitUntil: 'networkidle' });
        await this.page.getByText(name).first().click();
        await this.page.waitForURL('**/projects/*');
        await this.page.waitForLoadState('networkidle');
    }

    get addUnitButton(): Locator {
        return this.page.getByRole('button', { name: /add unit/i });
    }

    async openUnitForm() {
        await this.addUnitButton.click();
        // Wait for the unit form to appear (rawText textarea is only shown in the unit form)
        await this.rawTextarea.waitFor({ state: 'visible', timeout: 10_000 });
    }

    get rawTextarea(): Locator {
        return this.page.locator('textarea[wire\\:model*="rawText"], textarea[placeholder*="Paste"]').first();
    }

    get extractButton(): Locator {
        return this.page.getByRole('button', { name: /extract/i });
    }

    async extractFromText(rawText: string) {
        await this.rawTextarea.fill(rawText);
        await this.extractButton.click();
        await this.page.waitForLoadState('networkidle');
    }

    get aiFilledBanner(): Locator {
        return this.page.getByText(/AI-extracted details below/i);
    }

    get approveAndSaveButton(): Locator {
        return this.page.getByRole('button', { name: /Approve & Save/i });
    }

    async approveAndSave() {
        await this.approveAndSaveButton.click();
        await this.page.waitForLoadState('networkidle');
    }

    unitRow(identifier: string): Locator {
        return this.page.getByText(identifier).first();
    }
}
