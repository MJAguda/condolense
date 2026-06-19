import type { Page, Locator } from '@playwright/test';

export class ProjectsPage {
    constructor(private page: Page) {}

    async goto() {
        await this.page.goto('/projects');
    }

    get addButton(): Locator {
        return this.page.getByRole('button', { name: /add project|new project/i });
    }

    async openAddForm() {
        const lw = this.page.waitForResponse('**/livewire/update');
        await this.addButton.click();
        await lw;
    }

    async fillProjectForm(name: string, developer: string, location: string) {
        await this.page.getByLabel(/project name/i).fill(name);
        await this.page.getByLabel(/developer/i).fill(developer);
        await this.page.getByLabel(/location/i).fill(location);
    }

    async submitProjectForm() {
        const lw = this.page.waitForResponse('**/livewire/update');
        await this.page.getByRole('button', { name: /create project|save project/i }).click();
        await lw;
    }

    projectCard(name: string): Locator {
        return this.page.getByText(name).first();
    }
}
