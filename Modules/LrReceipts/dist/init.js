const { Fragment: e, computed: t, createBlock: n, createCommentVNode: r, createElementBlock: i, createElementVNode: a, createSlots: o, createTextVNode: s, createVNode: c, defineComponent: l, effectScope: u, getCurrentInstance: d, getCurrentScope: f, h: p, hasInjectionContext: m, inject: h, isRef: g, normalizeClass: _, onMounted: v, onScopeDispose: y, openBlock: b, reactive: x, ref: S, renderList: C, renderSlot: w, resolveComponent: T, shallowRef: E, toDisplayString: D, toValue: O, unref: k, vModelText: A, vShow: j, watch: M, watchEffect: N, withCtx: P, withDirectives: F, withKeys: I, withModifiers: L } = window.__invoiceshelf_vue;
//#region resources/js/support/messages.ts
function R(e) {
	return e;
}
//#endregion
//#region resources/js/messages.ts
var z = R({
	lr_dispatch: {
		search: "Search by LR number, party, lorry number or invoice",
		search_placeholder: "LR number, party, lorry number or invoice",
		title: "Trip Board",
		subtitle: "Each LR moves on its own, from booking to settlement",
		back_to_lr_list: "Back to LR receipts",
		stage_BOOKED: "Booked",
		stage_IN_TRANSIT: "In transit",
		stage_DELIVERED: "Delivered",
		stage_SETTLED: "Settled",
		empty_stage: "Nothing here yet",
		days_in_stage: "{count} days",
		no_lorry: "No lorry yet",
		billed_on: "Billed on {receipt}",
		pod_uploaded: "POD approved",
		pod_pending: "POD awaiting review",
		pod_missing: "POD missing",
		flag_no_lorry: "No lorry yet",
		flag_pod_missing: "POD missing",
		flag_pod_review: "Review customer POD",
		flag_not_invoiced: "Not invoiced",
		flag_invoice_overdue: "Invoice overdue",
		flag_owner_due: "Pay owner",
		attention_only: "Needs attention only",
		attention_count: "{count} need attention",
		filter_clear: "Clear filters",
		showing: "Showing {shown} of {total}",
		load_failed: "Could not load the trip board",
		refresh: "Refresh",
		last_updated: "Updated {time}",
		explanation: "Authoritative LR execution, trips, collections and owner dues — stages always follow document facts.",
		loading: "Loading…",
		load_error: "Could not load the dispatch workspace",
		detail_error: "Could not load this LR workspace",
		save_error: "Could not save the follow-up",
		upload_error: "Could not upload the POD",
		prefill_error: "Could not prefill this document from the LR",
		save_view: "Save view",
		lr_number_search: "LR Number search",
		all_stages: "All stages",
		not_on_lorry_yet: "Lorry Receipt not linked",
		periods: {
			today: "Today",
			week: "This week",
			month: "This month",
			year: "This year"
		},
		print_manifest: "Print manifests",
		related_documents: "Related documents",
		edit_lr: "Edit LR",
		upload_pod: "Upload POD",
		next_action: "Next action",
		open_next_action: "Open next action",
		invoice_receipts: "Invoice Receipts",
		lorry_receipts: "Lorry Receipts",
		pod: "POD",
		not_invoiced: "Not invoiced",
		created: "Created",
		system: "System",
		assignee: "Assignee",
		due_date: "Follow-up due date",
		notes: "Operational notes",
		resolved: "Resolved",
		lrs: "LRs",
		views: {
			board: "Trip Board",
			trips: "Trips & Manifests",
			"track-live": "Track Live"
		},
		tabs: {
			overview: "Overview",
			documents: "Documents & POD",
			timeline: "Timeline",
			followup: "Follow-up"
		},
		stages: {
			BOOKED: "Booked",
			IN_TRANSIT: "In transit",
			DELIVERED: "Delivered",
			SETTLED: "Settled"
		},
		kpis: {
			total_lrs: "Total LRs",
			in_transit: "In transit",
			attention: "Needs attention",
			pod_missing: "POD missing",
			not_invoiced: "Not invoiced"
		},
		flags: {
			no_lorry: "Lorry Receipt not linked",
			pod_missing: "POD missing",
			pod_review: "POD awaiting review",
			not_invoiced: "Not invoiced",
			follow_up_overdue: "Follow-up overdue"
		},
		follow_up_due: "Follow-up due",
		actions: {
			assign_lorry: "Assign to a Lorry Receipt",
			upload_pod: "Upload signed POD",
			create_receipt: "Create Invoice Receipt",
			customer_payment: "Record customer payment",
			review_owner_bill: "Review owner bill",
			owner_payment: "Record owner payment",
			view_chain: "Open LR workspace"
		}
	},
	lr_tracking: {
		title: "Track Live",
		subtitle: "Latest phone-reported location for each active Lorry trip and its linked LRs.",
		updated: "Last refreshed {time}",
		devices: "Driver phones",
		device_explanation: "A tracking device is the driver’s Android or iPhone running Traccar Client (not Traccar Manager). Register each phone once, then reuse it for later trips.",
		start: "Start tracking",
		stop: "Stop tracking",
		stop_confirm: "Stop tracking this Lorry trip? Its route history will be retained.",
		summary: {
			active: "Tracked trips",
			live: "Live",
			delayed: "Delayed",
			stale: "Stale",
			offline: "Offline",
			untracked: "Untracked"
		},
		search: "Search LR, vehicle, driver or phone",
		status: "Tracking status",
		all_statuses: "All statuses",
		statuses: {
			LIVE: "Live",
			DELAYED: "Delayed",
			STALE: "Stale",
			OFFLINE: "Offline",
			WAITING: "Waiting",
			UNTRACKED: "Untracked"
		},
		trips: "Active trips",
		empty: "No trips match these filters.",
		no_position: "No position received from the assigned phone yet",
		not_started: "Tracking has not started. Choose the driver phone below.",
		no_driver: "No driver assigned",
		address_unavailable: "Address unavailable; use the GPS coordinates below",
		open_maps: "Open in Maps",
		osm_attribution: "Address © OpenStreetMap contributors",
		no_device: "No tracking device assigned",
		location: "Vehicle location",
		last_gps: "Last GPS fix",
		speed: "Speed",
		accuracy: "GPS accuracy",
		coordinates: "Coordinates",
		server_url: "Server URL",
		device_id: "Device ID",
		add_device: "Register a driver phone",
		device_label: "Device label",
		driver_name: "Driver name",
		driver_phone: "Driver phone",
		register: "Register device",
		setup_created: "Phone registered. Enter these exact values in Traccar Client on the driver’s phone.",
		setup_steps: "In Traccar Client, set Frequency to 30 seconds, allow precise and background location, then tap Start. Keep these values private.",
		device: "Driver phone (tracking device)",
		choose_device: "Choose the driver’s phone",
		change_phone: "Assigned driver phone",
		change_device_action: "Change phone",
		back_to_card: "Return to Lorry card",
		no_devices: "No driver phone is registered yet. Register the phone before starting trip tracking.",
		register_first: "Register a driver phone",
		load_error: "Could not refresh live tracking. Showing the last available data.",
		devices_error: "Could not load tracking devices.",
		register_error: "Could not register this device.",
		start_error: "Could not start tracking this trip.",
		stop_error: "Could not stop tracking this trip.",
		seconds_ago: "{count} seconds ago",
		minutes_ago: "{count} minutes ago"
	}
}), B = {
	class: "grid grid-cols-2 gap-1.5 md:hidden",
	role: "group",
	"aria-label": "Trip Board stages"
}, V = ["aria-pressed", "onClick"], H = { class: "truncate" }, U = /* @__PURE__ */ l({
	__name: "BoardStageButtons",
	props: {
		modelValue: {},
		counts: { default: void 0 },
		allowClear: {
			type: Boolean,
			default: !1
		}
	},
	emits: ["update:modelValue"],
	setup(t, { emit: n }) {
		let o = t, s = n, c = [
			{
				key: "BOOKED",
				label: "Booked"
			},
			{
				key: "IN_TRANSIT",
				label: "In Transit"
			},
			{
				key: "DELIVERED",
				label: "Delivered"
			},
			{
				key: "SETTLED",
				label: "Settled"
			}
		];
		function l(e) {
			if (o.allowClear && o.modelValue === e) {
				s("update:modelValue", "");
				return;
			}
			s("update:modelValue", e);
		}
		return (n, o) => (b(), i("div", B, [(b(), i(e, null, C(c, (e) => a("button", {
			key: e.key,
			type: "button",
			"aria-pressed": t.modelValue === e.key,
			class: _(["flex items-center justify-between gap-2 rounded-lg border px-3 py-2 text-left text-xs font-medium transition-colors", t.modelValue === e.key ? "border-primary-500 bg-primary-50 text-primary-700" : "border-line-default bg-surface-secondary text-heading hover:bg-hover-strong"]),
			onClick: (t) => l(e.key)
		}, [a("span", H, D(e.label), 1), t.counts ? (b(), i("span", {
			key: 0,
			class: _(["shrink-0 rounded-full px-1.5 py-0.5 text-[11px] font-semibold", t.modelValue === e.key ? "bg-primary-100 text-primary-800" : "bg-surface text-muted"])
		}, D(t.counts[e.key] ?? 0), 3)) : r("", !0)], 10, V)), 64))]));
	}
}), W = {
	operation: {
		BOOKED: "gray",
		PLANNED: "gray",
		ASSIGNED: "blue",
		DISPATCHED: "blue",
		IN_TRANSIT: "purple",
		AWAITING_TRANSFER: "yellow",
		DELIVERED: "green",
		SETTLED: "green",
		COMPLETED: "green",
		UNDELIVERED: "red",
		RETURNED: "red",
		CANCELLED: "red"
	},
	pod: {
		MISSING: "yellow",
		PENDING: "blue",
		PENDING_APPROVAL: "blue",
		APPROVED: "green",
		REJECTED: "red"
	},
	billing: {
		UNBILLED: "gray",
		DUE: "yellow",
		PARTIALLY_PAID: "purple",
		PAID: "green",
		OVERDUE: "red"
	},
	transporter: {
		NO_LORRY_RECEIPT: "yellow",
		DUE: "yellow",
		PARTIALLY_PAID: "purple",
		PAID: "green"
	},
	tracking: {
		UNTRACKED: "gray",
		WAITING: "blue",
		LIVE: "green",
		DELAYED: "yellow",
		STALE: "yellow",
		OFFLINE: "red"
	}
};
function G(e, t, n = !1) {
	return e === "billing" && n ? "red" : e === "neutral" ? "gray" : W[e][t] ?? "gray";
}
function K(e) {
	return e.replaceAll("_", " ");
}
//#endregion
//#region resources/js/components/TransportStatusBadge.vue
var q = /* @__PURE__ */ l({
	__name: "TransportStatusBadge",
	props: {
		kind: {},
		status: {},
		label: { default: "" },
		overdue: {
			type: Boolean,
			default: !1
		}
	},
	setup(e) {
		let r = e, i = t(() => G(r.kind, r.status, r.overdue)), a = t(() => `${r.label ? `${r.label} ` : ""}${K(r.status)}`);
		return (e, t) => {
			let r = T("BaseStatusPill");
			return b(), n(r, { tone: i.value }, {
				default: P(() => [w(e.$slots, "default", {}, () => [s(D(a.value), 1)])]),
				_: 3
			}, 8, ["tone"]);
		};
	}
}), J = { class: "flex items-start justify-between gap-2" }, ee = { class: "min-w-0" }, Y = ["title"], X = { class: "mt-2 space-y-0.5 text-xs text-body" }, Z = { key: 0 }, te = { class: "font-medium" }, ne = { key: 0 }, re = { key: 1 }, ie = { class: "mt-2 flex flex-wrap gap-1" }, ae = {
	key: 0,
	class: "mt-2 text-xs text-status-yellow"
}, oe = /* @__PURE__ */ l({
	__name: "TransportCard",
	props: { card: {} },
	emits: ["open-trip"],
	setup(e, { emit: o }) {
		let l = e, u = o, d = t(() => l.card.current_trip || l.card.associated_trip);
		function f() {
			d.value && u("open-trip", l.card);
		}
		return (t, o) => {
			let l = T("BaseCard");
			return b(), n(l, {
				"container-class": "px-3 py-2",
				class: _([{ "border-alert-warning-text": e.card.billing_overdue }, d.value ? "cursor-pointer hover:border-primary-500" : ""]),
				role: d.value ? "link" : void 0,
				tabindex: d.value ? 0 : void 0,
				"aria-label": d.value ? `Open Trip ${d.value.number} for LR ${e.card.number}` : void 0,
				onClick: f,
				onKeydown: [I(L(f, ["prevent"]), ["enter"]), I(L(f, ["prevent"]), ["space"])]
			}, {
				default: P(() => [
					a("div", J, [a("div", ee, [a("span", { class: _(["text-sm font-semibold", d.value ? "text-primary-600" : "text-heading"]) }, D(e.card.number), 3), a("p", {
						class: "mt-0.5 truncate text-xs font-medium text-heading",
						title: `${e.card.from || "—"} → ${e.card.to || "—"}`
					}, D(e.card.from || "—") + " → " + D(e.card.to || "—"), 9, Y)]), c(q, {
						kind: "operation",
						status: e.card.board_status
					}, null, 8, ["status"])]),
					a("div", X, [d.value ? (b(), i("p", Z, [
						o[0] ||= s("Trip: ", -1),
						a("span", te, D(d.value.number), 1),
						e.card.current_trip ? (b(), i("span", ne, " · " + D(e.card.vehicle || "No vehicle"), 1)) : r("", !0)
					])) : (b(), i("p", re, "Unassigned"))]),
					a("div", ie, [
						e.card.pod_status ? (b(), n(q, {
							key: 0,
							kind: "pod",
							status: e.card.pod_status,
							label: "POD"
						}, null, 8, ["status"])) : r("", !0),
						c(q, {
							kind: "billing",
							status: e.card.billing_status,
							overdue: e.card.billing_overdue,
							label: "Billing"
						}, null, 8, ["status", "overdue"]),
						e.card.lorry_receipt_status ? (b(), n(q, {
							key: 1,
							kind: "transporter",
							status: e.card.lorry_receipt_status,
							label: "Transporter"
						}, null, 8, ["status"])) : r("", !0),
						e.card.tracking_status ? (b(), n(q, {
							key: 2,
							kind: "tracking",
							status: e.card.tracking_status,
							label: "Tracking"
						}, null, 8, ["status"])) : r("", !0)
					]),
					e.card.follow_up && !e.card.follow_up.resolved_at ? (b(), i("p", ae, "Follow-up " + D(e.card.follow_up.due_date || "required"), 1)) : r("", !0)
				]),
				_: 1
			}, 8, [
				"class",
				"role",
				"tabindex",
				"aria-label",
				"onKeydown"
			]);
		};
	}
}), se = { class: "space-y-3" }, ce = { class: "grid gap-2 md:grid-cols-2 xl:grid-cols-4" }, le = { class: "mb-1.5 flex items-center justify-between px-1" }, ue = { class: "font-semibold text-heading" }, de = { class: "rounded-full bg-surface px-2 py-0.5 text-xs text-muted" }, fe = { class: "space-y-1" }, pe = {
	key: 0,
	class: "p-4 text-center text-sm text-subtle"
}, me = /* @__PURE__ */ l({
	__name: "DispatchBoard",
	props: { cards: {} },
	emits: ["open-trip"],
	setup(o, { emit: s }) {
		let l = o, u = s, d = S("BOOKED"), f = t(() => [
			{
				key: "BOOKED",
				label: "Booked",
				cards: l.cards.filter((e) => e.board_status === "BOOKED")
			},
			{
				key: "IN_TRANSIT",
				label: "In Transit",
				cards: l.cards.filter((e) => e.board_status === "IN_TRANSIT")
			},
			{
				key: "DELIVERED",
				label: "Delivered",
				cards: l.cards.filter((e) => e.board_status === "DELIVERED")
			},
			{
				key: "SETTLED",
				label: "Settled",
				cards: l.cards.filter((e) => e.board_status === "SETTLED")
			}
		]), p = t(() => ({
			BOOKED: f.value[0].cards.length,
			IN_TRANSIT: f.value[1].cards.length,
			DELIVERED: f.value[2].cards.length,
			SETTLED: f.value[3].cards.length
		}));
		return (t, o) => (b(), i("div", se, [c(U, {
			modelValue: d.value,
			"onUpdate:modelValue": o[0] ||= (e) => d.value = e,
			counts: p.value
		}, null, 8, ["modelValue", "counts"]), a("section", ce, [(b(!0), i(e, null, C(f.value, (t) => (b(), i("div", {
			key: t.key,
			class: _(["min-w-0 rounded-lg bg-surface-secondary p-1.5", d.value === t.key ? "block" : "hidden md:block"])
		}, [a("div", le, [a("h2", ue, D(t.label), 1), a("span", de, D(t.cards.length), 1)]), a("div", fe, [(b(!0), i(e, null, C(t.cards, (e) => (b(), n(oe, {
			key: e.id,
			card: e,
			onOpenTrip: o[1] ||= (e) => u("open-trip", e)
		}, null, 8, ["card"]))), 128)), t.cards.length ? r("", !0) : (b(), i("p", pe, "No LRs in this group."))])], 2))), 128))])]));
	}
}), Q = "/api/v1/lr-receipts", $ = {
	async board(e, t = {}) {
		return (await e.get(`${Q}/dispatch/board`, { params: t })).data;
	},
	async eligible(e, t) {
		return (await e.get(`${Q}/lrs/eligible`, { params: t })).data;
	},
	async vehicles(e, t = "") {
		return (await e.get(`${Q}/vehicles`, { params: {
			search: t,
			active_only: 1
		} })).data;
	},
	async saveVehicle(e, t, n) {
		return (await (n ? e.patch(`${Q}/vehicles/${n}`, t) : e.post(`${Q}/vehicles`, t))).data;
	},
	async trips(e, t = {}) {
		return (await e.get(`${Q}/trips`, { params: t })).data;
	},
	async trip(e, t) {
		return (await e.get(`${Q}/trips/${t}`)).data;
	},
	async tripLrs(e, t) {
		return (await e.get(`${Q}/trips/${t}/lrs`)).data;
	},
	async tripFinance(e, t) {
		return (await e.get(`${Q}/trips/${t}/hisabkitabb`)).data;
	},
	async tripTracking(e, t) {
		return (await e.get(`${Q}/trips/${t}/tracking`)).data;
	},
	async lorryDetails(e, t) {
		return (await e.get(`${Q}/trips/${t}/lorry-details`)).data;
	},
	async saveTrip(e, t, n) {
		return (await (n ? e.patch(`${Q}/trips/${n}`, t) : e.post(`${Q}/trips`, t))).data;
	},
	async addLrs(e, t, n) {
		return (await e.post(`${Q}/trips/${t}/assignments`, n)).data;
	},
	async transition(e, t, n, r = {}) {
		return (await e.post(`${Q}/trips/${t}/${n}`, r)).data;
	},
	async deliver(e, t, n) {
		return (await e.post(`${Q}/journey-legs/${t}/delivery`, n)).data;
	},
	async devices(e) {
		return (await e.get("/api/v1/lr-tracking/devices")).data;
	},
	async registerDevice(e, t) {
		return (await e.post("/api/v1/lr-tracking/devices", t)).data;
	},
	async uploadPod(e, t, n) {
		let r = new FormData();
		return r.append("file", n), (await e.post(`/api/v1/invoices/${t}/pod`, r)).data;
	}
}, he = [
	{
		key: "this_month",
		label: "This Month",
		range: () => {
			let e = /* @__PURE__ */ new Date();
			return {
				from: Ce(new Date(e.getFullYear(), e.getMonth(), 1)),
				to: Ce(e)
			};
		}
	},
	{
		key: "previous_month",
		label: "Previous Month",
		range: () => {
			let e = /* @__PURE__ */ new Date();
			return {
				from: Ce(new Date(e.getFullYear(), e.getMonth() - 1, 1)),
				to: Ce(new Date(e.getFullYear(), e.getMonth(), 0))
			};
		}
	},
	{
		key: "this_year",
		label: "This year"
	},
	{
		key: "previous_year",
		label: "Previous year"
	},
	{
		key: "last_12_months",
		label: "Last 12 months",
		range: () => {
			let e = /* @__PURE__ */ new Date();
			return {
				from: Ce(new Date(e.getFullYear(), e.getMonth() - 11, 1)),
				to: Ce(e)
			};
		}
	}
], ge = "invoiceshelf.lr_receipts.period";
function _e(e = "this_month") {
	let t = he.find((t) => t.key === e) || he[0], n = t.range?.();
	return {
		preset: t.key,
		from: n?.from ?? null,
		to: n?.to ?? null
	};
}
function ve() {
	try {
		let e = window.localStorage.getItem(ge);
		if (!e) return null;
		let t = JSON.parse(e);
		if (!t || typeof t.preset != "string") return null;
		let n = typeof t.from == "string" && t.from ? t.from : null, r = typeof t.to == "string" && t.to ? t.to : null;
		return n && r ? {
			preset: t.preset,
			from: n,
			to: r
		} : _e(t.preset);
	} catch {
		return null;
	}
}
function ye(e) {
	try {
		window.localStorage.setItem(ge, JSON.stringify({
			preset: e.preset,
			from: e.from || null,
			to: e.to || null
		}));
	} catch {}
}
function be(e) {
	return e.from && e.to ? {
		from_date: e.from,
		to_date: e.to
	} : e.preset === "previous_year" ? { previous_year: 1 } : {};
}
function xe(e) {
	return {
		period: e.preset,
		from_date: e.from || void 0,
		to_date: e.to || void 0
	};
}
function Se(e, t) {
	let n = new Intl.DateTimeFormat(void 0, {
		day: "numeric",
		month: "short",
		year: "numeric"
	});
	return `${n.format(/* @__PURE__ */ new Date(`${e}T00:00:00`))} – ${n.format(/* @__PURE__ */ new Date(`${t}T00:00:00`))}`;
}
function Ce(e) {
	let t = String(e.getMonth() + 1).padStart(2, "0"), n = String(e.getDate()).padStart(2, "0");
	return `${e.getFullYear()}-${t}-${n}`;
}
//#endregion
//#region resources/js/support/table.ts
function we(e, t = "-") {
	if (!e) return t;
	let n = /^\d{4}-\d{2}-\d{2}$/.test(e) ? `${e}T00:00:00` : e, r = new Date(n);
	return Number.isNaN(r.getTime()) ? e : new Intl.DateTimeFormat("en-GB", {
		day: "2-digit",
		month: "short",
		year: "numeric"
	}).format(r);
}
function Te(e) {
	return e.fieldName ? {
		orderByField: e.fieldName,
		orderBy: e.order || "desc"
	} : {};
}
function Ee(e, t, n) {
	return {
		currentPage: e.current_page,
		totalPages: e.last_page,
		totalCount: e.total,
		count: t,
		limit: n
	};
}
//#endregion
//#region resources/js/pages/DispatchOperationsPage.vue?vue&type=script&setup=true&lang.ts
var De = { class: "space-y-4" }, Oe = { class: "grid flex-1 gap-4 md:grid-cols-2 xl:grid-cols-4" }, ke = { class: "flex shrink-0 flex-wrap gap-2" }, Ae = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, je = { class: "flex items-center justify-between text-sm text-muted" }, Me = { class: "flex gap-2" }, Ne = {
	key: 2,
	class: "space-y-3"
}, Pe = { class: "absolute items-center start-6 top-3.5 z-10 select-none" }, Fe = { class: "font-medium text-heading" }, Ie = { class: "font-medium text-heading md:block" }, Le = { class: "text-xs text-muted md:mt-0.5 md:block" }, Re = { class: "text-body" }, ze = ["aria-label", "onClick"], Be = { key: 1 }, Ve = { class: "text-xs text-muted md:mt-0.5 md:block" }, He = { class: "flex flex-wrap justify-end gap-1.5 md:justify-start" }, Ue = /* @__PURE__ */ l({
	__name: "DispatchOperationsPage",
	props: {
		client: { type: [Function, Object] },
		router: {},
		notify: { type: Function },
		period: {},
		view: {},
		showFilters: { type: Boolean }
	},
	emits: ["period-resolved"],
	setup(o, { emit: l }) {
		let u = o, d = l, f = u.router, p = f.currentRoute.value.query, m = t(() => u.view), h = t(() => u.showFilters), g = S([]), _ = S(!1), y = S(""), C = S(!1), w = Number(p.page), E = Number.isInteger(w) && w > 0 ? w : 1, O = p.order === "asc" || p.order === "desc" ? p.order : "", A = {
			fieldName: [
				"invoice_date",
				"invoice_number",
				"dispatch_status"
			].includes(String(p.orderByField)) ? String(p.orderByField) : "",
			order: O
		}, j = x({ ...A }), N = S(null), F = S([]), L = S([]), R = x({
			current_page: 1,
			last_page: 1,
			total: 0
		}), z = () => ({
			search: "",
			dispatch_status: "",
			vehicle: "",
			route: "",
			trip_id: "",
			pod_status: ""
		}), B = x(z());
		for (let e of Object.keys(B)) typeof p[e] == "string" && (B[e] = p[e]);
		let V = [
			"BOOKED",
			"IN_TRANSIT",
			"DELIVERED",
			"SETTLED"
		].map((e) => ({
			id: e,
			label: e.replaceAll("_", " ")
		})), H = t(() => [
			"BOOKED",
			"IN_TRANSIT",
			"DELIVERED",
			"SETTLED"
		].includes(B.dispatch_status) ? B.dispatch_status : ""), W = [
			"MISSING",
			"PENDING",
			"APPROVED",
			"REJECTED"
		].map((e) => ({
			id: e,
			label: e
		})), G = [
			{
				key: "checkbox",
				thClass: "extra w-10",
				placeholderClass: "w-10",
				sortable: !1
			},
			{
				key: "invoice_date",
				label: "Date",
				thClass: "extra",
				sortable: !0,
				mobile: "subtitle"
			},
			{
				key: "current_trip",
				label: "Trips",
				sortable: !1,
				mobile: "subtitle"
			},
			{
				key: "parties",
				label: "Consignor / Consignee",
				sortable: !1,
				mobile: "subtitle"
			},
			{
				key: "route",
				label: "Route",
				sortable: !1,
				mobile: "subtitle"
			},
			{
				key: "invoice_number",
				label: "LR Number",
				sortable: !0,
				mobile: "title"
			},
			{
				key: "status_summary",
				label: "Status",
				sortable: !1,
				mobile: "trailing-sub"
			}
		], K = t({
			get: () => F.value.length > 0 && F.value.every((e) => L.value.includes(e.id)),
			set: (e) => {
				L.value = e ? F.value.map((e) => e.id) : [];
			}
		}), J = 0;
		function ee(e) {
			d("period-resolved", e.meta.period), Object.assign(R, {
				current_page: e.meta.current_page,
				last_page: e.meta.last_page,
				total: e.meta.total
			});
		}
		async function Y(e = 1) {
			let t = ++J;
			_.value = !0, y.value = "";
			try {
				let n = await $.board(u.client, {
					...B,
					...be(u.period),
					page: e,
					per_page: 100
				});
				if (t !== J) return;
				g.value = n.data, ee(n);
			} catch (e) {
				t === J && (y.value = e?.response?.data?.message || "The Trip Board could not be loaded.");
			} finally {
				t === J && (_.value = !1);
			}
		}
		async function X({ page: e, sort: t }) {
			Object.assign(j, t);
			let n = ++J;
			y.value = "";
			try {
				let r = await $.board(u.client, {
					...B,
					...be(u.period),
					...Te(t),
					page: e,
					per_page: 7
				});
				return n === J ? (F.value = r.data, L.value = [], ee(r), {
					data: r.data,
					pagination: Ee(r.meta, r.data.length, 7)
				}) : {
					data: F.value,
					pagination: Ee(R, F.value.length, 7)
				};
			} catch (e) {
				throw n === J && (y.value = e?.response?.data?.message || "The Trip Board could not be loaded."), e;
			}
		}
		function Z(e = 1) {
			m.value === "list" ? N.value?.refresh(e > 1) : Y(e);
		}
		function te(e) {
			B.dispatch_status = e, Z();
		}
		function ne() {
			Object.assign(B, z()), Z();
		}
		async function re(e, t) {
			let n = {
				...xe(u.period),
				view: m.value,
				page: String(R.current_page || E),
				orderByField: j.fieldName || void 0,
				order: j.order || void 0
			};
			for (let [e, t] of Object.entries(B)) t && (n[e] = t);
			await f.replace({ query: n }), await f.push({
				path: `/admin/modules/lr-receipts/trips/${e}`,
				query: {
					from_dispatch: "1",
					dispatch_return: f.currentRoute.value.fullPath,
					lr: t ? String(t) : void 0
				}
			});
		}
		function ie(e) {
			let t = e.current_trip || e.associated_trip;
			t && re(t.id, e.id);
		}
		return M(() => u.showFilters, (e, t) => {
			t && !e && ne();
		}), M(() => u.period, () => Z(), { deep: !0 }), M(m, (e) => {
			e === "board" && Y(1);
		}), v(() => {
			m.value === "board" && Y(E);
		}), (t, o) => {
			let l = T("BaseInput"), u = T("BaseInputGroup"), d = T("BaseSelectInput"), f = T("BaseButton"), p = T("BaseFilterWrapper"), v = T("BaseCard"), x = T("BaseCheckbox"), S = T("BaseTable");
			return b(), i("div", De, [
				c(p, {
					show: h.value,
					"row-on-xl": !0,
					onClear: ne
				}, {
					default: P(() => [a("div", Oe, [
						c(u, { label: "LR, party, or route" }, {
							default: P(() => [c(l, {
								modelValue: B.search,
								"onUpdate:modelValue": o[0] ||= (e) => B.search = e,
								type: "search",
								onKeyup: o[1] ||= I((e) => Z(), ["enter"])
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(u, { label: "Operational state" }, {
							default: P(() => [c(d, {
								modelValue: B.dispatch_status,
								"onUpdate:modelValue": o[2] ||= (e) => B.dispatch_status = e,
								options: k(V),
								"value-prop": "id",
								"label-key": "label",
								placeholder: "All states"
							}, null, 8, ["modelValue", "options"])]),
							_: 1
						}),
						c(u, { label: "Vehicle" }, {
							default: P(() => [c(l, {
								modelValue: B.vehicle,
								"onUpdate:modelValue": o[3] ||= (e) => B.vehicle = e
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(u, { label: "Route / destination" }, {
							default: P(() => [c(l, {
								modelValue: B.route,
								"onUpdate:modelValue": o[4] ||= (e) => B.route = e
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						C.value ? (b(), i(e, { key: 0 }, [c(u, { label: "Trip ID" }, {
							default: P(() => [c(l, {
								modelValue: B.trip_id,
								"onUpdate:modelValue": o[5] ||= (e) => B.trip_id = e,
								type: "number"
							}, null, 8, ["modelValue"])]),
							_: 1
						}), c(u, { label: "POD" }, {
							default: P(() => [c(d, {
								modelValue: B.pod_status,
								"onUpdate:modelValue": o[6] ||= (e) => B.pod_status = e,
								options: k(W),
								"value-prop": "id",
								"label-key": "label",
								placeholder: "Any POD state"
							}, null, 8, ["modelValue", "options"])]),
							_: 1
						})], 64)) : r("", !0)
					]), a("div", ke, [c(f, { onClick: o[7] ||= (e) => Z() }, {
						default: P(() => [...o[14] ||= [s("Apply filters", -1)]]),
						_: 1
					}), c(f, {
						variant: "primary-outline",
						onClick: o[8] ||= (e) => C.value = !C.value
					}, {
						default: P(() => [s(D(C.value ? "Fewer filters" : "Advanced filters"), 1)]),
						_: 1
					})])]),
					_: 1
				}, 8, ["show"]),
				y.value ? (b(), i("p", Ae, D(y.value), 1)) : r("", !0),
				m.value === "board" ? (b(), i(e, { key: 1 }, [_.value ? (b(), n(v, { key: 0 }, {
					default: P(() => [...o[15] ||= [a("p", { class: "text-sm text-muted" }, "Loading outstanding work…", -1)]]),
					_: 1
				})) : (b(), n(me, {
					key: 1,
					cards: g.value,
					onOpenTrip: ie
				}, null, 8, ["cards"])), a("div", je, [a("span", null, D(R.total) + " LRs", 1), a("div", Me, [c(f, {
					variant: "primary-outline",
					disabled: R.current_page <= 1,
					onClick: o[9] ||= (e) => Y(R.current_page - 1)
				}, {
					default: P(() => [...o[16] ||= [s("Previous", -1)]]),
					_: 1
				}, 8, ["disabled"]), c(f, {
					variant: "primary-outline",
					disabled: R.current_page >= R.last_page,
					onClick: o[10] ||= (e) => Y(R.current_page + 1)
				}, {
					default: P(() => [...o[17] ||= [s("Next", -1)]]),
					_: 1
				}, 8, ["disabled"])])])], 64)) : (b(), i("div", Ne, [c(U, {
					"model-value": H.value,
					"allow-clear": !0,
					"onUpdate:modelValue": te
				}, null, 8, ["model-value"]), c(S, {
					ref_key: "listTableRef",
					ref: N,
					data: X,
					columns: G,
					"selected-count": L.value.length,
					"placeholder-count": 7,
					"sort-by": A.fieldName,
					"sort-order": A.order,
					"initial-page": k(E),
					"no-results-message": "No LRs match these filters.",
					caption: "Trip Board LRs"
				}, {
					"bulk-actions": P(() => [c(f, {
						size: "xs",
						variant: "white",
						onClick: o[11] ||= (e) => L.value = []
					}, {
						default: P(() => [...o[18] ||= [s("Clear selection", -1)]]),
						_: 1
					})]),
					header: P(() => [a("div", Pe, [c(x, {
						modelValue: K.value,
						"onUpdate:modelValue": o[12] ||= (e) => K.value = e,
						"aria-label": "Select all LRs on this page",
						variant: "primary"
					}, null, 8, ["modelValue"])])]),
					"cell-checkbox": P(({ row: e }) => [c(x, {
						id: e.data.id,
						modelValue: L.value,
						"onUpdate:modelValue": o[13] ||= (e) => L.value = e,
						"aria-label": `Select ${e.data.number}`,
						value: e.data.id
					}, null, 8, [
						"id",
						"modelValue",
						"aria-label",
						"value"
					])]),
					"cell-invoice_date": P(({ row: e }) => [s(D(k(we)(e.data.date)), 1)]),
					"cell-invoice_number": P(({ row: e }) => [a("span", Fe, D(e.data.number), 1)]),
					"cell-parties": P(({ row: e }) => [a("span", Ie, D(e.data.consignor || "-"), 1), a("span", Le, [o[19] ||= a("span", { class: "md:hidden" }, " → ", -1), s(D(e.data.consignee || "-"), 1)])]),
					"cell-route": P(({ row: e }) => [a("span", Re, D(e.data.from || "—") + " → " + D(e.data.to || "—"), 1)]),
					"cell-current_trip": P(({ row: e }) => [e.data.current_trip ? (b(), i("button", {
						key: 0,
						type: "button",
						class: "font-medium text-primary-600 hover:text-primary-700",
						"aria-label": `Open Trip ${e.data.current_trip.number}`,
						onClick: (t) => re(e.data.current_trip.id, e.data.id)
					}, D(e.data.current_trip.number), 9, ze)) : (b(), i("span", Be, "Unassigned")), a("span", Ve, [o[20] ||= a("span", { class: "md:hidden" }, " · ", -1), s(D(e.data.vehicle || "No vehicle"), 1)])]),
					"cell-status_summary": P(({ row: e }) => [a("div", He, [
						c(q, {
							kind: "operation",
							status: e.data.board_status
						}, null, 8, ["status"]),
						c(q, {
							kind: "billing",
							status: e.data.billing_status,
							overdue: e.data.billing_overdue,
							label: "Billing"
						}, null, 8, ["status", "overdue"]),
						e.data.lorry_receipt_status ? (b(), n(q, {
							key: 0,
							kind: "transporter",
							status: e.data.lorry_receipt_status,
							label: "Lorry"
						}, null, 8, ["status"])) : r("", !0),
						e.data.pod_status ? (b(), n(q, {
							key: 1,
							kind: "pod",
							status: e.data.pod_status,
							label: "POD"
						}, null, 8, ["status"])) : r("", !0)
					])]),
					_: 1
				}, 8, [
					"selected-count",
					"sort-by",
					"sort-order",
					"initial-page"
				])]))
			]);
		};
	}
}), We = { class: "space-y-5" }, Ge = {
	class: "flex gap-1 overflow-x-auto border-b border-line-default",
	"aria-label": "Trip status"
}, Ke = ["aria-current", "onClick"], qe = { class: "absolute items-center start-6 top-3.5 z-10 select-none" }, Je = { class: "relative block" }, Ye = ["href", "onClick"], Xe = { class: "font-medium text-heading" }, Ze = { class: "font-medium text-heading" }, Qe = { class: "text-muted" }, $e = { class: "inline-flex size-9 items-center justify-center rounded-lg text-muted hover:bg-hover-strong hover:text-heading" }, et = {
	key: 0,
	class: "space-y-4 p-6"
}, tt = { class: "grid grid-cols-2 gap-3 text-sm" }, nt = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, rt = { class: "flex justify-end gap-2" }, it = /* @__PURE__ */ l({
	__name: "TripsIndexPage",
	props: {
		client: { type: [Function, Object] },
		router: {},
		period: {}
	},
	emits: ["period-resolved"],
	setup(o, { emit: l }) {
		let u = o, d = l, f = u.router, p = S(null), m = S([]), h = S(null), g = S(!1), v = S(""), y = S([]), w = x({ status: "" }), E = [
			{
				id: "",
				label: "All"
			},
			{
				id: "PLANNED",
				label: "Planned"
			},
			{
				id: "DISPATCHED",
				label: "Dispatched"
			},
			{
				id: "COMPLETED",
				label: "Completed"
			},
			{
				id: "CANCELLED",
				label: "Cancelled"
			}
		], O = [
			{
				key: "checkbox",
				thClass: "extra w-10",
				placeholderClass: "w-10",
				sortable: !1
			},
			{
				key: "planned_dispatch_at",
				label: "Date",
				thClass: "extra",
				sortable: !0,
				mobile: "subtitle"
			},
			{
				key: "trip_number",
				label: "Trip Number",
				sortable: !0,
				mobile: "title"
			},
			{
				key: "vehicle_registration_number",
				label: "Vehicle",
				sortable: !0,
				mobile: "subtitle"
			},
			{
				key: "manifest",
				label: "LRs / Stops",
				sortable: !1,
				mobile: "trailing"
			},
			{
				key: "status",
				label: "Status",
				sortable: !0,
				mobile: "badge"
			},
			{
				key: "transporter_document_status",
				label: "Document",
				sortable: !1,
				mobile: "trailing-sub"
			},
			{
				key: "actions",
				tdClass: "text-end text-sm font-medium w-12",
				thClass: "text-end",
				sortable: !1,
				mobile: "actions"
			}
		], k = t({
			get: () => m.value.length > 0 && m.value.every((e) => y.value.includes(e.id)),
			set: (e) => {
				y.value = e ? m.value.map((e) => e.id) : [];
			}
		});
		async function A({ page: e, sort: t }) {
			let n = await $.trips(u.client, {
				...w,
				...be(u.period),
				...Te(t),
				page: e,
				per_page: 8
			});
			return m.value = n.data, d("period-resolved", n.meta.period || null), y.value = [], {
				data: n.data,
				pagination: Ee(n.meta, n.data.length, 8)
			};
		}
		function j(e) {
			w.status !== e && (w.status = e, N());
		}
		function N() {
			p.value?.refresh();
		}
		M(() => u.period, N, { deep: !0 });
		function F(e) {
			return `/admin/modules/lr-receipts/trips/${e.id}`;
		}
		function I(e) {
			f.push(F(e));
		}
		function R(e) {
			f.push(`${F(e)}/edit`);
		}
		function z(e) {
			f.push(`/admin/lorry-receipts/create?trip_id=${e.id}`);
		}
		function B(e) {
			e.lorry_receipt_id && f.push(`/admin/lorry-receipts/${e.lorry_receipt_id}/view`);
		}
		function V(e) {
			v.value = "", h.value = e;
		}
		async function H() {
			if (h.value) {
				g.value = !0, v.value = "";
				try {
					await $.transition(u.client, h.value.id, "dispatch"), h.value = null, N();
				} catch (e) {
					v.value = e?.response?.data?.message || "Dispatch failed.";
				} finally {
					g.value = !1;
				}
			}
		}
		function U(e) {
			if (!e) return "Unscheduled";
			let t = new Date(e);
			return Number.isNaN(t.getTime()) ? e : new Intl.DateTimeFormat("en-GB", {
				day: "2-digit",
				month: "short",
				year: "numeric"
			}).format(t);
		}
		return (t, o) => {
			let l = T("BaseButton"), u = T("BaseCheckbox"), d = T("BaseIcon"), f = T("BaseDropdownItem"), m = T("BaseDropdown"), x = T("BaseTable"), S = T("BaseModal");
			return b(), i("div", We, [
				a("nav", Ge, [(b(), i(e, null, C(E, (e) => a("button", {
					key: e.id || "ALL",
					type: "button",
					class: _(["border-b-2 px-4 py-2 text-sm font-medium whitespace-nowrap", w.status === e.id ? "border-primary-500 text-primary-600" : "border-transparent text-muted"]),
					"aria-current": w.status === e.id ? "page" : void 0,
					onClick: (t) => j(e.id)
				}, D(e.label), 11, Ke)), 64))]),
				c(x, {
					ref_key: "tableRef",
					ref: p,
					data: A,
					columns: O,
					"selected-count": y.value.length,
					"placeholder-count": 8,
					"no-results-message": "No Trips match these filters.",
					caption: "Trips"
				}, {
					"bulk-actions": P(() => [c(l, {
						size: "xs",
						variant: "white",
						onClick: o[0] ||= (e) => y.value = []
					}, {
						default: P(() => [...o[5] ||= [s("Clear selection", -1)]]),
						_: 1
					})]),
					header: P(() => [a("div", qe, [c(u, {
						modelValue: k.value,
						"onUpdate:modelValue": o[1] ||= (e) => k.value = e,
						"aria-label": "Select all Trips on this page",
						variant: "primary"
					}, null, 8, ["modelValue"])])]),
					"cell-checkbox": P(({ row: e }) => [a("div", Je, [c(u, {
						id: e.data.id,
						modelValue: y.value,
						"onUpdate:modelValue": o[2] ||= (e) => y.value = e,
						"aria-label": `Select ${e.data.trip_number}`,
						value: e.data.id
					}, null, 8, [
						"id",
						"modelValue",
						"aria-label",
						"value"
					])])]),
					"cell-planned_dispatch_at": P(({ row: e }) => [s(D(U(e.data.planned_dispatch_at)), 1)]),
					"cell-trip_number": P(({ row: e }) => [a("a", {
						href: F(e.data),
						class: "font-medium text-primary-600 hover:text-primary-700",
						onClick: L((t) => I(e.data), ["prevent"])
					}, D(e.data.trip_number), 9, Ye)]),
					"cell-vehicle_registration_number": P(({ row: e }) => [a("span", Xe, D(e.data.vehicle_registration_number), 1)]),
					"cell-manifest": P(({ row: e }) => [a("span", Ze, D(e.data.legs_count ?? 0), 1), a("span", Qe, " LRs · " + D(e.data.stops_count ?? 0) + " stops", 1)]),
					"cell-status": P(({ row: e }) => [c(q, {
						kind: "operation",
						status: e.data.status
					}, null, 8, ["status"])]),
					"cell-transporter_document_status": P(({ row: e }) => [c(q, {
						kind: "transporter",
						status: e.data.transporter_document_status
					}, null, 8, ["status"])]),
					"cell-actions": P(({ row: e }) => [c(m, { label: `Actions for ${e.data.trip_number}` }, {
						activator: P(() => [a("span", $e, [c(d, {
							name: "EllipsisHorizontalIcon",
							class: "size-5"
						})])]),
						default: P(() => [
							c(f, { onClick: (t) => I(e.data) }, {
								default: P(() => [c(d, {
									name: "EyeIcon",
									class: "size-5 me-3 text-body"
								}), o[6] ||= s("View Trip ", -1)]),
								_: 1
							}, 8, ["onClick"]),
							e.data.status === "PLANNED" ? (b(), n(f, {
								key: 0,
								onClick: (t) => V(e.data)
							}, {
								default: P(() => [c(d, {
									name: "TruckIcon",
									class: "size-5 me-3 text-body"
								}), o[7] ||= s("Dispatch Trip ", -1)]),
								_: 1
							}, 8, ["onClick"])) : r("", !0),
							["PLANNED", "DISPATCHED"].includes(e.data.status) ? (b(), n(f, {
								key: 1,
								onClick: (t) => R(e.data)
							}, {
								default: P(() => [c(d, {
									name: "PencilIcon",
									class: "size-5 me-3 text-body"
								}), o[8] ||= s("Edit Trip ", -1)]),
								_: 1
							}, 8, ["onClick"])) : r("", !0),
							e.data.lorry_receipt_id ? (b(), n(f, {
								key: 3,
								onClick: (t) => B(e.data)
							}, {
								default: P(() => [c(d, {
									name: "DocumentTextIcon",
									class: "size-5 me-3 text-body"
								}), o[10] ||= s("View Lorry Receipt ", -1)]),
								_: 1
							}, 8, ["onClick"])) : (b(), n(f, {
								key: 2,
								onClick: (t) => z(e.data)
							}, {
								default: P(() => [c(d, {
									name: "DocumentTextIcon",
									class: "size-5 me-3 text-body"
								}), o[9] ||= s("Create Lorry Receipt ", -1)]),
								_: 1
							}, 8, ["onClick"]))
						]),
						_: 2
					}, 1032, ["label"])]),
					_: 1
				}, 8, ["selected-count"]),
				c(S, {
					show: !!h.value,
					closable: "",
					onClose: o[4] ||= (e) => h.value = null
				}, {
					header: P(() => [s("Dispatch " + D(h.value?.trip_number), 1)]),
					default: P(() => [h.value ? (b(), i("div", et, [
						o[17] ||= a("p", { class: "text-sm text-muted" }, "Confirm vehicle, driver, manifest, stops, and phone. A pending Lorry Receipt does not block dispatch.", -1),
						a("dl", tt, [
							a("div", null, [o[11] ||= a("dt", { class: "text-xs text-subtle" }, "Vehicle / driver", -1), a("dd", null, D(h.value.vehicle_registration_number || "None") + " · " + D(h.value.driver_name || "None"), 1)]),
							a("div", null, [o[12] ||= a("dt", { class: "text-xs text-subtle" }, "LRs / stops", -1), a("dd", null, D(h.value.legs_count || 0) + " / " + D(h.value.stops_count || 0), 1)]),
							a("div", null, [o[13] ||= a("dt", { class: "text-xs text-subtle" }, "Tracking phone", -1), a("dd", null, D(h.value.selected_device?.label || "None — start later"), 1)]),
							a("div", null, [o[14] ||= a("dt", { class: "text-xs text-subtle" }, "Lorry Receipt", -1), a("dd", null, D(h.value.lorry_receipt_id ? "Linked" : "DOCUMENT PENDING"), 1)])
						]),
						v.value ? (b(), i("p", nt, D(v.value), 1)) : r("", !0),
						a("div", rt, [c(l, {
							variant: "primary-outline",
							onClick: o[3] ||= (e) => h.value = null
						}, {
							default: P(() => [...o[15] ||= [s("Review again", -1)]]),
							_: 1
						}), c(l, {
							loading: g.value,
							onClick: H
						}, {
							default: P(() => [...o[16] ||= [s("Dispatch Trip", -1)]]),
							_: 1
						}, 8, ["loading"])])
					])) : r("", !0)]),
					_: 1
				}, 8, ["show"])
			]);
		};
	}
}), at = {
	"data-overflow": "",
	class: "inline-flex size-11 items-center justify-center rounded-lg border border-line-default bg-surface text-body hover:bg-hover md:size-9"
}, ot = /* @__PURE__ */ l({
	__name: "PodCenterActions",
	props: { card: {} },
	emits: [
		"upload",
		"download",
		"viewTrip"
	],
	setup(e, { emit: t }) {
		let i = t;
		return (t, o) => {
			let l = T("BaseIcon"), u = T("BaseDropdownItem"), d = T("BaseDropdown");
			return b(), n(d, { label: `Actions for ${e.card.number}` }, {
				activator: P(() => [a("span", at, [c(l, {
					name: "EllipsisHorizontalIcon",
					class: "size-5"
				})])]),
				default: P(() => [
					c(u, { onClick: o[0] ||= (t) => i("upload", e.card) }, {
						default: P(() => [c(l, {
							name: "ArrowUpTrayIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), o[3] ||= s("Upload POD ", -1)]),
						_: 1
					}),
					e.card.pdf_url ? (b(), n(u, {
						key: 0,
						onClick: o[1] ||= (t) => i("download", e.card)
					}, {
						default: P(() => [c(l, {
							name: "ArrowDownTrayIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), o[4] ||= s("Download LR ", -1)]),
						_: 1
					})) : r("", !0),
					e.card.current_trip ? (b(), n(u, {
						key: 1,
						onClick: o[2] ||= (t) => i("viewTrip", e.card)
					}, {
						default: P(() => [c(l, {
							name: "TruckIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), o[5] ||= s("View Trip ", -1)]),
						_: 1
					})) : r("", !0)
				]),
				_: 1
			}, 8, ["label"]);
		};
	}
});
//#endregion
//#region resources/js/support/download.ts
function st(e, t) {
	return e?.match(/filename="?([^";]+)"?/i)?.[1] || t;
}
async function ct(e, t, n) {
	let r = await e.get(t, { responseType: "blob" }), i = URL.createObjectURL(r.data), a = document.createElement("a");
	a.href = i, a.download = st(r.headers["content-disposition"], n), a.style.display = "none", document.body.appendChild(a), a.click(), a.remove(), window.setTimeout(() => URL.revokeObjectURL(i), 1e3);
}
//#endregion
//#region ../../resources/scripts/features/company/invoices/components/LrPodPanel.vue?vue&type=script&setup=true&lang.ts
var lt = { class: "mb-3 flex flex-wrap items-center justify-between gap-2" }, ut = { class: "font-semibold text-section text-heading" }, dt = {
	key: 0,
	class: "text-xs font-medium text-danger"
}, ft = {
	key: 0,
	class: "text-sm text-muted"
}, pt = { class: "flex flex-wrap items-center gap-2" }, mt = ["onClick"], ht = ["onClick"], gt = {
	key: 0,
	class: "mt-2 text-sm text-status-red"
}, _t = {
	key: 1,
	class: "mt-2 flex flex-wrap gap-2"
}, vt = {
	key: 2,
	class: "mt-2"
}, yt = {
	key: 3,
	class: "mt-3 rounded-md bg-surface-secondary p-3"
}, bt = { class: "block text-xs font-medium text-body" }, xt = ["placeholder"], St = { class: "mt-2 flex gap-2" }, Ct = {
	key: 3,
	role: "status",
	class: "mt-2 text-sm text-muted"
}, wt = { class: "p-6" }, Tt = { class: "text-sm text-muted" }, Et = { class: "mt-5 flex justify-end gap-2" }, Dt = /* @__PURE__ */ l({
	__name: "LrPodPanel",
	props: {
		files: {},
		required: { type: Boolean },
		canEdit: { type: Boolean },
		canReview: {
			type: Boolean,
			default: !1
		},
		uploadFile: {},
		reviewFile: {},
		downloadFile: {},
		removeFile: {}
	},
	emits: ["changed", "error"],
	setup(t, { emit: o }) {
		let l = t, u = o, f = d()?.appContext.config.globalProperties.$t, p = S(!1), m = S(0), h = S(null), g = S(null), v = S(null), y = S(""), x = S(null);
		function w(e) {
			return f(e === "APPROVED" ? "lr_receipts.pod_approved" : e === "REJECTED" ? "lr_receipts.pod_rejected" : "lr_receipts.pod_pending_review");
		}
		function E(e) {
			return e === "APPROVED" ? "bg-alert-success-bg text-alert-success-text" : e === "REJECTED" ? "bg-alert-error-bg text-alert-error-text" : "bg-alert-warning-bg text-alert-warning-text";
		}
		function O(e) {
			v.value = e, y.value = "";
		}
		async function k(e, t) {
			if (g.value !== null) return;
			let n = y.value.trim();
			if (!(t === "REJECTED" && !n)) {
				g.value = e.id;
				try {
					await l.reviewFile(e, t, t === "REJECTED" ? n : null), v.value = null, y.value = "", u("changed");
				} catch (e) {
					u("error", e);
				} finally {
					g.value = null;
				}
			}
		}
		function j(e, t) {
			h.value = t instanceof File ? t : null;
		}
		async function M() {
			if (!(!h.value || p.value)) {
				p.value = !0;
				try {
					await l.uploadFile(h.value), h.value = null, m.value++, u("changed");
				} catch (e) {
					u("error", e);
				} finally {
					p.value = !1;
				}
			}
		}
		async function N(e) {
			try {
				await l.downloadFile(e);
			} catch (e) {
				u("error", e);
			}
		}
		async function I() {
			if (!(!x.value || p.value)) {
				p.value = !0;
				try {
					await l.removeFile(x.value), x.value = null, u("changed");
				} catch (e) {
					u("error", e);
				} finally {
					p.value = !1;
				}
			}
		}
		return (o, l) => {
			let u = T("BaseButton"), d = T("BaseFileUploader"), f = T("BaseInputGroup"), S = T("BaseCard"), L = T("BaseModal");
			return b(), i(e, null, [c(S, { "container-class": "p-4 md:p-5" }, {
				default: P(() => [
					a("div", lt, [a("h2", ut, D(o.$t("lr_receipts.pod")), 1), t.required && !t.files.length ? (b(), i("span", dt, D(o.$t("lr_receipts.pod_missing")), 1)) : r("", !0)]),
					t.files.length ? r("", !0) : (b(), i("p", ft, D(o.$t("lr_receipts.no_pod")), 1)),
					(b(!0), i(e, null, C(t.files, (e) => (b(), i("div", {
						key: e.id,
						class: "border-b border-line-light py-3 last:border-b-0"
					}, [
						a("div", pt, [
							a("button", {
								type: "button",
								class: "min-w-0 flex-1 truncate text-start text-sm text-primary-600",
								onClick: (t) => N(e)
							}, D(e.name), 9, mt),
							a("span", { class: _(["rounded-full px-2 py-0.5 text-xs font-medium", E(e.status)]) }, D(w(e.status)), 3),
							t.canEdit ? (b(), i("button", {
								key: 0,
								type: "button",
								class: "shrink-0 text-sm text-subtle hover:text-heading",
								onClick: (t) => x.value = e
							}, D(o.$t("lr_receipts.remove_pod")), 9, ht)) : r("", !0)
						]),
						e.status === "REJECTED" && e.rejection_reason ? (b(), i("p", gt, D(e.rejection_reason), 1)) : r("", !0),
						t.canReview && e.status !== "REJECTED" ? (b(), i("div", _t, [e.status === "APPROVED" ? r("", !0) : (b(), n(u, {
							key: 0,
							size: "sm",
							loading: g.value === e.id,
							onClick: (t) => k(e, "APPROVED")
						}, {
							default: P(() => [s(D(o.$t("lr_receipts.approve_pod")), 1)]),
							_: 1
						}, 8, ["loading", "onClick"])), c(u, {
							size: "sm",
							variant: "white",
							disabled: g.value !== null,
							onClick: (t) => O(e.id)
						}, {
							default: P(() => [s(D(o.$t("lr_receipts.reject_pod")), 1)]),
							_: 1
						}, 8, ["disabled", "onClick"])])) : r("", !0),
						e.status === "REJECTED" && t.canReview ? (b(), i("div", vt, [c(u, {
							size: "sm",
							loading: g.value === e.id,
							onClick: (t) => k(e, "APPROVED")
						}, {
							default: P(() => [s(D(o.$t("lr_receipts.approve_pod")), 1)]),
							_: 1
						}, 8, ["loading", "onClick"])])) : r("", !0),
						v.value === e.id ? (b(), i("div", yt, [a("label", bt, [s(D(o.$t("lr_receipts.pod_rejection_reason")) + " ", 1), F(a("textarea", {
							"onUpdate:modelValue": l[0] ||= (e) => y.value = e,
							rows: "2",
							class: "mt-1 w-full",
							placeholder: o.$t("lr_receipts.pod_rejection_placeholder")
						}, null, 8, xt), [[A, y.value]])]), a("div", St, [c(u, {
							size: "sm",
							variant: "danger",
							loading: g.value === e.id,
							disabled: !y.value.trim() || g.value !== null,
							onClick: (t) => k(e, "REJECTED")
						}, {
							default: P(() => [s(D(o.$t("lr_receipts.confirm_reject_pod")), 1)]),
							_: 1
						}, 8, [
							"loading",
							"disabled",
							"onClick"
						]), c(u, {
							size: "sm",
							variant: "white",
							onClick: l[1] ||= (e) => v.value = null
						}, {
							default: P(() => [s(D(o.$t("general.cancel")), 1)]),
							_: 1
						})])])) : r("", !0)
					]))), 128)),
					t.canEdit && !t.files.length ? (b(), n(f, {
						key: 1,
						label: o.$t("lr_receipts.upload_pod"),
						class: "mt-3"
					}, {
						default: P(() => [(b(), n(d, {
							key: m.value,
							avatar: !0,
							"show-default-avatar": !1,
							accept: ".pdf,.jpg,.jpeg,.png,.webp",
							onChange: j,
							onRemove: l[2] ||= (e) => h.value = null
						}))]),
						_: 1
					}, 8, ["label"])) : r("", !0),
					t.canEdit && !t.files.length ? (b(), n(u, {
						key: 2,
						class: "mt-5 w-auto self-start",
						loading: p.value,
						disabled: !h.value || p.value,
						onClick: M
					}, {
						default: P(() => [s(D(o.$t("lr_receipts.upload_pod")), 1)]),
						_: 1
					}, 8, ["loading", "disabled"])) : r("", !0),
					p.value ? (b(), i("p", Ct, D(o.$t("lr_receipts.loading")), 1)) : r("", !0)
				]),
				_: 1
			}), c(L, {
				show: !!x.value,
				closable: "",
				size: "lg",
				onClose: l[4] ||= (e) => x.value = null
			}, {
				header: P(() => [s(D(o.$t("general.are_you_sure")), 1)]),
				default: P(() => [a("div", wt, [a("p", Tt, D(o.$t("lr_receipts.confirm_remove_pod")), 1), a("div", Et, [c(u, {
					variant: "white",
					disabled: p.value,
					onClick: l[3] ||= (e) => x.value = null
				}, {
					default: P(() => [s(D(o.$t("general.cancel")), 1)]),
					_: 1
				}, 8, ["disabled"]), c(u, {
					variant: "danger",
					loading: p.value,
					onClick: I
				}, {
					default: P(() => [s(D(o.$t("general.ok")), 1)]),
					_: 1
				}, 8, ["loading"])])])]),
				_: 1
			}, 8, ["show"])], 64);
		};
	}
}), Ot = { class: "space-y-5" }, kt = {
	class: "flex gap-1 overflow-x-auto border-b border-line-default",
	"aria-label": "POD queues"
}, At = ["aria-current", "onClick"], jt = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Mt = { class: "font-medium text-heading" }, Nt = { class: "text-body" }, Pt = ["aria-label", "onClick"], Ft = { key: 1 }, It = { class: "mt-0.5 block text-xs text-muted" }, Lt = { key: 1 }, Rt = { class: "p-5" }, zt = {
	key: 0,
	class: "flex justify-center py-10",
	role: "status"
}, Bt = {
	key: 0,
	class: "mb-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Vt = 8, Ht = /* @__PURE__ */ l({
	__name: "PodCenterPage",
	props: {
		client: { type: [Function, Object] },
		router: {},
		period: {}
	},
	emits: ["period-resolved"],
	setup(t, { emit: o }) {
		let l = t, u = o, d = l.router, f = S(null), p = S("MISSING"), m = S([]), h = x({
			current_page: 1,
			last_page: 1,
			total: 0
		}), g = S(""), v = S(null), y = S(null), w = S([]), E = S(!1), O = S(!1), k = S(""), A = S(!1), j = x({
			edit: !1,
			review: !1
		}), N = 0, F = 0, I = [
			{
				id: "ALL",
				label: "All"
			},
			{
				id: "MISSING",
				label: "Missing"
			},
			{
				id: "PENDING",
				label: "Pending Approval"
			},
			{
				id: "REJECTED",
				label: "Rejected"
			}
		], L = [
			{
				key: "invoice_number",
				label: "LR Number",
				sortable: !0,
				mobile: "title"
			},
			{
				key: "parties",
				label: "Consignor / Consignee",
				sortable: !1,
				mobile: "subtitle"
			},
			{
				key: "current_trip",
				label: "Trip / Delivery",
				sortable: !1,
				mobile: "trailing-sub"
			},
			{
				key: "pod_status",
				label: "POD",
				sortable: !1,
				mobile: "badge"
			},
			{
				key: "actions",
				label: "Actions",
				tdClass: "text-end text-sm font-medium",
				thClass: "text-end",
				sortable: !1,
				mobile: "actions"
			}
		];
		async function R({ page: e, sort: t }) {
			let n = ++N;
			g.value = "";
			let r = {
				...Te(t),
				...be(l.period),
				page: e,
				per_page: Vt,
				include_closed: 1
			};
			[
				"MISSING",
				"PENDING",
				"REJECTED"
			].includes(p.value) && (r.pod_status = p.value);
			try {
				let e = await $.board(l.client, r);
				return n === N ? (m.value = e.data, u("period-resolved", e.meta.period), Object.assign(h, e.meta), {
					data: e.data,
					pagination: Ee(e.meta, e.data.length, Vt)
				}) : {
					data: m.value,
					pagination: Ee(h, m.value.length, Vt)
				};
			} catch (e) {
				throw g.value = e?.response?.data?.message || "Could not load POD records.", e;
			}
		}
		function z() {
			f.value?.refresh();
		}
		M(() => l.period, z, { deep: !0 });
		function B(e) {
			p.value !== e && (p.value = e, z());
		}
		function V(e) {
			e.current_trip && d.push(`/admin/modules/lr-receipts/trips/${e.current_trip.id}`);
		}
		async function H(e) {
			if (!(!e.pdf_url || v.value !== null)) {
				v.value = e.id, g.value = "";
				try {
					await ct(l.client, e.pdf_url, `${e.number}.pdf`);
				} catch (e) {
					g.value = e?.response?.data?.message || "The LR Receipt could not be downloaded.";
				} finally {
					v.value = null;
				}
			}
		}
		async function U(e) {
			y.value = e, w.value = [], O.value = !1, A.value = !1, j.edit = !1, j.review = !1, await G(!0);
		}
		function W() {
			F++, y.value = null, w.value = [], E.value = !1, O.value = !1, k.value = "";
		}
		async function G(e = !1) {
			if (!y.value) return;
			let t = ++F;
			e && (E.value = !0), k.value = "";
			try {
				let e = await l.client.get(`/api/v1/invoices/${y.value.id}/related-documents`);
				if (t !== F || !y.value) return;
				let n = e.data.data;
				w.value = n?.pod?.files || [], A.value = !!n?.pod?.required, j.edit = !!n?.capabilities?.manage_pod, j.review = !!n?.capabilities?.review_pod, O.value = !0;
			} catch (n) {
				t === F && (k.value = n?.response?.data?.message || "Could not load proof of delivery.", e && (O.value = !1));
			} finally {
				t === F && (E.value = !1);
			}
		}
		async function K() {
			await G(), z();
		}
		function J(e) {
			k.value = e?.response?.data?.message || "The POD action could not be completed.";
		}
		async function ee(e) {
			y.value && (k.value = "", await $.uploadPod(l.client, y.value.id, e));
		}
		async function Y(e, t, n) {
			y.value && (k.value = "", await l.client.post(`/api/v1/invoices/${y.value.id}/pod/${e.id}/review`, {
				status: t,
				rejection_reason: n
			}));
		}
		async function X(e) {
			k.value = "", await ct(l.client, e.url, e.name);
		}
		async function Z(e) {
			y.value && (k.value = "", await l.client.delete(`/api/v1/invoices/${y.value.id}/pod/${e.id}`));
		}
		return (t, o) => {
			let l = T("BaseTable"), u = T("BaseSpinner"), d = T("BaseButton"), m = T("BaseModal");
			return b(), i("div", Ot, [
				a("nav", kt, [(b(), i(e, null, C(I, (e) => a("button", {
					key: e.id,
					type: "button",
					class: _(["border-b-2 px-4 py-2 text-sm font-medium whitespace-nowrap", p.value === e.id ? "border-primary-500 text-primary-600" : "border-transparent text-muted"]),
					"aria-current": p.value === e.id ? "page" : void 0,
					onClick: (t) => B(e.id)
				}, D(e.label), 11, At)), 64))]),
				g.value ? (b(), i("p", jt, D(g.value), 1)) : r("", !0),
				c(l, {
					ref_key: "tableRef",
					ref: f,
					data: R,
					columns: L,
					"placeholder-count": 8,
					"no-results-message": "No records in this queue.",
					caption: "POD Center records"
				}, {
					"cell-invoice_number": P(({ row: e }) => [a("span", Mt, D(e.data.number), 1)]),
					"cell-parties": P(({ row: e }) => [a("span", Nt, D(e.data.consignor || "—") + " / " + D(e.data.consignee || "—"), 1)]),
					"cell-current_trip": P(({ row: e }) => [e.data.current_trip ? (b(), i("button", {
						key: 0,
						type: "button",
						class: "font-medium text-primary-600 hover:text-primary-700",
						"aria-label": `Open Trip ${e.data.current_trip.number}`,
						onClick: (t) => V(e.data)
					}, D(e.data.current_trip.number), 9, Pt)) : (b(), i("span", Ft, "No current Trip")), a("span", It, D(e.data.status.replaceAll("_", " ")), 1)]),
					"cell-pod_status": P(({ row: e }) => [e.data.pod_status ? (b(), n(q, {
						key: 0,
						kind: "pod",
						status: e.data.pod_status
					}, null, 8, ["status"])) : (b(), i("span", Lt, "—"))]),
					"cell-actions": P(({ row: e }) => [c(ot, {
						card: e.data,
						onUpload: U,
						onDownload: H,
						onViewTrip: V
					}, null, 8, ["card"])]),
					_: 1
				}, 512),
				c(m, {
					show: !!y.value,
					closable: "",
					size: "sm",
					onClose: W
				}, {
					header: P(() => [s("Proof of Delivery · " + D(y.value?.number), 1)]),
					default: P(() => [a("div", Rt, [E.value ? (b(), i("div", zt, [c(u, { class: "size-7 text-subtle" }), o[1] ||= a("span", { class: "sr-only" }, "Loading proof of delivery", -1)])) : y.value ? (b(), i(e, { key: 1 }, [k.value ? (b(), i("p", Bt, D(k.value), 1)) : r("", !0), O.value ? (b(), n(Dt, {
						key: y.value.id,
						files: w.value,
						required: A.value,
						"can-edit": j.edit,
						"can-review": j.review,
						"upload-file": ee,
						"review-file": Y,
						"download-file": X,
						"remove-file": Z,
						onChanged: K,
						onError: J
					}, null, 8, [
						"files",
						"required",
						"can-edit",
						"can-review"
					])) : (b(), n(d, {
						key: 1,
						variant: "white",
						size: "sm",
						onClick: o[0] ||= (e) => G(!0)
					}, {
						default: P(() => [...o[2] ||= [s("Retry", -1)]]),
						_: 1
					}))], 64)) : r("", !0)])]),
					_: 1
				}, 8, ["show"])
			]);
		};
	}
}), Ut = { class: "space-y-5 p-4 md:p-6" }, Wt = { class: "flex flex-wrap items-end justify-between gap-x-4 gap-y-2 border-b border-line-default" }, Gt = {
	class: "flex gap-1 overflow-x-auto",
	"aria-label": "Transport sections"
}, Kt = ["aria-current", "onClick"], qt = {
	key: 0,
	class: "flex shrink-0 flex-wrap gap-2 pb-2"
}, Jt = /* @__PURE__ */ l({
	__name: "DispatchOperationsLayout",
	props: {
		client: { type: [Function, Object] },
		router: {},
		notify: { type: Function }
	},
	setup(o) {
		let l = o, u = l.client, d = l.router, f = l.notify, p = [
			{
				id: "board",
				label: "Trip Board",
				path: "/admin/modules/lr-receipts/dispatch-board"
			},
			{
				id: "trips",
				label: "Trips",
				path: "/admin/modules/lr-receipts/trips"
			},
			{
				id: "pod",
				label: "POD Center",
				path: "/admin/modules/lr-receipts/pod-center"
			}
		], m = t(() => {
			let e = d.currentRoute.value.path;
			return /\/trips\/?$/.test(e) ? "trips" : /\/pod-center\/?$/.test(e) ? "pod" : "board";
		}), h = d.currentRoute.value.query, g = S(h.view === "list" ? "list" : "board"), v = S(!1), y = ve(), x = typeof h.period == "string" ? h.period : y?.preset || "this_month", w = S(typeof h.from_date == "string" && typeof h.to_date == "string" ? {
			preset: x,
			from: h.from_date,
			to: h.to_date
		} : typeof h.period == "string" ? _e(x) : y || _e("this_month"));
		ye(w.value);
		let E = S(null), O = t(() => {
			let e = E.value || (w.value.from && w.value.to ? {
				from: w.value.from,
				to: w.value.to
			} : null);
			return e ? Se(e.from, e.to) : "";
		});
		async function A(e) {
			ye(w.value), await d.push({
				path: e,
				query: xe(w.value)
			}), v.value = !1;
		}
		return M(w, (e) => {
			ye(e), E.value = null;
			let t = {
				...d.currentRoute.value.query,
				...xe(e)
			};
			JSON.stringify(t) !== JSON.stringify(d.currentRoute.value.query) && d.replace({ query: t });
		}, { deep: !0 }), (t, o) => {
			let l = T("BasePeriodPicker"), h = T("BaseButton"), y = T("BasePageHeader"), x = T("BaseIcon");
			return b(), i("div", Ut, [
				c(y, {
					title: "Trips",
					"phone-actions": "inline"
				}, {
					actions: P(() => [c(l, {
						modelValue: w.value,
						"onUpdate:modelValue": o[0] ||= (e) => w.value = e,
						presets: k(he),
						summary: O.value
					}, null, 8, [
						"modelValue",
						"presets",
						"summary"
					]), c(h, { onClick: o[1] ||= (e) => k(d).push("/admin/modules/lr-receipts/trips/create") }, {
						default: P(() => [...o[7] ||= [s("New Trip", -1)]]),
						_: 1
					})]),
					_: 1
				}),
				o[9] ||= a("p", { class: "-mt-3 text-sm text-muted" }, "Every LR in Sight. Every Action on Time.", -1),
				a("div", Wt, [a("nav", Gt, [(b(), i(e, null, C(p, (e) => a("button", {
					key: e.id,
					type: "button",
					class: _(["shrink-0 border-b-2 px-4 py-2 text-sm font-medium", m.value === e.id ? "border-primary-500 text-primary-600" : "border-transparent text-muted hover:text-heading"]),
					"aria-current": m.value === e.id ? "page" : void 0,
					onClick: (t) => A(e.path)
				}, D(e.label), 11, Kt)), 64))]), m.value === "board" ? (b(), i("div", qt, [c(h, {
					variant: "primary-outline",
					size: "sm",
					onClick: o[2] ||= (e) => g.value = g.value === "board" ? "list" : "board"
				}, {
					default: P(() => [s(D(g.value === "board" ? "List View" : "Board View"), 1)]),
					_: 1
				}), c(h, {
					variant: "primary-outline",
					size: "sm",
					"aria-expanded": v.value,
					onClick: o[3] ||= (e) => v.value = !v.value
				}, {
					right: P((e) => [c(x, {
						name: v.value ? "XMarkIcon" : "FunnelIcon",
						class: _(e.class)
					}, null, 8, ["name", "class"])]),
					default: P(() => [o[8] ||= s(" Filter ", -1)]),
					_: 1
				}, 8, ["aria-expanded"])])) : r("", !0)]),
				m.value === "board" ? (b(), n(Ue, {
					key: 0,
					client: k(u),
					router: k(d),
					notify: k(f),
					period: w.value,
					view: g.value,
					"show-filters": v.value,
					onPeriodResolved: o[4] ||= (e) => E.value = e
				}, null, 8, [
					"client",
					"router",
					"notify",
					"period",
					"view",
					"show-filters"
				])) : m.value === "trips" ? (b(), n(it, {
					key: 1,
					client: k(u),
					router: k(d),
					period: w.value,
					onPeriodResolved: o[5] ||= (e) => E.value = e
				}, null, 8, [
					"client",
					"router",
					"period"
				])) : (b(), n(Ht, {
					key: 2,
					client: k(u),
					router: k(d),
					period: w.value,
					onPeriodResolved: o[6] ||= (e) => E.value = e
				}, null, 8, [
					"client",
					"router",
					"period"
				]))
			]);
		};
	}
}), Yt = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Xt = { class: "grid gap-4 md:grid-cols-2" }, Zt = {
	key: 1,
	class: "grid gap-4 md:grid-cols-2"
}, Qt = { class: "grid gap-4 md:grid-cols-2" }, $t = { class: "flex justify-end gap-2" }, en = /* @__PURE__ */ l({
	__name: "TripPartyProfileModal",
	props: {
		show: { type: Boolean },
		kind: {},
		profile: {},
		initialName: {},
		client: { type: [Function, Object] }
	},
	emits: ["close", "saved"],
	setup(o, { emit: l }) {
		let u = o, d = l, f = S(!1), p = S(""), m = x({
			name: "",
			phone: "",
			code: "",
			address: "",
			pan_number: "",
			bank_account_no: "",
			licence_no: "",
			licence_date: "",
			licence_issued_by: "",
			rto_address: "",
			valid_up_to: "",
			advice_date: ""
		}), h = t(() => u.kind.charAt(0).toUpperCase() + u.kind.slice(1));
		function g() {
			p.value = "", Object.keys(m).forEach((e) => {
				m[e] = "";
			}), u.profile ? Object.keys(m).forEach((e) => {
				m[e] = u.profile[e] || "";
			}) : m.name = u.initialName || "";
		}
		M(() => [
			u.show,
			u.profile?.id,
			u.initialName
		], g, { immediate: !0 });
		async function _() {
			f.value = !0, p.value = "";
			try {
				let e = {
					...m,
					type: u.kind,
					customer_id: u.profile?.customer_id || null
				}, t = await (u.profile ? u.client.put(`/api/v1/lorry-party-profiles/${u.profile.id}`, e) : u.client.post("/api/v1/lorry-party-profiles", e));
				d("saved", t.data.data);
			} catch (e) {
				p.value = e?.response?.data?.message || "Party profile could not be saved.";
			} finally {
				f.value = !1;
			}
		}
		return (t, l) => {
			let u = T("BaseInput"), d = T("BaseInputGroup"), g = T("BaseTextarea"), v = T("BaseButton"), y = T("BaseModal");
			return b(), n(y, {
				show: o.show,
				size: "md",
				closable: "",
				onClose: l[13] ||= (e) => t.$emit("close")
			}, {
				header: P(() => [s(D(o.profile ? "Edit" : "Add New Party") + " — " + D(h.value), 1)]),
				default: P(() => [a("form", {
					class: "space-y-4 p-6",
					onSubmit: L(_, ["prevent"])
				}, [
					p.value ? (b(), i("p", Yt, D(p.value), 1)) : r("", !0),
					c(d, {
						label: "Name",
						required: ""
					}, {
						default: P(() => [c(u, {
							modelValue: m.name,
							"onUpdate:modelValue": l[0] ||= (e) => m.name = e,
							required: ""
						}, null, 8, ["modelValue"])]),
						_: 1
					}),
					a("div", Xt, [c(d, { label: "Phone" }, {
						default: P(() => [c(u, {
							modelValue: m.phone,
							"onUpdate:modelValue": l[1] ||= (e) => m.phone = e
						}, null, 8, ["modelValue"])]),
						_: 1
					}), c(d, { label: "Code" }, {
						default: P(() => [c(u, {
							modelValue: m.code,
							"onUpdate:modelValue": l[2] ||= (e) => m.code = e
						}, null, 8, ["modelValue"])]),
						_: 1
					})]),
					c(d, { label: "Address" }, {
						default: P(() => [c(g, {
							modelValue: m.address,
							"onUpdate:modelValue": l[3] ||= (e) => m.address = e,
							rows: 2
						}, null, 8, ["modelValue"])]),
						_: 1
					}),
					o.kind === "driver" ? r("", !0) : (b(), i("div", Zt, [c(d, { label: "PAN" }, {
						default: P(() => [c(u, {
							modelValue: m.pan_number,
							"onUpdate:modelValue": l[4] ||= (e) => m.pan_number = e
						}, null, 8, ["modelValue"])]),
						_: 1
					}), c(d, { label: "Bank account" }, {
						default: P(() => [c(u, {
							modelValue: m.bank_account_no,
							"onUpdate:modelValue": l[5] ||= (e) => m.bank_account_no = e
						}, null, 8, ["modelValue"])]),
						_: 1
					})])),
					o.kind === "driver" ? (b(), i(e, { key: 2 }, [a("div", Qt, [
						c(d, { label: "Licence number" }, {
							default: P(() => [c(u, {
								modelValue: m.licence_no,
								"onUpdate:modelValue": l[6] ||= (e) => m.licence_no = e
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(d, { label: "Licence date" }, {
							default: P(() => [c(u, {
								modelValue: m.licence_date,
								"onUpdate:modelValue": l[7] ||= (e) => m.licence_date = e,
								type: "date"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(d, { label: "Licence issued by" }, {
							default: P(() => [c(u, {
								modelValue: m.licence_issued_by,
								"onUpdate:modelValue": l[8] ||= (e) => m.licence_issued_by = e
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(d, { label: "Valid until" }, {
							default: P(() => [c(u, {
								modelValue: m.valid_up_to,
								"onUpdate:modelValue": l[9] ||= (e) => m.valid_up_to = e,
								type: "date"
							}, null, 8, ["modelValue"])]),
							_: 1
						})
					]), c(d, { label: "RTO address" }, {
						default: P(() => [c(g, {
							modelValue: m.rto_address,
							"onUpdate:modelValue": l[10] ||= (e) => m.rto_address = e,
							rows: 2
						}, null, 8, ["modelValue"])]),
						_: 1
					})], 64)) : r("", !0),
					o.kind === "broker" ? (b(), n(d, {
						key: 3,
						label: "Advice date"
					}, {
						default: P(() => [c(u, {
							modelValue: m.advice_date,
							"onUpdate:modelValue": l[11] ||= (e) => m.advice_date = e,
							type: "date"
						}, null, 8, ["modelValue"])]),
						_: 1
					})) : r("", !0),
					a("div", $t, [c(v, {
						type: "button",
						variant: "primary-outline",
						onClick: l[12] ||= (e) => t.$emit("close")
					}, {
						default: P(() => [...l[14] ||= [s("Cancel", -1)]]),
						_: 1
					}), c(v, {
						type: "submit",
						loading: f.value
					}, {
						default: P(() => [...l[15] ||= [s("Save & Select", -1)]]),
						_: 1
					}, 8, ["loading"])])
				], 32)]),
				_: 1
			}, 8, ["show"]);
		};
	}
}), tn = {
	key: 0,
	class: "mb-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, nn = { class: "grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3" }, rn = { class: "grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-5" }, an = /* @__PURE__ */ l({
	__name: "TripLorryDetails",
	props: {
		modelValue: {},
		client: { type: [Function, Object] }
	},
	emits: ["update:modelValue", "driver-profile-change"],
	setup(n, { expose: o, emit: s }) {
		let l = n, u = s, d = [
			"owner",
			"driver",
			"broker"
		], f = {
			owner: "Owner",
			driver: "Driver",
			broker: "Broker"
		}, p = S([]), m = x({
			owner: "",
			driver: "",
			broker: ""
		}), h = S(""), _ = S(!1), y = S("owner"), w = S(""), E = S(null);
		function O(e) {
			u("update:modelValue", {
				...l.modelValue,
				...e
			});
		}
		function A(e) {
			return p.value.find((t) => t.id === l.modelValue[`${e}_profile_id`]) || null;
		}
		function j(e) {
			let t = A(e);
			return t ? {
				id: t.id,
				name: t.name,
				subtitle: t.phone || "",
				addresses: []
			} : null;
		}
		function N(e) {
			let t = m[e].trim().toLowerCase();
			return p.value.filter((t) => t.type.toLowerCase() === e).filter((e) => !t || e.name.toLowerCase().includes(t)).map((e) => ({
				id: e.id,
				name: e.name,
				subtitle: e.phone || e.code || ""
			}));
		}
		function F(e, t) {
			let n = l.modelValue[`${e}_profile_id`], r = { [`${e}_profile_id`]: t };
			l.modelValue.paid_to_profile_id === n && n !== t && (r.paid_to_profile_id = null), O(r);
		}
		let I = t(() => d.map(A).filter((e) => e !== null)), L = t(() => I.value.map((e) => ({
			id: e.id,
			label: `${e.name} (${e.type.toUpperCase()})`
		}))), R = t({
			get: () => l.modelValue.paid_to_profile_id,
			set: (e) => {
				e !== l.modelValue.paid_to_profile_id && O({ paid_to_profile_id: e });
			}
		});
		function z(e) {
			return t({
				get: () => l.modelValue[e] ? (l.modelValue[e] || 0) / 100 : "",
				set: (t) => O({ [e]: t === "" ? 0 : Math.round(Number(t) * 100) })
			});
		}
		let B = z("lorry_hire_amount"), V = z("advance_amount"), H = z("final_amount_paid"), U = t(() => (Math.max(l.modelValue.lorry_hire_amount - l.modelValue.advance_amount - (l.modelValue.final_amount_paid || 0), 0) / 100).toFixed(2));
		function W(e, t) {
			y.value = e, w.value = t || "", E.value = null, _.value = !0;
		}
		function G(e) {
			y.value = e, w.value = "", E.value = A(e), _.value = !0;
		}
		function K(e) {
			p.value = [...p.value.filter((t) => t.id !== e.id), e], F(e.type.toLowerCase(), e.id), _.value = !1;
		}
		function q() {
			return l.modelValue.paid_to_profile_id ? l.modelValue.advance_amount > l.modelValue.lorry_hire_amount ? "Advance Paid cannot be greater than Lorry Hire." : l.modelValue.advance_amount + (l.modelValue.final_amount_paid || 0) > l.modelValue.lorry_hire_amount ? "Advance Paid + Due / Final Paid cannot be greater than Lorry Hire." : "" : "Select Paid To from the selected Owner, Driver, or Broker.";
		}
		return M(() => A("driver")?.id, () => u("driver-profile-change", A("driver")), { immediate: !0 }), v(async () => {
			try {
				let { data: e } = await l.client.get("/api/v1/lorry-party-profiles");
				p.value = e.data;
			} catch (e) {
				h.value = e?.response?.data?.message || "Party profiles could not be loaded.";
			}
		}), o({ validate: q }), (t, o) => {
			let s = T("BaseContactPicker"), l = T("BaseCard"), u = T("BaseSelectInput"), p = T("BaseInputGroup"), v = T("BaseInput");
			return b(), i("div", null, [
				h.value ? (b(), i("p", tn, D(h.value), 1)) : r("", !0),
				c(l, { class: "relative z-30 mb-4" }, {
					header: P(() => [...o[5] ||= [a("h2", { class: "text-base font-semibold text-heading" }, "Select Party (Owner / Driver / Broker)", -1)]]),
					default: P(() => [a("div", nn, [(b(), i(e, null, C(d, (e) => c(s, {
						key: e,
						selected: j(e),
						choices: N(e),
						label: f[e],
						placeholder: "Click to select",
						"empty-text": "No profiles found",
						"can-create": !0,
						"can-edit": !0,
						"create-label": "Add New Party",
						"edit-label": "Edit",
						onSearch: (t) => m[e] = t,
						onSelect: (t) => F(e, Number(t)),
						onClear: (t) => F(e, null),
						onCreate: (t) => W(e, t),
						onEdit: (t) => G(e)
					}, null, 8, [
						"selected",
						"choices",
						"label",
						"onSearch",
						"onSelect",
						"onClear",
						"onCreate",
						"onEdit"
					])), 64))])]),
					_: 1
				}),
				c(l, { class: "relative z-20" }, {
					header: P(() => [...o[6] ||= [a("h2", { class: "text-base font-semibold text-heading" }, "Freight Rate Card", -1)]]),
					default: P(() => [a("div", rn, [
						c(p, {
							label: "Paid To",
							required: ""
						}, {
							default: P(() => [c(u, {
								modelValue: R.value,
								"onUpdate:modelValue": o[0] ||= (e) => R.value = e,
								options: L.value,
								"value-prop": "id",
								"label-key": "label",
								placeholder: "Select Owner, Driver, or Broker"
							}, null, 8, ["modelValue", "options"])]),
							_: 1
						}),
						c(p, {
							label: "Lorry Hire",
							required: ""
						}, {
							default: P(() => [c(v, {
								modelValue: k(B),
								"onUpdate:modelValue": o[1] ||= (e) => g(B) ? B.value = e : null,
								type: "number",
								min: "0",
								step: "0.01"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(p, { label: "Advance Paid" }, {
							default: P(() => [c(v, {
								modelValue: k(V),
								"onUpdate:modelValue": o[2] ||= (e) => g(V) ? V.value = e : null,
								type: "number",
								min: "0",
								step: "0.01"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(p, { label: "Due / Final Paid" }, {
							default: P(() => [c(v, {
								modelValue: k(H),
								"onUpdate:modelValue": o[3] ||= (e) => g(H) ? H.value = e : null,
								type: "number",
								min: "0",
								step: "0.01"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(p, { label: "Balance Due" }, {
							default: P(() => [c(v, {
								"model-value": U.value,
								readonly: ""
							}, null, 8, ["model-value"])]),
							_: 1
						})
					])]),
					_: 1
				}),
				c(en, {
					show: _.value,
					kind: y.value,
					profile: E.value,
					"initial-name": w.value,
					client: n.client,
					onClose: o[4] ||= (e) => _.value = !1,
					onSaved: K
				}, null, 8, [
					"show",
					"kind",
					"profile",
					"initial-name",
					"client"
				])
			]);
		};
	}
});
//#endregion
//#region ../../node_modules/@vueuse/shared/dist/index.js
function on(e, t) {
	return f() ? (y(e, t), !0) : !1;
}
var sn = /* @__PURE__ */ new WeakMap(), cn = (...e) => {
	let t = e[0], n = d()?.proxy ?? f();
	if (n == null && !m()) throw Error("injectLocal must be called in setup");
	return n && sn.has(n) && t in sn.get(n) ? sn.get(n)[t] : h(...e);
}, ln = typeof window < "u" && typeof document < "u";
typeof WorkerGlobalScope < "u" && globalThis instanceof WorkerGlobalScope;
var un = Object.prototype.toString, dn = (e) => un.call(e) === "[object Object]", fn = () => {};
function pn(e, t) {
	function n(...n) {
		return new Promise((r, i) => {
			Promise.resolve(e(() => t.apply(this, n), {
				fn: t,
				thisArg: this,
				args: n
			})).then(r).catch(i);
		});
	}
	return n;
}
var mn = (e) => e();
function hn(e, t = {}) {
	let n, r, i = fn, a = (e) => {
		clearTimeout(e), i(), i = fn;
	}, o;
	return (s) => {
		let c = O(e), l = O(t.maxWait);
		return n && a(n), c <= 0 || l !== void 0 && l <= 0 ? (r &&= (a(r), void 0), Promise.resolve(s())) : new Promise((e, u) => {
			i = t.rejectOnCancel ? u : e, o = s, l && !r && (r = setTimeout(() => {
				n && a(n), r = void 0, e(o());
			}, l)), n = setTimeout(() => {
				r && a(r), r = void 0, e(s());
			}, c);
		});
	};
}
function gn(e) {
	return e.endsWith("rem") ? Number.parseFloat(e) * 16 : Number.parseFloat(e);
}
function _n(e) {
	return Array.isArray(e) ? e : [e];
}
function vn(e) {
	if (!ln) return e;
	let t = 0, n, r, i = () => {
		--t, r && t <= 0 && (r.stop(), n = void 0, r = void 0);
	};
	return ((...a) => (t += 1, r || (r = u(!0), n = r.run(() => e(...a))), on(i), n));
}
function yn(e, t, n = {}) {
	let { eventFilter: r = mn, ...i } = n;
	return M(e, pn(r, t), i);
}
function bn(e, t, n = {}) {
	let { debounce: r = 0, maxWait: i = void 0, ...a } = n;
	return yn(e, t, {
		...a,
		eventFilter: hn(r, { maxWait: i })
	});
}
var xn = bn;
function Sn(e, t, n) {
	return M(e, t, {
		...n,
		immediate: !0
	});
}
//#endregion
//#region ../../node_modules/@vueuse/core/dist/index.js
var Cn = ln ? window : void 0;
ln && window.document, ln && window.navigator, ln && window.location;
function wn(e) {
	let t = O(e);
	return t?.$el ?? t;
}
function Tn(...e) {
	let n = (e, t, n, r) => (e.addEventListener(t, n, r), () => e.removeEventListener(t, n, r)), r = t(() => {
		let t = _n(O(e[0])).filter((e) => e != null);
		return t.every((e) => typeof e != "string") ? t : void 0;
	});
	return Sn(() => [
		r.value?.map((e) => wn(e)) ?? [Cn].filter((e) => e != null),
		_n(O(r.value ? e[1] : e[0])),
		_n(k(r.value ? e[2] : e[1])),
		O(r.value ? e[3] : e[2])
	], ([e, t, r, i], a, o) => {
		if (!e?.length || !t?.length || !r?.length) return;
		let s = dn(i) ? { ...i } : i, c = e.flatMap((e) => t.flatMap((t) => r.map((r) => n(e, t, r, s))));
		o(() => {
			c.forEach((e) => e());
		});
	}, { flush: "post" });
}
function En() {
	let e = E(!1), t = d();
	return t && v(() => {
		e.value = !0;
	}, t), e;
}
/* @__NO_SIDE_EFFECTS__ */
function Dn(e) {
	let n = En();
	return t(() => (n.value, !!e()));
}
var On = Symbol("vueuse-ssr-width");
/* @__NO_SIDE_EFFECTS__ */
function kn() {
	let e = m() ? cn(On, null) : null;
	return typeof e == "number" ? e : void 0;
}
function An(e, n = {}) {
	let { window: r = Cn, ssrWidth: i = /* @__PURE__ */ kn() } = n, a = /* @__PURE__ */ Dn(() => r && "matchMedia" in r && typeof r.matchMedia == "function"), o = E(typeof i == "number"), s = E(), c = E(!1);
	return N(() => {
		if (o.value) {
			o.value = !a.value, c.value = O(e).split(",").some((e) => {
				let t = e.includes("not all"), n = e.match(/\(\s*min-width:\s*(-?\d+(?:\.\d*)?[a-z]+\s*)\)/), r = e.match(/\(\s*max-width:\s*(-?\d+(?:\.\d*)?[a-z]+\s*)\)/), a = !!(n || r);
				return n && a && (a = i >= gn(n[1])), r && a && (a = i <= gn(r[1])), t ? !a : a;
			});
			return;
		}
		a.value && (s.value = r.matchMedia(O(e)), c.value = s.value.matches);
	}), Tn(s, "change", (e) => {
		c.value = e.matches;
	}, { passive: !0 }), t(() => c.value);
}
//#endregion
//#region resources/js/components/TripLrSelector.vue?vue&type=script&setup=true&lang.ts
var jn = { class: "mb-4 flex flex-wrap items-center justify-between gap-2" }, Mn = { class: "text-sm text-muted" }, Nn = { class: "flex flex-wrap gap-2" }, Pn = {
	key: 0,
	class: "mb-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Fn = { class: "absolute items-center start-6 top-3.5 z-10 select-none" }, In = { class: "text-body" }, Ln = { class: "font-medium text-heading" }, Rn = /* @__PURE__ */ l({
	__name: "TripLrSelector",
	props: {
		modelValue: {},
		client: { type: [Function, Object] },
		allowNewLr: { type: Boolean }
	},
	emits: ["update:modelValue", "create-lr"],
	setup(e, { emit: o }) {
		let l = e, u = o, d = S(null), f = S([]), p = S(!1), m = S(""), h = x({
			current_page: 1,
			last_page: 1,
			total: 0
		}), g = x({
			customer_id: null,
			status: "",
			from_date: "",
			to_date: "",
			search: ""
		}), v = 0, y = [{
			id: "BOOKED",
			label: "Booked"
		}, {
			id: "AWAITING_TRANSFER",
			label: "Awaiting Transfer"
		}], C = [
			{
				key: "checkbox",
				thClass: "extra w-10",
				placeholderClass: "w-10",
				sortable: !1
			},
			{
				key: "number",
				label: "Customer / LR",
				sortable: !0,
				mobile: "title"
			},
			{
				key: "route",
				label: "Route",
				sortable: !1,
				mobile: "subtitle"
			},
			{
				key: "consignee",
				label: "Consignee",
				sortable: !1,
				mobile: "trailing-sub"
			},
			{
				key: "truck_no",
				label: "Truck No",
				sortable: !0,
				mobile: "trailing"
			}
		], w = t({
			get: () => f.value.length > 0 && f.value.every((e) => l.modelValue.some((t) => t.id === e.id)),
			set: (e) => e ? O() : k()
		});
		function E(e) {
			let t = l.modelValue.some((t) => t.id === e.id);
			u("update:modelValue", t ? l.modelValue.filter((t) => t.id !== e.id) : [...l.modelValue, e]);
		}
		function O() {
			let e = f.value.filter((e) => !l.modelValue.some((t) => t.id === e.id));
			e.length && u("update:modelValue", [...l.modelValue, ...e]);
		}
		function k() {
			let e = new Set(f.value.map((e) => e.id));
			u("update:modelValue", l.modelValue.filter((t) => !e.has(t.id)));
		}
		async function A({ page: e, sort: t }) {
			let n = ++v;
			m.value = "";
			try {
				let r = await $.eligible(l.client, {
					customer_id: g.customer_id || void 0,
					status: g.status || void 0,
					from_date: g.from_date || void 0,
					to_date: g.to_date || void 0,
					search: g.search || void 0,
					...Te(t),
					page: e,
					per_page: 5
				});
				return n === v ? (f.value = r.data, Object.assign(h, r.meta), {
					data: r.data,
					pagination: Ee(r.meta, r.data.length, 5)
				}) : {
					data: f.value,
					pagination: Ee(h, f.value.length, 5)
				};
			} catch (e) {
				throw m.value = e?.response?.data?.message || "Eligible LRs could not be loaded.", e;
			}
		}
		function j() {
			Object.assign(g, {
				customer_id: null,
				status: "",
				from_date: "",
				to_date: "",
				search: ""
			});
		}
		function M() {
			p.value && j(), p.value = !p.value;
		}
		return xn(g, () => void d.value?.refresh(), { debounce: 500 }), (t, o) => {
			let l = T("BaseIcon"), f = T("BaseButton"), h = T("BaseCustomerSelectInput"), v = T("BaseInputGroup"), x = T("BaseSelectInput"), S = T("BaseDatePicker"), O = T("BaseInput"), k = T("BaseFilterWrapper"), N = T("BaseCheckbox"), F = T("BaseTable"), I = T("BaseCard");
			return b(), i("div", null, [
				a("div", jn, [a("p", Mn, D(e.modelValue.length) + " LR" + D(e.modelValue.length === 1 ? "" : "s") + " selected. Selections persist across filters and pages.", 1), a("div", Nn, [c(f, {
					variant: "primary-outline",
					"aria-expanded": p.value,
					onClick: M
				}, {
					right: P((e) => [c(l, {
						name: p.value ? "XMarkIcon" : "FunnelIcon",
						class: _(e.class)
					}, null, 8, ["name", "class"])]),
					default: P(() => [o[7] ||= s(" Filter ", -1)]),
					_: 1
				}, 8, ["aria-expanded"]), e.allowNewLr ? (b(), n(f, {
					key: 0,
					onClick: o[0] ||= (e) => u("create-lr")
				}, {
					left: P((e) => [c(l, {
						name: "PlusIcon",
						class: _(e.class)
					}, null, 8, ["class"])]),
					default: P(() => [o[8] ||= s(" New LR ", -1)]),
					_: 1
				})) : r("", !0)])]),
				c(k, {
					show: p.value,
					"row-on-xl": !0,
					onClear: j
				}, {
					default: P(() => [
						c(v, { label: "Customer" }, {
							default: P(() => [c(h, {
								modelValue: g.customer_id,
								"onUpdate:modelValue": o[1] ||= (e) => g.customer_id = e,
								"value-prop": "id",
								label: "name",
								placeholder: "All Customers"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(v, { label: "Status" }, {
							default: P(() => [c(x, {
								modelValue: g.status,
								"onUpdate:modelValue": o[2] ||= (e) => g.status = e,
								options: y,
								"value-prop": "id",
								"label-key": "label",
								placeholder: "Booked and Awaiting Transfer"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(v, { label: "From" }, {
							default: P(() => [c(S, {
								modelValue: g.from_date,
								"onUpdate:modelValue": o[3] ||= (e) => g.from_date = e,
								"calendar-button": !0,
								"calendar-button-icon": "calendar"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(v, { label: "To" }, {
							default: P(() => [c(S, {
								modelValue: g.to_date,
								"onUpdate:modelValue": o[4] ||= (e) => g.to_date = e,
								"calendar-button": !0,
								"calendar-button-icon": "calendar"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(v, { label: "LR / Route" }, {
							default: P(() => [c(O, {
								modelValue: g.search,
								"onUpdate:modelValue": o[5] ||= (e) => g.search = e,
								type: "search",
								placeholder: "LR number, origin, or destination"
							}, null, 8, ["modelValue"])]),
							_: 1
						})
					]),
					_: 1
				}, 8, ["show"]),
				m.value ? (b(), i("p", Pn, D(m.value), 1)) : r("", !0),
				c(I, null, {
					header: P(() => [...o[9] ||= [a("h2", { class: "font-semibold text-heading" }, "Select LRs", -1)]]),
					default: P(() => [c(F, {
						ref_key: "tableRef",
						ref: d,
						class: "mt-4",
						data: A,
						columns: C,
						"placeholder-count": 5,
						"no-results-message": "No eligible Booked or Awaiting Transfer LRs match these filters.",
						caption: "Eligible LR Receipts"
					}, {
						header: P(() => [a("div", Fn, [c(N, {
							modelValue: w.value,
							"onUpdate:modelValue": o[6] ||= (e) => w.value = e,
							"aria-label": "Select all LRs on this page",
							variant: "primary"
						}, null, 8, ["modelValue"])])]),
						"cell-checkbox": P(({ row: t }) => [c(N, {
							"model-value": e.modelValue.some((e) => e.id === t.data.id),
							"aria-label": `Select ${t.data.number}`,
							"onUpdate:modelValue": (e) => E(t.data)
						}, null, 8, [
							"model-value",
							"aria-label",
							"onUpdate:modelValue"
						])]),
						"cell-number": P(({ row: e }) => [a("p", In, D(e.data.customer || "—"), 1), a("p", Ln, D(e.data.number), 1)]),
						"cell-route": P(({ row: e }) => [s(D(e.data.from) + " → " + D(e.data.to), 1)]),
						"cell-consignee": P(({ row: e }) => [s(D(e.data.consignee || "—"), 1)]),
						"cell-truck_no": P(({ row: e }) => [s(D(e.data.truck_no || "—"), 1)]),
						_: 1
					}, 512)]),
					_: 1
				})
			]);
		};
	}
});
//#endregion
//#region resources/js/support/trip-details.ts
function zn(e) {
	return {
		lr_id: e.id,
		lr_number: e.number,
		from_name: e.from || "",
		to_name: e.to || "",
		no_of_packages: e.packages === null || e.packages === void 0 ? "" : String(e.packages),
		actual_weight: e.actual_weight || "",
		charged_weight: e.charged_weight || ""
	};
}
function Bn(e, t) {
	return e.map((e) => ({
		...zn(e),
		...t[e.id],
		lr_id: e.id,
		lr_number: e.number
	}));
}
//#endregion
//#region resources/js/components/TripDestinationDetails.vue?vue&type=script&setup=true&lang.ts
var Vn = { class: "space-y-4" }, Hn = { class: "mt-1 text-sm text-muted" }, Un = { key: 0 }, Wn = { class: "grid gap-4 md:grid-cols-3" }, Gn = /* @__PURE__ */ l({
	__name: "TripDestinationDetails",
	props: {
		lrs: {},
		details: {}
	},
	emits: ["change"],
	setup(t, { emit: o }) {
		let l = t, u = o;
		function d(e) {
			return l.details[e.id] || zn(e);
		}
		function f(e, t, n) {
			u("change", e, t, n == null ? "" : String(n));
		}
		return (o, l) => {
			let u = T("BaseInput"), p = T("BaseInputGroup"), m = T("BaseCard");
			return b(), i("div", Vn, [(b(!0), i(e, null, C(t.lrs, (e) => (b(), n(m, { key: e.id }, {
				header: P(() => [a("div", null, [l[0] ||= a("h2", { class: "font-semibold text-heading" }, "Trip Details", -1), a("p", Hn, [s(D(e.customer || "No customer"), 1), e.consignee ? (b(), i("span", Un, " · " + D(e.consignee), 1)) : r("", !0)])])]),
				default: P(() => [a("div", Wn, [
					c(p, { label: "From" }, {
						default: P(() => [c(u, {
							"model-value": d(e).from_name,
							"onUpdate:modelValue": (t) => f(e.id, "from_name", t)
						}, null, 8, ["model-value", "onUpdate:modelValue"])]),
						_: 2
					}, 1024),
					c(p, {
						label: "To",
						required: ""
					}, {
						default: P(() => [c(u, {
							"model-value": d(e).to_name,
							required: "",
							"onUpdate:modelValue": (t) => f(e.id, "to_name", t)
						}, null, 8, ["model-value", "onUpdate:modelValue"])]),
						_: 2
					}, 1024),
					c(p, { label: "LR Number" }, {
						default: P(() => [c(u, {
							"model-value": e.number,
							readonly: ""
						}, null, 8, ["model-value"])]),
						_: 2
					}, 1024),
					c(p, { label: "No. of Packages" }, {
						default: P(() => [c(u, {
							"model-value": d(e).no_of_packages,
							"onUpdate:modelValue": (t) => f(e.id, "no_of_packages", t)
						}, null, 8, ["model-value", "onUpdate:modelValue"])]),
						_: 2
					}, 1024),
					c(p, { label: "Actual Weight" }, {
						default: P(() => [c(u, {
							"model-value": d(e).actual_weight,
							"onUpdate:modelValue": (t) => f(e.id, "actual_weight", t)
						}, null, 8, ["model-value", "onUpdate:modelValue"])]),
						_: 2
					}, 1024),
					c(p, { label: "Charge Weight" }, {
						default: P(() => [c(u, {
							"model-value": d(e).charged_weight,
							"onUpdate:modelValue": (t) => f(e.id, "charged_weight", t)
						}, null, 8, ["model-value", "onUpdate:modelValue"])]),
						_: 2
					}, 1024)
				])]),
				_: 2
			}, 1024))), 128))]);
		};
	}
}), Kn = { class: "grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2" }, qn = { class: "mt-4 flex flex-wrap items-center gap-2" }, Jn = {
	key: 0,
	class: "mt-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Yn = {
	key: 1,
	class: "mt-5 rounded-lg bg-alert-info-bg p-4 text-alert-info-text"
}, Xn = { class: "mt-4 grid gap-4 md:grid-cols-2" }, Zn = { class: "flex gap-2" }, Qn = { class: "flex gap-2" }, $n = /* @__PURE__ */ l({
	__name: "TripTrackingSelector",
	props: {
		modelValue: {},
		client: { type: [Function, Object] },
		driverProfile: {}
	},
	emits: ["update:modelValue"],
	setup(e, { emit: o }) {
		let l = e, u = o, d = S(""), f = S(""), p = S(!1), m = S(""), h = S(""), g = S(!1), _ = S(null), y = t(() => _.value?.id === l.modelValue && _.value?.setup || null);
		M(() => l.driverProfile, (e) => {
			!e || g.value || (!d.value.trim() && e.name && (d.value = e.name), !f.value.trim() && e.phone && (f.value = e.phone));
		}, { immediate: !0 });
		async function x() {
			m.value = "";
			let e = d.value.trim(), t = f.value.trim();
			if (!e) {
				m.value = "Enter Driver Name.";
				return;
			}
			if (!t) {
				m.value = "Enter Mobile Number.";
				return;
			}
			p.value = !0;
			try {
				let n = await $.registerDevice(l.client, {
					label: e,
					driver_name: e,
					driver_phone: t,
					driver_profile_id: l.driverProfile?.id || null
				});
				_.value = n.data, g.value = !1, h.value = "", u("update:modelValue", n.data.id);
			} catch (e) {
				m.value = e?.response?.data?.message || "The tracking device could not be registered.";
			} finally {
				p.value = !1;
			}
		}
		function C() {
			_.value = null, d.value = "", f.value = "", g.value = !0, h.value = "", u("update:modelValue", null);
		}
		async function w(e, t) {
			if (e) {
				if (navigator.clipboard && window.isSecureContext) await navigator.clipboard.writeText(e);
				else {
					let t = document.createElement("textarea");
					t.value = e, t.style.position = "fixed", t.style.opacity = "0", document.body.appendChild(t), t.focus(), t.select(), document.execCommand("copy"), document.body.removeChild(t);
				}
				h.value = t;
			}
		}
		return v(async () => {
			if (l.modelValue) try {
				let e = (await $.devices(l.client)).data.find((e) => e.id === l.modelValue) || null;
				e && (_.value = e, e.driver_name && (d.value = e.driver_name), e.driver_phone && (f.value = e.driver_phone));
			} catch (e) {
				m.value = e?.response?.data?.message || "Tracking device details could not be loaded.";
			}
		}), (t, o) => {
			let l = T("BaseInput"), u = T("BaseInputGroup"), g = T("BaseButton"), _ = T("BaseCard");
			return b(), n(_, { class: "relative z-20" }, {
				header: P(() => [...o[4] ||= [a("h2", { class: "font-semibold text-heading" }, "Register Tracking Device", -1)]]),
				default: P(() => [
					a("div", Kn, [c(u, {
						label: "Driver Name",
						required: ""
					}, {
						default: P(() => [c(l, {
							modelValue: d.value,
							"onUpdate:modelValue": o[0] ||= (e) => d.value = e,
							placeholder: "Enter driver name"
						}, null, 8, ["modelValue"])]),
						_: 1
					}), c(u, {
						label: "Mobile Number",
						required: ""
					}, {
						default: P(() => [c(l, {
							modelValue: f.value,
							"onUpdate:modelValue": o[1] ||= (e) => f.value = e,
							type: "tel",
							placeholder: "Enter driver mobile number"
						}, null, 8, ["modelValue"])]),
						_: 1
					})]),
					a("div", qn, [c(g, {
						type: "button",
						loading: p.value,
						disabled: p.value,
						onClick: x
					}, {
						default: P(() => [s(D(e.modelValue ? "Register New Device" : "Register Device"), 1)]),
						_: 1
					}, 8, ["loading", "disabled"]), e.modelValue ? (b(), n(g, {
						key: 0,
						type: "button",
						variant: "primary-outline",
						disabled: p.value,
						onClick: C
					}, {
						default: P(() => [...o[5] ||= [s(" Remove Tracking ", -1)]]),
						_: 1
					}, 8, ["disabled"])) : r("", !0)]),
					o[8] ||= a("p", { class: "mt-3 text-sm text-muted" }, "Enter Driver Name and Mobile Number to generate a Device ID for the Traccar Client APK. You can skip this now and register later via Edit Trip.", -1),
					m.value ? (b(), i("p", Jn, D(m.value), 1)) : r("", !0),
					y.value ? (b(), i("div", Yn, [
						o[6] ||= a("h3", { class: "font-semibold" }, "Traccar Client Setup", -1),
						o[7] ||= a("p", { class: "mt-1 text-sm" }, "Enter these two values in the Traccar Client mobile APK on the driver’s phone.", -1),
						a("div", Xn, [c(u, { label: "Server URL" }, {
							default: P(() => [a("div", Zn, [c(l, {
								"model-value": y.value.server_url || "Not configured",
								readonly: "",
								class: "flex-1"
							}, null, 8, ["model-value"]), c(g, {
								type: "button",
								variant: "primary-outline",
								disabled: !y.value.server_url,
								onClick: o[2] ||= (e) => w(y.value.server_url, "server")
							}, {
								default: P(() => [s(D(h.value === "server" ? "Copied" : "Copy"), 1)]),
								_: 1
							}, 8, ["disabled"])])]),
							_: 1
						}), c(u, { label: "Device Identifier" }, {
							default: P(() => [a("div", Qn, [c(l, {
								"model-value": y.value.device_id,
								readonly: "",
								class: "flex-1"
							}, null, 8, ["model-value"]), c(g, {
								type: "button",
								variant: "primary-outline",
								onClick: o[3] ||= (e) => w(y.value.device_id, "device")
							}, {
								default: P(() => [s(D(h.value === "device" ? "Copied" : "Copy"), 1)]),
								_: 1
							})])]),
							_: 1
						})])
					])) : r("", !0)
				]),
				_: 1
			});
		};
	}
}), er = { class: "space-y-5 p-4 md:p-6" }, tr = { class: "flex flex-col justify-between gap-3 lg:flex-row lg:items-start" }, nr = { class: "mt-1 text-2xl font-semibold text-heading" }, rr = { class: "text-sm text-muted" }, ir = {
	class: "grid grid-cols-2 gap-2 md:grid-cols-4",
	"aria-label": "Trip planning steps"
}, ar = ["onClick"], or = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, sr = { class: "flex justify-between" }, cr = /* @__PURE__ */ l({
	__name: "TripPlannerPage",
	props: {
		id: {},
		client: { type: [Function, Object] },
		router: {},
		notify: { type: Function }
	},
	setup(o) {
		let l = o, u = l.router, d = l.id ? Number(l.id) : null, f = S(1), p = S(!1), m = S(""), h = S("PLANNED"), g = S(/* @__PURE__ */ new Map()), y = x({}), w = [
			"Select LRs",
			"Lorry Details",
			"Destination",
			"Track"
		], E = x({ selected_device_id: null }), O = S({
			owner_profile_id: null,
			driver_profile_id: null,
			broker_profile_id: null,
			paid_to_profile_id: null,
			lorry_hire_amount: 0,
			advance_amount: 0,
			final_amount_paid: 0
		}), A = S(null), M = S(null), N = t(() => [...g.value.values()]), I = t(() => [...new Set(N.value.map((e) => y[e.id]?.from_name.trim() || "").filter(Boolean))]);
		function L(e) {
			g.value = new Map(e.map((e) => [e.id, e]));
			let t = new Set(e.map((e) => e.id));
			Object.keys(y).forEach((e) => {
				t.has(Number(e)) || delete y[Number(e)];
			}), e.forEach((e) => {
				y[e.id] || (y[e.id] = zn(e));
			});
		}
		function R(e, t, n) {
			let r = g.value.get(e);
			r && (y[e] || (y[e] = zn(r)), y[e][t] = n);
		}
		function z() {
			return A.value ? A.value.validate() : O.value.paid_to_profile_id ? O.value.advance_amount > O.value.lorry_hire_amount ? "Advance Paid cannot be greater than Lorry Hire." : O.value.advance_amount + (O.value.final_amount_paid || 0) > O.value.lorry_hire_amount ? "Advance Paid + Due / Final Paid cannot be greater than Lorry Hire." : "" : "Select Paid To from the selected Owner, Driver, or Broker.";
		}
		function B(e) {
			if (m.value = "", e > 2) {
				let e = z();
				if (e) {
					m.value = e, f.value = 2;
					return;
				}
			}
			if (e > 3) {
				let e = V();
				if (e) {
					m.value = e, f.value = 3;
					return;
				}
			}
			f.value = e;
		}
		function V() {
			let e = N.value.find((e) => !y[e.id]?.to_name.trim());
			return e ? `Enter To Station for ${e.number}.` : "";
		}
		async function H(e) {
			let [{ data: t }, { data: n }] = await Promise.all([$.trip(l.client, e), $.lorryDetails(l.client, e)]);
			h.value = t.status, Object.assign(E, { selected_device_id: t.selected_device_id }), O.value = n;
			let r = [];
			t.stops.forEach((e) => e.legs.filter((e) => e.active).forEach((e) => {
				r.push({
					id: e.lr.id,
					number: e.lr.number,
					date: "",
					customer_id: e.lr.customer_id,
					customer: e.lr.customer,
					truck_no: null,
					consignee: e.lr.consignee,
					from: e.lr.from,
					to: e.lr.to,
					packages: e.lr.packages,
					actual_weight: e.trip_details?.actual_weight || null,
					charged_weight: e.trip_details?.charged_weight || null,
					weight: null
				});
			})), L(r), t.stops.forEach((e) => e.legs.filter((e) => e.active).forEach((e) => {
				e.trip_details && (y[e.lr.id] = { ...e.trip_details });
			}));
		}
		async function U() {
			m.value = "";
			let e = z();
			if (e) {
				m.value = e, f.value = 2;
				return;
			}
			let t = V();
			if (t) {
				m.value = t, f.value = 3;
				return;
			}
			p.value = !0;
			try {
				let e = {
					...E,
					...O.value,
					origin_name: I.value.length === 1 ? I.value[0] : null,
					origin_address: null,
					lr_ids: [...g.value.keys()],
					trip_details: Bn(N.value, y)
				}, t = await $.saveTrip(l.client, e, d || void 0);
				l.notify("success", "Trip and its linked Lorry Receipt saved successfully."), await u.push(`/admin/modules/lr-receipts/trips/${t.data.id}`);
			} catch (e) {
				m.value = e?.response?.data?.message || "Trip could not be saved.";
			} finally {
				p.value = !1;
			}
		}
		return v(async () => {
			try {
				if (d) {
					await H(d);
					let e = Number(u.currentRoute.value.query.step);
					Number.isInteger(e) && e >= 1 && e <= 4 && (f.value = e);
				} else {
					let e = Number(u.currentRoute.value.query.lr_id);
					e && L((await $.eligible(l.client, {
						lr_id: e,
						per_page: 1
					})).data);
				}
			} catch (e) {
				m.value = e?.response?.data?.message || "Trip planning data could not be loaded.";
			}
		}), (t, o) => {
			let g = T("BaseButton");
			return b(), i("div", er, [
				a("header", tr, [a("div", null, [
					a("button", {
						type: "button",
						class: "text-sm text-primary-600",
						onClick: o[0] ||= (e) => k(u).push("/admin/modules/lr-receipts/trips")
					}, "← Trips"),
					a("h1", nr, D(k(d) ? "Edit Trip" : "New Trip"), 1),
					a("p", rr, D(h.value === "DISPATCHED" ? "Update Lorry Details, station details, or tracking device for this Dispatched Trip." : "Plan the manifest and Lorry Details first. Saving creates the Planned Trip and its linked Lorry Receipt without dispatching it."), 1)
				])]),
				a("nav", ir, [(b(), i(e, null, C(w, (e, t) => a("button", {
					key: e,
					type: "button",
					class: _(["rounded-lg border px-3 py-2 text-sm", f.value === t + 1 ? "border-primary-500 bg-primary-50 text-primary-700" : "border-line-default text-muted"]),
					onClick: (e) => B(t + 1)
				}, D(t + 1) + ". " + D(e), 11, ar)), 64))]),
				m.value ? (b(), i("p", or, D(m.value), 1)) : r("", !0),
				F(c(an, {
					ref_key: "lorryDetailsRef",
					ref: A,
					modelValue: O.value,
					"onUpdate:modelValue": o[1] ||= (e) => O.value = e,
					client: l.client,
					onDriverProfileChange: o[2] ||= (e) => M.value = e
				}, null, 8, ["modelValue", "client"]), [[j, f.value === 2]]),
				f.value === 1 ? (b(), n(Rn, {
					key: 1,
					"model-value": N.value,
					client: l.client,
					"allow-new-lr": !0,
					"onUpdate:modelValue": L,
					onCreateLr: o[3] ||= (e) => k(u).push({
						path: "/admin/lr-receipts/create",
						query: { from: "trip-create" }
					})
				}, null, 8, ["model-value", "client"])) : r("", !0),
				f.value === 3 ? (b(), n(Gn, {
					key: 2,
					lrs: N.value,
					details: y,
					onChange: R
				}, null, 8, ["lrs", "details"])) : r("", !0),
				f.value === 4 ? (b(), n($n, {
					key: 3,
					modelValue: E.selected_device_id,
					"onUpdate:modelValue": o[4] ||= (e) => E.selected_device_id = e,
					client: l.client,
					"driver-profile": M.value
				}, null, 8, [
					"modelValue",
					"client",
					"driver-profile"
				])) : r("", !0),
				a("div", sr, [c(g, {
					variant: "primary-outline",
					disabled: f.value === 1,
					onClick: o[5] ||= (e) => f.value--
				}, {
					default: P(() => [...o[7] ||= [s("Previous", -1)]]),
					_: 1
				}, 8, ["disabled"]), f.value < 4 ? (b(), n(g, {
					key: 0,
					onClick: o[6] ||= (e) => B(f.value + 1)
				}, {
					default: P(() => [...o[8] ||= [s("Continue", -1)]]),
					_: 1
				})) : (b(), n(g, {
					key: 1,
					loading: p.value,
					onClick: U
				}, {
					default: P(() => [...o[9] ||= [s("Done", -1)]]),
					_: 1
				}, 8, ["loading"]))])
			]);
		};
	}
}), lr = { class: "text-sm text-muted" }, ur = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, dr = { class: "flex justify-end gap-2" }, fr = /* @__PURE__ */ l({
	__name: "DeliveryModal",
	props: {
		show: { type: Boolean },
		leg: {},
		client: { type: [Function, Object] }
	},
	emits: ["close", "saved"],
	setup(e, { emit: o }) {
		let l = e, u = o, d = S(!1), f = S(""), p = x({
			occurred_at: "",
			receiver_name: "",
			receiver_phone: "",
			notes: ""
		}), m = t(() => `${l.leg?.lr.number ?? ""} · ${l.leg?.lr.customer ?? ""}`);
		M(() => l.show, (e) => {
			e && (f.value = "", p.occurred_at = (/* @__PURE__ */ new Date()).toISOString().slice(0, 16));
		});
		async function h() {
			d.value = !0, f.value = "";
			try {
				let e = {
					...p,
					occurred_at: new Date(p.occurred_at).toISOString(),
					outcome: "DELIVERED"
				};
				l.leg && await $.deliver(l.client, l.leg.id, e), u("saved"), u("close");
			} catch (e) {
				f.value = e?.response?.data?.message || "The outcome could not be saved.";
			} finally {
				d.value = !1;
			}
		}
		return (t, o) => {
			let l = T("BaseInput"), g = T("BaseInputGroup"), _ = T("BaseTextarea"), v = T("BaseButton"), y = T("BaseModal");
			return b(), n(y, {
				show: e.show,
				closable: "",
				onClose: o[5] ||= (e) => u("close")
			}, {
				header: P(() => [...o[6] ||= [s("Record Delivery", -1)]]),
				default: P(() => [a("form", {
					class: "space-y-4 p-6",
					onSubmit: L(h, ["prevent"])
				}, [
					a("p", lr, D(m.value), 1),
					c(g, {
						label: "Actual time",
						required: ""
					}, {
						default: P(() => [c(l, {
							modelValue: p.occurred_at,
							"onUpdate:modelValue": o[0] ||= (e) => p.occurred_at = e,
							type: "datetime-local",
							required: ""
						}, null, 8, ["modelValue"])]),
						_: 1
					}),
					c(g, {
						label: "Receiver name",
						required: ""
					}, {
						default: P(() => [c(l, {
							modelValue: p.receiver_name,
							"onUpdate:modelValue": o[1] ||= (e) => p.receiver_name = e,
							required: ""
						}, null, 8, ["modelValue"])]),
						_: 1
					}),
					c(g, { label: "Receiver phone" }, {
						default: P(() => [c(l, {
							modelValue: p.receiver_phone,
							"onUpdate:modelValue": o[2] ||= (e) => p.receiver_phone = e
						}, null, 8, ["modelValue"])]),
						_: 1
					}),
					c(g, { label: "Notes" }, {
						default: P(() => [c(_, {
							modelValue: p.notes,
							"onUpdate:modelValue": o[3] ||= (e) => p.notes = e,
							rows: 3
						}, null, 8, ["modelValue"])]),
						_: 1
					}),
					f.value ? (b(), i("p", ur, D(f.value), 1)) : r("", !0),
					a("div", dr, [c(v, {
						type: "button",
						variant: "primary-outline",
						onClick: o[4] ||= (e) => u("close")
					}, {
						default: P(() => [...o[7] ||= [s("Cancel", -1)]]),
						_: 1
					}), c(v, {
						type: "submit",
						loading: d.value
					}, {
						default: P(() => [...o[8] ||= [s("Save outcome", -1)]]),
						_: 1
					}, 8, ["loading"])])
				], 32)]),
				_: 1
			}, 8, ["show"]);
		};
	}
}), pr = { class: "space-y-5 p-6" }, mr = {
	key: 0,
	class: "rounded bg-alert-info-bg p-3 text-sm text-alert-info-text"
}, hr = {
	key: 2,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, gr = { class: "flex justify-end gap-2" }, _r = /* @__PURE__ */ l({
	__name: "TripAddLrsModal",
	props: {
		show: { type: Boolean },
		trip: {},
		client: { type: [Function, Object] }
	},
	emits: ["close", "saved"],
	setup(e, { emit: t }) {
		let o = e, l = t, u = S([]), d = x({}), f = S(!1), p = S("");
		function m(e) {
			u.value = e;
			let t = new Set(e.map((e) => e.id));
			Object.keys(d).forEach((e) => {
				t.has(Number(e)) || delete d[Number(e)];
			}), e.forEach((e) => {
				d[e.id] || (d[e.id] = zn(e));
			});
		}
		function h(e, t, n) {
			let r = u.value.find((t) => t.id === e);
			r && (d[e] || (d[e] = zn(r)), d[e][t] = n);
		}
		async function g() {
			let e = u.value.find((e) => !d[e.id]?.to_name.trim());
			if (e) {
				p.value = `Enter To Station for ${e.number}.`;
				return;
			}
			f.value = !0, p.value = "";
			try {
				await $.addLrs(o.client, o.trip.id, {
					lr_ids: u.value.map((e) => e.id),
					trip_details: Bn(u.value, d)
				}), l("saved"), l("close");
			} catch (e) {
				p.value = e?.response?.data?.message || "The LRs could not be added to this Trip.";
			} finally {
				f.value = !1;
			}
		}
		return M(() => o.show, (e) => {
			e && (m([]), p.value = "");
		}), (t, o) => {
			let _ = T("BaseButton"), v = T("BaseModal");
			return b(), n(v, {
				show: e.show,
				closable: "",
				size: "lg",
				onClose: o[1] ||= (e) => l("close")
			}, {
				header: P(() => [s("Add LRs to " + D(e.trip.trip_number), 1)]),
				default: P(() => [a("div", pr, [
					o[3] ||= a("p", { class: "text-sm text-muted" }, "Select additional LRs and enter their Trip Details. Existing LRs and delivery history will not change.", -1),
					e.trip.status === "DISPATCHED" ? (b(), i("p", mr, "This Trip is already dispatched. Added LRs will immediately become In Transit and use its current tracking phone.")) : r("", !0),
					c(Rn, {
						"model-value": u.value,
						client: e.client,
						"onUpdate:modelValue": m
					}, null, 8, ["model-value", "client"]),
					u.value.length ? (b(), n(Gn, {
						key: 1,
						lrs: u.value,
						details: d,
						onChange: h
					}, null, 8, ["lrs", "details"])) : r("", !0),
					p.value ? (b(), i("p", hr, D(p.value), 1)) : r("", !0),
					a("div", gr, [c(_, {
						variant: "primary-outline",
						onClick: o[0] ||= (e) => l("close")
					}, {
						default: P(() => [...o[2] ||= [s("Cancel", -1)]]),
						_: 1
					}), c(_, {
						loading: f.value,
						disabled: !u.value.length,
						onClick: g
					}, {
						default: P(() => [s("Add " + D(u.value.length || "") + " LR" + D(u.value.length === 1 ? "" : "s") + " to Trip", 1)]),
						_: 1
					}, 8, ["loading", "disabled"])])
				])]),
				_: 1
			}, 8, ["show"]);
		};
	}
}), vr = { class: "space-y-4 p-6" }, yr = { class: "grid gap-2 md:grid-cols-2" }, br = ["onClick"], xr = { class: "min-w-0" }, Sr = { class: "truncate text-sm font-semibold text-heading" }, Cr = { class: "mt-0.5 text-xs text-muted" }, wr = { key: 0 }, Tr = { class: "divide-y divide-line-light rounded-lg border border-line-default" }, Er = { class: "flex items-center gap-3 min-w-0" }, Dr = { class: "min-w-0" }, Or = { class: "text-sm font-medium text-heading" }, kr = { class: "truncate text-xs text-muted" }, Ar = { class: "shrink-0 text-xs text-subtle" }, jr = {
	key: 1,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Mr = { class: "flex justify-end gap-2" }, Nr = /* @__PURE__ */ l({
	__name: "TripBillingModal",
	props: {
		show: { type: Boolean },
		unbilledLrs: {}
	},
	emits: ["close", "proceed"],
	setup(o, { emit: l }) {
		let u = o, d = l, f = S(null), p = S([]), m = S(""), h = t(() => {
			let e = /* @__PURE__ */ new Map(), t = (t, n, r, i) => {
				if (!t) return;
				let a = e.get(t) || {
					customerId: t,
					customerName: n || `Customer #${t}`,
					roles: /* @__PURE__ */ new Set(),
					lrIds: /* @__PURE__ */ new Set(),
					lrNumbers: []
				};
				a.roles.add(r), a.lrIds.has(i.id) || (a.lrIds.add(i.id), a.lrNumbers.push(i.number)), e.set(t, a);
			};
			for (let e of u.unbilledLrs) e.tr_gst_payable_by === "CONSIGNOR" && e.consignor_id ? t(e.consignor_id, e.consignor_name, "Consignor", e) : e.tr_gst_payable_by === "CONSIGNEE" && e.consignee_id ? t(e.consignee_id, e.consignee_name, "Consignee", e) : (t(e.consignor_id, e.consignor_name, "Consignor", e), e.consignee_id && e.consignee_id !== e.consignor_id && t(e.consignee_id, e.consignee_name, "Consignee", e));
			return [...e.values()].map((e) => ({
				customerId: e.customerId,
				customerName: e.customerName,
				roles: [...e.roles],
				lrIds: [...e.lrIds],
				lrNumbers: e.lrNumbers
			}));
		}), g = t(() => f.value ? u.unbilledLrs.filter((e) => e.consignor_id === f.value || e.consignee_id === f.value) : []);
		function v(e) {
			f.value = e, m.value = "", p.value = g.value.map((e) => e.id);
		}
		M(() => u.show, (e) => {
			if (!e) return;
			m.value = "";
			let t = h.value[0];
			t ? v(t.customerId) : (f.value = null, p.value = []);
		});
		function y() {
			if (!f.value || !p.value.length) {
				m.value = "Select a billing party and at least one LR.";
				return;
			}
			d("proceed", {
				customerId: f.value,
				lrIds: p.value
			});
		}
		return (t, l) => {
			let u = T("BaseCheckbox"), x = T("BaseButton"), S = T("BaseModal");
			return b(), n(S, {
				show: o.show,
				size: "lg",
				closable: "",
				onClose: l[2] ||= (e) => d("close")
			}, {
				header: P(() => [...l[3] ||= [s("Create Invoice Receipt", -1)]]),
				default: P(() => [a("div", vr, [
					l[8] ||= a("p", { class: "text-sm text-muted" }, " Select the billing party and remaining unbilled LRs for this Invoice Receipt. You will enter the rate manually on the next screen. ", -1),
					a("div", null, [l[4] ||= a("p", { class: "mb-2 text-xs font-semibold uppercase tracking-wide text-subtle" }, "Billing Party", -1), a("div", yr, [(b(!0), i(e, null, C(h.value, (e) => (b(), i("button", {
						key: e.customerId,
						type: "button",
						class: _(["flex items-start justify-between rounded-lg border px-3 py-2.5 text-left transition-colors", f.value === e.customerId ? "border-primary-500 bg-primary-50" : "border-line-default hover:bg-hover"]),
						onClick: (t) => v(e.customerId)
					}, [a("div", xr, [a("p", Sr, D(e.customerName), 1), a("p", Cr, D(e.roles.join(" / ")) + " · " + D(e.lrNumbers.length) + " LR" + D(e.lrNumbers.length === 1 ? "" : "s") + " (" + D(e.lrNumbers.join(", ")) + ") ", 1)])], 10, br))), 128))])]),
					g.value.length ? (b(), i("div", wr, [l[5] ||= a("p", { class: "mb-2 text-xs font-semibold uppercase tracking-wide text-subtle" }, "Unbilled LRs for Selected Party", -1), a("div", Tr, [(b(!0), i(e, null, C(g.value, (e) => (b(), i("label", {
						key: e.id,
						class: "flex cursor-pointer items-center justify-between gap-3 px-3 py-2.5 hover:bg-hover"
					}, [a("div", Er, [c(u, {
						modelValue: p.value,
						"onUpdate:modelValue": l[0] ||= (e) => p.value = e,
						value: e.id,
						"aria-label": `Select LR ${e.number}`
					}, null, 8, [
						"modelValue",
						"value",
						"aria-label"
					]), a("div", Dr, [a("p", Or, "LR #" + D(e.number), 1), a("p", kr, D(e.from || "-") + " → " + D(e.to || "-"), 1)])]), a("span", Ar, D(e.tr_gst_payable_by ? `GST: ${e.tr_gst_payable_by}` : "Consignor / Consignee"), 1)]))), 128))])])) : r("", !0),
					m.value ? (b(), i("p", jr, D(m.value), 1)) : r("", !0),
					a("div", Mr, [c(x, {
						type: "button",
						variant: "primary-outline",
						onClick: l[1] ||= (e) => d("close")
					}, {
						default: P(() => [...l[6] ||= [s("Cancel", -1)]]),
						_: 1
					}), c(x, {
						type: "button",
						variant: "primary",
						disabled: !f.value || !p.value.length,
						onClick: y
					}, {
						default: P(() => [...l[7] ||= [s(" Continue ", -1)]]),
						_: 1
					}, 8, ["disabled"])])
				])]),
				_: 1
			}, 8, ["show"]);
		};
	}
}), Pr = ["aria-label"], Fr = {
	key: 0,
	class: "flex items-center gap-2 p-3 border-b border-line-light"
}, Ir = { class: "flex items-center justify-center border rounded-lg w-9 h-9 border-line-default text-muted hover:bg-hover" }, Lr = { class: "px-3 pt-2 pb-1 text-xs font-medium text-muted" }, Rr = { class: "flex-1" }, zr = ["aria-label"], Br = {
	key: 0,
	class: "flex items-center justify-center p-4",
	role: "status"
}, Vr = { class: "sr-only" }, Hr = {
	key: 1,
	class: "px-4 py-8 text-sm text-center text-muted",
	role: "status"
}, Ur = /* @__PURE__ */ l({
	__name: "RecordListPane",
	props: {
		showControls: {
			type: Boolean,
			default: !0
		},
		search: { default: "" },
		searchPlaceholder: { default: "" },
		sortOptions: { default: () => [] },
		sortField: { default: null },
		ascending: {
			type: Boolean,
			default: !1
		},
		loading: {
			type: Boolean,
			default: !1
		},
		empty: {
			type: Boolean,
			default: !1
		},
		emptyText: { default: "" },
		label: { default: "" }
	},
	emits: [
		"update:search",
		"update:sortField",
		"toggleOrder"
	],
	setup(t, { expose: o, emit: s }) {
		let l = s, u = S(null);
		function d(e) {
			l("update:search", String(e));
		}
		return o({ listEl: u }), (o, s) => {
			let f = T("BaseIcon"), p = T("BaseInput"), m = T("BaseDropdownItem"), h = T("BaseDropdown"), g = T("BaseSpinner");
			return b(), i("aside", {
				"aria-label": t.label || o.$t("general.list"),
				class: "order-first sticky top-(--app-top-inset) hidden xl:flex flex-col w-80 shrink-0 mt-3 ms-8 mb-10 border rounded-2xl glass h-[calc(100dvh-var(--app-top-inset)-1.5rem)] overflow-hidden"
			}, [t.showControls ? (b(), i("div", Fr, [
				c(p, {
					"model-value": t.search ?? "",
					placeholder: t.searchPlaceholder || o.$t("general.search"),
					"aria-label": t.searchPlaceholder || o.$t("general.search"),
					type: "search",
					"container-class": "flex-1",
					"onUpdate:modelValue": d
				}, {
					left: P(() => [c(f, {
						name: "MagnifyingGlassIcon",
						class: "w-4 h-4 text-subtle",
						"aria-hidden": "true"
					})]),
					_: 1
				}, 8, [
					"model-value",
					"placeholder",
					"aria-label"
				]),
				t.sortOptions.length ? (b(), n(h, {
					key: 0,
					position: "bottom-start",
					"width-class": "w-56",
					label: o.$t("general.sort_by")
				}, {
					activator: P(() => [a("span", Ir, [c(f, {
						name: "FunnelIcon",
						class: "w-4 h-4"
					})])]),
					default: P(() => [a("p", Lr, D(o.$t("general.sort_by")), 1), (b(!0), i(e, null, C(t.sortOptions, (e) => (b(), n(m, {
						key: e.value,
						onClick: (t) => l("update:sortField", e.value)
					}, {
						default: P(() => [a("span", Rr, D(e.label), 1), t.sortField === e.value ? (b(), n(f, {
							key: 0,
							name: "CheckIcon",
							class: "w-4 h-4 text-primary-600"
						})) : r("", !0)]),
						_: 2
					}, 1032, ["onClick"]))), 128))]),
					_: 1
				}, 8, ["label"])) : r("", !0),
				a("button", {
					type: "button",
					class: "flex items-center justify-center border rounded-lg w-9 h-9 shrink-0 border-line-default text-muted hover:bg-hover",
					"aria-label": t.ascending ? o.$t("general.sort_ascending") : o.$t("general.sort_descending"),
					onClick: s[0] ||= (e) => l("toggleOrder")
				}, [c(f, {
					name: t.ascending ? "BarsArrowUpIcon" : "BarsArrowDownIcon",
					class: "w-4 h-4"
				}, null, 8, ["name"])], 8, zr)
			])) : r("", !0), a("div", {
				ref_key: "listEl",
				ref: u,
				class: "flex-1 min-h-0 overflow-y-auto"
			}, [
				w(o.$slots, "default"),
				t.loading ? (b(), i("div", Br, [c(g, {
					class: "w-5 h-5 text-subtle",
					"aria-hidden": "true"
				}), a("span", Vr, D(o.$t("general.loading")), 1)])) : r("", !0),
				t.empty && !t.loading ? (b(), i("p", Hr, D(t.emptyText), 1)) : r("", !0)
			], 512)], 8, Pr);
		};
	}
}), Wr = { class: "min-w-0" }, Gr = { class: "text-sm font-medium truncate text-heading" }, Kr = {
	key: 0,
	class: "mt-0.5 text-xs truncate text-muted"
}, qr = {
	key: 1,
	class: "flex flex-wrap gap-1 mt-2"
}, Jr = { class: "text-end shrink-0" }, Yr = {
	key: 0,
	class: "text-sm font-semibold text-heading"
}, Xr = {
	key: 1,
	class: "mt-0.5 text-xs text-muted"
}, Zr = /* @__PURE__ */ l({
	__name: "RecordListItem",
	props: {
		to: {},
		title: {},
		subtitle: { default: "" },
		meta: { default: "" },
		active: {
			type: Boolean,
			default: !1
		}
	},
	setup(e) {
		return (t, o) => {
			let s = T("router-link");
			return b(), n(s, {
				to: e.to,
				"aria-current": e.active ? "page" : void 0,
				class: _([e.active ? "bg-primary-50" : "hover:bg-hover", "flex items-start justify-between gap-3 px-4 py-3 transition-colors border-b border-line-light"])
			}, {
				default: P(() => [a("div", Wr, [
					a("p", Gr, D(e.title), 1),
					e.subtitle ? (b(), i("p", Kr, D(e.subtitle), 1)) : r("", !0),
					t.$slots.badges ? (b(), i("div", qr, [w(t.$slots, "badges")])) : r("", !0)
				]), a("div", Jr, [t.$slots.amount ? (b(), i("div", Yr, [w(t.$slots, "amount")])) : r("", !0), e.meta ? (b(), i("p", Xr, D(e.meta), 1)) : r("", !0)])]),
				_: 3
			}, 8, [
				"to",
				"aria-current",
				"class"
			]);
		};
	}
}), Qr = ["aria-pressed"], $r = { class: "mb-3 flex items-center justify-between gap-3" }, ei = { class: "grid grid-cols-2 gap-x-4 gap-y-3" }, ti = { key: 0 }, ni = { class: "mt-0.5 text-xs font-medium text-heading" }, ri = { key: 1 }, ii = { class: "mt-0.5 text-xs font-medium text-heading" }, ai = { key: 2 }, oi = { class: "mt-0.5 text-xs font-medium text-heading" }, si = { key: 3 }, ci = /* @__PURE__ */ l({
	__name: "TripFinanceCard",
	props: {
		finance: {},
		active: { type: Boolean }
	},
	emits: ["select"],
	setup(e, { emit: n }) {
		let o = e, s = n, l = t(() => o.finance.invoice_receipts.reduce((e, t) => e + t.total_amount, 0)), u = t(() => o.finance.customer_payments.reduce((e, t) => e + t.amount, 0)), d = t(() => o.finance.supplier ? f(o.finance.supplier.total) : "—");
		function f(e) {
			return `₹${(e / 100).toLocaleString("en-IN", {
				minimumFractionDigits: 2,
				maximumFractionDigits: 2
			})}`;
		}
		return (t, n) => {
			let o = T("BaseIcon");
			return b(), i("button", {
				type: "button",
				class: _(["w-full border-t border-line-light px-4 py-4 text-left transition-colors", e.active ? "bg-primary-50" : "hover:bg-hover"]),
				"aria-pressed": e.active,
				onClick: n[0] ||= (e) => s("select")
			}, [a("div", $r, [n[1] ||= a("span", { class: "text-sm font-semibold text-heading" }, "Finance", -1), c(o, {
				name: "ChevronRightIcon",
				class: "size-4 text-subtle"
			})]), a("dl", ei, [
				e.finance.permissions.supplier ? (b(), i("div", ti, [n[2] ||= a("dt", { class: "text-xs text-muted" }, "Supplier Payment", -1), a("dd", ni, D(d.value), 1)])) : r("", !0),
				e.finance.permissions.revenue ? (b(), i("div", ri, [n[3] ||= a("dt", { class: "text-xs text-muted" }, "Invoice Receipt", -1), a("dd", ii, D(f(l.value)), 1)])) : r("", !0),
				e.finance.permissions.revenue ? (b(), i("div", ai, [n[4] ||= a("dt", { class: "text-xs text-muted" }, "Payment Received", -1), a("dd", oi, D(f(u.value)), 1)])) : r("", !0),
				e.finance.profit_loss ? (b(), i("div", si, [n[5] ||= a("dt", { class: "text-xs text-muted" }, "Profit & Loss", -1), a("dd", { class: _(["mt-0.5 text-xs font-semibold", e.finance.profit_loss.contribution === null ? "text-muted" : e.finance.profit_loss.contribution < 0 ? "text-status-red" : "text-status-green"]) }, D(e.finance.profit_loss.contribution === null ? "—" : f(e.finance.profit_loss.contribution)), 3)])) : r("", !0)
			])], 10, Qr);
		};
	}
}), li = ["aria-pressed"], ui = { class: "mb-3 flex items-center justify-between gap-3" }, di = { class: "flex items-center gap-2" }, fi = { class: "grid grid-cols-2 gap-x-4 gap-y-3" }, pi = { class: "mt-0.5 truncate text-xs font-medium text-heading" }, mi = { class: "mt-0.5 truncate text-xs font-medium text-heading" }, hi = { class: "col-span-2" }, gi = { class: "mt-0.5 truncate text-xs font-medium text-heading" }, _i = /* @__PURE__ */ l({
	__name: "TripTrackingCard",
	props: {
		trip: {},
		tracking: {},
		active: { type: Boolean }
	},
	emits: ["select"],
	setup(e, { emit: n }) {
		let r = e, o = n, s = t(() => r.tracking?.status || (r.trip.selected_device_id ? "WAITING" : "UNTRACKED")), l = t(() => r.tracking?.driver_name || r.trip.driver_name || r.trip.selected_device?.label || "—"), u = t(() => r.tracking?.driver_phone || r.trip.driver_phone || "—"), d = t(() => r.tracking?.position?.city ? r.tracking.position.city : r.tracking?.position?.address ? r.tracking.position.address : r.tracking?.position ? `${r.tracking.position.latitude.toFixed(4)}, ${r.tracking.position.longitude.toFixed(4)}` : r.trip.selected_device_id ? "Waiting for GPS" : "Not configured");
		return (t, n) => {
			let r = T("BaseIcon");
			return b(), i("button", {
				type: "button",
				class: _(["w-full border-t border-line-light px-4 py-4 text-left transition-colors", e.active ? "bg-primary-50" : "hover:bg-hover"]),
				"aria-pressed": e.active,
				onClick: n[0] ||= (e) => o("select")
			}, [a("div", ui, [a("div", di, [n[1] ||= a("span", { class: "text-sm font-semibold text-heading" }, "Tracking", -1), c(q, {
				kind: "tracking",
				status: s.value
			}, null, 8, ["status"])]), c(r, {
				name: "ChevronRightIcon",
				class: "size-4 text-subtle"
			})]), a("dl", fi, [
				a("div", null, [n[2] ||= a("dt", { class: "text-xs text-muted" }, "Driver", -1), a("dd", pi, D(l.value), 1)]),
				a("div", null, [n[3] ||= a("dt", { class: "text-xs text-muted" }, "Phone", -1), a("dd", mi, D(u.value), 1)]),
				a("div", hi, [n[4] ||= a("dt", { class: "text-xs text-muted" }, "Location", -1), a("dd", gi, D(d.value), 1)])
			])], 10, li);
		};
	}
}), vi = /* @__PURE__ */ l({
	__name: "TripLrList",
	props: {
		trip: {},
		cards: {},
		selectedId: {},
		tracking: {},
		trackingAvailable: { type: Boolean },
		trackingSelected: { type: Boolean },
		finance: {},
		financeSelected: { type: Boolean }
	},
	emits: [
		"select",
		"selectTracking",
		"selectFinance"
	],
	setup(a, { emit: o }) {
		let s = a, l = o, u = S(""), d = S("invoice_number"), f = S(!0), p = [
			{
				value: "invoice_number",
				label: "LR Number"
			},
			{
				value: "invoice_date",
				label: "LR Date"
			},
			{
				value: "status",
				label: "Status"
			}
		], m = t(() => {
			let e = u.value.trim().toLowerCase(), t = f.value ? 1 : -1;
			return s.cards.filter((t) => !e || [
				t.number,
				t.consignor,
				t.consignee,
				t.from,
				t.to
			].some((t) => t?.toLowerCase().includes(e))).slice().sort((e, n) => d.value === "invoice_date" ? t * (e.date.localeCompare(n.date) || e.number.localeCompare(n.number)) : d.value === "status" ? t * (`${e.status}:${e.pod_status}:${e.billing_status}`.localeCompare(`${n.status}:${n.pod_status}:${n.billing_status}`) || e.number.localeCompare(n.number)) : t * e.number.localeCompare(n.number, void 0, { numeric: !0 }));
		});
		return (t, o) => (b(), n(Ur, {
			label: "Trip LRs",
			search: u.value,
			"search-placeholder": "Search LRs",
			"sort-options": p,
			"sort-field": d.value,
			ascending: f.value,
			empty: !m.value.length,
			"empty-text": a.cards.length ? "No matching LRs." : "No LRs are assigned to this Trip.",
			"onUpdate:search": o[2] ||= (e) => u.value = e,
			"onUpdate:sortField": o[3] ||= (e) => d.value = e,
			onToggleOrder: o[4] ||= (e) => f.value = !f.value
		}, {
			default: P(() => [
				(b(!0), i(e, null, C(m.value, (e) => (b(), n(Zr, {
					id: `trip-lr-${e.id}`,
					key: e.id,
					to: {},
					active: a.selectedId === e.id,
					title: e.number,
					subtitle: `${e.consignor || "No consignor"} · ${e.from} → ${e.to}`,
					meta: e.date?.slice(0, 10),
					onClick: L((t) => l("select", e.id), ["prevent"])
				}, {
					badges: P(() => [e.pod_status ? (b(), n(q, {
						key: 0,
						kind: "pod",
						status: e.pod_status,
						label: "POD"
					}, null, 8, ["status"])) : r("", !0), c(q, {
						kind: "billing",
						status: e.billing_status,
						overdue: e.billing_overdue,
						label: "Billing"
					}, null, 8, ["status", "overdue"])]),
					_: 2
				}, 1032, [
					"id",
					"active",
					"title",
					"subtitle",
					"meta",
					"onClick"
				]))), 128)),
				a.trackingAvailable && a.trip ? (b(), n(_i, {
					key: 0,
					trip: a.trip,
					tracking: a.tracking,
					active: a.trackingSelected,
					onSelect: o[0] ||= (e) => l("selectTracking")
				}, null, 8, [
					"trip",
					"tracking",
					"active"
				])) : r("", !0),
				a.finance ? (b(), n(ci, {
					key: 1,
					finance: a.finance,
					active: a.financeSelected,
					onSelect: o[1] ||= (e) => l("selectFinance")
				}, null, 8, ["finance", "active"])) : r("", !0)
			]),
			_: 1
		}, 8, [
			"search",
			"sort-field",
			"ascending",
			"empty",
			"empty-text"
		]));
	}
}), yi = {
	"data-overflow": "",
	class: "inline-flex size-11 items-center justify-center rounded-lg border border-line-default bg-surface text-body hover:bg-hover md:size-9"
}, bi = /* @__PURE__ */ l({
	__name: "TripActionsDropdown",
	props: {
		tripNumber: {},
		canAddLrs: { type: Boolean },
		canDeliver: { type: Boolean },
		lrPdfUrl: {},
		invoicePdfUrl: {},
		podDownloadUrl: {},
		finance: {}
	},
	emits: [
		"addLrs",
		"deliver",
		"download"
	],
	setup(e, { emit: i }) {
		let o = e, l = i, u = t(() => !!o.finance && Object.values(o.finance.permissions).some(Boolean));
		return (t, i) => {
			let o = T("BaseIcon"), d = T("BaseDropdownItem"), f = T("BaseDropdown");
			return b(), n(f, { label: `Actions for ${e.tripNumber}` }, {
				activator: P(() => [a("span", yi, [c(o, {
					name: "EllipsisHorizontalIcon",
					class: "size-5"
				})])]),
				default: P(() => [
					e.canAddLrs ? (b(), n(d, {
						key: 0,
						onClick: i[0] ||= (e) => l("addLrs")
					}, {
						default: P(() => [c(o, {
							name: "PlusIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), i[7] ||= s("Add LR", -1)]),
						_: 1
					})) : r("", !0),
					e.canDeliver ? (b(), n(d, {
						key: 1,
						onClick: i[1] ||= (e) => l("deliver")
					}, {
						default: P(() => [c(o, {
							name: "CheckCircleIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), i[8] ||= s("Mark As Delivered", -1)]),
						_: 1
					})) : r("", !0),
					e.lrPdfUrl ? (b(), n(d, {
						key: 2,
						onClick: i[2] ||= (e) => l("download", "lr")
					}, {
						default: P(() => [c(o, {
							name: "ArrowDownTrayIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), i[9] ||= s("Download LR Receipt", -1)]),
						_: 1
					})) : r("", !0),
					e.invoicePdfUrl && e.finance?.permissions.revenue ? (b(), n(d, {
						key: 3,
						onClick: i[3] ||= (e) => l("download", "invoice")
					}, {
						default: P(() => [c(o, {
							name: "ArrowDownTrayIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), i[10] ||= s("Download Invoice Receipt", -1)]),
						_: 1
					})) : r("", !0),
					e.finance?.permissions.supplier && e.finance.supplier?.pdf_url ? (b(), n(d, {
						key: 4,
						onClick: i[4] ||= (e) => l("download", "lorry")
					}, {
						default: P(() => [c(o, {
							name: "ArrowDownTrayIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), i[11] ||= s("Download Lorry Receipt", -1)]),
						_: 1
					})) : r("", !0),
					e.podDownloadUrl ? (b(), n(d, {
						key: 5,
						onClick: i[5] ||= (e) => l("download", "pod")
					}, {
						default: P(() => [c(o, {
							name: "ArrowDownTrayIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), i[12] ||= s("Download POD Receipt", -1)]),
						_: 1
					})) : r("", !0),
					u.value ? (b(), n(d, {
						key: 6,
						onClick: i[6] ||= (e) => l("download", "finance")
					}, {
						default: P(() => [c(o, {
							name: "ArrowDownTrayIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), i[13] ||= s("Download Finance Report", -1)]),
						_: 1
					})) : r("", !0)
				]),
				_: 1
			}, 8, ["label"]);
		};
	}
}), xi = { class: "flex flex-col gap-4 md:flex-row md:items-center md:justify-between" }, Si = { class: "mt-1 text-xs text-muted" }, Ci = { key: 0 }, wi = { class: "flex flex-wrap gap-2" }, Ti = /* @__PURE__ */ l({
	__name: "TripFinanceActions",
	props: {
		lrNumber: {},
		unbilledCount: {},
		canCreateInvoice: { type: Boolean },
		canEditLorry: { type: Boolean },
		canEditLr: { type: Boolean }
	},
	emits: [
		"createInvoice",
		"editLorry",
		"editLr"
	],
	setup(e, { emit: t }) {
		let o = t;
		return (t, l) => {
			let u = T("BaseButton"), d = T("BaseCard");
			return b(), n(d, { class: "mt-4" }, {
				default: P(() => [a("div", xi, [a("div", null, [l[3] ||= a("h2", { class: "font-semibold text-section text-heading" }, "Finance Actions", -1), a("p", Si, [s(D(e.unbilledCount > 0 ? `${e.unbilledCount} unbilled LR${e.unbilledCount === 1 ? "" : "s"} remaining on this Trip.` : "All LRs on this Trip have Invoice Receipts.") + " ", 1), e.lrNumber ? (b(), i("span", Ci, " · Selected: " + D(e.lrNumber), 1)) : r("", !0)])]), a("div", wi, [
					c(u, {
						variant: "white",
						size: "sm",
						disabled: !e.canCreateInvoice,
						onClick: l[0] ||= (e) => o("createInvoice")
					}, {
						default: P(() => [...l[4] ||= [s(" Create Invoice Receipt ", -1)]]),
						_: 1
					}, 8, ["disabled"]),
					c(u, {
						variant: "white",
						size: "sm",
						disabled: !e.canEditLorry,
						onClick: l[1] ||= (e) => o("editLorry")
					}, {
						default: P(() => [...l[5] ||= [s(" Edit Lorry Receipt ", -1)]]),
						_: 1
					}, 8, ["disabled"]),
					c(u, {
						variant: "white",
						size: "sm",
						disabled: !e.canEditLr,
						onClick: l[2] ||= (e) => o("editLr")
					}, {
						default: P(() => [...l[6] ||= [s(" Edit LR ", -1)]]),
						_: 1
					}, 8, ["disabled"])
				])])]),
				_: 1
			});
		};
	}
}), Ei = { class: "mt-4 space-y-4" }, Di = { class: "flex flex-col gap-4 md:flex-row md:items-center md:justify-between" }, Oi = { class: "flex flex-wrap items-center gap-2.5" }, ki = { class: "flex flex-wrap gap-2" }, Ai = ["href"], ji = {
	key: 0,
	class: "mt-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Mi = {
	key: 1,
	class: "mt-4 rounded bg-alert-warning-bg p-3 text-sm text-alert-warning-text"
}, Ni = { class: "mt-5 grid grid-cols-2 gap-4 text-sm md:grid-cols-3" }, Pi = { class: "mt-1 font-medium text-heading" }, Fi = { class: "mt-1 font-medium text-heading" }, Ii = { class: "mt-1 font-medium text-heading" }, Li = { class: "mt-1 font-medium text-heading" }, Ri = { class: "mt-1 font-medium text-heading" }, zi = { class: "mt-1 font-medium text-heading" }, Bi = { class: "col-span-2 md:col-span-3" }, Vi = { class: "mt-1 font-medium text-heading" }, Hi = /* @__PURE__ */ l({
	__name: "TripTrackingPanel",
	props: {
		trip: {},
		tracking: {},
		loading: { type: Boolean },
		error: {},
		canEdit: { type: Boolean }
	},
	emits: ["refresh", "editTracking"],
	setup(e, { emit: o }) {
		let l = e, u = o, d = t(() => {
			let e = l.tracking?.position;
			return e ? e.city || e.address || `${e.latitude.toFixed(5)}, ${e.longitude.toFixed(5)}` : "-";
		}), f = t(() => {
			let e = l.tracking?.position;
			return e ? e.address || `${e.latitude.toFixed(5)}, ${e.longitude.toFixed(5)}` : l.trip.selected_device_id ? "Waiting for GPS position from Traccar Client" : "No tracking device registered for this Trip.";
		}), p = t(() => {
			let e = l.tracking?.position?.fix_time;
			if (!e) return "-";
			let t = new Date(e);
			return Number.isNaN(t.getTime()) ? e : new Intl.DateTimeFormat("en-IN", {
				dateStyle: "medium",
				timeStyle: "short"
			}).format(t);
		});
		return (t, o) => {
			let l = T("BaseButton"), m = T("BaseCard");
			return b(), i("div", Ei, [c(m, null, {
				default: P(() => [
					a("div", Di, [a("div", Oi, [o[2] ||= a("h2", { class: "font-semibold text-section text-heading" }, "Tracking Details", -1), c(q, {
						kind: "tracking",
						status: e.tracking?.status || (e.trip.selected_device_id ? "WAITING" : "UNTRACKED")
					}, null, 8, ["status"])]), a("div", ki, [
						c(l, {
							variant: "white",
							size: "sm",
							loading: e.loading,
							disabled: e.loading,
							onClick: o[0] ||= (e) => u("refresh")
						}, {
							default: P(() => [...o[3] ||= [s(" Refresh ", -1)]]),
							_: 1
						}, 8, ["loading", "disabled"]),
						e.canEdit ? (b(), n(l, {
							key: 0,
							variant: "primary-outline",
							size: "sm",
							onClick: o[1] ||= (e) => u("editTracking")
						}, {
							default: P(() => [s(D(e.trip.selected_device_id ? "Edit Tracking" : "Register Tracking"), 1)]),
							_: 1
						})) : r("", !0),
						e.tracking?.position?.maps_url ? (b(), i("a", {
							key: 1,
							href: e.tracking.position.maps_url,
							target: "_blank",
							rel: "noopener noreferrer",
							class: "inline-flex items-center rounded-lg border border-line-default bg-surface px-3 py-1.5 text-xs font-medium text-heading hover:bg-hover"
						}, " Open in Maps ", 8, Ai)) : r("", !0)
					])]),
					e.error ? (b(), i("p", ji, D(e.error), 1)) : e.tracking?.traccar_unavailable ? (b(), i("p", Mi, " The live tracking service is temporarily unreachable. Showing saved Trip driver details. ")) : r("", !0),
					a("dl", Ni, [
						a("div", null, [o[4] ||= a("dt", { class: "text-subtle" }, "From", -1), a("dd", Pi, D(e.tracking?.from || "-"), 1)]),
						a("div", null, [o[5] ||= a("dt", { class: "text-subtle" }, "To", -1), a("dd", Fi, D(e.tracking?.to || "-"), 1)]),
						a("div", null, [o[6] ||= a("dt", { class: "text-subtle" }, "Driver Name", -1), a("dd", Ii, D(e.tracking?.driver_name || e.trip.driver_name || "-"), 1)]),
						a("div", null, [o[7] ||= a("dt", { class: "text-subtle" }, "Phone Number", -1), a("dd", Li, D(e.tracking?.driver_phone || e.trip.driver_phone || "-"), 1)]),
						a("div", null, [o[8] ||= a("dt", { class: "text-subtle" }, "Driver Location (City)", -1), a("dd", Ri, D(d.value), 1)]),
						a("div", null, [o[9] ||= a("dt", { class: "text-subtle" }, "Last GPS Fix", -1), a("dd", zi, D(p.value), 1)]),
						a("div", Bi, [o[10] ||= a("dt", { class: "text-subtle" }, "Full Address", -1), a("dd", Vi, D(f.value), 1)])
					])
				]),
				_: 1
			})]);
		};
	}
}), Ui = vn(() => ({
	isPhone: An("(max-width: 767.98px)"),
	isDesktop: An("(min-width: 1024px)")
}));
//#endregion
//#region ../../resources/scripts/utils/lr-return.ts
function Wi(e) {
	return {
		from_trip: String(e.id),
		from_trip_number: e.number,
		from_trip_view: e.view || "lr",
		from_trip_lr: e.lrId ? String(e.lrId) : void 0
	};
}
//#endregion
//#region resources/js/pages/TripDetailPage.vue?vue&type=script&setup=true&lang.ts
var Gi = {
	key: 0,
	class: "flex min-h-full"
}, Ki = { class: "mt-2 flex flex-wrap items-center gap-1.5" }, qi = { class: "grid grid-cols-2 gap-4 text-sm md:grid-cols-4" }, Ji = { class: "mt-1 font-medium text-heading" }, Yi = { class: "mt-1 font-medium text-heading" }, Xi = { class: "mt-1 font-medium text-heading" }, Zi = { class: "mt-1 font-medium text-heading" }, Qi = { class: "mt-1 font-medium text-heading" }, $i = { class: "mt-1 font-medium text-heading" }, ea = { class: "mt-1 font-medium text-heading" }, ta = { class: "mt-1 font-medium text-heading" }, na = { class: "mt-1 font-medium text-heading" }, ra = {
	key: 4,
	class: "mt-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, ia = {
	key: 5,
	class: "mt-4"
}, aa = { class: "text-sm text-alert-error-text" }, oa = {
	key: 6,
	class: "mt-4"
}, sa = { class: "space-y-4 p-6" }, ca = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, la = { class: "flex justify-end gap-2" }, ua = {
	key: 1,
	class: "m-6 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, da = /* @__PURE__ */ l({
	__name: "TripDetailPage",
	props: {
		id: {},
		client: { type: [Function, Object] },
		router: {},
		notify: { type: Function }
	},
	setup(e) {
		let l = e, { isPhone: u } = Ui(), d = S(null), f = S([]), p = S(""), m = S(!1), h = S(!1), g = S(), _ = S(!1), y = S(!1), x = S(!1), C = S(""), w = S(null), E = S(!1), O = S(""), A = S(0), j = S(null), M = S(!1), N = S(""), F = S(""), I = t(() => d.value?.stops.flatMap((e) => e.legs) || []), L = l.router.currentRoute.value.query, R = t(() => {
			if (L.from_dispatch !== "1" || typeof L.dispatch_return != "string") return null;
			try {
				let e = "https://transport.invalid", t = new URL(L.dispatch_return, e);
				return t.origin === e && t.pathname === "/admin/modules/lr-receipts/dispatch-board" ? `${t.pathname}${t.search}` : null;
			} catch {
				return null;
			}
		}), z = Number(L.lr), B = S(Number.isInteger(z) && z > 0 ? z : null), V = S(L.view === "finance"), H = S(L.view === "tracking"), U = t(() => f.value.find((e) => e.id === B.value) || null), W = t(() => w.value?.lr_invoice_lines.find((e) => e.lr_id === B.value) || null), G = t(() => w.value?.unbilled_lrs || []), K = t(() => G.value.length > 0 && !!w.value?.permissions.create_invoice_receipt), J = t(() => !!w.value?.supplier && !!w.value.permissions.edit_lorry_receipt), ee = t(() => !!U.value && !!w.value?.permissions.edit_lr_receipt), Y = t(() => ["PLANNED", "DISPATCHED"].includes(d.value?.status || ""));
		async function X() {
			try {
				let e = await $.trip(l.client, Number(l.id));
				d.value = e.data, await Z(), d.value.hisabkitabb_available && await te(), d.value.can_view_tracking && await ne(), p.value = "";
			} catch (e) {
				p.value = e?.response?.data?.message || "Trip could not be loaded.";
			}
		}
		async function Z() {
			d.value && (f.value = (await $.tripLrs(l.client, d.value.id)).data, f.value.some((e) => e.id === B.value) || (B.value = f.value[0]?.id || null));
		}
		async function te() {
			if (d.value) {
				E.value = !0, O.value = "";
				try {
					w.value = (await $.tripFinance(l.client, d.value.id)).data, A.value++;
				} catch (e) {
					O.value = e?.response?.data?.message || "Financial details could not be loaded.";
				} finally {
					E.value = !1;
				}
			}
		}
		async function ne() {
			if (d.value) {
				M.value = !0, N.value = "";
				try {
					j.value = (await $.tripTracking(l.client, d.value.id)).data;
				} catch (e) {
					N.value = e?.response?.data?.message || "Tracking details could not be loaded.";
				} finally {
					M.value = !1;
				}
			}
		}
		function re(e) {
			B.value = e, V.value = !1, H.value = !1;
		}
		function ie() {
			d.value?.can_view_tracking && (H.value = !0, V.value = !1, ne());
		}
		function ae() {
			w.value && (V.value = !0, H.value = !1);
		}
		function oe(e, t = {}) {
			d.value && l.router.push({
				path: e,
				query: {
					...Wi({
						id: d.value.id,
						number: d.value.trip_number,
						view: V.value ? "finance" : "lr",
						lrId: B.value
					}),
					...t
				}
			});
		}
		function se() {
			if (!K.value || G.value.length === 0) return;
			let e = G.value, t = e.some((e) => !e.tr_gst_payable_by && e.consignor_id && e.consignee_id && e.consignor_id !== e.consignee_id), n = [...new Set(e.map((e) => e.default_customer_id).filter((e) => !!e))];
			if (!t && n.length === 1) {
				oe("/admin/invoice-receipts/create", {
					prefill_lrs: e.map((e) => e.id).join(","),
					customer_id: String(n[0])
				});
				return;
			}
			_.value = !0;
		}
		function ce({ customerId: e, lrIds: t }) {
			_.value = !1, oe("/admin/invoice-receipts/create", {
				prefill_lrs: t.join(","),
				customer_id: String(e)
			});
		}
		function le() {
			J.value && w.value?.supplier && oe(`/admin/lorry-receipts/${w.value.supplier.lorry_receipt_id}/edit`);
		}
		function ue() {
			ee.value && U.value && oe(`/admin/lr-receipts/${U.value.id}/edit`);
		}
		function de() {
			d.value && Y.value && l.router.push(`/admin/modules/lr-receipts/trips/${d.value.id}/edit`);
		}
		function fe() {
			d.value && Y.value && l.router.push(`/admin/modules/lr-receipts/trips/${d.value.id}/edit?step=4`);
		}
		function pe() {
			C.value = "", y.value = !0;
		}
		function me() {
			x.value || (y.value = !1);
		}
		async function Q() {
			if (!(!d.value || d.value.status !== "DISPATCHED")) {
				x.value = !0, C.value = "";
				try {
					await $.transition(l.client, d.value.id, "complete"), y.value = !1, l.notify("success", "Trip marked as completed."), await X();
				} catch (e) {
					C.value = e?.response?.data?.message || "Trip completion failed.";
				} finally {
					x.value = !1;
				}
			}
		}
		async function he() {
			await X();
		}
		function ge(e) {
			return d.value?.stops.find((t) => t.legs.some((t) => t.id === e.current_leg_id));
		}
		function _e(e) {
			return I.value.find((t) => t.id === e.current_leg_id);
		}
		function ve(e) {
			let t = _e(e), n = ge(e);
			return d.value?.status === "DISPATCHED" && !!t?.active && n?.stop_type === "DELIVERY";
		}
		function ye(e) {
			ve(e) && (g.value = _e(e), h.value = !0);
		}
		async function be(e) {
			if (!d.value || F.value) return;
			let t = "", n = "";
			if (e === "lr" && U.value?.pdf_url ? (t = U.value.pdf_url, n = `${U.value.number}.pdf`) : e === "invoice" && W.value?.pdf_url ? (t = W.value.pdf_url, n = `${W.value.invoice_number}.pdf`) : e === "lorry" && w.value?.supplier?.pdf_url ? (t = w.value.supplier.pdf_url, n = `${w.value.supplier.lorry_receipt_number}.pdf`) : e === "pod" && U.value?.pod_download_url ? (t = U.value.pod_download_url, n = `${U.value.number}-POD`) : e === "finance" && (t = `/api/v1/lr-receipts/trips/${d.value.id}/finance-report`, n = `${d.value.trip_number}-finance-report.pdf`), t) {
				F.value = e;
				try {
					await ct(l.client, t, n);
				} catch (e) {
					l.notify("error", e?.response?.data?.message || "The document could not be downloaded.");
				} finally {
					F.value = "";
				}
			}
		}
		return v(() => void X()), (t, l) => {
			let v = T("BaseBreadcrumbItem"), S = T("BaseBreadcrumb"), F = T("BaseLrReturnBreadcrumb"), I = T("BaseButton"), L = T("BasePageHeader"), z = T("BaseCard"), X = T("BaseSpinner"), Z = T("BasePdfPreview"), oe = T("BaseActionBar"), $ = T("BasePage"), ge = T("BaseModal");
			return d.value ? (b(), i("div", Gi, [
				c($, { class: "min-w-0" }, {
					default: P(() => [
						c(L, { title: d.value.trip_number }, o({
							default: P(() => [R.value ? (b(), n(S, {
								key: 0,
								"back-to": R.value,
								"back-label": "Back to Trip Board"
							}, {
								default: P(() => [c(v, {
									title: "Trip Board",
									to: R.value
								}, null, 8, ["to"]), c(v, { title: d.value.trip_number }, null, 8, ["title"])]),
								_: 1
							}, 8, ["back-to"])) : (b(), n(F, {
								key: 1,
								title: d.value.trip_number
							}, {
								default: P(() => [c(S, null, {
									default: P(() => [c(v, {
										title: "Trips",
										to: "/admin/modules/lr-receipts/trips"
									})]),
									_: 1
								})]),
								_: 1
							}, 8, ["title"])), a("div", Ki, [c(q, {
								kind: "operation",
								status: d.value.status
							}, null, 8, ["status"])])]),
							_: 2
						}, [k(u) ? void 0 : {
							name: "actions",
							fn: P(() => [!V.value && Y.value ? (b(), n(I, {
								key: 0,
								variant: "primary",
								onClick: de
							}, {
								default: P(() => [...l[7] ||= [s("Edit Trip", -1)]]),
								_: 1
							})) : V.value && d.value.status === "DISPATCHED" ? (b(), n(I, {
								key: 1,
								variant: "primary",
								onClick: pe
							}, {
								default: P(() => [...l[8] ||= [s("Complete Trip", -1)]]),
								_: 1
							})) : r("", !0), c(bi, {
								"trip-number": d.value.trip_number,
								"can-add-lrs": ["PLANNED", "DISPATCHED"].includes(d.value.status),
								"can-deliver": !!U.value && ve(U.value),
								"lr-pdf-url": U.value?.pdf_url,
								"invoice-pdf-url": W.value?.pdf_url,
								"pod-download-url": U.value?.pod_download_url,
								finance: w.value,
								onAddLrs: l[0] ||= (e) => m.value = !0,
								onDeliver: l[1] ||= (e) => U.value && ye(U.value),
								onDownload: be
							}, null, 8, [
								"trip-number",
								"can-add-lrs",
								"can-deliver",
								"lr-pdf-url",
								"invoice-pdf-url",
								"pod-download-url",
								"finance"
							])]),
							key: "0"
						}]), 1032, ["title"]),
						H.value ? (b(), n(Hi, {
							key: 0,
							trip: d.value,
							tracking: j.value,
							loading: M.value,
							error: N.value,
							"can-edit": Y.value,
							onRefresh: ne,
							onEditTracking: fe
						}, null, 8, [
							"trip",
							"tracking",
							"loading",
							"error",
							"can-edit"
						])) : !V.value && U.value ? (b(), n(z, {
							key: 1,
							class: "mt-4"
						}, {
							default: P(() => [l[18] ||= a("h2", { class: "mb-4 font-semibold text-section text-heading" }, "Transport Details", -1), a("dl", qi, [
								a("div", null, [l[9] ||= a("dt", { class: "text-subtle" }, "LR Number", -1), a("dd", Ji, D(U.value.number), 1)]),
								a("div", null, [l[10] ||= a("dt", { class: "text-subtle" }, "Trip Number", -1), a("dd", Yi, D(d.value.trip_number), 1)]),
								a("div", null, [l[11] ||= a("dt", { class: "text-subtle" }, "Consignor", -1), a("dd", Xi, D(U.value.consignor || "-"), 1)]),
								a("div", null, [l[12] ||= a("dt", { class: "text-subtle" }, "LR Date", -1), a("dd", Zi, D(U.value.date?.slice(0, 10) || "-"), 1)]),
								a("div", null, [l[13] ||= a("dt", { class: "text-subtle" }, "Truck Number", -1), a("dd", Qi, D(d.value.vehicle_registration_number || "-"), 1)]),
								a("div", null, [l[14] ||= a("dt", { class: "text-subtle" }, "Consignee", -1), a("dd", $i, D(U.value.consignee || "-"), 1)]),
								a("div", null, [l[15] ||= a("dt", { class: "text-subtle" }, "From Station", -1), a("dd", ea, D(U.value.from), 1)]),
								a("div", null, [l[16] ||= a("dt", { class: "text-subtle" }, "To Station", -1), a("dd", ta, D(U.value.to), 1)]),
								a("div", null, [l[17] ||= a("dt", { class: "text-subtle" }, "Driver", -1), a("dd", na, D(d.value.driver_name || "-"), 1)])
							])]),
							_: 1
						})) : !V.value && !H.value ? (b(), n(z, {
							key: 2,
							class: "mt-4"
						}, {
							default: P(() => [...l[19] ||= [a("p", { class: "text-sm text-muted" }, "No LRs are currently assigned to this Trip.", -1)]]),
							_: 1
						})) : r("", !0),
						V.value ? (b(), n(Ti, {
							key: 3,
							"lr-number": U.value?.number || null,
							"unbilled-count": G.value.length,
							"can-create-invoice": K.value,
							"can-edit-lorry": J.value,
							"can-edit-lr": ee.value,
							onCreateInvoice: se,
							onEditLorry: le,
							onEditLr: ue
						}, null, 8, [
							"lr-number",
							"unbilled-count",
							"can-create-invoice",
							"can-edit-lorry",
							"can-edit-lr"
						])) : r("", !0),
						p.value ? (b(), i("p", ra, D(p.value), 1)) : r("", !0),
						V.value ? (b(), i("div", ia, [O.value ? (b(), n(z, { key: 0 }, {
							default: P(() => [a("p", aa, D(O.value), 1), c(I, {
								variant: "white",
								size: "sm",
								class: "mt-3",
								onClick: te
							}, {
								default: P(() => [...l[20] ||= [s("Retry", -1)]]),
								_: 1
							})]),
							_: 1
						})) : E.value && !w.value ? (b(), n(z, {
							key: 1,
							class: "flex justify-center py-12"
						}, {
							default: P(() => [c(X, { class: "size-7 text-subtle" })]),
							_: 1
						})) : w.value ? (b(), n(Z, {
							key: `finance-${A.value}`,
							src: `/api/v1/lr-receipts/trips/${d.value.id}/finance-report`,
							title: `Trip Finance Report - ${d.value.trip_number}.pdf`
						}, null, 8, ["src", "title"])) : (b(), n(z, { key: 3 }, {
							default: P(() => [...l[21] ||= [a("p", { class: "text-sm text-muted" }, "Financial details are not available.", -1)]]),
							_: 1
						}))])) : !H.value && U.value ? (b(), i("div", oa, [U.value.pdf_url ? (b(), n(Z, {
							key: U.value.id,
							src: U.value.pdf_url,
							title: `LR Receipt - ${U.value.number}.pdf`
						}, null, 8, ["src", "title"])) : (b(), n(z, { key: 1 }, {
							default: P(() => [...l[22] ||= [a("p", { class: "text-sm text-muted" }, "No LR Receipt PDF is available.", -1)]]),
							_: 1
						}))])) : r("", !0),
						c(oe, null, {
							default: P(() => [!V.value && Y.value ? (b(), n(I, {
								key: 0,
								variant: "primary",
								class: "flex-1",
								onClick: de
							}, {
								default: P(() => [...l[23] ||= [s("Edit Trip", -1)]]),
								_: 1
							})) : V.value && d.value.status === "DISPATCHED" ? (b(), n(I, {
								key: 1,
								variant: "primary",
								class: "flex-1",
								onClick: pe
							}, {
								default: P(() => [...l[24] ||= [s("Complete Trip", -1)]]),
								_: 1
							})) : r("", !0), c(bi, {
								"trip-number": d.value.trip_number,
								"can-add-lrs": ["PLANNED", "DISPATCHED"].includes(d.value.status),
								"can-deliver": !!U.value && ve(U.value),
								"lr-pdf-url": U.value?.pdf_url,
								"invoice-pdf-url": W.value?.pdf_url,
								"pod-download-url": U.value?.pod_download_url,
								finance: w.value,
								onAddLrs: l[2] ||= (e) => m.value = !0,
								onDeliver: l[3] ||= (e) => U.value && ye(U.value),
								onDownload: be
							}, null, 8, [
								"trip-number",
								"can-add-lrs",
								"can-deliver",
								"lr-pdf-url",
								"invoice-pdf-url",
								"pod-download-url",
								"finance"
							])]),
							_: 1
						})
					]),
					_: 1
				}),
				c(vi, {
					trip: d.value,
					cards: f.value,
					"selected-id": V.value || H.value ? null : B.value,
					tracking: j.value,
					"tracking-available": !!d.value.can_view_tracking,
					"tracking-selected": H.value,
					finance: w.value,
					"finance-selected": V.value,
					onSelect: re,
					onSelectTracking: ie,
					onSelectFinance: ae
				}, null, 8, [
					"trip",
					"cards",
					"selected-id",
					"tracking",
					"tracking-available",
					"tracking-selected",
					"finance",
					"finance-selected"
				]),
				c(_r, {
					show: m.value,
					trip: d.value,
					client: e.client,
					onClose: l[4] ||= (e) => m.value = !1,
					onSaved: he
				}, null, 8, [
					"show",
					"trip",
					"client"
				]),
				c(fr, {
					show: h.value,
					leg: g.value,
					client: e.client,
					onClose: l[5] ||= (e) => h.value = !1,
					onSaved: he
				}, null, 8, [
					"show",
					"leg",
					"client"
				]),
				c(Nr, {
					show: _.value,
					"unbilled-lrs": G.value,
					onClose: l[6] ||= (e) => _.value = !1,
					onProceed: ce
				}, null, 8, ["show", "unbilled-lrs"]),
				c(ge, {
					show: y.value,
					closable: "",
					onClose: me
				}, {
					header: P(() => [s("Complete " + D(d.value.trip_number), 1)]),
					default: P(() => [a("div", sa, [
						l[27] ||= a("p", { class: "text-sm text-muted" }, "Complete this Trip after every active LR leg has a final delivery or exception outcome. POD and financial settlement remain independent.", -1),
						C.value ? (b(), i("p", ca, D(C.value), 1)) : r("", !0),
						a("div", la, [c(I, {
							variant: "primary-outline",
							disabled: x.value,
							onClick: me
						}, {
							default: P(() => [...l[25] ||= [s("Cancel", -1)]]),
							_: 1
						}, 8, ["disabled"]), c(I, {
							variant: "primary",
							loading: x.value,
							onClick: Q
						}, {
							default: P(() => [...l[26] ||= [s("Complete Trip", -1)]]),
							_: 1
						}, 8, ["loading"])])
					])]),
					_: 1
				}, 8, ["show"])
			])) : p.value ? (b(), i("p", ua, D(p.value), 1)) : r("", !0);
		};
	}
});
function fa(e, t) {
	return l({ setup: (n, { attrs: r }) => () => p(t, {
		...r,
		client: e.client,
		notify: (t, n) => {
			e.notify(t, n);
		},
		router: e.router
	}) });
}
//#endregion
//#region resources/js/registrations/dispatch-board.ts
function pa(e) {
	let t = fa(e, Jt), n = [
		{
			id: "dispatch-board",
			path: "dispatch-board",
			ability: "lr-receipts:view-dispatch-board",
			title: "Trips"
		},
		{
			id: "trips",
			path: "trips",
			ability: "lr-receipts:view-dispatch-board",
			title: "Trips"
		},
		{
			id: "pod-center",
			path: "pod-center",
			ability: "lr-receipts:view-dispatch-board",
			title: "POD Center"
		}
	], r = [
		{
			id: "trip-create",
			path: "trips/create",
			component: cr,
			ability: "lr-receipts:manage-trips",
			title: "New Trip"
		},
		{
			id: "trip-edit",
			path: "trips/:id/edit",
			component: cr,
			ability: "lr-receipts:manage-trips",
			title: "Edit Trip"
		},
		{
			id: "trip-detail",
			path: "trips/:id",
			component: da,
			ability: "lr-receipts:view-dispatch-board",
			title: "Trip Detail"
		}
	];
	n.forEach((n) => e.registerPage({
		id: n.id,
		module: "lr-receipts",
		path: n.path,
		component: t,
		meta: {
			ability: n.ability,
			title: n.title
		}
	})), r.forEach((t) => e.registerPage({
		id: t.id,
		module: "lr-receipts",
		path: t.path,
		component: fa(e, t.component),
		meta: {
			ability: t.ability,
			title: t.title
		}
	}));
}
//#endregion
//#region resources/js/init.ts
window.InvoiceShelf.booting((e, t, n) => {
	n.addMessages({ en: z }), pa(n);
});
//#endregion
