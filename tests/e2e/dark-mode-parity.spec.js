import { test, expect } from '@playwright/test';
import { ensureAuthenticated } from './helpers.js';

const AUTH_ROUTES = [
    { path: '/search?q=walleye', selector: 'main .bg-white.dark\\:bg-slate-900' },
    { path: '/profile/edit', selector: 'main .bg-white.dark\\:bg-slate-900' },
    { path: '/record/quick', selector: 'main .bg-white.dark\\:bg-slate-900' },
    { path: '/record/create', selector: 'main .bg-white.dark\\:bg-slate-900' },
    { path: '/lake/create', selector: 'main .bg-white.dark\\:bg-slate-900' },
    { path: '/map/offline', selector: 'main .bg-white.dark\\:bg-slate-900' },
    { path: '/expedition/create', selector: 'main .bg-white.dark\\:bg-slate-900' },
    { path: '/admin/sync', selector: 'main .bg-white.dark\\:bg-slate-900' },
];

test.describe('Light & Dark Mode Parity - E2E Test Suite', () => {
    test('login page switches primary card cleanly between light and dark surfaces', async ({ browser }) => {
        const context = await browser.newContext({ storageState: { cookies: [], origins: [] } });
        const page = await context.newPage();
        await page.goto('/login');

        const card = page.locator('main .rounded-2xl').first();
        await expect(card).toBeVisible();

        await page.evaluate(() => document.documentElement.classList.remove('dark'));
        const lightBg = await card.evaluate((el) => getComputedStyle(el).backgroundColor);
        expect(lightBg).toBe('rgb(255, 255, 255)');

        await page.evaluate(() => document.documentElement.classList.add('dark'));
        const darkBg = await card.evaluate((el) => getComputedStyle(el).backgroundColor);
        expect(darkBg).not.toBe('rgb(255, 255, 255)');
        expect(darkBg).not.toBe(lightBg);

        await context.close();
    });

    test('hardened secondary views and forms render distinct light and dark card surfaces', async ({ page }) => {
        for (const route of AUTH_ROUTES) {
            await ensureAuthenticated(page, route.path);

            const card = page.locator(route.selector).first();
            await expect(card, `Card missing on ${route.path}`).toBeVisible({ timeout: 10000 });

            await page.evaluate(() => document.documentElement.classList.remove('dark'));
            const lightBg = await card.evaluate((el) => getComputedStyle(el).backgroundColor);
            expect(lightBg, `Expected white light-mode card on ${route.path}`).toBe('rgb(255, 255, 255)');

            await page.evaluate(() => document.documentElement.classList.add('dark'));
            const darkBg = await card.evaluate((el) => getComputedStyle(el).backgroundColor);
            expect(darkBg, `Expected dark-mode card on ${route.path}`).not.toBe('rgb(255, 255, 255)');
            expect(darkBg, `Expected distinct theme bg on ${route.path}`).not.toBe(lightBg);
        }
    });
});
