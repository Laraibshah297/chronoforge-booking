/**
 * Local stand-in for the Stripe and PayPal REST APIs, used by the end-to-end tests.
 *
 * It implements the subset of endpoints ChronoForge calls, with the same request/response
 * shapes, plus tiny hosted "checkout" pages that behave like Stripe Checkout / PayPal
 * approval (Pay → redirect to success URL, Cancel → redirect to cancel URL).
 *
 * Point the plugin at it with the `chronoforge_stripe_api_base` / `chronoforge_paypal_api_base`
 * filters (see tests/e2e/mu-plugin/cf-fake-gateways.php).
 *
 * Usage: node tests/e2e/fake-gateways.mjs [port]
 */
import http from 'node:http';
import { URL } from 'node:url';
import { randomBytes } from 'node:crypto';

const PORT = Number(process.argv[2] || process.env.FAKE_GATEWAY_PORT || 4242);
const ORIGIN = `http://127.0.0.1:${PORT}`;

const state = {
	sessions: new Map(),
	orders: new Map(),
	refunds: [],
	requests: [],
	failNext: null, // e.g. { path: '/v1/checkout/sessions', status: 500 }
	tamperAmount: false, // when true, a paid session/capture reports 1 unit less than requested
};

const id = (prefix) => `${prefix}_${randomBytes(8).toString('hex')}`;

function send(res, status, body, headers = {}) {
	const isString = typeof body === 'string';
	res.writeHead(status, {
		'Content-Type': isString ? 'text/html; charset=utf-8' : 'application/json',
		...headers,
	});
	res.end(isString ? body : JSON.stringify(body));
}

function redirect(res, location) {
	res.writeHead(303, { Location: location });
	res.end();
}

function readBody(req) {
	return new Promise((resolve) => {
		let data = '';
		req.on('data', (c) => (data += c));
		req.on('end', () => resolve(data));
	});
}

/** Parse Stripe-style bracketed form fields into a nested object. */
function parseForm(raw) {
	const out = {};
	for (const [key, value] of new URLSearchParams(raw)) {
		const parts = key.replace(/\]/g, '').split('[');
		let cur = out;
		parts.forEach((p, i) => {
			if (i === parts.length - 1) {
				cur[p] = value;
			} else {
				cur[p] = cur[p] || {};
				cur = cur[p];
			}
		});
	}
	return out;
}

function page(title, inner) {
	return `<!doctype html><html><head><meta charset="utf-8"><title>${title}</title>
<style>body{font-family:system-ui;max-width:420px;margin:60px auto;padding:24px;border:1px solid #ddd;border-radius:12px}
a.btn,button{display:inline-block;padding:10px 18px;margin:6px 6px 0 0;border-radius:8px;border:0;background:#635bff;color:#fff;text-decoration:none;font-size:15px;cursor:pointer}
a.cancel{background:#999}</style></head><body>${inner}</body></html>`;
}

// ---------------------------------------------------------------- Stripe

function stripeAuthOk(req) {
	const auth = req.headers.authorization || '';
	return /^Bearer (sk|rk)_(test|live)_/.test(auth);
}

async function handleStripe(req, res, url) {
	const path = url.pathname.replace(/^\/v1/, '');

	if (!stripeAuthOk(req)) {
		return send(res, 401, { error: { type: 'invalid_request_error', message: 'Invalid API Key provided.' } });
	}

	if (req.method === 'GET' && path === '/balance') {
		return send(res, 200, { object: 'balance', available: [{ amount: 0, currency: 'usd' }], livemode: false });
	}

	if (req.method === 'POST' && path === '/checkout/sessions') {
		const f = parseForm(await readBody(req));
		const sid = id('cs_test');
		const amount = Number(f.line_items?.['0']?.price_data?.unit_amount || 0) * Number(f.line_items?.['0']?.quantity || 1);
		const session = {
			id: sid,
			object: 'checkout.session',
			url: `${ORIGIN}/stripe/checkout/${sid}`,
			mode: f.mode,
			status: 'open',
			payment_status: 'unpaid',
			amount_total: amount,
			currency: f.line_items?.['0']?.price_data?.currency,
			client_reference_id: f.client_reference_id,
			customer_email: f.customer_email || null,
			metadata: f.metadata || {},
			success_url: f.success_url,
			cancel_url: f.cancel_url,
			expires_at: Number(f.expires_at || 0),
			payment_intent: null,
			product_name: f.line_items?.['0']?.price_data?.product_data?.name,
			idempotency_key: req.headers['idempotency-key'] || null,
		};
		if (!session.success_url || !session.success_url.includes('{CHECKOUT_SESSION_ID}')) {
			return send(res, 400, { error: { message: 'success_url must include {CHECKOUT_SESSION_ID} for this test server.' } });
		}
		if (session.expires_at && session.expires_at - Date.now() / 1000 < 1790) {
			return send(res, 400, { error: { message: 'expires_at must be at least 30 minutes in the future.' } });
		}
		state.sessions.set(sid, session);
		return send(res, 200, session);
	}

	let m = path.match(/^\/checkout\/sessions\/([^/]+)$/);
	if (req.method === 'GET' && m) {
		const s = state.sessions.get(decodeURIComponent(m[1]));
		return s ? send(res, 200, s) : send(res, 404, { error: { message: 'No such checkout.session' } });
	}

	if (req.method === 'POST' && path === '/refunds') {
		const f = parseForm(await readBody(req));
		const refund = { id: id('re'), object: 'refund', status: 'succeeded', amount: Number(f.amount || 0), payment_intent: f.payment_intent };
		state.refunds.push({ gateway: 'stripe', ...refund });
		return send(res, 200, refund);
	}

	return send(res, 404, { error: { message: `Unrecognized request URL (${req.method}: ${url.pathname})` } });
}

