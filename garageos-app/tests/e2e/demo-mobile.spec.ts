import { expect, test } from '@playwright/test';

test('demo preview and one-hour demo call to action fit mobile screens', async ({ page }) => {
    await page.goto('/demo');

    const startDemo = page.getByRole('button', { name: 'Запустить рабочее демо на 1 час' });
    await expect(startDemo).toBeVisible();

    for (const width of [390, 360]) {
        await page.setViewportSize({ width, height: 844 });
        await expect(startDemo).toBeVisible();
        const bounds = await startDemo.boundingBox();
        expect(bounds?.height).toBeGreaterThanOrEqual(44);
        expect(
            await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth),
            `horizontal overflow at ${width}px`,
        ).toBe(false);
    }

    await expect(page.getByRole('heading', { name: 'Последние заказ-наряды' })).toBeVisible();
});
