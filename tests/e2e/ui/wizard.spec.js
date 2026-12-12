// @ts-check
import { test, expect } from '@playwright/test';
import { bookingRow, paymentRow, uniqueEmail, mailLog, clearMailLog } from '../helpers.js';
import { watchErrors, wizardToDetails, fillCustomer } from './ui-helpers.js';

test.describe('Booking wizard (browser)', () => {
	test('card payment through Stripe Checkout confirms the booking', async ({ page }) => {
		const errors = watchErrors(page);
		clearMailLog();
		const email = uniqueEmail('ui.stripe');

		await wizardToDetails(page);
		await fillCustomer(page, email);
		await page.locator('[data-gateway="stripe"]').click();
		await page.locator('#cf-submit-booking-btn').click();

		// Customer lands on the (fake) Stripe hosted checkout page.
		await page.waitForURL(/127\.0\.0\.1:4242\/stripe\/checkout\//);
		await page.getByTestId('stripe-pay').click();

		// Back on the booking page with a verified result.
		await page.waitForURL(/cf_payment_result=paid/);
		const receipt = page.locator('[data-booking-status]');
		await expect(receipt).toHaveAttribute('data-booking-status', 'confirmed');
		await expect(page.getByText('Payment received')).toBeVisible();
		await expect(page.locator('#cf-download-ics-btn')).toBeVisible();

		const code = (await page.getByTestId('cf-booking-code').textContent()).trim();
		const row = bookingRow(code);
		expect(row.status).toBe('confirmed');
		expect(row.paid_amount).toBe(row.total_amount);
		expect(paymentRow(code).status).toBe('completed');
		expect(mailLog().some((m) => m.to === email)).toBe(true);

		// The return URL is single-use: reloading must not break or double-process anything.
		await page.reload();
		await expect(page.locator('[data-select-service]').first()).toBeVisible();
		expect(errors).toEqual([]);
	});

	test('cancelling at PayPal keeps the hold, then paying by card confirms it', async ({ page }) => {
		const errors = watchErrors(page);
		await wizardToDetails(page);
		await fillCustomer(page, uniqueEmail('ui.paypal'));
		await page.locator('[data-gateway="paypal"]').click();
		await page.locator('#cf-submit-booking-btn').click();

		await page.waitForURL(/127\.0\.0\.1:4242\/paypal\/checkoutnow/);
		await page.getByTestId('paypal-cancel').click();

		await page.waitForURL(/cf_payment_result=cancelled/);
		await expect(page.locator('[data-booking-status]')).toHaveAttribute('data-booking-status', 'pending');
		await expect(page.getByText('Payment was cancelled')).toBeVisible();
		const code = (await page.getByTestId('cf-booking-code').textContent()).trim();
		expect(bookingRow(code).status).toBe('pending');

		// Switch to card from the receipt screen.
		await page.locator('[data-retry-gateway="stripe"]').click();
		await page.waitForURL(/127\.0\.0\.1:4242\/stripe\/checkout\//);
		await page.getByTestId('stripe-pay').click();
		await page.waitForURL(/cf_payment_result=paid/);
		await expect(page.locator('[data-booking-status]')).toHaveAttribute('data-booking-status', 'confirmed');

		const row = bookingRow(code);
		expect(row.status).toBe('confirmed');
		const pay = paymentRow(code);
		expect(pay.gateway).toBe('stripe');
		expect(pay.status).toBe('completed');
		expect(errors).toEqual([]);
	});

	test('cancel booking from the receipt releases the slot', async ({ page }) => {
		const errors = watchErrors(page);
		await wizardToDetails(page);
		await fillCustomer(page, uniqueEmail('ui.abandon'));
		await page.locator('[data-gateway="stripe"]').click();
		await page.locator('#cf-submit-booking-btn').click();
		await page.waitForURL(/127\.0\.0\.1:4242\/stripe\/checkout\//);
		await page.getByTestId('stripe-cancel').click();
		await page.waitForURL(/cf_payment_result=cancelled/);

		const code = (await page.getByTestId('cf-booking-code').textContent()).trim();
		await page.locator('#cf-abandon-btn').click();
		await expect(page.getByText('time slot released')).toBeVisible();
		expect(bookingRow(code).status).toBe('cancelled');
		expect(errors).toEqual([]);
	});

	test('pay at venue books immediately without leaving the site', async ({ page }) => {
		const errors = watchErrors(page);
		await wizardToDetails(page);
		await fillCustomer(page, uniqueEmail('ui.onsite'));
		await page.locator('[data-gateway="onsite"]').click();
		await page.locator('#cf-submit-booking-btn').click();

		await expect(page.locator('[data-booking-status]')).toHaveAttribute('data-booking-status', 'confirmed');
		await expect(page.getByText("You're booked!")).toBeVisible();
		expect(page.url()).toContain('localhost:8080');
		const code = (await page.getByTestId('cf-booking-code').textContent()).trim();
		const row = bookingRow(code);
		expect(row.status).toBe('confirmed');
		expect(row.paid_amount).toBe(0);
		expect(errors).toEqual([]);
	});

	test('details step blocks submission when required fields are empty', async ({ page }) => {
		const errors = watchErrors(page);
		await wizardToDetails(page);
		await page.locator('#cf-submit-booking-btn').click();
		await expect(page.getByRole('alert')).toContainText('first name and email');
		await expect(page.locator('#cf-cust-email')).toBeVisible(); // still on step 4
		expect(errors).toEqual([]);
	});
});
