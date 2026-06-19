import type { Page, Locator } from '@playwright/test';

export class ProjectsPage {
    constructor(private page: Page) {}

    async goto() {
        await this.page.goto('/projects', { waitUntil: 'networkidle' });
    }

    get addButton(): Locator {
        return this.page.getByRole('button', { name: /add project|new project/i });
    }

    async openAddForm() {
        await this.addButton.click();
        // Wait for the project name input to appear (it only exists when the form is open)
        await this.page.locator('input[wire\\:model="name"]').waitFor({ state: 'visible', timeout: 10_000 });
    }

    async fillProjectForm(name: string, developer: string, location: string) {
        // Labels have no `for` attribute — select by wire:model directly
        await this.page.locator('input[wire\\:model="name"]').fill(name);
        await this.page.locator('input[wire\\:model="developer"]').fill(developer);
        await this.page.locator('input[wire\\:model="location"]').fill(location);
    }

    async submitProjectForm() {
        await this.page.getByRole('button', { name: /Create Project|Save Changes/i }).click();
        // Wait for the form to close (input disappears) instead of networkidle to avoid nav-poll race
        await this.page.locator('input[wire\\:model="name"]').waitFor({ state: 'hidden', timeout: 10_000 });
    }

    projectCard(name: string): Locator {
        return this.page.getByText(name).first();
    }
}
