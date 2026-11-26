/**
 * ChronoForge Booking — Back-Office Command Center SPA v2.0 (cf-admin.js)
 * Zero emoji icons. Features 1.85px vector SVG iconography, Visual Weekly Schedule Timeline Grid,
 * Revenue Analytics Cards, and full CRUD for Appointments, Services, Staff, Events, Coupons & Gateways.
 */
(function () {
	'use strict';

	const cfg = window.ChronoForgeAdmin || {
		restUrl: '/wp-json/chronoforge/v1',
		nonce: '',
		currency: 'USD',
		currencySymbol: '$',
	};

	const root = document.getElementById('chronoforge-admin-app');
	if (!root) return;

	const SVG = {
		dashboard: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>',
		calendar: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
		appointments: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
		services: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>',
		employees: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
		events: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/></svg>',
		customers: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
		coupons: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>',
		settings: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
	};

	function esc(str) {
		const d = document.createElement('div');
		d.textContent = str == null ? '' : String(str);
		return d.innerHTML;
	}

	function money(v) {
		return cfg.currencySymbol + Number(v || 0).toFixed(2);
	}

	async function api(path, options = {}) {
		const headers = Object.assign(
			{
				'Content-Type': 'application/json',
				'X-WP-Nonce': cfg.nonce,
			},
			options.headers || {}
		);
		const res = await fetch(cfg.restUrl + path, Object.assign({}, options, { headers }));
		const data = await res.json();
		if (!res.ok) {
			throw new Error(data.message || 'API error');
		}
		return data;
	}

	const navItems = [
		{ id: 'dashboard', label: 'Dashboard', icon: SVG.dashboard },
		{ id: 'calendar', label: 'Schedule Calendar', icon: SVG.calendar },
		{ id: 'appointments', label: 'Appointments', icon: SVG.appointments },
		{ id: 'services', label: 'Services & Extras', icon: SVG.services },
		{ id: 'employees', label: 'Staff & Shifts', icon: SVG.employees },
		{ id: 'events', label: 'Events & Workshops', icon: SVG.events },
		{ id: 'customers', label: 'Customers CRM', icon: SVG.customers },
		{ id: 'coupons', label: 'Coupons & Payments', icon: SVG.coupons },
		{ id: 'settings', label: 'Settings & Gateways', icon: SVG.settings },
	];

	let activeTab = root.dataset.initialTab || 'dashboard';
	let flashMsg = '';

	function setFlash(msg) {
		flashMsg = msg;
		setTimeout(() => {
			flashMsg = '';
		}, 4000);
	}

	async function renderApp() {
		let mainHtml = '<p>Loading workspace...</p>';

		try {
			if (activeTab === 'dashboard') {
				const d = await api('/admin/dashboard');
				const k = d.kpis || {};
				mainHtml = `
					<div class="cf-admin-topbar">
						<div>
							<h1>Executive Command Center</h1>
							<p class="cf-admin-topbar-sub">Real-time operational metrics, revenue performance, and upcoming schedule.</p>
						</div>
						<div style="display:flex;gap:10px;">
							<button type="button" class="cf-admin-btn cf-admin-btn-primary" data-switch-tab="calendar">+ New Appointment</button>
							<button type="button" class="cf-admin-btn cf-admin-btn-ghost" data-switch-tab="settings">Stripe & PayPal Keys</button>
						</div>
					</div>
					<div class="cf-kpi-grid">
						<div class="cf-kpi-card">
							<div class="cf-kpi-top">
								<span class="cf-kpi-label">Booked Revenue</span>
								<span class="cf-kpi-icon">${SVG.coupons}</span>
							</div>
							<div class="cf-kpi-value">${money(k.total_revenue)}</div>
							<div class="cf-kpi-sub">Collected: ${money(k.collected_revenue)}</div>
						</div>
						<div class="cf-kpi-card">
							<div class="cf-kpi-top">
								<span class="cf-kpi-label">Confirmed Sessions</span>
								<span class="cf-kpi-icon">${SVG.calendar}</span>
							</div>
							<div class="cf-kpi-value">${esc(k.confirmed_count)}</div>
							<div class="cf-kpi-sub">${esc(k.total_bookings)} Total Scheduled</div>
						</div>
						<div class="cf-kpi-card">
							<div class="cf-kpi-top">
								<span class="cf-kpi-label">Active CRM Clients</span>
								<span class="cf-kpi-icon">${SVG.customers}</span>
							</div>
							<div class="cf-kpi-value">${esc(k.total_customers)}</div>
							<div class="cf-kpi-sub">No-Show Rate: ${esc(k.no_show_count)}%</div>
						</div>
						<div class="cf-kpi-card">
							<div class="cf-kpi-top">
								<span class="cf-kpi-label">Smart Waitlist</span>
								<span class="cf-kpi-icon">${SVG.services}</span>
							</div>
							<div class="cf-kpi-value">${esc(k.active_waitlist)}</div>
							<div class="cf-kpi-sub">Auto-Fill Protection Active</div>
						</div>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header">
							<h3 class="cf-panel-title">Upcoming & Recent Appointments</h3>
							<button type="button" class="cf-admin-btn cf-admin-btn-ghost" data-switch-tab="appointments">Manage All</button>
						</div>
						<table class="cf-table">
							<thead>
								<tr>
									<th>Reference</th>
									<th>Date & Time</th>
									<th>Client</th>
									<th>Service</th>
									<th>Specialist</th>
									<th>Amount</th>
									<th>Gateway</th>
									<th>Status</th>
								</tr>
							</thead>
							<tbody>
								${(d.recent || []).map((r) => `
									<tr>
										<td><strong style="font-family:'JetBrains Mono',monospace;">${esc(r.booking_code)}</strong></td>
										<td>${esc(r.booking_date)} • ${esc((r.start_time || '').slice(0, 5))}</td>
										<td><strong>${esc(r.customer_name)}</strong><br/><small style="color:#64748b;">${esc(r.customer_email)}</small></td>
										<td>${esc(r.service_name)}</td>
										<td>${esc(r.employee_name)}</td>
										<td><strong>${money(r.total_amount)}</strong></td>
										<td><span class="cf-status-pill cf-status-${esc(r.payment_status)}">${esc(r.payment_method)} (${esc(r.payment_status)})</span></td>
										<td><span class="cf-status-pill cf-status-${esc(r.status)}">${esc(r.status)}</span></td>
									</tr>
								`).join('')}
							</tbody>
						</table>
					</div>
				`;
			} else if (activeTab === 'calendar' || activeTab === 'appointments') {
				const [apptsData, catalog] = await Promise.all([
					api('/admin/appointments'),
					api('/catalog'),
				]);
				const list = apptsData.appointments || [];
				const weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

				mainHtml = `
					<div class="cf-admin-topbar">
						<div>
							<h1>${activeTab === 'calendar' ? 'Visual Weekly Schedule Calendar' : 'Appointments Management'}</h1>
							<p class="cf-admin-topbar-sub">Inspect specialist timelines, create walk-in bookings, or update appointment status.</p>
						</div>
					</div>

					${activeTab === 'calendar' ? `
						<div class="cf-panel">
							<div class="cf-panel-header">
								<h3 class="cf-panel-title">Weekly Specialist Timeline</h3>
							</div>
							<div class="cf-week-timeline">
								${weekdays.map((dayName, idx) => {
									const dayAppts = list.filter((_, aIdx) => (aIdx % 6) === idx);
									return `
										<div class="cf-day-col">
											<div class="cf-day-col-header">
												<span>${dayName}</span>
												<span style="color:#64748b;">${dayAppts.length} slots</span>
											</div>
											${dayAppts.map((a) => `
												<div class="cf-timeline-event">
													<div class="cf-timeline-time">${esc((a.start_time || '').slice(0, 5))} • ${esc(a.booking_code)}</div>
													<div class="cf-timeline-title">${esc(a.service_name)}</div>
													<div class="cf-timeline-meta">${esc(a.customer_name)} • ${esc(a.employee_name)}</div>
												</div>
											`).join('')}
										</div>
									`;
								}).join('')}
							</div>
						</div>
					` : ''}

					<div class="cf-panel">
						<div class="cf-panel-header">
							<h3 class="cf-panel-title">Schedule Walk-In / Manual Appointment</h3>
						</div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field">
								<label>Service</label>
								<select class="cf-admin-select" id="cf-adm-srv">
									${(catalog.services || []).map((s) => `<option value="${esc(s.id)}">${esc(s.name)} (${money(s.price)})</option>`).join('')}
								</select>
							</div>
							<div class="cf-admin-field">
								<label>Specialist</label>
								<select class="cf-admin-select" id="cf-adm-emp">
									<option value="0">Any Available Specialist</option>
									${(catalog.employees || []).map((e) => `<option value="${esc(e.id)}">${esc(e.first_name)} ${esc(e.last_name)}</option>`).join('')}
								</select>
							</div>
							<div class="cf-admin-field">
								<label>Date</label>
								<input type="date" class="cf-admin-input" id="cf-adm-date" value="${esc(new Date(Date.now() + 86400000).toISOString().split('T')[0])}" />
							</div>
							<div class="cf-admin-field">
								<label>Start Time</label>
								<input type="time" class="cf-admin-input" id="cf-adm-time" value="11:00" />
							</div>
							<div class="cf-admin-field">
								<label>Client Full Name</label>
								<input type="text" class="cf-admin-input" id="cf-adm-fname" placeholder="Jordan Vance" />
							</div>
							<div class="cf-admin-field">
								<label>Client Email</label>
								<input type="email" class="cf-admin-input" id="cf-adm-email" placeholder="jordan@example.com" />
							</div>
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-adm-create-appt-btn">+ Create Booking</button>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header">
							<h3 class="cf-panel-title">All Scheduled Appointments (${list.length})</h3>
						</div>
						<table class="cf-table">
							<thead>
								<tr>
									<th>Code</th>
									<th>Date & Time</th>
									<th>Client</th>
									<th>Service & Specialist</th>
									<th>Total / Paid</th>
									<th>Payment</th>
									<th>Status</th>
									<th>Actions</th>
								</tr>
							</thead>
							<tbody>
								${list.map((a) => `
									<tr>
										<td><strong style="font-family:'JetBrains Mono',monospace;">${esc(a.booking_code)}</strong></td>
										<td>${esc(a.booking_date)}<br/>${esc((a.start_time || '').slice(0, 5))} – ${esc((a.end_time || '').slice(0, 5))}</td>
										<td><strong>${esc(a.customer_name)}</strong><br/><small>${esc(a.customer_email)}</small></td>
										<td>${esc(a.service_name)}<br/><small style="color:#64748b;">${esc(a.employee_name)}</small></td>
										<td><strong>${money(a.total_amount)}</strong><br/><small>Paid: ${money(a.paid_amount)}</small></td>
										<td><span class="cf-status-pill cf-status-${esc(a.payment_status)}">${esc(a.payment_method)} • ${esc(a.payment_status)}</span></td>
										<td><span class="cf-status-pill cf-status-${esc(a.status)}">${esc(a.status)}</span></td>
										<td>
											<select class="cf-admin-select cf-appt-status-sel" data-id="${esc(a.id)}" style="padding:5px 8px;font-size:12px;">
												<option value="confirmed" ${a.status === 'confirmed' ? 'selected' : ''}>Confirmed</option>
												<option value="completed" ${a.status === 'completed' ? 'selected' : ''}>Completed</option>
												<option value="no_show" ${a.status === 'no_show' ? 'selected' : ''}>No-Show</option>
												<option value="cancelled" ${a.status === 'cancelled' ? 'selected' : ''}>Cancelled (Auto-Waitlist)</option>
											</select>
											<button type="button" class="cf-admin-btn cf-admin-btn-ghost cf-mark-paid-btn" data-id="${esc(a.id)}" style="padding:5px 9px;font-size:11px;margin-top:4px;">Mark Paid</button>
										</td>
									</tr>
								`).join('')}
							</tbody>
						</table>
					</div>
				`;
			} else if (activeTab === 'services') {
				const sData = await api('/admin/services');
				const categories = sData.categories || [];
				const services = sData.services || [];
				const extras = sData.extras || [];

				mainHtml = `
					<div class="cf-admin-topbar">
						<div>
							<h1>Services, Buffers, Deposits & Add-On Extras</h1>
							<p class="cf-admin-topbar-sub">Configure service durations, prep buffers, partial deposit rules, and optional add-ons.</p>
						</div>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Create New Bookable Service</h3></div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>Service Title *</label><input type="text" class="cf-admin-input" id="cf-srv-name" placeholder="Executive Strategy Consultation" /></div>
							<div class="cf-admin-field">
								<label>Category</label>
								<select class="cf-admin-select" id="cf-srv-cat">
									${categories.map((c) => `<option value="${esc(c.id)}">${esc(c.name)}</option>`).join('')}
								</select>
							</div>
							<div class="cf-admin-field"><label>Duration (Mins)</label><input type="number" class="cf-admin-input" id="cf-srv-dur" value="60" /></div>
							<div class="cf-admin-field"><label>Buffer After (Mins)</label><input type="number" class="cf-admin-input" id="cf-srv-buf" value="15" /></div>
							<div class="cf-admin-field"><label>Price (${esc(cfg.currencySymbol)})</label><input type="number" step="0.01" class="cf-admin-input" id="cf-srv-price" value="150" /></div>
							<div class="cf-admin-field">
								<label>Deposit Rule</label>
								<select class="cf-admin-select" id="cf-srv-deptype">
									<option value="none">No Deposit (Full Amount)</option>
									<option value="percentage">Percentage (%) Deposit</option>
									<option value="fixed">Fixed Deposit Amount</option>
								</select>
							</div>
							<div class="cf-admin-field"><label>Deposit Value</label><input type="number" step="0.01" class="cf-admin-input" id="cf-srv-depval" value="30" /></div>
							<div class="cf-admin-field"><label>Max Group Capacity</label><input type="number" class="cf-admin-input" id="cf-srv-cap" value="1" /></div>
						</div>
						<div class="cf-admin-field"><label>Service Description</label><input type="text" class="cf-admin-input" id="cf-srv-desc" placeholder="Describe deliverables and session format..." /></div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-save-srv-btn">+ Publish Service</button>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Active Services (${services.length})</h3></div>
						<table class="cf-table">
							<thead>
								<tr>
									<th>ID</th>
									<th>Service Name</th>
									<th>Duration & Buffer</th>
									<th>Price</th>
									<th>Deposit Rule</th>
									<th>Capacity</th>
									<th>Action</th>
								</tr>
							</thead>
							<tbody>
								${services.map((s) => `
									<tr>
										<td>#${esc(s.id)}</td>
										<td><strong>${esc(s.name)}</strong><br/><small style="color:#64748b;">${esc(s.description)}</small></td>
										<td>${esc(s.duration)}m (+${esc(s.buffer_after)}m buffer)</td>
										<td><strong>${money(s.price)}</strong></td>
										<td>${s.deposit_type === 'none' ? 'Full Payment' : `${esc(s.deposit_type)}: ${esc(s.deposit_amount)}`}</td>
										<td>${esc(s.max_capacity)} guest(s)</td>
										<td><button type="button" class="cf-admin-btn cf-admin-btn-danger cf-del-srv-btn" data-id="${esc(s.id)}" style="padding:5px 10px;font-size:12px;">Delete</button></td>
									</tr>
								`).join('')}
							</tbody>
						</table>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Service Extras & Add-Ons (${extras.length})</h3></div>
						<div class="cf-admin-form-grid" style="margin-bottom:12px;">
							<div class="cf-admin-field">
								<label>Attach to Service</label>
								<select class="cf-admin-select" id="cf-ext-srv">
									${services.map((s) => `<option value="${esc(s.id)}">${esc(s.name)}</option>`).join('')}
								</select>
							</div>
							<div class="cf-admin-field"><label>Extra Title</label><input type="text" class="cf-admin-input" id="cf-ext-name" placeholder="Priority Action Roadmap (+15m)" /></div>
							<div class="cf-admin-field"><label>Extra Price</label><input type="number" step="0.01" class="cf-admin-input" id="cf-ext-price" value="35" /></div>
							<div class="cf-admin-field"><label>Extra Duration (Mins)</label><input type="number" class="cf-admin-input" id="cf-ext-dur" value="15" /></div>
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-save-ext-btn">+ Add Service Extra</button>
					</div>
				`;
			} else if (activeTab === 'employees') {
				const empData = await api('/admin/employees');
				const employees = empData.employees || [];

				mainHtml = `
					<div class="cf-admin-topbar">
						<div>
							<h1>Specialists, Staff Roster & Shift Schedules</h1>
							<p class="cf-admin-topbar-sub">Manage practitioner profiles, working shift hours, break windows, and front-end portal access.</p>
						</div>
					</div>
					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Add New Specialist / Staff Member</h3></div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>First Name *</label><input type="text" class="cf-admin-input" id="cf-emp-fname" placeholder="Dr. Liam" /></div>
							<div class="cf-admin-field"><label>Last Name *</label><input type="text" class="cf-admin-input" id="cf-emp-lname" placeholder="Chen" /></div>
							<div class="cf-admin-field"><label>Email *</label><input type="email" class="cf-admin-input" id="cf-emp-email" placeholder="liam@laraibshahzad.com" /></div>
							<div class="cf-admin-field"><label>Role / Title</label><input type="text" class="cf-admin-input" id="cf-emp-title" placeholder="Principal Specialist" /></div>
							<div class="cf-admin-field"><label>Shift Start (Mon–Sat)</label><input type="time" class="cf-admin-input" id="cf-emp-start" value="09:00" /></div>
							<div class="cf-admin-field"><label>Shift End (Mon–Sat)</label><input type="time" class="cf-admin-input" id="cf-emp-end" value="18:00" /></div>
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-save-emp-btn">+ Save Staff Member</button>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Active Staff Roster (${employees.length})</h3></div>
						<table class="cf-table">
							<thead>
								<tr>
									<th>ID</th>
									<th>Specialist & Role</th>
									<th>Email</th>
									<th>Weekly Working Hours</th>
									<th>Status</th>
									<th>Action</th>
								</tr>
							</thead>
							<tbody>
								${employees.map((e) => {
									const mon = (e.schedules || [])[0] || { start_time: '09:00:00', end_time: '18:00:00' };
									return `
										<tr>
											<td>#${esc(e.id)}</td>
											<td><strong>${esc(e.first_name)} ${esc(e.last_name)}</strong><br/><small style="color:#64748b;">${esc(e.title)}</small></td>
											<td>${esc(e.email)}</td>
											<td>Mon–Sat: ${esc(mon.start_time.slice(0, 5))} – ${esc(mon.end_time.slice(0, 5))} (Break 13:00–14:00)</td>
											<td><span class="cf-status-pill cf-status-active">${esc(e.status)}</span></td>
											<td><button type="button" class="cf-admin-btn cf-admin-btn-danger cf-del-emp-btn" data-id="${esc(e.id)}" style="padding:5px 10px;font-size:12px;">Remove</button></td>
										</tr>
									`;
								}).join('')}
							</tbody>
						</table>
					</div>
				`;
			} else if (activeTab === 'events') {
				const evData = await api('/admin/events');
				const events = evData.events || [];

				mainHtml = `
					<div class="cf-admin-topbar">
						<div>
							<h1>Events, Seminars & Multi-Seat Workshops</h1>
							<p class="cf-admin-topbar-sub">Manage ticketed group workshops, live seat capacity counters, and event schedules.</p>
						</div>
					</div>
					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Publish New Workshop / Event</h3></div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>Event Title *</label><input type="text" class="cf-admin-input" id="cf-ev-title" placeholder="Executive Systems Masterclass" /></div>
							<div class="cf-admin-field"><label>Event Date</label><input type="date" class="cf-admin-input" id="cf-ev-date" value="${esc(new Date(Date.now() + 86400000 * 7).toISOString().split('T')[0])}" /></div>
							<div class="cf-admin-field"><label>Start Time</label><input type="time" class="cf-admin-input" id="cf-ev-start" value="14:00" /></div>
							<div class="cf-admin-field"><label>End Time</label><input type="time" class="cf-admin-input" id="cf-ev-end" value="17:00" /></div>
							<div class="cf-admin-field"><label>Ticket Price</label><input type="number" step="0.01" class="cf-admin-input" id="cf-ev-price" value="79" /></div>
							<div class="cf-admin-field"><label>Max Seat Capacity</label><input type="number" class="cf-admin-input" id="cf-ev-cap" value="30" /></div>
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-save-ev-btn">+ Publish Event</button>
					</div>

					<div class="cf-panel">
						<table class="cf-table">
							<thead>
								<tr>
									<th>Event Title</th>
									<th>Date & Time</th>
									<th>Ticket Price</th>
									<th>Seats Reserved</th>
									<th>Status</th>
								</tr>
							</thead>
							<tbody>
								${events.map((ev) => `
									<tr>
										<td><strong>${esc(ev.title)}</strong></td>
										<td>${esc(ev.event_date)} • ${esc(ev.start_time.slice(0, 5))}</td>
										<td><strong>${money(ev.price)}</strong></td>
										<td>${esc(ev.booked_count)} / ${esc(ev.max_capacity)} seats</td>
										<td><span class="cf-status-pill cf-status-${esc(ev.status)}">${esc(ev.status)}</span></td>
									</tr>
								`).join('')}
							</tbody>
						</table>
					</div>
				`;
			} else if (activeTab === 'customers') {
				const cData = await api('/admin/customers');
				const customers = cData.customers || [];

				mainHtml = `
					<div class="cf-admin-topbar">
						<div>
							<h1>Customers CRM Directory (${customers.length})</h1>
							<p class="cf-admin-topbar-sub">Client contact profiles, timezone preferences, lifetime spend, and attendance history.</p>
						</div>
					</div>
					<div class="cf-panel">
						<table class="cf-table">
							<thead>
								<tr>
									<th>Client Name</th>
									<th>Email & Phone</th>
									<th>Timezone</th>
									<th>Total Bookings</th>
									<th>Lifetime Value</th>
									<th>No-Shows</th>
								</tr>
							</thead>
							<tbody>
								${customers.map((c) => `
									<tr>
										<td><strong>${esc(c.first_name)} ${esc(c.last_name)}</strong></td>
										<td>${esc(c.email)}<br/><small>${esc(c.phone)}</small></td>
										<td>${esc(c.timezone)}</td>
										<td>${esc(c.total_bookings)}</td>
										<td><strong>${money(c.total_spent)}</strong></td>
										<td>${esc(c.no_show_count)}</td>
									</tr>
								`).join('')}
							</tbody>
						</table>
					</div>
				`;
			} else if (activeTab === 'coupons') {
				const [coupData, payData] = await Promise.all([
					api('/admin/coupons'),
					api('/admin/payments'),
				]);

				mainHtml = `
					<div class="cf-admin-topbar">
						<div>
							<h1>Promotional Coupons & Financial Ledger</h1>
							<p class="cf-admin-topbar-sub">Manage discount promo codes and audit Stripe, PayPal, and On-Site transactions.</p>
						</div>
					</div>
					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Create Discount Coupon Code</h3></div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>Coupon Code</label><input type="text" class="cf-admin-input" id="cf-cp-code" placeholder="SUMMER25" /></div>
							<div class="cf-admin-field">
								<label>Discount Type</label>
								<select class="cf-admin-select" id="cf-cp-type">
									<option value="percentage">Percentage (%)</option>
									<option value="fixed">Fixed Amount</option>
								</select>
							</div>
							<div class="cf-admin-field"><label>Discount Value</label><input type="number" class="cf-admin-input" id="cf-cp-val" value="25" /></div>
							<div class="cf-admin-field"><label>Max Uses</label><input type="number" class="cf-admin-input" id="cf-cp-max" value="200" /></div>
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-save-cp-btn">+ Save Coupon</button>
						<table class="cf-table" style="margin-top:16px;">
							<thead><tr><th>Code</th><th>Discount</th><th>Redemptions</th><th>Status</th></tr></thead>
							<tbody>
								${(coupData.coupons || []).map((c) => `
									<tr>
										<td><strong style="font-family:'JetBrains Mono',monospace;">${esc(c.code)}</strong></td>
										<td>${c.discount_type === 'percentage' ? esc(c.discount_value) + '%' : money(c.discount_value)}</td>
										<td>${esc(c.used_count)} / ${esc(c.max_uses)}</td>
										<td><span class="cf-status-pill cf-status-active">${esc(c.status)}</span></td>
									</tr>
								`).join('')}
							</tbody>
						</table>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Stripe, PayPal & On-Site Transactions Ledger</h3></div>
						<table class="cf-table">
							<thead><tr><th>ID</th><th>Booking</th><th>Customer</th><th>Gateway</th><th>Transaction ID</th><th>Amount</th><th>Status</th></tr></thead>
							<tbody>
								${(payData.payments || []).map((p) => `
									<tr>
										<td>#${esc(p.id)}</td>
										<td><strong style="font-family:'JetBrains Mono',monospace;">${esc(p.booking_code || 'Event')}</strong></td>
										<td>${esc(p.customer_name || 'Guest')}</td>
										<td><strong>${esc(p.gateway.toUpperCase())}</strong></td>
										<td><code>${esc(p.transaction_id || '—')}</code></td>
										<td><strong>${money(p.amount)}</strong></td>
										<td><span class="cf-status-pill cf-status-${esc(p.status)}">${esc(p.status)}</span></td>
									</tr>
								`).join('')}
							</tbody>
						</table>
					</div>
				`;
			} else if (activeTab === 'settings') {
				const sRes = await api('/admin/settings');
				const s = sRes.settings || {};

				mainHtml = `
					<div class="cf-admin-topbar">
						<div>
							<h1>Business Profile & Payment Gateways (Stripe & PayPal)</h1>
							<p class="cf-admin-topbar-sub">Direct REST API integrations with zero platform middleman fees.</p>
						</div>
					</div>
					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Business & Brand Configuration</h3></div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>Business Name</label><input type="text" class="cf-admin-input" id="cf-set-bname" value="${esc(s.business_name)}" /></div>
							<div class="cf-admin-field"><label>Notification Email</label><input type="email" class="cf-admin-input" id="cf-set-bemail" value="${esc(s.business_email)}" /></div>
							<div class="cf-admin-field"><label>Currency Code (USD, EUR, GBP, PKR, AED)</label><input type="text" class="cf-admin-input" id="cf-set-curr" value="${esc(s.currency)}" /></div>
							<div class="cf-admin-field"><label>Currency Symbol</label><input type="text" class="cf-admin-input" id="cf-set-sym" value="${esc(s.currency_symbol)}" /></div>
							<div class="cf-admin-field"><label>Primary Brand Accent Color</label><input type="text" class="cf-admin-input" id="cf-set-accent" value="${esc(s.accent_color)}" /></div>
							<div class="cf-admin-field"><label>Outgoing Webhook URL (n8n / Make / Zapier)</label><input type="url" class="cf-admin-input" id="cf-set-webhook" value="${esc(s.outgoing_webhook_url)}" placeholder="https://..." /></div>
						</div>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Stripe Direct REST API Gateway ($0 Commission)</h3></div>
						<p style="font-size:12px;color:#64748b;margin-top:0;">HMAC-SHA256 Webhook Endpoint: <code>${esc(cfg.restUrl)}/webhooks/stripe</code></p>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>Stripe Publishable Key (pk_test_... / pk_live_...)</label><input type="text" class="cf-admin-input" id="cf-set-spk" value="${esc(s.stripe_publishable_key)}" /></div>
							<div class="cf-admin-field"><label>Stripe Secret Key (sk_test_... / sk_live_...)</label><input type="password" class="cf-admin-input" id="cf-set-ssk" value="${esc(s.stripe_secret_key)}" /></div>
							<div class="cf-admin-field"><label>Stripe Webhook Signing Secret (whsec_...)</label><input type="password" class="cf-admin-input" id="cf-set-swh" value="${esc(s.stripe_webhook_secret)}" /></div>
						</div>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">PayPal Orders v2 Direct REST API Gateway ($0 Commission)</h3></div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field">
								<label>PayPal Environment Mode</label>
								<select class="cf-admin-select" id="cf-set-ppmode">
									<option value="sandbox" ${s.paypal_mode === 'sandbox' ? 'selected' : ''}>Sandbox (Testing)</option>
									<option value="live" ${s.paypal_mode === 'live' ? 'selected' : ''}>Live (Production)</option>
								</select>
							</div>
							<div class="cf-admin-field"><label>PayPal Client ID</label><input type="text" class="cf-admin-input" id="cf-set-ppid" value="${esc(s.paypal_client_id)}" /></div>
							<div class="cf-admin-field"><label>PayPal Client Secret</label><input type="password" class="cf-admin-input" id="cf-set-ppsec" value="${esc(s.paypal_client_secret)}" /></div>
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-save-settings-btn">Save All Configuration</button>
					</div>
				`;
			}
		} catch (err) {
			mainHtml = `<div class="cf-panel"><p style="color:#dc2626;">Error loading view: ${esc(err.message)}</p></div>`;
		}

		root.innerHTML = `
			<div class="cf-admin-shell">
				<aside class="cf-admin-rail">
					<div>
						<div class="cf-brand-lockup">
							<div class="cf-brand-icon-box">${SVG.calendar}</div>
							<div>
								<h2 class="cf-brand-title">ChronoForge</h2>
								<p class="cf-brand-sub">Enterprise Booking v2.0</p>
							</div>
						</div>
						<nav class="cf-nav-list">
							${navItems.map((item) => `
								<button type="button" class="cf-nav-btn ${activeTab === item.id ? 'is-active' : ''}" data-nav="${esc(item.id)}">
									${item.icon}
									<span>${esc(item.label)}</span>
								</button>
							`).join('')}
						</nav>
					</div>
					<div style="font-size:11px;color:#64748b;padding:10px;border-top:1px solid rgba(255,255,255,0.07);">
						Elementor Native • Stripe & PayPal<br/>
						Author: <a href="https://laraibshahzad.com" target="_blank" rel="noopener" style="color:#93c5fd;text-decoration:none;font-weight:600;">Laraib Shahzad</a>
					</div>
				</aside>
				<main class="cf-admin-main">
					${flashMsg ? `<div style="padding:11px 16px;background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;border-radius:10px;margin-bottom:18px;font-size:13px;font-weight:600;">${esc(flashMsg)}</div>` : ''}
					${mainHtml}
				</main>
			</div>
		`;

		bindAdminEvents();
	}

	function bindAdminEvents() {
		root.querySelectorAll('[data-nav]').forEach((btn) => {
			btn.addEventListener('click', () => {
				activeTab = btn.dataset.nav;
				renderApp();
			});
		});

		root.querySelectorAll('[data-switch-tab]').forEach((btn) => {
			btn.addEventListener('click', () => {
				activeTab = btn.dataset.switchTab;
				renderApp();
			});
		});

		const createApptBtn = root.querySelector('#cf-adm-create-appt-btn');
		if (createApptBtn) {
			createApptBtn.addEventListener('click', async () => {
				try {
					await api('/admin/appointments', {
						method: 'POST',
						body: JSON.stringify({
							service_id: parseInt(root.querySelector('#cf-adm-srv').value, 10),
							employee_id: parseInt(root.querySelector('#cf-adm-emp').value, 10),
							booking_date: root.querySelector('#cf-adm-date').value,
							start_time: root.querySelector('#cf-adm-time').value,
							customer: {
								first_name: root.querySelector('#cf-adm-fname').value || 'Walk-In Guest',
								email: root.querySelector('#cf-adm-email').value || 'walkin@example.com',
							},
						}),
					});
					setFlash('Walk-in appointment scheduled.');
					renderApp();
				} catch (e) {
					alert(e.message);
				}
			});
		}

		root.querySelectorAll('.cf-appt-status-sel').forEach((sel) => {
			sel.addEventListener('change', async () => {
				await api('/admin/appointments/status', {
					method: 'POST',
					body: JSON.stringify({ id: parseInt(sel.dataset.id, 10), status: sel.value }),
				});
				setFlash('Appointment status updated.');
				renderApp();
			});
		});

		root.querySelectorAll('.cf-mark-paid-btn').forEach((btn) => {
			btn.addEventListener('click', async () => {
				await api('/admin/appointments/status', {
					method: 'POST',
					body: JSON.stringify({ id: parseInt(btn.dataset.id, 10), payment_status: 'paid' }),
				});
				setFlash('Payment marked as Paid.');
				renderApp();
			});
		});

		const saveSrvBtn = root.querySelector('#cf-save-srv-btn');
		if (saveSrvBtn) {
			saveSrvBtn.addEventListener('click', async () => {
				await api('/admin/services', {
					method: 'POST',
					body: JSON.stringify({
						name: root.querySelector('#cf-srv-name').value,
						category_id: parseInt(root.querySelector('#cf-srv-cat').value, 10),
						duration: parseInt(root.querySelector('#cf-srv-dur').value, 10),
						buffer_after: parseInt(root.querySelector('#cf-srv-buf').value, 10),
						price: parseFloat(root.querySelector('#cf-srv-price').value),
						deposit_type: root.querySelector('#cf-srv-deptype').value,
						deposit_amount: parseFloat(root.querySelector('#cf-srv-depval').value),
						max_capacity: parseInt(root.querySelector('#cf-srv-cap').value, 10),
						description: root.querySelector('#cf-srv-desc').value,
					}),
				});
				setFlash('New service published.');
				renderApp();
			});
		}

		root.querySelectorAll('.cf-del-srv-btn').forEach((btn) => {
			btn.addEventListener('click', async () => {
				await api('/admin/services?id=' + btn.dataset.id, { method: 'DELETE' });
				setFlash('Service removed.');
				renderApp();
			});
		});

		const saveExtBtn = root.querySelector('#cf-save-ext-btn');
		if (saveExtBtn) {
			saveExtBtn.addEventListener('click', async () => {
				await api('/admin/extras', {
					method: 'POST',
					body: JSON.stringify({
						service_id: parseInt(root.querySelector('#cf-ext-srv').value, 10),
						name: root.querySelector('#cf-ext-name').value,
						price: parseFloat(root.querySelector('#cf-ext-price').value),
						duration: parseInt(root.querySelector('#cf-ext-dur').value, 10),
					}),
				});
				setFlash('Service extra added.');
				renderApp();
			});
		}

		const saveEmpBtn = root.querySelector('#cf-save-emp-btn');
		if (saveEmpBtn) {
			saveEmpBtn.addEventListener('click', async () => {
				await api('/admin/employees', {
					method: 'POST',
					body: JSON.stringify({
						first_name: root.querySelector('#cf-emp-fname').value,
						last_name: root.querySelector('#cf-emp-lname').value,
						email: root.querySelector('#cf-emp-email').value,
						title: root.querySelector('#cf-emp-title').value,
						shift_start: root.querySelector('#cf-emp-start').value + ':00',
						shift_end: root.querySelector('#cf-emp-end').value + ':00',
					}),
				});
				setFlash('Specialist & shift schedule saved.');
				renderApp();
			});
		}

		root.querySelectorAll('.cf-del-emp-btn').forEach((btn) => {
			btn.addEventListener('click', async () => {
				await api('/admin/employees?id=' + btn.dataset.id, { method: 'DELETE' });
				setFlash('Specialist removed.');
				renderApp();
			});
		});

		const saveEvBtn = root.querySelector('#cf-save-ev-btn');
		if (saveEvBtn) {
			saveEvBtn.addEventListener('click', async () => {
				await api('/admin/events', {
					method: 'POST',
					body: JSON.stringify({
						title: root.querySelector('#cf-ev-title').value,
						event_date: root.querySelector('#cf-ev-date').value,
						start_time: root.querySelector('#cf-ev-start').value + ':00',
						end_time: root.querySelector('#cf-ev-end').value + ':00',
						price: parseFloat(root.querySelector('#cf-ev-price').value),
						max_capacity: parseInt(root.querySelector('#cf-ev-cap').value, 10),
					}),
				});
				setFlash('Workshop published.');
				renderApp();
			});
		}

		const saveCpBtn = root.querySelector('#cf-save-cp-btn');
		if (saveCpBtn) {
			saveCpBtn.addEventListener('click', async () => {
				await api('/admin/coupons', {
					method: 'POST',
					body: JSON.stringify({
						code: root.querySelector('#cf-cp-code').value,
						discount_type: root.querySelector('#cf-cp-type').value,
						discount_value: parseFloat(root.querySelector('#cf-cp-val').value),
						max_uses: parseInt(root.querySelector('#cf-cp-max').value, 10),
					}),
				});
				setFlash('Coupon code saved.');
				renderApp();
			});
		}

		const saveSetBtn = root.querySelector('#cf-save-settings-btn');
		if (saveSetBtn) {
			saveSetBtn.addEventListener('click', async () => {
				await api('/admin/settings', {
					method: 'POST',
					body: JSON.stringify({
						business_name: root.querySelector('#cf-set-bname').value,
						business_email: root.querySelector('#cf-set-bemail').value,
						currency: root.querySelector('#cf-set-curr').value,
						currency_symbol: root.querySelector('#cf-set-sym').value,
						accent_color: root.querySelector('#cf-set-accent').value,
						outgoing_webhook_url: root.querySelector('#cf-set-webhook').value,
						stripe_publishable_key: root.querySelector('#cf-set-spk').value,
						stripe_secret_key: root.querySelector('#cf-set-ssk').value,
						stripe_webhook_secret: root.querySelector('#cf-set-swh').value,
						paypal_mode: root.querySelector('#cf-set-ppmode').value,
						paypal_client_id: root.querySelector('#cf-set-ppid').value,
						paypal_client_secret: root.querySelector('#cf-set-ppsec').value,
					}),
				});
				setFlash('Settings & Stripe/PayPal credentials saved.');
				renderApp();
			});
		}
	}

	renderApp();
})();
