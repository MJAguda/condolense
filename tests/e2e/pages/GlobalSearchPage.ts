import type { Page, Locator } from '@playwright/test';

export class GlobalSearchPage {
    readonly searchInput: Locator;
    readonly dropdown: Locator;

    constructor(private page: Page) {
        this.searchInput = page.locator('nav input[type="search"]');
        this.dropdown = page.locator('nav [x-cloak], nav [x-show]').first();
    }

    async search(text: string) {
        const lw = this.page.waitForResponse('**/livewire/update');
        await this.searchInput.fill(text);
        await lw;
    }

    moduleHeader(name: string): Locator {
        return this.page.locator('nav p', { hasText: name });
    }

    get resultLinks(): Locator {
        return this.page.locator('nav [x-show] a, nav [x-cloak] a');
    }
}
