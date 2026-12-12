/**
 * ChronoForge Booking — Browser Mock REST API Adapter for Static Vercel Live Preview
 * Intercepts fetch('/wp-json/chronoforge/v1/...') in the browser demo so every front-end view
 * (Booking Wizard, Service Catalog, Events Calendar, Customer Portal, Staff Portal) AND
 * the full Back-Office Admin Command Center SPA run interactively 100% live on Vercel!
 */
(function () {
	'use strict';

	window.ChronoForgePublic = {
		restUrl: '/wp-json/chronoforge/v1',
		nonce: 'vercel-demo-nonce',
		siteName: 'ChronoForge Booking Showcase',
		currency: 'USD',
		currencySymbol: '$',
		stripeEnabled: true,
		paypalEnabled: true,
		onsiteEnabled: true,
		accentColor: '#2563eb',
	};

	window.ChronoForgeAdmin = {
		restUrl: '/wp-json/chronoforge/v1',
		nonce: 'vercel-demo-nonce',
		siteUrl: window.location.origin,
		currency: 'USD',
		currencySymbol: '$',
		version: '1.0.0',
	};

	const db = {
		settings: {
			business_name: 'ChronoForge Studio — By Laraib Shahzad',
			business_email: 'hello@laraibshahzad.com',
			business_phone: '+1 (555) 234-5678',
			currency: 'USD',
			currency_symbol: '$',
			accent_color: '#2563eb',
			onsite_enabled: 1,
			stripe_enabled: 1,
			stripe_publishable_key: 'pk_test_chronoforge_demo',
			stripe_secret_key: '',
			stripe_webhook_secret: '',
			paypal_enabled: 1,
			paypal_mode: 'sandbox',
			paypal_client_id: 'sb-chronoforge-demo',
			paypal_client_secret: '',
			paypal_webhook_id: '',
			payment_hold_minutes: 30,
			min_Cancel_notice_hours: 24,
			customer_portal_url: '',
			staff_portal_url: '',
			admin_notifications: 1,
			outgoing_webhook_url: 'https://hooks.laraibshahzad.com/chronoforge',
		},
		categories: [
			{ id: 1, name: 'Strategy & Advisory', slug: 'strategy-advisory', color: '#2563eb', status: 'active' },
			{ id: 2, name: 'Clinical & Aesthetic Care', slug: 'clinical-aesthetic', color: '#0ea5e9', status: 'active' },
			{ id: 3, name: 'Performance & Recovery', slug: 'performance-recovery', color: '#10b981', status: 'active' },
		],
		services: [
			{
				id: 1,
				category_id: 1,
				name: 'Executive Strategy & Roadmap Session',
				description: 'Comprehensive 60-minute 1-on-1 discovery and actionable execution plan tailored to your business targets.',
				duration: 60,
				slot_step: 30,
				buffer_before: 0,
				buffer_after: 15,
				price: 150.00,
				deposit_type: 'percentage',
				deposit_amount: 30.00,
				min_capacity: 1,
				max_capacity: 3,
				allow_recurring: 1,
				color: '#2563eb',
				status: 'active',
				custom_fields: [
					{ id: 'goal', label: 'Primary Objective for This Session', type: 'text', required: true },
					{ id: 'format', label: 'Preferred Session Format', type: 'select', options: ['In-Person Flagship Suite', 'Virtual Video Session'] },
				],
			},
			{
				id: 2,
				category_id: 1,
				name: 'Deep Systems Architecture & Performance Audit',
				description: '90-minute technical & operational teardown with a complete prioritized remediation blueprint.',
				duration: 90,
				slot_step: 30,
				buffer_before: 15,
				buffer_after: 15,
				price: 260.00,
				deposit_type: 'fixed',
				deposit_amount: 75.00,
				min_capacity: 1,
				max_capacity: 5,
				allow_recurring: 0,
				color: '#1d4ed8',
				status: 'active',
				custom_fields: [
					{ id: 'goal', label: 'Primary System or Stack to Audit', type: 'text', required: true },
				],
			},
			{
				id: 3,
				category_id: 2,
				name: 'Precision Diagnostic & Wellness Assessment',
				description: 'Full clinical baseline screening, biomarker analysis review, and tailored longevity protocol.',
				duration: 45,
				slot_step: 30,
				buffer_before: 0,
				buffer_after: 15,
				price: 180.00,
				deposit_type: 'percentage',
				deposit_amount: 25.00,
				min_capacity: 1,
				max_capacity: 1,
				allow_recurring: 1,
				color: '#0ea5e9',
				status: 'active',
				custom_fields: [],
			},
			{
				id: 4,
				category_id: 3,
				name: 'Athletic Mobility & Myofascial Recovery',
				description: 'Targeted 60-minute physical recovery protocol combining neuromuscular release and mobility coaching.',
				duration: 60,
				slot_step: 30,
				buffer_before: 0,
				buffer_after: 10,
				price: 120.00,
				deposit_type: 'none',
				deposit_amount: 0.00,
				min_capacity: 1,
				max_capacity: 4,
				allow_recurring: 1,
				color: '#10b981',
				status: 'active',
				custom_fields: [],
			},
		],
		extras: [
			{ id: 1, service_id: 1, name: 'Written Action Roadmap PDF Deliverable', description: 'Receive a 10-page custom executive summary within 24 hours.', price: 35.00, duration: 15, max_quantity: 1, status: 'active' },
			{ id: 2, service_id: 1, name: '14-Day Priority Follow-Up Review Call', description: 'Adds a dedicated follow-up check-in to review implementation progress.', price: 45.00, duration: 15, max_quantity: 1, status: 'active' },
			{ id: 3, service_id: 2, name: 'Security & OWASP Compliance Checklist Add-On', description: 'Extended audit covering data privacy and access controls.', price: 60.00, duration: 30, max_quantity: 1, status: 'active' },
			{ id: 4, service_id: 3, name: 'Comprehensive Micronutrient Panel Review', description: 'In-depth walkthrough of lab markers with supplementation protocol.', price: 40.00, duration: 15, max_quantity: 1, status: 'active' },
			{ id: 5, service_id: 4, name: 'NormaTec Compression & Cryo Finish (+20 min)', description: 'Post-session pneumatic compression recovery boost.', price: 30.00, duration: 20, max_quantity: 2, status: 'active' },
		],
		employees: [
			{
				id: 1,
				location_id: 1,
				first_name: 'Dr. Sarah',
				last_name: 'Jenkins',
				email: 'sarah.jenkins@laraibshahzad.com',
				phone: '+1 (555) 301-1101',
				title: 'Principal Strategist & Lead Consultant',
				bio: '12+ years advising high-growth teams and clinical enterprises.',
				badge_color: '#2563eb',
				status: 'active',
				schedules: [{ day_of_week: 1, start_time: '09:00:00', end_time: '18:00:00' }],
			},
			{
				id: 2,
				location_id: 1,
				first_name: 'Marcus',
				last_name: 'Vance',
				email: 'marcus.vance@laraibshahzad.com',
				phone: '+1 (555) 301-1102',
				title: 'Senior Systems Architect',
				bio: 'Specializes in enterprise scaling, workflow automation, and performance audits.',
				badge_color: '#0f172a',
				status: 'active',
				schedules: [{ day_of_week: 1, start_time: '09:00:00', end_time: '18:00:00' }],
			},
			{
				id: 3,
				location_id: 1,
				first_name: 'Elena',
				last_name: 'Rostova',
				email: 'elena.rostova@laraibshahzad.com',
				phone: '+1 (555) 301-1103',
				title: 'Clinical Recovery & Performance Lead',
				bio: 'Board-certified sports recovery specialist and longevity practitioner.',
				badge_color: '#10b981',
				status: 'active',
				schedules: [{ day_of_week: 1, start_time: '09:00:00', end_time: '18:00:00' }],
			},
		],
		locations: [
			{ id: 1, name: 'Downtown Flagship Suite', address: '450 Lexington Ave, Suite 1200', is_virtual: 0, status: 'active' },
			{ id: 2, name: 'Virtual HD Consultation Room', address: 'Google Meet / Zoom Direct Link', is_virtual: 1, status: 'active' },
		],
		events: [
			{
				id: 1,
				title: 'AI-Native Operations & Automation Masterclass',
				description: 'Live 3-hour interactive workshop on deploying autonomous workflows, CRM pipelines, and revenue systems.',
				organizer_id: 1,
				organizer_name: 'Dr. Sarah Jenkins',
				location_id: 1,
				location_name: 'Downtown Flagship Suite',
				event_date: new Date(Date.now() + 86400000 * 5).toISOString().split('T')[0],
				start_time: '14:00:00',
				end_time: '17:00:00',
				price: 89.00,
				max_capacity: 25,
				booked_count: 18,
				color: '#2563eb',
				status: 'open',
			},
			{
				id: 2,
				title: 'High-Performance Longevity & Mobility Clinic',
				description: 'Small-group guided diagnostic and physical recovery summit with live practitioner Q&A.',
				organizer_id: 3,
				organizer_name: 'Elena Rostova',
				location_id: 1,
				location_name: 'Downtown Flagship Suite',
				event_date: new Date(Date.now() + 86400000 * 10).toISOString().split('T')[0],
				start_time: '10:00:00',
				end_time: '13:00:00',
				price: 65.00,
				max_capacity: 20,
				booked_count: 7,
				color: '#10b981',
				status: 'open',
			},
		],
		coupons: [
			{ id: 1, code: 'WELCOME20', discount_type: 'percentage', discount_value: 20.00, max_uses: 500, used_count: 4, min_order_amount: 50.00, status: 'active' },
			{ id: 2, code: 'VIP50', discount_type: 'fixed', discount_value: 50.00, max_uses: 100, used_count: 1, min_order_amount: 150.00, status: 'active' },
		],
		customers: [
			{ id: 1, first_name: 'Daniel', last_name: 'Mercer', email: 'daniel.mercer@example.com', phone: '+1 (555) 890-4411', timezone: 'America/New_York', total_bookings: 2, total_spent: 410.00, no_show_count: 0 },
			{ id: 2, first_name: 'Sophia', last_name: 'Lin', email: 'sophia.lin@example.com', phone: '+1 (555) 612-9034', timezone: 'Europe/London', total_bookings: 1, total_spent: 180.00, no_show_count: 0 },
		],
		appointments: [
			{
				id: 1,
				booking_code: 'CF-100241',
				service_id: 1,
				service_name: 'Executive Strategy & Roadmap Session',
				employee_id: 1,
				employee_name: 'Dr. Sarah Jenkins',
				customer_id: 1,
				customer_name: 'Daniel Mercer',
				customer_email: 'daniel.mercer@example.com',
				customer_phone: '+1 (555) 890-4411',
				booking_date: new Date(Date.now() + 86400000).toISOString().split('T')[0],
				start_time: '10:00:00',
				end_time: '11:00:00',
				duration: 60,
				persons: 1,
				total_amount: 150.00,
				deposit_amount: 45.00,
				paid_amount: 150.00,
				payment_method: 'stripe',
				payment_status: 'paid',
				status: 'confirmed',
				manage_token: 'tok_demo_100241',
			},
			{
				id: 2,
				booking_code: 'CF-100242',
				service_id: 2,
				service_name: 'Deep Systems Architecture & Performance Audit',
				employee_id: 2,
				employee_name: 'Marcus Vance',
				customer_id: 1,
				customer_name: 'Daniel Mercer',
				customer_email: 'daniel.mercer@example.com',
				customer_phone: '+1 (555) 890-4411',
				booking_date: new Date(Date.now() + 86400000 * 2).toISOString().split('T')[0],
				start_time: '14:30:00',
				end_time: '16:00:00',
				duration: 90,
				persons: 1,
				total_amount: 260.00,
				deposit_amount: 75.00,
				paid_amount: 75.00,
				payment_method: 'paypal',
				payment_status: 'deposit_paid',
				status: 'confirmed',
				manage_token: 'tok_demo_100242',
			},
			{
				id: 3,
				booking_code: 'CF-100243',
				service_id: 3,
				service_name: 'Precision Diagnostic & Wellness Assessment',
				employee_id: 3,
				employee_name: 'Elena Rostova',
				customer_id: 2,
				customer_name: 'Sophia Lin',
				customer_email: 'sophia.lin@example.com',
				customer_phone: '+1 (555) 612-9034',
				booking_date: new Date(Date.now() + 86400000 * 3).toISOString().split('T')[0],
				start_time: '11:30:00',
				end_time: '12:15:00',
				duration: 45,
				persons: 1,
				total_amount: 180.00,
				deposit_amount: 45.00,
				paid_amount: 180.00,
				payment_method: 'stripe',
				payment_status: 'paid',
				status: 'confirmed',
				manage_token: 'tok_demo_100243',
			},
		],
		payments: [
			{ id: 1, booking_code: 'CF-100241', reference: 'CF-100241', customer_name: 'Daniel Mercer', gateway: 'stripe', transaction_id: 'pi_3QDemoStripe99281', amount: 150.00, refunded_amount: 0, payment_type: 'full', created_at: '2026-01-01 10:00:00', status: 'completed' },
			{ id: 2, booking_code: 'CF-100242', reference: 'CF-100242', customer_name: 'Daniel Mercer', gateway: 'paypal', transaction_id: 'PAYPAL-ORD-88219', amount: 75.00, refunded_amount: 0, payment_type: 'full', created_at: '2026-01-02 10:00:00', status: 'completed' },
			{ id: 3, booking_code: 'CF-100243', reference: 'CF-100243', customer_name: 'Sophia Lin', gateway: 'stripe', transaction_id: 'pi_3QDemoStripe99304', amount: 180.00, refunded_amount: 0, payment_type: 'full', created_at: '2026-01-03 10:00:00', status: 'completed' },
		],
		waitlist: [
			{ id: 1, service_id: 1, service_name: 'Executive Strategy & Roadmap Session', desired_date: new Date(Date.now() + 86400000 * 4).toISOString().split('T')[0], customer_name: 'Amina Tariq', customer_email: 'amina@example.com', status: 'waiting' },
		],
	};

	const origFetch = window.fetch.bind(window);

	function enabledGateways() {
		const list = [];
		if (Number(db.settings.stripe_enabled)) list.push('stripe');
		if (Number(db.settings.paypal_enabled)) list.push('paypal');
		if (Number(db.settings.onsite_enabled)) list.push('onsite');
		return list;
	}

	function publicSettings() {
		const gateways = enabledGateways();
		return {
			business_name: db.settings.business_name,
			currency: db.settings.currency,
			currency_symbol: db.settings.currency_symbol,
			timezone: 'UTC',
			gateways,
			onsite_enabled: gateways.includes('onsite'),
			stripe_enabled: gateways.includes('stripe'),
			paypal_enabled: gateways.includes('paypal'),
			hold_minutes: Number(db.settings.payment_hold_minutes || 30),
			notice_hours: Number(db.settings.min_Cancel_notice_hours || 24),
			accent_color: db.settings.accent_color,
			demo: true,
		};
	}

	function adminSettingsResponse() {
		const masked = Object.assign({}, db.settings);
		['stripe_secret_key', 'stripe_webhook_secret', 'paypal_client_secret'].forEach((k) => {
			if (masked[k]) masked[k] = '••••••••' + String(masked[k]).slice(-4);
		});
		return {
			settings: masked,
			webhooks: {
				stripe: 'https://your-site.com/wp-json/chronoforge/v1/webhooks/stripe',
				paypal: 'https://your-site.com/wp-json/chronoforge/v1/webhooks/paypal',
			},
			gateways: {
				stripe: !!db.settings.stripe_secret_key,
				paypal: !!(db.settings.paypal_client_id && db.settings.paypal_client_secret),
				onsite: true,
			},
		};
	}

	function apptSummary(a) {
		return Object.assign({}, a, {
			start_time_24: String(a.start_time || '').slice(0, 5),
			balance_due: Math.max(0, +(Number(a.total_amount) - Number(a.paid_amount)).toFixed(2)),
			payment_due: 0,
			can_modify: a.status === 'confirmed',
			notice_hours: Number(db.settings.min_Cancel_notice_hours || 24),
		});
	}

	function jsonResponse(obj, status = 200) {
		return Promise.resolve({
			ok: status >= 200 && status < 300,
			status,
			json: () => Promise.resolve(obj),
		});
	}

	window.fetch = function (input, init = {}) {
		const url = typeof input === 'string' ? input : input.url;
		if (!url || !url.includes('/wp-json/chronoforge/v1')) {
			return origFetch(input, init);
		}

		const rel = url.split('/wp-json/chronoforge/v1')[1] || '';
		const [path, queryStr] = rel.split('?');
		const method = (init.method || 'GET').toUpperCase();
		const body = init.body ? JSON.parse(init.body) : {};
		const params = new URLSearchParams(queryStr || '');

		// 1. GET /catalog
		if (path === '/catalog' && method === 'GET') {
			const servicesWithExtras = db.services.map((s) => Object.assign({}, s, {
				extras: db.extras.filter((e) => Number(e.service_id) === Number(s.id)),
			}));
			return jsonResponse({
				categories: db.categories,
				services: servicesWithExtras,
				employees: db.employees,
				locations: db.locations,
				events: db.events,
				settings: publicSettings(),
			});
		}

		// 2. GET /slots
		if (path === '/slots' && method === 'GET') {
			const srvId = Number(params.get('service_id') || 1);
			const empId = Number(params.get('employee_id') || 0);
			const date = params.get('date') || new Date().toISOString().split('T')[0];
			const srv = db.services.find((s) => Number(s.id) === srvId) || db.services[0];
			const emp = db.employees.find((e) => Number(e.id) === empId) || db.employees[0];
			const empName = `${emp.first_name} ${emp.last_name}`;

			const rawTimes = [
				{ time: '09:00', label: '09:00 AM', end_time: '10:00', period: 'morning' },
				{ time: '10:00', label: '10:00 AM', end_time: '11:00', period: 'morning' },
				{ time: '11:30', label: '11:30 AM', end_time: '12:30', period: 'morning' },
				{ time: '14:00', label: '02:00 PM', end_time: '15:00', period: 'afternoon' },
				{ time: '15:30', label: '03:30 PM', end_time: '16:30', period: 'afternoon' },
				{ time: '17:00', label: '05:00 PM', end_time: '18:00', period: 'evening' },
			];

			const slots = rawTimes.map((t, idx) => Object.assign({}, t, {
				employee_id: empId || db.employees[idx % db.employees.length].id,
				employee_name: empId ? empName : `${db.employees[idx % db.employees.length].first_name} ${db.employees[idx % db.employees.length].last_name}`,
				available_spots: srv.max_capacity,
			}));

			return jsonResponse({
				date,
				service_id: srvId,
				total_duration: srv.duration,
				slots,
			});
		}

		// 3. POST /coupons/validate
		if (path === '/coupons/validate' && method === 'POST') {
			const code = String(body.code || '').toUpperCase().trim();
			const subtotal = Number(body.subtotal || 0);
			const cp = db.coupons.find((c) => c.code.toUpperCase() === code);
			if (!cp) {
				return jsonResponse({ valid: false, message: 'Invalid coupon code. Try WELCOME20 or VIP50.' });
			}
			const disc = cp.discount_type === 'percentage'
				? +(subtotal * (cp.discount_value / 100)).toFixed(2)
				: Math.min(subtotal, cp.discount_value);
			return jsonResponse({
				valid: true,
				code: cp.code,
				discount_type: cp.discount_type,
				discount_value: cp.discount_value,
				discount_amount: disc,
				message: `Coupon ${cp.code} applied!`,
			});
		}

		// 4. POST /bookings
		if ((path === '/bookings' || path === '/admin/appointments') && method === 'POST') {
			const srv = db.services.find((s) => Number(s.id) === Number(body.service_id)) || db.services[0];
			const emp = db.employees.find((e) => Number(e.id) === Number(body.employee_id)) || db.employees[0];
			const code = 'CF-' + Math.floor(100000 + Math.random() * 900000);
			const token = 'tok_' + code.toLowerCase();
			const total = Number(srv.price) * Number(body.persons || 1);
			const dueNow = body.pay_mode === 'deposit' && srv.deposit_type !== 'none'
				? (srv.deposit_type === 'percentage' ? +(total * (srv.deposit_amount / 100)).toFixed(2) : srv.deposit_amount)
				: total;

			const newAppt = {
				id: db.appointments.length + 1,
				booking_code: code,
				service_id: srv.id,
				service_name: srv.name,
				employee_id: emp.id,
				employee_name: `${emp.first_name} ${emp.last_name}`,
				customer_name: `${(body.customer || {}).first_name || 'Guest'} ${(body.customer || {}).last_name || ''}`.trim(),
				customer_email: (body.customer || {}).email || 'guest@example.com',
				booking_date: body.booking_date,
				start_time: (body.start_time || '10:00') + ':00',
				end_time: '11:00:00',
				duration: srv.duration,
				persons: body.persons || 1,
				total_amount: total,
				deposit_amount: dueNow,
				paid_amount: body.payment_method === 'onsite' ? 0 : dueNow,
				payment_method: body.payment_method || 'stripe',
				payment_status: body.payment_method === 'onsite' ? 'pending' : (dueNow < total ? 'deposit_paid' : 'paid'),
				status: 'confirmed',
				manage_token: token,
			};
			db.appointments.unshift(newAppt);
			db.payments.unshift({
				id: db.payments.length + 1,
				booking_code: code,
				customer_name: newAppt.customer_name,
				gateway: newAppt.payment_method,
				reference: code,
				customer_email: newAppt.customer_email,
				transaction_id: newAppt.payment_method === 'onsite' ? '' : 'DEMO-' + Date.now(),
				amount: newAppt.payment_method === 'onsite' ? 0 : dueNow,
				refunded_amount: 0,
				payment_type: dueNow < total ? 'deposit' : 'full',
				created_at: new Date().toISOString().slice(0, 19).replace('T', ' '),
				status: newAppt.payment_method === 'onsite' ? 'pending' : 'completed',
			});

			const ics = [
				'BEGIN:VCALENDAR',
				'VERSION:2.0',
				'PRODID:-//ChronoForge Booking//Laraib Shahzad//EN',
				'BEGIN:VEVENT',
				'SUMMARY:' + srv.name + ' with ' + newAppt.employee_name,
				'DESCRIPTION:Booking Code ' + code,
				'END:VEVENT',
				'END:VCALENDAR',
			].join('\r\n');

			return jsonResponse(Object.assign(apptSummary(newAppt), {
				success: true,
				appointment_id: newAppt.id,
				start_time: body.start_time,
				end_time: '11:00',
				pricing: { total_amount: total, deposit_amount: dueNow, due_now: dueNow },
				payment_session: {
					mode: newAppt.payment_method === 'onsite' ? 'onsite' : 'demo',
					gateway: newAppt.payment_method,
					message: newAppt.payment_method === 'onsite' ? '' : 'Static demo: on a real WordPress site the customer is sent to Stripe/PayPal checkout here.',
				},
				calendar_links: {
					google: 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' + encodeURIComponent(srv.name),
					outlook: 'https://outlook.live.com/calendar/0/deeplink/compose?subject=' + encodeURIComponent(srv.name),
				},
				ics_content: ics,
			}));
		}

		if (path === '/bookings/status' && method === 'POST') {
			const appt = db.appointments.find((a) => a.manage_token === body.manage_token);
			return appt ? jsonResponse(apptSummary(appt)) : jsonResponse({ code: 'cf_not_found', message: 'Booking not found.' }, 404);
		}

		if (path === '/payments/retry' && method === 'POST') {
			return jsonResponse({ success: true, payment_session: { mode: 'demo', gateway: body.gateway } });
		}

		// 5. GET & POST /events
		if ((path === '/events' || path === '/admin/events') && method === 'GET') {
			return jsonResponse({ events: db.events });
		}
		if (path === '/events/book' && method === 'POST') {
			const ev = db.events.find((e) => Number(e.id) === Number(body.event_id)) || db.events[0];
			const tickets = Math.max(1, Number(body.tickets || 1));
			if (ev.booked_count + tickets > ev.max_capacity) {
				return jsonResponse({ code: 'cf_event_full', message: 'Not enough seats left for this event.' }, 409);
			}
			ev.booked_count += tickets;
			return jsonResponse({
				success: true,
				ticket_code: 'EV-' + Math.floor(100000 + Math.random() * 900000),
				manage_token: 'tok_ev_' + Date.now(),
				event_title: ev.title,
				event_date: ev.event_date,
				tickets,
				total_price: +(Number(ev.price) * tickets).toFixed(2),
				status: 'confirmed',
				payment_session: { mode: body.payment_method === 'onsite' ? 'onsite' : 'demo', gateway: body.payment_method || 'onsite' },
			});
		}

		// 6. POST /waitlist
		if (path === '/waitlist' && method === 'POST') {
			db.waitlist.unshift({
				id: db.waitlist.length + 1,
				service_id: body.service_id,
				service_name: 'Executive Strategy & Roadmap Session',
				desired_date: body.desired_date,
				customer_name: body.name,
				customer_email: body.email,
				status: 'waiting',
			});
			return jsonResponse({ success: true, waitlist_id: db.waitlist.length });
		}

		// 7. Customer & Staff Portals
		if (path === '/portal/customer' && method === 'POST') {
			const email = String(body.email || '').toLowerCase().trim();
			const code = String(body.booking_code || '').toUpperCase().trim();
			const byToken = body.manage_token ? db.appointments.filter((a) => a.manage_token === body.manage_token) : [];
			const matches = byToken.length ? byToken : db.appointments.filter((a) => a.customer_email.toLowerCase() === email && a.booking_code.toUpperCase() === code);
			if (!matches.length) {
				return jsonResponse({ code: 'cf_not_found', message: 'No booking matches that email and booking code. Demo tip: try sophia.lin@example.com with CF-100243.' }, 404);
			}
			return jsonResponse({ appointments: matches.map(apptSummary) });
		}

		if (path === '/portal/customer/action' && method === 'POST') {
			const appt = db.appointments.find((a) => a.manage_token === body.manage_token);
			if (!appt) {
				return jsonResponse({ code: 'cf_not_found', message: 'Booking not found.' }, 404);
			}
			if (body.action === 'cancel') {
				appt.status = 'cancelled';
				return jsonResponse({ success: true, status: 'cancelled', message: 'Appointment cancelled & priority waitlist auto-notified!' });
			}
			appt.booking_date = body.new_date || appt.booking_date;
			appt.start_time = (body.new_time || '11:00') + ':00';
			return jsonResponse({ success: true, message: `Rescheduled to ${appt.booking_date} at ${body.new_time}!` });
		}

		if (path === '/portal/staff' && method === 'POST') {
			return jsonResponse({ employee: db.employees[0], appointments: db.appointments });
		}

		if (path === '/portal/staff/status' && method === 'POST') {
			const appt = db.appointments.find((a) => Number(a.id) === Number(body.appointment_id));
			if (appt) appt.status = body.status;
			return jsonResponse({ success: true });
		}

		// 8. Admin Command Center Endpoints
		if (path === '/admin/dashboard' && method === 'GET') {
			const totalRev = db.appointments.reduce((acc, a) => acc + Number(a.total_amount || 0), 0);
			const paidRev = db.appointments.reduce((acc, a) => acc + Number(a.paid_amount || 0), 0);
			return jsonResponse({
				kpis: {
					total_revenue: totalRev,
					collected_revenue: paidRev,
					total_bookings: db.appointments.length,
					confirmed_count: db.appointments.filter((a) => a.status === 'confirmed').length,
					no_show_count: db.appointments.filter((a) => a.status === 'no_show').length,
					total_customers: db.customers.length,
					active_waitlist: db.waitlist.length,
				},
				recent: db.appointments,
				top_services: db.services,
				events: db.events,
			});
		}

		if (path === '/admin/appointments' && method === 'GET') {
			return jsonResponse({ appointments: db.appointments });
		}

		if (path === '/admin/appointments/status' && method === 'POST') {
			const appt = db.appointments.find((a) => Number(a.id) === Number(body.id));
			if (appt) {
				if (body.status) appt.status = body.status;
				if (body.payment_status) {
					appt.payment_status = body.payment_status;
					appt.paid_amount = appt.total_amount;
				}
			}
			return jsonResponse({ success: true });
		}

		if (path === '/admin/services' && method === 'GET') {
			return jsonResponse({ categories: db.categories, services: db.services, extras: db.extras });
		}

		if (path === '/admin/services' && method === 'POST') {
			db.services.push({
				id: db.services.length + 1,
				category_id: body.category_id || 1,
				name: body.name || 'Custom Service',
				description: body.description || '',
				duration: body.duration || 60,
				buffer_after: body.buffer_after || 15,
				price: body.price || 150,
				deposit_type: body.deposit_type || 'none',
				deposit_amount: body.deposit_amount || 0,
				max_capacity: body.max_capacity || 1,
				status: 'active',
			});
			return jsonResponse({ success: true });
		}

		if (path === '/admin/services' && method === 'DELETE') {
			const id = Number(params.get('id'));
			db.services = db.services.filter((s) => Number(s.id) !== id);
			return jsonResponse({ success: true });
		}

		if (path === '/admin/extras' && method === 'POST') {
			db.extras.push({
				id: db.extras.length + 1,
				service_id: body.service_id || 1,
				name: body.name || 'Add-On Extra',
				price: body.price || 35,
				duration: body.duration || 15,
				status: 'active',
			});
			return jsonResponse({ success: true });
		}

		if (path === '/admin/employees' && method === 'GET') {
			return jsonResponse({ employees: db.employees });
		}

		if (path === '/admin/employees' && method === 'POST') {
			db.employees.push({
				id: db.employees.length + 1,
				first_name: body.first_name || 'Specialist',
				last_name: body.last_name || '',
				email: body.email || 'staff@laraibshahzad.com',
				title: body.title || 'Senior Consultant',
				status: 'active',
				schedules: [{ day_of_week: 1, start_time: body.shift_start || '09:00:00', end_time: body.shift_end || '18:00:00' }],
			});
			return jsonResponse({ success: true });
		}

		if (path === '/admin/employees' && method === 'DELETE') {
			const id = Number(params.get('id'));
			db.employees = db.employees.filter((e) => Number(e.id) !== id);
			return jsonResponse({ success: true });
		}

		if (path === '/admin/events' && method === 'POST') {
			db.events.push({
				id: db.events.length + 1,
				title: body.title || 'New Workshop',
				event_date: body.event_date,
				start_time: body.start_time || '14:00:00',
				end_time: body.end_time || '17:00:00',
				price: body.price || 79,
				max_capacity: body.max_capacity || 30,
				booked_count: 0,
				status: 'open',
			});
			return jsonResponse({ success: true });
		}

		if (path === '/admin/customers' && method === 'GET') {
			return jsonResponse({ customers: db.customers });
		}

		if (path === '/admin/coupons' && method === 'GET') {
			return jsonResponse({ coupons: db.coupons });
		}

		if (path === '/admin/coupons' && method === 'POST') {
			db.coupons.unshift({
				id: db.coupons.length + 1,
				code: String(body.code || 'PROMO').toUpperCase(),
				discount_type: body.discount_type || 'percentage',
				discount_value: body.discount_value || 20,
				max_uses: body.max_uses || 100,
				used_count: 0,
				status: 'active',
			});
			return jsonResponse({ success: true });
		}

		if (path === '/admin/payments' && method === 'GET') {
			return jsonResponse({ payments: db.payments, waitlist: db.waitlist });
		}

		if (path === '/admin/payments/refund' && method === 'POST') {
			const pay = db.payments.find((x) => Number(x.id) === Number(body.payment_id));
			if (!pay) return jsonResponse({ code: 'cf_payment_missing', message: 'Payment not found.' }, 404);
			const remaining = +(Number(pay.amount) - Number(pay.refunded_amount || 0)).toFixed(2);
			const amount = body.amount ? Number(body.amount) : remaining;
			if (!(amount > 0) || amount > remaining) {
				return jsonResponse({ code: 'cf_refund_amount', message: 'Refund amount must be between 0.01 and ' + remaining.toFixed(2) + '.' }, 400);
			}
			pay.refunded_amount = +(Number(pay.refunded_amount || 0) + amount).toFixed(2);
			pay.status = pay.refunded_amount >= Number(pay.amount) ? 'refunded' : 'partially_refunded';
			return jsonResponse({ success: true, amount, status: pay.status });
		}

		if (path === '/admin/payments/test' && method === 'POST') {
			return jsonResponse({ ok: false, message: 'Static demo: connection tests run against the real Stripe/PayPal APIs on a WordPress install.' });
		}

		if (path === '/admin/events' && method === 'DELETE') {
			const id = Number(params.get('id'));
			db.events = db.events.filter((e) => Number(e.id) !== id);
			return jsonResponse({ success: true });
		}

		if (path === '/admin/settings' && method === 'GET') {
			return jsonResponse(adminSettingsResponse());
		}

		if (path === '/admin/settings' && method === 'POST') {
			Object.keys(body).forEach((k) => {
				if (typeof body[k] === 'string' && body[k].indexOf('••••') === 0) return;
				db.settings[k] = body[k];
			});
			return jsonResponse(Object.assign({ success: true }, adminSettingsResponse()));
		}

		return jsonResponse({ ok: true });
	};
})();
