/**
 * ChronoForge Booking — Interactive Front-End Engine (cf-public.js)
 * Powers:
 * 1. Split-Pane Step-by-Step Booking Wizard ([chronoforge_booking] & Elementor Widget)
 * 2. Filterable Service Catalog Grid ([chronoforge_catalog] & Elementor Widget)
 * 3. Events & Workshops Ticket Calendar ([chronoforge_events] & Elementor Widget)
 * 4. Customer Self-Service Reschedule/Cancel Portal ([chronoforge_customer_portal])
 * 5. Staff Daily Agenda & Attendance Portal ([chronoforge_staff_portal])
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

	function esc(str) {
		const div = document.createElement('div');
		div.textContent = str == null ? '' : String(str);
		return div.innerHTML;
	}

	function money(amount) {
		return cfg.currencySymbol + Number(amount || 0).toFixed(2);
	}

	function getTomorrowDate() {
		const d = new Date();
		d.setDate(d.getDate() + 1);
		if (d.getDay() === 0) {
			d.setDate(d.getDate() + 1);
		}
		return d.toISOString().split('T')[0];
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
	// 1. STEP-BY-STEP SPLIT-PANE BOOKING WIZARD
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
		const wizardTitle = el.dataset.cfTitle || 'Schedule Your Appointment';

		const services = catalog.services || [];
		const categories = catalog.categories || [];
		const employees = catalog.employees || [];
		const firstSrv = services.find((s) => Number(s.id) === preService) || services[0] || null;

		const state = {
			step: 1,
			activeCategory: preCategory || 0,
			serviceId: firstSrv ? Number(firstSrv.id) : 0,
			employeeId: preEmployee || 0,
			persons: 1,
			selectedExtras: {}, // { extraId: quantity }
			date: getTomorrowDate(),
			slots: [],
			loadingSlots: false,
			selectedSlot: null,
			couponInput: '',
			appliedCoupon: null,
			payMode: 'full', // 'full' or 'deposit'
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
				return { base: 0, extrasTotal: 0, extrasDuration: 0, subtotal: 0, discount: 0, total: 0, deposit: 0, dueNow: 0 };
			}
			const base = Number(srv.price) * state.persons;
			let extrasTotal = 0;
			let extrasDuration = 0;
			(srv.extras || []).forEach((ext) => {
				const qty = Number(state.selectedExtras[ext.id] || 0);
				if (qty > 0) {
					extrasTotal += Number(ext.price) * qty;
					extrasDuration += Number(ext.duration) * qty;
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
			return { base, extrasTotal, extrasDuration, subtotal, discount, total, deposit, dueNow };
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

		function render() {
			const srv = getCurrentService();
			const totals = calculateTotals();
			const empObj = employees.find((e) => Number(e.id) === Number(state.employeeId));
			const staffLabel = state.selectedSlot
				? state.selectedSlot.employee_name
				: (empObj ? `${empObj.first_name} ${empObj.last_name}` : 'Any Available Specialist');

			let stepContent = '';

			if (state.step === 1) {
				const filteredServices = services.filter(
					(s) => !state.activeCategory || Number(s.category_id) === Number(state.activeCategory)
				);

				stepContent = `
					<div class="cf-filter-tabs">
						<button type="button" class="cf-tab-btn ${state.activeCategory === 0 ? 'is-active' : ''}" data-cat="0">All Categories</button>
						${categories.map((c) => `
							<button type="button" class="cf-tab-btn ${Number(state.activeCategory) === Number(c.id) ? 'is-active' : ''}" data-cat="${esc(c.id)}">${esc(c.name)}</button>
						`).join('')}
					</div>
					<div class="cf-card-list">
						${filteredServices.map((s) => {
							const isSel = Number(s.id) === Number(state.serviceId);
							const depBadge = s.deposit_type !== 'none'
								? `<span class="cf-badge cf-badge-deposit">${s.deposit_type === 'percentage' ? Number(s.deposit_amount) + '% Deposit Option' : money(s.deposit_amount) + ' Deposit Option'}</span>`
								: '';
							return `
								<div class="cf-select-card ${isSel ? 'is-selected' : ''}" data-select-service="${esc(s.id)}">
									<div>
										<h4 class="cf-card-title">${esc(s.name)} ${depBadge}</h4>
										<p class="cf-card-desc">${esc(s.description)}</p>
										<div class="cf-card-meta">
											<span class="cf-badge">⏱ ${esc(s.duration)} mins</span>
											${Number(s.buffer_after) > 0 ? `<span class="cf-badge">+${esc(s.buffer_after)}m buffer</span>` : ''}
											${Number(s.max_capacity) > 1 ? `<span class="cf-badge">Up to ${esc(s.max_capacity)} guests</span>` : ''}
										</div>
									</div>
									<div class="cf-card-price">${money(s.price)}</div>
								</div>
							`;
						}).join('')}
					</div>
					<div class="cf-form-field" style="margin-top:20px;">
						<label class="cf-label">Preferred Specialist</label>
						<select class="cf-select" id="cf-emp-select">
							<option value="0" ${state.employeeId === 0 ? 'selected' : ''}>Any Available Specialist (Fastest Availability)</option>
							${employees.map((e) => `
								<option value="${esc(e.id)}" ${Number(state.employeeId) === Number(e.id) ? 'selected' : ''}>
									${esc(e.first_name)} ${esc(e.last_name)} — ${esc(e.title)}
								</option>
							`).join('')}
						</select>
					</div>
				`;
			} else if (state.step === 2) {
				const srvExtras = (srv && srv.extras) ? srv.extras : [];
				const maxCap = srv ? Math.max(1, Number(srv.max_capacity)) : 1;

				stepContent = `
					<h3 style="margin:0 0 6px 0;font-size:16px;">Customize Your Session & Extras</h3>
					<p style="margin:0 0 18px 0;font-size:13px;color:var(--cf-text-secondary);">Optional add-ons dynamically extend your appointment time slot.</p>
					${maxCap > 1 ? `
						<div class="cf-form-field" style="margin-bottom:18px;">
							<label class="cf-label">Number of Guests / Attendees (Max ${maxCap})</label>
							<input type="number" class="cf-input" id="cf-persons-input" min="1" max="${maxCap}" value="${esc(state.persons)}" style="max-width:140px;" />
						</div>
					` : ''}
					<div class="cf-card-list">
						${srvExtras.length === 0 ? `<p style="font-size:13px;color:var(--cf-text-muted);">No extra add-ons required for this service. Click Continue to pick your date & time.</p>` : ''}
						${srvExtras.map((ext) => {
							const qty = Number(state.selectedExtras[ext.id] || 0);
							return `
								<div class="cf-select-card ${qty > 0 ? 'is-selected' : ''}" data-toggle-extra="${esc(ext.id)}">
									<div>
										<h4 class="cf-card-title">${esc(ext.name)}</h4>
										<p class="cf-card-desc">${esc(ext.description)}</p>
										<div class="cf-card-meta">
											${Number(ext.duration) > 0 ? `<span class="cf-badge">+${esc(ext.duration)} mins</span>` : ''}
											<span class="cf-badge">${qty > 0 ? 'Added ✓' : 'Click to Add'}</span>
										</div>
									</div>
									<div class="cf-card-price">+${money(ext.price)}</div>
								</div>
							`;
						}).join('')}
					</div>
				`;
			} else if (state.step === 3) {
				const morning = state.slots.filter((s) => s.period === 'morning');
				const afternoon = state.slots.filter((s) => s.period === 'afternoon');
				const evening = state.slots.filter((s) => s.period === 'evening');

				const renderPeriod = (label, list) => list.length === 0 ? '' : `
					<div class="cf-slot-period-group">
						<h5 class="cf-slot-period-label">${esc(label)}</h5>
						<div class="cf-slots-matrix">
							${list.map((slot) => {
								const isSel = state.selectedSlot && state.selectedSlot.time === slot.time;
								return `
									<button type="button" class="cf-slot-btn ${isSel ? 'is-selected' : ''}" data-slot-time="${esc(slot.time)}">
										${esc(slot.label)}
										<span class="cf-slot-staff-sub">${esc(slot.employee_name)}</span>
									</button>
								`;
							}).join('')}
						</div>
					</div>
				`;

				stepContent = `
					<div class="cf-date-slot-grid">
						<div class="cf-date-box">
							<label class="cf-label" style="display:block;margin-bottom:8px;">Select Date</label>
							<input type="date" class="cf-input" id="cf-date-picker" value="${esc(state.date)}" min="${esc(new Date().toISOString().split('T')[0])}" />
							<div class="cf-timezone-note">
								🌐 Timezone: <strong>${esc(detectedTz)}</strong>
							</div>
							${srv && Number(srv.allow_recurring) === 1 ? `
								<div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--cf-border);">
									<label style="font-size:12px;font-weight:600;display:flex;align-items:center;gap:6px;cursor:pointer;">
										<input type="checkbox" id="cf-recurring-toggle" ${state.recurringEnabled ? 'checked' : ''} />
										Repeat Recurring Appointment
									</label>
									${state.recurringEnabled ? `
										<div style="display:flex;gap:6px;margin-top:8px;">
											<select class="cf-select" id="cf-rec-freq" style="font-size:12px;padding:6px;">
												<option value="weekly" ${state.recurringFreq === 'weekly' ? 'selected' : ''}>Weekly</option>
												<option value="biweekly" ${state.recurringFreq === 'biweekly' ? 'selected' : ''}>Bi-Weekly</option>
												<option value="monthly" ${state.recurringFreq === 'monthly' ? 'selected' : ''}>Monthly</option>
											</select>
											<select class="cf-select" id="cf-rec-count" style="font-size:12px;padding:6px;">
												<option value="2" ${state.recurringCount === 2 ? 'selected' : ''}>2 Sessions</option>
												<option value="3" ${state.recurringCount === 3 ? 'selected' : ''}>3 Sessions</option>
												<option value="4" ${state.recurringCount === 4 ? 'selected' : ''}>4 Sessions</option>
											</select>
										</div>
									` : ''}
								</div>
							` : ''}
						</div>
						<div>
							${state.loadingSlots ? `<p style="font-size:13px;color:var(--cf-text-secondary);">Calculating real-time specialist availability...</p>` : ''}
							${!state.loadingSlots && state.slots.length === 0 ? `
								<div class="cf-select-card" style="flex-direction:column;cursor:default;">
									<h4 class="cf-card-title">All Slots Booked on ${esc(state.date)}</h4>
									<p class="cf-card-desc">Join our Priority Smart Waitlist and we will automatically notify you the instant a slot opens up.</p>
									${state.waitlistJoined ? `<span class="cf-badge cf-badge-success">✓ Added to Priority Waitlist!</span>` : `
										<div style="display:flex;gap:8px;width:100%;flex-wrap:wrap;">
											<input type="text" class="cf-input" id="cf-wl-name" placeholder="Your Name" style="flex:1;" />
											<input type="email" class="cf-input" id="cf-wl-email" placeholder="Your Email" style="flex:1;" />
											<button type="button" class="cf-btn cf-btn-primary" id="cf-join-waitlist-btn">Join Waitlist</button>
										</div>
									`}
								</div>
							` : ''}
							${!state.loadingSlots && state.slots.length > 0 ? `
								${renderPeriod('Morning', morning)}
								${renderPeriod('Afternoon', afternoon)}
								${renderPeriod('Evening', evening)}
							` : ''}
						</div>
					</div>
				`;
			} else if (state.step === 4) {
				const hasDepositOption = totals.deposit < totals.total;
				const customFields = (srv && Array.isArray(srv.custom_fields)) ? srv.custom_fields : [];

				stepContent = `
					<h3 style="margin:0 0 14px 0;font-size:16px;">Your Details & Payment Method</h3>
					${state.errorMsg ? `<div style="padding:10px 14px;background:var(--cf-danger-soft);color:var(--cf-danger);border-radius:8px;font-size:13px;margin-bottom:14px;">${esc(state.errorMsg)}</div>` : ''}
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
							<label class="cf-label">Mobile / WhatsApp Phone</label>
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
									<input type="text" class="cf-input cf-custom-field-input" data-cf-id="${esc(cf.id)}" value="${esc(state.customFields[cf.id] || '')}" placeholder="Enter details..." />
								`}
							</div>
						`).join('')}
					</div>

					<div style="display:flex;gap:8px;align-items:flex-end;margin:10px 0 18px 0;">
						<div style="flex:1;">
							<label class="cf-label" style="display:block;margin-bottom:4px;">Promo / Coupon Code (Try WELCOME20)</label>
							<input type="text" class="cf-input" id="cf-coupon-input" value="${esc(state.couponInput)}" placeholder="WELCOME20" />
						</div>
						<button type="button" class="cf-btn cf-btn-secondary" id="cf-apply-coupon-btn">Apply Code</button>
					</div>

					${hasDepositOption ? `
						<div style="margin-bottom:18px;">
							<label class="cf-label" style="display:block;margin-bottom:6px;">Payment Schedule Option</label>
							<div class="cf-gateway-grid">
								<div class="cf-gateway-card ${state.payMode === 'deposit' ? 'is-selected' : ''}" data-pay-mode="deposit">
									<span class="cf-gateway-name">Pay Deposit Now (${money(totals.deposit)})</span>
									<span class="cf-gateway-sub">Remaining ${money(totals.total - totals.deposit)} due at appointment</span>
								</div>
								<div class="cf-gateway-card ${state.payMode === 'full' ? 'is-selected' : ''}" data-pay-mode="full">
									<span class="cf-gateway-name">Pay Full Amount (${money(totals.total)})</span>
									<span class="cf-gateway-sub">Complete settlement upfront</span>
								</div>
							</div>
						</div>
					` : ''}

					<div>
						<label class="cf-label" style="display:block;margin-bottom:6px;">Select Payment Gateway</label>
						<div class="cf-gateway-grid">
							<div class="cf-gateway-card ${state.paymentMethod === 'stripe' ? 'is-selected' : ''}" data-gateway="stripe">
								<span class="cf-gateway-name">💳 Credit / Debit Card (Stripe)</span>
								<span class="cf-gateway-sub">Instant encrypted checkout via Stripe</span>
							</div>
							<div class="cf-gateway-card ${state.paymentMethod === 'paypal' ? 'is-selected' : ''}" data-gateway="paypal">
								<span class="cf-gateway-name">🅿️ PayPal Express</span>
								<span class="cf-gateway-sub">Pay securely with your PayPal account</span>
							</div>
							<div class="cf-gateway-card ${state.paymentMethod === 'onsite' ? 'is-selected' : ''}" data-gateway="onsite">
								<span class="cf-gateway-name">🏢 Pay at Venue / Cash</span>
								<span class="cf-gateway-sub">Reserve slot now & settle in person</span>
							</div>
						</div>
					</div>
				`;
			} else if (state.step === 5 && state.receipt) {
				const r = state.receipt;
				const ps = r.payment_session || {};
				stepContent = `
					<div class="cf-receipt-card">
						<span class="cf-badge cf-badge-success" style="font-size:13px;padding:5px 14px;">✓ Appointment Confirmed</span>
						<h3 style="margin:12px 0 4px 0;font-size:20px;">${esc(r.service_name)}</h3>
						<p style="margin:0;color:var(--cf-text-secondary);font-size:14px;">
							${esc(r.booking_date)} at ${esc(r.start_time)} with <strong>${esc(r.employee_name)}</strong>
						</p>
						<div class="cf-receipt-code">${esc(r.booking_code)}</div>
						<p style="font-size:12px;color:var(--cf-text-muted);margin:0 0 18px 0;">
							Save your Booking Reference Code to reschedule or manage your booking anytime in the Customer Portal.
						</p>

						${ps.mode === 'live_redirect' && ps.checkout_url ? `
							<div style="margin-bottom:18px;">
								<a href="${esc(ps.checkout_url)}" class="cf-btn cf-btn-primary">Complete ${esc(r.payment_method.toUpperCase())} Payment (${money(r.pricing.due_now)}) →</a>
							</div>
						` : ''}

						${ps.mode === 'sandbox_simulation' ? `
							<div style="margin:0 auto 18px auto;max-width:460px;padding:12px;background:var(--cf-accent-soft);border:1px solid rgba(37,99,235,0.25);border-radius:8px;">
								<p style="margin:0 0 8px 0;font-size:12px;color:var(--cf-accent-brand);">
									<strong>${esc(r.payment_method.toUpperCase())} Sandbox Checkout Ready:</strong> Click below to simulate instant payment capture (${money(r.pricing.due_now)}).
								</p>
								<button type="button" class="cf-btn cf-btn-primary" id="cf-sim-pay-btn">Complete Instant Sandbox Payment (${money(r.pricing.due_now)})</button>
							</div>
						` : ''}

						<div style="display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-top:14px;">
							${r.calendar_links && r.calendar_links.google ? `<a href="${esc(r.calendar_links.google)}" target="_blank" rel="noopener" class="cf-btn cf-btn-secondary">📅 Add to Google Calendar</a>` : ''}
							${r.calendar_links && r.calendar_links.outlook ? `<a href="${esc(r.calendar_links.outlook)}" target="_blank" rel="noopener" class="cf-btn cf-btn-secondary">📆 Add to Outlook</a>` : ''}
							<button type="button" class="cf-btn cf-btn-secondary" id="cf-download-ics-btn">⬇ Download .ICS File</button>
							<button type="button" class="cf-btn cf-btn-secondary" id="cf-book-another-btn">+ Book Another</button>
						</div>
					</div>
				`;
			}

			el.innerHTML = `
				<div class="cf-wizard-shell ${showSidebar ? '' : 'cf-no-sidebar'}">
					<div class="cf-wizard-main">
						<div class="cf-step-header">
							<h2 class="cf-step-header-title">${esc(wizardTitle)}</h2>
							<div class="cf-steps-nav">
								<span class="cf-step-pill ${state.step === 1 ? 'is-active' : (state.step > 1 ? 'is-done' : '')}"><span class="cf-step-num">1</span> Service</span>
								<span class="cf-step-pill ${state.step === 2 ? 'is-active' : (state.step > 2 ? 'is-done' : '')}"><span class="cf-step-num">2</span> Extras</span>
								<span class="cf-step-pill ${state.step === 3 ? 'is-active' : (state.step > 3 ? 'is-done' : '')}"><span class="cf-step-num">3</span> Date & Time</span>
								<span class="cf-step-pill ${state.step === 4 ? 'is-active' : (state.step > 4 ? 'is-done' : '')}"><span class="cf-step-num">4</span> Checkout</span>
							</div>
						</div>
						<div class="cf-wizard-content">
							${stepContent}
						</div>
						${state.step < 5 ? `
							<div class="cf-wizard-footer">
								<div>
									${state.step > 1 ? `<button type="button" class="cf-btn cf-btn-secondary" id="cf-prev-btn">← Back</button>` : ''}
								</div>
								<div>
									${state.step < 4 ? `<button type="button" class="cf-btn cf-btn-primary" id="cf-next-btn">Continue →</button>` : ''}
									${state.step === 4 ? `<button type="button" class="cf-btn cf-btn-primary" id="cf-submit-booking-btn" ${state.submitting ? 'disabled' : ''}>${state.submitting ? 'Confirming...' : `Confirm Booking (${money(totals.dueNow)}) →`}</button>` : ''}
								</div>
							</div>
						` : ''}
					</div>
					${showSidebar ? `
						<aside class="cf-wizard-sidebar">
							<div>
								<h4 class="cf-summary-heading">Live Booking Summary</h4>
								<div class="cf-summary-list">
									<div class="cf-summary-row"><span>Service</span><strong>${esc(srv ? srv.name : '—')}</strong></div>
									<div class="cf-summary-row"><span>Specialist</span><strong>${esc(staffLabel)}</strong></div>
									<div class="cf-summary-row"><span>Duration</span><strong>${esc((srv ? Number(srv.duration) : 0) + totals.extrasDuration)} mins</strong></div>
									<div class="cf-summary-row"><span>Attendees</span><strong>${esc(state.persons)}</strong></div>
									${state.selectedSlot ? `<div class="cf-summary-row"><span>Date & Time</span><strong>${esc(state.date)}<br/>${esc(state.selectedSlot.label)}</strong></div>` : ''}
									${totals.extrasTotal > 0 ? `<div class="cf-summary-row"><span>Add-On Extras</span><strong>+${money(totals.extrasTotal)}</strong></div>` : ''}
									${totals.discount > 0 ? `<div class="cf-summary-row" style="color:var(--cf-success);"><span>Coupon (${esc(state.appliedCoupon.code)})</span><strong>-${money(totals.discount)}</strong></div>` : ''}
								</div>
								<div class="cf-summary-divider"></div>
								<div class="cf-summary-total">
									<span>Total</span>
									<span>${money(totals.total)}</span>
								</div>
								${totals.dueNow < totals.total ? `
									<div class="cf-summary-deposit-box">
										<span>Deposit Due Now</span>
										<span>${money(totals.dueNow)}</span>
									</div>
								` : ''}
							</div>
							<div style="font-size:11px;color:var(--cf-text-muted);margin-top:20px;">
								🔒 Instant confirmation • RFC 5545 Calendar Sync • Self-Service Rescheduling<br/>
								Crafted by <a href="https://laraibshahzad.com" target="_blank" rel="noopener" style="color:var(--cf-accent-brand);text-decoration:none;font-weight:600;">Laraib Shahzad (laraibshahzad.com)</a>
							</div>
						</aside>
					` : ''}
				</div>
			`;

			bindWizardEvents();
		}

		function bindWizardEvents() {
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
					render();
				});
			});

			const empSel = el.querySelector('#cf-emp-select');
			if (empSel) {
				empSel.addEventListener('change', () => {
					state.employeeId = parseInt(empSel.value, 10);
					render();
				});
			}

			const personsInput = el.querySelector('#cf-persons-input');
			if (personsInput) {
				personsInput.addEventListener('change', () => {
					state.persons = Math.max(1, parseInt(personsInput.value || '1', 10));
					render();
				});
			}

			el.querySelectorAll('[data-toggle-extra]').forEach((card) => {
				card.addEventListener('click', () => {
					const id = card.dataset.toggleExtra;
					state.selectedExtras[id] = state.selectedExtras[id] ? 0 : 1;
					render();
				});
			});

			const datePicker = el.querySelector('#cf-date-picker');
			if (datePicker) {
				datePicker.addEventListener('change', () => {
					state.date = datePicker.value;
					fetchSlotsForDate();
				});
			}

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

			el.querySelectorAll('[data-slot-time]').forEach((btn) => {
				btn.addEventListener('click', () => {
					const t = btn.dataset.slotTime;
					state.selectedSlot = state.slots.find((s) => s.time === t) || null;
					render();
				});
			});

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

			// Step 4 bindings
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

			const applyCouponBtn = el.querySelector('#cf-apply-coupon-btn');
			if (applyCouponBtn) {
				applyCouponBtn.addEventListener('click', async () => {
					const totals = calculateTotals();
					try {
						const res = await apiFetch('/coupons/validate', {
							method: 'POST',
							body: JSON.stringify({ code: state.couponInput, subtotal: totals.subtotal }),
						});
						state.appliedCoupon = res;
						state.errorMsg = res.valid ? '' : res.message;
					} catch (e) {
						state.errorMsg = e.message;
					}
					render();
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

			const prevBtn = el.querySelector('#cf-prev-btn');
			if (prevBtn) {
				prevBtn.addEventListener('click', () => {
					state.step = Math.max(1, state.step - 1);
					render();
				});
			}

			const nextBtn = el.querySelector('#cf-next-btn');
			if (nextBtn) {
				nextBtn.addEventListener('click', () => {
					if (state.step === 3 && !state.selectedSlot) {
						return;
					}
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
						state.errorMsg = 'Please enter your First Name and Email Address.';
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
					simPayBtn.textContent = 'Processing Payment...';
					await apiFetch('/payments/simulate-complete', {
						method: 'POST',
						body: JSON.stringify({
							booking_code: state.receipt.booking_code,
							gateway: state.receipt.payment_method,
						}),
					});
					simPayBtn.textContent = '✓ Payment Captured & Verified!';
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
	// 2. FILTERABLE SERVICE CATALOG GRID
	// =========================================================================
	async function mountServiceCatalog(el) {
		const catalog = await apiFetch('/catalog');
		const services = catalog.services || [];
		const categories = catalog.categories || [];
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
					<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
						<div class="cf-filter-tabs" style="margin-bottom:0;">
							<button type="button" class="cf-tab-btn ${activeCat === 0 ? 'is-active' : ''}" data-cat="0">All Services</button>
							${categories.map((c) => `
								<button type="button" class="cf-tab-btn ${activeCat === Number(c.id) ? 'is-active' : ''}" data-cat="${esc(c.id)}">${esc(c.name)}</button>
							`).join('')}
						</div>
						<input type="search" class="cf-input" id="cf-catalog-search" value="${esc(searchQuery)}" placeholder="Search services..." style="max-width:240px;" />
					</div>
					<div class="cf-catalog-grid">
						${filtered.map((s) => `
							<div class="cf-catalog-card">
								<div>
									<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px;">
										<h3 class="cf-card-title" style="font-size:16px;">${esc(s.name)}</h3>
										<span class="cf-card-price">${money(s.price)}</span>
									</div>
									<p class="cf-card-desc" style="margin:8px 0 14px 0;">${esc(s.description)}</p>
									<div class="cf-card-meta">
										<span class="cf-badge">⏱ ${esc(s.duration)} mins</span>
										${s.deposit_type !== 'none' ? `<span class="cf-badge cf-badge-deposit">Deposit Available</span>` : ''}
									</div>
								</div>
								<button type="button" class="cf-btn cf-btn-primary" data-book-srv="${esc(s.id)}" style="width:100%;">Book This Service →</button>
							</div>
						`).join('')}
					</div>
					<div id="cf-catalog-drawer" style="margin-top:24px;"></div>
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
					drawer.dataset.cfTitle = 'Complete Your Booking';
					mountBookingWizard(drawer);
					drawer.scrollIntoView({ behavior: 'smooth' });
				});
			});
		}

		render();
	}

	// =========================================================================
	// 3. EVENTS & WORKSHOPS CALENDAR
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
						return `
							<div class="cf-catalog-card">
								<div>
									<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
										<span class="cf-badge">📅 ${esc(ev.event_date)} • ${esc(ev.start_time.slice(0, 5))}</span>
										<span class="cf-card-price">${money(ev.price)}</span>
									</div>
									<h3 class="cf-card-title" style="font-size:17px;">${esc(ev.title)}</h3>
									<p class="cf-card-desc" style="margin:6px 0 12px 0;">${esc(ev.description)}</p>
									<div class="cf-progress-track"><div class="cf-progress-fill" style="width:${pct}%;"></div></div>
									<div class="cf-card-meta">
										<span>${remaining} of ${max} seats remaining</span>
										${ev.location_name ? `<span>• 📍 ${esc(ev.location_name)}</span>` : ''}
									</div>
								</div>
								${activeEventId === Number(ev.id) ? `
									<div style="padding-top:12px;border-top:1px solid var(--cf-border);display:flex;flex-direction:column;gap:8px;">
										<input type="text" class="cf-input" id="cf-ev-name" placeholder="Your Full Name *" />
										<input type="email" class="cf-input" id="cf-ev-email" placeholder="Your Email *" />
										<button type="button" class="cf-btn cf-btn-primary" id="cf-confirm-ev-btn" data-id="${esc(ev.id)}">Confirm Ticket (${money(ev.price)})</button>
									</div>
								` : `
									<button type="button" class="cf-btn cf-btn-primary" data-open-ev="${esc(ev.id)}" ${remaining === 0 ? 'disabled' : ''}>
										${remaining === 0 ? 'Sold Out' : 'Reserve Seat →'}
									</button>
								`}
							</div>
						`;
					}).join('')}
				</div>
				${ticketReceipt ? `
					<div class="cf-select-card is-selected" style="margin-top:18px;">
						<div>
							<h4 class="cf-card-title">✓ Event Ticket Reserved (${esc(ticketReceipt.ticket_code)})</h4>
							<p class="cf-card-desc">${esc(ticketReceipt.event_title)} on ${esc(ticketReceipt.event_date)}</p>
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
		let appointments = [];
		let error = '';
		let message = '';

		function render() {
			el.innerHTML = `
				<div class="cf-wizard-shell cf-no-sidebar" style="padding:28px;">
					<h3 style="margin:0 0 6px 0;font-size:19px;">Customer Self-Service Booking Portal</h3>
					<p style="margin:0 0 18px 0;font-size:13px;color:var(--cf-text-secondary);">Enter your email address and optional Booking Code (e.g., CF-100241) to reschedule, cancel, or export to your calendar.</p>
					<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;">
						<input type="email" class="cf-input" id="cf-p-email" placeholder="daniel.mercer@example.com" style="flex:1;min-width:200px;" />
						<input type="text" class="cf-input" id="cf-p-code" placeholder="Booking Code (Optional)" style="max-width:200px;" />
						<button type="button" class="cf-btn cf-btn-primary" id="cf-p-lookup-btn">Find My Bookings</button>
					</div>
					${error ? `<div style="padding:10px;background:var(--cf-danger-soft);color:var(--cf-danger);border-radius:8px;font-size:13px;margin-bottom:14px;">${esc(error)}</div>` : ''}
					${message ? `<div style="padding:10px;background:var(--cf-success-soft);color:var(--cf-success);border-radius:8px;font-size:13px;margin-bottom:14px;">${esc(message)}</div>` : ''}
					<div class="cf-card-list">
						${appointments.map((a) => `
							<div class="cf-select-card" style="cursor:default;flex-wrap:wrap;">
								<div>
									<h4 class="cf-card-title">${esc(a.service_name)} <span class="cf-badge">${esc(a.booking_code)}</span> <span class="cf-badge">${esc(a.status)}</span></h4>
									<p class="cf-card-desc">📅 ${esc(a.booking_date)} at ${esc(a.start_time.slice(0, 5))} with ${esc(a.employee_name)}</p>
								</div>
								<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
									<input type="date" class="cf-input" id="cf-resched-date-${esc(a.id)}" value="${esc(a.booking_date)}" style="width:145px;padding:6px 8px;font-size:12px;" />
									<input type="time" class="cf-input" id="cf-resched-time-${esc(a.id)}" value="11:00" style="width:110px;padding:6px 8px;font-size:12px;" />
									<button type="button" class="cf-btn cf-btn-secondary" data-resched="${esc(a.manage_token)}" data-id="${esc(a.id)}" style="font-size:12px;padding:7px 12px;">Reschedule</button>
									${a.status !== 'cancelled' ? `<button type="button" class="cf-btn cf-btn-danger" data-cancel="${esc(a.manage_token)}" style="font-size:12px;padding:7px 12px;">Cancel</button>` : ''}
								</div>
							</div>
						`).join('')}
					</div>
				</div>
			`;

			const lookupBtn = el.querySelector('#cf-p-lookup-btn');
			if (lookupBtn) {
				lookupBtn.addEventListener('click', async () => {
					const email = (el.querySelector('#cf-p-email') || {}).value || '';
					const code = (el.querySelector('#cf-p-code') || {}).value || '';
					error = '';
					message = '';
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

		render();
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
				<div class="cf-wizard-shell cf-no-sidebar" style="padding:28px;">
					<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;flex-wrap:wrap;gap:10px;">
						<div>
							<h3 style="margin:0;font-size:18px;">Staff Schedule Portal — ${esc(emp.first_name)} ${esc(emp.last_name)}</h3>
							<p style="margin:2px 0 0 0;font-size:13px;color:var(--cf-text-secondary);">${esc(emp.title || '')}</p>
						</div>
					</div>
					<div class="cf-card-list">
						${list.map((a) => `
							<div class="cf-select-card" style="cursor:default;">
								<div>
									<h4 class="cf-card-title">${esc(a.booking_date)} • ${esc(a.start_time.slice(0, 5))} — ${esc(a.service_name)}</h4>
									<p class="cf-card-desc">Client: <strong>${esc(a.customer_name)}</strong> (${esc(a.customer_email)}) • Status: <strong>${esc(a.status)}</strong></p>
								</div>
								<div style="display:flex;gap:6px;">
									<button type="button" class="cf-btn cf-btn-secondary" data-staff-status="completed" data-id="${esc(a.id)}" style="font-size:12px;padding:6px 10px;">Mark Completed</button>
									<button type="button" class="cf-btn cf-btn-danger" data-staff-status="no_show" data-id="${esc(a.id)}" style="font-size:12px;padding:6px 10px;">No-Show</button>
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
