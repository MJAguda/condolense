import type { Page, Locator } from '@playwright/test';

export class SalesPage {
    constructor(private page: Page) {}

    async goto() {
        await this.page.goto('/sales', { waitUntil: 'networkidle' });
    }

    get addButton(): Locator {
        return this.page.getByRole('button', { name: /add sale/i });
    }

    get statBar(): Locator {
        return this.page.locator('text=Transactions').first();
    }

    async openAddForm() {
        await this.addButton.click();
        await this.page.locator('input[wire\\:model="client_name"]').waitFor({ state: 'visible', timeout: 10_000 });
    }

    async fillSaleForm(data: {
        clientName: string;
        projectName: string;
        unitType?: string;
        units?: string;
        tcp?: string;
        commissionRate?: string;
        incentive?: string;
    }) {
        await this.page.locator('input[wire\\:model="client_name"]').fill(data.clientName);
        await this.page.locator('input[wire\\:model="project_name"]').fill(data.projectName);
        if (data.unitType) {
            await this.page.locator('select[wire\\:model="unit_type"]').selectOption(data.unitType);
        }
        if (data.units) {
            await this.page.locator('input[wire\\:model="units_sold"]').fill(data.units);
        }
        if (data.tcp) {
            await this.page.locator('input[wire\\:model="tcp_per_unit"]').fill(data.tcp);
        }
        if (data.commissionRate) {
            await this.page.locator('input[wire\\:model="commission_rate"]').fill(data.commissionRate);
        }
        if (data.incentive) {
            await this.page.locator('input[wire\\:model="incentive_per_unit"]').fill(data.incentive);
        }
    }

    async submitForm() {
        await this.page.getByRole('button', { name: /Record Sale|Save Changes/i }).click();
        await this.page.locator('input[wire\\:model="client_name"]').waitFor({ state: 'hidden', timeout: 10_000 });
    }

    saleRow(clientName: string): Locator {
        return this.page.getByText(clientName).first();
    }
}
