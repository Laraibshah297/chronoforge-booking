/**
 * ChronoForge Booking — Back-Office Command Center SPA v2.0 (cf-admin.js)
 * Zero emoji icons. Features 1.85px vector SVG iconography, Visual Weekly Schedule Timeline Grid,
 * Revenue Analytics Cards, and full CRUD for Appointments, Services, Staff, Events, Coupons & Gateways.
 */
(function () {
	'use strict';

	const i18n = (window.wp && window.wp.i18n) ? window.wp.i18n : null;
	const __ = i18n ? i18n.__ : (text) => text;
	const sprintf = i18n ? i18n.sprintf : (fmt, ...args) => {
		let i = 0;
		return String(fmt).replace(/%(\d+\$)?[sd]/g, () => String(args[i++]));
	};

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
		let url = cfg.restUrl + path;
		if (cfg.restUrl.indexOf('?') !== -1 && path.indexOf('?') !== -1) {
			url = cfg.restUrl + path.replace('?', '&');
		}
		const res = await fetch(url, Object.assign({ credentials: 'same-origin' }, options, { headers }));
		let data = {};
		try {
			data = await res.json();
		} catch (e) {
			data = {};
		}
		if (!res.ok) {
			throw new Error(data.message || __('Request failed (HTTP ', 'chronoforge-booking') + res.status + ')');
		}
		return data;
	}

	/** Run an action, then re-render with a success or error message. */
	async function run(fn, successMsg) {
		try {
			const out = await fn();
			setFlash(typeof successMsg === 'function' ? successMsg(out) : successMsg, 'success');
		} catch (e) {
			setFlash(e.message, 'error');
		}
		renderApp();
	}

	const navItems = [
		{ id: 'dashboard', label: __('Dashboard', 'chronoforge-booking'), icon: SVG.dashboard },
		{ id: 'calendar', label: __('Schedule Calendar', 'chronoforge-booking'), icon: SVG.calendar },
		{ id: 'appointments', label: __('Appointments', 'chronoforge-booking'), icon: SVG.appointments },
		{ id: 'services', label: __('Services & Extras', 'chronoforge-booking'), icon: SVG.services },
		{ id: 'employees', label: __('Staff & Shifts', 'chronoforge-booking'), icon: SVG.employees },
		{ id: 'events', label: __('Events & Workshops', 'chronoforge-booking'), icon: SVG.events },
		{ id: 'customers', label: __('Customers CRM', 'chronoforge-booking'), icon: SVG.customers },
		{ id: 'coupons', label: __('Coupons & Payments', 'chronoforge-booking'), icon: SVG.coupons },
		{ id: 'settings', label: __('Settings & Gateways', 'chronoforge-booking'), icon: SVG.settings },
	];

	if (cfg.canEditSettings === false) {
		navItems.splice(navItems.findIndex((n) => n.id === 'settings'), 1);
	}

	let activeTab = root.dataset.initialTab || 'dashboard';
	if (cfg.canEditSettings === false && activeTab === 'settings') activeTab = 'dashboard';
	let editingEmpId = 0; // staff member open in the schedule editor
	let emailTplKey = 'customer_confirmed'; // template shown in the email editor
	let emailTplCache = null; // unsaved edits of templates, keyed by type
	const DAY_NAMES = [__('Monday', 'chronoforge-booking'), __('Tuesday', 'chronoforge-booking'), __('Wednesday', 'chronoforge-booking'), __('Thursday', 'chronoforge-booking'), __('Friday', 'chronoforge-booking'), __('Saturday', 'chronoforge-booking'), __('Sunday', 'chronoforge-booking')];

	function hm(t) {
		return String(t || '').slice(0, 5);
	}

	function scheduleSummary(rows) {
		const working = (rows || []).filter((r) => Number(r.is_working));
		if (!working.length) return __('No working days', 'chronoforge-booking');
		return working.map((r) => `${DAY_NAMES[Number(r.day_of_week) - 1].slice(0, 3)} ${hm(r.start_time)}–${hm(r.end_time)}`).join(', ');
	}

	function daysOffRows(list, empId) {
		const rows = (list || []).filter((d) => Number(d.employee_id) === Number(empId));
		if (!rows.length) return `<p class="cf-admin-muted">${esc(__('Nothing scheduled.', 'chronoforge-booking'))}</p>`;
		return `<table class="cf-table"><tbody>${rows.map((d) => `
			<tr>
				<td>${esc(d.date_from)}${d.date_to !== d.date_from ? ' → ' + esc(d.date_to) : ''}${Number(d.repeat_yearly) ? ' <small>(' + esc(__('every year', 'chronoforge-booking')) + ')</small>' : ''}</td>
				<td>${esc(d.note || '')}</td>
				<td style="text-align:right;"><button type="button" class="cf-admin-btn cf-admin-btn-ghost cf-del-dayoff-btn" data-id="${esc(d.id)}" style="padding:4px 10px;font-size:12px;">${esc(__('Remove', 'chronoforge-booking'))}</button></td>
			</tr>`).join('')}</tbody></table>`;
	}

	function dayOffForm(empId) {
		return `
			<div class="cf-admin-form-grid" data-dayoff-form="${esc(empId)}">
				<div class="cf-admin-field"><label>${esc(__('From', 'chronoforge-booking'))}</label><input type="date" class="cf-admin-input" data-dayoff-from /></div>
				<div class="cf-admin-field"><label>${esc(__('To (optional)', 'chronoforge-booking'))}</label><input type="date" class="cf-admin-input" data-dayoff-to /></div>
				<div class="cf-admin-field"><label>${esc(__('Note', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" data-dayoff-note placeholder="${esc(__('e.g. Public holiday, vacation', 'chronoforge-booking'))}" /></div>
				<div class="cf-admin-field"><label><input type="checkbox" data-dayoff-yearly /> ${esc(__('Repeat every year', 'chronoforge-booking'))}</label></div>
			</div>
			<button type="button" class="cf-admin-btn cf-admin-btn-ghost cf-add-dayoff-btn" data-emp="${esc(empId)}">${esc(__('+ Add days off', 'chronoforge-booking'))}</button>`;
	}

	function staffEditor(e, services, daysOff) {
		const byDay = {};
		(e.schedules || []).forEach((r) => { byDay[Number(r.day_of_week)] = r; });
		const assigned = (e.service_ids || []).map(Number);
		return `
			<div class="cf-panel" id="cf-emp-editor" data-emp-id="${esc(e.id)}">
				<div class="cf-panel-header">
					<h3 class="cf-panel-title">${esc(sprintf(__('Edit %s', 'chronoforge-booking'), `${e.first_name} ${e.last_name}`))}</h3>
					<button type="button" class="cf-admin-btn cf-admin-btn-ghost" id="cf-emp-editor-close">${esc(__('Close', 'chronoforge-booking'))}</button>
				</div>
				<div class="cf-admin-form-grid">
					<div class="cf-admin-field"><label>${esc(__('First Name *', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-ed-fname" value="${esc(e.first_name)}" /></div>
					<div class="cf-admin-field"><label>${esc(__('Last Name', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-ed-lname" value="${esc(e.last_name)}" /></div>
					<div class="cf-admin-field"><label>${esc(__('Email *', 'chronoforge-booking'))}</label><input type="email" class="cf-admin-input" id="cf-ed-email" value="${esc(e.email)}" /></div>
					<div class="cf-admin-field"><label>${esc(__('Phone', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-ed-phone" value="${esc(e.phone || '')}" /></div>
					<div class="cf-admin-field"><label>${esc(__('Role / Title', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-ed-title" value="${esc(e.title || '')}" /></div>
					<div class="cf-admin-field"><label>${esc(__('Status', 'chronoforge-booking'))}</label>
						<select class="cf-admin-select" id="cf-ed-status">
							<option value="active" ${e.status === 'active' ? 'selected' : ''}>${esc(__('Active (bookable)', 'chronoforge-booking'))}</option>
							<option value="inactive" ${e.status !== 'active' ? 'selected' : ''}>${esc(__('Inactive', 'chronoforge-booking'))}</option>
						</select>
					</div>
				</div>
				<h4 class="cf-admin-subhead">${esc(__('Services this person performs', 'chronoforge-booking'))}</h4>
				<div class="cf-admin-checkgrid">
					${(services || []).map((sv) => `<label><input type="checkbox" class="cf-ed-srv" value="${esc(sv.id)}" ${assigned.indexOf(Number(sv.id)) !== -1 ? 'checked' : ''} /> ${esc(sv.name)}</label>`).join('') || `<p class="cf-admin-muted">${esc(__('Create a service first.', 'chronoforge-booking'))}</p>`}
				</div>
				<h4 class="cf-admin-subhead">${esc(__('Weekly working hours', 'chronoforge-booking'))}</h4>
				<table class="cf-table cf-schedule-table">
					<thead><tr><th>${esc(__('Day', 'chronoforge-booking'))}</th><th>${esc(__('Works', 'chronoforge-booking'))}</th><th>${esc(__('Start', 'chronoforge-booking'))}</th><th>${esc(__('End', 'chronoforge-booking'))}</th><th>${esc(__('Break from', 'chronoforge-booking'))}</th><th>${esc(__('Break to', 'chronoforge-booking'))}</th></tr></thead>
					<tbody>
						${DAY_NAMES.map((name, i) => {
							const d = i + 1;
							const r = byDay[d] || { is_working: d <= 5 ? 1 : 0, start_time: '09:00', end_time: '17:00', break_start: '', break_end: '' };
							return `<tr data-day="${d}">
								<td><strong>${esc(name)}</strong></td>
								<td><input type="checkbox" data-f="is_working" ${Number(r.is_working) ? 'checked' : ''} /></td>
								<td><input type="time" class="cf-admin-input" data-f="start_time" value="${esc(hm(r.start_time))}" /></td>
								<td><input type="time" class="cf-admin-input" data-f="end_time" value="${esc(hm(r.end_time))}" /></td>
								<td><input type="time" class="cf-admin-input" data-f="break_start" value="${esc(hm(r.break_start))}" /></td>
								<td><input type="time" class="cf-admin-input" data-f="break_end" value="${esc(hm(r.break_end))}" /></td>
							</tr>`;
						}).join('')}
					</tbody>
				</table>
				<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-ed-save">${esc(__('Save staff member', 'chronoforge-booking'))}</button>
				<h4 class="cf-admin-subhead">${esc(__('Time off', 'chronoforge-booking'))}</h4>
				${daysOffRows(daysOff, e.id)}
				${dayOffForm(e.id)}
			</div>`;
	}

	let flashMsg = '';
	let flashKind = 'success';
	let flashTimer = null;

	function setFlash(msg, kind) {
		flashMsg = msg || '';
		flashKind = kind || 'success';
		clearTimeout(flashTimer);
		flashTimer = setTimeout(() => {
			flashMsg = '';
		}, 6000);
	}

	function statusPill(value) {
		return `<span class="cf-status-pill cf-status-${esc(value)}">${esc(String(value || '').replace(/_/g, ' '))}</span>`;
	}

	function ymd(d) {
		return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
	}

	async function renderApp() {
		let mainHtml = '<p>' + esc(__('Loading workspace...', 'chronoforge-booking')) + '</p>';

		try {
			if (activeTab === 'dashboard') {
				const d = await api('/admin/dashboard');
				const k = d.kpis || {};
				const demoCard = d.can_import_demo ? `
					<div class="cf-panel cf-getting-started">
						<div class="cf-panel-header"><h3 class="cf-panel-title">${esc(__('Getting started', 'chronoforge-booking'))}</h3></div>
						<p>${esc(__('Add your services and staff, set working hours, then put the booking form on a page with the [chronoforge_booking] shortcode or the Elementor widget.', 'chronoforge-booking'))}</p>
						<p class="cf-admin-muted">${esc(__('Want to look around first? Load a sample catalog (services, staff, events and coupons). You can delete it later.', 'chronoforge-booking'))}</p>
						<div style="display:flex;gap:10px;flex-wrap:wrap;">
							<button type="button" class="cf-admin-btn cf-admin-btn-primary" data-switch-tab="services">${esc(__('Add a service', 'chronoforge-booking'))}</button>
							<button type="button" class="cf-admin-btn cf-admin-btn-ghost" id="cf-load-demo-btn">${esc(__('Load demo data', 'chronoforge-booking'))}</button>
						</div>
					</div>` : '';
				mainHtml = demoCard + `
					<div class="cf-admin-topbar">
						<div>
							<h1>${esc(__('Executive Command Center', 'chronoforge-booking'))}</h1>
							<p class="cf-admin-topbar-sub">${esc(__('Real-time operational metrics, revenue performance, and upcoming schedule.', 'chronoforge-booking'))}</p>
						</div>
						<div style="display:flex;gap:10px;">
							<button type="button" class="cf-admin-btn cf-admin-btn-primary" data-switch-tab="calendar">${esc(__('+ New Appointment', 'chronoforge-booking'))}</button>
							<button type="button" class="cf-admin-btn cf-admin-btn-ghost" data-switch-tab="settings">${esc(__('Stripe & PayPal Keys', 'chronoforge-booking'))}</button>
						</div>
					</div>
					<div class="cf-kpi-grid">
						<div class="cf-kpi-card">
							<div class="cf-kpi-top">
								<span class="cf-kpi-label">${esc(__('Booked Revenue', 'chronoforge-booking'))}</span>
								<span class="cf-kpi-icon">${SVG.coupons}</span>
							</div>
							<div class="cf-kpi-value">${money(k.total_revenue)}</div>
								<div class="cf-kpi-sub">Collected: ${money(k.collected_revenue)}${k.pending_count ? ` • ${esc(k.pending_count)} awaiting payment` : ''}</div>
						</div>
						<div class="cf-kpi-card">
							<div class="cf-kpi-top">
								<span class="cf-kpi-label">${esc(__('Confirmed Sessions', 'chronoforge-booking'))}</span>
								<span class="cf-kpi-icon">${SVG.calendar}</span>
							</div>
							<div class="cf-kpi-value">${esc(k.confirmed_count)}</div>
							<div class="cf-kpi-sub">${esc(k.total_bookings)} Total Scheduled</div>
						</div>
						<div class="cf-kpi-card">
							<div class="cf-kpi-top">
								<span class="cf-kpi-label">${esc(__('Active CRM Clients', 'chronoforge-booking'))}</span>
								<span class="cf-kpi-icon">${SVG.customers}</span>
							</div>
							<div class="cf-kpi-value">${esc(k.total_customers)}</div>
							<div class="cf-kpi-sub">No-Show Rate: ${esc(k.no_show_count)}%</div>
						</div>
						<div class="cf-kpi-card">
							<div class="cf-kpi-top">
								<span class="cf-kpi-label">${esc(__('Smart Waitlist', 'chronoforge-booking'))}</span>
								<span class="cf-kpi-icon">${SVG.services}</span>
							</div>
							<div class="cf-kpi-value">${esc(k.active_waitlist)}</div>
							<div class="cf-kpi-sub">${esc(__('Auto-Fill Protection Active', 'chronoforge-booking'))}</div>
						</div>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header">
							<h3 class="cf-panel-title">${esc(__('Upcoming & Recent Appointments', 'chronoforge-booking'))}</h3>
							<button type="button" class="cf-admin-btn cf-admin-btn-ghost" data-switch-tab="appointments">${esc(__('Manage All', 'chronoforge-booking'))}</button>
						</div>
						<table class="cf-table">
							<thead>
								<tr>
									<th>${esc(__('Reference', 'chronoforge-booking'))}</th>
									<th>${esc(__('Date & Time', 'chronoforge-booking'))}</th>
									<th>${esc(__('Client', 'chronoforge-booking'))}</th>
									<th>${esc(__('Service', 'chronoforge-booking'))}</th>
									<th>${esc(__('Specialist', 'chronoforge-booking'))}</th>
									<th>${esc(__('Amount', 'chronoforge-booking'))}</th>
									<th>${esc(__('Gateway', 'chronoforge-booking'))}</th>
									<th>${esc(__('Status', 'chronoforge-booking'))}</th>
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
							<h1>${activeTab === 'calendar' ? __('Visual Weekly Schedule Calendar', 'chronoforge-booking') : __('Appointments Management', 'chronoforge-booking')}</h1>
							<p class="cf-admin-topbar-sub">${esc(__('Inspect specialist timelines, create walk-in bookings, or update appointment status.', 'chronoforge-booking'))}</p>
						</div>
					</div>

					${activeTab === 'calendar' ? `
						<div class="cf-panel">
							<div class="cf-panel-header">
								<h3 class="cf-panel-title">${esc(__('Weekly Specialist Timeline', 'chronoforge-booking'))}</h3>
							</div>
							<div class="cf-week-timeline">
									${[0, 1, 2, 3, 4, 5, 6].map((offset) => {
										const day = new Date();
										day.setDate(day.getDate() + offset);
										const key = ymd(day);
										const dayAppts = list
											.filter((a) => a.booking_date === key && a.status !== 'cancelled')
											.sort((x, y) => String(x.start_time).localeCompare(String(y.start_time)));
										return `
											<div class="cf-day-col">
												<div class="cf-day-col-header">
													<span>${esc(day.toLocaleDateString(undefined, { weekday: 'short', month: 'short', day: 'numeric' }))}</span>
													<span style="color:#64748b;">${dayAppts.length} booked</span>
												</div>
												${dayAppts.map((a) => `
													<div class="cf-timeline-event">
														<div class="cf-timeline-time">${esc((a.start_time || '').slice(0, 5))} • ${esc(a.booking_code)}</div>
														<div class="cf-timeline-title">${esc(a.service_name)}</div>
														<div class="cf-timeline-meta">${esc(a.customer_name)} • ${esc(a.employee_name)} • ${esc(a.status)}</div>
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
							<h3 class="cf-panel-title">${esc(__('Schedule Walk-In / Manual Appointment', 'chronoforge-booking'))}</h3>
						</div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field">
								<label>${esc(__('Service', 'chronoforge-booking'))}</label>
								<select class="cf-admin-select" id="cf-adm-srv">
									${(catalog.services || []).map((s) => `<option value="${esc(s.id)}">${esc(s.name)} (${money(s.price)})</option>`).join('')}
								</select>
							</div>
							<div class="cf-admin-field">
								<label>${esc(__('Specialist', 'chronoforge-booking'))}</label>
								<select class="cf-admin-select" id="cf-adm-emp">
									<option value="0">${esc(__('Any Available Specialist', 'chronoforge-booking'))}</option>
									${(catalog.employees || []).map((e) => `<option value="${esc(e.id)}">${esc(e.first_name)} ${esc(e.last_name)}</option>`).join('')}
								</select>
							</div>
							<div class="cf-admin-field">
								<label>${esc(__('Date', 'chronoforge-booking'))}</label>
								<input type="date" class="cf-admin-input" id="cf-adm-date" value="${esc(new Date(Date.now() + 86400000).toISOString().split('T')[0])}" />
							</div>
							<div class="cf-admin-field">
								<label>${esc(__('Start Time', 'chronoforge-booking'))}</label>
								<input type="time" class="cf-admin-input" id="cf-adm-time" value="11:00" />
							</div>
							<div class="cf-admin-field">
								<label>${esc(__('Client Full Name *', 'chronoforge-booking'))}</label>
								<input type="text" class="cf-admin-input" id="cf-adm-fname" placeholder="${esc(__('Jordan Vance', 'chronoforge-booking'))}" />
							</div>
							<div class="cf-admin-field">
								<label>${esc(__('Client Email *', 'chronoforge-booking'))}</label>
								<input type="email" class="cf-admin-input" id="cf-adm-email" placeholder="${esc(__('jordan@example.com', 'chronoforge-booking'))}" />
							</div>
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-adm-create-appt-btn">${esc(__('+ Create Booking', 'chronoforge-booking'))}</button>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header">
							<h3 class="cf-panel-title">All Scheduled Appointments (${list.length})</h3>
						</div>
						<table class="cf-table">
							<thead>
								<tr>
									<th>${esc(__('Code', 'chronoforge-booking'))}</th>
									<th>${esc(__('Date & Time', 'chronoforge-booking'))}</th>
									<th>${esc(__('Client', 'chronoforge-booking'))}</th>
									<th>${esc(__('Service & Specialist', 'chronoforge-booking'))}</th>
									<th>${esc(__('Total / Paid', 'chronoforge-booking'))}</th>
									<th>${esc(__('Payment', 'chronoforge-booking'))}</th>
									<th>${esc(__('Status', 'chronoforge-booking'))}</th>
									<th>${esc(__('Actions', 'chronoforge-booking'))}</th>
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
											<td><span class="cf-status-pill cf-status-${esc(a.payment_status)}">${esc(a.payment_method)} • ${esc(String(a.payment_status).replace(/_/g, ' '))}</span></td>
											<td>${statusPill(a.status)}</td>
											<td>
												<select class="cf-admin-select cf-appt-status-sel" data-id="${esc(a.id)}" style="padding:5px 8px;font-size:12px;">
													${a.status === 'pending' ? '<option value="pending" selected disabled>' + esc(__('Awaiting payment', 'chronoforge-booking')) + '</option>' : ''}
													<option value="confirmed" ${a.status === 'confirmed' ? 'selected' : ''}>${esc(__('Confirmed', 'chronoforge-booking'))}</option>
												<option value="completed" ${a.status === 'completed' ? 'selected' : ''}>${esc(__('Completed', 'chronoforge-booking'))}</option>
												<option value="no_show" ${a.status === 'no_show' ? 'selected' : ''}>${esc(__('No-Show', 'chronoforge-booking'))}</option>
												<option value="cancelled" ${a.status === 'cancelled' ? 'selected' : ''}>Cancelled (Auto-Waitlist)</option>
											</select>
												${a.payment_status !== 'paid' && a.payment_status !== 'refunded' && a.status !== 'cancelled' && Number(a.total_amount) > Number(a.paid_amount) ? `<button type="button" class="cf-admin-btn cf-admin-btn-ghost cf-mark-paid-btn" data-id="${esc(a.id)}" title="${esc(__('Record the remaining balance as paid on site', 'chronoforge-booking'))}" style="padding:5px 9px;font-size:11px;margin-top:4px;">${esc(__('Mark Balance Paid', 'chronoforge-booking'))}</button>` : ''}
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
							<h1>${esc(__('Services, Buffers, Deposits & Add-On Extras', 'chronoforge-booking'))}</h1>
							<p class="cf-admin-topbar-sub">${esc(__('Configure service durations, prep buffers, partial deposit rules, and optional add-ons.', 'chronoforge-booking'))}</p>
						</div>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">${esc(__('Create New Bookable Service', 'chronoforge-booking'))}</h3></div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>${esc(__('Service Title *', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-srv-name" placeholder="${esc(__('Executive Strategy Consultation', 'chronoforge-booking'))}" /></div>
							<div class="cf-admin-field">
								<label>${esc(__('Category', 'chronoforge-booking'))}</label>
								<select class="cf-admin-select" id="cf-srv-cat">
									${categories.map((c) => `<option value="${esc(c.id)}">${esc(c.name)}</option>`).join('')}
								</select>
							</div>
							<div class="cf-admin-field"><label>Duration (Mins)</label><input type="number" class="cf-admin-input" id="cf-srv-dur" value="60" /></div>
							<div class="cf-admin-field"><label>Buffer After (Mins)</label><input type="number" class="cf-admin-input" id="cf-srv-buf" value="15" /></div>
							<div class="cf-admin-field"><label>Price (${esc(cfg.currencySymbol)})</label><input type="number" step="0.01" class="cf-admin-input" id="cf-srv-price" value="150" /></div>
							<div class="cf-admin-field">
								<label>${esc(__('Deposit Rule', 'chronoforge-booking'))}</label>
								<select class="cf-admin-select" id="cf-srv-deptype">
									<option value="none">No Deposit (Full Amount)</option>
									<option value="percentage">Percentage (%) Deposit</option>
									<option value="fixed">${esc(__('Fixed Deposit Amount', 'chronoforge-booking'))}</option>
								</select>
							</div>
							<div class="cf-admin-field"><label>${esc(__('Deposit Value', 'chronoforge-booking'))}</label><input type="number" step="0.01" class="cf-admin-input" id="cf-srv-depval" value="30" /></div>
							<div class="cf-admin-field"><label>${esc(__('Max Group Capacity', 'chronoforge-booking'))}</label><input type="number" class="cf-admin-input" id="cf-srv-cap" value="1" /></div>
						</div>
						<div class="cf-admin-field"><label>${esc(__('Service Description', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-srv-desc" placeholder="${esc(__('Describe deliverables and session format...', 'chronoforge-booking'))}" /></div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-save-srv-btn">${esc(__('+ Publish Service', 'chronoforge-booking'))}</button>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Active Services (${services.length})</h3></div>
						<table class="cf-table">
							<thead>
								<tr>
									<th>${esc(__('ID', 'chronoforge-booking'))}</th>
									<th>${esc(__('Service Name', 'chronoforge-booking'))}</th>
									<th>${esc(__('Duration & Buffer', 'chronoforge-booking'))}</th>
									<th>${esc(__('Price', 'chronoforge-booking'))}</th>
									<th>${esc(__('Deposit Rule', 'chronoforge-booking'))}</th>
									<th>${esc(__('Capacity', 'chronoforge-booking'))}</th>
									<th>${esc(__('Action', 'chronoforge-booking'))}</th>
								</tr>
							</thead>
							<tbody>
								${services.map((s) => `
									<tr>
										<td>#${esc(s.id)}</td>
										<td><strong>${esc(s.name)}</strong><br/><small style="color:#64748b;">${esc(s.description)}</small></td>
										<td>${esc(s.duration)}m (+${esc(s.buffer_after)}m buffer)</td>
										<td><strong>${money(s.price)}</strong></td>
										<td>${s.deposit_type === 'none' ? __('Full Payment', 'chronoforge-booking') : `${esc(s.deposit_type)}: ${esc(s.deposit_amount)}`}</td>
										<td>${esc(s.max_capacity)} guest(s)</td>
										<td><button type="button" class="cf-admin-btn cf-admin-btn-danger cf-del-srv-btn" data-id="${esc(s.id)}" style="padding:5px 10px;font-size:12px;">${esc(__('Delete', 'chronoforge-booking'))}</button></td>
									</tr>
								`).join('')}
							</tbody>
						</table>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Service Extras & Add-Ons (${extras.length})</h3></div>
						<div class="cf-admin-form-grid" style="margin-bottom:12px;">
							<div class="cf-admin-field">
								<label>${esc(__('Attach to Service', 'chronoforge-booking'))}</label>
								<select class="cf-admin-select" id="cf-ext-srv">
									${services.map((s) => `<option value="${esc(s.id)}">${esc(s.name)}</option>`).join('')}
								</select>
							</div>
							<div class="cf-admin-field"><label>${esc(__('Extra Title', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-ext-name" placeholder="${esc(__('Priority Action Roadmap (+15m)', 'chronoforge-booking'))}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Extra Price', 'chronoforge-booking'))}</label><input type="number" step="0.01" class="cf-admin-input" id="cf-ext-price" value="35" /></div>
							<div class="cf-admin-field"><label>Extra Duration (Mins)</label><input type="number" class="cf-admin-input" id="cf-ext-dur" value="15" /></div>
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-save-ext-btn">${esc(__('+ Add Service Extra', 'chronoforge-booking'))}</button>
					</div>
				`;
			} else if (activeTab === 'employees') {
				const empData = await api('/admin/employees');
				const employees = empData.employees || [];
				const editing = employees.find((e) => Number(e.id) === Number(editingEmpId));

				mainHtml = `
					<div class="cf-admin-topbar">
						<div>
							<h1>${esc(__('Specialists, Staff Roster & Shift Schedules', 'chronoforge-booking'))}</h1>
							<p class="cf-admin-topbar-sub">${esc(__('Manage practitioner profiles, working shift hours, break windows, and front-end portal access.', 'chronoforge-booking'))}</p>
						</div>
					</div>
					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">${esc(__('Add New Specialist / Staff Member', 'chronoforge-booking'))}</h3></div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>${esc(__('First Name *', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-emp-fname" placeholder="${esc(__('Dr. Liam', 'chronoforge-booking'))}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Last Name *', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-emp-lname" placeholder="${esc(__('Chen', 'chronoforge-booking'))}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Email *', 'chronoforge-booking'))}</label><input type="email" class="cf-admin-input" id="cf-emp-email" placeholder="${esc(__('liam@laraibshahzad.com', 'chronoforge-booking'))}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Role / Title', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-emp-title" placeholder="${esc(__('Principal Specialist', 'chronoforge-booking'))}" /></div>
							<div class="cf-admin-field"><label>Shift Start (Mon–Sat)</label><input type="time" class="cf-admin-input" id="cf-emp-start" value="09:00" /></div>
							<div class="cf-admin-field"><label>Shift End (Mon–Sat)</label><input type="time" class="cf-admin-input" id="cf-emp-end" value="18:00" /></div>
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-save-emp-btn">${esc(__('+ Save Staff Member', 'chronoforge-booking'))}</button>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Active Staff Roster (${employees.length})</h3></div>
						<table class="cf-table">
							<thead>
								<tr>
									<th>${esc(__('ID', 'chronoforge-booking'))}</th>
									<th>${esc(__('Specialist & Role', 'chronoforge-booking'))}</th>
									<th>${esc(__('Email', 'chronoforge-booking'))}</th>
										<th>${esc(__('Weekly Working Hours', 'chronoforge-booking'))}</th>
										<th>${esc(__('Staff Portal', 'chronoforge-booking'))}</th>
										<th>${esc(__('Status', 'chronoforge-booking'))}</th>
										<th>${esc(__('Action', 'chronoforge-booking'))}</th>
								</tr>
							</thead>
							<tbody>
								${employees.map((e) => {
									return `
										<tr>
											<td>#${esc(e.id)}</td>
											<td><strong>${esc(e.first_name)} ${esc(e.last_name)}</strong><br/><small style="color:#64748b;">${esc(e.title)}</small></td>
											<td>${esc(e.email)}</td>
											<td><small>${esc(scheduleSummary(e.schedules))}</small></td>
											<td>${e.portal_link ? `<button type="button" class="cf-admin-btn cf-admin-btn-ghost cf-copy-link-btn" data-link="${esc(e.portal_link)}" style="padding:5px 10px;font-size:12px;">${esc(__('Copy private link', 'chronoforge-booking'))}</button>` : '<small style="color:#64748b;">' + esc(__('Set the Staff Portal page URL in Settings', 'chronoforge-booking')) + '</small>'}</td>
											<td>${statusPill(e.status)}</td>
											<td style="white-space:nowrap;"><button type="button" class="cf-admin-btn cf-admin-btn-ghost cf-edit-emp-btn" data-id="${esc(e.id)}" style="padding:5px 10px;font-size:12px;">${esc(__('Edit schedule', 'chronoforge-booking'))}</button> <button type="button" class="cf-admin-btn cf-admin-btn-danger cf-del-emp-btn" data-id="${esc(e.id)}" style="padding:5px 10px;font-size:12px;">${esc(__('Remove', 'chronoforge-booking'))}</button></td>
										</tr>
									`;
								}).join('')}
							</tbody>
						</table>
					</div>
					${editing ? staffEditor(editing, empData.services, empData.days_off) : ''}
					<div class="cf-panel" id="cf-company-holidays">
						<div class="cf-panel-header"><h3 class="cf-panel-title">${esc(__('Company holidays & closures', 'chronoforge-booking'))}</h3></div>
						<p class="cf-admin-muted">${esc(__('Nobody can be booked on these days. Use "Repeat every year" for fixed public holidays.', 'chronoforge-booking'))}</p>
						${daysOffRows(empData.days_off, 0)}
						${dayOffForm(0)}
					</div>
				`;
			} else if (activeTab === 'events') {
				const evData = await api('/admin/events');
				const events = evData.events || [];

				mainHtml = `
					<div class="cf-admin-topbar">
						<div>
							<h1>${esc(__('Events, Seminars & Multi-Seat Workshops', 'chronoforge-booking'))}</h1>
							<p class="cf-admin-topbar-sub">${esc(__('Manage ticketed group workshops, live seat capacity counters, and event schedules.', 'chronoforge-booking'))}</p>
						</div>
					</div>
					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">${esc(__('Publish New Workshop / Event', 'chronoforge-booking'))}</h3></div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>${esc(__('Event Title *', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-ev-title" placeholder="${esc(__('Executive Systems Masterclass', 'chronoforge-booking'))}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Event Date', 'chronoforge-booking'))}</label><input type="date" class="cf-admin-input" id="cf-ev-date" value="${esc(new Date(Date.now() + 86400000 * 7).toISOString().split('T')[0])}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Start Time', 'chronoforge-booking'))}</label><input type="time" class="cf-admin-input" id="cf-ev-start" value="14:00" /></div>
							<div class="cf-admin-field"><label>${esc(__('End Time', 'chronoforge-booking'))}</label><input type="time" class="cf-admin-input" id="cf-ev-end" value="17:00" /></div>
							<div class="cf-admin-field"><label>${esc(__('Ticket Price', 'chronoforge-booking'))}</label><input type="number" step="0.01" class="cf-admin-input" id="cf-ev-price" value="79" /></div>
							<div class="cf-admin-field"><label>${esc(__('Max Seat Capacity', 'chronoforge-booking'))}</label><input type="number" class="cf-admin-input" id="cf-ev-cap" value="30" /></div>
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-save-ev-btn">${esc(__('+ Publish Event', 'chronoforge-booking'))}</button>
					</div>

					<div class="cf-panel">
						<table class="cf-table">
							<thead>
								<tr>
									<th>${esc(__('Event Title', 'chronoforge-booking'))}</th>
									<th>${esc(__('Date & Time', 'chronoforge-booking'))}</th>
									<th>${esc(__('Ticket Price', 'chronoforge-booking'))}</th>
									<th>${esc(__('Seats Reserved', 'chronoforge-booking'))}</th>
									<th>${esc(__('Status', 'chronoforge-booking'))}</th>
									<th>${esc(__('Actions', 'chronoforge-booking'))}</th>
								</tr>
							</thead>
							<tbody>
								${events.map((ev) => {
									const attendees = (ev.attendees || []).filter((a) => a.status !== 'cancelled');
									return `
										<tr>
											<td><strong>${esc(ev.title)}</strong></td>
											<td>${esc(ev.event_date)} • ${esc(String(ev.start_time).slice(0, 5))}</td>
											<td><strong>${money(ev.price)}</strong></td>
											<td>${esc(ev.booked_count)} / ${esc(ev.max_capacity)} seats</td>
											<td>${statusPill(ev.status)}</td>
											<td style="white-space:nowrap;">
												<button type="button" class="cf-admin-btn cf-admin-btn-ghost cf-toggle-att-btn" data-id="${esc(ev.id)}" style="padding:5px 10px;font-size:12px;">Attendees (${attendees.length})</button>
												<button type="button" class="cf-admin-btn cf-admin-btn-danger cf-del-ev-btn" data-id="${esc(ev.id)}" style="padding:5px 10px;font-size:12px;">${esc(__('Delete', 'chronoforge-booking'))}</button>
											</td>
										</tr>
										<tr class="cf-att-row" data-att-for="${esc(ev.id)}" style="display:none;">
											<td colspan="6">
												${attendees.length === 0 ? '<small style="color:#64748b;">' + esc(__('No attendees yet.', 'chronoforge-booking')) + '</small>' : `
													<table class="cf-table" style="margin:0;">
														<thead><tr><th>${esc(__('Ticket', 'chronoforge-booking'))}</th><th>${esc(__('Attendee', 'chronoforge-booking'))}</th><th>${esc(__('Seats', 'chronoforge-booking'))}</th><th>${esc(__('Paid', 'chronoforge-booking'))}</th><th>${esc(__('Payment', 'chronoforge-booking'))}</th><th>${esc(__('Status', 'chronoforge-booking'))}</th></tr></thead>
														<tbody>
															${attendees.map((a) => `
																<tr>
																	<td><code>${esc(a.ticket_code)}</code></td>
																	<td>${esc(a.attendee_name)}<br/><small>${esc(a.attendee_email)}</small></td>
																	<td>${esc(a.tickets)}</td>
																	<td>${money(a.paid_amount)} / ${money(a.total_amount)}</td>
																	<td>${esc(a.payment_method)} • ${esc(a.payment_status)}</td>
																	<td>${statusPill(a.status)}</td>
																</tr>
															`).join('')}
														</tbody>
													</table>
												`}
											</td>
										</tr>
									`;
								}).join('')}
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
							<p class="cf-admin-topbar-sub">${esc(__('Client contact profiles, timezone preferences, lifetime spend, and attendance history.', 'chronoforge-booking'))}</p>
						</div>
					</div>
					<div class="cf-panel">
						<table class="cf-table">
							<thead>
								<tr>
									<th>${esc(__('Client Name', 'chronoforge-booking'))}</th>
									<th>${esc(__('Email & Phone', 'chronoforge-booking'))}</th>
									<th>${esc(__('Timezone', 'chronoforge-booking'))}</th>
									<th>${esc(__('Total Bookings', 'chronoforge-booking'))}</th>
									<th>${esc(__('Lifetime Value', 'chronoforge-booking'))}</th>
									<th>${esc(__('No-Shows', 'chronoforge-booking'))}</th>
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
							<h1>${esc(__('Promotional Coupons & Financial Ledger', 'chronoforge-booking'))}</h1>
							<p class="cf-admin-topbar-sub">${esc(__('Manage discount promo codes and audit Stripe, PayPal, and On-Site transactions.', 'chronoforge-booking'))}</p>
						</div>
					</div>
					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">${esc(__('Create Discount Coupon Code', 'chronoforge-booking'))}</h3></div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>${esc(__('Coupon Code', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-cp-code" placeholder="${esc(__('SUMMER25', 'chronoforge-booking'))}" /></div>
							<div class="cf-admin-field">
								<label>${esc(__('Discount Type', 'chronoforge-booking'))}</label>
								<select class="cf-admin-select" id="cf-cp-type">
									<option value="percentage">Percentage (%)</option>
									<option value="fixed">${esc(__('Fixed Amount', 'chronoforge-booking'))}</option>
								</select>
							</div>
							<div class="cf-admin-field"><label>${esc(__('Discount Value', 'chronoforge-booking'))}</label><input type="number" class="cf-admin-input" id="cf-cp-val" value="25" /></div>
							<div class="cf-admin-field"><label>${esc(__('Max Uses', 'chronoforge-booking'))}</label><input type="number" class="cf-admin-input" id="cf-cp-max" value="200" /></div>
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-save-cp-btn">${esc(__('+ Save Coupon', 'chronoforge-booking'))}</button>
						<table class="cf-table" style="margin-top:16px;">
							<thead><tr><th>${esc(__('Code', 'chronoforge-booking'))}</th><th>${esc(__('Discount', 'chronoforge-booking'))}</th><th>${esc(__('Redemptions', 'chronoforge-booking'))}</th><th>${esc(__('Status', 'chronoforge-booking'))}</th></tr></thead>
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
						<div class="cf-panel-header"><h3 class="cf-panel-title">${esc(__('Stripe, PayPal & On-Site Transactions Ledger', 'chronoforge-booking'))}</h3></div>
						<table class="cf-table">
							<thead><tr><th>${esc(__('ID', 'chronoforge-booking'))}</th><th>${esc(__('Reference', 'chronoforge-booking'))}</th><th>${esc(__('Customer', 'chronoforge-booking'))}</th><th>${esc(__('Gateway', 'chronoforge-booking'))}</th><th>${esc(__('Transaction ID', 'chronoforge-booking'))}</th><th>${esc(__('Amount', 'chronoforge-booking'))}</th><th>${esc(__('Refunded', 'chronoforge-booking'))}</th><th>${esc(__('Status', 'chronoforge-booking'))}</th><th>${esc(__('Date', 'chronoforge-booking'))}</th><th></th></tr></thead>
							<tbody>
								${(payData.payments || []).map((p) => {
									const refundable = (p.status === 'completed' || p.status === 'partially_refunded') && (p.gateway === 'stripe' || p.gateway === 'paypal') && Number(p.amount) > Number(p.refunded_amount || 0);
									return `
										<tr>
											<td>#${esc(p.id)}</td>
											<td><strong style="font-family:'JetBrains Mono',monospace;">${esc(p.reference || p.booking_code || '—')}</strong><br/><small style="color:#64748b;">${esc(String(p.payment_type || '').replace(/_/g, ' '))}</small></td>
											<td>${esc(p.customer_name || 'Guest')}<br/><small>${esc(p.customer_email || '')}</small></td>
											<td><strong>${esc(String(p.gateway || '').toUpperCase())}</strong></td>
											<td><code>${esc(p.transaction_id || '—')}</code></td>
											<td><strong>${money(p.amount)}</strong></td>
											<td>${Number(p.refunded_amount) > 0 ? money(p.refunded_amount) : '—'}</td>
											<td>${statusPill(p.status)}</td>
											<td><small>${esc(p.created_at || '')}</small></td>
											<td>${refundable ? `<button type="button" class="cf-admin-btn cf-admin-btn-ghost cf-refund-btn" data-id="${esc(p.id)}" data-max="${esc((Number(p.amount) - Number(p.refunded_amount || 0)).toFixed(2))}" style="padding:5px 10px;font-size:12px;">${esc(__('Refund', 'chronoforge-booking'))}</button>` : ''}</td>
										</tr>
									`;
								}).join('')}
							</tbody>
						</table>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">Waitlist (${(payData.waitlist || []).length})</h3></div>
						<table class="cf-table">
							<thead><tr><th>${esc(__('Name', 'chronoforge-booking'))}</th><th>${esc(__('Email', 'chronoforge-booking'))}</th><th>${esc(__('Service', 'chronoforge-booking'))}</th><th>${esc(__('Desired Date', 'chronoforge-booking'))}</th><th>${esc(__('Status', 'chronoforge-booking'))}</th></tr></thead>
							<tbody>
								${(payData.waitlist || []).map((w) => `
									<tr>
										<td>${esc(w.customer_name)}</td>
										<td>${esc(w.customer_email)}</td>
										<td>${esc(w.service_name || (w.event_id ? __('Event #', 'chronoforge-booking') + w.event_id : '—'))}</td>
										<td>${esc(w.desired_date)}</td>
										<td>${statusPill(w.status)}</td>
									</tr>
								`).join('')}
							</tbody>
						</table>
					</div>
				`;
} else if (activeTab === 'settings') {
				const sRes = await api('/admin/settings');
				window.cfEmailTemplates = sRes.email_templates || {};
				emailTplCache = null;
				const s = sRes.settings || {};
				const ready = sRes.gateways || {};
				const hooks = sRes.webhooks || {};
				const toggle = (id, on, label) => `
					<label class="cf-admin-toggle" style="display:inline-flex;align-items:center;gap:8px;font-weight:600;font-size:13px;cursor:pointer;">
						<input type="checkbox" id="${id}" ${Number(on) ? 'checked' : ''} /> ${esc(label)}
					</label>`;
				const readyPill = (g, enabled) => Number(enabled)
					? (ready[g] ? '<span class="cf-status-pill cf-status-confirmed">' + esc(__('Active', 'chronoforge-booking')) + '</span>' : '<span class="cf-status-pill cf-status-pending">' + esc(__('Enabled, keys missing', 'chronoforge-booking')) + '</span>')
					: '<span class="cf-status-pill cf-status-cancelled">' + esc(__('Off', 'chronoforge-booking')) + '</span>';

				mainHtml = `
					<div class="cf-admin-topbar">
						<div>
							<h1>${esc(__('Settings & Payment Gateways', 'chronoforge-booking'))}</h1>
							<p class="cf-admin-topbar-sub">${esc(__('Customers pay you directly through your own Stripe and PayPal accounts, with no extra platform fees.', 'chronoforge-booking'))}</p>
						</div>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">${esc(__('Business & Brand', 'chronoforge-booking'))}</h3></div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>${esc(__('Business Name', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-set-bname" value="${esc(s.business_name)}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Notification Email', 'chronoforge-booking'))}</label><input type="email" class="cf-admin-input" id="cf-set-bemail" value="${esc(s.business_email)}" /></div>
							<div class="cf-admin-field"><label>Currency Code (ISO, e.g. USD, EUR, GBP, PKR, AED)</label><input type="text" maxlength="3" class="cf-admin-input" id="cf-set-curr" value="${esc(s.currency)}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Currency Symbol', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-set-sym" value="${esc(s.currency_symbol)}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Brand Accent Color', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-set-accent" value="${esc(s.accent_color)}" /></div>
							<div class="cf-admin-field"><label>Outgoing Webhook URL (n8n / Make / Zapier)</label><input type="url" class="cf-admin-input" id="cf-set-webhook" value="${esc(s.outgoing_webhook_url)}" placeholder="${esc(__('https://...', 'chronoforge-booking'))}" /></div>
						</div>
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header"><h3 class="cf-panel-title">${esc(__('Booking Rules & Pages', 'chronoforge-booking'))}</h3></div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>${esc(__('Hold unpaid online bookings for (minutes, 30 to 1380)', 'chronoforge-booking'))}</label><input type="number" min="30" max="1380" class="cf-admin-input" id="cf-set-hold" value="${esc(s.payment_hold_minutes)}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Customers can cancel or reschedule up to (hours before)', 'chronoforge-booking'))}</label><input type="number" min="0" class="cf-admin-input" id="cf-set-notice" value="${esc(s.min_Cancel_notice_hours)}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Minimum notice for new bookings (minutes)', 'chronoforge-booking'))}</label><input type="number" min="0" class="cf-admin-input" id="cf-set-lead" value="${esc(s.min_lead_minutes)}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Customers can book up to (days ahead)', 'chronoforge-booking'))}</label><input type="number" min="1" max="730" class="cf-admin-input" id="cf-set-advance" value="${esc(s.max_advance_days)}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Anti-spam: bookings per visitor per hour (0 = off)', 'chronoforge-booking'))}</label><input type="number" min="0" class="cf-admin-input" id="cf-set-rate" value="${esc(s.rate_limit_per_hour)}" /></div>
							<div class="cf-admin-field"><label>Customer Portal page URL ([chronoforge_customer_portal])</label><input type="url" class="cf-admin-input" id="cf-set-cportal" value="${esc(s.customer_portal_url)}" placeholder="${esc(__('https://your-site.com/manage-booking/', 'chronoforge-booking'))}" /></div>
							<div class="cf-admin-field"><label>Staff Portal page URL ([chronoforge_staff_portal])</label><input type="url" class="cf-admin-input" id="cf-set-sportal" value="${esc(s.staff_portal_url)}" placeholder="${esc(__('https://your-site.com/staff/', 'chronoforge-booking'))}" /></div>
						</div>
						${toggle('cf-set-adminmail', s.admin_notifications, __('Email me when a booking is made or a payment needs review', 'chronoforge-booking'))}
					</div>

					<div class="cf-panel" id="cf-gw-stripe">
						<div class="cf-panel-header">
							<h3 class="cf-panel-title">Stripe ${readyPill('stripe', s.stripe_enabled)}</h3>
							${toggle('cf-set-sen', s.stripe_enabled, __('Accept card payments with Stripe', 'chronoforge-booking'))}
						</div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>Publishable Key (pk_test_… / pk_live_…)</label><input type="text" class="cf-admin-input" id="cf-set-spk" value="${esc(s.stripe_publishable_key)}" /></div>
							<div class="cf-admin-field"><label>Secret Key (sk_test_… / sk_live_… or restricted rk_…)</label><input type="password" autocomplete="new-password" class="cf-admin-input" id="cf-set-ssk" value="${esc(s.stripe_secret_key)}" /></div>
							<div class="cf-admin-field"><label>Webhook Signing Secret (whsec_…)</label><input type="password" autocomplete="new-password" class="cf-admin-input" id="cf-set-swh" value="${esc(s.stripe_webhook_secret)}" /></div>
						</div>
						<div style="font-size:12.5px;color:#475569;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;margin:8px 0 12px 0;">
							<strong>${esc(__('Webhook setup:', 'chronoforge-booking'))}</strong> in Stripe Dashboard → Developers → Webhooks, add the endpoint
							<code style="user-select:all;">${esc(hooks.stripe || '')}</code> and select the events
							<code>${esc(__('checkout.session.completed', 'chronoforge-booking'))}</code>, <code>${esc(__('checkout.session.async_payment_succeeded', 'chronoforge-booking'))}</code>,
							<code>${esc(__('checkout.session.async_payment_failed', 'chronoforge-booking'))}</code>, <code>${esc(__('checkout.session.expired', 'chronoforge-booking'))}</code> ${esc(__('and', 'chronoforge-booking'))} <code>${esc(__('charge.refunded', 'chronoforge-booking'))}</code>.
							Then paste its signing secret above.
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-ghost cf-test-gw-btn" data-gateway="stripe">${esc(__('Test Stripe Connection', 'chronoforge-booking'))}</button>
					</div>

					<div class="cf-panel" id="cf-gw-paypal">
						<div class="cf-panel-header">
							<h3 class="cf-panel-title">PayPal ${readyPill('paypal', s.paypal_enabled)}</h3>
							${toggle('cf-set-pen', s.paypal_enabled, __('Accept PayPal payments', 'chronoforge-booking'))}
						</div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field">
								<label>${esc(__('Environment', 'chronoforge-booking'))}</label>
								<select class="cf-admin-select" id="cf-set-ppmode">
									<option value="sandbox" ${s.paypal_mode === 'sandbox' ? 'selected' : ''}>Sandbox (testing)</option>
									<option value="live" ${s.paypal_mode === 'live' ? 'selected' : ''}>${esc(__('Live', 'chronoforge-booking'))}</option>
								</select>
							</div>
							<div class="cf-admin-field"><label>${esc(__('Client ID', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-set-ppid" value="${esc(s.paypal_client_id)}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Client Secret', 'chronoforge-booking'))}</label><input type="password" autocomplete="new-password" class="cf-admin-input" id="cf-set-ppsec" value="${esc(s.paypal_client_secret)}" /></div>
							<div class="cf-admin-field"><label>${esc(__('Webhook ID', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-set-ppwh" value="${esc(s.paypal_webhook_id)}" placeholder="${esc(__('e.g. 8PT597110X687430LKGECATA', 'chronoforge-booking'))}" /></div>
						</div>
						<div style="font-size:12.5px;color:#475569;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;margin:8px 0 12px 0;">
							<strong>${esc(__('Webhook setup:', 'chronoforge-booking'))}</strong> in the PayPal Developer Dashboard → your app → Webhooks, add
							<code style="user-select:all;">${esc(hooks.paypal || '')}</code> with the events
							<code>${esc(__('CHECKOUT.ORDER.APPROVED', 'chronoforge-booking'))}</code>, <code>${esc(__('PAYMENT.CAPTURE.COMPLETED', 'chronoforge-booking'))}</code>, <code>${esc(__('PAYMENT.CAPTURE.DENIED', 'chronoforge-booking'))}</code> ${esc(__('and', 'chronoforge-booking'))} <code>${esc(__('PAYMENT.CAPTURE.REFUNDED', 'chronoforge-booking'))}</code>,
							then copy the Webhook ID above.
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-ghost cf-test-gw-btn" data-gateway="paypal">${esc(__('Test PayPal Connection', 'chronoforge-booking'))}</button>
					</div>

					<div class="cf-panel" id="cf-gw-bank">
						<div class="cf-panel-header">
							<h3 class="cf-panel-title">${esc(__('Bank transfer', 'chronoforge-booking'))} ${readyPill('bank', s.bank_enabled)}</h3>
							${toggle('cf-set-ben', s.bank_enabled, __('Let customers book now and pay by bank transfer', 'chronoforge-booking'))}
						</div>
						<div class="cf-admin-form-grid">
							<div class="cf-admin-field"><label>${esc(__('Name shown at checkout', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-set-btitle" value="${esc(s.bank_title)}" /></div>
							<div class="cf-admin-field" style="grid-column:1/-1;"><label>${esc(__('Bank details (account name, IBAN / account number, bank, branch)', 'chronoforge-booking'))}</label><textarea class="cf-admin-input" rows="4" id="cf-set-binstr">${esc(s.bank_instructions)}</textarea></div>
						</div>
						<p class="cf-admin-muted">${esc(__('Bookings are confirmed straight away with payment pending. Mark them paid from Appointments when the money arrives.', 'chronoforge-booking'))}</p>
					</div>

					<div class="cf-panel" id="cf-email-templates">
						<div class="cf-panel-header"><h3 class="cf-panel-title">${esc(__('Email templates', 'chronoforge-booking'))}</h3></div>
						${(() => {
							const tpls = sRes.email_templates || {};
							const keys = Object.keys(tpls);
							if (!keys.length) return '';
							if (!tpls[emailTplKey]) emailTplKey = keys[0];
							const t = tpls[emailTplKey];
							return `
								<div class="cf-admin-form-grid">
									<div class="cf-admin-field"><label>${esc(__('Email', 'chronoforge-booking'))}</label>
										<select class="cf-admin-select" id="cf-tpl-pick">${keys.map((k) => `<option value="${esc(k)}" ${k === emailTplKey ? 'selected' : ''}>${esc(tpls[k].label)}</option>`).join('')}</select>
									</div>
									<div class="cf-admin-field"><label><input type="checkbox" id="cf-tpl-enabled" ${t.enabled ? 'checked' : ''} /> ${esc(__('Send this email', 'chronoforge-booking'))}</label></div>
									<div class="cf-admin-field" style="grid-column:1/-1;"><label>${esc(__('Subject', 'chronoforge-booking'))}</label><input type="text" class="cf-admin-input" id="cf-tpl-subject" value="${esc(t.subject)}" /></div>
									<div class="cf-admin-field" style="grid-column:1/-1;"><label>${esc(__('Message', 'chronoforge-booking'))}</label><textarea class="cf-admin-input" rows="10" id="cf-tpl-body">${esc(t.body)}</textarea></div>
								</div>
								<p class="cf-admin-muted">${esc(__('Placeholders:', 'chronoforge-booking'))} ${(sRes.placeholders || []).map((p) => `<code>${esc(p)}</code>`).join(' ')}</p>
								<button type="button" class="cf-admin-btn cf-admin-btn-ghost" id="cf-tpl-reset">${esc(__('Restore default text', 'chronoforge-booking'))}</button>`;
						})()}
					</div>

					<div class="cf-panel">
						<div class="cf-panel-header">
							<h3 class="cf-panel-title">${esc(__('Pay at Venue', 'chronoforge-booking'))} ${readyPill('onsite', s.onsite_enabled)}</h3>
							${toggle('cf-set-oen', s.onsite_enabled, __('Let customers book now and pay in person', 'chronoforge-booking'))}
						</div>
						<button type="button" class="cf-admin-btn cf-admin-btn-primary" id="cf-save-settings-btn">${esc(__('Save All Settings', 'chronoforge-booking'))}</button>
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
								<p class="cf-brand-sub">${esc(__('Enterprise Booking v2.0', 'chronoforge-booking'))}</p>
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
						${flashMsg ? `<div class="cf-admin-flash cf-admin-flash-${esc(flashKind)}" role="${flashKind === 'error' ? 'alert' : 'status'}" style="padding:11px 16px;${flashKind === 'error' ? 'background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;' : 'background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;'}border-radius:10px;margin-bottom:18px;font-size:13px;font-weight:600;">${esc(flashMsg)}</div>` : ''}
					${mainHtml}
				</main>
			</div>
		`;

		bindAdminEvents();
		bindExtraAdminEvents();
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
				const fullName = root.querySelector('#cf-adm-fname').value.trim();
				const email = root.querySelector('#cf-adm-email').value.trim();
				if (!fullName || !email) {
					setFlash(__('Enter the client name and email address.', 'chronoforge-booking'), 'error');
					renderApp();
					return;
				}
				const parts = fullName.split(/\s+/);
				run(() => api('/admin/appointments', {
					method: 'POST',
					body: JSON.stringify({
						service_id: parseInt(root.querySelector('#cf-adm-srv').value, 10),
						employee_id: parseInt(root.querySelector('#cf-adm-emp').value, 10),
						booking_date: root.querySelector('#cf-adm-date').value,
						start_time: root.querySelector('#cf-adm-time').value,
						customer: { first_name: parts.shift(), last_name: parts.join(' '), email },
					}),
				}), (r) => `Appointment ${r.booking_code || ''} scheduled.`);
			});
		}

		root.querySelectorAll('.cf-appt-status-sel').forEach((sel) => {
			sel.addEventListener('change', () => {
				if (sel.value === 'cancelled' && !window.confirm(__('Cancel this appointment? The customer will be emailed.', 'chronoforge-booking'))) {
					renderApp();
					return;
				}
				run(() => api('/admin/appointments/status', {
					method: 'POST',
					body: JSON.stringify({ id: parseInt(sel.dataset.id, 10), status: sel.value }),
				}), __('Appointment status updated.', 'chronoforge-booking'));
			});
		});

		root.querySelectorAll('.cf-mark-paid-btn').forEach((btn) => {
			btn.addEventListener('click', () => {
				run(() => api('/admin/appointments/status', {
					method: 'POST',
					body: JSON.stringify({ id: parseInt(btn.dataset.id, 10), payment_status: 'paid' }),
				}), __('Balance recorded as paid on site.', 'chronoforge-booking'));
			});
		});

		const saveSrvBtn = root.querySelector('#cf-save-srv-btn');
		if (saveSrvBtn) {
			saveSrvBtn.addEventListener('click', () => {
				run(() => api('/admin/services', {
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
				}), __('New service published.', 'chronoforge-booking'));
			});
		}

		root.querySelectorAll('.cf-del-srv-btn').forEach((btn) => {
			btn.addEventListener('click', () => {
				if (!window.confirm(__('Delete this service?', 'chronoforge-booking'))) return;
				run(() => api('/admin/services?id=' + btn.dataset.id, { method: 'DELETE' }), __('Service removed.', 'chronoforge-booking'));
			});
		});

		const saveExtBtn = root.querySelector('#cf-save-ext-btn');
		if (saveExtBtn) {
			saveExtBtn.addEventListener('click', () => {
				run(() => api('/admin/extras', {
					method: 'POST',
					body: JSON.stringify({
						service_id: parseInt(root.querySelector('#cf-ext-srv').value, 10),
						name: root.querySelector('#cf-ext-name').value,
						price: parseFloat(root.querySelector('#cf-ext-price').value),
						duration: parseInt(root.querySelector('#cf-ext-dur').value, 10),
					}),
				}), __('Service extra added.', 'chronoforge-booking'));
			});
		}

		const saveEmpBtn = root.querySelector('#cf-save-emp-btn');
		if (saveEmpBtn) {
			saveEmpBtn.addEventListener('click', () => {
				run(() => api('/admin/employees', {
					method: 'POST',
					body: JSON.stringify({
						first_name: root.querySelector('#cf-emp-fname').value,
						last_name: root.querySelector('#cf-emp-lname').value,
						email: root.querySelector('#cf-emp-email').value,
						title: root.querySelector('#cf-emp-title').value,
						shift_start: root.querySelector('#cf-emp-start').value + ':00',
						shift_end: root.querySelector('#cf-emp-end').value + ':00',
					}),
				}), __('Specialist & shift schedule saved.', 'chronoforge-booking'));
			});
		}

		root.querySelectorAll('.cf-del-emp-btn').forEach((btn) => {
			btn.addEventListener('click', () => {
				if (!window.confirm(__('Remove this staff member?', 'chronoforge-booking'))) return;
				run(() => api('/admin/employees?id=' + btn.dataset.id, { method: 'DELETE' }), __('Specialist removed.', 'chronoforge-booking'));
			});
		});

		const saveEvBtn = root.querySelector('#cf-save-ev-btn');
		if (saveEvBtn) {
			saveEvBtn.addEventListener('click', () => {
				run(() => api('/admin/events', {
					method: 'POST',
					body: JSON.stringify({
						title: root.querySelector('#cf-ev-title').value,
						event_date: root.querySelector('#cf-ev-date').value,
						start_time: root.querySelector('#cf-ev-start').value + ':00',
						end_time: root.querySelector('#cf-ev-end').value + ':00',
						price: parseFloat(root.querySelector('#cf-ev-price').value),
						max_capacity: parseInt(root.querySelector('#cf-ev-cap').value, 10),
					}),
				}), __('Workshop published.', 'chronoforge-booking'));
			});
		}

		const saveCpBtn = root.querySelector('#cf-save-cp-btn');
		if (saveCpBtn) {
			saveCpBtn.addEventListener('click', () => {
				run(() => api('/admin/coupons', {
					method: 'POST',
					body: JSON.stringify({
						code: root.querySelector('#cf-cp-code').value,
						discount_type: root.querySelector('#cf-cp-type').value,
						discount_value: parseFloat(root.querySelector('#cf-cp-val').value),
						max_uses: parseInt(root.querySelector('#cf-cp-max').value, 10),
					}),
				}), __('Coupon code saved.', 'chronoforge-booking'));
			});
		}

		const saveSetBtn = root.querySelector('#cf-save-settings-btn');
		if (saveSetBtn) {
			saveSetBtn.addEventListener('click', () => {
				run(() => api('/admin/settings', {
					method: 'POST',
					body: JSON.stringify({
						business_name: root.querySelector('#cf-set-bname').value,
						business_email: root.querySelector('#cf-set-bemail').value,
						currency: root.querySelector('#cf-set-curr').value,
						currency_symbol: root.querySelector('#cf-set-sym').value,
						accent_color: root.querySelector('#cf-set-accent').value,
						outgoing_webhook_url: root.querySelector('#cf-set-webhook').value,
						payment_hold_minutes: parseInt(root.querySelector('#cf-set-hold').value, 10),
						min_Cancel_notice_hours: parseInt(root.querySelector('#cf-set-notice').value, 10),
						customer_portal_url: root.querySelector('#cf-set-cportal').value,
						staff_portal_url: root.querySelector('#cf-set-sportal').value,
						admin_notifications: root.querySelector('#cf-set-adminmail').checked ? 1 : 0,
						stripe_enabled: root.querySelector('#cf-set-sen').checked ? 1 : 0,
						paypal_enabled: root.querySelector('#cf-set-pen').checked ? 1 : 0,
						onsite_enabled: root.querySelector('#cf-set-oen').checked ? 1 : 0,
						paypal_webhook_id: root.querySelector('#cf-set-ppwh').value,
						stripe_publishable_key: root.querySelector('#cf-set-spk').value,
						stripe_secret_key: root.querySelector('#cf-set-ssk').value,
						stripe_webhook_secret: root.querySelector('#cf-set-swh').value,
						paypal_mode: root.querySelector('#cf-set-ppmode').value,
						paypal_client_id: root.querySelector('#cf-set-ppid').value,
						paypal_client_secret: root.querySelector('#cf-set-ppsec').value,
						min_lead_minutes: parseInt(root.querySelector('#cf-set-lead').value, 10) || 0,
						max_advance_days: parseInt(root.querySelector('#cf-set-advance').value, 10) || 90,
						rate_limit_per_hour: parseInt(root.querySelector('#cf-set-rate').value, 10) || 0,
						bank_enabled: root.querySelector('#cf-set-ben').checked ? 1 : 0,
						bank_title: root.querySelector('#cf-set-btitle').value,
						bank_instructions: root.querySelector('#cf-set-binstr').value,
						email_templates: collectEmailTemplate(),
					}),
				}), __('Settings saved.', 'chronoforge-booking'));
			});
		}
	}

	// The template being edited, merged with edits of other templates made before saving.
	function collectEmailTemplate() {
		const out = Object.assign({}, emailTplCache || {});
		const subj = root.querySelector('#cf-tpl-subject');
		if (subj) {
			out[emailTplKey] = {
				enabled: root.querySelector('#cf-tpl-enabled').checked ? 1 : 0,
				subject: subj.value,
				body: root.querySelector('#cf-tpl-body').value,
			};
		}
		// Unedited templates keep their stored state.
		Object.keys(window.cfEmailTemplates || {}).forEach((k) => {
			if (!out[k]) {
				const t = window.cfEmailTemplates[k];
				out[k] = { enabled: t.enabled ? 1 : 0, subject: t.subject, body: t.body };
			}
		});
		return out;
	}

	function bindStaffAndSetupEvents() {
		const demoBtn = root.querySelector('#cf-load-demo-btn');
		if (demoBtn) {
			demoBtn.addEventListener('click', () => {
				run(() => api('/admin/demo', { method: 'POST', body: '{}' }), (out) => out.message);
			});
		}

		root.querySelectorAll('.cf-edit-emp-btn').forEach((btn) => {
			btn.addEventListener('click', () => {
				editingEmpId = Number(btn.dataset.id);
				renderApp().then(() => {
					const ed = root.querySelector('#cf-emp-editor');
					if (ed && ed.scrollIntoView) ed.scrollIntoView({ behavior: 'smooth', block: 'start' });
				});
			});
		});
		const closeEd = root.querySelector('#cf-emp-editor-close');
		if (closeEd) closeEd.addEventListener('click', () => { editingEmpId = 0; renderApp(); });

		const saveEd = root.querySelector('#cf-ed-save');
		if (saveEd) {
			saveEd.addEventListener('click', () => {
				const ed = root.querySelector('#cf-emp-editor');
				const schedules = Array.from(ed.querySelectorAll('tr[data-day]')).map((tr) => ({
					day_of_week: Number(tr.dataset.day),
					is_working: tr.querySelector('[data-f="is_working"]').checked ? 1 : 0,
					start_time: tr.querySelector('[data-f="start_time"]').value,
					end_time: tr.querySelector('[data-f="end_time"]').value,
					break_start: tr.querySelector('[data-f="break_start"]').value,
					break_end: tr.querySelector('[data-f="break_end"]').value,
				}));
				run(() => api('/admin/employees', {
					method: 'POST',
					body: JSON.stringify({
						id: Number(ed.dataset.empId),
						first_name: root.querySelector('#cf-ed-fname').value,
						last_name: root.querySelector('#cf-ed-lname').value,
						email: root.querySelector('#cf-ed-email').value,
						phone: root.querySelector('#cf-ed-phone').value,
						title: root.querySelector('#cf-ed-title').value,
						status: root.querySelector('#cf-ed-status').value,
						service_ids: Array.from(ed.querySelectorAll('.cf-ed-srv:checked')).map((c) => Number(c.value)),
						schedules,
					}),
				}), __('Staff member saved.', 'chronoforge-booking'));
			});
		}

		root.querySelectorAll('.cf-add-dayoff-btn').forEach((btn) => {
			btn.addEventListener('click', () => {
				const form = root.querySelector(`[data-dayoff-form="${btn.dataset.emp}"]`);
				const from = form.querySelector('[data-dayoff-from]').value;
				run(() => api('/admin/days-off', {
					method: 'POST',
					body: JSON.stringify({
						employee_id: Number(btn.dataset.emp),
						date_from: from,
						date_to: form.querySelector('[data-dayoff-to]').value || from,
						note: form.querySelector('[data-dayoff-note]').value,
						repeat_yearly: form.querySelector('[data-dayoff-yearly]').checked ? 1 : 0,
					}),
				}), __('Days off saved.', 'chronoforge-booking'));
			});
		});
		root.querySelectorAll('.cf-del-dayoff-btn').forEach((btn) => {
			btn.addEventListener('click', () => {
				run(() => api('/admin/days-off?id=' + btn.dataset.id, { method: 'DELETE' }), __('Removed.', 'chronoforge-booking'));
			});
		});

		const tplPick = root.querySelector('#cf-tpl-pick');
		if (tplPick) {
			tplPick.addEventListener('change', () => {
				emailTplCache = collectEmailTemplate(); // keep unsaved edits of the previous template
				emailTplKey = tplPick.value;
				const cur = emailTplCache[emailTplKey] || {};
				root.querySelector('#cf-tpl-enabled').checked = cur.enabled === undefined ? true : !!Number(cur.enabled);
				root.querySelector('#cf-tpl-subject').value = cur.subject || '';
				root.querySelector('#cf-tpl-body').value = cur.body || '';
			});
		}
		const tplReset = root.querySelector('#cf-tpl-reset');
		if (tplReset) {
			tplReset.addEventListener('click', () => {
				const t = (window.cfEmailTemplates || {})[emailTplKey];
				if (!t) return;
				root.querySelector('#cf-tpl-subject').value = t.default_subject;
				root.querySelector('#cf-tpl-body').value = t.default_body;
			});
		}
	}

	function bindExtraAdminEvents() {
		bindStaffAndSetupEvents();
		root.querySelectorAll('.cf-test-gw-btn').forEach((btn) => {
			btn.addEventListener('click', async () => {
				btn.disabled = true;
				btn.textContent = 'Testing…';
				try {
					const r = await api('/admin/payments/test', { method: 'POST', body: JSON.stringify({ gateway: btn.dataset.gateway }) });
					setFlash(r.message, r.ok ? 'success' : 'error');
				} catch (e) {
					setFlash(e.message, 'error');
				}
				renderApp();
			});
		});

		root.querySelectorAll('.cf-refund-btn').forEach((btn) => {
			btn.addEventListener('click', () => {
				const max = btn.dataset.max;
				const input = window.prompt(`Refund amount (up to ${cfg.currencySymbol}${max}). Leave as is for a full refund:`, max);
				if (input === null) return;
				const amount = parseFloat(input);
				if (!(amount > 0)) {
					setFlash(__('Enter a refund amount greater than zero.', 'chronoforge-booking'), 'error');
					renderApp();
					return;
				}
				run(() => api('/admin/payments/refund', {
					method: 'POST',
					body: JSON.stringify({ payment_id: parseInt(btn.dataset.id, 10), amount }),
				}), (r) => `Refunded ${money(r.amount)} — it will appear on the customer's statement in a few days.`);
			});
		});

		root.querySelectorAll('.cf-copy-link-btn').forEach((btn) => {
			btn.addEventListener('click', async () => {
				try {
					await navigator.clipboard.writeText(btn.dataset.link);
					btn.textContent = 'Copied!';
				} catch (e) {
					window.prompt(__('Copy this private staff portal link:', 'chronoforge-booking'), btn.dataset.link);
				}
			});
		});

		root.querySelectorAll('.cf-toggle-att-btn').forEach((btn) => {
			btn.addEventListener('click', () => {
				const row = root.querySelector(`[data-att-for="${btn.dataset.id}"]`);
				if (row) row.style.display = row.style.display === 'none' ? '' : 'none';
			});
		});

		root.querySelectorAll('.cf-del-ev-btn').forEach((btn) => {
			btn.addEventListener('click', () => {
				if (!window.confirm(__('Delete this event? Existing tickets are kept in the payments ledger.', 'chronoforge-booking'))) return;
				run(() => api('/admin/events?id=' + btn.dataset.id, { method: 'DELETE' }), __('Event deleted.', 'chronoforge-booking'));
			});
		});
	}

	renderApp();
})();
