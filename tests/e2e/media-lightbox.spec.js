import { test, expect } from '@playwright/test';
import { ensureAuthenticated } from './helpers.js';

function svgDataUri(label, bg) {
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 500">
        <rect width="800" height="500" fill="${bg}"/>
        <text x="400" y="255" fill="#f8fafc" font-family="sans-serif" font-size="36" font-weight="bold" text-anchor="middle">${label}</text>
    </svg>`;
    return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
}

test.describe('Global Fullscreen Media Lightbox - E2E Test Suite', () => {
    test('supports carousel navigation, zoom/pan controls, HUD toggle, light/dark modes, and Escape close', async ({ page }) => {
        await ensureAuthenticated(page, '/profile');

        const items = [
            {
                src: svgDataUri('Photo 1 - Walleye', '#0f766e'),
                title: '26.5" Walleye (6.8 lbs)',
                caption: 'North bay drop-off catch',
                badge: 'Released',
                badgeVariant: 'emerald',
                pills: ['Walleye', 'Hawk Lake', 'Jun 18, 2026'],
            },
            {
                src: svgDataUri('Photo 2 - Husky Jerk', '#0c4a6e'),
                title: 'Rapala Husky Jerk HJ12',
                caption: 'Perch colorway close-up',
                badge: 'Tackle',
                badgeVariant: 'sky',
                pills: ['Crankbait', '4-8 ft'],
            },
            {
                src: svgDataUri('Photo 3 - Journal Scan', '#78350f'),
                title: 'June 18, 1998 — Page #1',
                caption: 'Handwritten cabin log scan',
                badge: 'Page #1',
                badgeVariant: 'amber',
                pills: ['SW 10 mph', 'Baro falling'],
            },
        ];

        await page.evaluate((payload) => {
            window.openMediaLightbox({
                items: payload,
                index: 0,
                context: 'Catch Dossier',
                theme: 'teal',
            });
        }, items);

        const overlay = page.locator('[data-testid="media-lightbox-overlay"]');
        const counter = page.locator('[data-testid="media-lightbox-counter"]');
        const hud = page.locator('[data-testid="media-lightbox-hud"]');
        const zoomLevel = page.locator('[data-testid="media-lightbox-zoom-level"]');
        const zoomReset = page.locator('[data-testid="media-lightbox-zoom-reset"]');

        // Opens cleanly with telemetry HUD and 3 thumbnails
        await expect(overlay).toBeVisible({ timeout: 5000 });
        const zIndex = await overlay.evaluate((el) => parseInt(getComputedStyle(el).zIndex, 10));
        expect(zIndex).toBeGreaterThanOrEqual(2000);
        await expect(counter).toHaveText('1 / 3');
        await expect(hud).toContainText('26.5" Walleye (6.8 lbs)');
        await expect(hud).toContainText('Hawk Lake');
        await expect(page.locator('[data-testid^="media-lightbox-thumb-"]')).toHaveCount(3);

        // Next / Prev button navigation
        await page.locator('[data-testid="media-lightbox-next"]').click();
        await expect(counter).toHaveText('2 / 3');
        await expect(hud).toContainText('Rapala Husky Jerk HJ12');

        await page.locator('[data-testid="media-lightbox-prev"]').click();
        await expect(counter).toHaveText('1 / 3');

        // Keyboard ArrowRight / ArrowLeft navigation
        await page.keyboard.press('ArrowRight');
        await expect(counter).toHaveText('2 / 3');
        await page.keyboard.press('ArrowRight');
        await expect(counter).toHaveText('3 / 3');
        await page.keyboard.press('ArrowRight');
        await expect(counter).toHaveText('1 / 3');
        await page.keyboard.press('ArrowLeft');
        await expect(counter).toHaveText('3 / 3');

        // Thumbnail direct jump
        await page.locator('[data-testid="media-lightbox-thumb-1"]').click();
        await expect(counter).toHaveText('2 / 3');

        // Zoom in (+ button and + key), verify reset button, then reset
        await expect(zoomLevel).toHaveText('1×');
        await expect(zoomReset).toBeHidden();
        await page.locator('[data-testid="media-lightbox-zoom-in"]').click();
        await expect(zoomLevel).toHaveText('2×');
        await expect(zoomReset).toBeVisible();
        await page.keyboard.press('+');
        await expect(zoomLevel).toHaveText('3×');
        await zoomReset.click();
        await expect(zoomLevel).toHaveText('1×');
        await expect(zoomReset).toBeHidden();

        // Info HUD toggle via I key and button
        await page.keyboard.press('i');
        await expect(hud).toHaveClass(/opacity-0/);
        await page.locator('[data-testid="media-lightbox-hud-toggle"]').click();
        await expect(hud).toHaveClass(/opacity-100/);

        // Light mode vs Dark mode surface adaptation
        await page.evaluate(() => document.documentElement.classList.remove('dark'));
        const lightBg = await overlay.evaluate((el) => getComputedStyle(el).backgroundColor);
        await page.evaluate(() => document.documentElement.classList.add('dark'));
        const darkBg = await overlay.evaluate((el) => getComputedStyle(el).backgroundColor);
        expect(lightBg).not.toBe(darkBg);

        // Escape closes lightbox and unlocks body scroll
        await page.keyboard.press('Escape');
        await expect(overlay).toBeHidden({ timeout: 5000 });
        const bodyOverflowHidden = await page.evaluate(() => document.body.classList.contains('overflow-hidden'));
        expect(bodyOverflowHidden).toBe(false);
    });
});
