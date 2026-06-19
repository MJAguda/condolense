import type { Page, Locator } from '@playwright/test';

export class ProjectDetailPage {
    constructor(private page: Page) {}

    async goto(projectId: number | string) {
        await this.page.goto(`/projects/${projectId}`);
    }

    async gotoByName(name: string) {
        // Navigate via the project card link on the projects page
        await this.page.goto('/projects');
        await this.page.getByText(name).first().click();
        await this.page.waitForURL('**/projects/*');
    }

    get addUnitButton(): Locator {
        return this.page.getByRole('button', { name: /add unit/i });
    }

    async openUnitForm() {
        const lw = this.page.waitForResponse('**/livewire/update');
        await this.addUnitButton.click();
        await lw;
    }

    get rawTextarea(): Locator {
        return this.page.locator('textarea[wire\\:model*="rawText"], textarea[placeholder*="Paste"]').first();
    }

    get extractButton(): Locator {
        return this.page.getByRole('button', { name: /extract/i });
    }

    async extractFromText(rawText: string) {
        await this.rawTextarea.fill(rawText);
        const lw = this.page.waitForResponse('**/livewire/update');
        await this.extractButton.click();
        await lw;
    }

    get aiFilledBanner(): Locator {
        return this.page.getByText(/AI filled these fields/i);
    }

    get approveAndSaveButton(): Locator {
        return this.page.getByRole('button', { name: /approve.*save|save unit/i });
    }

    async approveAndSave() {
        const lw = this.page.waitForResponse('**/livewire/update');
        await this.approveAndSaveButton.click();
        await lw;
    }

    unitRow(identifier: string): Locator {
        return this.page.getByText(identifier).first();
    }
}
