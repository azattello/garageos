import { mkdir } from 'node:fs/promises';
import { resolve } from 'node:path';
import { expect, test } from '@playwright/test';

const viewports = [
    { name: 'desktop-1440x900', width: 1440, height: 900 },
    { name: 'laptop-1280x800', width: 1280, height: 800 },
    { name: 'tablet-768x1024', width: 768, height: 1024 },
    { name: 'mobile-390x844', width: 390, height: 844 },
    { name: 'mobile-small-360x800', width: 360, height: 800 },
];

test('captures the landing at supported screen sizes without horizontal overflow', async ({ page }) => {
    const screenshotDirectory = resolve('screenshots/landing');
    await mkdir(screenshotDirectory, { recursive: true });

    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
    const heroImage = page.locator('.landing-hero-showcase img');
    await expect(heroImage).toHaveJSProperty('complete', true);
    expect(await heroImage.evaluate((image) => (image as HTMLImageElement).naturalWidth)).toBeGreaterThan(0);

    for (const viewport of viewports) {
        await page.setViewportSize({ width: viewport.width, height: viewport.height });

        const hasHorizontalOverflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
        expect(hasHorizontalOverflow, `horizontal overflow at ${viewport.name}`).toBe(false);
        await page.screenshot({ path: resolve(screenshotDirectory, `${viewport.name}.png`) });
    }

    await page.setViewportSize({ width: 1440, height: 900 });
    const showcaseImages = page.locator('.product-showcase-card img, .product-device-comparison img');
    for (const image of await showcaseImages.all()) {
        await image.scrollIntoViewIfNeeded();
        await expect(image).toHaveJSProperty('complete', true);
        expect(await image.evaluate((element) => (element as HTMLImageElement).naturalWidth)).toBeGreaterThan(0);
    }
    await page.evaluate(() => window.scrollTo(0, 0));
    await page.screenshot({ path: resolve(screenshotDirectory, 'full-desktop-1440x900.png'), fullPage: true });
    await page.setViewportSize({ width: 390, height: 844 });
    await page.screenshot({ path: resolve(screenshotDirectory, 'full-mobile-390x844.png'), fullPage: true });
});

test('keeps navigation, theme switch, and product screenshots functional', async ({ page }) => {
    const consoleErrors: string[] = [];
    page.on('pageerror', (error) => consoleErrors.push(error.message));
    page.on('console', (message) => {
        if (message.type() === 'error') consoleErrors.push(message.text());
    });

    await page.goto('/');
    await expect(page.locator('.landing-hero').getByRole('button', { name: 'Открыть демо на 1 час' })).toBeVisible();
    await expect(page.getByRole('navigation', { name: 'Основная навигация' }).getByRole('link', { name: 'Тарифы' })).toHaveAttribute('href', '#pricing');

    await page.getByRole('button', { name: 'Включить тёмную тему' }).click();
    await expect(page.locator('.landing-shell')).toHaveAttribute('data-theme', 'dark');
    await expect(page.locator('.landing-hero h1')).toHaveCSS('color', 'rgb(232, 238, 229)');
    await mkdir(resolve('screenshots/landing'), { recursive: true });
    await page.screenshot({ path: resolve('screenshots/landing/dark-theme-1440x900.png') });

    await page.setViewportSize({ width: 390, height: 844 });
    const menuButton = page.getByRole('button', { name: 'Открыть меню' });
    const menuSize = await menuButton.boundingBox();
    expect(menuSize?.width).toBeGreaterThanOrEqual(44);
    expect(menuSize?.height).toBeGreaterThanOrEqual(44);
    await menuButton.click();
    await expect(page.locator('.landing-nav-links')).toBeVisible();
    const themeButton = page.getByRole('button', { name: 'Включить светлую тему' });
    const themeSize = await themeButton.boundingBox();
    expect(themeSize?.height).toBeGreaterThanOrEqual(44);
    await page.getByRole('navigation', { name: 'Основная навигация' }).getByRole('link', { name: 'Возможности' }).click();
    await expect(page).toHaveURL(/#features$/);
    await expect(page.locator('.product-showcase-card')).toHaveCount(3);
    await expect(page.locator('.landing-questions details')).toHaveCount(11);
    await expect(page.locator('.landing-plan-featured')).toContainText('Все возможности тарифа Start, плюс:');
    expect(consoleErrors).toEqual([]);
});

test('switches the landing logo to match the selected theme', async ({ page }) => {
    await page.goto('/');

    const lightLogo = page.locator('.landing-nav .brand-logo-theme-light');
    const darkLogo = page.locator('.landing-nav .brand-logo-theme-dark');

    await expect(lightLogo).toBeVisible();
    await expect(darkLogo).toBeHidden();
    expect(await lightLogo.evaluate((image) => (image as HTMLImageElement).naturalWidth)).toBeGreaterThan(0);

    await page.getByRole('button', { name: 'Включить тёмную тему' }).click();

    await expect(lightLogo).toBeHidden();
    await expect(darkLogo).toBeVisible();
    expect(await darkLogo.evaluate((image) => (image as HTMLImageElement).naturalWidth)).toBeGreaterThan(0);
});

test('keeps the mobile theme control compact and tappable', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');
    await page.getByRole('button', { name: 'Открыть меню' }).click();

    const themeButton = page.getByRole('button', { name: 'Включить тёмную тему' });
    await expect(themeButton.locator('span')).toBeHidden();
    const bounds = await themeButton.boundingBox();
    expect(bounds?.width).toBeGreaterThanOrEqual(44);
    expect(bounds?.height).toBeGreaterThanOrEqual(44);

    await themeButton.click();
    await expect(page.locator('.landing-shell')).toHaveAttribute('data-theme', 'dark');
});