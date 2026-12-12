// Stripe & PayPal payment flows through the public REST API, the hosted checkout pages
// (fake gateway) and the plugin's return handler.
import { test, expect } from '@playwright/test';
import {
	BASE, book, bookingRow, paymentRow, get, post, rest, sql, fakeState, fakeTamper, fakeFailNext,
	payStripe, cancelStripe, approvePayPal, cancelPayPal, resultOf, followRedirects, stripeSignature,
	clearMailLog, mailLog, findSlot,
} from '../helpers.js';

test.describe('Stripe Checkout', () => {
	test('full payment: slot is held, verified on return, booking confirmed', async () => {
		clearMailLog();
		const res = await book({ payment_method: 'stripe', pay_mode: 'full' });
		expect(res.status).toBe(200);
		const b = res.body;
		expect(b.status).toBe('pending');
		expect(b.payment_status).toBe('pending');
		expect(b.payment_session.mode).toBe('redirect');
		expect(b.payment_session.gateway).toBe('stripe');
		expect(b.payment_session.checkout_url).toContain('/stripe/checkout/cs_test_');

		// What Stripe received.
		const session = (await fakeState()).sessions.find((s) => s.id === b.payment_session.order_id);
		expect(session.amount_total).toBe(Math.round(b.pricing.due_now * 100));
		expect(session.currency).toBe('usd');
		expect(session.client_reference_id).toBe(b.booking_code);
		expect(session.idempotency_key).toBeTruthy();
		expect(session.success_url).toContain('cf_payment_return=1');

		// The slot is held while the customer is at Stripe.
		const slots = await get(`/slots?service_id=1&date=${b.booking_date}&employee_id=${b.employee_id}`);
		const same = slots.body.slots.find((s) => s.time === b.start_time_24);
		if (same) expect(same.available_spots).toBeLessThan(3);

		// Nothing confirmed yet, no customer confirmation email yet.
		expect(mailLog().some((m) => m.subject.includes('Booking Confirmed') && m.subject.includes(b.booking_code))).toBe(false);

		const final = await payStripe(b.payment_session.checkout_url);
		expect(resultOf(final)).toEqual({ result: 'paid', booking: b.booking_code });
		expect(final.startsWith(BASE)).toBe(true);
		expect(final).not.toContain('session_id=');

		const row = bookingRow(b.booking_code);
		expect(row.status).toBe('confirmed');
		expect(row.payment_status).toBe('paid');
		expect(row.paid_amount).toBe(b.pricing.due_now);
		expect(row.hold_expires_at).toBe('');

		const pay = paymentRow(b.booking_code);
		expect(pay.status).toBe('completed');
		expect(pay.transaction_id).toMatch(/^pi_/);

		expect(mailLog().some((m) => m.subject.includes('Booking Confirmed') && m.subject.includes(b.booking_code))).toBe(true);

		// Status endpoint (used by the front end) agrees.
		const st = await post('/bookings/status', { manage_token: b.manage_token });
		expect(st.body.status).toBe('confirmed');
		expect(st.body.balance_due).toBe(0);
	});

	test('a forged "success" return without payment does not confirm the booking', async () => {
		const b = (await book({ payment_method: 'stripe' })).body;
		const forged = `${BASE}/?page_id=5&cf_payment_return=1&cf_gateway=stripe&cf_status=success&cf_booking=${b.booking_code}&session_id=${b.payment_session.order_id}`;
		expect(resultOf(await followRedirects(forged)).result).toBe('failed');
		expect(bookingRow(b.booking_code).status).toBe('pending');

		// Someone else's session ID can't be used either.
		const other = (await book({ payment_method: 'stripe', skip: 1 })).body;
		await payStripe(other.payment_session.checkout_url);
		const swapped = `${BASE}/?page_id=5&cf_payment_return=1&cf_gateway=stripe&cf_status=success&cf_booking=${b.booking_code}&session_id=${other.payment_session.order_id}`;
		expect(resultOf(await followRedirects(swapped)).result).toBe('failed');
		expect(bookingRow(b.booking_code).status).toBe('pending');
	});

	test('rejects a payment whose amount does not match the booking', async () => {
		const b = (await book({ payment_method: 'stripe' })).body;
		await fakeTamper(true);
		try {
			expect(resultOf(await payStripe(b.payment_session.checkout_url)).result).toBe('failed');
		} finally {
			await fakeTamper(false);
		}
		expect(bookingRow(b.booking_code).status).toBe('pending');
		expect(paymentRow(b.booking_code).status).toBe('pending');
	});

	test('cancel at checkout keeps the hold; retry can switch to PayPal and pay', async () => {
		const b = (await book({ payment_method: 'stripe' })).body;
		expect(resultOf(await cancelStripe(b.payment_session.checkout_url)).result).toBe('cancelled');
		expect(bookingRow(b.booking_code).status).toBe('pending');

		const retry = await post('/payments/retry', { manage_token: b.manage_token, gateway: 'paypal', return_url: BASE + '/?page_id=5' });
		expect(retry.status).toBe(200);
		expect(retry.body.payment_session.gateway).toBe('paypal');

		expect(resultOf(await approvePayPal(retry.body.payment_session.checkout_url)).result).toBe('paid');
		const row = bookingRow(b.booking_code);
		expect(row.status).toBe('confirmed');
		expect(paymentRow(b.booking_code).gateway).toBe('paypal');

		// Retrying a paid booking is refused.
		const again = await post('/payments/retry', { manage_token: b.manage_token });
		expect(again.status).toBe(409);
	});

	test('a gateway outage cancels the hold and reports an error', async () => {
		const { date, slot } = await findSlot({ serviceId: 1 });
		await fakeFailNext('/v1/checkout/sessions', 500);
		const res = await book({ payment_method: 'stripe', booking_date: date, start_time: slot.time, employee_id: slot.employee_id });
		expect(res.status).toBe(502);
		expect(res.body.message).toMatch(/Stripe/);
		// The slot was released again.
		const after = await get(`/slots?service_id=1&date=${date}&employee_id=${slot.employee_id}`);
		expect(after.body.slots.some((s) => s.time === slot.time)).toBe(true);
	});

	test('the return URL may not redirect to another site', async () => {
		const b = (await book({ payment_method: 'stripe', return_url: 'https://evil.example/phish' })).body;
		const session = (await fakeState()).sessions.find((s) => s.id === b.payment_session.order_id);
		expect(session.success_url.startsWith(BASE)).toBe(true);
		expect(session.success_url).not.toContain('evil.example');
	});
});

