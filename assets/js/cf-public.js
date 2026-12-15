/**
 * ChronoForge Booking — Interactive Front-End Engine v2.0 (cf-public.js)
 * Crafted to outclass Amelia 2.0, LatePoint & Cal.com.
 * - Amelia 2.0 Signature Left Vertical Stepper Sidebar with live selection chips
 * - True 7-Column Interactive Month Calendar Component with availability dots
 * - Tactile Specialist Avatar Cards & Quantity Steppers (- / +)
 * - 100% Bespoke Vector SVG Iconography (Zero emojis)
 */
(function () {
	'use strict';

	// Translations come from wp.i18n (loaded as a script dependency); fall back to English.
	const i18n = (window.wp && window.wp.i18n) ? window.wp.i18n : null;
	const __ = i18n ? i18n.__ : (text) => text;
	const sprintf = i18n ? i18n.sprintf : (fmt, ...args) => {
		let i = 0;
		return String(fmt).replace(/%(\d+\$)?[sd]/g, () => String(args[i++]));
	};

	const cfg = Object.assign(
		{
			restUrl: '/wp-json/chronoforge/v1',
			nonce: '',
			currency: 'USD',
			currencySymbol: '$',
			gateways: ['onsite'],
			holdMinutes: 30,
		},
		window.ChronoForgePublic || {}
	);

	const GATEWAY_INFO = {
		stripe: { label: __('Card', 'chronoforge-booking'), sub: __('Visa, Mastercard, Amex, Apple Pay and Google Pay, secured by Stripe', 'chronoforge-booking'), icon: 'card', online: true },
		paypal: { label: 'PayPal', sub: __('Pay with your PayPal account or Pay Later', 'chronoforge-booking'), icon: 'paypal', online: true },
		onsite: { label: __('Pay at venue', 'chronoforge-booking'), sub: __('Book now and pay in person at your appointment', 'chronoforge-booking'), icon: 'venue', online: false },
	};

	const detectedTz = (Intl && Intl.DateTimeFormat)
		? Intl.DateTimeFormat().resolvedOptions().timeZone
		: 'UTC';

	// Bespoke 1.85px stroke vector SVG icons (Zero emojis)
	const ICONS = {
		calendar: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
		clock: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15.5 14"/></svg>',
		user: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
		users: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
		check: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="20 6 9 17 4 12"/></svg>',
		sparkles: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 3l1.9 5.8a2 2 0 0 0 1.3 1.3L21 12l-5.8 1.9a2 2 0 0 0-1.3 1.3L12 21l-1.9-5.8a2 2 0 0 0-1.3-1.3L3 12l5.8-1.9a2 2 0 0 0 1.3-1.3L12 3z"/></svg>',
		shield: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
		chevronLeft: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="15 18 9 12 15 6"/></svg>',
		chevronRight: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="9 18 15 12 9 6"/></svg>',
		arrowLeft: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>',
		arrowRight: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>',
		globe: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
		repeat: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>',
		tag: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>',
		card: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>',
		paypal: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M7 20l2-13h6c3 0 5 1.5 4.5 4.5-.5 3-2.5 4.5-5.5 4.5H10l-1 4H7z"/><path d="M5 17l2-13h6c2.5 0 4.5 1.2 4 4"/></svg>',
		venue: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="9" y1="6" x2="9.01" y2="6"/><line x1="15" y1="6" x2="15.01" y2="6"/><line x1="9" y1="10" x2="9.01" y2="10"/><line x1="15" y1="10" x2="15.01" y2="10"/><path d="M9 22v-4h6v4"/></svg>',
		bank: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M3 10l9-6 9 6"/><line x1="5" y1="10" x2="5" y2="18"/><line x1="10" y1="10" x2="10" y2="18"/><line x1="14" y1="10" x2="14" y2="18"/><line x1="19" y1="10" x2="19" y2="18"/><line x1="3" y1="21" x2="21" y2="21"/></svg>',
		building: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="4" y="2" width="16" height="20" rx="2"/><line x1="9" y1="6" x2="9.01" y2="6"/><line x1="15" y1="6" x2="15.01" y2="6"/><line x1="9" y1="10" x2="9.01" y2="10"/><line x1="15" y1="10" x2="15.01" y2="10"/><line x1="9" y1="14" x2="9.01" y2="14"/><line x1="15" y1="14" x2="15.01" y2="14"/><path d="M9 22v-4h6v4"/></svg>',
		download: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
		mapPin: '<svg class="cf-svg-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
	};

	const AVATAR_COLORS = ['#4f46e5', '#0ea5e9', '#10b981', '#8b5cf6', '#f59e0b'];

	function esc(str) {
		const div = document.createElement('div');
		div.textContent = str == null ? '' : String(str);
		return div.innerHTML;
	}

	function money(amount) {
		return cfg.currencySymbol + Number(amount || 0).toFixed(2);
	}

	function initials(first, last) {
		const f = (first || 'S').replace('Dr. ', '').trim()[0] || 'S';
		const l = (last || 'P').trim()[0] || '';
		return (f + l).toUpperCase();
	}

	function formatReadableDate(ymd) {
		if (!ymd) return '—';
		const parts = ymd.split('-');
		if (parts.length !== 3) return ymd;
		const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
		return d.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' });
	}

	function parseDateLead(ymd) {
		const parts = (ymd || '').split('-');
		if (parts.length !== 3) return { month: 'NOV', day: '28' };
		const d = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
		return {
			month: d.toLocaleDateString('en-US', { month: 'short' }).toUpperCase(),
			day: String(d.getDate()).padStart(2, '0'),
		};
	}

	function getTomorrowDate() {
		const d = new Date();
		d.setDate(d.getDate() + 1);
		if (d.getDay() === 0) {
			d.setDate(d.getDate() + 1);
		}
		const y = d.getFullYear();
		const m = String(d.getMonth() + 1).padStart(2, '0');
		const day = String(d.getDate()).padStart(2, '0');
		return `${y}-${m}-${day}`;
	}

	function apiUrl(path) {
		// Works with both pretty (/wp-json/...) and plain (?rest_route=...) permalinks.
		const base = cfg.restUrl;
		if (base.indexOf('?') !== -1 && path.indexOf('?') !== -1) {
			return base + path.replace('?', '&');
		}
		return base + path;
	}

	async function apiFetch(path, options = {}) {
		const headers = Object.assign(
			{ 'Content-Type': 'application/json' },
			cfg.nonce ? { 'X-WP-Nonce': cfg.nonce } : {},
			options.headers || {}
		);
		const res = await fetch(apiUrl(path), Object.assign({ credentials: 'same-origin' }, options, { headers }));
		let data = {};
		try {
			data = await res.json();
		} catch (e) {
			data = {};
		}
		if (!res.ok) {
			const err = new Error(data.message || __('Something went wrong. Please try again.', 'chronoforge-booking'));
			err.status = res.status;
			err.code = data.code || '';
			throw err;
		}
		return data;
	}

	// ---------------------------------------------------------------------
	// Online payment hand-off (Stripe Checkout / PayPal) and return handling
	// ---------------------------------------------------------------------
	const PENDING_KEY = 'cf_pending_payments';

	function readPending() {
		try {
			return JSON.parse(window.localStorage.getItem(PENDING_KEY) || '{}') || {};
		} catch (e) {
			return {};
		}
	}

	function rememberPending(reference, data) {
		try {
			const all = readPending();
			// Keep the store small: drop entries older than a day.
			const cutoff = Date.now() - 86400000;
			Object.keys(all).forEach((k) => {
				if (!all[k] || all[k].at < cutoff) delete all[k];
			});
			all[reference] = Object.assign({ at: Date.now() }, data);
			window.localStorage.setItem(PENDING_KEY, JSON.stringify(all));
		} catch (e) {
			/* storage unavailable — the return page will fall back to a generic message */
		}
	}

	function forgetPending(reference) {
		try {
			const all = readPending();
			delete all[reference];
			window.localStorage.setItem(PENDING_KEY, JSON.stringify(all));
		} catch (e) {
			/* ignore */
		}
	}

	function cleanReturnUrl() {
		try {
			const url = new URL(window.location.href);
			url.searchParams.delete('cf_payment_result');
			url.searchParams.delete('cf_booking');
			return url.toString();
		} catch (e) {
			return window.location.href;
		}
	}

	/**
	 * Read ?cf_payment_result=…&cf_booking=… once per page and route it to the right widget.
	 * Returns { result, reference, pending } when `type` matches, otherwise null.
	 */
	let paymentReturnClaimed = false;
	function claimPaymentReturn(type) {
		if (paymentReturnClaimed) return null;
		let params;
		try {
			params = new URL(window.location.href).searchParams;
		} catch (e) {
			return null;
		}
		const result = params.get('cf_payment_result');
		const reference = params.get('cf_booking');
		if (!result || !reference) return null;

		const pending = readPending()[reference] || null;
		const recordType = pending ? pending.type : null;
		const hasWizard = !!document.querySelector('.cf-wizard-mount, .cf-catalog-mount');
		const mine = recordType ? recordType === type : (type === 'appointment' || !hasWizard);
		if (!mine) return null;

		paymentReturnClaimed = true;
		if (window.history && window.history.replaceState) {
			window.history.replaceState({}, document.title, cleanReturnUrl());
		}
		return { result, reference, pending };
	}

	function redirectToCheckout(session, reference, data) {
		rememberPending(reference, data);
		window.location.assign(session.checkout_url);
	}

	// Gateway details come from the server (CF_Gateways::public_list()); built-in defaults are a fallback.
	function registerGateways(settings) {
		const details = (settings && Array.isArray(settings.gateway_details)) ? settings.gateway_details
			: (Array.isArray(cfg.gatewayDetails) ? cfg.gatewayDetails : []);
		details.forEach((g) => {
			if (!g || !g.id) return;
			GATEWAY_INFO[g.id] = {
				label: g.title || g.id,
				sub: g.description || '',
				icon: g.icon || 'card',
				online: !!g.online,
			};
		});
	}

	function gatewayIcon(icon) {
		if (ICONS[icon]) return ICONS[icon];
		if (/^https?:\/\//.test(String(icon || ''))) return `<img class="cf-gateway-logo" src="${esc(icon)}" alt="" />`;
		return ICONS.card;
	}

	function isOnlineGateway(g) {
		return !!(GATEWAY_INFO[g] && GATEWAY_INFO[g].online);
	}

	function availableGateways(settings) {
		registerGateways(settings);
		const list = (settings && Array.isArray(settings.gateways)) ? settings.gateways : cfg.gateways;
		return (list || []).filter((g) => GATEWAY_INFO[g]);
	}

	function gatewayCardsHtml(gateways, selected, attr) {
		return gateways.map((g) => {
			const info = GATEWAY_INFO[g];
			return `
				<div class="cf-gateway-card ${selected === g ? 'is-selected' : ''}" ${attr}="${esc(g)}" role="radio" aria-checked="${selected === g}" tabindex="0">
					<div class="cf-gateway-top">
						<span class="cf-gateway-name">${gatewayIcon(info.icon)} ${esc(info.label)}</span>
					</div>
					<span class="cf-gateway-sub">${esc(info.sub)}</span>
				</div>
			`;
		}).join('');
	}

	function instructionsHtml(text) {
		if (!text) return '';
		return `<div class="cf-pay-instructions" role="note"><strong>${esc(__('How to pay', 'chronoforge-booking'))}</strong><p>${esc(text).replace(/\n/g, '<br/>')}</p></div>`;
	}

	function noticeHtml(kind, html) {
		const styles = {
			error: 'background:var(--cf-danger-soft);color:var(--cf-danger);border:1px solid rgba(239,68,68,0.25);',
			success: 'background:var(--cf-success-soft);color:var(--cf-success);border:1px solid rgba(16,185,129,0.25);',
			info: 'background:var(--cf-accent-soft);color:var(--cf-accent-brand);border:1px solid rgba(79,70,229,0.25);',
		};
		return `<div class="cf-notice cf-notice-${kind}" role="${kind === 'error' ? 'alert' : 'status'}" style="padding:11px 14px;${styles[kind] || styles.info}border-radius:10px;font-size:13px;font-weight:600;margin-bottom:16px;">${html}</div>`;
	}

	function downloadIcsFile(bookingCode, icsContent) {
		const blob = new Blob([icsContent], { type: 'text/calendar;charset=utf-8' });
		const url = URL.createObjectURL(blob);
		const a = document.createElement('a');
		a.href = url;
		a.download = (bookingCode || 'appointment') + '.ics';
		document.body.appendChild(a);
		a.click();
		document.body.removeChild(a);
		URL.revokeObjectURL(url);
	}

	// =========================================================================
	// 1. AMELIA 2.0 SIGNATURE STEP-BY-STEP BOOKING WIZARD
	// =========================================================================
	async function mountBookingWizard(el) {
		let catalog;
		try {
			catalog = await apiFetch('/catalog');
		} catch (e) {
			el.innerHTML = `<div class="cf-panel"><p>Unable to load booking catalog: ${esc(e.message)}</p></div>`;
			return;
		}

		const preService = parseInt(el.dataset.cfService || '0', 10);
		const preCategory = parseInt(el.dataset.cfCategory || '0', 10);
		const preEmployee = parseInt(el.dataset.cfEmployee || '0', 10);
		const showSidebar = (el.dataset.cfSidebar || 'yes') !== 'no';

		const allServices = catalog.services || [];
		const categories = catalog.categories || [];
		const allEmployees = catalog.employees || [];
		const settings = catalog.settings || {};
		const gateways = availableGateways(settings);
		// A preset service or staff member (shortcode, Elementor, "Book with ..." button) locks the choice.
		const performs = (s, empId) => !(s.employee_ids || []).length || s.employee_ids.map(Number).indexOf(empId) !== -1;
		let services = allServices;
		if (preService && allServices.some((s) => Number(s.id) === preService)) {
			services = allServices.filter((s) => Number(s.id) === preService);
		}
		const lockedEmployee = preEmployee && allEmployees.some((e) => Number(e.id) === preEmployee) && services.some((s) => performs(s, preEmployee));
		if (lockedEmployee) {
			services = services.filter((s) => performs(s, preEmployee));
		}
		const employees = lockedEmployee ? allEmployees.filter((e) => Number(e.id) === preEmployee) : allEmployees;
		const firstSrv = services[0] || null;
		const initialTomorrow = getTomorrowDate();
		const initParts = initialTomorrow.split('-');

		const state = {
			step: 1,
			activeCategory: preCategory || 0,
			serviceId: firstSrv ? Number(firstSrv.id) : 0,
			employeeId: preEmployee || 0,
			persons: 1,
			selectedExtras: {}, // { extraId: quantity }
			date: initialTomorrow,
			calYear: Number(initParts[0]),
			calMonth: Number(initParts[1]) - 1, // 0-indexed
			periodFilter: 'all', // 'all', 'morning', 'afternoon', 'evening'
			slots: [],
			loadingSlots: false,
			monthKey: '',
			monthDays: null, // { 'YYYY-MM-DD': openSlotCount } for monthKey, null while unknown
			monthLoading: false,
			selectedSlot: null,
			couponInput: '',
			appliedCoupon: null,
			payMode: 'full',
			paymentMethod: gateways[0] || '',
			recurringEnabled: false,
			recurringFreq: 'weekly',
			recurringCount: 2,
			customer: {
				first_name: '',
				last_name: '',
				email: '',
				phone: '',
				notes: '',
				timezone: detectedTz,
			},
			customFields: {},
			submitting: false,
			errorMsg: '',
			receipt: null,
			waitlistJoined: false,
			outcome: '', // '', 'paid', 'pending', 'cancelled', 'failed', 'expired', 'redirecting'
			outcomeMsg: '',
			manageToken: '',
			busy: false,
		};

		function employeesForService(srv) {
			const ids = (srv && Array.isArray(srv.employee_ids)) ? srv.employee_ids.map(Number) : [];
			return ids.length ? employees.filter((e) => ids.indexOf(Number(e.id)) !== -1) : employees;
		}

		if (state.employeeId && firstSrv && !employeesForService(firstSrv).some((e) => Number(e.id) === state.employeeId)) {
			state.employeeId = 0;
		}

		function getCurrentService() {
			return services.find((s) => Number(s.id) === Number(state.serviceId)) || null;
		}

		function calculateTotals() {
			const srv = getCurrentService();
			if (!srv) {
				return { base: 0, extrasTotal: 0, extrasDuration: 0, extrasCount: 0, subtotal: 0, discount: 0, total: 0, deposit: 0, dueNow: 0 };
			}
			const base = Number(srv.price) * state.persons;
			let extrasTotal = 0;
			let extrasDuration = 0;
			let extrasCount = 0;
			(srv.extras || []).forEach((ext) => {
				const qty = Number(state.selectedExtras[ext.id] || 0);
				if (qty > 0) {
					extrasTotal += Number(ext.price) * qty;
					extrasDuration += Number(ext.duration) * qty;
					extrasCount += qty;
				}
			});
			const subtotal = base + extrasTotal;
			let discount = 0;
			if (state.appliedCoupon && state.appliedCoupon.valid) {
				if (state.appliedCoupon.discount_type === 'percentage') {
					discount = +(subtotal * (Number(state.appliedCoupon.discount_value) / 100)).toFixed(2);
				} else {
					discount = Math.min(subtotal, Number(state.appliedCoupon.discount_value));
				}
			}
			const total = Math.max(0, +(subtotal - discount).toFixed(2));
			let deposit = total;
			if (srv.deposit_type === 'percentage' && Number(srv.deposit_amount) > 0 && Number(srv.deposit_amount) < 100) {
				deposit = +(total * (Number(srv.deposit_amount) / 100)).toFixed(2);
			} else if (srv.deposit_type === 'fixed' && Number(srv.deposit_amount) > 0 && Number(srv.deposit_amount) < total) {
				deposit = +Number(srv.deposit_amount).toFixed(2);
			}
			const dueNow = (state.payMode === 'deposit' && deposit < total) ? deposit : total;
			return { base, extrasTotal, extrasDuration, extrasCount, subtotal, discount, total, deposit, dueNow };
		}

		function extrasPayload() {
			return Object.keys(state.selectedExtras)
				.filter((id) => state.selectedExtras[id] > 0)
				.map((id) => ({ id: Number(id), quantity: state.selectedExtras[id] }));
		}

		function currentMonthKey() {
			return `${state.calYear}-${String(state.calMonth + 1).padStart(2, '0')}`;
		}

		// Ask the server which days of the shown month still have open times.
		async function loadMonthAvailability(autoPick) {
			if (!state.serviceId) return;
			const key = currentMonthKey();
			state.monthKey = key;
			state.monthDays = null;
			state.monthLoading = true;
			render();
			try {
				const q = new URLSearchParams({
					service_id: String(state.serviceId),
					month: key,
					employee_id: String(state.employeeId),
					persons: String(state.persons),
					extras: JSON.stringify(extrasPayload()),
				});
				const res = await apiFetch('/availability/month?' + q.toString());
				if (state.monthKey !== key) return; // the customer moved on to another month
				state.monthDays = res.days || {};
			} catch (err) {
				state.monthDays = null;
			} finally {
				state.monthLoading = false;
			}
			const open = Object.keys(state.monthDays || {}).sort();
			if (autoPick && open.length && !(state.monthDays || {})[state.date]) {
				state.date = open[0];
			}
			if (autoPick) {
				fetchSlotsForDate();
			} else {
				render();
			}
		}

		// Entering the date step: show the month of the selected date and pick the first open day.
		function enterDateStep() {
			const parts = String(state.date || '').split('-');
			if (parts.length === 3) {
				state.calYear = Number(parts[0]);
				state.calMonth = Number(parts[1]) - 1;
			}
			loadMonthAvailability(true);
		}

		async function fetchSlotsForDate() {
			if (!state.serviceId || !state.date) return;
			state.loadingSlots = true;
			state.selectedSlot = null;
			render();
			try {
				const extrasArr = extrasPayload();
				const q = new URLSearchParams({
					service_id: String(state.serviceId),
					date: state.date,
					employee_id: String(state.employeeId),
					persons: String(state.persons),
					extras: JSON.stringify(extrasArr),
				});
				const res = await apiFetch('/slots?' + q.toString());
				state.slots = res.slots || [];
				if (state.slots.length > 0) {
					state.selectedSlot = state.slots[0];
				}
			} catch (err) {
				state.slots = [];
			} finally {
				state.loadingSlots = false;
				render();
			}
		}

		// Build custom 7-column interactive month calendar HTML
		function renderVisualMonthCalendar() {
			const year = state.calYear;
			const month = state.calMonth;
			const monthLabel = new Date(year, month, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' });

			// ISO weekday: Monday = 0 ... Sunday = 6
			const firstDayJs = new Date(year, month, 1).getDay();
			const startOffset = (firstDayJs + 6) % 7;
			const daysInMonth = new Date(year, month + 1, 0).getDate();

			const todayNow = new Date();
			const todayYmd = `${todayNow.getFullYear()}-${String(todayNow.getMonth() + 1).padStart(2, '0')}-${String(todayNow.getDate()).padStart(2, '0')}`;
			const lastDay = new Date();
			lastDay.setDate(lastDay.getDate() + Math.max(1, Number(settings.max_advance_days || 365)));
			const lastYmd = `${lastDay.getFullYear()}-${String(lastDay.getMonth() + 1).padStart(2, '0')}-${String(lastDay.getDate()).padStart(2, '0')}`;
			const closedDays = Array.isArray(settings.days_off) ? settings.days_off : [];

			const cells = [];
			for (let i = 0; i < startOffset; i++) {
				cells.push('<span class="cf-cal-day is-empty"></span>');
			}

			for (let d = 1; d <= daysInMonth; d++) {
				const ymd = `${year}-${String(month + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
				const isPast = ymd < todayYmd;
				const beyondWindow = ymd > lastYmd;
				const known = state.monthDays && state.monthKey === `${year}-${String(month + 1).padStart(2, '0')}`;
				const isClosed = known ? !state.monthDays[ymd] : closedDays.indexOf(ymd) !== -1;
				const isDisabled = isPast || beyondWindow || isClosed;
				const isSelected = ymd === state.date;
				const isToday = ymd === todayYmd;

				const classes = [
					'cf-cal-day',
					isDisabled ? 'is-disabled' : '',
					isSelected ? 'is-selected' : '',
					isToday ? 'is-today' : '',
				].filter(Boolean).join(' ');

				cells.push(`
					<button type="button" class="${classes}" ${isDisabled ? 'disabled' : `data-pick-date="${ymd}"`}>
						<span>${d}</span>
						${!isDisabled && known ? '<span class="cf-cal-avail-dot"></span>' : ''}
					</button>
				`);
			}

			return `
				<div class="cf-visual-calendar-card">
					<div class="cf-cal-header">
						<span class="cf-cal-month-title">${esc(monthLabel)}</span>
						<div class="cf-cal-nav-group">
							<button type="button" class="cf-cal-nav-btn" id="cf-cal-prev" title="${esc(__('Previous Month', 'chronoforge-booking'))}">${ICONS.chevronLeft}</button>
							<button type="button" class="cf-cal-nav-btn" id="cf-cal-next" title="${esc(__('Next Month', 'chronoforge-booking'))}">${ICONS.chevronRight}</button>
						</div>
					</div>
					<div class="cf-cal-weekdays">
						<span>${esc(__('Mon', 'chronoforge-booking'))}</span><span>${esc(__('Tue', 'chronoforge-booking'))}</span><span>${esc(__('Wed', 'chronoforge-booking'))}</span><span>${esc(__('Thu', 'chronoforge-booking'))}</span><span>${esc(__('Fri', 'chronoforge-booking'))}</span><span>${esc(__('Sat', 'chronoforge-booking'))}</span><span>${esc(__('Sun', 'chronoforge-booking'))}</span>
					</div>
					<div class="cf-cal-days-grid">
						${cells.join('')}
					</div>
					<div class="cf-tz-bar">
						${ICONS.globe}
						<span>Times shown in business local time${settings.timezone ? ` (<strong>${esc(settings.timezone)}</strong>)` : ''}</span>
					</div>
				</div>
			`;
		}

		function render() {
			const srv = getCurrentService();
			const totals = calculateTotals();
			const empObj = employees.find((e) => Number(e.id) === Number(state.employeeId));
			const staffLabel = state.selectedSlot
				? state.selectedSlot.employee_name
				: (empObj ? `${empObj.first_name} ${empObj.last_name}` : __('Any Available Specialist', 'chronoforge-booking'));

			const stepMeta = {
				1: { title: __('Select Service & Specialist', 'chronoforge-booking'), subtitle: __('Choose a tailored session and your preferred practitioner.', 'chronoforge-booking') },
				2: { title: __('Customize Session & Add-Ons', 'chronoforge-booking'), subtitle: __('Enhance your session with optional deliverables or bring guests.', 'chronoforge-booking') },
				3: { title: __('Select Date & Time Slot', 'chronoforge-booking'), subtitle: __('Live availability. Times are shown in the business’s local time.', 'chronoforge-booking') },
				4: { title: __('Your Details & Payment', 'chronoforge-booking'), subtitle: __('Complete your intake information and choose a payment option.', 'chronoforge-booking') },
				5: {
					title: (state.receipt && state.receipt.status === 'confirmed') ? __('Booking Confirmed', 'chronoforge-booking')
						: (state.outcome === 'pending' ? __('Payment Processing', 'chronoforge-booking') : (state.outcome === 'redirecting' ? __('Redirecting to Secure Checkout', 'chronoforge-booking') : __('Booking Not Completed', 'chronoforge-booking'))),
					subtitle: state.outcome === 'redirecting' ? __('Please wait — do not close this window.', 'chronoforge-booking') : __('Your booking details and next steps are below.', 'chronoforge-booking'),
				},
			}[state.step];

			let stageBodyHtml = '';

			// STEP 1: SERVICE & SPECIALIST AVATAR CARDS
			if (state.step === 1) {
				const filteredServices = services.filter(
					(s) => !state.activeCategory || Number(s.category_id) === Number(state.activeCategory)
				);

				const usedCats = categories.filter((c) => services.some((sv) => Number(sv.category_id) === Number(c.id)));
				stageBodyHtml = `
					<div class="cf-filter-tabs" ${services.length <= 1 || usedCats.length <= 1 ? 'hidden' : ''}>
						<button type="button" class="cf-tab-btn ${state.activeCategory === 0 ? 'is-active' : ''}" data-cat="0">${esc(__('All Categories', 'chronoforge-booking'))}</button>
						${usedCats.map((c) => `
							<button type="button" class="cf-tab-btn ${Number(state.activeCategory) === Number(c.id) ? 'is-active' : ''}" data-cat="${esc(c.id)}">
								<span class="cf-cat-dot" style="background:${esc(c.color || '#4f46e5')};"></span>
								${esc(c.name)}
							</button>
						`).join('')}
					</div>

					<div class="cf-service-grid">
						${filteredServices.map((s) => {
							const isSel = Number(s.id) === Number(state.serviceId);
							const depPill = s.deposit_type !== 'none'
								? `<span class="cf-meta-pill is-deposit">${s.deposit_type === 'percentage' ? Number(s.deposit_amount) + '% Deposit Available' : money(s.deposit_amount) + ' Deposit Available'}</span>`
								: '';
							return `
								<div class="cf-service-card ${isSel ? 'is-selected' : ''}" data-select-service="${esc(s.id)}">
									<div class="cf-service-card-left">
										<div class="cf-radio-indicator"></div>
										<div>
											<h4 class="cf-card-title">${esc(s.name)}</h4>
											<p class="cf-card-desc">${esc(s.description)}</p>
											<div class="cf-card-meta">
												<span class="cf-meta-pill">${ICONS.clock} ${esc(sprintf(__('%d mins', 'chronoforge-booking'), Number(s.duration)))}</span>
												${Number(s.buffer_after) > 0 ? `<span class="cf-meta-pill">+${esc(s.buffer_after)}m prep buffer</span>` : ''}
												${Number(s.max_capacity) > 1 ? `<span class="cf-meta-pill">${ICONS.users} Up to ${esc(s.max_capacity)} guests</span>` : ''}
												${depPill}
											</div>
										</div>
									</div>
									<div class="cf-card-price-col">
										<div class="cf-card-price">${money(s.price)}</div>
										<span class="cf-card-price-sub">${esc(__('per session', 'chronoforge-booking'))}</span>
									</div>
								</div>
							`;
						}).join('')}
					</div>

					<div class="cf-section-label">${ICONS.user} ${esc(lockedEmployee ? __('Your Specialist', 'chronoforge-booking') : __('Choose Your Specialist', 'chronoforge-booking'))}</div>
					<div class="cf-staff-cards-grid">
						${lockedEmployee ? '' : `<div class="cf-staff-card ${state.employeeId === 0 ? 'is-selected' : ''}" data-pick-emp="0">
							<div class="cf-avatar" style="background:linear-gradient(135deg,#4f46e5,#0ea5e9);">
								${ICONS.sparkles}
							</div>
							<div class="cf-staff-card-info">
								<div class="cf-staff-card-name">${esc(__('Any Available', 'chronoforge-booking'))}</div>
								<div class="cf-staff-card-role">${esc(__('Earliest Open Slot', 'chronoforge-booking'))}</div>
							</div>
						</div>`}
						${employeesForService(srv).map((e, idx) => {
							const isSel = Number(state.employeeId) === Number(e.id);
							const bg = e.badge_color || AVATAR_COLORS[idx % AVATAR_COLORS.length];
							return `
								<div class="cf-staff-card ${isSel ? 'is-selected' : ''}" data-pick-emp="${esc(e.id)}">
									<div class="cf-avatar" style="background:${esc(bg)};">${esc(initials(e.first_name, e.last_name))}</div>
									<div class="cf-staff-card-info">
										<div class="cf-staff-card-name">${esc(e.first_name)} ${esc(e.last_name)}</div>
										<div class="cf-staff-card-role">${esc(e.title)}</div>
									</div>
								</div>
							`;
						}).join('')}
					</div>
				`;
			}

			// STEP 2: EXTRAS & GUEST CAPACITY STEPPERS
			else if (state.step === 2) {
				const srvExtras = (srv && srv.extras) ? srv.extras : [];
				const maxCap = srv ? Math.max(1, Number(srv.max_capacity)) : 1;

				stageBodyHtml = `
					${maxCap > 1 ? `
						<div class="cf-guest-capacity-bar">
							<div>
								<h4 class="cf-card-title" style="margin:0;">${ICONS.users} Bringing Anyone With You?</h4>
								<p class="cf-card-desc" style="margin:2px 0 0 0;">This session supports up to ${maxCap} attendees at once.</p>
							</div>
							<div class="cf-qty-stepper">
								<button type="button" class="cf-qty-btn" id="cf-guest-minus">−</button>
								<span class="cf-qty-val">${esc(state.persons)}</span>
								<button type="button" class="cf-qty-btn" id="cf-guest-plus">+</button>
							</div>
						</div>
					` : ''}

					<div class="cf-section-label" style="margin-top:0;">${ICONS.sparkles} Optional Session Add-Ons & Deliverables</div>
					<div class="cf-service-grid">
						${srvExtras.length === 0 ? `
							<div class="cf-service-card" style="cursor:default;">
								<div>
									<h4 class="cf-card-title">${esc(__('No Optional Add-Ons Required', 'chronoforge-booking'))}</h4>
									<p class="cf-card-desc" style="margin:0;">Everything needed for ${esc(srv ? srv.name : 'this service')} is already included. Click Continue to choose your date and time.</p>
								</div>
							</div>
						` : ''}
						${srvExtras.map((ext) => {
							const qty = Number(state.selectedExtras[ext.id] || 0);
							const maxQ = Math.max(1, Number(ext.max_quantity || 1));
							return `
								<div class="cf-service-card ${qty > 0 ? 'is-selected' : ''}" data-card-extra="${esc(ext.id)}">
									<div class="cf-service-card-left">
										<div>
											<h4 class="cf-card-title">${esc(ext.name)}</h4>
											<p class="cf-card-desc">${esc(ext.description)}</p>
											<div class="cf-card-meta">
												${Number(ext.duration) > 0 ? `<span class="cf-meta-pill">${ICONS.clock} +${esc(ext.duration)} mins</span>` : ''}
												<span class="cf-meta-pill">+${money(ext.price)} each</span>
											</div>
										</div>
									</div>
									<div style="display:flex;flex-direction:column;align-items:flex-end;gap:10px;">
										<div class="cf-card-price">+${money(ext.price)}</div>
										<div class="cf-qty-stepper" data-stop-prop="1">
											<button type="button" class="cf-qty-btn" data-extra-minus="${esc(ext.id)}">−</button>
											<span class="cf-qty-val">${qty}</span>
											<button type="button" class="cf-qty-btn" data-extra-plus="${esc(ext.id)}" data-max="${maxQ}">+</button>
										</div>
									</div>
								</div>
							`;
						}).join('')}
					</div>
				`;
			}

			// STEP 3: AMELIA 2.0 VISUAL INTERACTIVE MONTH CALENDAR + SLOT MATRIX
			else if (state.step === 3) {
				const filteredSlots = state.slots.filter(
					(s) => state.periodFilter === 'all' || s.period === state.periodFilter
				);

				stageBodyHtml = `
					<div class="cf-calendar-slots-layout">
						<div>
							${renderVisualMonthCalendar()}
							${srv && Number(srv.allow_recurring) === 1 ? `
								<div class="cf-visual-calendar-card" style="margin-top:12px;padding:14px 16px;">
									<label style="font-size:12.5px;font-weight:700;display:flex;align-items:center;justify-content:space-between;cursor:pointer;">
										<span style="display:flex;align-items:center;gap:7px;">${ICONS.repeat} Repeat Recurring Series</span>
										<input type="checkbox" id="cf-recurring-toggle" ${state.recurringEnabled ? 'checked' : ''} />
									</label>
									${state.recurringEnabled ? `
										<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px;">
											<select class="cf-select" id="cf-rec-freq" style="font-size:12px;padding:7px;">
												<option value="weekly" ${state.recurringFreq === 'weekly' ? 'selected' : ''}>${esc(__('Every Week', 'chronoforge-booking'))}</option>
												<option value="biweekly" ${state.recurringFreq === 'biweekly' ? 'selected' : ''}>${esc(__('Bi-Weekly', 'chronoforge-booking'))}</option>
												<option value="monthly" ${state.recurringFreq === 'monthly' ? 'selected' : ''}>${esc(__('Monthly', 'chronoforge-booking'))}</option>
											</select>
											<select class="cf-select" id="cf-rec-count" style="font-size:12px;padding:7px;">
												<option value="2" ${state.recurringCount === 2 ? 'selected' : ''}>${esc(__('2 Sessions', 'chronoforge-booking'))}</option>
												<option value="3" ${state.recurringCount === 3 ? 'selected' : ''}>${esc(__('3 Sessions', 'chronoforge-booking'))}</option>
												<option value="4" ${state.recurringCount === 4 ? 'selected' : ''}>${esc(__('4 Sessions', 'chronoforge-booking'))}</option>
											</select>
										</div>
									` : ''}
								</div>
							` : ''}
						</div>

						<div class="cf-slots-panel">
							<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
								<div>
									<h4 style="margin:0;font-size:14.5px;font-weight:700;">Available Times for ${esc(formatReadableDate(state.date))}</h4>
									<span style="font-size:12px;color:var(--cf-text-secondary);">Total session block: ${(srv ? Number(srv.duration) : 60) + totals.extrasDuration} minutes</span>
								</div>
								<div class="cf-period-segmented">
									<button type="button" class="cf-period-tab ${state.periodFilter === 'all' ? 'is-active' : ''}" data-period="all">All (${state.slots.length})</button>
									<button type="button" class="cf-period-tab ${state.periodFilter === 'morning' ? 'is-active' : ''}" data-period="morning">${esc(__('Morning', 'chronoforge-booking'))}</button>
									<button type="button" class="cf-period-tab ${state.periodFilter === 'afternoon' ? 'is-active' : ''}" data-period="afternoon">${esc(__('Afternoon', 'chronoforge-booking'))}</button>
									<button type="button" class="cf-period-tab ${state.periodFilter === 'evening' ? 'is-active' : ''}" data-period="evening">${esc(__('Evening', 'chronoforge-booking'))}</button>
								</div>
							</div>

							${state.loadingSlots ? `
								<div style="padding:36px 20px;text-align:center;color:var(--cf-text-secondary);font-size:13px;background:var(--cf-bg-subtle);border-radius:12px;border:1px solid var(--cf-border);">
									Calculating specialist shift availability...
								</div>
							` : ''}

							${!state.loadingSlots && filteredSlots.length === 0 ? `
								<div class="cf-service-card" style="flex-direction:column;cursor:default;">
									<h4 class="cf-card-title">No Open Slots in This Window on ${esc(formatReadableDate(state.date))}</h4>
									<p class="cf-card-desc">${esc(__('Join our Priority Smart Waitlist and we will automatically alert you the moment a slot opens up.', 'chronoforge-booking'))}</p>
									${state.waitlistJoined ? `<span class="cf-meta-pill is-success">${ICONS.check} Added to Priority Waitlist</span>` : `
										<div style="display:flex;gap:8px;width:100%;flex-wrap:wrap;">
											<input type="text" class="cf-input" id="cf-wl-name" placeholder="${esc(__('Your Full Name', 'chronoforge-booking'))}" style="flex:1;" />
											<input type="email" class="cf-input" id="cf-wl-email" placeholder="${esc(__('Your Email Address', 'chronoforge-booking'))}" style="flex:1;" />
											<button type="button" class="cf-btn cf-btn-primary" id="cf-join-waitlist-btn">${esc(__('Join Waitlist', 'chronoforge-booking'))}</button>
										</div>
									`}
								</div>
							` : ''}

							${!state.loadingSlots && filteredSlots.length > 0 ? `
								<div class="cf-slots-matrix">
									${filteredSlots.map((slot, idx) => {
										const isSel = state.selectedSlot && state.selectedSlot.time === slot.time;
										return `
											<button type="button" class="cf-slot-btn ${isSel ? 'is-selected' : ''}" data-slot-time="${esc(slot.time)}" style="animation-delay:${idx * 25}ms;">
												<span>${esc(slot.label)}</span>
												<span class="cf-slot-staff-sub">${esc(slot.employee_name)}</span>
											</button>
										`;
									}).join('')}
								</div>
							` : ''}
						</div>
					</div>
				`;
			}

			// STEP 4: CUSTOMER INTAKE, 1-CLICK COUPON PILLS, DEPOSIT SWITCH & STRIPE/PAYPAL CARDS
			else if (state.step === 4) {
				const hasDepositOption = totals.deposit < totals.total;
				const customFields = (srv && Array.isArray(srv.custom_fields)) ? srv.custom_fields : [];

				stageBodyHtml = `
					${state.errorMsg ? noticeHtml('error', esc(state.errorMsg)) : ''}
					<div class="cf-form-grid">
						<div class="cf-form-field">
							<label class="cf-label">${esc(__('First Name *', 'chronoforge-booking'))}</label>
							<input type="text" class="cf-input" id="cf-cust-fname" value="${esc(state.customer.first_name)}" placeholder="${esc(__('Alex', 'chronoforge-booking'))}" required />
						</div>
						<div class="cf-form-field">
							<label class="cf-label">${esc(__('Last Name', 'chronoforge-booking'))}</label>
							<input type="text" class="cf-input" id="cf-cust-lname" value="${esc(state.customer.last_name)}" placeholder="${esc(__('Morgan', 'chronoforge-booking'))}" />
						</div>
						<div class="cf-form-field">
							<label class="cf-label">${esc(__('Email Address *', 'chronoforge-booking'))}</label>
							<input type="email" class="cf-input" id="cf-cust-email" value="${esc(state.customer.email)}" placeholder="${esc(__('alex@company.com', 'chronoforge-booking'))}" required />
						</div>
						<div class="cf-form-field">
							<label class="cf-label">${esc(__('Phone / WhatsApp Number', 'chronoforge-booking'))}</label>
							<input type="tel" class="cf-input" id="cf-cust-phone" value="${esc(state.customer.phone)}" placeholder="+1 (555) 234-5678" />
						</div>
						${customFields.map((cf) => `
							<div class="cf-form-field cf-full">
								<label class="cf-label">${esc(cf.label)}${cf.required ? ' *' : ''}</label>
								${cf.type === 'select' ? `
									<select class="cf-select cf-custom-field-input" data-cf-id="${esc(cf.id)}">
										${(cf.options || []).map((opt) => `<option value="${esc(opt)}" ${state.customFields[cf.id] === opt ? 'selected' : ''}>${esc(opt)}</option>`).join('')}
									</select>
								` : `
									<input type="text" class="cf-input cf-custom-field-input" data-cf-id="${esc(cf.id)}" value="${esc(state.customFields[cf.id] || '')}" ${cf.required ? 'required' : ''} />
								`}
							</div>
						`).join('')}
					</div>

					<div style="background:var(--cf-bg-subtle);border:1px solid var(--cf-border);border-radius:12px;padding:14px 16px;margin:8px 0 18px 0;">
						<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-wrap:wrap;gap:6px;">
							<label class="cf-label" style="display:flex;align-items:center;gap:6px;">${ICONS.tag} Promotional Discount Code</label>
							${state.appliedCoupon && state.appliedCoupon.valid ? `<span class="cf-meta-pill is-success">${ICONS.check} ${esc(state.appliedCoupon.code)} applied</span>` : ''}
						</div>
						<div style="display:flex;gap:8px;">
							<input type="text" class="cf-input" id="cf-coupon-input" value="${esc(state.couponInput)}" placeholder="${esc(__('Enter coupon code...', 'chronoforge-booking'))}" />
							<button type="button" class="cf-btn cf-btn-secondary" id="cf-apply-coupon-btn">${esc(__('Apply', 'chronoforge-booking'))}</button>
						</div>
					</div>

					${hasDepositOption ? `
						<div style="margin-bottom:18px;">
							<label class="cf-label" style="display:block;margin-bottom:6px;">${esc(__('Payment Schedule', 'chronoforge-booking'))}</label>
							<div class="cf-gateway-grid">
								<div class="cf-gateway-card ${state.payMode === 'deposit' ? 'is-selected' : ''}" data-pay-mode="deposit">
									<div class="cf-gateway-top">
										<span class="cf-gateway-name">Pay Deposit Now (${money(totals.deposit)})</span>
										<span class="cf-meta-pill is-deposit">${esc(__('Flexible', 'chronoforge-booking'))}</span>
									</div>
									<span class="cf-gateway-sub">Remaining ${money(totals.total - totals.deposit)} settled at appointment</span>
								</div>
								<div class="cf-gateway-card ${state.payMode === 'full' ? 'is-selected' : ''}" data-pay-mode="full">
									<div class="cf-gateway-top">
										<span class="cf-gateway-name">Pay Full Amount (${money(totals.total)})</span>
										<span class="cf-meta-pill is-success">${esc(__('100% Settled', 'chronoforge-booking'))}</span>
									</div>
									<span class="cf-gateway-sub">${esc(__('Complete entire booking payment today', 'chronoforge-booking'))}</span>
								</div>
							</div>
						</div>
					` : ''}

					<div>
						<label class="cf-label" style="display:block;margin-bottom:6px;">${esc(__('Payment Method', 'chronoforge-booking'))}</label>
						${totals.dueNow <= 0 ? noticeHtml('success', __('Nothing to pay — your booking is free.', 'chronoforge-booking')) : (gateways.length === 0 ? noticeHtml('error', __('Online booking is temporarily unavailable. Please contact us to book.', 'chronoforge-booking')) : `
							<div class="cf-gateway-grid">
								${gatewayCardsHtml(gateways, state.paymentMethod, 'data-gateway')}
							</div>
							${state.paymentMethod === 'stripe' || state.paymentMethod === 'paypal' ? `<p style="font-size:12px;color:var(--cf-text-muted);margin:10px 0 0 0;display:flex;align-items:center;gap:6px;">${ICONS.shield} You will be taken to ${state.paymentMethod === 'stripe' ? 'Stripe' : 'PayPal'} to pay ${money(totals.dueNow)} securely. Your slot is held for ${esc(settings.hold_minutes || cfg.holdMinutes)} minutes.</p>` : ''}
						`)}
					</div>
				`;
			}

			// STEP 5: CONFIRMATION / PAYMENT OUTCOME
			else if (state.step === 5) {
				const r = state.receipt;
				const isConfirmed = r && r.status === 'confirmed';
				const isPendingHold = r && r.status === 'pending';
				const onlineGateways = gateways.filter((g) => isOnlineGateway(g));

				let outcomeBanner = '';
				if (state.outcome === 'redirecting') {
					outcomeBanner = noticeHtml('info', `${ICONS.shield} Taking you to ${state.paymentMethod === 'paypal' ? 'PayPal' : 'Stripe'} to complete your payment…`);
				} else if (isConfirmed && state.outcome === 'paid') {
					outcomeBanner = noticeHtml('success', `${ICONS.check} Payment received — thank you! A confirmation email is on its way.`);
				} else if (isConfirmed) {
					outcomeBanner = noticeHtml('success', `${ICONS.check} You're booked! A confirmation email is on its way.`);
				} else if (state.outcome === 'pending') {
					outcomeBanner = noticeHtml('info', esc(state.outcomeMsg || __('Your payment is being processed. We will email you as soon as it clears.', 'chronoforge-booking')));
				} else if (state.outcome === 'expired' || (r && r.status === 'cancelled')) {
					outcomeBanner = noticeHtml('error', esc(state.outcomeMsg || __('This booking is no longer reserved. Please choose a new time.', 'chronoforge-booking')));
				} else if (state.outcome === 'cancelled' || state.outcome === 'failed') {
					outcomeBanner = noticeHtml('error', esc(state.outcomeMsg || (state.outcome === 'cancelled' ? __('Payment was cancelled — your booking is not confirmed yet.', 'chronoforge-booking') : __('We could not confirm your payment.', 'chronoforge-booking'))));
				}

				if (!r) {
					stageBodyHtml = `
						<div class="cf-receipt-card">
							${outcomeBanner}
							${state.outcome === 'redirecting' ? '' : `
								<p style="color:var(--cf-text-secondary);font-size:14px;">
									${state.outcomeRef ? `Reference <strong>${esc(state.outcomeRef)}</strong>. ` : ''}Check your email for details, or look up your booking in the customer portal.
								</p>
								<button type="button" class="cf-btn cf-btn-primary" id="cf-book-another-btn">${esc(__('Start a New Booking', 'chronoforge-booking'))}</button>
							`}
						</div>
					`;
				} else {
					stageBodyHtml = `
						<div class="cf-receipt-card" data-booking-status="${esc(r.status)}">
							${outcomeBanner}
							${isConfirmed ? `<div class="cf-receipt-check-circle">${ICONS.check}</div>` : ''}
							<h3 style="margin:0 0 6px 0;font-size:21px;font-weight:800;letter-spacing:-0.02em;">${esc(r.service_name)}</h3>
							<p style="margin:0;color:var(--cf-text-secondary);font-size:14px;">
								${esc(formatReadableDate(r.booking_date))} at <strong>${esc(r.start_time)}</strong> ${esc(__('with', 'chronoforge-booking'))} <strong>${esc(r.employee_name)}</strong>
							</p>
							<div class="cf-receipt-code" data-testid="cf-booking-code">${esc(r.booking_code)}</div>
							<div style="display:flex;justify-content:center;gap:8px;flex-wrap:wrap;margin:0 0 16px 0;">
								<span class="cf-meta-pill">Total ${money(r.total_amount)}</span>
								<span class="cf-meta-pill ${Number(r.paid_amount) > 0 ? 'is-success' : ''}">Paid ${money(r.paid_amount)}</span>
								${Number(r.balance_due) > 0 ? `<span class="cf-meta-pill is-deposit">Balance due ${money(r.balance_due)}</span>` : ''}
							</div>
							${r.recurring_created ? `<p style="font-size:12.5px;color:var(--cf-text-secondary);margin:0 0 12px 0;">${ICONS.repeat} ${esc(r.recurring_created)} more session(s) in this series were reserved${(r.recurring_skipped || []).length ? `; unavailable dates skipped: ${esc(r.recurring_skipped.join(', '))}` : ''}.</p>` : ''}

							${isPendingHold && state.outcome !== 'redirecting' && state.outcome !== 'pending' ? `
								<div style="margin:0 auto 18px auto;max-width:480px;padding:14px 16px;background:var(--cf-bg-subtle);border:1px solid var(--cf-border);border-radius:12px;">
									<p style="margin:0 0 10px 0;font-size:13px;font-weight:600;">Complete your payment of ${money(r.payment_due || r.balance_due)} to confirm this booking${r.hold_expires_at ? ` before ${esc(new Date(r.hold_expires_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }))}` : ''}.</p>
									<div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
										${onlineGateways.map((g) => `<button type="button" class="cf-btn cf-btn-primary" data-retry-gateway="${g}" ${state.busy ? 'disabled' : ''}>${gatewayIcon(GATEWAY_INFO[g].icon)} ${esc(sprintf(__('Pay with %s', 'chronoforge-booking'), GATEWAY_INFO[g].label))}</button>`).join('')}
										<button type="button" class="cf-btn cf-btn-danger" id="cf-abandon-btn" ${state.busy ? 'disabled' : ''}>${esc(__('Cancel Booking', 'chronoforge-booking'))}</button>
									</div>
								</div>
							` : ''}

							${isConfirmed ? instructionsHtml(r.payment_instructions || (r.payment_session && r.payment_session.instructions)) : ''}
							${isConfirmed ? `
								<p style="font-size:12.5px;color:var(--cf-text-muted);max-width:440px;margin:0 auto 20px auto;">
									Keep your booking code — you can reschedule or cancel from the link in your confirmation email${Number(r.notice_hours) > 0 ? ` (up to ${esc(r.notice_hours)} hours before your appointment)` : ''}.
								</p>
								<div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-top:12px;">
									${r.calendar_links && r.calendar_links.google ? `<a href="${esc(r.calendar_links.google)}" target="_blank" rel="noopener" class="cf-btn cf-btn-secondary">${ICONS.calendar} Google Calendar</a>` : ''}
									${r.calendar_links && r.calendar_links.outlook ? `<a href="${esc(r.calendar_links.outlook)}" target="_blank" rel="noopener" class="cf-btn cf-btn-secondary">${ICONS.calendar} Outlook Calendar</a>` : ''}
									${r.ics_content ? `<button type="button" class="cf-btn cf-btn-secondary" id="cf-download-ics-btn">${ICONS.download} Download .ICS</button>` : ''}
								</div>
							` : ''}
							${state.outcome !== 'redirecting' ? `<div style="margin-top:14px;"><button type="button" class="cf-btn cf-btn-secondary" id="cf-book-another-btn">${esc(__('+ Schedule Another', 'chronoforge-booking'))}</button></div>` : ''}
						</div>
					`;
				}
			}

			// Render Full Amelia 2.0 Left Vertical Stepper Sidebar + Right Main Stage
			el.innerHTML = `
				<div class="cf-amelia-shell ${showSidebar ? '' : 'cf-no-sidebar'}">
					${showSidebar ? `
						<aside class="cf-amelia-sidebar">
							<div>
								<div class="cf-sidebar-brand">
									<div class="cf-sidebar-brand-left">
										<div class="cf-sidebar-logo-mark">${ICONS.calendar}</div>
										<div>
											<span class="cf-sidebar-brand-name">ChronoForge</span>
											<span class="cf-sidebar-live-status"><span class="cf-live-dot"></span> ${esc(__('Live Scheduling', 'chronoforge-booking'))}</span>
										</div>
									</div>
								</div>

								<div class="cf-vsteps-list">
									<div class="cf-vstep-item ${state.step === 1 ? 'is-active' : (state.step > 1 ? 'is-done is-clickable' : '')}" data-jump-step="1">
										<div class="cf-vstep-node">${state.step > 1 ? ICONS.check : '1'}</div>
										<div class="cf-vstep-body">
											<p class="cf-vstep-title">${esc(__('Service & Specialist', 'chronoforge-booking'))}</p>
											${srv ? `
												<div class="cf-vstep-chip">
													<strong>${esc(srv.name)}</strong>
													<span>${esc(staffLabel)} • ${esc(srv.duration)}m</span>
												</div>
											` : ''}
										</div>
									</div>

									<div class="cf-vstep-item ${state.step === 2 ? 'is-active' : (state.step > 2 ? 'is-done is-clickable' : '')}" data-jump-step="2">
										<div class="cf-vstep-node">${state.step > 2 ? ICONS.check : '2'}</div>
										<div class="cf-vstep-body">
											<p class="cf-vstep-title">${esc(__('Extras & Guests', 'chronoforge-booking'))}</p>
											${(state.step >= 2 || totals.extrasCount > 0 || state.persons > 1) ? `
												<div class="cf-vstep-chip">
													<strong>${totals.extrasCount > 0 ? `${totals.extrasCount} Add-On(s) (+${money(totals.extrasTotal)})` : __('Standard Package', 'chronoforge-booking')}</strong>
													<span>${esc(state.persons)} Attendee(s)</span>
												</div>
											` : ''}
										</div>
									</div>

									<div class="cf-vstep-item ${state.step === 3 ? 'is-active' : (state.step > 3 ? 'is-done is-clickable' : '')}" data-jump-step="3">
										<div class="cf-vstep-node">${state.step > 3 ? ICONS.check : '3'}</div>
										<div class="cf-vstep-body">
											<p class="cf-vstep-title">${esc(__('Date & Time Slot', 'chronoforge-booking'))}</p>
											${state.selectedSlot ? `
												<div class="cf-vstep-chip">
													<strong>${esc(formatReadableDate(state.date))}</strong>
													<span>${esc(state.selectedSlot.label)}</span>
												</div>
											` : ''}
										</div>
									</div>

									<div class="cf-vstep-item ${state.step >= 4 ? 'is-active' : ''}">
										<div class="cf-vstep-node">${state.step === 5 ? ICONS.check : '4'}</div>
										<div class="cf-vstep-body">
											<p class="cf-vstep-title">${esc(__('Checkout & Confirmation', 'chronoforge-booking'))}</p>
										</div>
									</div>
								</div>
							</div>

							<div>
								<div class="cf-sidebar-receipt-box">
									<div class="cf-sidebar-price-row">
										<span>Session (${esc(state.persons)}x)</span>
										<strong>${money(totals.base)}</strong>
									</div>
									${totals.extrasTotal > 0 ? `
										<div class="cf-sidebar-price-row">
											<span>Add-Ons (+${totals.extrasDuration}m)</span>
											<strong>+${money(totals.extrasTotal)}</strong>
										</div>
									` : ''}
									${totals.discount > 0 ? `
										<div class="cf-sidebar-price-row" style="color:#34d399;">
											<span>Promo (${esc(state.appliedCoupon.code)})</span>
											<strong style="color:#34d399;">-${money(totals.discount)}</strong>
										</div>
									` : ''}
									<div class="cf-sidebar-price-total">
										<span>${esc(__('Total', 'chronoforge-booking'))}</span>
										<span class="cf-total-val">${money(totals.total)}</span>
									</div>
									${totals.dueNow < totals.total ? `
										<div class="cf-sidebar-deposit-pill">
											<span>${esc(__('Deposit Due Now', 'chronoforge-booking'))}</span>
											<span>${money(totals.dueNow)}</span>
										</div>
									` : ''}
								</div>
								<div class="cf-sidebar-credit">
									<span>${esc(__('By', 'chronoforge-booking'))} <a href="https://laraibshahzad.com" target="_blank" rel="noopener">Laraib Shahzad</a></span>
									<span>${esc(__('SSL Encrypted', 'chronoforge-booking'))}</span>
								</div>
							</div>
						</aside>
					` : ''}

					<div class="cf-amelia-stage">
						<div class="cf-stage-topbar">
							<div class="cf-stage-title-group">
								${state.step > 1 && state.step < 5 ? `<button type="button" class="cf-icon-back-btn" id="cf-top-back-btn" title="${esc(__('Back', 'chronoforge-booking'))}">${ICONS.chevronLeft}</button>` : ''}
								<div>
									<h2 class="cf-stage-heading">${esc(stepMeta.title)}</h2>
									<p class="cf-stage-subheading">${esc(stepMeta.subtitle)}</p>
								</div>
							</div>
							<span class="cf-step-counter-badge">${state.step < 5 ? `Step ${state.step} of 4` : __('Completed', 'chronoforge-booking')}</span>
						</div>

						<div class="cf-stage-body">
							${stageBodyHtml}
						</div>

						${state.step < 5 ? `
							<div class="cf-stage-footer">
								<div>
									${state.step > 1 ? `<button type="button" class="cf-btn cf-btn-secondary" id="cf-prev-btn">${ICONS.arrowLeft} Previous Step</button>` : `<span style="font-size:12px;color:var(--cf-text-muted);">${esc(__('Instant confirmation • Free rescheduling', 'chronoforge-booking'))}</span>`}
								</div>
								<div>
									${state.step < 4 ? `<button type="button" class="cf-btn cf-btn-primary" id="cf-next-btn">Continue ${ICONS.arrowRight}</button>` : ''}
									${state.step === 4 ? `<button type="button" class="cf-btn cf-btn-primary" id="cf-submit-booking-btn" ${state.submitting ? 'disabled' : ''}>${state.submitting ? __('Processing Booking...', 'chronoforge-booking') : `Confirm & Book (${money(totals.dueNow)})`} ${ICONS.arrowRight}</button>` : ''}
								</div>
							</div>
						` : ''}
					</div>
				</div>
			`;

			bindWizardEvents();
		}

		function bindWizardEvents() {
			const srv = getCurrentService();
			const maxCap = srv ? Math.max(1, Number(srv.max_capacity)) : 1;

			// Jump to completed step via left vertical stepper
			el.querySelectorAll('[data-jump-step]').forEach((node) => {
				node.addEventListener('click', () => {
					const target = parseInt(node.dataset.jumpStep, 10);
					if (target < state.step && state.step < 5) {
						state.step = target;
						render();
					}
				});
			});

			el.querySelectorAll('[data-cat]').forEach((btn) => {
				btn.addEventListener('click', () => {
					state.activeCategory = parseInt(btn.dataset.cat, 10);
					render();
				});
			});

			el.querySelectorAll('[data-select-service]').forEach((card) => {
				card.addEventListener('click', () => {
					state.serviceId = parseInt(card.dataset.selectService, 10);
					state.selectedExtras = {};
					state.persons = 1;
					state.appliedCoupon = null;
					const allowed = employeesForService(getCurrentService());
					if (state.employeeId && !allowed.some((e) => Number(e.id) === Number(state.employeeId))) {
						state.employeeId = 0;
					}
					render();
				});
			});

			el.querySelectorAll('[data-pick-emp]').forEach((card) => {
				card.addEventListener('click', () => {
					state.employeeId = parseInt(card.dataset.pickEmp, 10);
					render();
				});
			});

			// Step 2 guest capacity buttons
			const gMinus = el.querySelector('#cf-guest-minus');
			if (gMinus) {
				gMinus.addEventListener('click', () => {
					state.persons = Math.max(1, state.persons - 1);
					render();
				});
			}
			const gPlus = el.querySelector('#cf-guest-plus');
			if (gPlus) {
				gPlus.addEventListener('click', () => {
					state.persons = Math.min(maxCap, state.persons + 1);
					render();
				});
			}

			// Step 2 extra quantity steppers
			el.querySelectorAll('[data-extra-minus]').forEach((btn) => {
				btn.addEventListener('click', (e) => {
					e.stopPropagation();
					const id = btn.dataset.extraMinus;
					state.selectedExtras[id] = Math.max(0, Number(state.selectedExtras[id] || 0) - 1);
					render();
				});
			});

			el.querySelectorAll('[data-extra-plus]').forEach((btn) => {
				btn.addEventListener('click', (e) => {
					e.stopPropagation();
					const id = btn.dataset.extraPlus;
					const maxQ = parseInt(btn.dataset.max || '1', 10);
					state.selectedExtras[id] = Math.min(maxQ, Number(state.selectedExtras[id] || 0) + 1);
					render();
				});
			});

			el.querySelectorAll('[data-card-extra]').forEach((card) => {
				card.addEventListener('click', () => {
					const id = card.dataset.cardExtra;
					state.selectedExtras[id] = state.selectedExtras[id] ? 0 : 1;
					render();
				});
			});

			// Step 3 Visual Month Calendar navigation & day selection
			const calPrev = el.querySelector('#cf-cal-prev');
			if (calPrev) {
				calPrev.addEventListener('click', () => {
					state.calMonth -= 1;
					if (state.calMonth < 0) {
						state.calMonth = 11;
						state.calYear -= 1;
					}
					loadMonthAvailability(false);
				});
			}

			const calNext = el.querySelector('#cf-cal-next');
			if (calNext) {
				calNext.addEventListener('click', () => {
					state.calMonth += 1;
					if (state.calMonth > 11) {
						state.calMonth = 0;
						state.calYear += 1;
					}
					loadMonthAvailability(false);
				});
			}

			el.querySelectorAll('[data-pick-date]').forEach((dayBtn) => {
				dayBtn.addEventListener('click', () => {
					state.date = dayBtn.dataset.pickDate;
					fetchSlotsForDate();
				});
			});

			el.querySelectorAll('[data-period]').forEach((pBtn) => {
				pBtn.addEventListener('click', () => {
					state.periodFilter = pBtn.dataset.period;
					render();
				});
			});

			el.querySelectorAll('[data-slot-time]').forEach((btn) => {
				btn.addEventListener('click', () => {
					const t = btn.dataset.slotTime;
					state.selectedSlot = state.slots.find((s) => s.time === t) || null;
					render();
				});
			});

			const recToggle = el.querySelector('#cf-recurring-toggle');
			if (recToggle) {
				recToggle.addEventListener('change', () => {
					state.recurringEnabled = recToggle.checked;
					render();
				});
			}

			const recFreq = el.querySelector('#cf-rec-freq');
			if (recFreq) {
				recFreq.addEventListener('change', () => {
					state.recurringFreq = recFreq.value;
				});
			}

			const recCount = el.querySelector('#cf-rec-count');
			if (recCount) {
				recCount.addEventListener('change', () => {
					state.recurringCount = parseInt(recCount.value, 10);
				});
			}

			const wlBtn = el.querySelector('#cf-join-waitlist-btn');
			if (wlBtn) {
				wlBtn.addEventListener('click', async () => {
					const name = (el.querySelector('#cf-wl-name') || {}).value || '';
					const email = (el.querySelector('#cf-wl-email') || {}).value || '';
					if (!name || !email) return;
					await apiFetch('/waitlist', {
						method: 'POST',
						body: JSON.stringify({
							service_id: state.serviceId,
							desired_date: state.date,
							name,
							email,
						}),
					});
					state.waitlistJoined = true;
					render();
				});
			}

			// Step 4 customer fields & 1-click coupon chips
			['fname', 'lname', 'email', 'phone'].forEach((k) => {
				const inp = el.querySelector('#cf-cust-' + k);
				if (inp) {
					inp.addEventListener('input', () => {
						const fieldMap = { fname: 'first_name', lname: 'last_name', email: 'email', phone: 'phone' };
						state.customer[fieldMap[k]] = inp.value;
					});
				}
			});

			el.querySelectorAll('.cf-custom-field-input').forEach((inp) => {
				inp.addEventListener('change', () => {
					state.customFields[inp.dataset.cfId] = inp.value;
				});
			});

			const couponInp = el.querySelector('#cf-coupon-input');
			if (couponInp) {
				couponInp.addEventListener('input', () => {
					state.couponInput = couponInp.value;
				});
			}

			async function triggerCouponCheck(codeToValidate) {
				codeToValidate = String(codeToValidate || '').trim();
				state.couponInput = codeToValidate;
				if (!codeToValidate) {
					state.appliedCoupon = null;
					state.errorMsg = '';
					render();
					return;
				}
				const totals = calculateTotals();
				try {
					const res = await apiFetch('/coupons/validate', {
						method: 'POST',
						body: JSON.stringify({ code: codeToValidate, subtotal: totals.subtotal }),
					});
					state.appliedCoupon = res;
					state.errorMsg = res.valid ? '' : res.message;
				} catch (e) {
					state.errorMsg = e.message;
				}
				render();
			}

			const applyCouponBtn = el.querySelector('#cf-apply-coupon-btn');
			if (applyCouponBtn) {
				applyCouponBtn.addEventListener('click', () => {
					triggerCouponCheck(state.couponInput);
				});
			}

			el.querySelectorAll('[data-pay-mode]').forEach((card) => {
				card.addEventListener('click', () => {
					state.payMode = card.dataset.payMode;
					render();
				});
			});

			el.querySelectorAll('[data-gateway]').forEach((card) => {
				const pick = () => {
					state.paymentMethod = card.dataset.gateway;
					render();
				};
				card.addEventListener('click', pick);
				card.addEventListener('keydown', (e) => {
					if (e.key === 'Enter' || e.key === ' ') {
						e.preventDefault();
						pick();
					}
				});
			});

			const goBack = () => {
				state.step = Math.max(1, state.step - 1);
				render();
			};

			const prevBtn = el.querySelector('#cf-prev-btn');
			if (prevBtn) prevBtn.addEventListener('click', goBack);
			const topBackBtn = el.querySelector('#cf-top-back-btn');
			if (topBackBtn) topBackBtn.addEventListener('click', goBack);

			const nextBtn = el.querySelector('#cf-next-btn');
			if (nextBtn) {
				nextBtn.addEventListener('click', () => {
					if (state.step === 3 && !state.selectedSlot) return;
					state.step += 1;
					if (state.step === 3) {
						enterDateStep();
					} else {
						render();
					}
				});
			}

			const submitBtn = el.querySelector('#cf-submit-booking-btn');
			if (submitBtn) {
				submitBtn.addEventListener('click', async () => {
					if (state.submitting) return;
					// Pull the latest values straight from the form (select defaults never fire "change").
					el.querySelectorAll('.cf-custom-field-input').forEach((inp) => {
						state.customFields[inp.dataset.cfId] = inp.value;
					});
					const srvNow = getCurrentService();
					const missing = ((srvNow && srvNow.custom_fields) || []).filter((f) => f.required && !String(state.customFields[f.id] || '').trim());
					const email = String(state.customer.email || '').trim();
					if (!String(state.customer.first_name || '').trim() || !email) {
						state.errorMsg = __('Please enter your first name and email address.', 'chronoforge-booking');
						render();
						return;
					}
					if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
						state.errorMsg = __('Please enter a valid email address.', 'chronoforge-booking');
						render();
						return;
					}
					if (missing.length) {
						state.errorMsg = `Please fill in: ${missing.map((f) => f.label).join(', ')}.`;
						render();
						return;
					}
					const totalsNow = calculateTotals();
					if (totalsNow.dueNow > 0 && !state.paymentMethod) {
						state.errorMsg = __('Please choose a payment method.', 'chronoforge-booking');
						render();
						return;
					}
					if (!state.selectedSlot) {
						state.errorMsg = __('Please go back and choose a time slot.', 'chronoforge-booking');
						render();
						return;
					}

					state.submitting = true;
					state.errorMsg = '';
					render();
					try {
						const extrasArr = Object.keys(state.selectedExtras)
							.filter((id) => state.selectedExtras[id] > 0)
							.map((id) => ({ id: Number(id), quantity: state.selectedExtras[id] }));

						const res = await apiFetch('/bookings', {
							method: 'POST',
							body: JSON.stringify({
								service_id: state.serviceId,
								employee_id: state.selectedSlot.employee_id || state.employeeId,
								booking_date: state.date,
								start_time: state.selectedSlot.time,
								persons: state.persons,
								extras: extrasArr,
								custom_fields: state.customFields,
								coupon_code: state.appliedCoupon && state.appliedCoupon.valid ? state.appliedCoupon.code : '',
								pay_mode: state.payMode,
								payment_method: state.paymentMethod,
								customer: state.customer,
								return_url: cleanReturnUrl(),
								recurring: {
									enabled: state.recurringEnabled,
									frequency: state.recurringFreq,
									count: state.recurringCount,
								},
							}),
						});
						state.receipt = res;
						state.manageToken = res.manage_token || '';
						state.step = 5;
						const ps = res.payment_session || {};
						if (ps.mode === 'redirect' && ps.checkout_url) {
							state.outcome = 'redirecting';
							state.submitting = false;
							render();
							redirectToCheckout(ps, res.booking_code, { type: 'appointment', token: res.manage_token, gateway: ps.gateway });
							return;
						}
						state.outcome = res.status === 'confirmed' ? 'confirmed' : '';
					} catch (e) {
						state.errorMsg = e.message;
						if (e.code === 'cf_slot_taken') {
							state.selectedSlot = null;
						}
					} finally {
						state.submitting = false;
						if (state.outcome !== 'redirecting') render();
					}
				});
			}

			// Retry payment (optionally switching gateway) for a booking still on hold
			el.querySelectorAll('[data-retry-gateway]').forEach((btn) => {
				btn.addEventListener('click', async () => {
					if (!state.manageToken || state.busy) return;
					state.busy = true;
					render();
					try {
						const res = await apiFetch('/payments/retry', {
							method: 'POST',
							body: JSON.stringify({ manage_token: state.manageToken, gateway: btn.dataset.retryGateway, return_url: cleanReturnUrl() }),
						});
						const ps = res.payment_session || {};
						if (ps.mode === 'redirect' && ps.checkout_url) {
							state.paymentMethod = ps.gateway;
							state.outcome = 'redirecting';
							render();
							redirectToCheckout(ps, state.receipt.booking_code, { type: 'appointment', token: state.manageToken, gateway: ps.gateway });
							return;
						}
					} catch (e) {
						state.outcome = 'failed';
						state.outcomeMsg = e.message;
						await refreshReceipt();
					}
					state.busy = false;
					render();
				});
			});

			const abandonBtn = el.querySelector('#cf-abandon-btn');
			if (abandonBtn) {
				abandonBtn.addEventListener('click', async () => {
					if (!state.manageToken || state.busy) return;
					state.busy = true;
					render();
					try {
						await apiFetch('/portal/customer/action', {
							method: 'POST',
							body: JSON.stringify({ manage_token: state.manageToken, action: 'cancel' }),
						});
						forgetPending(state.receipt.booking_code);
						state.outcome = 'expired';
						state.outcomeMsg = __('Your booking was cancelled and the time slot released.', 'chronoforge-booking');
						await refreshReceipt();
					} catch (e) {
						state.outcomeMsg = e.message;
					}
					state.busy = false;
					render();
				});
			}

			const icsBtn = el.querySelector('#cf-download-ics-btn');
			if (icsBtn && state.receipt) {
				icsBtn.addEventListener('click', () => {
					downloadIcsFile(state.receipt.booking_code, state.receipt.ics_content);
				});
			}

			const anotherBtn = el.querySelector('#cf-book-another-btn');
			if (anotherBtn) {
				anotherBtn.addEventListener('click', () => {
					state.step = 1;
					state.receipt = null;
					state.outcome = '';
					state.outcomeMsg = '';
					state.manageToken = '';
					state.selectedSlot = null;
					state.appliedCoupon = null;
					state.couponInput = '';
					state.errorMsg = '';
					render();
				});
			}
		}

		async function refreshReceipt() {
			if (!state.manageToken) return;
			try {
				const fresh = await apiFetch('/bookings/status', {
					method: 'POST',
					body: JSON.stringify({ manage_token: state.manageToken }),
				});
				state.receipt = Object.assign({}, state.receipt || {}, fresh);
			} catch (e) {
				/* keep what we have */
			}
		}

		// Returning from Stripe / PayPal?
		const ret = claimPaymentReturn('appointment');
		if (ret) {
			state.step = 5;
			state.outcome = ret.result;
			state.outcomeRef = ret.reference;
			const messages = {
				paid: '',
				pending: __('Your payment is being processed. We will email you as soon as it clears.', 'chronoforge-booking'),
				cancelled: __('Payment was cancelled — your booking is not confirmed yet. You can try again below.', 'chronoforge-booking'),
				failed: __('We could not confirm your payment. No booking was confirmed — you can try again below.', 'chronoforge-booking'),
				expired: __('Your reservation hold expired before payment was completed. Please choose a new time.', 'chronoforge-booking'),
			};
			state.outcomeMsg = messages[ret.result] || '';
			if (ret.pending && ret.pending.token) {
				state.manageToken = ret.pending.token;
				state.paymentMethod = ret.pending.gateway || state.paymentMethod;
				el.innerHTML = '<div class="cf-panel" style="padding:28px;text-align:center;">' + esc(__('Checking your payment…', 'chronoforge-booking')) + '</div>';
				await refreshReceipt();
				if (state.receipt && state.receipt.status !== 'pending') {
					forgetPending(ret.reference);
				}
			}
		}

		render();
	}

	// =========================================================================
	// 2. AMELIA 2.0 SERVICE CATALOG GRID WITH AVATAR STACKS
	// =========================================================================
	async function mountServiceCatalog(el) {
		const catalog = await apiFetch('/catalog');
		const services = catalog.services || [];
		const categories = catalog.categories || [];
		const employees = catalog.employees || [];
		let activeCat = parseInt(el.dataset.cfCategory || '0', 10);
		let searchQuery = '';
		const showSearch = (el.dataset.cfSearch || 'yes') !== 'no';

		function render() {
			const filtered = services.filter((s) => {
				const matchCat = !activeCat || Number(s.category_id) === activeCat;
				const matchSearch = !searchQuery || s.name.toLowerCase().includes(searchQuery.toLowerCase()) || (s.description || '').toLowerCase().includes(searchQuery.toLowerCase());
				return matchCat && matchSearch;
			});

			el.innerHTML = `
				<div>
					${showSearch ? `<div style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:22px;">
						<div class="cf-filter-tabs" style="margin-bottom:0;">
							<button type="button" class="cf-tab-btn ${activeCat === 0 ? 'is-active' : ''}" data-cat="0">${esc(sprintf(__('All Services (%d)', 'chronoforge-booking'), services.length))}</button>
							${categories.map((c) => `
								<button type="button" class="cf-tab-btn ${activeCat === Number(c.id) ? 'is-active' : ''}" data-cat="${esc(c.id)}">
									<span class="cf-cat-dot" style="background:${esc(c.color || '#4f46e5')};"></span>
									${esc(c.name)}
								</button>
							`).join('')}
						</div>
						<input type="search" class="cf-input" id="cf-catalog-search" value="${esc(searchQuery)}" placeholder="${esc(__('Search services or treatments...', 'chronoforge-booking'))}" aria-label="${esc(__('Search services', 'chronoforge-booking'))}" style="max-width:260px;" />
					</div>` : ''}
					<div class="cf-catalog-grid">
						${filtered.map((s) => {
							const catObj = categories.find((c) => Number(c.id) === Number(s.category_id));
							return `
								<div class="cf-catalog-card">
									<div class="cf-catalog-color-bar" style="background:${esc(s.color || '#4f46e5')};"></div>
									<div>
										<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
											<span class="cf-meta-pill">${esc(catObj ? catObj.name : __('Service', 'chronoforge-booking'))}</span>
											<span class="cf-card-price">${money(s.price)}</span>
										</div>
										<h3 class="cf-card-title" style="font-size:17px;margin-bottom:6px;">${esc(s.name)}</h3>
										<p class="cf-card-desc">${esc(s.description)}</p>
										<div class="cf-card-meta">
											<span class="cf-meta-pill">${ICONS.clock} ${esc(sprintf(__('%d mins', 'chronoforge-booking'), Number(s.duration)))}</span>
											${s.deposit_type !== 'none' ? `<span class="cf-meta-pill is-deposit">${esc(__('Deposit Option', 'chronoforge-booking'))}</span>` : ''}
										</div>
									</div>
									<div style="padding-top:14px;border-top:1px solid var(--cf-border);display:flex;align-items:center;justify-content:space-between;gap:10px;">
										<div class="cf-avatar-stack" title="${esc(__('Assigned Specialists', 'chronoforge-booking'))}">
											${employees.filter((e) => !(s.employee_ids || []).length || s.employee_ids.map(Number).indexOf(Number(e.id)) !== -1).slice(0, 3).map((e, i) => `
												<span class="cf-avatar" style="background:${esc(e.badge_color || AVATAR_COLORS[i])};">${esc(initials(e.first_name, e.last_name))}</span>
											`).join('')}
										</div>
										<button type="button" class="cf-btn cf-btn-primary" data-book-srv="${esc(s.id)}" style="padding:9px 16px;">${esc(__('Schedule', 'chronoforge-booking'))} ${ICONS.arrowRight}</button>
									</div>
								</div>
							`;
						}).join('')}
					</div>
					<div id="cf-catalog-drawer" style="margin-top:28px;"></div>
				</div>
			`;

			el.querySelectorAll('[data-cat]').forEach((b) => {
				b.addEventListener('click', () => {
					activeCat = parseInt(b.dataset.cat, 10);
					render();
				});
			});

			const sInp = el.querySelector('#cf-catalog-search');
			if (sInp) {
				sInp.addEventListener('input', () => {
					searchQuery = sInp.value;
					render();
				});
			}

			el.querySelectorAll('[data-book-srv]').forEach((btn) => {
				btn.addEventListener('click', () => {
					const drawer = el.querySelector('#cf-catalog-drawer');
					drawer.dataset.cfService = btn.dataset.bookSrv;
					drawer.dataset.cfSidebar = 'yes';
					mountBookingWizard(drawer);
					drawer.scrollIntoView({ behavior: 'smooth' });
				});
			});
		}

		render();

		// Back from Stripe/PayPal on a page that only has the catalog: open the wizard to show the outcome.
		if (/[?&]cf_payment_result=/.test(window.location.search) && !document.querySelector('.cf-wizard-mount')) {
			const drawer = el.querySelector('#cf-catalog-drawer');
			if (drawer) mountBookingWizard(drawer);
		}
	}

	// =========================================================================
	// 3. AMELIA 2.0 EVENTS & WORKSHOPS CALENDAR WITH EDITORIAL DATE LEAFS
	// =========================================================================
	async function mountEventsCalendar(el) {
		let data;
		try {
			data = await apiFetch('/events');
		} catch (e) {
			el.innerHTML = `<div class="cf-panel"><p>Unable to load events: ${esc(e.message)}</p></div>`;
			return;
		}
		const limit = parseInt(el.dataset.cfLimit || '0', 10);
		let events = data.events || [];
		if (limit > 0) events = events.slice(0, limit);
		const gateways = availableGateways(data.settings);

		const form = { tickets: 1, name: '', email: '', phone: '', method: gateways[0] || '' };
		let activeEventId = null;
		let ticket = null; // last ticket summary (+ token)
		let banner = null; // { kind, text }
		let busy = false;

		async function reload() {
			try {
				const fresh = await apiFetch('/events');
				events = fresh.events || [];
				if (limit > 0) events = events.slice(0, limit);
			} catch (e) {
				/* keep old list */
			}
		}

		function render() {
			el.innerHTML = `
				${banner ? noticeHtml(banner.kind, esc(banner.text)) : ''}
				${ticket ? `
					<div class="cf-service-card ${ticket.status === 'confirmed' ? 'is-selected' : ''}" style="margin-bottom:20px;cursor:default;flex-wrap:wrap;" data-ticket-status="${esc(ticket.status)}">
						<div>
							<h4 class="cf-card-title">${ticket.status === 'confirmed' ? ICONS.check + ' Your seat is confirmed' : 'Ticket reservation ' + esc(ticket.status)} — ${esc(ticket.ticket_code)}</h4>
							<p class="cf-card-desc" style="margin:0;">${esc(ticket.event_title)} on ${esc(formatReadableDate(ticket.event_date))} • ${esc(ticket.tickets)} ticket(s) • Paid ${money(ticket.paid_amount)} of ${money(ticket.total_price)}</p>
						</div>
						${ticket.status === 'pending' && ticket.token ? `
							<div style="display:flex;gap:8px;flex-wrap:wrap;">
								${gateways.filter((g) => isOnlineGateway(g)).map((g) => `<button type="button" class="cf-btn cf-btn-primary" data-ev-retry="${esc(g)}" ${busy ? 'disabled' : ''}>${esc(sprintf(__('Pay with %s', 'chronoforge-booking'), GATEWAY_INFO[g].label))}</button>`).join('')}
								<button type="button" class="cf-btn cf-btn-danger" id="cf-ev-abandon" ${busy ? 'disabled' : ''}>${esc(__('Release Seats', 'chronoforge-booking'))}</button>
							</div>
						` : ''}
					</div>
				` : ''}
				${events.length === 0 ? '<div class="cf-service-card" style="cursor:default;"><p class="cf-card-desc" style="margin:0;">' + esc(__('No upcoming events right now — please check back soon.', 'chronoforge-booking')) + '</p></div>' : ''}
				<div class="cf-catalog-grid">
					${events.map((ev) => {
						const max = Math.max(1, Number(ev.max_capacity));
						const booked = Number(ev.booked_count);
						const remaining = Math.max(0, max - booked);
						const pct = Math.min(100, Math.round((booked / max) * 100));
						const leaf = parseDateLead(ev.event_date);
						const price = Number(ev.price);
						const isOpen = activeEventId === Number(ev.id);
						const total = price * form.tickets;
						return `
							<div class="cf-catalog-card" data-event-id="${esc(ev.id)}">
								<div class="cf-catalog-color-bar" style="background:${esc(ev.color || '#4f46e5')};"></div>
								<div>
									<div class="cf-event-header-row">
										<div class="cf-date-leaf">
											<span class="cf-date-leaf-month">${esc(leaf.month)}</span>
											<span class="cf-date-leaf-day">${esc(leaf.day)}</span>
										</div>
										<div style="flex:1;">
											<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
												<span class="cf-meta-pill">${ICONS.clock} ${esc(String(ev.start_time).slice(0, 5))} – ${esc(String(ev.end_time).slice(0, 5))}</span>
												<span class="cf-card-price">${price > 0 ? money(price) : __('Free', 'chronoforge-booking')}</span>
											</div>
											<h3 class="cf-card-title" style="font-size:16.5px;">${esc(ev.title)}</h3>
										</div>
									</div>
									<p class="cf-card-desc" style="margin:12px 0;">${esc(ev.description)}</p>
									<div class="cf-progress-track"><div class="cf-progress-fill" style="width:${pct}%;"></div></div>
									<div style="display:flex;justify-content:space-between;font-size:12px;color:var(--cf-text-secondary);font-weight:600;">
										<span>${remaining} of ${max} seats available</span>
										${ev.location_name ? `<span style="display:inline-flex;align-items:center;gap:4px;">${ICONS.mapPin} ${esc(ev.location_name)}</span>` : ''}
									</div>
								</div>
								${isOpen ? `
									<div style="padding-top:14px;border-top:1px solid var(--cf-border);display:flex;flex-direction:column;gap:8px;">
										<div style="display:flex;align-items:center;justify-content:space-between;">
											<span class="cf-label">${esc(__('Tickets', 'chronoforge-booking'))}</span>
											<div class="cf-qty-stepper">
												<button type="button" class="cf-qty-btn" id="cf-ev-minus">−</button>
												<span class="cf-qty-val" id="cf-ev-qty">${form.tickets}</span>
												<button type="button" class="cf-qty-btn" id="cf-ev-plus" data-max="${Math.min(remaining, 10)}">+</button>
											</div>
										</div>
										<input type="text" class="cf-input" id="cf-ev-name" placeholder="${esc(__('Attendee full name *', 'chronoforge-booking'))}" value="${esc(form.name)}" />
										<input type="email" class="cf-input" id="cf-ev-email" placeholder="${esc(__('Email address *', 'chronoforge-booking'))}" value="${esc(form.email)}" />
										<input type="tel" class="cf-input" id="cf-ev-phone" placeholder="${esc(__('Phone (optional)', 'chronoforge-booking'))}" value="${esc(form.phone)}" />
										${total > 0 ? (gateways.length ? `<div class="cf-gateway-grid">${gatewayCardsHtml(gateways, form.method, 'data-ev-gateway')}</div>` : noticeHtml('error', __('Online booking is temporarily unavailable.', 'chronoforge-booking'))) : ''}
										<div style="display:flex;gap:8px;">
											<button type="button" class="cf-btn cf-btn-secondary" id="cf-ev-close">${esc(__('Close', 'chronoforge-booking'))}</button>
											<button type="button" class="cf-btn cf-btn-primary" id="cf-confirm-ev-btn" style="flex:1;" ${busy || (total > 0 && !gateways.length) ? 'disabled' : ''}>
												${busy ? 'Processing…' : (total > 0 ? `${form.method === 'onsite' ? __('Reserve', 'chronoforge-booking') : 'Pay'} ${money(total)}` : __('Reserve Free Seat', 'chronoforge-booking'))} ${ICONS.arrowRight}
											</button>
										</div>
									</div>
								` : `
									<button type="button" class="cf-btn cf-btn-primary" data-open-ev="${esc(ev.id)}" ${remaining === 0 ? 'disabled' : ''}>
										${remaining === 0 ? __('Sold Out', 'chronoforge-booking') : __('Reserve a Seat', 'chronoforge-booking')} ${ICONS.arrowRight}
									</button>
								`}
							</div>
						`;
					}).join('')}
				</div>
			`;

			el.querySelectorAll('[data-open-ev]').forEach((b) => {
				b.addEventListener('click', () => {
					activeEventId = parseInt(b.dataset.openEv, 10);
					form.tickets = 1;
					banner = null;
					render();
				});
			});
			const close = el.querySelector('#cf-ev-close');
			if (close) close.addEventListener('click', () => { activeEventId = null; render(); });

			['name', 'email', 'phone'].forEach((k) => {
				const inp = el.querySelector('#cf-ev-' + k);
				if (inp) inp.addEventListener('input', () => { form[k] = inp.value; });
			});
			const minus = el.querySelector('#cf-ev-minus');
			if (minus) minus.addEventListener('click', () => { form.tickets = Math.max(1, form.tickets - 1); render(); });
			const plus = el.querySelector('#cf-ev-plus');
			if (plus) plus.addEventListener('click', () => { form.tickets = Math.min(Math.max(1, parseInt(plus.dataset.max, 10)), form.tickets + 1); render(); });
			el.querySelectorAll('[data-ev-gateway]').forEach((c) => {
				c.addEventListener('click', () => { form.method = c.dataset.evGateway; render(); });
			});

			const confirmBtn = el.querySelector('#cf-confirm-ev-btn');
			if (confirmBtn) {
				confirmBtn.addEventListener('click', async () => {
					if (busy) return;
					if (!form.name.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
						banner = { kind: 'error', text: __('Please enter the attendee name and a valid email address.', 'chronoforge-booking') };
						render();
						return;
					}
					busy = true;
					banner = null;
					render();
					try {
						const res = await apiFetch('/events/book', {
							method: 'POST',
							body: JSON.stringify({
								event_id: activeEventId,
								tickets: form.tickets,
								name: form.name,
								email: form.email,
								phone: form.phone,
								payment_method: form.method,
								return_url: cleanReturnUrl(),
							}),
						});
						const ps = res.payment_session || {};
						ticket = Object.assign({ paid_amount: 0, token: res.manage_token }, res);
						if (ps.mode === 'redirect' && ps.checkout_url) {
							banner = { kind: 'info', text: sprintf(__('Taking you to %s to complete your payment…', 'chronoforge-booking'), (GATEWAY_INFO[ps.gateway] || { label: ps.gateway }).label) };
							render();
							redirectToCheckout(ps, res.ticket_code, { type: 'event', token: res.manage_token, gateway: ps.gateway });
							return;
						}
						banner = { kind: 'success', text: __('Your seat is reserved! A confirmation email is on its way.', 'chronoforge-booking') };
						activeEventId = null;
						await reload();
					} catch (e) {
						banner = { kind: 'error', text: e.message };
					}
					busy = false;
					render();
				});
			}

			el.querySelectorAll('[data-ev-retry]').forEach((b) => {
				b.addEventListener('click', async () => {
					busy = true;
					render();
					try {
						const res = await apiFetch('/payments/retry', {
							method: 'POST',
							body: JSON.stringify({ manage_token: ticket.token, gateway: b.dataset.evRetry, return_url: cleanReturnUrl() }),
						});
						const ps = res.payment_session || {};
						if (ps.checkout_url) {
							redirectToCheckout(ps, ticket.ticket_code, { type: 'event', token: ticket.token, gateway: ps.gateway });
							return;
						}
					} catch (e) {
						banner = { kind: 'error', text: e.message };
					}
					busy = false;
					render();
				});
			});

			const abandon = el.querySelector('#cf-ev-abandon');
			if (abandon) {
				abandon.addEventListener('click', async () => {
					busy = true;
					render();
					try {
						await apiFetch('/portal/customer/action', { method: 'POST', body: JSON.stringify({ manage_token: ticket.token, action: 'cancel' }) });
						forgetPending(ticket.ticket_code);
						banner = { kind: 'info', text: __('Your reservation was released.', 'chronoforge-booking') };
						ticket = null;
						await reload();
					} catch (e) {
						banner = { kind: 'error', text: e.message };
					}
					busy = false;
					render();
				});
			}
		}

		const ret = claimPaymentReturn('event');
		if (ret) {
			const msgs = {
				paid: { kind: 'success', text: __('Payment received — your seat is confirmed! A confirmation email is on its way.', 'chronoforge-booking') },
				pending: { kind: 'info', text: __('Your payment is being processed. We will email your ticket once it clears.', 'chronoforge-booking') },
				cancelled: { kind: 'error', text: __('Payment was cancelled — your seat is held for a short time. You can pay below or release it.', 'chronoforge-booking') },
				failed: { kind: 'error', text: __('We could not confirm your payment. You can try again below.', 'chronoforge-booking') },
				expired: { kind: 'error', text: __('Your seat hold expired before payment was completed. Please book again.', 'chronoforge-booking') },
			};
			banner = msgs[ret.result] || null;
			if (ret.pending && ret.pending.token) {
				try {
					const st = await apiFetch('/bookings/status', { method: 'POST', body: JSON.stringify({ manage_token: ret.pending.token }) });
					ticket = Object.assign({ token: ret.pending.token }, st);
					if (st.status !== 'pending') forgetPending(ret.reference);
				} catch (e) {
					/* ignore */
				}
				await reload();
			}
		}

		render();
	}

	// =========================================================================
	// 4. CUSTOMER SELF-SERVICE PORTAL
	// =========================================================================
	function mountCustomerPortal(el) {
		let appointments = null;
		let error = '';
		let message = '';
		let busy = false;
		let lookup = { email: '', code: '' };
		let primaryToken = '';
		const resched = {}; // token -> { open, date, slots, loading, time }

		const STATUS_LABEL = { pending: __('Awaiting payment', 'chronoforge-booking'), confirmed: __('Confirmed', 'chronoforge-booking'), cancelled: __('Cancelled', 'chronoforge-booking'), completed: __('Completed', 'chronoforge-booking'), no_show: 'No-show' };

		async function load(body) {
			error = '';
			busy = true;
			render();
			try {
				const res = await apiFetch('/portal/customer', { method: 'POST', body: JSON.stringify(body) });
				appointments = res.appointments || [];
				if (appointments[0]) primaryToken = appointments[0].manage_token;
			} catch (e) {
				error = e.message;
				appointments = null;
			}
			busy = false;
			render();
		}

		function reloadCurrent() {
			if (primaryToken) return load({ manage_token: primaryToken });
			return load({ email: lookup.email, booking_code: lookup.code });
		}

		async function fetchSlots(a) {
			const r = resched[a.manage_token];
			r.loading = true;
			r.slots = [];
			r.time = '';
			render();
			try {
				const q = new URLSearchParams({
					service_id: String(a.service_id),
					employee_id: String(a.employee_id),
					date: r.date,
					persons: String(a.persons || 1),
					manage_token: a.manage_token,
				});
				const res = await apiFetch('/slots?' + q.toString());
				r.slots = res.slots || [];
			} catch (e) {
				r.slots = [];
			}
			r.loading = false;
			render();
		}

		function apptCard(a) {
			const r = resched[a.manage_token];
			const today = new Date().toISOString().slice(0, 10);
			return `
				<div class="cf-service-card" style="cursor:default;flex-wrap:wrap;" data-appt="${esc(a.booking_code)}">
					<div style="flex:1;min-width:240px;">
						<div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:wrap;">
							<span class="cf-meta-pill" style="font-family:'JetBrains Mono',monospace;">${esc(a.booking_code)}</span>
							<span class="cf-meta-pill ${a.status === 'confirmed' || a.status === 'completed' ? 'is-success' : ''}" data-testid="cf-portal-status">${esc(STATUS_LABEL[a.status] || a.status)}</span>
							${Number(a.balance_due) > 0 && a.status !== 'cancelled' ? `<span class="cf-meta-pill is-deposit">Balance ${money(a.balance_due)}</span>` : ''}
						</div>
						<h4 class="cf-card-title">${esc(a.service_name)}</h4>
						<p class="cf-card-desc" style="margin:0;">${ICONS.calendar} ${esc(formatReadableDate(a.booking_date))} at <strong>${esc(a.start_time)}</strong> • ${esc(a.employee_name)}</p>
						${a.status === 'confirmed' && !a.can_modify ? `<p class="cf-card-desc" style="margin:6px 0 0 0;font-size:12px;">Changes are closed within ${esc(a.notice_hours)} hours of the appointment — please contact us.</p>` : ''}
					</div>
					<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
						${a.status === 'confirmed' && a.ics_content ? `<button type="button" class="cf-btn cf-btn-secondary" data-ics="${esc(a.manage_token)}" style="font-size:12px;padding:8px 13px;">${ICONS.download} .ICS</button>` : ''}
						${a.status === 'confirmed' && a.can_modify ? `<button type="button" class="cf-btn cf-btn-secondary" data-resched-open="${esc(a.manage_token)}" style="font-size:12px;padding:8px 13px;">${esc(__('Reschedule', 'chronoforge-booking'))}</button>` : ''}
						${(a.status === 'pending' || (a.status === 'confirmed' && a.can_modify)) ? `<button type="button" class="cf-btn cf-btn-danger" data-cancel="${esc(a.manage_token)}" style="font-size:12px;padding:8px 13px;" ${busy ? 'disabled' : ''}>${esc(__('Cancel', 'chronoforge-booking'))}</button>` : ''}
					</div>
					${r && r.open ? `
						<div style="flex-basis:100%;margin-top:12px;padding:12px;background:var(--cf-bg-subtle);border:1px solid var(--cf-border);border-radius:10px;">
							<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:10px;">
								<label class="cf-label" for="cf-rs-date-${esc(a.id)}">${esc(__('New date', 'chronoforge-booking'))}</label>
								<input type="date" class="cf-input" id="cf-rs-date-${esc(a.id)}" data-rs-date="${esc(a.manage_token)}" min="${today}" value="${esc(r.date)}" style="width:170px;padding:7px 10px;font-size:12px;" />
							</div>
							${r.loading ? '<p class="cf-card-desc">' + esc(__('Loading available times…', 'chronoforge-booking')) + '</p>' : (r.slots.length ? `
								<div class="cf-slots-matrix">
									${r.slots.map((sl) => `<button type="button" class="cf-slot-btn ${r.time === sl.time ? 'is-selected' : ''}" data-rs-slot="${esc(a.manage_token)}" data-time="${esc(sl.time)}"><span>${esc(sl.label)}</span></button>`).join('')}
								</div>
							` : '<p class="cf-card-desc">' + esc(__('No open times on this date — try another day.', 'chronoforge-booking')) + '</p>')}
							<div style="display:flex;gap:8px;margin-top:10px;">
								<button type="button" class="cf-btn cf-btn-primary" data-rs-confirm="${esc(a.manage_token)}" ${!r.time || busy ? 'disabled' : ''}>${esc(__('Confirm New Time', 'chronoforge-booking'))}</button>
								<button type="button" class="cf-btn cf-btn-secondary" data-rs-close="${esc(a.manage_token)}">${esc(__('Close', 'chronoforge-booking'))}</button>
							</div>
						</div>
					` : ''}
				</div>
			`;
		}

		function render() {
			el.innerHTML = `
				<div class="cf-amelia-shell cf-no-sidebar" style="min-height:auto;padding:32px;display:block;">
					<div style="margin-bottom:20px;">
						<h3 style="margin:0 0 4px 0;font-size:20px;font-weight:800;">${esc(__('Manage Your Booking', 'chronoforge-booking'))}</h3>
						<p style="margin:0;font-size:13.5px;color:var(--cf-text-secondary);">Enter the email address you booked with and your booking code (from your confirmation email) to view, reschedule or cancel.</p>
					</div>
					<form id="cf-p-form" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:22px;padding:16px;background:var(--cf-bg-subtle);border:1px solid var(--cf-border);border-radius:12px;">
						<input type="email" class="cf-input" id="cf-p-email" value="${esc(lookup.email)}" placeholder="${esc(__('Email address', 'chronoforge-booking'))}" autocomplete="email" required style="flex:1;min-width:220px;" />
						<input type="text" class="cf-input" id="cf-p-code" value="${esc(lookup.code)}" placeholder="${esc(__('Booking code (e.g. CF-1A2B3C)', 'chronoforge-booking'))}" required style="max-width:240px;" />
						<button type="submit" class="cf-btn cf-btn-primary" id="cf-p-lookup-btn" ${busy ? 'disabled' : ''}>Find Booking ${ICONS.arrowRight}</button>
					</form>
					${error ? noticeHtml('error', esc(error)) : ''}
					${message ? noticeHtml('success', ICONS.check + ' ' + esc(message)) : ''}
					<div class="cf-service-grid">
						${(appointments || []).map(apptCard).join('')}
					</div>
				</div>
			`;

			const formEl = el.querySelector('#cf-p-form');
			formEl.addEventListener('submit', (e) => {
				e.preventDefault();
				lookup = { email: el.querySelector('#cf-p-email').value.trim(), code: el.querySelector('#cf-p-code').value.trim() };
				primaryToken = '';
				message = '';
				if (!lookup.email || !lookup.code) {
					error = __('Please enter both your email address and booking code.', 'chronoforge-booking');
					render();
					return;
				}
				load({ email: lookup.email, booking_code: lookup.code });
			});

			const find = (token) => (appointments || []).find((x) => x.manage_token === token);

			el.querySelectorAll('[data-ics]').forEach((btn) => {
				btn.addEventListener('click', () => {
					const a = find(btn.dataset.ics);
					if (a) downloadIcsFile(a.booking_code, a.ics_content);
				});
			});

			el.querySelectorAll('[data-cancel]').forEach((btn) => {
				btn.addEventListener('click', async () => {
					// eslint-disable-next-line no-alert
					if (!window.confirm(__('Cancel this booking? This cannot be undone.', 'chronoforge-booking'))) return;
					busy = true;
					error = '';
					message = '';
					render();
					try {
						const res = await apiFetch('/portal/customer/action', { method: 'POST', body: JSON.stringify({ manage_token: btn.dataset.cancel, action: 'cancel' }) });
						message = res.message || __('Your booking has been cancelled.', 'chronoforge-booking');
					} catch (e) {
						error = e.message;
					}
					busy = false;
					await reloadCurrent();
				});
			});

			el.querySelectorAll('[data-resched-open]').forEach((btn) => {
				btn.addEventListener('click', () => {
					const a = find(btn.dataset.reschedOpen);
					resched[a.manage_token] = { open: true, date: a.booking_date, slots: [], loading: false, time: '' };
					fetchSlots(a);
				});
			});
			el.querySelectorAll('[data-rs-close]').forEach((btn) => {
				btn.addEventListener('click', () => {
					delete resched[btn.dataset.rsClose];
					render();
				});
			});
			el.querySelectorAll('[data-rs-date]').forEach((inp) => {
				inp.addEventListener('change', () => {
					const a = find(inp.dataset.rsDate);
					resched[a.manage_token].date = inp.value;
					fetchSlots(a);
				});
			});
			el.querySelectorAll('[data-rs-slot]').forEach((btn) => {
				btn.addEventListener('click', () => {
					resched[btn.dataset.rsSlot].time = btn.dataset.time;
					render();
				});
			});
			el.querySelectorAll('[data-rs-confirm]').forEach((btn) => {
				btn.addEventListener('click', async () => {
					const token = btn.dataset.rsConfirm;
					const r = resched[token];
					busy = true;
					error = '';
					message = '';
					render();
					try {
						const res = await apiFetch('/portal/customer/action', {
							method: 'POST',
							body: JSON.stringify({ manage_token: token, action: 'reschedule', new_date: r.date, new_time: r.time }),
						});
						message = res.message || __('Your booking was rescheduled.', 'chronoforge-booking');
						delete resched[token];
					} catch (e) {
						error = e.message;
					}
					busy = false;
					await reloadCurrent();
				});
			});
		}

		// Direct link from the confirmation email: ?cf_manage=<token>
		let token = '';
		try {
			token = new URL(window.location.href).searchParams.get('cf_manage') || '';
		} catch (e) {
			token = '';
		}
		render();
		if (/^[a-f0-9]{32}$/.test(token)) {
			primaryToken = token;
			load({ manage_token: token });
		}
	}

	// =========================================================================
	// 5. STAFF FRONT-END AGENDA PORTAL
	// =========================================================================
	async function mountStaffPortal(el) {
		let token = el.dataset.cfToken || '';
		try {
			token = new URL(window.location.href).searchParams.get('cf_staff') || token;
		} catch (e) {
			/* ignore */
		}
		const auth = token ? { token } : {};
		let data = null;
		let error = '';
		let busy = false;

		async function load() {
			try {
				data = await apiFetch('/portal/staff', { method: 'POST', body: JSON.stringify(auth) });
				error = '';
			} catch (e) {
				data = null;
				error = e.message;
			}
		}

		function render() {
			if (!data) {
				el.innerHTML = `
					<div class="cf-amelia-shell cf-no-sidebar" style="min-height:auto;padding:32px;display:block;">
						<h3 style="margin:0 0 8px 0;font-size:19px;font-weight:800;">${esc(__('Staff Portal', 'chronoforge-booking'))}</h3>
						${noticeHtml('error', esc(error || __('Please log in to view your schedule.', 'chronoforge-booking')))}
						<p class="cf-card-desc">${esc(__('Use the personal portal link your administrator sent you, or log in with your WordPress account.', 'chronoforge-booking'))}</p>
					</div>
				`;
				return;
			}
			const emp = data.employee || {};
			const list = data.appointments || [];

			el.innerHTML = `
				<div class="cf-amelia-shell cf-no-sidebar" style="min-height:auto;padding:32px;display:block;">
					<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;flex-wrap:wrap;gap:12px;">
						<div style="display:flex;align-items:center;gap:12px;">
							<div class="cf-avatar" style="width:46px;height:46px;background:#4f46e5;">${esc(initials(emp.first_name, emp.last_name))}</div>
							<div>
								<h3 style="margin:0;font-size:19px;font-weight:800;">${esc(emp.first_name)} ${esc(emp.last_name)} — My Schedule</h3>
								<p style="margin:2px 0 0 0;font-size:13px;color:var(--cf-text-secondary);">${esc(emp.title || '')}</p>
							</div>
						</div>
					</div>
					${error ? noticeHtml('error', esc(error)) : ''}
					${list.length === 0 ? '<p class="cf-card-desc">' + esc(__('No upcoming appointments.', 'chronoforge-booking')) + '</p>' : ''}
					<div class="cf-service-grid">
						${list.map((a) => `
							<div class="cf-service-card" style="cursor:default;flex-wrap:wrap;" data-staff-appt="${esc(a.id)}">
								<div>
									<div style="display:flex;align-items:center;gap:8px;margin-bottom:5px;flex-wrap:wrap;">
										<span class="cf-meta-pill">${ICONS.calendar} ${esc(formatReadableDate(a.booking_date))}</span>
										<span class="cf-meta-pill">${ICONS.clock} ${esc(String(a.start_time).slice(0, 5))}</span>
										<span class="cf-meta-pill ${a.status === 'completed' || a.status === 'confirmed' ? 'is-success' : ''}">${esc(a.status)}</span>
										<span class="cf-meta-pill">${esc(a.payment_status)}</span>
									</div>
									<h4 class="cf-card-title">${esc(a.service_name)}</h4>
									<p class="cf-card-desc" style="margin:0;">${esc(__('Client:', 'chronoforge-booking'))} <strong>${esc(a.customer_name)}</strong> (${esc(a.customer_email)})${a.customer_phone ? ' • ' + esc(a.customer_phone) : ''}</p>
								</div>
								${a.status === 'pending' ? '' : `
									<div style="display:flex;gap:8px;align-items:center;">
										${a.status !== 'completed' ? `<button type="button" class="cf-btn cf-btn-secondary" data-staff-status="completed" data-id="${esc(a.id)}" style="font-size:12px;padding:8px 13px;" ${busy ? 'disabled' : ''}>${ICONS.check} Completed</button>` : ''}
										${a.status !== 'no_show' ? `<button type="button" class="cf-btn cf-btn-danger" data-staff-status="no_show" data-id="${esc(a.id)}" style="font-size:12px;padding:8px 13px;" ${busy ? 'disabled' : ''}>${esc(__('No-Show', 'chronoforge-booking'))}</button>` : ''}
										${a.status !== 'confirmed' ? `<button type="button" class="cf-btn cf-btn-secondary" data-staff-status="confirmed" data-id="${esc(a.id)}" style="font-size:12px;padding:8px 13px;" ${busy ? 'disabled' : ''}>${esc(__('Undo', 'chronoforge-booking'))}</button>` : ''}
									</div>
								`}
							</div>
						`).join('')}
					</div>
				</div>
			`;

			el.querySelectorAll('[data-staff-status]').forEach((btn) => {
				btn.addEventListener('click', async () => {
					busy = true;
					render();
					try {
						await apiFetch('/portal/staff/status', {
							method: 'POST',
							body: JSON.stringify(Object.assign({}, auth, {
								appointment_id: parseInt(btn.dataset.id, 10),
								status: btn.dataset.staffStatus,
							})),
						});
						await load();
					} catch (e) {
						error = e.message;
					}
					busy = false;
					render();
				});
			});
		}

		await load();
		render();
	}

	// =========================================================================
	// BOOK NOW POPUP
	// =========================================================================
	let modal = null;
	let modalOpener = null;

	function closeBookingPopup() {
		if (!modal) return;
		modal.hidden = true;
		modal.querySelector('.cf-modal-body').innerHTML = '';
		document.body.classList.remove('cf-modal-open');
		if (modalOpener && modalOpener.focus) modalOpener.focus();
		modalOpener = null;
	}

	function openBookingPopup(opener) {
		if (!modal) {
			modal = document.createElement('div');
			modal.className = 'cf-modal';
			modal.hidden = true;
			modal.innerHTML = `
				<div class="cf-modal-dialog" role="dialog" aria-modal="true" aria-label="${esc(__('Book an appointment', 'chronoforge-booking'))}" tabindex="-1">
					<button type="button" class="cf-modal-close" aria-label="${esc(__('Close', 'chronoforge-booking'))}">&times;</button>
					<div class="cf-modal-body"></div>
				</div>`;
			document.body.appendChild(modal);
			modal.addEventListener('click', (e) => {
				if (e.target === modal || e.target.closest('.cf-modal-close')) closeBookingPopup();
			});
			document.addEventListener('keydown', (e) => {
				if (e.key === 'Escape' && modal && !modal.hidden) closeBookingPopup();
			});
		}
		const data = (opener && opener.dataset) || {};
		const mount = document.createElement('div');
		mount.className = 'cf-root cf-wizard-mount';
		['cfService', 'cfCategory', 'cfEmployee', 'cfLocation', 'cfTitle'].forEach((k) => {
			if (data[k]) mount.dataset[k] = data[k];
		});
		mount.dataset.cfSidebar = 'yes';
		// Carry the opener's colours (shortcode or Elementor) into the popup.
		const themed = opener && opener.closest ? opener.closest('.cf-root') : null;
		if (themed) {
			const cs = window.getComputedStyle(themed);
			['--cf-accent-brand', '--cf-bg-surface', '--cf-text-primary', '--cf-radius'].forEach((v) => {
				const val = cs.getPropertyValue(v).trim();
				if (val) mount.style.setProperty(v, val);
			});
		}
		const body = modal.querySelector('.cf-modal-body');
		body.innerHTML = '';
		body.appendChild(mount);
		modalOpener = opener || null;
		modal.hidden = false;
		document.body.classList.add('cf-modal-open');
		modal.querySelector('.cf-modal-dialog').focus();
		mountBookingWizard(mount);
	}

	document.addEventListener('click', (e) => {
		const btn = e.target.closest ? e.target.closest('[data-cf-popup]') : null;
		if (!btn) return;
		e.preventDefault();
		openBookingPopup(btn);
	});

	const MOUNTS = [
		['.cf-wizard-mount', mountBookingWizard],
		['.cf-catalog-mount', mountServiceCatalog],
		['.cf-events-mount', mountEventsCalendar],
		['.cf-portal-mount', mountCustomerPortal],
		['.cf-staff-mount', mountStaffPortal],
	];

	function mountAll(scope) {
		const root = scope && scope.querySelectorAll ? scope : document;
		MOUNTS.forEach(([sel, fn]) => {
			const found = Array.from(root.querySelectorAll(sel));
			if (root.matches && root.matches(sel)) found.unshift(root);
			found.forEach((el) => {
				if (el.dataset.cfMounted) return;
				el.dataset.cfMounted = '1';
				fn(el);
			});
		});
	}

	function initAllMounts() {
		mountAll(document);
		// Back from Stripe/PayPal on a page whose only booking entry point is a popup button.
		if (/[?&]cf_payment_result=/.test(window.location.search)
			&& !document.querySelector('.cf-wizard-mount, .cf-catalog-mount')
			&& document.querySelector('[data-cf-popup]')) {
			const ref = new URLSearchParams(window.location.search).get('cf_booking');
			const pending = ref ? readPending()[ref] : null;
			if ((pending && pending.type === 'appointment') || (!pending && !document.querySelector('.cf-events-mount'))) {
				openBookingPopup(null);
			}
		}
	}

	window.ChronoForge = { mount: mountAll, openBooking: openBookingPopup };

	// Elementor: mount widgets that the editor or a popup inserts after page load.
	function hookElementor() {
		if (!window.elementorFrontend || !window.elementorFrontend.hooks) return;
		window.elementorFrontend.hooks.addAction('frontend/element_ready/global', ($scope) => {
			mountAll($scope && $scope[0] ? $scope[0] : document);
		});
	}
	if (window.elementorFrontend && window.elementorFrontend.hooks) {
		hookElementor();
	} else if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', hookElementor);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAllMounts);
	} else {
		initAllMounts();
	}
})();
