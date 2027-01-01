const { Fragment: e, computed: t, createBlock: n, createCommentVNode: r, createElementBlock: i, createElementVNode: a, createSlots: o, createTextVNode: s, createVNode: c, defineComponent: l, effectScope: u, getCurrentInstance: d, getCurrentScope: f, h: p, hasInjectionContext: m, inject: h, isRef: g, normalizeClass: _, onBeforeUnmount: v, onMounted: y, onScopeDispose: b, openBlock: x, reactive: S, ref: C, renderList: w, renderSlot: T, resolveComponent: E, resolveDynamicComponent: D, shallowRef: O, toDisplayString: k, toValue: A, unref: j, vModelText: M, vShow: N, watch: P, watchEffect: F, withCtx: I, withDirectives: L, withKeys: R, withModifiers: z } = window.__invoiceshelf_vue;
//#region resources/js/support/messages.ts
function B(e) {
	return e;
}
//#endregion
//#region resources/js/messages.ts
var V = B({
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
}), H = {
	class: "grid grid-cols-2 gap-1.5 md:hidden",
	role: "group",
	"aria-label": "Trip Board stages"
}, U = ["aria-pressed", "onClick"], ee = { class: "truncate" }, W = /* @__PURE__ */ l({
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
		return (n, o) => (x(), i("div", H, [(x(), i(e, null, w(c, (e) => a("button", {
			key: e.key,
			type: "button",
			"aria-pressed": t.modelValue === e.key,
			class: _(["flex items-center justify-between gap-2 rounded-lg border px-3 py-2 text-left text-xs font-medium transition-colors", t.modelValue === e.key ? "border-primary-500 bg-primary-50 text-primary-700" : "border-line-default bg-surface-secondary text-heading hover:bg-hover-strong"]),
			onClick: (t) => l(e.key)
		}, [a("span", ee, k(e.label), 1), t.counts ? (x(), i("span", {
			key: 0,
			class: _(["shrink-0 rounded-full px-1.5 py-0.5 text-[11px] font-semibold", t.modelValue === e.key ? "bg-primary-100 text-primary-800" : "bg-surface text-muted"])
		}, k(t.counts[e.key] ?? 0), 3)) : r("", !0)], 10, U)), 64))]));
	}
}), G = {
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
function K(e, t, n = !1) {
	return e === "billing" && n ? "red" : e === "neutral" ? "gray" : G[e][t] ?? "gray";
}
function q(e) {
	return e.replaceAll("_", " ");
}
//#endregion
//#region resources/js/components/TransportStatusBadge.vue
var J = /* @__PURE__ */ l({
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
		let r = e, i = t(() => K(r.kind, r.status, r.overdue)), a = t(() => `${r.label ? `${r.label} ` : ""}${q(r.status)}`);
		return (e, t) => {
			let r = E("BaseStatusPill");
			return x(), n(r, { tone: i.value }, {
				default: I(() => [T(e.$slots, "default", {}, () => [s(k(a.value), 1)])]),
				_: 3
			}, 8, ["tone"]);
		};
	}
}), Y = { class: "flex items-start justify-between gap-2" }, X = { class: "min-w-0" }, te = ["title"], ne = { class: "mt-2 space-y-0.5 text-xs text-body" }, re = { key: 0 }, ie = { class: "font-medium" }, Z = { key: 0 }, ae = { key: 1 }, oe = { class: "mt-2 flex flex-wrap gap-1" }, se = {
	key: 0,
	class: "mt-2 text-xs text-status-yellow"
}, ce = /* @__PURE__ */ l({
	__name: "TransportCard",
	props: { card: {} },
	emits: ["open-trip"],
	setup(e, { emit: o }) {
		let l = e, u = o, d = t(() => l.card.current_trip || l.card.associated_trip), f = t(() => d.value ? `/admin/modules/lr-receipts/trips/${d.value.id}` : void 0);
		function p(e) {
			d.value && (e.preventDefault(), u("open-trip", l.card));
		}
		return (t, o) => {
			let l = E("BaseCard");
			return x(), n(l, {
				"container-class": "p-0",
				class: _([{ "border-alert-warning-text": e.card.billing_overdue }, d.value ? "cursor-pointer hover:border-primary-500 active:bg-hover" : ""])
			}, {
				default: I(() => [(x(), n(D(d.value ? "a" : "div"), {
					href: d.value ? f.value : void 0,
					"aria-label": d.value ? `Open Trip ${d.value.number} for LR ${e.card.number}` : void 0,
					class: _(["block px-3 py-2", d.value ? "rounded-xl focus:outline-hidden focus-visible:ring-2 focus-visible:ring-focus" : ""]),
					onClick: o[0] ||= (e) => d.value && p(e)
				}, {
					default: I(() => [
						a("div", Y, [a("div", X, [a("span", { class: _(["text-sm font-semibold", d.value ? "text-primary-600" : "text-heading"]) }, k(e.card.number), 3), a("p", {
							class: "mt-0.5 truncate text-xs font-medium text-heading",
							title: `${e.card.from || "—"} → ${e.card.to || "—"}`
						}, k(e.card.from || "—") + " → " + k(e.card.to || "—"), 9, te)]), c(J, {
							kind: "operation",
							status: e.card.board_status
						}, null, 8, ["status"])]),
						a("div", ne, [d.value ? (x(), i("p", re, [
							o[1] ||= s("Trip: ", -1),
							a("span", ie, k(d.value.number), 1),
							e.card.current_trip ? (x(), i("span", Z, " · " + k(e.card.vehicle || "No vehicle"), 1)) : r("", !0)
						])) : (x(), i("p", ae, "Unassigned"))]),
						a("div", oe, [
							e.card.pod_status ? (x(), n(J, {
								key: 0,
								kind: "pod",
								status: e.card.pod_status,
								label: "POD"
							}, null, 8, ["status"])) : r("", !0),
							c(J, {
								kind: "billing",
								status: e.card.billing_status,
								overdue: e.card.billing_overdue,
								label: "Billing"
							}, null, 8, ["status", "overdue"]),
							e.card.lorry_receipt_status ? (x(), n(J, {
								key: 1,
								kind: "transporter",
								status: e.card.lorry_receipt_status,
								label: "Transporter"
							}, null, 8, ["status"])) : r("", !0),
							e.card.tracking_status ? (x(), n(J, {
								key: 2,
								kind: "tracking",
								status: e.card.tracking_status,
								label: "Tracking"
							}, null, 8, ["status"])) : r("", !0)
						]),
						e.card.follow_up && !e.card.follow_up.resolved_at ? (x(), i("p", se, "Follow-up " + k(e.card.follow_up.due_date || "required"), 1)) : r("", !0)
					]),
					_: 1
				}, 8, [
					"href",
					"aria-label",
					"class"
				]))]),
				_: 1
			}, 8, ["class"]);
		};
	}
}), le = { class: "space-y-3" }, ue = { class: "grid gap-2 md:grid-cols-2 xl:grid-cols-4" }, de = { class: "mb-1.5 flex items-center justify-between px-1" }, fe = { class: "font-semibold text-heading" }, pe = { class: "rounded-full bg-surface px-2 py-0.5 text-xs text-muted" }, me = { class: "space-y-1" }, he = {
	key: 0,
	class: "p-4 text-center text-sm text-subtle"
}, ge = /* @__PURE__ */ l({
	__name: "DispatchBoard",
	props: {
		cards: {},
		initialStage: {}
	},
	emits: ["open-trip", "stage-change"],
	setup(o, { emit: s }) {
		let l = o, u = s, d = C(l.initialStage || "BOOKED");
		P(d, (e) => u("stage-change", e));
		let f = t(() => [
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
		return (t, o) => (x(), i("div", le, [c(W, {
			modelValue: d.value,
			"onUpdate:modelValue": o[0] ||= (e) => d.value = e,
			counts: p.value
		}, null, 8, ["modelValue", "counts"]), a("section", ue, [(x(!0), i(e, null, w(f.value, (t) => (x(), i("div", {
			key: t.key,
			class: _(["min-w-0 rounded-lg bg-surface-secondary p-1.5", d.value === t.key ? "block" : "hidden md:block"])
		}, [a("div", de, [a("h2", fe, k(t.label), 1), a("span", pe, k(t.cards.length), 1)]), a("div", me, [(x(!0), i(e, null, w(t.cards, (e) => (x(), n(ce, {
			key: e.id,
			card: e,
			onOpenTrip: o[1] ||= (e) => u("open-trip", e)
		}, null, 8, ["card"]))), 128)), t.cards.length ? r("", !0) : (x(), i("p", he, "No LRs in this group."))])], 2))), 128))])]));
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
};
//#endregion
//#region resources/js/support/period.ts
function _e(e) {
	let t = e.getDay(), n = t === 0 ? -6 : 1 - t;
	return new Date(e.getFullYear(), e.getMonth(), e.getDate() + n);
}
var ve = [
	{
		key: "this_week",
		label: "This Week",
		range: () => {
			let e = _e(/* @__PURE__ */ new Date()), t = new Date(e.getFullYear(), e.getMonth(), e.getDate() + 6);
			return {
				from: Ee(e),
				to: Ee(t)
			};
		}
	},
	{
		key: "last_15_days",
		label: "Last 15 Days",
		range: () => {
			let e = /* @__PURE__ */ new Date();
			return {
				from: Ee(new Date(e.getFullYear(), e.getMonth(), e.getDate() - 14)),
				to: Ee(e)
			};
		}
	},
	{
		key: "this_month",
		label: "This Month",
		range: () => {
			let e = /* @__PURE__ */ new Date();
			return {
				from: Ee(new Date(e.getFullYear(), e.getMonth(), 1)),
				to: Ee(e)
			};
		}
	},
	{
		key: "this_year",
		label: "This Year"
	}
], ye = "invoiceshelf.lr_receipts.period";
function be(e = "this_month") {
	let t = ve.find((t) => t.key === e) || ve.find((e) => e.key === "this_month") || ve[0], n = t.range?.();
	return {
		preset: t.key,
		from: n?.from ?? null,
		to: n?.to ?? null
	};
}
function xe() {
	try {
		let e = window.localStorage.getItem(ye);
		if (!e) return null;
		let t = JSON.parse(e);
		if (!t || typeof t.preset != "string" || t.preset !== "custom" && !ve.some((e) => e.key === t.preset)) return null;
		let n = typeof t.from == "string" && t.from ? t.from : null, r = typeof t.to == "string" && t.to ? t.to : null;
		return n && r ? {
			preset: t.preset,
			from: n,
			to: r
		} : be(t.preset);
	} catch {
		return null;
	}
}
function Se(e) {
	try {
		window.localStorage.setItem(ye, JSON.stringify({
			preset: e.preset,
			from: e.from || null,
			to: e.to || null
		}));
	} catch {}
}
function Ce(e) {
	return e.from && e.to ? {
		from_date: e.from,
		to_date: e.to
	} : e.preset === "previous_year" ? { previous_year: 1 } : {};
}
function we(e) {
	return {
		period: e.preset,
		from_date: e.from || void 0,
		to_date: e.to || void 0
	};
}
function Te(e, t) {
	let n = new Intl.DateTimeFormat(void 0, {
		day: "numeric",
		month: "short",
		year: "numeric"
	});
	return `${n.format(/* @__PURE__ */ new Date(`${e}T00:00:00`))} – ${n.format(/* @__PURE__ */ new Date(`${t}T00:00:00`))}`;
}
function Ee(e) {
	let t = String(e.getMonth() + 1).padStart(2, "0"), n = String(e.getDate()).padStart(2, "0");
	return `${e.getFullYear()}-${t}-${n}`;
}
//#endregion
//#region resources/js/support/table.ts
function De(e, t = "-") {
	if (!e) return t;
	let n = /^\d{4}-\d{2}-\d{2}$/.test(e) ? `${e}T00:00:00` : e, r = new Date(n);
	return Number.isNaN(r.getTime()) ? e : new Intl.DateTimeFormat("en-GB", {
		day: "2-digit",
		month: "short",
		year: "numeric"
	}).format(r);
}
function Oe(e) {
	return e.fieldName ? {
		orderByField: e.fieldName,
		orderBy: e.order || "desc"
	} : {};
}
function ke(e, t, n) {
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
var Ae = { class: "space-y-4" }, je = { class: "grid flex-1 gap-4 md:grid-cols-2 xl:grid-cols-4" }, Me = { class: "flex shrink-0 flex-wrap gap-2" }, Ne = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Pe = { class: "flex items-center justify-between text-sm text-muted" }, Fe = { class: "flex gap-2" }, Ie = {
	key: 2,
	class: "space-y-3"
}, Le = { class: "absolute items-center start-6 top-3.5 z-10 select-none" }, Re = { class: "font-medium text-heading" }, ze = { class: "font-medium text-heading md:block" }, Be = { class: "text-xs text-muted md:mt-0.5 md:block" }, Ve = { class: "text-body" }, He = ["aria-label", "onClick"], Ue = { key: 1 }, We = { class: "text-xs text-muted md:mt-0.5 md:block" }, Ge = { class: "flex flex-wrap justify-end gap-1.5 md:justify-start" }, Ke = /* @__PURE__ */ l({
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
		let u = o, d = l, f = u.router, p = f.currentRoute.value.query, m = t(() => u.view), h = t(() => u.showFilters), g = C([]), _ = C(!1), v = C(""), b = C(!1), w = Number(p.page), T = Number.isInteger(w) && w > 0 ? w : 1, D = p.order === "asc" || p.order === "desc" ? p.order : "", O = {
			fieldName: [
				"invoice_date",
				"invoice_number",
				"dispatch_status"
			].includes(String(p.orderByField)) ? String(p.orderByField) : "",
			order: D
		}, A = S({ ...O }), M = C(null), N = C([]), F = C([]), L = S({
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
		}), B = S(z());
		for (let e of Object.keys(B)) typeof p[e] == "string" && (B[e] = p[e]);
		let V = [
			"BOOKED",
			"IN_TRANSIT",
			"DELIVERED",
			"SETTLED"
		].map((e) => ({
			id: e,
			label: e.replaceAll("_", " ")
		})), H = C([
			"BOOKED",
			"IN_TRANSIT",
			"DELIVERED",
			"SETTLED"
		].includes(String(p.stage)) ? p.stage : "BOOKED"), U = t(() => [
			"BOOKED",
			"IN_TRANSIT",
			"DELIVERED",
			"SETTLED"
		].includes(B.dispatch_status) ? B.dispatch_status : ""), ee = [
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
			get: () => N.value.length > 0 && N.value.every((e) => F.value.includes(e.id)),
			set: (e) => {
				F.value = e ? N.value.map((e) => e.id) : [];
			}
		}), q = 0;
		function Y(e) {
			d("period-resolved", e.meta.period), Object.assign(L, {
				current_page: e.meta.current_page,
				last_page: e.meta.last_page,
				total: e.meta.total
			});
		}
		async function X(e = 1) {
			let t = ++q;
			_.value = !0, v.value = "";
			try {
				let n = await $.board(u.client, {
					...B,
					...Ce(u.period),
					page: e,
					per_page: 100
				});
				if (t !== q) return;
				g.value = n.data, Y(n);
			} catch (e) {
				t === q && (v.value = e?.response?.data?.message || "The Trip Board could not be loaded.");
			} finally {
				t === q && (_.value = !1);
			}
		}
		async function te({ page: e, sort: t }) {
			Object.assign(A, t);
			let n = ++q;
			v.value = "";
			try {
				let r = await $.board(u.client, {
					...B,
					...Ce(u.period),
					...Oe(t),
					page: e,
					per_page: 7
				});
				return n === q ? (N.value = r.data, F.value = [], Y(r), {
					data: r.data,
					pagination: ke(r.meta, r.data.length, 7)
				}) : {
					data: N.value,
					pagination: ke(L, N.value.length, 7)
				};
			} catch (e) {
				throw n === q && (v.value = e?.response?.data?.message || "The Trip Board could not be loaded."), e;
			}
		}
		function ne(e = 1) {
			m.value === "list" ? M.value?.refresh(e > 1) : X(e);
		}
		function re(e) {
			B.dispatch_status = e, ne();
		}
		function ie() {
			Object.assign(B, z()), ne();
		}
		function Z(e, t) {
			let n = {
				...we(u.period),
				view: m.value,
				stage: m.value === "board" ? H.value : void 0,
				page: String(L.current_page || T),
				orderByField: A.fieldName || void 0,
				order: A.order || void 0
			};
			for (let [e, t] of Object.entries(B)) t && (n[e] = t);
			let r = f.resolve({
				path: f.currentRoute.value.path,
				query: n
			}).fullPath;
			return {
				path: `/admin/modules/lr-receipts/trips/${e}`,
				query: {
					from_dispatch: "1",
					dispatch_return: r,
					lr: t ? String(t) : void 0
				}
			};
		}
		function ae(e) {
			let t = e.current_trip || e.associated_trip;
			return t ? Z(t.id, e.id) : null;
		}
		function oe(e, t) {
			f.push(Z(e, t));
		}
		function se(e) {
			let t = e.current_trip || e.associated_trip;
			t && oe(t.id, e.id);
		}
		return P(() => u.showFilters, (e, t) => {
			t && !e && ie();
		}), P(() => u.period, () => ne(), { deep: !0 }), P(m, (e) => {
			e === "board" && X(1);
		}), y(() => {
			m.value === "board" && X(T);
		}), (t, o) => {
			let l = E("BaseInput"), u = E("BaseInputGroup"), d = E("BaseSelectInput"), f = E("BaseButton"), p = E("BaseFilterWrapper"), y = E("BaseCard"), S = E("BaseCheckbox"), C = E("BaseTable");
			return x(), i("div", Ae, [
				c(p, {
					show: h.value,
					"row-on-xl": !0,
					onClear: ie
				}, {
					default: I(() => [a("div", je, [
						c(u, { label: "LR, party, or route" }, {
							default: I(() => [c(l, {
								modelValue: B.search,
								"onUpdate:modelValue": o[0] ||= (e) => B.search = e,
								type: "search",
								onKeyup: o[1] ||= R((e) => ne(), ["enter"])
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(u, { label: "Operational state" }, {
							default: I(() => [c(d, {
								modelValue: B.dispatch_status,
								"onUpdate:modelValue": o[2] ||= (e) => B.dispatch_status = e,
								options: j(V),
								"value-prop": "id",
								"label-key": "label",
								placeholder: "All states"
							}, null, 8, ["modelValue", "options"])]),
							_: 1
						}),
						c(u, { label: "Vehicle" }, {
							default: I(() => [c(l, {
								modelValue: B.vehicle,
								"onUpdate:modelValue": o[3] ||= (e) => B.vehicle = e
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(u, { label: "Route / destination" }, {
							default: I(() => [c(l, {
								modelValue: B.route,
								"onUpdate:modelValue": o[4] ||= (e) => B.route = e
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						b.value ? (x(), i(e, { key: 0 }, [c(u, { label: "Trip ID" }, {
							default: I(() => [c(l, {
								modelValue: B.trip_id,
								"onUpdate:modelValue": o[5] ||= (e) => B.trip_id = e,
								type: "number"
							}, null, 8, ["modelValue"])]),
							_: 1
						}), c(u, { label: "POD" }, {
							default: I(() => [c(d, {
								modelValue: B.pod_status,
								"onUpdate:modelValue": o[6] ||= (e) => B.pod_status = e,
								options: j(ee),
								"value-prop": "id",
								"label-key": "label",
								placeholder: "Any POD state"
							}, null, 8, ["modelValue", "options"])]),
							_: 1
						})], 64)) : r("", !0)
					]), a("div", Me, [c(f, { onClick: o[7] ||= (e) => ne() }, {
						default: I(() => [...o[15] ||= [s("Apply filters", -1)]]),
						_: 1
					}), c(f, {
						variant: "primary-outline",
						onClick: o[8] ||= (e) => b.value = !b.value
					}, {
						default: I(() => [s(k(b.value ? "Fewer filters" : "Advanced filters"), 1)]),
						_: 1
					})])]),
					_: 1
				}, 8, ["show"]),
				v.value ? (x(), i("p", Ne, k(v.value), 1)) : r("", !0),
				m.value === "board" ? (x(), i(e, { key: 1 }, [_.value ? (x(), n(y, { key: 0 }, {
					default: I(() => [...o[16] ||= [a("p", { class: "text-sm text-muted" }, "Loading outstanding work…", -1)]]),
					_: 1
				})) : (x(), n(ge, {
					key: 1,
					cards: g.value,
					"initial-stage": H.value,
					onStageChange: o[9] ||= (e) => H.value = e,
					onOpenTrip: se
				}, null, 8, ["cards", "initial-stage"])), a("div", Pe, [a("span", null, k(L.total) + " LRs", 1), a("div", Fe, [c(f, {
					variant: "primary-outline",
					disabled: L.current_page <= 1,
					onClick: o[10] ||= (e) => X(L.current_page - 1)
				}, {
					default: I(() => [...o[17] ||= [s("Previous", -1)]]),
					_: 1
				}, 8, ["disabled"]), c(f, {
					variant: "primary-outline",
					disabled: L.current_page >= L.last_page,
					onClick: o[11] ||= (e) => X(L.current_page + 1)
				}, {
					default: I(() => [...o[18] ||= [s("Next", -1)]]),
					_: 1
				}, 8, ["disabled"])])])], 64)) : (x(), i("div", Ie, [c(W, {
					"model-value": U.value,
					"allow-clear": !0,
					"onUpdate:modelValue": re
				}, null, 8, ["model-value"]), c(C, {
					ref_key: "listTableRef",
					ref: M,
					data: te,
					columns: G,
					"row-to": ae,
					"selected-count": F.value.length,
					"placeholder-count": 7,
					"sort-by": O.fieldName,
					"sort-order": O.order,
					"initial-page": j(T),
					"no-results-message": "No LRs match these filters.",
					caption: "Trip Board LRs"
				}, {
					"bulk-actions": I(() => [c(f, {
						size: "xs",
						variant: "white",
						onClick: o[12] ||= (e) => F.value = []
					}, {
						default: I(() => [...o[19] ||= [s("Clear selection", -1)]]),
						_: 1
					})]),
					header: I(() => [a("div", Le, [c(S, {
						modelValue: K.value,
						"onUpdate:modelValue": o[13] ||= (e) => K.value = e,
						"aria-label": "Select all LRs on this page",
						variant: "primary"
					}, null, 8, ["modelValue"])])]),
					"cell-checkbox": I(({ row: e }) => [c(S, {
						id: e.data.id,
						modelValue: F.value,
						"onUpdate:modelValue": o[14] ||= (e) => F.value = e,
						"aria-label": `Select ${e.data.number}`,
						value: e.data.id
					}, null, 8, [
						"id",
						"modelValue",
						"aria-label",
						"value"
					])]),
					"cell-invoice_date": I(({ row: e }) => [s(k(j(De)(e.data.date)), 1)]),
					"cell-invoice_number": I(({ row: e }) => [a("span", Re, k(e.data.number), 1)]),
					"cell-parties": I(({ row: e }) => [a("span", ze, k(e.data.consignor || "-"), 1), a("span", Be, [o[20] ||= a("span", { class: "md:hidden" }, " → ", -1), s(k(e.data.consignee || "-"), 1)])]),
					"cell-route": I(({ row: e }) => [a("span", Ve, k(e.data.from || "—") + " → " + k(e.data.to || "—"), 1)]),
					"cell-current_trip": I(({ row: e }) => [e.data.current_trip ? (x(), i("button", {
						key: 0,
						type: "button",
						class: "font-medium text-primary-600 hover:text-primary-700",
						"aria-label": `Open Trip ${e.data.current_trip.number}`,
						onClick: (t) => oe(e.data.current_trip.id, e.data.id)
					}, k(e.data.current_trip.number), 9, He)) : (x(), i("span", Ue, "Unassigned")), a("span", We, [o[21] ||= a("span", { class: "md:hidden" }, " · ", -1), s(k(e.data.vehicle || "No vehicle"), 1)])]),
					"cell-status_summary": I(({ row: e }) => [a("div", Ge, [
						c(J, {
							kind: "operation",
							status: e.data.board_status
						}, null, 8, ["status"]),
						c(J, {
							kind: "billing",
							status: e.data.billing_status,
							overdue: e.data.billing_overdue,
							label: "Billing"
						}, null, 8, ["status", "overdue"]),
						e.data.lorry_receipt_status ? (x(), n(J, {
							key: 0,
							kind: "transporter",
							status: e.data.lorry_receipt_status,
							label: "Lorry"
						}, null, 8, ["status"])) : r("", !0),
						e.data.pod_status ? (x(), n(J, {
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
}), qe = { class: "space-y-5" }, Je = {
	class: "flex gap-1 overflow-x-auto border-b border-line-default",
	"aria-label": "Trip status"
}, Ye = ["aria-current", "onClick"], Xe = { class: "absolute items-center start-6 top-3.5 z-10 select-none" }, Ze = { class: "relative block" }, Qe = ["href", "onClick"], $e = { class: "font-medium text-heading" }, et = { class: "text-body" }, tt = { class: "font-medium text-heading" }, nt = { class: "text-muted" }, rt = {
	key: 1,
	class: "hidden md:inline text-muted"
}, it = { class: "inline-flex size-9 items-center justify-center rounded-lg text-muted hover:bg-hover-strong hover:text-heading" }, at = {
	key: 0,
	class: "space-y-4 p-6"
}, ot = { class: "grid grid-cols-2 gap-3 text-sm" }, st = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, ct = { class: "flex justify-end gap-2" }, lt = /* @__PURE__ */ l({
	__name: "TripsIndexPage",
	props: {
		client: { type: [Function, Object] },
		router: {},
		period: {}
	},
	emits: ["period-resolved"],
	setup(o, { emit: l }) {
		let u = o, d = l, f = u.router, p = C(null), m = C([]), h = C(null), g = C(!1), v = C(""), y = C([]), b = S({ status: "" }), T = [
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
		], D = [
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
				key: "route",
				label: "Route",
				sortable: !1,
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
				key: "tracking_status",
				label: "Tracking",
				sortable: !1,
				mobile: "trailing-sub"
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
		], O = t({
			get: () => m.value.length > 0 && m.value.every((e) => y.value.includes(e.id)),
			set: (e) => {
				y.value = e ? m.value.map((e) => e.id) : [];
			}
		});
		async function A({ page: e, sort: t }) {
			let n = await $.trips(u.client, {
				...b,
				...Ce(u.period),
				...Oe(t),
				page: e,
				per_page: 8
			});
			return m.value = n.data, d("period-resolved", n.meta.period || null), y.value = [], {
				data: n.data,
				pagination: ke(n.meta, n.data.length, 8)
			};
		}
		function j(e) {
			b.status !== e && (b.status = e, M());
		}
		function M() {
			p.value?.refresh();
		}
		P(() => u.period, M, { deep: !0 });
		function N(e) {
			return `/admin/modules/lr-receipts/trips/${e.id}`;
		}
		function F(e) {
			f.push(N(e));
		}
		function L(e) {
			f.push(`${N(e)}/edit`);
		}
		function R(e) {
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
					await $.transition(u.client, h.value.id, "dispatch"), h.value = null, M();
				} catch (e) {
					v.value = e?.response?.data?.message || "Dispatch failed.";
				} finally {
					g.value = !1;
				}
			}
		}
		function U(e) {
			return e?.from && e?.to ? `${e.from} → ${e.to}` : e?.from || e?.to || "—";
		}
		function ee(e) {
			if (!e) return "Unscheduled";
			let t = new Date(e);
			return Number.isNaN(t.getTime()) ? e : new Intl.DateTimeFormat("en-GB", {
				day: "2-digit",
				month: "short",
				year: "numeric"
			}).format(t);
		}
		return (t, o) => {
			let l = E("BaseButton"), u = E("BaseCheckbox"), d = E("BaseIcon"), f = E("BaseDropdownItem"), m = E("BaseDropdown"), S = E("BaseTable"), C = E("BaseModal");
			return x(), i("div", qe, [
				a("nav", Je, [(x(), i(e, null, w(T, (e) => a("button", {
					key: e.id || "ALL",
					type: "button",
					class: _(["border-b-2 px-4 py-2 text-sm font-medium whitespace-nowrap", b.status === e.id ? "border-primary-500 text-primary-600" : "border-transparent text-muted"]),
					"aria-current": b.status === e.id ? "page" : void 0,
					onClick: (t) => j(e.id)
				}, k(e.label), 11, Ye)), 64))]),
				c(S, {
					ref_key: "tableRef",
					ref: p,
					data: A,
					columns: D,
					"row-to": N,
					"selected-count": y.value.length,
					"placeholder-count": 8,
					"no-results-message": "No Trips match these filters.",
					caption: "Trips"
				}, {
					"bulk-actions": I(() => [c(l, {
						size: "xs",
						variant: "white",
						onClick: o[0] ||= (e) => y.value = []
					}, {
						default: I(() => [...o[5] ||= [s("Clear selection", -1)]]),
						_: 1
					})]),
					header: I(() => [a("div", Xe, [c(u, {
						modelValue: O.value,
						"onUpdate:modelValue": o[1] ||= (e) => O.value = e,
						"aria-label": "Select all Trips on this page",
						variant: "primary"
					}, null, 8, ["modelValue"])])]),
					"cell-checkbox": I(({ row: e }) => [a("div", Ze, [c(u, {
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
					"cell-planned_dispatch_at": I(({ row: e }) => [s(k(ee(e.data.planned_dispatch_at)), 1)]),
					"cell-trip_number": I(({ row: e }) => [a("a", {
						href: N(e.data),
						class: "font-medium text-primary-600 hover:text-primary-700",
						onClick: z((t) => F(e.data), ["prevent"])
					}, k(e.data.trip_number), 9, Qe)]),
					"cell-vehicle_registration_number": I(({ row: e }) => [a("span", $e, k(e.data.vehicle_registration_number), 1)]),
					"cell-route": I(({ row: e }) => [a("span", et, k(U(e.data.route)), 1)]),
					"cell-manifest": I(({ row: e }) => [a("span", tt, k(e.data.legs_count ?? 0), 1), a("span", nt, " LRs · " + k(e.data.stops_count ?? 0) + " stops", 1)]),
					"cell-status": I(({ row: e }) => [c(J, {
						kind: "operation",
						status: e.data.status
					}, null, 8, ["status"])]),
					"cell-tracking_status": I(({ row: e }) => [e.data.tracking_status ? (x(), n(J, {
						key: 0,
						kind: "tracking",
						status: e.data.tracking_status
					}, null, 8, ["status"])) : (x(), i("span", rt, "—"))]),
					"cell-transporter_document_status": I(({ row: e }) => [c(J, {
						kind: "transporter",
						status: e.data.transporter_document_status
					}, null, 8, ["status"])]),
					"cell-actions": I(({ row: e }) => [c(m, { label: `Actions for ${e.data.trip_number}` }, {
						activator: I(() => [a("span", it, [c(d, {
							name: "EllipsisHorizontalIcon",
							class: "size-5"
						})])]),
						default: I(() => [
							c(f, { onClick: (t) => F(e.data) }, {
								default: I(() => [c(d, {
									name: "EyeIcon",
									class: "size-5 me-3 text-body"
								}), o[6] ||= s("View Trip ", -1)]),
								_: 1
							}, 8, ["onClick"]),
							e.data.status === "PLANNED" ? (x(), n(f, {
								key: 0,
								onClick: (t) => V(e.data)
							}, {
								default: I(() => [c(d, {
									name: "TruckIcon",
									class: "size-5 me-3 text-body"
								}), o[7] ||= s("Dispatch Trip ", -1)]),
								_: 1
							}, 8, ["onClick"])) : r("", !0),
							["PLANNED", "DISPATCHED"].includes(e.data.status) ? (x(), n(f, {
								key: 1,
								onClick: (t) => L(e.data)
							}, {
								default: I(() => [c(d, {
									name: "PencilIcon",
									class: "size-5 me-3 text-body"
								}), o[8] ||= s("Edit Trip ", -1)]),
								_: 1
							}, 8, ["onClick"])) : r("", !0),
							e.data.lorry_receipt_id ? (x(), n(f, {
								key: 3,
								onClick: (t) => B(e.data)
							}, {
								default: I(() => [c(d, {
									name: "DocumentTextIcon",
									class: "size-5 me-3 text-body"
								}), o[10] ||= s("View Lorry Receipt ", -1)]),
								_: 1
							}, 8, ["onClick"])) : (x(), n(f, {
								key: 2,
								onClick: (t) => R(e.data)
							}, {
								default: I(() => [c(d, {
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
				c(C, {
					show: !!h.value,
					closable: "",
					onClose: o[4] ||= (e) => h.value = null
				}, {
					header: I(() => [s("Dispatch " + k(h.value?.trip_number), 1)]),
					default: I(() => [h.value ? (x(), i("div", at, [
						o[17] ||= a("p", { class: "text-sm text-muted" }, "Confirm vehicle, driver, manifest, stops, and phone. A pending Lorry Receipt does not block dispatch.", -1),
						a("dl", ot, [
							a("div", null, [o[11] ||= a("dt", { class: "text-xs text-subtle" }, "Vehicle / driver", -1), a("dd", null, k(h.value.vehicle_registration_number || "None") + " · " + k(h.value.driver_name || "None"), 1)]),
							a("div", null, [o[12] ||= a("dt", { class: "text-xs text-subtle" }, "LRs / stops", -1), a("dd", null, k(h.value.legs_count || 0) + " / " + k(h.value.stops_count || 0), 1)]),
							a("div", null, [o[13] ||= a("dt", { class: "text-xs text-subtle" }, "Tracking phone", -1), a("dd", null, k(h.value.selected_device?.label || "None — start later"), 1)]),
							a("div", null, [o[14] ||= a("dt", { class: "text-xs text-subtle" }, "Lorry Receipt", -1), a("dd", null, k(h.value.lorry_receipt_id ? "Linked" : "DOCUMENT PENDING"), 1)])
						]),
						v.value ? (x(), i("p", st, k(v.value), 1)) : r("", !0),
						a("div", ct, [c(l, {
							variant: "primary-outline",
							onClick: o[3] ||= (e) => h.value = null
						}, {
							default: I(() => [...o[15] ||= [s("Review again", -1)]]),
							_: 1
						}), c(l, {
							loading: g.value,
							onClick: H
						}, {
							default: I(() => [...o[16] ||= [s("Dispatch Trip", -1)]]),
							_: 1
						}, 8, ["loading"])])
					])) : r("", !0)]),
					_: 1
				}, 8, ["show"])
			]);
		};
	}
}), ut = {
	"data-overflow": "",
	class: "inline-flex size-11 items-center justify-center rounded-lg border border-line-default bg-surface text-body hover:bg-hover md:size-9"
}, dt = /* @__PURE__ */ l({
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
			let l = E("BaseIcon"), u = E("BaseDropdownItem"), d = E("BaseDropdown");
			return x(), n(d, { label: `Actions for ${e.card.number}` }, {
				activator: I(() => [a("span", ut, [c(l, {
					name: "EllipsisHorizontalIcon",
					class: "size-5"
				})])]),
				default: I(() => [
					c(u, { onClick: o[0] ||= (t) => i("upload", e.card) }, {
						default: I(() => [c(l, {
							name: "ArrowUpTrayIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), o[3] ||= s("Upload POD ", -1)]),
						_: 1
					}),
					e.card.pdf_url ? (x(), n(u, {
						key: 0,
						onClick: o[1] ||= (t) => i("download", e.card)
					}, {
						default: I(() => [c(l, {
							name: "ArrowDownTrayIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), o[4] ||= s("Download LR ", -1)]),
						_: 1
					})) : r("", !0),
					e.card.current_trip ? (x(), n(u, {
						key: 1,
						onClick: o[2] ||= (t) => i("viewTrip", e.card)
					}, {
						default: I(() => [c(l, {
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
function ft(e, t) {
	return e?.match(/filename="?([^";]+)"?/i)?.[1] || t;
}
async function pt(e, t, n) {
	let r = await e.get(t, { responseType: "blob" }), i = URL.createObjectURL(r.data), a = document.createElement("a");
	a.href = i, a.download = ft(r.headers["content-disposition"], n), a.style.display = "none", document.body.appendChild(a), a.click(), a.remove(), window.setTimeout(() => URL.revokeObjectURL(i), 1e3);
}
//#endregion
//#region ../../resources/scripts/features/company/invoices/components/LrPodPanel.vue?vue&type=script&setup=true&lang.ts
var mt = { class: "mb-3 flex flex-wrap items-center justify-between gap-2" }, ht = { class: "font-semibold text-section text-heading" }, gt = {
	key: 0,
	class: "text-xs font-medium text-danger"
}, _t = {
	key: 0,
	class: "text-sm text-muted"
}, vt = { class: "flex flex-wrap items-center gap-2" }, yt = ["onClick"], bt = ["onClick"], xt = {
	key: 0,
	class: "mt-2 text-sm text-status-red"
}, St = {
	key: 1,
	class: "mt-2 flex flex-wrap gap-2"
}, Ct = {
	key: 2,
	class: "mt-2"
}, wt = {
	key: 3,
	class: "mt-3 rounded-md bg-surface-secondary p-3"
}, Tt = { class: "block text-xs font-medium text-body" }, Et = ["placeholder"], Dt = { class: "mt-2 flex gap-2" }, Ot = {
	key: 3,
	role: "status",
	class: "mt-2 text-sm text-muted"
}, kt = { class: "p-6" }, At = { class: "text-sm text-muted" }, jt = { class: "mt-5 flex justify-end gap-2" }, Mt = /* @__PURE__ */ l({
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
		let l = t, u = o, f = d()?.appContext.config.globalProperties.$t, p = C(!1), m = C(0), h = C(null), g = C(null), v = C(null), y = C(""), b = C(null);
		function S(e) {
			return f(e === "APPROVED" ? "lr_receipts.pod_approved" : e === "REJECTED" ? "lr_receipts.pod_rejected" : "lr_receipts.pod_pending_review");
		}
		function T(e) {
			return e === "APPROVED" ? "bg-alert-success-bg text-alert-success-text" : e === "REJECTED" ? "bg-alert-error-bg text-alert-error-text" : "bg-alert-warning-bg text-alert-warning-text";
		}
		function D(e) {
			v.value = e, y.value = "";
		}
		async function O(e, t) {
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
		function A(e, t) {
			h.value = t instanceof File ? t : null;
		}
		async function j() {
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
		async function P() {
			if (!(!b.value || p.value)) {
				p.value = !0;
				try {
					await l.removeFile(b.value), b.value = null, u("changed");
				} catch (e) {
					u("error", e);
				} finally {
					p.value = !1;
				}
			}
		}
		return (o, l) => {
			let u = E("BaseButton"), d = E("BaseFileUploader"), f = E("BaseInputGroup"), C = E("BaseCard"), F = E("BaseModal");
			return x(), i(e, null, [c(C, { "container-class": "p-4 md:p-5" }, {
				default: I(() => [
					a("div", mt, [a("h2", ht, k(o.$t("lr_receipts.pod")), 1), t.required && !t.files.length ? (x(), i("span", gt, k(o.$t("lr_receipts.pod_missing")), 1)) : r("", !0)]),
					t.files.length ? r("", !0) : (x(), i("p", _t, k(o.$t("lr_receipts.no_pod")), 1)),
					(x(!0), i(e, null, w(t.files, (e) => (x(), i("div", {
						key: e.id,
						class: "border-b border-line-light py-3 last:border-b-0"
					}, [
						a("div", vt, [
							a("button", {
								type: "button",
								class: "min-w-0 flex-1 truncate text-start text-sm text-primary-600",
								onClick: (t) => N(e)
							}, k(e.name), 9, yt),
							a("span", { class: _(["rounded-full px-2 py-0.5 text-xs font-medium", T(e.status)]) }, k(S(e.status)), 3),
							t.canEdit ? (x(), i("button", {
								key: 0,
								type: "button",
								class: "shrink-0 text-sm text-subtle hover:text-heading",
								onClick: (t) => b.value = e
							}, k(o.$t("lr_receipts.remove_pod")), 9, bt)) : r("", !0)
						]),
						e.status === "REJECTED" && e.rejection_reason ? (x(), i("p", xt, k(e.rejection_reason), 1)) : r("", !0),
						t.canReview && e.status !== "REJECTED" ? (x(), i("div", St, [e.status === "APPROVED" ? r("", !0) : (x(), n(u, {
							key: 0,
							size: "sm",
							loading: g.value === e.id,
							onClick: (t) => O(e, "APPROVED")
						}, {
							default: I(() => [s(k(o.$t("lr_receipts.approve_pod")), 1)]),
							_: 1
						}, 8, ["loading", "onClick"])), c(u, {
							size: "sm",
							variant: "white",
							disabled: g.value !== null,
							onClick: (t) => D(e.id)
						}, {
							default: I(() => [s(k(o.$t("lr_receipts.reject_pod")), 1)]),
							_: 1
						}, 8, ["disabled", "onClick"])])) : r("", !0),
						e.status === "REJECTED" && t.canReview ? (x(), i("div", Ct, [c(u, {
							size: "sm",
							loading: g.value === e.id,
							onClick: (t) => O(e, "APPROVED")
						}, {
							default: I(() => [s(k(o.$t("lr_receipts.approve_pod")), 1)]),
							_: 1
						}, 8, ["loading", "onClick"])])) : r("", !0),
						v.value === e.id ? (x(), i("div", wt, [a("label", Tt, [s(k(o.$t("lr_receipts.pod_rejection_reason")) + " ", 1), L(a("textarea", {
							"onUpdate:modelValue": l[0] ||= (e) => y.value = e,
							rows: "2",
							class: "mt-1 w-full",
							placeholder: o.$t("lr_receipts.pod_rejection_placeholder")
						}, null, 8, Et), [[M, y.value]])]), a("div", Dt, [c(u, {
							size: "sm",
							variant: "danger",
							loading: g.value === e.id,
							disabled: !y.value.trim() || g.value !== null,
							onClick: (t) => O(e, "REJECTED")
						}, {
							default: I(() => [s(k(o.$t("lr_receipts.confirm_reject_pod")), 1)]),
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
							default: I(() => [s(k(o.$t("general.cancel")), 1)]),
							_: 1
						})])])) : r("", !0)
					]))), 128)),
					t.canEdit && !t.files.length ? (x(), n(f, {
						key: 1,
						label: o.$t("lr_receipts.upload_pod"),
						class: "mt-3"
					}, {
						default: I(() => [(x(), n(d, {
							key: m.value,
							avatar: !0,
							"show-default-avatar": !1,
							accept: ".pdf,.jpg,.jpeg,.png,.webp",
							onChange: A,
							onRemove: l[2] ||= (e) => h.value = null
						}))]),
						_: 1
					}, 8, ["label"])) : r("", !0),
					t.canEdit && !t.files.length ? (x(), n(u, {
						key: 2,
						class: "mt-5 w-auto self-start",
						loading: p.value,
						disabled: !h.value || p.value,
						onClick: j
					}, {
						default: I(() => [s(k(o.$t("lr_receipts.upload_pod")), 1)]),
						_: 1
					}, 8, ["loading", "disabled"])) : r("", !0),
					p.value ? (x(), i("p", Ot, k(o.$t("lr_receipts.loading")), 1)) : r("", !0)
				]),
				_: 1
			}), c(F, {
				show: !!b.value,
				closable: "",
				size: "lg",
				onClose: l[4] ||= (e) => b.value = null
			}, {
				header: I(() => [s(k(o.$t("general.are_you_sure")), 1)]),
				default: I(() => [a("div", kt, [a("p", At, k(o.$t("lr_receipts.confirm_remove_pod")), 1), a("div", jt, [c(u, {
					variant: "white",
					disabled: p.value,
					onClick: l[3] ||= (e) => b.value = null
				}, {
					default: I(() => [s(k(o.$t("general.cancel")), 1)]),
					_: 1
				}, 8, ["disabled"]), c(u, {
					variant: "danger",
					loading: p.value,
					onClick: P
				}, {
					default: I(() => [s(k(o.$t("general.ok")), 1)]),
					_: 1
				}, 8, ["loading"])])])]),
				_: 1
			}, 8, ["show"])], 64);
		};
	}
}), Nt = { class: "space-y-5" }, Pt = {
	class: "flex gap-1 overflow-x-auto border-b border-line-default",
	"aria-label": "POD queues"
}, Ft = ["aria-current", "onClick"], It = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Lt = { class: "font-medium text-heading" }, Rt = { class: "text-body" }, zt = ["aria-label", "onClick"], Bt = { key: 1 }, Vt = { class: "mt-0.5 block text-xs text-muted" }, Ht = { key: 1 }, Ut = { class: "p-5" }, Wt = {
	key: 0,
	class: "flex justify-center py-10",
	role: "status"
}, Gt = {
	key: 0,
	class: "mb-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Kt = 8, qt = /* @__PURE__ */ l({
	__name: "PodCenterPage",
	props: {
		client: { type: [Function, Object] },
		router: {},
		period: {}
	},
	emits: ["period-resolved"],
	setup(t, { emit: o }) {
		let l = t, u = o, d = l.router, f = C(null), p = C("MISSING"), m = C([]), h = S({
			current_page: 1,
			last_page: 1,
			total: 0
		}), g = C(""), v = C(null), y = C(null), b = C([]), T = C(!1), D = C(!1), O = C(""), A = C(!1), j = S({
			edit: !1,
			review: !1
		}), M = 0, N = 0, F = [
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
			let n = ++M;
			g.value = "";
			let r = {
				...Oe(t),
				...Ce(l.period),
				page: e,
				per_page: Kt,
				include_closed: 1
			};
			[
				"MISSING",
				"PENDING",
				"REJECTED"
			].includes(p.value) && (r.pod_status = p.value);
			try {
				let e = await $.board(l.client, r);
				return n === M ? (m.value = e.data, u("period-resolved", e.meta.period), Object.assign(h, e.meta), {
					data: e.data,
					pagination: ke(e.meta, e.data.length, Kt)
				}) : {
					data: m.value,
					pagination: ke(h, m.value.length, Kt)
				};
			} catch (e) {
				throw g.value = e?.response?.data?.message || "Could not load POD records.", e;
			}
		}
		function z() {
			f.value?.refresh();
		}
		P(() => l.period, z, { deep: !0 });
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
					await pt(l.client, e.pdf_url, `${e.number}.pdf`);
				} catch (e) {
					g.value = e?.response?.data?.message || "The LR Receipt could not be downloaded.";
				} finally {
					v.value = null;
				}
			}
		}
		async function U(e) {
			y.value = e, b.value = [], D.value = !1, A.value = !1, j.edit = !1, j.review = !1, await W(!0);
		}
		function ee() {
			N++, y.value = null, b.value = [], T.value = !1, D.value = !1, O.value = "";
		}
		async function W(e = !1) {
			if (!y.value) return;
			let t = ++N;
			e && (T.value = !0), O.value = "";
			try {
				let e = await l.client.get(`/api/v1/invoices/${y.value.id}/related-documents`);
				if (t !== N || !y.value) return;
				let n = e.data.data;
				b.value = n?.pod?.files || [], A.value = !!n?.pod?.required, j.edit = !!n?.capabilities?.manage_pod, j.review = !!n?.capabilities?.review_pod, D.value = !0;
			} catch (n) {
				t === N && (O.value = n?.response?.data?.message || "Could not load proof of delivery.", e && (D.value = !1));
			} finally {
				t === N && (T.value = !1);
			}
		}
		async function G() {
			await W(), z();
		}
		function K(e) {
			O.value = e?.response?.data?.message || "The POD action could not be completed.";
		}
		async function q(e) {
			y.value && (O.value = "", await $.uploadPod(l.client, y.value.id, e));
		}
		async function Y(e, t, n) {
			y.value && (O.value = "", await l.client.post(`/api/v1/invoices/${y.value.id}/pod/${e.id}/review`, {
				status: t,
				rejection_reason: n
			}));
		}
		async function X(e) {
			O.value = "", await pt(l.client, e.url, e.name);
		}
		async function te(e) {
			y.value && (O.value = "", await l.client.delete(`/api/v1/invoices/${y.value.id}/pod/${e.id}`));
		}
		return (t, o) => {
			let l = E("BaseTable"), u = E("BaseSpinner"), d = E("BaseButton"), m = E("BaseModal");
			return x(), i("div", Nt, [
				a("nav", Pt, [(x(), i(e, null, w(F, (e) => a("button", {
					key: e.id,
					type: "button",
					class: _(["border-b-2 px-4 py-2 text-sm font-medium whitespace-nowrap", p.value === e.id ? "border-primary-500 text-primary-600" : "border-transparent text-muted"]),
					"aria-current": p.value === e.id ? "page" : void 0,
					onClick: (t) => B(e.id)
				}, k(e.label), 11, Ft)), 64))]),
				g.value ? (x(), i("p", It, k(g.value), 1)) : r("", !0),
				c(l, {
					ref_key: "tableRef",
					ref: f,
					data: R,
					columns: L,
					"placeholder-count": 8,
					"no-results-message": "No records in this queue.",
					caption: "POD Center records"
				}, {
					"cell-invoice_number": I(({ row: e }) => [a("span", Lt, k(e.data.number), 1)]),
					"cell-parties": I(({ row: e }) => [a("span", Rt, k(e.data.consignor || "—") + " / " + k(e.data.consignee || "—"), 1)]),
					"cell-current_trip": I(({ row: e }) => [e.data.current_trip ? (x(), i("button", {
						key: 0,
						type: "button",
						class: "font-medium text-primary-600 hover:text-primary-700",
						"aria-label": `Open Trip ${e.data.current_trip.number}`,
						onClick: (t) => V(e.data)
					}, k(e.data.current_trip.number), 9, zt)) : (x(), i("span", Bt, "No current Trip")), a("span", Vt, k(e.data.status.replaceAll("_", " ")), 1)]),
					"cell-pod_status": I(({ row: e }) => [e.data.pod_status ? (x(), n(J, {
						key: 0,
						kind: "pod",
						status: e.data.pod_status
					}, null, 8, ["status"])) : (x(), i("span", Ht, "—"))]),
					"cell-actions": I(({ row: e }) => [c(dt, {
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
					onClose: ee
				}, {
					header: I(() => [s("Proof of Delivery · " + k(y.value?.number), 1)]),
					default: I(() => [a("div", Ut, [T.value ? (x(), i("div", Wt, [c(u, { class: "size-7 text-subtle" }), o[1] ||= a("span", { class: "sr-only" }, "Loading proof of delivery", -1)])) : y.value ? (x(), i(e, { key: 1 }, [O.value ? (x(), i("p", Gt, k(O.value), 1)) : r("", !0), D.value ? (x(), n(Mt, {
						key: y.value.id,
						files: b.value,
						required: A.value,
						"can-edit": j.edit,
						"can-review": j.review,
						"upload-file": q,
						"review-file": Y,
						"download-file": X,
						"remove-file": te,
						onChanged: G,
						onError: K
					}, null, 8, [
						"files",
						"required",
						"can-edit",
						"can-review"
					])) : (x(), n(d, {
						key: 1,
						variant: "white",
						size: "sm",
						onClick: o[0] ||= (e) => W(!0)
					}, {
						default: I(() => [...o[2] ||= [s("Retry", -1)]]),
						_: 1
					}))], 64)) : r("", !0)])]),
					_: 1
				}, 8, ["show"])
			]);
		};
	}
});
//#endregion
//#region ../../node_modules/@vueuse/shared/dist/index.js
function Jt(e, t) {
	return f() ? (b(e, t), !0) : !1;
}
var Yt = /* @__PURE__ */ new WeakMap(), Xt = (...e) => {
	let t = e[0], n = d()?.proxy ?? f();
	if (n == null && !m()) throw Error("injectLocal must be called in setup");
	return n && Yt.has(n) && t in Yt.get(n) ? Yt.get(n)[t] : h(...e);
}, Zt = typeof window < "u" && typeof document < "u";
typeof WorkerGlobalScope < "u" && globalThis instanceof WorkerGlobalScope;
var Qt = Object.prototype.toString, $t = (e) => Qt.call(e) === "[object Object]", en = () => {};
function tn(e, t) {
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
var nn = (e) => e();
function rn(e, t = {}) {
	let n, r, i = en, a = (e) => {
		clearTimeout(e), i(), i = en;
	}, o;
	return (s) => {
		let c = A(e), l = A(t.maxWait);
		return n && a(n), c <= 0 || l !== void 0 && l <= 0 ? (r &&= (a(r), void 0), Promise.resolve(s())) : new Promise((e, u) => {
			i = t.rejectOnCancel ? u : e, o = s, l && !r && (r = setTimeout(() => {
				n && a(n), r = void 0, e(o());
			}, l)), n = setTimeout(() => {
				r && a(r), r = void 0, e(s());
			}, c);
		});
	};
}
function an(e) {
	return e.endsWith("rem") ? Number.parseFloat(e) * 16 : Number.parseFloat(e);
}
function on(e) {
	return Array.isArray(e) ? e : [e];
}
function sn(e) {
	if (!Zt) return e;
	let t = 0, n, r, i = () => {
		--t, r && t <= 0 && (r.stop(), n = void 0, r = void 0);
	};
	return ((...a) => (t += 1, r || (r = u(!0), n = r.run(() => e(...a))), Jt(i), n));
}
function cn(e, t, n = {}) {
	let { eventFilter: r = nn, ...i } = n;
	return P(e, tn(r, t), i);
}
function ln(e, t, n = {}) {
	let { debounce: r = 0, maxWait: i = void 0, ...a } = n;
	return cn(e, t, {
		...a,
		eventFilter: rn(r, { maxWait: i })
	});
}
var un = ln;
function dn(e, t, n) {
	return P(e, t, {
		...n,
		immediate: !0
	});
}
//#endregion
//#region ../../node_modules/@vueuse/core/dist/index.js
var fn = Zt ? window : void 0;
Zt && window.document, Zt && window.navigator, Zt && window.location;
function pn(e) {
	let t = A(e);
	return t?.$el ?? t;
}
function mn(...e) {
	let n = (e, t, n, r) => (e.addEventListener(t, n, r), () => e.removeEventListener(t, n, r)), r = t(() => {
		let t = on(A(e[0])).filter((e) => e != null);
		return t.every((e) => typeof e != "string") ? t : void 0;
	});
	return dn(() => [
		r.value?.map((e) => pn(e)) ?? [fn].filter((e) => e != null),
		on(A(r.value ? e[1] : e[0])),
		on(j(r.value ? e[2] : e[1])),
		A(r.value ? e[3] : e[2])
	], ([e, t, r, i], a, o) => {
		if (!e?.length || !t?.length || !r?.length) return;
		let s = $t(i) ? { ...i } : i, c = e.flatMap((e) => t.flatMap((t) => r.map((r) => n(e, t, r, s))));
		o(() => {
			c.forEach((e) => e());
		});
	}, { flush: "post" });
}
function hn() {
	let e = O(!1), t = d();
	return t && y(() => {
		e.value = !0;
	}, t), e;
}
/* @__NO_SIDE_EFFECTS__ */
function gn(e) {
	let n = hn();
	return t(() => (n.value, !!e()));
}
var _n = Symbol("vueuse-ssr-width");
/* @__NO_SIDE_EFFECTS__ */
function vn() {
	let e = m() ? Xt(_n, null) : null;
	return typeof e == "number" ? e : void 0;
}
function yn(e, n = {}) {
	let { window: r = fn, ssrWidth: i = /* @__PURE__ */ vn() } = n, a = /* @__PURE__ */ gn(() => r && "matchMedia" in r && typeof r.matchMedia == "function"), o = O(typeof i == "number"), s = O(), c = O(!1);
	return F(() => {
		if (o.value) {
			o.value = !a.value, c.value = A(e).split(",").some((e) => {
				let t = e.includes("not all"), n = e.match(/\(\s*min-width:\s*(-?\d+(?:\.\d*)?[a-z]+\s*)\)/), r = e.match(/\(\s*max-width:\s*(-?\d+(?:\.\d*)?[a-z]+\s*)\)/), a = !!(n || r);
				return n && a && (a = i >= an(n[1])), r && a && (a = i <= an(r[1])), t ? !a : a;
			});
			return;
		}
		a.value && (s.value = r.matchMedia(A(e)), c.value = s.value.matches);
	}), mn(s, "change", (e) => {
		c.value = e.matches;
	}, { passive: !0 }), t(() => c.value);
}
//#endregion
//#region ../../resources/scripts/composables/use-breakpoints.ts
var bn = sn(() => ({
	isPhone: yn("(max-width: 767.98px)"),
	isDesktop: yn("(min-width: 1024px)")
})), xn = { class: "space-y-5 p-4 md:p-6" }, Sn = { class: "flex flex-wrap items-end justify-between gap-x-4 gap-y-2 border-b border-line-default" }, Cn = {
	class: "flex gap-1 overflow-x-auto",
	"aria-label": "Transport sections"
}, wn = ["aria-current", "onClick"], Tn = {
	key: 0,
	class: "flex shrink-0 flex-wrap gap-2 pb-2"
}, En = /* @__PURE__ */ l({
	__name: "DispatchOperationsLayout",
	props: {
		client: { type: [Function, Object] },
		router: {},
		notify: { type: Function }
	},
	setup(o) {
		let l = o, { isPhone: u } = bn(), d = l.client, f = l.router, p = l.notify, m = [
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
		], h = t(() => {
			let e = f.currentRoute.value.path;
			return /\/trips\/?$/.test(e) ? "trips" : /\/pod-center\/?$/.test(e) ? "pod" : "board";
		}), g = f.currentRoute.value.query, v = C(g.view === "list" ? "list" : "board"), y = C(!1), b = xe(), S = typeof g.period == "string" ? g.period : b?.preset || "this_month", T = C(typeof g.from_date == "string" && typeof g.to_date == "string" ? {
			preset: S,
			from: g.from_date,
			to: g.to_date
		} : typeof g.period == "string" ? be(S) : b || be("this_month"));
		Se(T.value);
		let D = C(null), O = t(() => {
			let e = D.value || (T.value.from && T.value.to ? {
				from: T.value.from,
				to: T.value.to
			} : null);
			return e ? Te(e.from, e.to) : "";
		});
		async function A(e) {
			Se(T.value), await f.push({
				path: e,
				query: we(T.value)
			}), y.value = !1;
		}
		return P(T, (e) => {
			Se(e), D.value = null;
			let t = {
				...f.currentRoute.value.query,
				...we(e)
			};
			JSON.stringify(t) !== JSON.stringify(f.currentRoute.value.query) && f.replace({ query: t });
		}, { deep: !0 }), (t, o) => {
			let l = E("BasePeriodPicker"), g = E("BaseIcon"), b = E("BaseButton"), S = E("BasePageHeader");
			return x(), i("div", xn, [
				c(S, {
					title: "Trips",
					"phone-actions": "inline"
				}, {
					actions: I(() => [c(l, {
						modelValue: T.value,
						"onUpdate:modelValue": o[0] ||= (e) => T.value = e,
						presets: j(ve),
						summary: O.value
					}, null, 8, [
						"modelValue",
						"presets",
						"summary"
					]), c(b, { onClick: o[1] ||= (e) => j(f).push("/admin/modules/lr-receipts/trips/create") }, {
						left: I((e) => [c(g, {
							name: "PlusIcon",
							class: _(e.class)
						}, null, 8, ["class"])]),
						default: I(() => [o[7] ||= s(" New Trip ", -1)]),
						_: 1
					})]),
					_: 1
				}),
				o[9] ||= a("p", { class: "-mt-3 text-sm text-muted" }, "Every LR in Sight. Every Action on Time.", -1),
				a("div", Sn, [a("nav", Cn, [(x(), i(e, null, w(m, (e) => a("button", {
					key: e.id,
					type: "button",
					class: _(["shrink-0 border-b-2 px-4 py-2 text-sm font-medium", h.value === e.id ? "border-primary-500 text-primary-600" : "border-transparent text-muted hover:text-heading"]),
					"aria-current": h.value === e.id ? "page" : void 0,
					onClick: (t) => A(e.path)
				}, k(e.label), 11, wn)), 64))]), h.value === "board" ? (x(), i("div", Tn, [j(u) ? r("", !0) : (x(), n(b, {
					key: 0,
					variant: "primary-outline",
					size: "sm",
					onClick: o[2] ||= (e) => v.value = v.value === "board" ? "list" : "board"
				}, {
					default: I(() => [s(k(v.value === "board" ? "List View" : "Board View"), 1)]),
					_: 1
				})), c(b, {
					variant: "primary-outline",
					size: "sm",
					"aria-expanded": y.value,
					onClick: o[3] ||= (e) => y.value = !y.value
				}, {
					right: I((e) => [c(g, {
						name: y.value ? "XMarkIcon" : "FunnelIcon",
						class: _(e.class)
					}, null, 8, ["name", "class"])]),
					default: I(() => [o[8] ||= s(" Filter ", -1)]),
					_: 1
				}, 8, ["aria-expanded"])])) : r("", !0)]),
				h.value === "board" ? (x(), n(Ke, {
					key: 0,
					client: j(d),
					router: j(f),
					notify: j(p),
					period: T.value,
					view: j(u) ? "board" : v.value,
					"show-filters": y.value,
					onPeriodResolved: o[4] ||= (e) => D.value = e
				}, null, 8, [
					"client",
					"router",
					"notify",
					"period",
					"view",
					"show-filters"
				])) : h.value === "trips" ? (x(), n(lt, {
					key: 1,
					client: j(d),
					router: j(f),
					period: T.value,
					onPeriodResolved: o[5] ||= (e) => D.value = e
				}, null, 8, [
					"client",
					"router",
					"period"
				])) : (x(), n(qt, {
					key: 2,
					client: j(d),
					router: j(f),
					period: T.value,
					onPeriodResolved: o[6] ||= (e) => D.value = e
				}, null, 8, [
					"client",
					"router",
					"period"
				]))
			]);
		};
	}
}), Dn = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, On = { class: "grid gap-4 md:grid-cols-2" }, kn = {
	key: 1,
	class: "grid gap-4 md:grid-cols-2"
}, An = { class: "grid gap-4 md:grid-cols-2" }, jn = { class: "flex justify-end gap-2" }, Mn = /* @__PURE__ */ l({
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
		let u = o, d = l, f = C(!1), p = C(""), m = S({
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
		P(() => [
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
			let u = E("BaseInput"), d = E("BaseInputGroup"), g = E("BaseTextarea"), v = E("BaseButton"), y = E("BaseModal");
			return x(), n(y, {
				show: o.show,
				size: "md",
				closable: "",
				onClose: l[13] ||= (e) => t.$emit("close")
			}, {
				header: I(() => [s(k(o.profile ? "Edit" : "Add New Party") + " — " + k(h.value), 1)]),
				default: I(() => [a("form", {
					class: "space-y-4 p-6",
					onSubmit: z(_, ["prevent"])
				}, [
					p.value ? (x(), i("p", Dn, k(p.value), 1)) : r("", !0),
					c(d, {
						label: "Name",
						required: ""
					}, {
						default: I(() => [c(u, {
							modelValue: m.name,
							"onUpdate:modelValue": l[0] ||= (e) => m.name = e,
							required: ""
						}, null, 8, ["modelValue"])]),
						_: 1
					}),
					a("div", On, [c(d, { label: "Phone" }, {
						default: I(() => [c(u, {
							modelValue: m.phone,
							"onUpdate:modelValue": l[1] ||= (e) => m.phone = e
						}, null, 8, ["modelValue"])]),
						_: 1
					}), c(d, { label: "Code" }, {
						default: I(() => [c(u, {
							modelValue: m.code,
							"onUpdate:modelValue": l[2] ||= (e) => m.code = e
						}, null, 8, ["modelValue"])]),
						_: 1
					})]),
					c(d, { label: "Address" }, {
						default: I(() => [c(g, {
							modelValue: m.address,
							"onUpdate:modelValue": l[3] ||= (e) => m.address = e,
							rows: 2
						}, null, 8, ["modelValue"])]),
						_: 1
					}),
					o.kind === "driver" ? r("", !0) : (x(), i("div", kn, [c(d, { label: "PAN" }, {
						default: I(() => [c(u, {
							modelValue: m.pan_number,
							"onUpdate:modelValue": l[4] ||= (e) => m.pan_number = e
						}, null, 8, ["modelValue"])]),
						_: 1
					}), c(d, { label: "Bank account" }, {
						default: I(() => [c(u, {
							modelValue: m.bank_account_no,
							"onUpdate:modelValue": l[5] ||= (e) => m.bank_account_no = e
						}, null, 8, ["modelValue"])]),
						_: 1
					})])),
					o.kind === "driver" ? (x(), i(e, { key: 2 }, [a("div", An, [
						c(d, { label: "Licence number" }, {
							default: I(() => [c(u, {
								modelValue: m.licence_no,
								"onUpdate:modelValue": l[6] ||= (e) => m.licence_no = e
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(d, { label: "Licence date" }, {
							default: I(() => [c(u, {
								modelValue: m.licence_date,
								"onUpdate:modelValue": l[7] ||= (e) => m.licence_date = e,
								type: "date"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(d, { label: "Licence issued by" }, {
							default: I(() => [c(u, {
								modelValue: m.licence_issued_by,
								"onUpdate:modelValue": l[8] ||= (e) => m.licence_issued_by = e
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(d, { label: "Valid until" }, {
							default: I(() => [c(u, {
								modelValue: m.valid_up_to,
								"onUpdate:modelValue": l[9] ||= (e) => m.valid_up_to = e,
								type: "date"
							}, null, 8, ["modelValue"])]),
							_: 1
						})
					]), c(d, { label: "RTO address" }, {
						default: I(() => [c(g, {
							modelValue: m.rto_address,
							"onUpdate:modelValue": l[10] ||= (e) => m.rto_address = e,
							rows: 2
						}, null, 8, ["modelValue"])]),
						_: 1
					})], 64)) : r("", !0),
					o.kind === "broker" ? (x(), n(d, {
						key: 3,
						label: "Advice date"
					}, {
						default: I(() => [c(u, {
							modelValue: m.advice_date,
							"onUpdate:modelValue": l[11] ||= (e) => m.advice_date = e,
							type: "date"
						}, null, 8, ["modelValue"])]),
						_: 1
					})) : r("", !0),
					a("div", jn, [c(v, {
						type: "button",
						variant: "primary-outline",
						onClick: l[12] ||= (e) => t.$emit("close")
					}, {
						default: I(() => [...l[14] ||= [s("Cancel", -1)]]),
						_: 1
					}), c(v, {
						type: "submit",
						loading: f.value
					}, {
						default: I(() => [...l[15] ||= [s("Save & Select", -1)]]),
						_: 1
					}, 8, ["loading"])])
				], 32)]),
				_: 1
			}, 8, ["show"]);
		};
	}
}), Nn = {
	key: 0,
	class: "mb-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Pn = { class: "grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3" }, Fn = { class: "grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-5" }, In = /* @__PURE__ */ l({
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
		}, p = C([]), m = S({
			owner: "",
			driver: "",
			broker: ""
		}), h = C(""), _ = C(!1), v = C("owner"), b = C(""), T = C(null);
		function D(e) {
			u("update:modelValue", {
				...l.modelValue,
				...e
			});
		}
		function O(e) {
			return p.value.find((t) => t.id === l.modelValue[`${e}_profile_id`]) || null;
		}
		function A(e) {
			let t = O(e);
			return t ? {
				id: t.id,
				name: t.name,
				subtitle: t.phone || "",
				addresses: []
			} : null;
		}
		function M(e) {
			let t = m[e].trim().toLowerCase();
			return p.value.filter((t) => t.type.toLowerCase() === e).filter((e) => !t || e.name.toLowerCase().includes(t)).map((e) => ({
				id: e.id,
				name: e.name,
				subtitle: e.phone || e.code || ""
			}));
		}
		function N(e, t) {
			let n = l.modelValue[`${e}_profile_id`], r = { [`${e}_profile_id`]: t };
			l.modelValue.paid_to_profile_id === n && n !== t && (r.paid_to_profile_id = null), D(r);
		}
		let F = t(() => d.map(O).filter((e) => e !== null)), L = t(() => F.value.map((e) => ({
			id: e.id,
			label: `${e.name} (${e.type.toUpperCase()})`
		}))), R = t({
			get: () => l.modelValue.paid_to_profile_id,
			set: (e) => {
				e !== l.modelValue.paid_to_profile_id && D({ paid_to_profile_id: e });
			}
		});
		function z(e) {
			return t({
				get: () => l.modelValue[e] ? (l.modelValue[e] || 0) / 100 : "",
				set: (t) => D({ [e]: t === "" ? 0 : Math.round(Number(t) * 100) })
			});
		}
		let B = z("lorry_hire_amount"), V = z("advance_amount"), H = z("final_amount_paid"), U = t(() => (Math.max(l.modelValue.lorry_hire_amount - l.modelValue.advance_amount - (l.modelValue.final_amount_paid || 0), 0) / 100).toFixed(2));
		function ee(e, t) {
			v.value = e, b.value = t || "", T.value = null, _.value = !0;
		}
		function W(e) {
			v.value = e, b.value = "", T.value = O(e), _.value = !0;
		}
		function G(e) {
			p.value = [...p.value.filter((t) => t.id !== e.id), e], N(e.type.toLowerCase(), e.id), _.value = !1;
		}
		function K() {
			return l.modelValue.paid_to_profile_id ? l.modelValue.advance_amount > l.modelValue.lorry_hire_amount ? "Advance Paid cannot be greater than Lorry Hire." : l.modelValue.advance_amount + (l.modelValue.final_amount_paid || 0) > l.modelValue.lorry_hire_amount ? "Advance Paid + Due / Final Paid cannot be greater than Lorry Hire." : "" : "Select Paid To from the selected Owner, Driver, or Broker.";
		}
		return P(() => O("driver")?.id, () => u("driver-profile-change", O("driver")), { immediate: !0 }), y(async () => {
			try {
				let { data: e } = await l.client.get("/api/v1/lorry-party-profiles");
				p.value = e.data;
			} catch (e) {
				h.value = e?.response?.data?.message || "Party profiles could not be loaded.";
			}
		}), o({ validate: K }), (t, o) => {
			let s = E("BaseContactPicker"), l = E("BaseCard"), u = E("BaseSelectInput"), p = E("BaseInputGroup"), y = E("BaseInput");
			return x(), i("div", null, [
				h.value ? (x(), i("p", Nn, k(h.value), 1)) : r("", !0),
				c(l, { class: "relative z-30 mb-4" }, {
					header: I(() => [...o[5] ||= [a("h2", { class: "text-base font-semibold text-heading" }, "Select Party (Owner / Driver / Broker)", -1)]]),
					default: I(() => [a("div", Pn, [(x(), i(e, null, w(d, (e) => c(s, {
						key: e,
						selected: A(e),
						choices: M(e),
						label: f[e],
						placeholder: "Click to select",
						"empty-text": "No profiles found",
						"can-create": !0,
						"can-edit": !0,
						"create-label": "Add New Party",
						"edit-label": "Edit",
						onSearch: (t) => m[e] = t,
						onSelect: (t) => N(e, Number(t)),
						onClear: (t) => N(e, null),
						onCreate: (t) => ee(e, t),
						onEdit: (t) => W(e)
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
					header: I(() => [...o[6] ||= [a("h2", { class: "text-base font-semibold text-heading" }, "Freight Rate Card", -1)]]),
					default: I(() => [a("div", Fn, [
						c(p, {
							label: "Paid To",
							required: ""
						}, {
							default: I(() => [c(u, {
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
							default: I(() => [c(y, {
								modelValue: j(B),
								"onUpdate:modelValue": o[1] ||= (e) => g(B) ? B.value = e : null,
								type: "number",
								min: "0",
								step: "0.01"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(p, { label: "Advance Paid" }, {
							default: I(() => [c(y, {
								modelValue: j(V),
								"onUpdate:modelValue": o[2] ||= (e) => g(V) ? V.value = e : null,
								type: "number",
								min: "0",
								step: "0.01"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(p, { label: "Due / Final Paid" }, {
							default: I(() => [c(y, {
								modelValue: j(H),
								"onUpdate:modelValue": o[3] ||= (e) => g(H) ? H.value = e : null,
								type: "number",
								min: "0",
								step: "0.01"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(p, { label: "Balance Due" }, {
							default: I(() => [c(y, {
								"model-value": U.value,
								readonly: ""
							}, null, 8, ["model-value"])]),
							_: 1
						})
					])]),
					_: 1
				}),
				c(Mn, {
					show: _.value,
					kind: v.value,
					profile: T.value,
					"initial-name": b.value,
					client: n.client,
					onClose: o[4] ||= (e) => _.value = !1,
					onSaved: G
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
}), Ln = { class: "mb-4 flex flex-wrap items-center justify-between gap-2" }, Rn = { class: "text-sm text-muted" }, zn = { class: "flex flex-wrap gap-2" }, Bn = {
	key: 0,
	class: "mb-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Vn = { class: "absolute items-center start-6 top-3.5 z-10 select-none" }, Hn = { class: "text-body" }, Un = { class: "font-medium text-heading" }, Wn = /* @__PURE__ */ l({
	__name: "TripLrSelector",
	props: {
		modelValue: {},
		client: { type: [Function, Object] },
		allowNewLr: { type: Boolean }
	},
	emits: ["update:modelValue", "create-lr"],
	setup(e, { emit: o }) {
		let l = e, u = o, d = C(null), f = C([]), p = C(!1), m = C(""), h = S({
			current_page: 1,
			last_page: 1,
			total: 0
		}), g = S({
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
		}], b = [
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
			set: (e) => e ? D() : O()
		});
		function T(e) {
			let t = l.modelValue.some((t) => t.id === e.id);
			u("update:modelValue", t ? l.modelValue.filter((t) => t.id !== e.id) : [...l.modelValue, e]);
		}
		function D() {
			let e = f.value.filter((e) => !l.modelValue.some((t) => t.id === e.id));
			e.length && u("update:modelValue", [...l.modelValue, ...e]);
		}
		function O() {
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
					...Oe(t),
					page: e,
					per_page: 5
				});
				return n === v ? (f.value = r.data, Object.assign(h, r.meta), {
					data: r.data,
					pagination: ke(r.meta, r.data.length, 5)
				}) : {
					data: f.value,
					pagination: ke(h, f.value.length, 5)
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
		return un(g, () => void d.value?.refresh(), { debounce: 500 }), (t, o) => {
			let l = E("BaseIcon"), f = E("BaseButton"), h = E("BaseCustomerSelectInput"), v = E("BaseInputGroup"), S = E("BaseSelectInput"), C = E("BaseDatePicker"), D = E("BaseInput"), O = E("BaseFilterWrapper"), N = E("BaseCheckbox"), P = E("BaseTable"), F = E("BaseCard");
			return x(), i("div", null, [
				a("div", Ln, [a("p", Rn, k(e.modelValue.length) + " LR" + k(e.modelValue.length === 1 ? "" : "s") + " selected. Selections persist across filters and pages.", 1), a("div", zn, [c(f, {
					variant: "primary-outline",
					"aria-expanded": p.value,
					onClick: M
				}, {
					right: I((e) => [c(l, {
						name: p.value ? "XMarkIcon" : "FunnelIcon",
						class: _(e.class)
					}, null, 8, ["name", "class"])]),
					default: I(() => [o[7] ||= s(" Filter ", -1)]),
					_: 1
				}, 8, ["aria-expanded"]), e.allowNewLr ? (x(), n(f, {
					key: 0,
					onClick: o[0] ||= (e) => u("create-lr")
				}, {
					left: I((e) => [c(l, {
						name: "PlusIcon",
						class: _(e.class)
					}, null, 8, ["class"])]),
					default: I(() => [o[8] ||= s(" New LR ", -1)]),
					_: 1
				})) : r("", !0)])]),
				c(O, {
					show: p.value,
					"row-on-xl": !0,
					onClear: j
				}, {
					default: I(() => [
						c(v, { label: "Customer" }, {
							default: I(() => [c(h, {
								modelValue: g.customer_id,
								"onUpdate:modelValue": o[1] ||= (e) => g.customer_id = e,
								"value-prop": "id",
								label: "name",
								placeholder: "All Customers"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(v, { label: "Status" }, {
							default: I(() => [c(S, {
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
							default: I(() => [c(C, {
								modelValue: g.from_date,
								"onUpdate:modelValue": o[3] ||= (e) => g.from_date = e,
								"calendar-button": !0,
								"calendar-button-icon": "calendar"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(v, { label: "To" }, {
							default: I(() => [c(C, {
								modelValue: g.to_date,
								"onUpdate:modelValue": o[4] ||= (e) => g.to_date = e,
								"calendar-button": !0,
								"calendar-button-icon": "calendar"
							}, null, 8, ["modelValue"])]),
							_: 1
						}),
						c(v, { label: "LR / Route" }, {
							default: I(() => [c(D, {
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
				m.value ? (x(), i("p", Bn, k(m.value), 1)) : r("", !0),
				c(F, null, {
					header: I(() => [...o[9] ||= [a("h2", { class: "font-semibold text-heading" }, "Select LRs", -1)]]),
					default: I(() => [c(P, {
						ref_key: "tableRef",
						ref: d,
						class: "mt-4",
						data: A,
						columns: b,
						"placeholder-count": 5,
						"no-results-message": "No eligible Booked or Awaiting Transfer LRs match these filters.",
						caption: "Eligible LR Receipts"
					}, {
						header: I(() => [a("div", Vn, [c(N, {
							modelValue: w.value,
							"onUpdate:modelValue": o[6] ||= (e) => w.value = e,
							"aria-label": "Select all LRs on this page",
							variant: "primary"
						}, null, 8, ["modelValue"])])]),
						"cell-checkbox": I(({ row: t }) => [c(N, {
							"model-value": e.modelValue.some((e) => e.id === t.data.id),
							"aria-label": `Select ${t.data.number}`,
							"onUpdate:modelValue": (e) => T(t.data)
						}, null, 8, [
							"model-value",
							"aria-label",
							"onUpdate:modelValue"
						])]),
						"cell-number": I(({ row: e }) => [a("p", Hn, k(e.data.customer || "—"), 1), a("p", Un, k(e.data.number), 1)]),
						"cell-route": I(({ row: e }) => [s(k(e.data.from) + " → " + k(e.data.to), 1)]),
						"cell-consignee": I(({ row: e }) => [s(k(e.data.consignee || "—"), 1)]),
						"cell-truck_no": I(({ row: e }) => [s(k(e.data.truck_no || "—"), 1)]),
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
function Gn(e) {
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
function Kn(e, t) {
	return e.map((e) => ({
		...Gn(e),
		...t[e.id],
		lr_id: e.id,
		lr_number: e.number
	}));
}
//#endregion
//#region resources/js/components/TripDestinationDetails.vue?vue&type=script&setup=true&lang.ts
var qn = { class: "space-y-4" }, Jn = { class: "mt-1 text-sm text-muted" }, Yn = { key: 0 }, Xn = { class: "grid gap-4 md:grid-cols-3" }, Zn = /* @__PURE__ */ l({
	__name: "TripDestinationDetails",
	props: {
		lrs: {},
		details: {}
	},
	emits: ["change"],
	setup(t, { emit: o }) {
		let l = t, u = o;
		function d(e) {
			return l.details[e.id] || Gn(e);
		}
		function f(e, t, n) {
			u("change", e, t, n == null ? "" : String(n));
		}
		return (o, l) => {
			let u = E("BaseInput"), p = E("BaseInputGroup"), m = E("BaseCard");
			return x(), i("div", qn, [(x(!0), i(e, null, w(t.lrs, (e) => (x(), n(m, { key: e.id }, {
				header: I(() => [a("div", null, [l[0] ||= a("h2", { class: "font-semibold text-heading" }, "Trip Details", -1), a("p", Jn, [s(k(e.customer || "No customer"), 1), e.consignee ? (x(), i("span", Yn, " · " + k(e.consignee), 1)) : r("", !0)])])]),
				default: I(() => [a("div", Xn, [
					c(p, { label: "From" }, {
						default: I(() => [c(u, {
							"model-value": d(e).from_name,
							"onUpdate:modelValue": (t) => f(e.id, "from_name", t)
						}, null, 8, ["model-value", "onUpdate:modelValue"])]),
						_: 2
					}, 1024),
					c(p, {
						label: "To",
						required: ""
					}, {
						default: I(() => [c(u, {
							"model-value": d(e).to_name,
							required: "",
							"onUpdate:modelValue": (t) => f(e.id, "to_name", t)
						}, null, 8, ["model-value", "onUpdate:modelValue"])]),
						_: 2
					}, 1024),
					c(p, { label: "LR Number" }, {
						default: I(() => [c(u, {
							"model-value": e.number,
							readonly: ""
						}, null, 8, ["model-value"])]),
						_: 2
					}, 1024),
					c(p, { label: "No. of Packages" }, {
						default: I(() => [c(u, {
							"model-value": d(e).no_of_packages,
							"onUpdate:modelValue": (t) => f(e.id, "no_of_packages", t)
						}, null, 8, ["model-value", "onUpdate:modelValue"])]),
						_: 2
					}, 1024),
					c(p, { label: "Actual Weight" }, {
						default: I(() => [c(u, {
							"model-value": d(e).actual_weight,
							"onUpdate:modelValue": (t) => f(e.id, "actual_weight", t)
						}, null, 8, ["model-value", "onUpdate:modelValue"])]),
						_: 2
					}, 1024),
					c(p, { label: "Charge Weight" }, {
						default: I(() => [c(u, {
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
}), Qn = { class: "grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2" }, $n = { class: "mt-4 flex flex-wrap items-center gap-2" }, er = {
	key: 0,
	class: "mt-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, tr = {
	key: 1,
	class: "mt-5 rounded-lg bg-alert-info-bg p-4 text-alert-info-text"
}, nr = { class: "mt-4 grid gap-4 md:grid-cols-2" }, rr = { class: "flex gap-2" }, ir = { class: "flex gap-2" }, ar = /* @__PURE__ */ l({
	__name: "TripTrackingSelector",
	props: {
		modelValue: {},
		client: { type: [Function, Object] },
		driverProfile: {}
	},
	emits: ["update:modelValue"],
	setup(e, { emit: o }) {
		let l = e, u = o, d = C(""), f = C(""), p = C(!1), m = C(""), h = C(""), g = C(!1), _ = C(null), v = t(() => _.value?.id === l.modelValue && _.value?.setup || null);
		P(() => l.driverProfile, (e) => {
			!e || g.value || (!d.value.trim() && e.name && (d.value = e.name), !f.value.trim() && e.phone && (f.value = e.phone));
		}, { immediate: !0 });
		async function b() {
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
		function S() {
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
		return y(async () => {
			if (l.modelValue) try {
				let e = (await $.devices(l.client)).data.find((e) => e.id === l.modelValue) || null;
				e && (_.value = e, e.driver_name && (d.value = e.driver_name), e.driver_phone && (f.value = e.driver_phone));
			} catch (e) {
				m.value = e?.response?.data?.message || "Tracking device details could not be loaded.";
			}
		}), (t, o) => {
			let l = E("BaseInput"), u = E("BaseInputGroup"), g = E("BaseButton"), _ = E("BaseCard");
			return x(), n(_, { class: "relative z-20" }, {
				header: I(() => [...o[4] ||= [a("h2", { class: "font-semibold text-heading" }, "Register Tracking Device", -1)]]),
				default: I(() => [
					a("div", Qn, [c(u, {
						label: "Driver Name",
						required: ""
					}, {
						default: I(() => [c(l, {
							modelValue: d.value,
							"onUpdate:modelValue": o[0] ||= (e) => d.value = e,
							placeholder: "Enter driver name"
						}, null, 8, ["modelValue"])]),
						_: 1
					}), c(u, {
						label: "Mobile Number",
						required: ""
					}, {
						default: I(() => [c(l, {
							modelValue: f.value,
							"onUpdate:modelValue": o[1] ||= (e) => f.value = e,
							type: "tel",
							placeholder: "Enter driver mobile number"
						}, null, 8, ["modelValue"])]),
						_: 1
					})]),
					a("div", $n, [c(g, {
						type: "button",
						loading: p.value,
						disabled: p.value,
						onClick: b
					}, {
						default: I(() => [s(k(e.modelValue ? "Register New Device" : "Register Device"), 1)]),
						_: 1
					}, 8, ["loading", "disabled"]), e.modelValue ? (x(), n(g, {
						key: 0,
						type: "button",
						variant: "primary-outline",
						disabled: p.value,
						onClick: S
					}, {
						default: I(() => [...o[5] ||= [s(" Remove Tracking ", -1)]]),
						_: 1
					}, 8, ["disabled"])) : r("", !0)]),
					o[8] ||= a("p", { class: "mt-3 text-sm text-muted" }, "Enter Driver Name and Mobile Number to generate a Device ID for the Traccar Client APK. You can skip this now and register later via Edit Trip.", -1),
					m.value ? (x(), i("p", er, k(m.value), 1)) : r("", !0),
					v.value ? (x(), i("div", tr, [
						o[6] ||= a("h3", { class: "font-semibold" }, "Traccar Client Setup", -1),
						o[7] ||= a("p", { class: "mt-1 text-sm" }, "Enter these two values in the Traccar Client mobile APK on the driver’s phone.", -1),
						a("div", nr, [c(u, { label: "Server URL" }, {
							default: I(() => [a("div", rr, [c(l, {
								"model-value": v.value.server_url || "Not configured",
								readonly: "",
								class: "flex-1"
							}, null, 8, ["model-value"]), c(g, {
								type: "button",
								variant: "primary-outline",
								disabled: !v.value.server_url,
								onClick: o[2] ||= (e) => w(v.value.server_url, "server")
							}, {
								default: I(() => [s(k(h.value === "server" ? "Copied" : "Copy"), 1)]),
								_: 1
							}, 8, ["disabled"])])]),
							_: 1
						}), c(u, { label: "Device Identifier" }, {
							default: I(() => [a("div", ir, [c(l, {
								"model-value": v.value.device_id,
								readonly: "",
								class: "flex-1"
							}, null, 8, ["model-value"]), c(g, {
								type: "button",
								variant: "primary-outline",
								onClick: o[3] ||= (e) => w(v.value.device_id, "device")
							}, {
								default: I(() => [s(k(h.value === "device" ? "Copied" : "Copy"), 1)]),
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
}), or = { class: "space-y-5 p-4 md:p-6" }, sr = { class: "flex flex-col justify-between gap-3 lg:flex-row lg:items-start" }, cr = { class: "mt-1 text-2xl font-semibold text-heading" }, lr = { class: "text-sm text-muted" }, ur = {
	class: "grid grid-cols-2 gap-2 md:grid-cols-4",
	"aria-label": "Trip planning steps"
}, dr = ["onClick"], fr = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, pr = { class: "flex justify-between" }, mr = /* @__PURE__ */ l({
	__name: "TripPlannerPage",
	props: {
		id: {},
		client: { type: [Function, Object] },
		router: {},
		notify: { type: Function }
	},
	setup(o) {
		let l = o, u = l.router, d = l.id ? Number(l.id) : null, f = C(1), p = C(!1), m = C(""), h = C("PLANNED"), g = C(/* @__PURE__ */ new Map()), v = S({}), b = [
			"Select LRs",
			"Lorry Details",
			"Destination",
			"Track"
		], T = S({ selected_device_id: null }), D = C({
			owner_profile_id: null,
			driver_profile_id: null,
			broker_profile_id: null,
			paid_to_profile_id: null,
			lorry_hire_amount: 0,
			advance_amount: 0,
			final_amount_paid: 0
		}), O = C(null), A = C(null), M = t(() => [...g.value.values()]), P = t(() => [...new Set(M.value.map((e) => v[e.id]?.from_name.trim() || "").filter(Boolean))]);
		function F(e) {
			g.value = new Map(e.map((e) => [e.id, e]));
			let t = new Set(e.map((e) => e.id));
			Object.keys(v).forEach((e) => {
				t.has(Number(e)) || delete v[Number(e)];
			}), e.forEach((e) => {
				v[e.id] || (v[e.id] = Gn(e));
			});
		}
		function R(e, t, n) {
			let r = g.value.get(e);
			r && (v[e] || (v[e] = Gn(r)), v[e][t] = n);
		}
		function z() {
			return O.value ? O.value.validate() : D.value.paid_to_profile_id ? D.value.advance_amount > D.value.lorry_hire_amount ? "Advance Paid cannot be greater than Lorry Hire." : D.value.advance_amount + (D.value.final_amount_paid || 0) > D.value.lorry_hire_amount ? "Advance Paid + Due / Final Paid cannot be greater than Lorry Hire." : "" : "Select Paid To from the selected Owner, Driver, or Broker.";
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
			let e = M.value.find((e) => !v[e.id]?.to_name.trim());
			return e ? `Enter To Station for ${e.number}.` : "";
		}
		async function H(e) {
			let [{ data: t }, { data: n }] = await Promise.all([$.trip(l.client, e), $.lorryDetails(l.client, e)]);
			h.value = t.status, Object.assign(T, { selected_device_id: t.selected_device_id }), D.value = n;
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
			})), F(r), t.stops.forEach((e) => e.legs.filter((e) => e.active).forEach((e) => {
				e.trip_details && (v[e.lr.id] = { ...e.trip_details });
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
					...T,
					...D.value,
					origin_name: P.value.length === 1 ? P.value[0] : null,
					origin_address: null,
					lr_ids: [...g.value.keys()],
					trip_details: Kn(M.value, v)
				}, t = await $.saveTrip(l.client, e, d || void 0);
				l.notify("success", "Trip and its linked Lorry Receipt saved successfully."), await u.push(`/admin/modules/lr-receipts/trips/${t.data.id}`);
			} catch (e) {
				m.value = e?.response?.data?.message || "Trip could not be saved.";
			} finally {
				p.value = !1;
			}
		}
		return y(async () => {
			try {
				if (d) {
					await H(d);
					let e = Number(u.currentRoute.value.query.step);
					Number.isInteger(e) && e >= 1 && e <= 4 && (f.value = e);
				} else {
					let e = Number(u.currentRoute.value.query.lr_id);
					e && F((await $.eligible(l.client, {
						lr_id: e,
						per_page: 1
					})).data);
				}
			} catch (e) {
				m.value = e?.response?.data?.message || "Trip planning data could not be loaded.";
			}
		}), (t, o) => {
			let g = E("BaseButton");
			return x(), i("div", or, [
				a("header", sr, [a("div", null, [
					a("button", {
						type: "button",
						class: "text-sm text-primary-600",
						onClick: o[0] ||= (e) => j(u).push("/admin/modules/lr-receipts/trips")
					}, "← Trips"),
					a("h1", cr, k(j(d) ? "Edit Trip" : "New Trip"), 1),
					a("p", lr, k(h.value === "DISPATCHED" ? "Update Lorry Details, station details, or tracking device for this Dispatched Trip." : "Plan the manifest and Lorry Details first. Saving creates the Planned Trip and its linked Lorry Receipt without dispatching it."), 1)
				])]),
				a("nav", ur, [(x(), i(e, null, w(b, (e, t) => a("button", {
					key: e,
					type: "button",
					class: _(["rounded-lg border px-3 py-2 text-sm", f.value === t + 1 ? "border-primary-500 bg-primary-50 text-primary-700" : "border-line-default text-muted"]),
					onClick: (e) => B(t + 1)
				}, k(t + 1) + ". " + k(e), 11, dr)), 64))]),
				m.value ? (x(), i("p", fr, k(m.value), 1)) : r("", !0),
				L(c(In, {
					ref_key: "lorryDetailsRef",
					ref: O,
					modelValue: D.value,
					"onUpdate:modelValue": o[1] ||= (e) => D.value = e,
					client: l.client,
					onDriverProfileChange: o[2] ||= (e) => A.value = e
				}, null, 8, ["modelValue", "client"]), [[N, f.value === 2]]),
				f.value === 1 ? (x(), n(Wn, {
					key: 1,
					"model-value": M.value,
					client: l.client,
					"allow-new-lr": !0,
					"onUpdate:modelValue": F,
					onCreateLr: o[3] ||= (e) => j(u).push({
						path: "/admin/lr-receipts/create",
						query: { from: "trip-create" }
					})
				}, null, 8, ["model-value", "client"])) : r("", !0),
				f.value === 3 ? (x(), n(Zn, {
					key: 2,
					lrs: M.value,
					details: v,
					onChange: R
				}, null, 8, ["lrs", "details"])) : r("", !0),
				f.value === 4 ? (x(), n(ar, {
					key: 3,
					modelValue: T.selected_device_id,
					"onUpdate:modelValue": o[4] ||= (e) => T.selected_device_id = e,
					client: l.client,
					"driver-profile": A.value
				}, null, 8, [
					"modelValue",
					"client",
					"driver-profile"
				])) : r("", !0),
				a("div", pr, [c(g, {
					variant: "primary-outline",
					disabled: f.value === 1,
					onClick: o[5] ||= (e) => f.value--
				}, {
					default: I(() => [...o[7] ||= [s("Previous", -1)]]),
					_: 1
				}, 8, ["disabled"]), f.value < 4 ? (x(), n(g, {
					key: 0,
					onClick: o[6] ||= (e) => B(f.value + 1)
				}, {
					default: I(() => [...o[8] ||= [s("Continue", -1)]]),
					_: 1
				})) : (x(), n(g, {
					key: 1,
					loading: p.value,
					onClick: U
				}, {
					default: I(() => [...o[9] ||= [s("Done", -1)]]),
					_: 1
				}, 8, ["loading"]))])
			]);
		};
	}
}), hr = { class: "text-sm text-muted" }, gr = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, _r = { class: "flex justify-end gap-2" }, vr = /* @__PURE__ */ l({
	__name: "DeliveryModal",
	props: {
		show: { type: Boolean },
		leg: {},
		client: { type: [Function, Object] }
	},
	emits: ["close", "saved"],
	setup(e, { emit: o }) {
		let l = e, u = o, d = C(!1), f = C(""), p = S({
			occurred_at: "",
			receiver_name: "",
			receiver_phone: "",
			notes: ""
		}), m = t(() => `${l.leg?.lr.number ?? ""} · ${l.leg?.lr.customer ?? ""}`);
		P(() => l.show, (e) => {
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
			let l = E("BaseInput"), g = E("BaseInputGroup"), _ = E("BaseTextarea"), v = E("BaseButton"), y = E("BaseModal");
			return x(), n(y, {
				show: e.show,
				closable: "",
				onClose: o[5] ||= (e) => u("close")
			}, {
				header: I(() => [...o[6] ||= [s("Record Delivery", -1)]]),
				default: I(() => [a("form", {
					class: "space-y-4 p-6",
					onSubmit: z(h, ["prevent"])
				}, [
					a("p", hr, k(m.value), 1),
					c(g, {
						label: "Actual time",
						required: ""
					}, {
						default: I(() => [c(l, {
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
						default: I(() => [c(l, {
							modelValue: p.receiver_name,
							"onUpdate:modelValue": o[1] ||= (e) => p.receiver_name = e,
							required: ""
						}, null, 8, ["modelValue"])]),
						_: 1
					}),
					c(g, { label: "Receiver phone" }, {
						default: I(() => [c(l, {
							modelValue: p.receiver_phone,
							"onUpdate:modelValue": o[2] ||= (e) => p.receiver_phone = e
						}, null, 8, ["modelValue"])]),
						_: 1
					}),
					c(g, { label: "Notes" }, {
						default: I(() => [c(_, {
							modelValue: p.notes,
							"onUpdate:modelValue": o[3] ||= (e) => p.notes = e,
							rows: 3
						}, null, 8, ["modelValue"])]),
						_: 1
					}),
					f.value ? (x(), i("p", gr, k(f.value), 1)) : r("", !0),
					a("div", _r, [c(v, {
						type: "button",
						variant: "primary-outline",
						onClick: o[4] ||= (e) => u("close")
					}, {
						default: I(() => [...o[7] ||= [s("Cancel", -1)]]),
						_: 1
					}), c(v, {
						type: "submit",
						loading: d.value
					}, {
						default: I(() => [...o[8] ||= [s("Save outcome", -1)]]),
						_: 1
					}, 8, ["loading"])])
				], 32)]),
				_: 1
			}, 8, ["show"]);
		};
	}
}), yr = { class: "space-y-5 p-6" }, br = {
	key: 0,
	class: "rounded bg-alert-info-bg p-3 text-sm text-alert-info-text"
}, xr = {
	key: 2,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Sr = { class: "flex justify-end gap-2" }, Cr = /* @__PURE__ */ l({
	__name: "TripAddLrsModal",
	props: {
		show: { type: Boolean },
		trip: {},
		client: { type: [Function, Object] }
	},
	emits: ["close", "saved"],
	setup(e, { emit: t }) {
		let o = e, l = t, u = C([]), d = S({}), f = C(!1), p = C("");
		function m(e) {
			u.value = e;
			let t = new Set(e.map((e) => e.id));
			Object.keys(d).forEach((e) => {
				t.has(Number(e)) || delete d[Number(e)];
			}), e.forEach((e) => {
				d[e.id] || (d[e.id] = Gn(e));
			});
		}
		function h(e, t, n) {
			let r = u.value.find((t) => t.id === e);
			r && (d[e] || (d[e] = Gn(r)), d[e][t] = n);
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
					trip_details: Kn(u.value, d)
				}), l("saved"), l("close");
			} catch (e) {
				p.value = e?.response?.data?.message || "The LRs could not be added to this Trip.";
			} finally {
				f.value = !1;
			}
		}
		return P(() => o.show, (e) => {
			e && (m([]), p.value = "");
		}), (t, o) => {
			let _ = E("BaseButton"), v = E("BaseModal");
			return x(), n(v, {
				show: e.show,
				closable: "",
				size: "lg",
				onClose: o[1] ||= (e) => l("close")
			}, {
				header: I(() => [s("Add LRs to " + k(e.trip.trip_number), 1)]),
				default: I(() => [a("div", yr, [
					o[3] ||= a("p", { class: "text-sm text-muted" }, "Select additional LRs and enter their Trip Details. Existing LRs and delivery history will not change.", -1),
					e.trip.status === "DISPATCHED" ? (x(), i("p", br, "This Trip is already dispatched. Added LRs will immediately become In Transit and use its current tracking phone.")) : r("", !0),
					c(Wn, {
						"model-value": u.value,
						client: e.client,
						"onUpdate:modelValue": m
					}, null, 8, ["model-value", "client"]),
					u.value.length ? (x(), n(Zn, {
						key: 1,
						lrs: u.value,
						details: d,
						onChange: h
					}, null, 8, ["lrs", "details"])) : r("", !0),
					p.value ? (x(), i("p", xr, k(p.value), 1)) : r("", !0),
					a("div", Sr, [c(_, {
						variant: "primary-outline",
						onClick: o[0] ||= (e) => l("close")
					}, {
						default: I(() => [...o[2] ||= [s("Cancel", -1)]]),
						_: 1
					}), c(_, {
						loading: f.value,
						disabled: !u.value.length,
						onClick: g
					}, {
						default: I(() => [s("Add " + k(u.value.length || "") + " LR" + k(u.value.length === 1 ? "" : "s") + " to Trip", 1)]),
						_: 1
					}, 8, ["loading", "disabled"])])
				])]),
				_: 1
			}, 8, ["show"]);
		};
	}
}), wr = { class: "space-y-4 p-6" }, Tr = { class: "grid gap-2 md:grid-cols-2" }, Er = ["onClick"], Dr = { class: "min-w-0" }, Or = { class: "truncate text-sm font-semibold text-heading" }, kr = { class: "mt-0.5 text-xs text-muted" }, Ar = { key: 0 }, jr = { class: "divide-y divide-line-light rounded-lg border border-line-default" }, Mr = { class: "flex items-center gap-3 min-w-0" }, Nr = { class: "min-w-0" }, Pr = { class: "text-sm font-medium text-heading" }, Fr = { class: "truncate text-xs text-muted" }, Ir = { class: "shrink-0 text-xs text-subtle" }, Lr = {
	key: 1,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Rr = { class: "flex justify-end gap-2" }, zr = /* @__PURE__ */ l({
	__name: "TripBillingModal",
	props: {
		show: { type: Boolean },
		unbilledLrs: {}
	},
	emits: ["close", "proceed"],
	setup(o, { emit: l }) {
		let u = o, d = l, f = C(null), p = C([]), m = C(""), h = t(() => {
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
		P(() => u.show, (e) => {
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
			let u = E("BaseCheckbox"), b = E("BaseButton"), S = E("BaseModal");
			return x(), n(S, {
				show: o.show,
				size: "lg",
				closable: "",
				onClose: l[2] ||= (e) => d("close")
			}, {
				header: I(() => [...l[3] ||= [s("Create Invoice Receipt", -1)]]),
				default: I(() => [a("div", wr, [
					l[8] ||= a("p", { class: "text-sm text-muted" }, " Select the billing party and remaining unbilled LRs for this Invoice Receipt. You will enter the rate manually on the next screen. ", -1),
					a("div", null, [l[4] ||= a("p", { class: "mb-2 text-xs font-semibold uppercase tracking-wide text-subtle" }, "Billing Party", -1), a("div", Tr, [(x(!0), i(e, null, w(h.value, (e) => (x(), i("button", {
						key: e.customerId,
						type: "button",
						class: _(["flex items-start justify-between rounded-lg border px-3 py-2.5 text-left transition-colors", f.value === e.customerId ? "border-primary-500 bg-primary-50" : "border-line-default hover:bg-hover"]),
						onClick: (t) => v(e.customerId)
					}, [a("div", Dr, [a("p", Or, k(e.customerName), 1), a("p", kr, k(e.roles.join(" / ")) + " · " + k(e.lrNumbers.length) + " LR" + k(e.lrNumbers.length === 1 ? "" : "s") + " (" + k(e.lrNumbers.join(", ")) + ") ", 1)])], 10, Er))), 128))])]),
					g.value.length ? (x(), i("div", Ar, [l[5] ||= a("p", { class: "mb-2 text-xs font-semibold uppercase tracking-wide text-subtle" }, "Unbilled LRs for Selected Party", -1), a("div", jr, [(x(!0), i(e, null, w(g.value, (e) => (x(), i("label", {
						key: e.id,
						class: "flex cursor-pointer items-center justify-between gap-3 px-3 py-2.5 hover:bg-hover"
					}, [a("div", Mr, [c(u, {
						modelValue: p.value,
						"onUpdate:modelValue": l[0] ||= (e) => p.value = e,
						value: e.id,
						"aria-label": `Select LR ${e.number}`
					}, null, 8, [
						"modelValue",
						"value",
						"aria-label"
					]), a("div", Nr, [a("p", Pr, "LR #" + k(e.number), 1), a("p", Fr, k(e.from || "-") + " → " + k(e.to || "-"), 1)])]), a("span", Ir, k(e.tr_gst_payable_by ? `GST: ${e.tr_gst_payable_by}` : "Consignor / Consignee"), 1)]))), 128))])])) : r("", !0),
					m.value ? (x(), i("p", Lr, k(m.value), 1)) : r("", !0),
					a("div", Rr, [c(b, {
						type: "button",
						variant: "primary-outline",
						onClick: l[1] ||= (e) => d("close")
					}, {
						default: I(() => [...l[6] ||= [s("Cancel", -1)]]),
						_: 1
					}), c(b, {
						type: "button",
						variant: "primary",
						disabled: !f.value || !p.value.length,
						onClick: y
					}, {
						default: I(() => [...l[7] ||= [s(" Continue ", -1)]]),
						_: 1
					}, 8, ["disabled"])])
				])]),
				_: 1
			}, 8, ["show"]);
		};
	}
}), Br = ["aria-label"], Vr = {
	key: 0,
	class: "flex items-center gap-2 p-3 border-b border-line-light"
}, Hr = { class: "flex items-center justify-center border rounded-lg w-9 h-9 border-line-default text-muted hover:bg-hover" }, Ur = { class: "px-3 pt-2 pb-1 text-xs font-medium text-muted" }, Wr = { class: "flex-1" }, Gr = ["aria-label"], Kr = {
	key: 0,
	class: "flex items-center justify-center p-4",
	role: "status"
}, qr = { class: "sr-only" }, Jr = {
	key: 1,
	class: "px-4 py-8 text-sm text-center text-muted",
	role: "status"
}, Yr = /* @__PURE__ */ l({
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
		let l = s, u = C(null);
		function d(e) {
			l("update:search", String(e));
		}
		return o({ listEl: u }), (o, s) => {
			let f = E("BaseIcon"), p = E("BaseInput"), m = E("BaseDropdownItem"), h = E("BaseDropdown"), g = E("BaseSpinner");
			return x(), i("aside", {
				"aria-label": t.label || o.$t("general.list"),
				class: "order-first sticky top-(--app-top-inset) hidden xl:flex flex-col w-80 shrink-0 mt-3 ms-8 mb-10 border rounded-2xl glass h-[calc(100dvh-var(--app-top-inset)-1.5rem)] overflow-hidden"
			}, [t.showControls ? (x(), i("div", Vr, [
				c(p, {
					"model-value": t.search ?? "",
					placeholder: t.searchPlaceholder || o.$t("general.search"),
					"aria-label": t.searchPlaceholder || o.$t("general.search"),
					type: "search",
					"container-class": "flex-1",
					"onUpdate:modelValue": d
				}, {
					left: I(() => [c(f, {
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
				t.sortOptions.length ? (x(), n(h, {
					key: 0,
					position: "bottom-start",
					"width-class": "w-56",
					label: o.$t("general.sort_by")
				}, {
					activator: I(() => [a("span", Hr, [c(f, {
						name: "FunnelIcon",
						class: "w-4 h-4"
					})])]),
					default: I(() => [a("p", Ur, k(o.$t("general.sort_by")), 1), (x(!0), i(e, null, w(t.sortOptions, (e) => (x(), n(m, {
						key: e.value,
						onClick: (t) => l("update:sortField", e.value)
					}, {
						default: I(() => [a("span", Wr, k(e.label), 1), t.sortField === e.value ? (x(), n(f, {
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
				}, null, 8, ["name"])], 8, Gr)
			])) : r("", !0), a("div", {
				ref_key: "listEl",
				ref: u,
				class: "flex-1 min-h-0 overflow-y-auto"
			}, [
				T(o.$slots, "default"),
				t.loading ? (x(), i("div", Kr, [c(g, {
					class: "w-5 h-5 text-subtle",
					"aria-hidden": "true"
				}), a("span", qr, k(o.$t("general.loading")), 1)])) : r("", !0),
				t.empty && !t.loading ? (x(), i("p", Jr, k(t.emptyText), 1)) : r("", !0)
			], 512)], 8, Br);
		};
	}
}), Xr = { class: "min-w-0" }, Zr = { class: "text-sm font-medium truncate text-heading" }, Qr = {
	key: 0,
	class: "mt-0.5 text-xs truncate text-muted"
}, $r = {
	key: 1,
	class: "flex flex-wrap gap-1 mt-2"
}, ei = { class: "text-end shrink-0" }, ti = {
	key: 0,
	class: "text-sm font-semibold text-heading"
}, ni = {
	key: 1,
	class: "mt-0.5 text-xs text-muted"
}, ri = /* @__PURE__ */ l({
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
			let s = E("router-link");
			return x(), n(s, {
				to: e.to,
				"aria-current": e.active ? "page" : void 0,
				class: _([e.active ? "bg-primary-50" : "hover:bg-hover", "flex items-start justify-between gap-3 px-4 py-3 transition-colors border-b border-line-light"])
			}, {
				default: I(() => [a("div", Xr, [
					a("p", Zr, k(e.title), 1),
					e.subtitle ? (x(), i("p", Qr, k(e.subtitle), 1)) : r("", !0),
					t.$slots.badges ? (x(), i("div", $r, [T(t.$slots, "badges")])) : r("", !0)
				]), a("div", ei, [t.$slots.amount ? (x(), i("div", ti, [T(t.$slots, "amount")])) : r("", !0), e.meta ? (x(), i("p", ni, k(e.meta), 1)) : r("", !0)])]),
				_: 3
			}, 8, [
				"to",
				"aria-current",
				"class"
			]);
		};
	}
}), ii = ["aria-pressed"], ai = { class: "mb-3 flex items-center justify-between gap-3" }, oi = { class: "grid grid-cols-2 gap-x-4 gap-y-3" }, si = { key: 0 }, ci = { class: "mt-0.5 text-xs font-medium text-heading" }, li = { key: 1 }, ui = { class: "mt-0.5 text-xs font-medium text-heading" }, di = { key: 2 }, fi = { class: "mt-0.5 text-xs font-medium text-heading" }, pi = { key: 3 }, mi = /* @__PURE__ */ l({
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
			let o = E("BaseIcon");
			return x(), i("button", {
				type: "button",
				class: _(["w-full border-t border-line-light px-4 py-4 text-left transition-colors", e.active ? "bg-primary-50" : "hover:bg-hover"]),
				"aria-pressed": e.active,
				onClick: n[0] ||= (e) => s("select")
			}, [a("div", ai, [n[1] ||= a("span", { class: "text-sm font-semibold text-heading" }, "Finance", -1), c(o, {
				name: "ChevronRightIcon",
				class: "size-4 text-subtle"
			})]), a("dl", oi, [
				e.finance.permissions.supplier ? (x(), i("div", si, [n[2] ||= a("dt", { class: "text-xs text-muted" }, "Supplier Payment", -1), a("dd", ci, k(d.value), 1)])) : r("", !0),
				e.finance.permissions.revenue ? (x(), i("div", li, [n[3] ||= a("dt", { class: "text-xs text-muted" }, "Invoice Receipt", -1), a("dd", ui, k(f(l.value)), 1)])) : r("", !0),
				e.finance.permissions.revenue ? (x(), i("div", di, [n[4] ||= a("dt", { class: "text-xs text-muted" }, "Payment Received", -1), a("dd", fi, k(f(u.value)), 1)])) : r("", !0),
				e.finance.profit_loss ? (x(), i("div", pi, [n[5] ||= a("dt", { class: "text-xs text-muted" }, "Profit & Loss", -1), a("dd", { class: _(["mt-0.5 text-xs font-semibold", e.finance.profit_loss.contribution === null ? "text-muted" : e.finance.profit_loss.contribution < 0 ? "text-status-red" : "text-status-green"]) }, k(e.finance.profit_loss.contribution === null ? "—" : f(e.finance.profit_loss.contribution)), 3)])) : r("", !0)
			])], 10, ii);
		};
	}
}), hi = ["aria-pressed"], gi = { class: "mb-3 flex items-center justify-between gap-3" }, _i = { class: "flex items-center gap-2" }, vi = { class: "grid grid-cols-2 gap-x-4 gap-y-3" }, yi = { class: "mt-0.5 truncate text-xs font-medium text-heading" }, bi = { class: "mt-0.5 truncate text-xs font-medium text-heading" }, xi = { class: "col-span-2" }, Si = { class: "mt-0.5 truncate text-xs font-medium text-heading" }, Ci = /* @__PURE__ */ l({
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
			let r = E("BaseIcon");
			return x(), i("button", {
				type: "button",
				class: _(["w-full border-t border-line-light px-4 py-4 text-left transition-colors", e.active ? "bg-primary-50" : "hover:bg-hover"]),
				"aria-pressed": e.active,
				onClick: n[0] ||= (e) => o("select")
			}, [a("div", gi, [a("div", _i, [n[1] ||= a("span", { class: "text-sm font-semibold text-heading" }, "Tracking", -1), c(J, {
				kind: "tracking",
				status: s.value
			}, null, 8, ["status"])]), c(r, {
				name: "ChevronRightIcon",
				class: "size-4 text-subtle"
			})]), a("dl", vi, [
				a("div", null, [n[2] ||= a("dt", { class: "text-xs text-muted" }, "Driver", -1), a("dd", yi, k(l.value), 1)]),
				a("div", null, [n[3] ||= a("dt", { class: "text-xs text-muted" }, "Phone", -1), a("dd", bi, k(u.value), 1)]),
				a("div", xi, [n[4] ||= a("dt", { class: "text-xs text-muted" }, "Location", -1), a("dd", Si, k(d.value), 1)])
			])], 10, hi);
		};
	}
}), wi = /* @__PURE__ */ l({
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
		let s = a, l = o, u = C(""), d = C("invoice_number"), f = C(!0), p = [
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
		return (t, o) => (x(), n(Yr, {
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
			default: I(() => [
				(x(!0), i(e, null, w(m.value, (e) => (x(), n(ri, {
					id: `trip-lr-${e.id}`,
					key: e.id,
					to: {},
					active: a.selectedId === e.id,
					title: e.number,
					subtitle: `${e.consignor || "No consignor"} · ${e.from} → ${e.to}`,
					meta: e.date?.slice(0, 10),
					onClick: z((t) => l("select", e.id), ["prevent"])
				}, {
					badges: I(() => [e.pod_status ? (x(), n(J, {
						key: 0,
						kind: "pod",
						status: e.pod_status,
						label: "POD"
					}, null, 8, ["status"])) : r("", !0), c(J, {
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
				a.trackingAvailable && a.trip ? (x(), n(Ci, {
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
				a.finance ? (x(), n(mi, {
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
}), Ti = {
	"data-overflow": "",
	class: "inline-flex size-11 items-center justify-center rounded-lg border border-line-default bg-surface text-body hover:bg-hover md:size-9"
}, Ei = /* @__PURE__ */ l({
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
			let o = E("BaseIcon"), d = E("BaseDropdownItem"), f = E("BaseDropdown");
			return x(), n(f, { label: `Actions for ${e.tripNumber}` }, {
				activator: I(() => [a("span", Ti, [c(o, {
					name: "EllipsisHorizontalIcon",
					class: "size-5"
				})])]),
				default: I(() => [
					e.canAddLrs ? (x(), n(d, {
						key: 0,
						onClick: i[0] ||= (e) => l("addLrs")
					}, {
						default: I(() => [c(o, {
							name: "PlusIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), i[7] ||= s("Add LR", -1)]),
						_: 1
					})) : r("", !0),
					e.canDeliver ? (x(), n(d, {
						key: 1,
						onClick: i[1] ||= (e) => l("deliver")
					}, {
						default: I(() => [c(o, {
							name: "CheckCircleIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), i[8] ||= s("Mark As Delivered", -1)]),
						_: 1
					})) : r("", !0),
					e.lrPdfUrl ? (x(), n(d, {
						key: 2,
						onClick: i[2] ||= (e) => l("download", "lr")
					}, {
						default: I(() => [c(o, {
							name: "ArrowDownTrayIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), i[9] ||= s("Download LR Receipt", -1)]),
						_: 1
					})) : r("", !0),
					e.invoicePdfUrl && e.finance?.permissions.revenue ? (x(), n(d, {
						key: 3,
						onClick: i[3] ||= (e) => l("download", "invoice")
					}, {
						default: I(() => [c(o, {
							name: "ArrowDownTrayIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), i[10] ||= s("Download Invoice Receipt", -1)]),
						_: 1
					})) : r("", !0),
					e.finance?.permissions.supplier && e.finance.supplier?.pdf_url ? (x(), n(d, {
						key: 4,
						onClick: i[4] ||= (e) => l("download", "lorry")
					}, {
						default: I(() => [c(o, {
							name: "ArrowDownTrayIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), i[11] ||= s("Download Lorry Receipt", -1)]),
						_: 1
					})) : r("", !0),
					e.podDownloadUrl ? (x(), n(d, {
						key: 5,
						onClick: i[5] ||= (e) => l("download", "pod")
					}, {
						default: I(() => [c(o, {
							name: "ArrowDownTrayIcon",
							class: "me-3 size-5 text-subtle group-hover:text-muted"
						}), i[12] ||= s("Download POD Receipt", -1)]),
						_: 1
					})) : r("", !0),
					u.value ? (x(), n(d, {
						key: 6,
						onClick: i[6] ||= (e) => l("download", "finance")
					}, {
						default: I(() => [c(o, {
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
}), Di = { class: "flex flex-col gap-4 md:flex-row md:items-center md:justify-between" }, Oi = { class: "mt-1 text-xs text-muted" }, ki = { key: 0 }, Ai = { class: "flex flex-wrap gap-2" }, ji = /* @__PURE__ */ l({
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
			let u = E("BaseButton"), d = E("BaseCard");
			return x(), n(d, { class: "mt-4" }, {
				default: I(() => [a("div", Di, [a("div", null, [l[3] ||= a("h2", { class: "font-semibold text-section text-heading" }, "Finance Actions", -1), a("p", Oi, [s(k(e.unbilledCount > 0 ? `${e.unbilledCount} unbilled LR${e.unbilledCount === 1 ? "" : "s"} remaining on this Trip.` : "All LRs on this Trip have Invoice Receipts.") + " ", 1), e.lrNumber ? (x(), i("span", ki, " · Selected: " + k(e.lrNumber), 1)) : r("", !0)])]), a("div", Ai, [
					c(u, {
						variant: "white",
						size: "sm",
						disabled: !e.canCreateInvoice,
						onClick: l[0] ||= (e) => o("createInvoice")
					}, {
						default: I(() => [...l[4] ||= [s(" Create Invoice Receipt ", -1)]]),
						_: 1
					}, 8, ["disabled"]),
					c(u, {
						variant: "white",
						size: "sm",
						disabled: !e.canEditLorry,
						onClick: l[1] ||= (e) => o("editLorry")
					}, {
						default: I(() => [...l[5] ||= [s(" Edit Lorry Receipt ", -1)]]),
						_: 1
					}, 8, ["disabled"]),
					c(u, {
						variant: "white",
						size: "sm",
						disabled: !e.canEditLr,
						onClick: l[2] ||= (e) => o("editLr")
					}, {
						default: I(() => [...l[6] ||= [s(" Edit LR ", -1)]]),
						_: 1
					}, 8, ["disabled"])
				])])]),
				_: 1
			});
		};
	}
}), Mi = { class: "mt-4 space-y-4" }, Ni = { class: "flex flex-col gap-4 md:flex-row md:items-center md:justify-between" }, Pi = { class: "flex flex-wrap items-center gap-2.5" }, Fi = { class: "flex flex-wrap gap-2" }, Ii = ["href"], Li = {
	key: 0,
	class: "mt-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Ri = {
	key: 1,
	class: "mt-4 rounded bg-alert-warning-bg p-3 text-sm text-alert-warning-text"
}, zi = { class: "mt-5 grid grid-cols-2 gap-4 text-sm md:grid-cols-3" }, Bi = { class: "mt-1 font-medium text-heading" }, Vi = { class: "mt-1 font-medium text-heading" }, Hi = { class: "mt-1 font-medium text-heading" }, Ui = { class: "mt-1 font-medium text-heading" }, Wi = { class: "mt-1 font-medium text-heading" }, Gi = { class: "mt-1 font-medium text-heading" }, Ki = { class: "col-span-2 md:col-span-3" }, qi = { class: "mt-1 font-medium text-heading" }, Ji = /* @__PURE__ */ l({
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
			let l = E("BaseButton"), m = E("BaseCard");
			return x(), i("div", Mi, [c(m, null, {
				default: I(() => [
					a("div", Ni, [a("div", Pi, [o[2] ||= a("h2", { class: "font-semibold text-section text-heading" }, "Tracking Details", -1), c(J, {
						kind: "tracking",
						status: e.tracking?.status || (e.trip.selected_device_id ? "WAITING" : "UNTRACKED")
					}, null, 8, ["status"])]), a("div", Fi, [
						c(l, {
							variant: "white",
							size: "sm",
							loading: e.loading,
							disabled: e.loading,
							onClick: o[0] ||= (e) => u("refresh")
						}, {
							default: I(() => [...o[3] ||= [s(" Refresh ", -1)]]),
							_: 1
						}, 8, ["loading", "disabled"]),
						e.canEdit ? (x(), n(l, {
							key: 0,
							variant: "primary-outline",
							size: "sm",
							onClick: o[1] ||= (e) => u("editTracking")
						}, {
							default: I(() => [s(k(e.trip.selected_device_id ? "Edit Tracking" : "Register Tracking"), 1)]),
							_: 1
						})) : r("", !0),
						e.tracking?.position?.maps_url ? (x(), i("a", {
							key: 1,
							href: e.tracking.position.maps_url,
							target: "_blank",
							rel: "noopener noreferrer",
							class: "inline-flex items-center rounded-lg border border-line-default bg-surface px-3 py-1.5 text-xs font-medium text-heading hover:bg-hover"
						}, " Open in Maps ", 8, Ii)) : r("", !0)
					])]),
					e.error ? (x(), i("p", Li, k(e.error), 1)) : e.tracking?.traccar_unavailable ? (x(), i("p", Ri, " The live tracking service is temporarily unreachable. Showing saved Trip driver details. ")) : r("", !0),
					a("dl", zi, [
						a("div", null, [o[4] ||= a("dt", { class: "text-subtle" }, "From", -1), a("dd", Bi, k(e.tracking?.from || "-"), 1)]),
						a("div", null, [o[5] ||= a("dt", { class: "text-subtle" }, "To", -1), a("dd", Vi, k(e.tracking?.to || "-"), 1)]),
						a("div", null, [o[6] ||= a("dt", { class: "text-subtle" }, "Driver Name", -1), a("dd", Hi, k(e.tracking?.driver_name || e.trip.driver_name || "-"), 1)]),
						a("div", null, [o[7] ||= a("dt", { class: "text-subtle" }, "Phone Number", -1), a("dd", Ui, k(e.tracking?.driver_phone || e.trip.driver_phone || "-"), 1)]),
						a("div", null, [o[8] ||= a("dt", { class: "text-subtle" }, "Driver Location (City)", -1), a("dd", Wi, k(d.value), 1)]),
						a("div", null, [o[9] ||= a("dt", { class: "text-subtle" }, "Last GPS Fix", -1), a("dd", Gi, k(p.value), 1)]),
						a("div", Ki, [o[10] ||= a("dt", { class: "text-subtle" }, "Full Address", -1), a("dd", qi, k(f.value), 1)])
					])
				]),
				_: 1
			})]);
		};
	}
});
//#endregion
//#region ../../resources/scripts/utils/lr-return.ts
function Yi(e) {
	return {
		from_trip: String(e.id),
		from_trip_number: e.number,
		from_trip_view: e.view || "lr",
		from_trip_lr: e.lrId ? String(e.lrId) : void 0
	};
}
//#endregion
//#region resources/js/pages/TripDetailPage.vue?vue&type=script&setup=true&lang.ts
var Xi = {
	key: 0,
	class: "flex min-h-full"
}, Zi = { class: "mt-2 flex flex-wrap items-center gap-1.5" }, Qi = { class: "grid grid-cols-2 gap-4 text-sm" }, $i = { class: "mt-1 font-medium text-heading" }, ea = { class: "mt-1 font-medium text-heading" }, ta = { class: "col-span-2" }, na = { class: "mt-1 font-medium text-heading" }, ra = { class: "mt-4" }, ia = { class: "text-sm text-alert-error-text" }, aa = {
	key: 2,
	class: "mt-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, oa = {
	key: 3,
	class: "mt-4 space-y-4"
}, sa = { class: "mb-2 text-xs font-semibold uppercase tracking-wide text-subtle" }, ca = { class: "text-sm text-muted" }, la = { class: "grid grid-cols-2 gap-4 text-sm md:grid-cols-4" }, ua = { class: "mt-1 font-medium text-heading" }, da = { class: "mt-1 font-medium text-heading" }, fa = { class: "mt-1 font-medium text-heading" }, pa = { class: "mt-1 font-medium text-heading" }, ma = { class: "mt-1 font-medium text-heading" }, ha = { class: "mt-1 font-medium text-heading" }, ga = { class: "mt-1 font-medium text-heading" }, _a = { class: "mt-1 font-medium text-heading" }, va = { class: "mt-1 font-medium text-heading" }, ya = {
	key: 4,
	class: "mt-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, ba = {
	key: 5,
	class: "mt-4"
}, xa = { class: "text-sm text-alert-error-text" }, Sa = {
	key: 6,
	class: "mt-4"
}, Ca = { class: "space-y-4 p-6" }, wa = {
	key: 0,
	class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Ta = { class: "flex justify-end gap-2" }, Ea = {
	key: 1,
	class: "m-6 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Da = /* @__PURE__ */ l({
	__name: "TripDetailPage",
	props: {
		id: {},
		client: { type: [Function, Object] },
		router: {},
		notify: { type: Function }
	},
	setup(l) {
		let u = l, { isPhone: d } = bn(), f = typeof window < "u" ? window.matchMedia("(max-width: 1279.98px)") : null, p = C(f?.matches ?? !1);
		function m(e) {
			p.value = e.matches;
		}
		f?.addEventListener("change", m), v(() => f?.removeEventListener("change", m));
		let h = C(null), g = C([]), _ = C(""), b = C(!1), S = C(!1), T = C(), D = C(!1), O = C(!1), A = C(!1), M = C(""), N = C(null), P = C(!1), F = C(""), L = C(0), R = C(null), z = C(!1), B = C(""), V = C(""), H = t(() => h.value?.stops.flatMap((e) => e.legs) || []), U = u.router.currentRoute.value.query, ee = t(() => {
			if (U.from_dispatch !== "1" || typeof U.dispatch_return != "string") return null;
			try {
				let e = "https://transport.invalid", t = new URL(U.dispatch_return, e);
				return t.origin === e && t.pathname === "/admin/modules/lr-receipts/dispatch-board" ? `${t.pathname}${t.search}` : null;
			} catch {
				return null;
			}
		}), W = Number(U.lr), G = C(Number.isInteger(W) && W > 0 ? W : null), K = C(U.view === "finance"), q = C(U.view === "tracking"), Y = t(() => g.value.find((e) => e.id === G.value) || null), X = t(() => N.value?.lr_invoice_lines.find((e) => e.lr_id === G.value) || null), te = t(() => N.value?.unbilled_lrs || []), ne = t(() => te.value.length > 0 && !!N.value?.permissions.create_invoice_receipt), re = t(() => !!N.value?.supplier && !!N.value.permissions.edit_lorry_receipt), ie = t(() => !!Y.value && !!N.value?.permissions.edit_lr_receipt), Z = t(() => ["PLANNED", "DISPATCHED"].includes(h.value?.status || "")), ae = t(() => R.value?.from || g.value.find((e) => e.from)?.from || "-"), oe = t(() => R.value?.to || [...g.value].reverse().find((e) => e.to)?.to || "-"), se = t(() => g.value.map((e) => e.number).join(", ") || "-");
		async function ce() {
			try {
				let e = await $.trip(u.client, Number(u.id));
				h.value = e.data, await le(), h.value.hisabkitabb_available && await ue(), h.value.can_view_tracking && await de(), _.value = "";
			} catch (e) {
				_.value = e?.response?.data?.message || "Trip could not be loaded.";
			}
		}
		async function le() {
			h.value && (g.value = (await $.tripLrs(u.client, h.value.id)).data, g.value.some((e) => e.id === G.value) || (G.value = g.value[0]?.id || null));
		}
		async function ue() {
			if (h.value) {
				P.value = !0, F.value = "";
				try {
					N.value = (await $.tripFinance(u.client, h.value.id)).data, L.value++;
				} catch (e) {
					F.value = e?.response?.data?.message || "Financial details could not be loaded.";
				} finally {
					P.value = !1;
				}
			}
		}
		async function de() {
			if (h.value) {
				z.value = !0, B.value = "";
				try {
					R.value = (await $.tripTracking(u.client, h.value.id)).data;
				} catch (e) {
					B.value = e?.response?.data?.message || "Tracking details could not be loaded.";
				} finally {
					z.value = !1;
				}
			}
		}
		function fe(e) {
			G.value = e, K.value = !1, q.value = !1;
		}
		function pe() {
			h.value?.can_view_tracking && (q.value = !0, K.value = !1, de());
		}
		function me() {
			N.value && (K.value = !0, q.value = !1);
		}
		function he(e, t = {}) {
			h.value && u.router.push({
				path: e,
				query: {
					...Yi({
						id: h.value.id,
						number: h.value.trip_number,
						view: K.value ? "finance" : "lr",
						lrId: G.value
					}),
					...t
				}
			});
		}
		function ge() {
			if (!ne.value || te.value.length === 0) return;
			let e = te.value, t = e.some((e) => !e.tr_gst_payable_by && e.consignor_id && e.consignee_id && e.consignor_id !== e.consignee_id), n = [...new Set(e.map((e) => e.default_customer_id).filter((e) => !!e))];
			if (!t && n.length === 1) {
				he("/admin/invoice-receipts/create", {
					prefill_lrs: e.map((e) => e.id).join(","),
					customer_id: String(n[0])
				});
				return;
			}
			D.value = !0;
		}
		function Q({ customerId: e, lrIds: t }) {
			D.value = !1, he("/admin/invoice-receipts/create", {
				prefill_lrs: t.join(","),
				customer_id: String(e)
			});
		}
		function _e() {
			re.value && N.value?.supplier && he(`/admin/lorry-receipts/${N.value.supplier.lorry_receipt_id}/edit`);
		}
		function ve() {
			ie.value && Y.value && he(`/admin/lr-receipts/${Y.value.id}/edit`);
		}
		function ye() {
			h.value && Z.value && u.router.push(`/admin/modules/lr-receipts/trips/${h.value.id}/edit`);
		}
		function be() {
			h.value && Z.value && u.router.push(`/admin/modules/lr-receipts/trips/${h.value.id}/edit?step=4`);
		}
		function xe() {
			M.value = "", O.value = !0;
		}
		function Se() {
			A.value || (O.value = !1);
		}
		async function Ce() {
			if (!(!h.value || h.value.status !== "DISPATCHED")) {
				A.value = !0, M.value = "";
				try {
					await $.transition(u.client, h.value.id, "complete"), O.value = !1, u.notify("success", "Trip marked as completed."), await ce();
				} catch (e) {
					M.value = e?.response?.data?.message || "Trip completion failed.";
				} finally {
					A.value = !1;
				}
			}
		}
		async function we() {
			await ce();
		}
		function Te(e) {
			return h.value?.stops.find((t) => t.legs.some((t) => t.id === e.current_leg_id));
		}
		function Ee(e) {
			return H.value.find((t) => t.id === e.current_leg_id);
		}
		function De(e) {
			let t = Ee(e), n = Te(e);
			return h.value?.status === "DISPATCHED" && !!t?.active && n?.stop_type === "DELIVERY";
		}
		function Oe(e) {
			De(e) && (T.value = Ee(e), S.value = !0);
		}
		async function ke(e) {
			if (!h.value || V.value) return;
			let t = "", n = "";
			if (e === "lr" && Y.value?.pdf_url ? (t = Y.value.pdf_url, n = `${Y.value.number}.pdf`) : e === "invoice" && X.value?.pdf_url ? (t = X.value.pdf_url, n = `${X.value.invoice_number}.pdf`) : e === "lorry" && N.value?.supplier?.pdf_url ? (t = N.value.supplier.pdf_url, n = `${N.value.supplier.lorry_receipt_number}.pdf`) : e === "pod" && Y.value?.pod_download_url ? (t = Y.value.pod_download_url, n = `${Y.value.number}-POD`) : e === "finance" && (t = `/api/v1/lr-receipts/trips/${h.value.id}/finance-report`, n = `${h.value.trip_number}-finance-report.pdf`), t) {
				V.value = e;
				try {
					await pt(u.client, t, n);
				} catch (e) {
					u.notify("error", e?.response?.data?.message || "The document could not be downloaded.");
				} finally {
					V.value = "";
				}
			}
		}
		return y(() => void ce()), (t, u) => {
			let f = E("BaseBreadcrumbItem"), m = E("BaseBreadcrumb"), v = E("BaseLrReturnBreadcrumb"), y = E("BaseButton"), C = E("BasePageHeader"), V = E("BaseCard"), H = E("BaseSpinner"), U = E("BasePdfPreview"), W = E("BaseActionBar"), ce = E("BasePage"), le = E("BaseModal");
			return h.value ? (x(), i("div", Xi, [
				c(ce, { class: "min-w-0" }, {
					default: I(() => [
						c(C, { title: h.value.trip_number }, o({
							default: I(() => [ee.value ? (x(), n(m, {
								key: 0,
								"back-to": ee.value,
								"back-label": "Back to Trip Board"
							}, {
								default: I(() => [c(f, {
									title: "Trip Board",
									to: ee.value
								}, null, 8, ["to"]), c(f, { title: h.value.trip_number }, null, 8, ["title"])]),
								_: 1
							}, 8, ["back-to"])) : (x(), n(v, {
								key: 1,
								title: h.value.trip_number
							}, {
								default: I(() => [c(m, null, {
									default: I(() => [c(f, {
										title: "Trips",
										to: "/admin/modules/lr-receipts/trips"
									})]),
									_: 1
								})]),
								_: 1
							}, 8, ["title"])), a("div", Zi, [c(J, {
								kind: "operation",
								status: h.value.status
							}, null, 8, ["status"])])]),
							_: 2
						}, [j(d) ? void 0 : {
							name: "actions",
							fn: I(() => [!K.value && Z.value ? (x(), n(y, {
								key: 0,
								variant: "primary",
								onClick: ye
							}, {
								default: I(() => [...u[7] ||= [s("Edit Trip", -1)]]),
								_: 1
							})) : K.value && h.value.status === "DISPATCHED" ? (x(), n(y, {
								key: 1,
								variant: "primary",
								onClick: xe
							}, {
								default: I(() => [...u[8] ||= [s("Complete Trip", -1)]]),
								_: 1
							})) : r("", !0), c(Ei, {
								"trip-number": h.value.trip_number,
								"can-add-lrs": ["PLANNED", "DISPATCHED"].includes(h.value.status),
								"can-deliver": !!Y.value && De(Y.value),
								"lr-pdf-url": Y.value?.pdf_url,
								"invoice-pdf-url": X.value?.pdf_url,
								"pod-download-url": Y.value?.pod_download_url,
								finance: N.value,
								onAddLrs: u[0] ||= (e) => b.value = !0,
								onDeliver: u[1] ||= (e) => Y.value && Oe(Y.value),
								onDownload: ke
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
						p.value ? (x(), i(e, { key: 0 }, [
							c(V, { class: "mt-4" }, {
								default: I(() => [u[12] ||= a("h2", { class: "mb-4 font-semibold text-section text-heading" }, "Transport Details", -1), a("dl", Qi, [
									a("div", null, [u[9] ||= a("dt", { class: "text-subtle" }, "From", -1), a("dd", $i, k(ae.value), 1)]),
									a("div", null, [u[10] ||= a("dt", { class: "text-subtle" }, "To", -1), a("dd", ea, k(oe.value), 1)]),
									a("div", ta, [u[11] ||= a("dt", { class: "text-subtle" }, "LR Number", -1), a("dd", na, k(se.value), 1)])
								])]),
								_: 1
							}),
							h.value.can_view_tracking ? (x(), n(Ji, {
								key: 0,
								trip: h.value,
								tracking: R.value,
								loading: z.value,
								error: B.value,
								"can-edit": Z.value,
								onRefresh: de,
								onEditTracking: be
							}, null, 8, [
								"trip",
								"tracking",
								"loading",
								"error",
								"can-edit"
							])) : r("", !0),
							h.value.hisabkitabb_available ? (x(), i(e, { key: 1 }, [c(ji, {
								"lr-number": Y.value?.number || null,
								"unbilled-count": te.value.length,
								"can-create-invoice": ne.value,
								"can-edit-lorry": re.value,
								"can-edit-lr": ie.value,
								onCreateInvoice: ge,
								onEditLorry: _e,
								onEditLr: ve
							}, null, 8, [
								"lr-number",
								"unbilled-count",
								"can-create-invoice",
								"can-edit-lorry",
								"can-edit-lr"
							]), a("div", ra, [F.value ? (x(), n(V, { key: 0 }, {
								default: I(() => [a("p", ia, k(F.value), 1), c(y, {
									variant: "white",
									size: "sm",
									class: "mt-3",
									onClick: ue
								}, {
									default: I(() => [...u[13] ||= [s("Retry", -1)]]),
									_: 1
								})]),
								_: 1
							})) : P.value && !N.value ? (x(), n(V, {
								key: 1,
								class: "flex justify-center py-12"
							}, {
								default: I(() => [c(H, { class: "size-7 text-subtle" })]),
								_: 1
							})) : N.value ? (x(), n(U, {
								key: `stacked-finance-${L.value}`,
								src: `/api/v1/lr-receipts/trips/${h.value.id}/finance-report`,
								title: `Trip Finance Report - ${h.value.trip_number}.pdf`
							}, null, 8, ["src", "title"])) : r("", !0)])], 64)) : r("", !0),
							_.value ? (x(), i("p", aa, k(_.value), 1)) : r("", !0),
							g.value.length ? (x(), i("div", oa, [(x(!0), i(e, null, w(g.value, (e) => (x(), i("div", { key: `stacked-lr-${e.id}` }, [a("p", sa, " LR #" + k(e.number) + " · " + k(e.from) + " → " + k(e.to), 1), e.pdf_url ? (x(), n(U, {
								key: 0,
								src: e.pdf_url,
								title: `LR Receipt - ${e.number}.pdf`
							}, null, 8, ["src", "title"])) : (x(), n(V, { key: 1 }, {
								default: I(() => [a("p", ca, "No LR Receipt PDF is available for " + k(e.number) + ".", 1)]),
								_: 2
							}, 1024))]))), 128))])) : (x(), n(V, {
								key: 4,
								class: "mt-4"
							}, {
								default: I(() => [...u[14] ||= [a("p", { class: "text-sm text-muted" }, "No LRs are currently assigned to this Trip.", -1)]]),
								_: 1
							}))
						], 64)) : (x(), i(e, { key: 1 }, [
							q.value ? (x(), n(Ji, {
								key: 0,
								trip: h.value,
								tracking: R.value,
								loading: z.value,
								error: B.value,
								"can-edit": Z.value,
								onRefresh: de,
								onEditTracking: be
							}, null, 8, [
								"trip",
								"tracking",
								"loading",
								"error",
								"can-edit"
							])) : !K.value && Y.value ? (x(), n(V, {
								key: 1,
								class: "mt-4"
							}, {
								default: I(() => [u[24] ||= a("h2", { class: "mb-4 font-semibold text-section text-heading" }, "Transport Details", -1), a("dl", la, [
									a("div", null, [u[15] ||= a("dt", { class: "text-subtle" }, "LR Number", -1), a("dd", ua, k(Y.value.number), 1)]),
									a("div", null, [u[16] ||= a("dt", { class: "text-subtle" }, "Trip Number", -1), a("dd", da, k(h.value.trip_number), 1)]),
									a("div", null, [u[17] ||= a("dt", { class: "text-subtle" }, "Consignor", -1), a("dd", fa, k(Y.value.consignor || "-"), 1)]),
									a("div", null, [u[18] ||= a("dt", { class: "text-subtle" }, "LR Date", -1), a("dd", pa, k(Y.value.date?.slice(0, 10) || "-"), 1)]),
									a("div", null, [u[19] ||= a("dt", { class: "text-subtle" }, "Truck Number", -1), a("dd", ma, k(h.value.vehicle_registration_number || "-"), 1)]),
									a("div", null, [u[20] ||= a("dt", { class: "text-subtle" }, "Consignee", -1), a("dd", ha, k(Y.value.consignee || "-"), 1)]),
									a("div", null, [u[21] ||= a("dt", { class: "text-subtle" }, "From Station", -1), a("dd", ga, k(Y.value.from), 1)]),
									a("div", null, [u[22] ||= a("dt", { class: "text-subtle" }, "To Station", -1), a("dd", _a, k(Y.value.to), 1)]),
									a("div", null, [u[23] ||= a("dt", { class: "text-subtle" }, "Driver", -1), a("dd", va, k(h.value.driver_name || "-"), 1)])
								])]),
								_: 1
							})) : !K.value && !q.value ? (x(), n(V, {
								key: 2,
								class: "mt-4"
							}, {
								default: I(() => [...u[25] ||= [a("p", { class: "text-sm text-muted" }, "No LRs are currently assigned to this Trip.", -1)]]),
								_: 1
							})) : r("", !0),
							K.value ? (x(), n(ji, {
								key: 3,
								"lr-number": Y.value?.number || null,
								"unbilled-count": te.value.length,
								"can-create-invoice": ne.value,
								"can-edit-lorry": re.value,
								"can-edit-lr": ie.value,
								onCreateInvoice: ge,
								onEditLorry: _e,
								onEditLr: ve
							}, null, 8, [
								"lr-number",
								"unbilled-count",
								"can-create-invoice",
								"can-edit-lorry",
								"can-edit-lr"
							])) : r("", !0),
							_.value ? (x(), i("p", ya, k(_.value), 1)) : r("", !0),
							K.value ? (x(), i("div", ba, [F.value ? (x(), n(V, { key: 0 }, {
								default: I(() => [a("p", xa, k(F.value), 1), c(y, {
									variant: "white",
									size: "sm",
									class: "mt-3",
									onClick: ue
								}, {
									default: I(() => [...u[26] ||= [s("Retry", -1)]]),
									_: 1
								})]),
								_: 1
							})) : P.value && !N.value ? (x(), n(V, {
								key: 1,
								class: "flex justify-center py-12"
							}, {
								default: I(() => [c(H, { class: "size-7 text-subtle" })]),
								_: 1
							})) : N.value ? (x(), n(U, {
								key: `finance-${L.value}`,
								src: `/api/v1/lr-receipts/trips/${h.value.id}/finance-report`,
								title: `Trip Finance Report - ${h.value.trip_number}.pdf`
							}, null, 8, ["src", "title"])) : (x(), n(V, { key: 3 }, {
								default: I(() => [...u[27] ||= [a("p", { class: "text-sm text-muted" }, "Financial details are not available.", -1)]]),
								_: 1
							}))])) : !q.value && Y.value ? (x(), i("div", Sa, [Y.value.pdf_url ? (x(), n(U, {
								key: Y.value.id,
								src: Y.value.pdf_url,
								title: `LR Receipt - ${Y.value.number}.pdf`
							}, null, 8, ["src", "title"])) : (x(), n(V, { key: 1 }, {
								default: I(() => [...u[28] ||= [a("p", { class: "text-sm text-muted" }, "No LR Receipt PDF is available.", -1)]]),
								_: 1
							}))])) : r("", !0)
						], 64)),
						c(W, null, {
							default: I(() => [
								Z.value && (p.value || !K.value) ? (x(), n(y, {
									key: 0,
									variant: "primary",
									class: "flex-1",
									onClick: ye
								}, {
									default: I(() => [...u[29] ||= [s("Edit Trip", -1)]]),
									_: 1
								})) : r("", !0),
								h.value.status === "DISPATCHED" && (p.value || K.value) ? (x(), n(y, {
									key: 1,
									variant: "primary",
									class: "flex-1",
									onClick: xe
								}, {
									default: I(() => [...u[30] ||= [s("Complete Trip", -1)]]),
									_: 1
								})) : r("", !0),
								c(Ei, {
									"trip-number": h.value.trip_number,
									"can-add-lrs": ["PLANNED", "DISPATCHED"].includes(h.value.status),
									"can-deliver": !!Y.value && De(Y.value),
									"lr-pdf-url": Y.value?.pdf_url,
									"invoice-pdf-url": X.value?.pdf_url,
									"pod-download-url": Y.value?.pod_download_url,
									finance: N.value,
									onAddLrs: u[2] ||= (e) => b.value = !0,
									onDeliver: u[3] ||= (e) => Y.value && Oe(Y.value),
									onDownload: ke
								}, null, 8, [
									"trip-number",
									"can-add-lrs",
									"can-deliver",
									"lr-pdf-url",
									"invoice-pdf-url",
									"pod-download-url",
									"finance"
								])
							]),
							_: 1
						})
					]),
					_: 1
				}),
				c(wi, {
					trip: h.value,
					cards: g.value,
					"selected-id": K.value || q.value ? null : G.value,
					tracking: R.value,
					"tracking-available": !!h.value.can_view_tracking,
					"tracking-selected": q.value,
					finance: N.value,
					"finance-selected": K.value,
					onSelect: fe,
					onSelectTracking: pe,
					onSelectFinance: me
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
				c(Cr, {
					show: b.value,
					trip: h.value,
					client: l.client,
					onClose: u[4] ||= (e) => b.value = !1,
					onSaved: we
				}, null, 8, [
					"show",
					"trip",
					"client"
				]),
				c(vr, {
					show: S.value,
					leg: T.value,
					client: l.client,
					onClose: u[5] ||= (e) => S.value = !1,
					onSaved: we
				}, null, 8, [
					"show",
					"leg",
					"client"
				]),
				c(zr, {
					show: D.value,
					"unbilled-lrs": te.value,
					onClose: u[6] ||= (e) => D.value = !1,
					onProceed: Q
				}, null, 8, ["show", "unbilled-lrs"]),
				c(le, {
					show: O.value,
					closable: "",
					onClose: Se
				}, {
					header: I(() => [s("Complete " + k(h.value.trip_number), 1)]),
					default: I(() => [a("div", Ca, [
						u[33] ||= a("p", { class: "text-sm text-muted" }, "Complete this Trip after every active LR leg has a final delivery or exception outcome. POD and financial settlement remain independent.", -1),
						M.value ? (x(), i("p", wa, k(M.value), 1)) : r("", !0),
						a("div", Ta, [c(y, {
							variant: "primary-outline",
							disabled: A.value,
							onClick: Se
						}, {
							default: I(() => [...u[31] ||= [s("Cancel", -1)]]),
							_: 1
						}, 8, ["disabled"]), c(y, {
							variant: "primary",
							loading: A.value,
							onClick: Ce
						}, {
							default: I(() => [...u[32] ||= [s("Complete Trip", -1)]]),
							_: 1
						}, 8, ["loading"])])
					])]),
					_: 1
				}, 8, ["show"])
			])) : _.value ? (x(), i("p", Ea, k(_.value), 1)) : r("", !0);
		};
	}
});
function Oa(e, t) {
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
function ka(e) {
	let t = Oa(e, En), n = [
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
			component: mr,
			ability: "lr-receipts:manage-trips",
			title: "New Trip"
		},
		{
			id: "trip-edit",
			path: "trips/:id/edit",
			component: mr,
			ability: "lr-receipts:manage-trips",
			title: "Edit Trip"
		},
		{
			id: "trip-detail",
			path: "trips/:id",
			component: Da,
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
		component: Oa(e, t.component),
		meta: {
			ability: t.ability,
			title: t.title
		}
	}));
}
//#endregion
//#region resources/js/init.ts
window.InvoiceShelf.booting((e, t, n) => {
	n.addMessages({ en: V }), ka(n);
});
//#endregion