test.describe('PayPal Orders v2', () => {
	test('deposit payment: approve, capture on return, booking confirmed with balance due', async () => {
		const res = await book({ payment_method: 'paypal', pay_mode: 'deposit' });
		expect(res.status).toBe(200);
		const b = res.body;
		expect(b.pricing.due_now).toBe(b.pricing.deposit_amount);
		expect(b.pricing.due_now).toBeLessThan(b.pricing.total_amount);
		expect(b.payment_session.checkout_url).toContain('/paypal/checkoutnow?token=');

		const order = (await fakeState()).orders.find((o) => o.id === b.payment_session.order_id);
		expect(order.intent).toBe('CAPTURE');
		expect(order.purchase_units[0].amount).toEqual({ currency_code: 'USD', value: b.pricing.due_now.toFixed(2) });
		expect(order.purchase_units[0].reference_id).toBe(b.booking_code);

		expect(resultOf(await approvePayPal(b.payment_session.checkout_url)).result).toBe('paid');
		const row = bookingRow(b.booking_code);
		expect(row.status).toBe('confirmed');
		expect(row.payment_status).toBe('deposit_paid');
		expect(row.paid_amount).toBe(b.pricing.deposit_amount);
		expect(paymentRow(b.booking_code).transaction_id).toMatch(/^CAP_/);
		expect((await fakeState()).orders.find((o) => o.id === b.payment_session.order_id).status).toBe('COMPLETED');
	});

	test('returning twice does not capture twice or double-count', async () => {
		const b = (await book({ payment_method: 'paypal' })).body;
		await approvePayPal(b.payment_session.checkout_url);
		const replay = `${BASE}/?page_id=5&cf_payment_return=1&cf_gateway=paypal&cf_status=success&cf_booking=${b.booking_code}&token=${b.payment_session.order_id}`;
		expect(resultOf(await followRedirects(replay)).result).toBe('paid');
		expect(bookingRow(b.booking_code).paid_amount).toBe(b.pricing.due_now);
		expect(sql(`SELECT COUNT(*) FROM wp_cf_payments WHERE reference='${b.booking_code}'`)).toBe('1');
	});

	test('an unapproved order is never captured', async () => {
		const b = (await book({ payment_method: 'paypal' })).body;
		const forged = `${BASE}/?page_id=5&cf_payment_return=1&cf_gateway=paypal&cf_status=success&cf_booking=${b.booking_code}&token=${b.payment_session.order_id}`;
		expect(resultOf(await followRedirects(forged)).result).toBe('failed');
		expect(bookingRow(b.booking_code).status).toBe('pending');
	});

	test('cancel on PayPal leaves the booking unpaid', async () => {
		const b = (await book({ payment_method: 'paypal' })).body;
		expect(resultOf(await cancelPayPal(b.payment_session.checkout_url)).result).toBe('cancelled');
		expect(bookingRow(b.booking_code).status).toBe('pending');
	});

	test('rejects a capture whose amount does not match', async () => {
		const b = (await book({ payment_method: 'paypal' })).body;
		await fakeTamper(true);
		try {
			expect(resultOf(await approvePayPal(b.payment_session.checkout_url)).result).toBe('failed');
		} finally {
			await fakeTamper(false);
		}
		expect(bookingRow(b.booking_code).status).toBe('pending');
	});
});