function stripeHostedPage(req, res, url) {
	const m = url.pathname.match(/^\/stripe\/checkout\/([^/]+)(\/pay|\/cancel)?$/);
	const s = m && state.sessions.get(m[1]);
	if (!s) return send(res, 404, page('Not found', '<p>Unknown session</p>'));

	if (m[2] === '/pay') {
		s.status = 'complete';
		s.payment_status = 'paid';
		s.payment_intent = id('pi');
		if (state.tamperAmount) s.amount_total -= 100;
		return redirect(res, s.success_url.replace('{CHECKOUT_SESSION_ID}', s.id));
	}
	if (m[2] === '/cancel') {
		return redirect(res, s.cancel_url);
	}
	const amount = (s.amount_total / 100).toFixed(2);
	return send(
		res,
		200,
		page(
			'Fake Stripe Checkout',
			`<h2 data-testid="stripe-checkout">Fake Stripe Checkout</h2>
<p data-testid="stripe-product">${s.product_name || ''}</p>
<p>Total: <strong data-testid="stripe-amount">${amount} ${String(s.currency).toUpperCase()}</strong></p>
<p>Reference: <code>${s.client_reference_id}</code></p>
<a class="btn" data-testid="stripe-pay" href="/stripe/checkout/${s.id}/pay">Pay</a>
<a class="btn cancel" data-testid="stripe-cancel" href="/stripe/checkout/${s.id}/cancel">← Back</a>`
		)
	);
}

// ---------------------------------------------------------------- PayPal

async function handlePayPal(req, res, url) {
	const path = url.pathname.replace(/^\/paypal/, '');

	if (req.method === 'POST' && path === '/v1/oauth2/token') {
		const auth = req.headers.authorization || '';
		if (!auth.startsWith('Basic ')) return send(res, 401, { error: 'invalid_client' });
		const [cid, secret] = Buffer.from(auth.slice(6), 'base64').toString().split(':');
		if (!cid || !secret || secret === 'wrong') {
			return send(res, 401, { error: 'invalid_client', error_description: 'Client Authentication failed' });
		}
		return send(res, 200, { access_token: id('A21AA'), token_type: 'Bearer', expires_in: 32400 });
	}

	if (!(req.headers.authorization || '').startsWith('Bearer A21AA_')) {
		return send(res, 401, { name: 'AUTHENTICATION_FAILURE', message: 'Authentication failed due to invalid authentication credentials.' });
	}

	if (req.method === 'POST' && path === '/v2/checkout/orders') {
		const body = JSON.parse((await readBody(req)) || '{}');
		const oid = randomBytes(8).toString('hex').toUpperCase();
		const unit = body.purchase_units?.[0] || {};
		const ctx = body.payment_source?.paypal?.experience_context || {};
		const order = {
			id: oid,
			status: 'PAYER_ACTION_REQUIRED',
			intent: body.intent,
			purchase_units: [{ reference_id: unit.reference_id, custom_id: unit.custom_id, invoice_id: unit.invoice_id, description: unit.description, amount: unit.amount }],
			return_url: ctx.return_url,
			cancel_url: ctx.cancel_url,
			links: [
				{ href: `${ORIGIN}/paypal/v2/checkout/orders/${oid}`, rel: 'self', method: 'GET' },
				{ href: `${ORIGIN}/paypal/checkoutnow?token=${oid}`, rel: 'payer-action', method: 'GET' },
			],
		};
		state.orders.set(oid, order);
		return send(res, 200, order);
	}

	let m = path.match(/^\/v2\/checkout\/orders\/([^/]+)\/capture$/);
	if (req.method === 'POST' && m) {
		const o = state.orders.get(m[1]);
		if (!o) return send(res, 404, { name: 'RESOURCE_NOT_FOUND', message: 'The specified resource does not exist.', details: [{ issue: 'INVALID_RESOURCE_ID' }] });
		if (o.status === 'COMPLETED') {
			return send(res, 422, { name: 'UNPROCESSABLE_ENTITY', message: 'The requested action could not be performed.', details: [{ issue: 'ORDER_ALREADY_CAPTURED' }] });
		}
		if (o.status !== 'APPROVED') {
			return send(res, 422, { name: 'UNPROCESSABLE_ENTITY', message: 'The requested action could not be performed.', details: [{ issue: 'ORDER_NOT_APPROVED' }] });
		}
		const amt = { ...o.purchase_units[0].amount };
		if (state.tamperAmount) amt.value = (Number(amt.value) - 1).toFixed(2);
		o.status = 'COMPLETED';
		o.purchase_units[0].payments = { captures: [{ id: id('CAP').toUpperCase(), status: 'COMPLETED', amount: amt }] };
		return send(res, 201, o);
	}

	m = path.match(/^\/v2\/checkout\/orders\/([^/]+)$/);
	if (req.method === 'GET' && m) {
		const o = state.orders.get(m[1]);
		return o ? send(res, 200, o) : send(res, 404, { name: 'RESOURCE_NOT_FOUND', message: 'Not found' });
	}

	m = path.match(/^\/v2\/payments\/captures\/([^/]+)\/refund$/);
	if (req.method === 'POST' && m) {
		const body = JSON.parse((await readBody(req)) || '{}');
		const refund = { id: id('RF').toUpperCase(), status: 'COMPLETED', amount: body.amount || null, capture_id: m[1] };
		state.refunds.push({ gateway: 'paypal', ...refund });
		return send(res, 201, refund);
	}

	if (req.method === 'POST' && path === '/v1/notifications/verify-webhook-signature') {
		const body = JSON.parse((await readBody(req)) || '{}');
		const ok = body.transmission_sig && body.transmission_sig !== 'bad';
		return send(res, 200, { verification_status: ok ? 'SUCCESS' : 'FAILURE' });
	}

	return send(res, 404, { name: 'NOT_FOUND', message: `No route ${req.method} ${url.pathname}` });
}

