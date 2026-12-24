import { test, expect } from '@playwright/test';
import { ensureAuthenticated } from './helpers.js';

test.describe('Boat Quick Catch & Hydrographic Map Explorer - E2E Test Suite', () => {
    test('renders quick catch logger form with autocomplete lure selector', async ({ page }) => {
        await ensureAuthenticated(page, '/record/quick');
        await expect(page.locator('h1')).toContainText('Boat Quick Catch Log', { timeout: 15000 });

        // Verify key logger inputs
        await expect(page.locator('select[name="anglers_id"]')).toBeVisible();
        await expect(page.locator('select[name="lakes_id"]')).toBeVisible();
        await expect(page.locator('select[name="fish_breeds_id"]')).toBeVisible();
        await expect(page.locator('input[name="length"]')).toBeVisible();

        // Verify Livewire Lure Selector is mounted in quick catch form
        const lureSelector = page.locator('[data-testid="lure-selector-root"]');
        await expect(lureSelector).toBeVisible();
        const lureSearchInput = page.locator('[data-testid="lure-search-input"]');
        await expect(lureSearchInput).toBeVisible();
    });

    test('interacts with autocomplete lure selector in quick catch form', async ({ page }) => {
        await ensureAuthenticated(page, '/record/quick');

        const lureSearchInput = page.locator('[data-testid="lure-search-input"]');
        await lureSearchInput.scrollIntoViewIfNeeded();
        await lureSearchInput.click();

        const dropdown = page.locator('[data-testid="lure-dropdown-tray"]');
        await expect(dropdown).toBeVisible({ timeout: 5000 });

        // Select first available lure
        const firstLure = dropdown.locator('[data-testid^="lure-item-"]').first();
        if (await firstLure.isVisible()) {
            await firstLure.scrollIntoViewIfNeeded();
            await firstLure.click();
            await expect(page.locator('[data-testid="lure-selected-card"]')).toBeVisible({ timeout: 10000 });
        }
    });

    test('renders Leaflet Map Explorer and telemetry overlay', async ({ page }) => {
        await ensureAuthenticated(page, '/map/explorer');
        await expect(page.locator('h1')).toContainText('Lake Explorer', { timeout: 15000 });

        // Verify Leaflet map container is initialized
        const leafletMap = page.locator('#explorer-map');
        await expect(leafletMap).toBeVisible({ timeout: 10000 });
    });

    test('opens context menu on right-click with create lake link and quick catch pin trigger', async ({ page }) => {
        await ensureAuthenticated(page, '/map/explorer');

        const leafletMap = page.locator('#explorer-map');
        await expect(leafletMap).toBeVisible({ timeout: 10000 });

        // Right-click center of map canvas (responsive for both desktop and mobile viewports)
        const box = await leafletMap.boundingBox();
        expect(box).not.toBeNull();
        await leafletMap.click({
            button: 'right',
            position: { x: Math.round(box.width / 2), y: Math.round(box.height / 2) },
        });

        const menu = page.locator('[data-testid="map-context-menu"]');
        await expect(menu).toBeVisible({ timeout: 5000 });
        await expect(page.locator('[data-testid="map-context-coords"]')).toContainText('°');

        const addLakeLink = page.locator('[data-testid="map-context-add-lake"]');
        await expect(addLakeLink).toHaveAttribute('href', /\/lake\/create\?lat=-?\d+\.\d+&lng=-?\d+\.\d+/);

        // Trigger Quick Catch Here and verify modal opens with pinned GPS coordinates
        await page.locator('[data-testid="map-context-quick-catch"]').click();
        await expect(menu).toBeHidden({ timeout: 5000 });
        await expect(page.locator('[data-testid="quick-catch-gps-status"]')).toContainText('Pinned (', { timeout: 10000 });
    });

    test('renders offline map pack download manager', async ({ page }) => {
        await ensureAuthenticated(page, '/map/offline');
        await expect(page.locator('h1')).toContainText('Offline Map Region Downloader', { timeout: 15000 });
    });
});