test.describe('Webhooks', () => {
	test('Stripe: signature is required; checkout.session.completed confirms without a return visit', async () => {
		const b = (await book({ payment_method: 'stripe' })).body;
		// Customer pays but closes the tab before coming back.
		await fetch(b.payment_session.checkout_url + '/pay', { redirect: 'manual' });
		const session = (await fakeState()).sessions.find((s) => s.id === b.payment_session.order_id);
		const payload = JSON.stringify({ id: 'evt_e2e_1', type: 'checkout.session.completed', data: { object: session } });

		const unsigned = await fetch(rest('/webhooks/stripe'), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: payload });
		expect(unsigned.status).toBe(400);
		const badSig = await fetch(rest('/webhooks/stripe'), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Stripe-Signature': stripeSignature(payload, 'whsec_wrong') }, body: payload });
		expect(badSig.status).toBe(400);
		const stale = await fetch(rest('/webhooks/stripe'), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Stripe-Signature': stripeSignature(payload, undefined, Math.floor(Date.now() / 1000) - 3600) }, body: payload });
		expect(stale.status).toBe(400);
		expect(bookingRow(b.booking_code).status).toBe('pending');

		const ok = await fetch(rest('/webhooks/stripe'), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Stripe-Signature': stripeSignature(payload) }, body: payload });
		expect(ok.status).toBe(200);
		expect(bookingRow(b.booking_code).status).toBe('confirmed');

		// Stripe retries deliveries — a replay is harmless.
		const replay = await fetch(rest('/webhooks/stripe'), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Stripe-Signature': stripeSignature(payload) }, body: payload });
		expect(replay.status).toBe(200);
		expect(bookingRow(b.booking_code).paid_amount).toBe(b.pricing.due_now);
	});

	test('Stripe: a forged "paid" session in a signed event is re-checked against our record', async () => {
		const b = (await book({ payment_method: 'stripe' })).body;
		const session = (await fakeState()).sessions.find((s) => s.id === b.payment_session.order_id);
		const fake = { ...session, payment_status: 'paid', amount_total: 100 };
		const payload = JSON.stringify({ id: 'evt_e2e_2', type: 'checkout.session.completed', data: { object: fake } });
		await fetch(rest('/webhooks/stripe'), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Stripe-Signature': stripeSignature(payload) }, body: payload });
		expect(bookingRow(b.booking_code).status).toBe('pending');
	});

	test('PayPal: verified CHECKOUT.ORDER.APPROVED captures and confirms; bad signature is rejected', async () => {
		const b = (await book({ payment_method: 'paypal' })).body;
		// Approve at PayPal without returning to the site.
		await fetch(b.payment_session.checkout_url + '&action=approve', { redirect: 'manual' });
		const payload = JSON.stringify({ id: 'WH-EVT-1', event_type: 'CHECKOUT.ORDER.APPROVED', resource: { id: b.payment_session.order_id } });
		const headers = (sig) => ({
			'Content-Type': 'application/json',
			'PAYPAL-AUTH-ALGO': 'SHA256withRSA',
			'PAYPAL-CERT-URL': 'https://api.sandbox.paypal.com/v1/notifications/certs/CERT',
			'PAYPAL-TRANSMISSION-ID': 'tx-1',
			'PAYPAL-TRANSMISSION-SIG': sig,
			'PAYPAL-TRANSMISSION-TIME': new Date().toISOString(),
		});
		const bad = await fetch(rest('/webhooks/paypal'), { method: 'POST', headers: headers('bad'), body: payload });
		expect(bad.status).toBe(400);
		expect(bookingRow(b.booking_code).status).toBe('pending');

		const ok = await fetch(rest('/webhooks/paypal'), { method: 'POST', headers: headers('good-signature'), body: payload });
		expect(ok.status).toBe(200);
		expect(bookingRow(b.booking_code).status).toBe('confirmed');
	});
});

test.describe('Holds and expiry', () => {
	test('an unpaid hold expires, frees the slot, and a late return reports "expired"', async () => {
		const b = (await book({ payment_method: 'stripe' })).body;
		sql(`UPDATE wp_cf_appointments SET hold_expires_at = DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE) WHERE booking_code = '${b.booking_code}'`);

		// Any availability lookup sweeps stale holds.
		const slots = await get(`/slots?service_id=1&date=${b.booking_date}&employee_id=${b.employee_id}`);
		expect(slots.body.slots.find((s) => s.time === b.start_time_24)).toBeTruthy();
		expect(bookingRow(b.booking_code).status).toBe('cancelled');
		expect(bookingRow(b.booking_code).payment_status).toBe('expired');
		expect(paymentRow(b.booking_code).status).toBe('expired');

		const late = `${BASE}/?page_id=5&cf_payment_return=1&cf_gateway=stripe&cf_status=success&cf_booking=${b.booking_code}&session_id=${b.payment_session.order_id}`;
		expect(resultOf(await followRedirects(late)).result).toBe('expired');

		const retry = await post('/payments/retry', { manage_token: b.manage_token });
		expect(retry.status).toBe(409);
	});

	test('a payment that lands after expiry re-instates the booking when the slot is still free', async () => {
		const b = (await book({ payment_method: 'stripe' })).body;
		await fetch(b.payment_session.checkout_url + '/pay', { redirect: 'manual' }); // paid at Stripe…
		sql(`UPDATE wp_cf_appointments SET hold_expires_at = DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE) WHERE booking_code = '${b.booking_code}'`);
		await get('/slots?service_id=1&date=' + b.booking_date); // …but the hold was swept before the webhook arrived.
		expect(bookingRow(b.booking_code).status).toBe('cancelled');

		const session = (await fakeState()).sessions.find((s) => s.id === b.payment_session.order_id);
		const payload = JSON.stringify({ id: 'evt_late', type: 'checkout.session.completed', data: { object: session } });
		const ok = await fetch(rest('/webhooks/stripe'), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Stripe-Signature': stripeSignature(payload) }, body: payload });
		expect(ok.status).toBe(200);
		const row = bookingRow(b.booking_code);
		expect(row.status).toBe('confirmed');
		expect(row.payment_status).toBe('paid');
	});
});

test.describe('Refunds (admin)', () => {
	test('partial then full Stripe refund', async () => {
		const b = (await book({ payment_method: 'stripe' })).body;
		await payStripe(b.payment_session.checkout_url);
		const pay = paymentRow(b.booking_code);

		const part = await post('/admin/payments/refund', { payment_id: pay.id, amount: 20 }, { admin: true });
		expect(part.status).toBe(200);
		expect(paymentRow(b.booking_code).refunded_amount).toBe(20);
		expect(paymentRow(b.booking_code).status).toBe('partially_refunded');

		const tooMuch = await post('/admin/payments/refund', { payment_id: pay.id, amount: 100000 }, { admin: true });
		expect(tooMuch.status).toBe(400);

		const rest_ = await post('/admin/payments/refund', { payment_id: pay.id }, { admin: true });
		expect(rest_.status).toBe(200);
		expect(paymentRow(b.booking_code).status).toBe('refunded');
		expect(paymentRow(b.booking_code).refunded_amount).toBe(pay.amount);

		const refunds = (await fakeState()).refunds.filter((r) => r.payment_intent === pay.transaction_id);
		expect(refunds.map((r) => r.amount)).toEqual([2000, Math.round((pay.amount - 20) * 100)]);
		expect(bookingRow(b.booking_code).payment_status).toBe('refunded');
	});

	test('PayPal refund uses the capture ID', async () => {
		const b = (await book({ payment_method: 'paypal' })).body;
		await approvePayPal(b.payment_session.checkout_url);
		const pay = paymentRow(b.booking_code);
		const res = await post('/admin/payments/refund', { payment_id: pay.id }, { admin: true });
		expect(res.status).toBe(200);
		const refund = (await fakeState()).refunds.find((r) => r.capture_id === pay.transaction_id);
		expect(refund).toBeTruthy();
		expect(refund.amount).toEqual({ currency_code: 'USD', value: pay.amount.toFixed(2) });
	});

	test('refunds require an administrator', async () => {
		const res = await post('/admin/payments/refund', { payment_id: 1 });
		expect(res.status).toBe(401);
	});
});
