import type { Page, Locator } from '@playwright/test';

export class GlobalSearchPage {
    readonly searchInput: Locator;
    readonly dropdown: Locator;

    constructor(private page: Page) {
        this.searchInput = page.locator('nav input[type="search"]');
        this.dropdown = page.locator('nav [x-cloak], nav [x-show]').first();
    }

    async search(text: string) {
        const responseWaiter = text.length >= 2
            ? this.page.waitForResponse(
                r => r.url().includes('/livewire') && r.status() === 200,
              )
            : Promise.resolve(null);

        await this.searchInput.fill(text);
        await responseWaiter;
    }

    moduleHeader(name: string): Locator {
        return this.page.locator('nav p', { hasText: name });
    }

    get resultLinks(): Locator {
        return this.page.locator('nav [x-show] a, nav [x-cloak] a');
    }
}
