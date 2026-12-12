/**
 * Shared helpers for the ChronoForge e2e suite.
 */
import { execFileSync } from 'node:child_process';
import { createHmac } from 'node:crypto';

export const BASE = process.env.CF_BASE_URL || 'http://localhost:8080';
export const FAKE = process.env.CF_FAKE_GATEWAY_ORIGIN || 'http://127.0.0.1:4242';
export const STRIPE_WEBHOOK_SECRET = 'whsec_e2e_test_secret';

const ADMIN_USER = process.env.CF_ADMIN_USER || 'admin';
const ADMIN_PASS = process.env.CF_ADMIN_APP_PASSWORD || '';

/** Build a REST URL that works with plain permalinks (?rest_route=). */
export function rest(path) {
	const [p, q] = path.split('?');
	return `${BASE}/?rest_route=/chronoforge/v1${p}${q ? '&' + q : ''}`;
}

export function adminHeaders() {
	if (!ADMIN_PASS) throw new Error('Set CF_ADMIN_APP_PASSWORD to an administrator application password.');
	return { Authorization: 'Basic ' + Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64') };
}

async function asJson(res) {
	const text = await res.text();
	let body;
	try {
		body = JSON.parse(text);
	} catch (e) {
		body = { raw: text };
	}
	return { status: res.status, body, headers: res.headers };
}

export async function api(method, path, data, { admin = false, headers = {} } = {}) {
	const res = await fetch(rest(path), {
		method,
		headers: { 'Content-Type': 'application/json', ...(admin ? adminHeaders() : {}), ...headers },
		body: data === undefined ? undefined : typeof data === 'string' ? data : JSON.stringify(data),
		redirect: 'manual',
	});
	return asJson(res);
}

export const get = (path, opts) => api('GET', path, undefined, opts);
export const post = (path, data, opts) => api('POST', path, data, opts);

/** Run a WP-CLI command against the test site. */
export function wp(...args) {
	const bin = process.env.CF_WP_CLI || 'wp';
	return execFileSync(bin, args, { encoding: 'utf8' }).trim();
}

export function sql(query) {
	return wp('db', 'query', query, '--skip-column-names');
}

export function mailLog() {
	try {
		return JSON.parse(wp('option', 'get', 'cf_test_mail_log', '--format=json'));
	} catch (e) {
		return [];
	}
}

export function clearMailLog() {
	try {
		wp('option', 'delete', 'cf_test_mail_log');
	} catch (e) {
		/* not set */
	}
}

/** Follow a redirect chain manually (fetch can't follow 303 → other origin reliably with cookies). */
export async function followRedirects(url, max = 10) {
	let current = url;
	for (let i = 0; i < max; i++) {
		const res = await fetch(current, { redirect: 'manual' });
		const loc = res.headers.get('location');
		if (res.status >= 300 && res.status < 400 && loc) {
			current = new URL(loc, current).toString();
			continue;
		}
		return current;
	}
	throw new Error('Too many redirects from ' + url);
}

export async function fakeState() {
	return (await fetch(FAKE + '/__state')).json();
}

export async function fakeTamper(on) {
	await fetch(`${FAKE}/__tamper?on=${on ? 1 : 0}`);
}

export async function fakeFailNext(path, status = 500) {
	await fetch(`${FAKE}/__fail?path=${encodeURIComponent(path)}&status=${status}`);
}

/** Stripe-Signature header for a payload, as Stripe computes it. */
export function stripeSignature(payload, secret = STRIPE_WEBHOOK_SECRET, ts = Math.floor(Date.now() / 1000)) {
	const sig = createHmac('sha256', secret).update(`${ts}.${payload}`).digest('hex');
	return `t=${ts},v1=${sig}`;
}

/** Find the first date (from tomorrow, up to 45 days out) with an open slot. */
export async function findSlot({ serviceId, employeeId = 0, persons = 1, skip = 0, minDays = 1 } = {}) {
	for (let d = minDays; d < 45; d++) {
		const date = new Date(Date.now() + d * 86400000).toISOString().slice(0, 10);
		const res = await get(`/slots?service_id=${serviceId}&date=${date}&employee_id=${employeeId}&persons=${persons}`);
		const slots = (res.body && res.body.slots) || [];
		if (slots.length > skip) {
			return { date, slot: slots[skip], slots };
		}
	}
	throw new Error('No free slot found for service ' + serviceId);
}

let counter = 0;
export function uniqueEmail(tag = 'cust') {
	counter += 1;
	return `${tag}.${Date.now()}.${counter}@example.test`;
}

/** Book an appointment through the public API. */
export async function book(overrides = {}) {
	const serviceId = overrides.service_id || 1;
	const { date, slot } = overrides.booking_date
		? { date: overrides.booking_date, slot: { time: overrides.start_time, employee_id: overrides.employee_id } }
		: await findSlot({ serviceId, employeeId: overrides.employee_id || 0, persons: overrides.persons || 1, skip: overrides.skip || 0 });
	const body = {
		service_id: serviceId,
		employee_id: slot.employee_id,
		booking_date: date,
		start_time: slot.time,
		persons: 1,
		payment_method: 'onsite',
		pay_mode: 'full',
		custom_fields: { goal: 'E2E test' },
		return_url: BASE + '/?page_id=5',
		customer: { first_name: 'E2E', last_name: 'Tester', email: uniqueEmail(), phone: '+1 555 0100' },
		...overrides,
	};
	delete body.skip;
	return post('/bookings', body);
}

export function bookingRow(code) {
	const out = sql(`SELECT status, payment_status, paid_amount, total_amount, IFNULL(hold_expires_at,'none') FROM wp_cf_appointments WHERE booking_code = '${code.replace(/[^A-Z0-9-]/gi, '')}'`);
	const [status, payment_status, paid_amount, total_amount, hold] = out.split('\t');
	return { status, payment_status, paid_amount: Number(paid_amount), total_amount: Number(total_amount), hold_expires_at: hold === 'none' ? '' : hold };
}

export function paymentRow(reference) {
	const out = sql(`SELECT id, status, amount, refunded_amount, gateway, transaction_id FROM wp_cf_payments WHERE reference = '${reference.replace(/[^A-Z0-9-]/gi, '')}' ORDER BY id DESC LIMIT 1`);
	const [id, status, amount, refunded_amount, gateway, transaction_id] = out.split('\t');
	return { id: Number(id), status, amount: Number(amount), refunded_amount: Number(refunded_amount), gateway, transaction_id };
}

/** Customer returns from the gateway: follow the hosted page's action and our site's redirect. */
export async function payStripe(checkoutUrl) {
	return followRedirects(checkoutUrl + '/pay');
}
export async function cancelStripe(checkoutUrl) {
	return followRedirects(checkoutUrl + '/cancel');
}
export async function approvePayPal(checkoutUrl) {
	return followRedirects(checkoutUrl + '&action=approve');
}
export async function cancelPayPal(checkoutUrl) {
	return followRedirects(checkoutUrl + '&action=cancel');
}

export function resultOf(finalUrl) {
	const u = new URL(finalUrl);
	return { result: u.searchParams.get('cf_payment_result'), booking: u.searchParams.get('cf_booking') };
}
