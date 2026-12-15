/**
 * Puts the test site into a known configuration before the suite runs:
 * Stripe + PayPal (pointed at the fake server by the mu-plugin) + pay on site, all enabled.
 */
import { post, wp, FAKE, BASE, STRIPE_WEBHOOK_SECRET } from './helpers.js';

export default async function globalSetup() {
	await fetch(FAKE + '/__reset').catch(() => {});
	if (process.env.CF_SKIP_WP_SETUP) {
		return; // demo-only run: no WordPress site involved
	}

	// A fresh install has no catalog: load the demo services, staff and events (409 = already has data).
	const demo = await post('/admin/demo', {}, { admin: true });
	if (demo.status !== 200 && demo.status !== 409) {
		throw new Error('Could not load demo data: ' + JSON.stringify(demo.body));
	}

	const res = await post(
		'/admin/settings',
		{
			currency: 'USD',
			currency_symbol: '$',
			stripe_enabled: 1,
			stripe_publishable_key: 'pk_test_e2e',
			stripe_secret_key: 'sk_test_e2e_1234',
			stripe_webhook_secret: STRIPE_WEBHOOK_SECRET,
			paypal_enabled: 1,
			paypal_mode: 'sandbox',
			paypal_client_id: 'AX_e2e_client',
			paypal_client_secret: 'e2e_secret',
			paypal_webhook_id: 'WH-E2E',
			onsite_enabled: 1,
			payment_hold_minutes: 30,
			min_Cancel_notice_hours: 12,
			min_lead_minutes: 30,
			max_advance_days: 90,
			rate_limit_per_hour: 0, // the suite books far more than a real visitor would
			bank_enabled: 0,
			customer_portal_url: BASE + '/?page_id=7',
			staff_portal_url: BASE + '/?page_id=8',
		},
		{ admin: true }
	);
	if (res.status !== 200) {
		throw new Error('Could not configure the test site: ' + JSON.stringify(res.body));
	}
	if (!res.body.gateways || !res.body.gateways.stripe || !res.body.gateways.paypal) {
		throw new Error('Gateways not ready after setup: ' + JSON.stringify(res.body.gateways));
	}
	// Fresh PayPal token cache for each run.
	try {
		wp('transient', 'delete', '--all');
	} catch (e) {
		/* ignore */
	}
}