function paypalHostedPage(req, res, url) {
	const token = url.searchParams.get('token');
	const o = token && state.orders.get(token);
	if (!o) return send(res, 404, page('Not found', '<p>Unknown order</p>'));
	const action = url.searchParams.get('action');
	if (action === 'approve') {
		o.status = 'APPROVED';
		const sep = o.return_url.includes('?') ? '&' : '?';
		return redirect(res, `${o.return_url}${sep}token=${o.id}&PayerID=FAKEPAYER123`);
	}
	if (action === 'cancel') {
		const sep = o.cancel_url.includes('?') ? '&' : '?';
		return redirect(res, `${o.cancel_url}${sep}token=${o.id}`);
	}
	const a = o.purchase_units[0].amount;
	return send(
		res,
		200,
		page(
			'Fake PayPal',
			`<h2 data-testid="paypal-checkout">Fake PayPal</h2>
<p>${o.purchase_units[0].description || ''}</p>
<p>Total: <strong data-testid="paypal-amount">${a.value} ${a.currency_code}</strong></p>
<a class="btn" data-testid="paypal-approve" href="/paypal/checkoutnow?token=${o.id}&action=approve">Pay Now</a>
<a class="btn cancel" data-testid="paypal-cancel" href="/paypal/checkoutnow?token=${o.id}&action=cancel">Cancel and return</a>`
		)
	);
}

// ---------------------------------------------------------------- Server

const server = http.createServer(async (req, res) => {
	const url = new URL(req.url, ORIGIN);
	state.requests.push({ method: req.method, path: url.pathname, at: Date.now() });

	try {
		if (url.pathname === '/__state') {
			return send(res, 200, {
				sessions: [...state.sessions.values()],
				orders: [...state.orders.values()],
				refunds: state.refunds,
				requests: state.requests.slice(-200),
			});
		}
		if (url.pathname === '/__reset') {
			state.sessions.clear();
			state.orders.clear();
			state.refunds = [];
			state.requests = [];
			state.failNext = null;
			state.tamperAmount = false;
			return send(res, 200, { ok: true });
		}
		if (url.pathname === '/__tamper') {
			state.tamperAmount = url.searchParams.get('on') !== '0';
			return send(res, 200, { tamperAmount: state.tamperAmount });
		}
		if (url.pathname === '/__fail') {
			state.failNext = { path: url.searchParams.get('path'), status: Number(url.searchParams.get('status') || 500) };
			return send(res, 200, state.failNext);
		}
		if (state.failNext && url.pathname.endsWith(state.failNext.path)) {
			const { status } = state.failNext;
			state.failNext = null;
			return send(res, status, { error: { message: 'Simulated outage' }, message: 'Simulated outage' });
		}

		if (url.pathname.startsWith('/v1/')) return await handleStripe(req, res, url);
		if (url.pathname.startsWith('/stripe/checkout/')) return stripeHostedPage(req, res, url);
		if (url.pathname === '/paypal/checkoutnow') return paypalHostedPage(req, res, url);
		if (url.pathname.startsWith('/paypal/')) return await handlePayPal(req, res, url);
		return send(res, 404, { error: 'not found' });
	} catch (e) {
		return send(res, 500, { error: { message: String(e) } });
	}
});

server.listen(PORT, '127.0.0.1', () => {
	console.log(`Fake Stripe/PayPal listening on ${ORIGIN}`);
});
