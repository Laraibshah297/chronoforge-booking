// @ts-check
import { test, expect } from '@playwright/test';
import { wp } from '../helpers.js';
import { watchErrors } from './ui-helpers.js';

// Pages for the shortcodes behind the Elementor widgets, created for this file only.
let pageId = 0;

test.beforeAll(() => {
	const content = [
		'[chronoforge_button text="Book a consult" service="1" accent="#e11d48"]',
		'[chronoforge_team columns="2"]',
		'[chronoforge_catalog columns="2" show_search="no"]',
	].join('\n\n');
	pageId = Number(wp('post', 'create', '--post_type=page', '--post_status=publish', '--post_title=Widgets', `--post_content=${content}`, '--porcelain'));
});

test.afterAll(() => {
	if (pageId) wp('post', 'delete', String(pageId), '--force');
});

test.describe('Widgets (shortcodes behind the Elementor widgets)', () => {
	test('Book Now button opens the booking form in a popup, locked to its service', async ({ page }) => {
		const errors = watchErrors(page);
		await page.goto(`/?page_id=${pageId}`);
		const btn = page.locator('.cf-book-button-wrap .cf-book-now');
		await expect(btn).toHaveText('Book a consult');
		await btn.click();

		const modal = page.locator('.cf-modal');
		await expect(modal).toBeVisible();
		await expect(modal.locator('[data-select-service]')).toHaveCount(1);
		await expect(modal.locator('[data-select-service="1"]')).toBeVisible();
		// The button's brand colour is carried into the popup.
		const accent = await modal.locator('.cf-wizard-mount').evaluate((el) => getComputedStyle(el).getPropertyValue('--cf-accent-brand').trim());
		expect(accent).toBe('#e11d48');

		await page.keyboard.press('Escape');
		await expect(modal).toBeHidden();
		await expect(btn).toBeFocused();
		expect(errors).toEqual([]);
	});

	test('team cards book with that staff member', async ({ page }) => {
		const errors = watchErrors(page);
		await page.goto(`/?page_id=${pageId}`);
		const cards = page.locator('.cf-team-card');
		expect(await cards.count()).toBeGreaterThan(0);
		const first = cards.first();
		const empId = await first.getAttribute('data-employee-id');
		await expect(first.locator('.cf-team-name')).not.toBeEmpty();
		await first.locator('.cf-book-now').click();

		const modal = page.locator('.cf-modal');
		await expect(modal).toBeVisible();
		await expect(modal.locator('[data-pick-emp]')).toHaveCount(1);
		await expect(modal.locator(`[data-pick-emp="${empId}"]`)).toHaveClass(/is-selected/);
		await modal.locator('.cf-modal-close').click();
		await expect(modal).toBeHidden();
		expect(errors).toEqual([]);
	});

	test('catalog honours columns and hides search when asked', async ({ page }) => {
		const errors = watchErrors(page);
		await page.setViewportSize({ width: 1280, height: 900 });
		await page.goto(`/?page_id=${pageId}`);
		const grid = page.locator('.cf-catalog-mount .cf-catalog-grid');
		await expect(grid.locator('.cf-catalog-card').first()).toBeVisible();
		const cols = await grid.evaluate((el) => getComputedStyle(el).gridTemplateColumns.split(' ').length);
		expect(cols).toBe(2);
		await expect(page.locator('#cf-catalog-search')).toHaveCount(0);
		expect(errors).toEqual([]);
	});
});
