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

	const cfg = window.ChronoForgePublic || {
		restUrl: '/wp-json/chronoforge/v1',
		nonce: '',
		currency: 'USD',
		currencySymbol: '$',
		stripeEnabled: true,
		paypalEnabled: true,
		onsiteEnabled: true,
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

	async function apiFetch(path, options = {}) {
		const headers = Object.assign(
			{ 'Content-Type': 'application/json' },
			cfg.nonce ? { 'X-WP-Nonce': cfg.nonce } : {},
			options.headers || {}
		);
		const res = await fetch(cfg.restUrl + path, Object.assign({}, options, { headers }));
		const data = await res.json();
		if (!res.ok) {
			throw new Error(data.message || 'Request failed');
		}
		return data;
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

		const services = catalog.services || [];
		const categories = catalog.categories || [];
		const employees = catalog.employees || [];
		const firstSrv = services.find((s) => Number(s.id) === preService) || services[0] || null;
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
			selectedSlot: null,
			couponInput: '',
			appliedCoupon: null,
			payMode: 'full',
			paymentMethod: cfg.stripeEnabled ? 'stripe' : 'onsite',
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
		};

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

		async function fetchSlotsForDate() {
			if (!state.serviceId || !state.date) return;
			state.loadingSlots = true;
			state.selectedSlot = null;
			render();
			try {
				const extrasArr = Object.keys(state.selectedExtras)
					.filter((id) => state.selectedExtras[id] > 0)
					.map((id) => ({ id: Number(id), quantity: state.selectedExtras[id] }));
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

			const cells = [];
			for (let i = 0; i < startOffset; i++) {
				cells.push('<span class="cf-cal-day is-empty"></span>');
			}

			for (let d = 1; d <= daysInMonth; d++) {
				const ymd = `${year}-${String(month + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
				const dayOfWeek = new Date(year, month, d).getDay(); // 0 = Sunday
				const isPast = ymd < todayYmd;
				const isSundayClosed = dayOfWeek === 0;
				const isDisabled = isPast || isSundayClosed;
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
						${!isDisabled ? '<span class="cf-cal-avail-dot"></span>' : ''}
					</button>
				`);
			}

			return `
				<div class="cf-visual-calendar-card">
					<div class="cf-cal-header">
						<span class="cf-cal-month-title">${esc(monthLabel)}</span>
						<div class="cf-cal-nav-group">
							<button type="button" class="cf-cal-nav-btn" id="cf-cal-prev" title="Previous Month">${ICONS.chevronLeft}</button>
							<button type="button" class="cf-cal-nav-btn" id="cf-cal-next" title="Next Month">${ICONS.chevronRight}</button>
						</div>
					</div>
					<div class="cf-cal-weekdays">
						<span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
					</div>
					<div class="cf-cal-days-grid">
						${cells.join('')}
					</div>
					<div class="cf-tz-bar">
						${ICONS.globe}
						<span>Timezone: <strong>${esc(detectedTz)}</strong></span>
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
				: (empObj ? `${empObj.first_name} ${empObj.last_name}` : 'Any Available Specialist');

			const stepMeta = {
				1: { title: 'Select Service & Specialist', subtitle: 'Choose a tailored session and your preferred practitioner.' },
				2: { title: 'Customize Session & Add-Ons', subtitle: 'Enhance your session with optional deliverables or bring guests.' },
				3: { title: 'Select Date & Time Slot', subtitle: 'Real-time availability adjusted to your local timezone.' },
				4: { title: 'Your Details & Payment', subtitle: 'Complete your intake information and choose a payment option.' },
				5: { title: 'Booking Confirmed', subtitle: 'Your appointment is locked in and calendar invitations are ready.' },
			}[state.step];

			let stageBodyHtml = '';

			// STEP 1: SERVICE & SPECIALIST AVATAR CARDS
			if (state.step === 1) {
				const filteredServices = services.filter(
					(s) => !state.activeCategory || Number(s.category_id) === Number(state.activeCategory)
				);

				stageBodyHtml = `
					<div class="cf-filter-tabs">
						<button type="button" class="cf-tab-btn ${state.activeCategory === 0 ? 'is-active' : ''}" data-cat="0">All Categories</button>
						${categories.map((c) => `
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
												<span class="cf-meta-pill">${ICONS.clock} ${esc(s.duration)} mins</span>
												${Number(s.buffer_after) > 0 ? `<span class="cf-meta-pill">+${esc(s.buffer_after)}m prep buffer</span>` : ''}
												${Number(s.max_capacity) > 1 ? `<span class="cf-meta-pill">${ICONS.users} Up to ${esc(s.max_capacity)} guests</span>` : ''}
												${depPill}
											</div>
										</div>
									</div>
									<div class="cf-card-price-col">
										<div class="cf-card-price">${money(s.price)}</div>
										<span class="cf-card-price-sub">per session</span>
									</div>
								</div>
							`;
						}).join('')}
					</div>

					<div class="cf-section-label">${ICONS.user} Choose Your Specialist</div>
					<div class="cf-staff-cards-grid">
						<div class="cf-staff-card ${state.employeeId === 0 ? 'is-selected' : ''}" data-pick-emp="0">
							<div class="cf-avatar" style="background:linear-gradient(135deg,#4f46e5,#0ea5e9);">
								${ICONS.sparkles}
							</div>
							<div class="cf-staff-card-info">
								<div class="cf-staff-card-name">Any Available</div>
								<div class="cf-staff-card-role">Earliest Open Slot</div>
							</div>
						</div>
						${employees.map((e, idx) => {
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
									<h4 class="cf-card-title">No Optional Add-Ons Required</h4>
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
												<option value="weekly" ${state.recurringFreq === 'weekly' ? 'selected' : ''}>Every Week</option>
												<option value="biweekly" ${state.recurringFreq === 'biweekly' ? 'selected' : ''}>Bi-Weekly</option>
												<option value="monthly" ${state.recurringFreq === 'monthly' ? 'selected' : ''}>Monthly</option>
											</select>
											<select class="cf-select" id="cf-rec-count" style="font-size:12px;padding:7px;">
												<option value="2" ${state.recurringCount === 2 ? 'selected' : ''}>2 Sessions</option>
												<option value="3" ${state.recurringCount === 3 ? 'selected' : ''}>3 Sessions</option>
												<option value="4" ${state.recurringCount === 4 ? 'selected' : ''}>4 Sessions</option>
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
									<button type="button" class="cf-period-tab ${state.periodFilter === 'morning' ? 'is-active' : ''}" data-period="morning">Morning</button>
									<button type="button" class="cf-period-tab ${state.periodFilter === 'afternoon' ? 'is-active' : ''}" data-period="afternoon">Afternoon</button>
									<button type="button" class="cf-period-tab ${state.periodFilter === 'evening' ? 'is-active' : ''}" data-period="evening">Evening</button>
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
									<p class="cf-card-desc">Join our Priority Smart Waitlist and we will automatically alert you the moment a slot opens up.</p>
									${state.waitlistJoined ? `<span class="cf-meta-pill is-success">${ICONS.check} Added to Priority Waitlist</span>` : `
										<div style="display:flex;gap:8px;width:100%;flex-wrap:wrap;">
											<input type="text" class="cf-input" id="cf-wl-name" placeholder="Your Full Name" style="flex:1;" />
											<input type="email" class="cf-input" id="cf-wl-email" placeholder="Your Email Address" style="flex:1;" />
											<button type="button" class="cf-btn cf-btn-primary" id="cf-join-waitlist-btn">Join Waitlist</button>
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
					${state.errorMsg ? `<div style="padding:11px 14px;background:var(--cf-danger-soft);color:var(--cf-danger);border:1px solid rgba(239,68,68,0.25);border-radius:10px;font-size:13px;font-weight:600;margin-bottom:16px;">${esc(state.errorMsg)}</div>` : ''}
					<div class="cf-form-grid">
						<div class="cf-form-field">
							<label class="cf-label">First Name *</label>
							<input type="text" class="cf-input" id="cf-cust-fname" value="${esc(state.customer.first_name)}" placeholder="Alex" required />
						</div>
						<div class="cf-form-field">
							<label class="cf-label">Last Name</label>
							<input type="text" class="cf-input" id="cf-cust-lname" value="${esc(state.customer.last_name)}" placeholder="Morgan" />
						</div>
						<div class="cf-form-field">
							<label class="cf-label">Email Address *</label>
							<input type="email" class="cf-input" id="cf-cust-email" value="${esc(state.customer.email)}" placeholder="alex@company.com" required />
						</div>
						<div class="cf-form-field">
							<label class="cf-label">Phone / WhatsApp Number</label>
							<input type="tel" class="cf-input" id="cf-cust-phone" value="${esc(state.customer.phone)}" placeholder="+1 (555) 234-5678" />
						</div>
						${customFields.map((cf) => `
							<div class="cf-form-field cf-full">
								<label class="cf-label">${esc(cf.label)}</label>
								${cf.type === 'select' ? `
									<select class="cf-select cf-custom-field-input" data-cf-id="${esc(cf.id)}">
										${(cf.options || []).map((opt) => `<option value="${esc(opt)}" ${state.customFields[cf.id] === opt ? 'selected' : ''}>${esc(opt)}</option>`).join('')}
									</select>
								` : `
									<input type="text" class="cf-input cf-custom-field-input" data-cf-id="${esc(cf.id)}" value="${esc(state.customFields[cf.id] || '')}" placeholder="Enter your objective or notes..." />
								`}
							</div>
						`).join('')}
					</div>

					<div style="background:var(--cf-bg-subtle);border:1px solid var(--cf-border);border-radius:12px;padding:14px 16px;margin:8px 0 18px 0;">
						<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-wrap:wrap;gap:6px;">
							<label class="cf-label" style="display:flex;align-items:center;gap:6px;">${ICONS.tag} Promotional Discount Code</label>
							<div style="display:flex;gap:6px;">
								<button type="button" class="cf-meta-pill" data-quick-coupon="WELCOME20" style="cursor:pointer;border:1px dashed var(--cf-accent-brand);color:var(--cf-accent-brand);background:var(--cf-accent-soft);">Try WELCOME20 (20% Off)</button>
								<button type="button" class="cf-meta-pill" data-quick-coupon="VIP50" style="cursor:pointer;border:1px dashed var(--cf-border-strong);">Try VIP50 ($50 Off)</button>
							</div>
						</div>
						<div style="display:flex;gap:8px;">
							<input type="text" class="cf-input" id="cf-coupon-input" value="${esc(state.couponInput)}" placeholder="Enter coupon code..." />
							<button type="button" class="cf-btn cf-btn-secondary" id="cf-apply-coupon-btn">Apply</button>
						</div>
					</div>

					${hasDepositOption ? `
						<div style="margin-bottom:18px;">
							<label class="cf-label" style="display:block;margin-bottom:6px;">Payment Schedule</label>
							<div class="cf-gateway-grid">
								<div class="cf-gateway-card ${state.payMode === 'deposit' ? 'is-selected' : ''}" data-pay-mode="deposit">
									<div class="cf-gateway-top">
										<span class="cf-gateway-name">Pay Deposit Now (${money(totals.deposit)})</span>
										<span class="cf-meta-pill is-deposit">Flexible</span>
									</div>
									<span class="cf-gateway-sub">Remaining ${money(totals.total - totals.deposit)} settled at appointment</span>
								</div>
								<div class="cf-gateway-card ${state.payMode === 'full' ? 'is-selected' : ''}" data-pay-mode="full">
									<div class="cf-gateway-top">
										<span class="cf-gateway-name">Pay Full Amount (${money(totals.total)})</span>
										<span class="cf-meta-pill is-success">100% Settled</span>
									</div>
									<span class="cf-gateway-sub">Complete entire booking payment today</span>
								</div>
							</div>
						</div>
					` : ''}

					<div>
						<label class="cf-label" style="display:block;margin-bottom:6px;">Select Payment Gateway</label>
						<div class="cf-gateway-grid">
							<div class="cf-gateway-card ${state.paymentMethod === 'stripe' ? 'is-selected' : ''}" data-gateway="stripe">
								<div class="cf-gateway-top">
									<span class="cf-gateway-name">${ICONS.card} Stripe Card Checkout</span>
								</div>
								<span class="cf-gateway-sub">Visa, Mastercard, Amex, Apple Pay</span>
							</div>
							<div class="cf-gateway-card ${state.paymentMethod === 'paypal' ? 'is-selected' : ''}" data-gateway="paypal">
								<div class="cf-gateway-top">
									<span class="cf-gateway-name">${ICONS.paypal} PayPal Express</span>
								</div>
								<span class="cf-gateway-sub">Fast checkout with PayPal balance</span>
							</div>
							<div class="cf-gateway-card ${state.paymentMethod === 'onsite' ? 'is-selected' : ''}" data-gateway="onsite">
								<div class="cf-gateway-top">
									<span class="cf-gateway-name">${ICONS.building} Pay at Venue</span>
								</div>
								<span class="cf-gateway-sub">Reserve slot now, settle in person</span>
							</div>
						</div>
					</div>
				`;
			}

			// STEP 5: CONFIRMATION RECEIPT & CALENDAR SYNC
			else if (state.step === 5 && state.receipt) {
				const r = state.receipt;
				const ps = r.payment_session || {};
				stageBodyHtml = `
					<div class="cf-receipt-card">
						<div class="cf-receipt-check-circle">${ICONS.check}</div>
						<h3 style="margin:0 0 6px 0;font-size:21px;font-weight:800;letter-spacing:-0.02em;">${esc(r.service_name)}</h3>
						<p style="margin:0;color:var(--cf-text-secondary);font-size:14px;">
							${esc(formatReadableDate(r.booking_date))} at <strong>${esc(r.start_time)}</strong> with <strong>${esc(r.employee_name)}</strong>
						</p>
						<div class="cf-receipt-code">${esc(r.booking_code)}</div>
						<p style="font-size:12.5px;color:var(--cf-text-muted);max-width:440px;margin:0 auto 20px auto;">
							Keep your Booking Code to reschedule or cancel anytime via the Self-Service Customer Portal.
						</p>

						${ps.mode === 'sandbox_simulation' ? `
							<div style="margin:0 auto 20px auto;max-width:460px;padding:14px 16px;background:var(--cf-accent-soft);border:1px solid rgba(79,70,229,0.25);border-radius:12px;">
								<p style="margin:0 0 10px 0;font-size:12.5px;color:var(--cf-accent-brand);font-weight:600;">
									${esc(r.payment_method.toUpperCase())} Express Checkout Ready — Amount Due: ${money(r.pricing.due_now)}
								</p>
								<button type="button" class="cf-btn cf-btn-primary" id="cf-sim-pay-btn">${ICONS.shield} Authorize ${esc(r.payment_method.toUpperCase())} Payment (${money(r.pricing.due_now)})</button>
							</div>
						` : ''}

						<div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-top:12px;">
							${r.calendar_links && r.calendar_links.google ? `<a href="${esc(r.calendar_links.google)}" target="_blank" rel="noopener" class="cf-btn cf-btn-secondary">${ICONS.calendar} Google Calendar</a>` : ''}
							${r.calendar_links && r.calendar_links.outlook ? `<a href="${esc(r.calendar_links.outlook)}" target="_blank" rel="noopener" class="cf-btn cf-btn-secondary">${ICONS.calendar} Outlook Calendar</a>` : ''}
							<button type="button" class="cf-btn cf-btn-secondary" id="cf-download-ics-btn">${ICONS.download} Download .ICS</button>
							<button type="button" class="cf-btn cf-btn-secondary" id="cf-book-another-btn">+ Schedule Another</button>
						</div>
					</div>
				`;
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
											<span class="cf-sidebar-live-status"><span class="cf-live-dot"></span> Live Scheduling</span>
										</div>
									</div>
								</div>

								<div class="cf-vsteps-list">
									<div class="cf-vstep-item ${state.step === 1 ? 'is-active' : (state.step > 1 ? 'is-done is-clickable' : '')}" data-jump-step="1">
										<div class="cf-vstep-node">${state.step > 1 ? ICONS.check : '1'}</div>
										<div class="cf-vstep-body">
											<p class="cf-vstep-title">Service & Specialist</p>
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
											<p class="cf-vstep-title">Extras & Guests</p>
											${(state.step >= 2 || totals.extrasCount > 0 || state.persons > 1) ? `
												<div class="cf-vstep-chip">
													<strong>${totals.extrasCount > 0 ? `${totals.extrasCount} Add-On(s) (+${money(totals.extrasTotal)})` : 'Standard Package'}</strong>
													<span>${esc(state.persons)} Attendee(s)</span>
												</div>
											` : ''}
										</div>
									</div>

									<div class="cf-vstep-item ${state.step === 3 ? 'is-active' : (state.step > 3 ? 'is-done is-clickable' : '')}" data-jump-step="3">
										<div class="cf-vstep-node">${state.step > 3 ? ICONS.check : '3'}</div>
										<div class="cf-vstep-body">
											<p class="cf-vstep-title">Date & Time Slot</p>
											${state.selectedSlot ? `
												<div class="cf-vstep-chip">
													<strong>${esc(formatReadableDate(state.date))}</strong>
													<span>${esc(state.selectedSlot.label)} (${esc(detectedTz)})</span>
												</div>
											` : ''}
										</div>
									</div>

									<div class="cf-vstep-item ${state.step >= 4 ? 'is-active' : ''}">
										<div class="cf-vstep-node">${state.step === 5 ? ICONS.check : '4'}</div>
										<div class="cf-vstep-body">
											<p class="cf-vstep-title">Checkout & Confirmation</p>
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
										<span>Total</span>
										<span class="cf-total-val">${money(totals.total)}</span>
									</div>
									${totals.dueNow < totals.total ? `
										<div class="cf-sidebar-deposit-pill">
											<span>Deposit Due Now</span>
											<span>${money(totals.dueNow)}</span>
										</div>
									` : ''}
								</div>
								<div class="cf-sidebar-credit">
									<span>By <a href="https://laraibshahzad.com" target="_blank" rel="noopener">Laraib Shahzad</a></span>
									<span>SSL Encrypted</span>
								</div>
							</div>
						</aside>
					` : ''}

					<div class="cf-amelia-stage">
						<div class="cf-stage-topbar">
							<div class="cf-stage-title-group">
								${state.step > 1 && state.step < 5 ? `<button type="button" class="cf-icon-back-btn" id="cf-top-back-btn" title="Back">${ICONS.chevronLeft}</button>` : ''}
								<div>
									<h2 class="cf-stage-heading">${esc(stepMeta.title)}</h2>
									<p class="cf-stage-subheading">${esc(stepMeta.subtitle)}</p>
								</div>
							</div>
							<span class="cf-step-counter-badge">${state.step < 5 ? `Step ${state.step} of 4` : 'Completed'}</span>
						</div>

						<div class="cf-stage-body">
							${stageBodyHtml}
						</div>

						${state.step < 5 ? `
							<div class="cf-stage-footer">
								<div>
									${state.step > 1 ? `<button type="button" class="cf-btn cf-btn-secondary" id="cf-prev-btn">${ICONS.arrowLeft} Previous Step</button>` : `<span style="font-size:12px;color:var(--cf-text-muted);">Instant confirmation • Free rescheduling</span>`}
								</div>
								<div>
									${state.step < 4 ? `<button type="button" class="cf-btn cf-btn-primary" id="cf-next-btn">Continue ${ICONS.arrowRight}</button>` : ''}
									${state.step === 4 ? `<button type="button" class="cf-btn cf-btn-primary" id="cf-submit-booking-btn" ${state.submitting ? 'disabled' : ''}>${state.submitting ? 'Processing Booking...' : `Confirm & Book (${money(totals.dueNow)})`} ${ICONS.arrowRight}</button>` : ''}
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
					render();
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
					render();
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
				state.couponInput = codeToValidate;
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

			el.querySelectorAll('[data-quick-coupon]').forEach((chip) => {
				chip.addEventListener('click', () => {
					triggerCouponCheck(chip.dataset.quickCoupon);
				});
			});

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
				card.addEventListener('click', () => {
					state.paymentMethod = card.dataset.gateway;
					render();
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
						fetchSlotsForDate();
					} else {
						render();
					}
				});
			}

			const submitBtn = el.querySelector('#cf-submit-booking-btn');
			if (submitBtn) {
				submitBtn.addEventListener('click', async () => {
					if (!state.customer.first_name || !state.customer.email) {
						state.errorMsg = 'Please enter your First Name and Email Address to complete your booking.';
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
								employee_id: state.selectedSlot ? state.selectedSlot.employee_id : state.employeeId,
								booking_date: state.date,
								start_time: state.selectedSlot.time,
								persons: state.persons,
								extras: extrasArr,
								custom_fields: state.customFields,
								coupon_code: state.appliedCoupon && state.appliedCoupon.valid ? state.appliedCoupon.code : '',
								pay_mode: state.payMode,
								payment_method: state.paymentMethod,
								customer: state.customer,
								return_url: window.location.href,
								recurring: {
									enabled: state.recurringEnabled,
									frequency: state.recurringFreq,
									count: state.recurringCount,
								},
							}),
						});
						state.receipt = res;
						state.step = 5;
					} catch (e) {
						state.errorMsg = e.message;
					} finally {
						state.submitting = false;
						render();
					}
				});
			}

			const simPayBtn = el.querySelector('#cf-sim-pay-btn');
			if (simPayBtn && state.receipt) {
				simPayBtn.addEventListener('click', async () => {
					simPayBtn.textContent = 'Verifying Transaction...';
					await apiFetch('/payments/simulate-complete', {
						method: 'POST',
						body: JSON.stringify({
							booking_code: state.receipt.booking_code,
							gateway: state.receipt.payment_method,
						}),
					});
					simPayBtn.innerHTML = `${ICONS.check} Payment Captured & Verified`;
					simPayBtn.disabled = true;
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
					render();
				});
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

		function render() {
			const filtered = services.filter((s) => {
				const matchCat = !activeCat || Number(s.category_id) === activeCat;
				const matchSearch = !searchQuery || s.name.toLowerCase().includes(searchQuery.toLowerCase()) || (s.description || '').toLowerCase().includes(searchQuery.toLowerCase());
				return matchCat && matchSearch;
			});

			el.innerHTML = `
				<div>
					<div style="display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:22px;">
						<div class="cf-filter-tabs" style="margin-bottom:0;">
							<button type="button" class="cf-tab-btn ${activeCat === 0 ? 'is-active' : ''}" data-cat="0">All Services (${services.length})</button>
							${categories.map((c) => `
								<button type="button" class="cf-tab-btn ${activeCat === Number(c.id) ? 'is-active' : ''}" data-cat="${esc(c.id)}">
									<span class="cf-cat-dot" style="background:${esc(c.color || '#4f46e5')};"></span>
									${esc(c.name)}
								</button>
							`).join('')}
						</div>
						<input type="search" class="cf-input" id="cf-catalog-search" value="${esc(searchQuery)}" placeholder="Search services or treatments..." style="max-width:260px;" />
					</div>
					<div class="cf-catalog-grid">
						${filtered.map((s) => {
							const catObj = categories.find((c) => Number(c.id) === Number(s.category_id));
							return `
								<div class="cf-catalog-card">
									<div class="cf-catalog-color-bar" style="background:${esc(s.color || '#4f46e5')};"></div>
									<div>
										<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
											<span class="cf-meta-pill">${esc(catObj ? catObj.name : 'Service')}</span>
											<span class="cf-card-price">${money(s.price)}</span>
										</div>
										<h3 class="cf-card-title" style="font-size:17px;margin-bottom:6px;">${esc(s.name)}</h3>
										<p class="cf-card-desc">${esc(s.description)}</p>
										<div class="cf-card-meta">
											<span class="cf-meta-pill">${ICONS.clock} ${esc(s.duration)} mins</span>
											${s.deposit_type !== 'none' ? `<span class="cf-meta-pill is-deposit">Deposit Option</span>` : ''}
										</div>
									</div>
									<div style="padding-top:14px;border-top:1px solid var(--cf-border);display:flex;align-items:center;justify-content:space-between;gap:10px;">
										<div class="cf-avatar-stack" title="Assigned Specialists">
											${employees.slice(0, 3).map((e, i) => `
												<span class="cf-avatar" style="background:${esc(e.badge_color || AVATAR_COLORS[i])};">${esc(initials(e.first_name, e.last_name))}</span>
											`).join('')}
										</div>
										<button type="button" class="cf-btn cf-btn-primary" data-book-srv="${esc(s.id)}" style="padding:9px 16px;">Schedule ${ICONS.arrowRight}</button>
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
	}

	// =========================================================================
	// 3. AMELIA 2.0 EVENTS & WORKSHOPS CALENDAR WITH EDITORIAL DATE LEAFS
	// =========================================================================
	async function mountEventsCalendar(el) {
		const data = await apiFetch('/events');
		const events = data.events || [];
		let activeEventId = null;
		let ticketReceipt = null;

		function render() {
			el.innerHTML = `
				<div class="cf-catalog-grid">
					${events.map((ev) => {
						const max = Math.max(1, Number(ev.max_capacity));
						const booked = Number(ev.booked_count);
						const remaining = Math.max(0, max - booked);
						const pct = Math.min(100, Math.round((booked / max) * 100));
						const leaf = parseDateLead(ev.event_date);
						return `
							<div class="cf-catalog-card">
								<div class="cf-catalog-color-bar" style="background:${esc(ev.color || '#4f46e5')};"></div>
								<div>
									<div class="cf-event-header-row">
										<div class="cf-date-leaf">
											<span class="cf-date-leaf-month">${esc(leaf.month)}</span>
											<span class="cf-date-leaf-day">${esc(leaf.day)}</span>
										</div>
										<div style="flex:1;">
											<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
												<span class="cf-meta-pill">${ICONS.clock} ${esc(ev.start_time.slice(0, 5))} – ${esc(ev.end_time.slice(0, 5))}</span>
												<span class="cf-card-price">${money(ev.price)}</span>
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
								${activeEventId === Number(ev.id) ? `
									<div style="padding-top:14px;border-top:1px solid var(--cf-border);display:flex;flex-direction:column;gap:8px;">
										<input type="text" class="cf-input" id="cf-ev-name" placeholder="Attendee Full Name *" />
										<input type="email" class="cf-input" id="cf-ev-email" placeholder="Attendee Email Address *" />
										<button type="button" class="cf-btn cf-btn-primary" id="cf-confirm-ev-btn" data-id="${esc(ev.id)}">Confirm Seat Pass (${money(ev.price)}) ${ICONS.arrowRight}</button>
									</div>
								` : `
									<button type="button" class="cf-btn cf-btn-primary" data-open-ev="${esc(ev.id)}" ${remaining === 0 ? 'disabled' : ''}>
										${remaining === 0 ? 'Workshop Sold Out' : 'Reserve Workshop Seat'} ${ICONS.arrowRight}
									</button>
								`}
							</div>
						`;
					}).join('')}
				</div>
				${ticketReceipt ? `
					<div class="cf-service-card is-selected" style="margin-top:20px;">
						<div>
							<h4 class="cf-card-title">${ICONS.check} Event Pass Confirmed — Reference ${esc(ticketReceipt.ticket_code)}</h4>
							<p class="cf-card-desc" style="margin:0;">${esc(ticketReceipt.event_title)} on ${esc(formatReadableDate(ticketReceipt.event_date))}</p>
						</div>
					</div>
				` : ''}
			`;

			el.querySelectorAll('[data-open-ev]').forEach((b) => {
				b.addEventListener('click', () => {
					activeEventId = parseInt(b.dataset.openEv, 10);
					render();
				});
			});

			const confirmBtn = el.querySelector('#cf-confirm-ev-btn');
			if (confirmBtn) {
				confirmBtn.addEventListener('click', async () => {
					const name = (el.querySelector('#cf-ev-name') || {}).value || '';
					const email = (el.querySelector('#cf-ev-email') || {}).value || '';
					if (!name || !email) return;
					const res = await apiFetch('/events/book', {
						method: 'POST',
						body: JSON.stringify({ event_id: activeEventId, tickets: 1, name, email }),
					});
					ticketReceipt = res;
					activeEventId = null;
					render();
				});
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

		async function loadDefaultBookings(email, code) {
			error = '';
			try {
				const res = await apiFetch('/portal/customer', {
					method: 'POST',
					body: JSON.stringify({ email, booking_code: code }),
				});
				appointments = res.appointments || [];
			} catch (e) {
				error = e.message;
				appointments = [];
			}
			render();
		}

		function render() {
			el.innerHTML = `
				<div class="cf-amelia-shell cf-no-sidebar" style="min-height:auto;padding:32px;">
					<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;margin-bottom:20px;">
						<div>
							<h3 style="margin:0 0 4px 0;font-size:20px;font-weight:800;">Customer Self-Service Booking Portal</h3>
							<p style="margin:0;font-size:13.5px;color:var(--cf-text-secondary);">Look up your appointments by email or reference code to reschedule, cancel, or export to your calendar.</p>
						</div>
					</div>
					<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:22px;padding:16px;background:var(--cf-bg-subtle);border:1px solid var(--cf-border);border-radius:12px;">
						<input type="email" class="cf-input" id="cf-p-email" value="daniel.mercer@example.com" placeholder="daniel.mercer@example.com" style="flex:1;min-width:220px;" />
						<input type="text" class="cf-input" id="cf-p-code" placeholder="Booking Code (e.g. CF-100241)" style="max-width:220px;" />
						<button type="button" class="cf-btn cf-btn-primary" id="cf-p-lookup-btn">Look Up Bookings ${ICONS.arrowRight}</button>
					</div>
					${error ? `<div style="padding:12px;background:var(--cf-danger-soft);color:var(--cf-danger);border-radius:10px;font-size:13px;margin-bottom:14px;">${esc(error)}</div>` : ''}
					${message ? `<div style="padding:12px;background:var(--cf-success-soft);color:var(--cf-success);border-radius:10px;font-size:13px;font-weight:600;margin-bottom:14px;">${ICONS.check} ${esc(message)}</div>` : ''}
					<div class="cf-service-grid">
						${(appointments || []).map((a) => `
							<div class="cf-service-card" style="cursor:default;flex-wrap:wrap;">
								<div>
									<div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
										<span class="cf-meta-pill" style="font-family:'JetBrains Mono',monospace;">${esc(a.booking_code)}</span>
										<span class="cf-meta-pill ${a.status === 'confirmed' ? 'is-success' : ''}">${esc(a.status)}</span>
									</div>
									<h4 class="cf-card-title">${esc(a.service_name)}</h4>
									<p class="cf-card-desc" style="margin:0;">${ICONS.calendar} ${esc(formatReadableDate(a.booking_date))} at <strong>${esc(a.start_time.slice(0, 5))}</strong> • Specialist: <strong>${esc(a.employee_name)}</strong></p>
								</div>
								<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
									<input type="date" class="cf-input" id="cf-resched-date-${esc(a.id)}" value="${esc(a.booking_date)}" style="width:148px;padding:7px 10px;font-size:12px;" />
									<input type="time" class="cf-input" id="cf-resched-time-${esc(a.id)}" value="11:00" style="width:110px;padding:7px 10px;font-size:12px;" />
									<button type="button" class="cf-btn cf-btn-secondary" data-resched="${esc(a.manage_token)}" data-id="${esc(a.id)}" style="font-size:12px;padding:8px 13px;">Reschedule</button>
									${a.status !== 'cancelled' ? `<button type="button" class="cf-btn cf-btn-danger" data-cancel="${esc(a.manage_token)}" style="font-size:12px;padding:8px 13px;">Cancel Slot</button>` : ''}
								</div>
							</div>
						`).join('')}
					</div>
				</div>
			`;

			const lookupBtn = el.querySelector('#cf-p-lookup-btn');
			if (lookupBtn) {
				lookupBtn.addEventListener('click', () => {
					const email = (el.querySelector('#cf-p-email') || {}).value || '';
					const code = (el.querySelector('#cf-p-code') || {}).value || '';
					loadDefaultBookings(email, code);
				});
			}

			el.querySelectorAll('[data-cancel]').forEach((btn) => {
				btn.addEventListener('click', async () => {
					try {
						const res = await apiFetch('/portal/customer/action', {
							method: 'POST',
							body: JSON.stringify({ manage_token: btn.dataset.cancel, action: 'cancel' }),
						});
						message = res.message;
					} catch (e) {
						error = e.message;
					}
					render();
				});
			});

			el.querySelectorAll('[data-resched]').forEach((btn) => {
				btn.addEventListener('click', async () => {
					const id = btn.dataset.id;
					const newDate = (el.querySelector('#cf-resched-date-' + id) || {}).value;
					const newTime = (el.querySelector('#cf-resched-time-' + id) || {}).value;
					try {
						const res = await apiFetch('/portal/customer/action', {
							method: 'POST',
							body: JSON.stringify({
								manage_token: btn.dataset.resched,
								action: 'reschedule',
								new_date: newDate,
								new_time: newTime,
							}),
						});
						message = res.message;
					} catch (e) {
						error = e.message;
					}
					render();
				});
			});
		}

		loadDefaultBookings('daniel.mercer@example.com', '');
	}

	// =========================================================================
	// 5. STAFF FRONT-END AGENDA PORTAL
	// =========================================================================
	async function mountStaffPortal(el) {
		let data = await apiFetch('/portal/staff', { method: 'POST', body: JSON.stringify({}) });

		function render() {
			const emp = data.employee || {};
			const list = data.appointments || [];

			el.innerHTML = `
				<div class="cf-amelia-shell cf-no-sidebar" style="min-height:auto;padding:32px;">
					<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;flex-wrap:wrap;gap:12px;">
						<div style="display:flex;align-items:center;gap:12px;">
							<div class="cf-avatar" style="width:46px;height:46px;background:#4f46e5;">${esc(initials(emp.first_name, emp.last_name))}</div>
							<div>
								<h3 style="margin:0;font-size:19px;font-weight:800;">Specialist Front-End Portal — ${esc(emp.first_name)} ${esc(emp.last_name)}</h3>
								<p style="margin:2px 0 0 0;font-size:13px;color:var(--cf-text-secondary);">${esc(emp.title || '')} • Manage attendance without WP-Admin access</p>
							</div>
						</div>
					</div>
					<div class="cf-service-grid">
						${list.map((a) => `
							<div class="cf-service-card" style="cursor:default;">
								<div>
									<div style="display:flex;align-items:center;gap:8px;margin-bottom:5px;">
										<span class="cf-meta-pill">${ICONS.calendar} ${esc(formatReadableDate(a.booking_date))}</span>
										<span class="cf-meta-pill">${ICONS.clock} ${esc(a.start_time.slice(0, 5))}</span>
										<span class="cf-meta-pill ${a.status === 'completed' || a.status === 'confirmed' ? 'is-success' : ''}">${esc(a.status)}</span>
									</div>
									<h4 class="cf-card-title">${esc(a.service_name)}</h4>
									<p class="cf-card-desc" style="margin:0;">Client: <strong>${esc(a.customer_name)}</strong> (${esc(a.customer_email)})</p>
								</div>
								<div style="display:flex;gap:8px;align-items:center;">
									<button type="button" class="cf-btn cf-btn-secondary" data-staff-status="completed" data-id="${esc(a.id)}" style="font-size:12px;padding:8px 13px;">${ICONS.check} Mark Completed</button>
									<button type="button" class="cf-btn cf-btn-danger" data-staff-status="no_show" data-id="${esc(a.id)}" style="font-size:12px;padding:8px 13px;">Mark No-Show</button>
								</div>
							</div>
						`).join('')}
					</div>
				</div>
			`;

			el.querySelectorAll('[data-staff-status]').forEach((btn) => {
				btn.addEventListener('click', async () => {
					await apiFetch('/portal/staff/status', {
						method: 'POST',
						body: JSON.stringify({
							appointment_id: parseInt(btn.dataset.id, 10),
							status: btn.dataset.staffStatus,
						}),
					});
					data = await apiFetch('/portal/staff', { method: 'POST', body: JSON.stringify({}) });
					render();
				});
			});
		}

		render();
	}

	function initAllMounts() {
		document.querySelectorAll('.cf-wizard-mount').forEach(mountBookingWizard);
		document.querySelectorAll('.cf-catalog-mount').forEach(mountServiceCatalog);
		document.querySelectorAll('.cf-events-mount').forEach(mountEventsCalendar);
		document.querySelectorAll('.cf-portal-mount').forEach(mountCustomerPortal);
		document.querySelectorAll('.cf-staff-mount').forEach(mountStaffPortal);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAllMounts);
	} else {
		initAllMounts();
	}
})();
