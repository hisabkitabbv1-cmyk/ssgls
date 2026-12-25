const e = window.__invoiceshelf_vue, { Fragment: t, Text: n, computed: r, createBlock: i, createCommentVNode: a, createElementBlock: o, createElementVNode: s, createTextVNode: c, createVNode: l, defineComponent: u, h: d, inject: f, mergeModels: p, nextTick: m, normalizeClass: h, onBeforeUnmount: g, onMounted: _, onUnmounted: v, openBlock: y, reactive: b, ref: x, renderList: S, resolveComponent: C, shallowRef: w, toDisplayString: T, useModel: E, vModelSelect: ee, vModelText: D, watch: O, withCtx: k, withDirectives: A, withKeys: j, withModifiers: te } = window.__invoiceshelf_vue;
//#region resources/js/support/messages.ts
function M(e) {
    return e;
}
//#endregion
//#region resources/js/messages.ts
var N = M({
    lr_dispatch: {
        search: "Search by LR number, party, lorry number or invoice",
        search_placeholder: "LR number, party, lorry number or invoice",
        title: "Dispatch Board",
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
        load_failed: "Could not load the dispatch board",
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
            board: "Dispatch",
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
});
//#endregion
//#region node_modules/.pnpm/@intlify+shared@11.3.0/node_modules/@intlify/shared/dist/shared.mjs
function P(e, t) {
    typeof console < "u" && (console.warn("[intlify] " + e), t && console.warn(t.stack));
}
var ne = typeof window < "u", F = (e, t = !1) => t ? Symbol.for(e) : Symbol(e), I = (e, t, n) => re({
    l: e,
    k: t,
    s: n
}), re = (e) => JSON.stringify(e).replace(/\u2028/g, "\\u2028").replace(/\u2029/g, "\\u2029").replace(/\u0027/g, "\\u0027"), L = (e) => typeof e == "number" && isFinite(e), ie = (e) => de(e) === "[object Date]", ae = (e) => de(e) === "[object RegExp]", R = (e) => Y(e) && Object.keys(e).length === 0, z = Object.assign, oe = Object.create, B = (e = null) => oe(e);
function V(e) {
    return e.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&apos;").replace(/\//g, "&#x2F;").replace(/=/g, "&#x3D;");
}
function se(e) {
    return e.replace(/&(?![a-zA-Z0-9#]{2,6};)/g, "&amp;").replace(/"/g, "&quot;").replace(/'/g, "&apos;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
}
function ce(e) {
    return e = e.replace(/(\w+)\s*=\s*"([^"]*)"/g, (e, t, n) => `${t}="${se(n)}"`), e = e.replace(/(\w+)\s*=\s*'([^']*)'/g, (e, t, n) => `${t}='${se(n)}'`), /\s*on\w+\s*=\s*["']?[^"'>]+["']?/gi.test(e) && (e = e.replace(/(\s+)(on)(\w+\s*=)/gi, "$1&#111;n$3")), [/(\s+(?:href|src|action|formaction)\s*=\s*["']?)\s*javascript:/gi, /(style\s*=\s*["'][^"']*url\s*\(\s*)javascript:/gi].forEach((t) => {
        e = e.replace(t, "$1javascript&#58;");
    }), e;
}
var H = Object.prototype.hasOwnProperty;
function U(e, t) {
    return H.call(e, t);
}
var W = Array.isArray, G = (e) => typeof e == "function", K = (e) => typeof e == "string", q = (e) => typeof e == "boolean", J = (e) => typeof e == "object" && !!e, le = (e) => J(e) && G(e.then) && G(e.catch), ue = Object.prototype.toString, de = (e) => ue.call(e), Y = (e) => de(e) === "[object Object]", fe = (e) => e == null ? "" : W(e) || Y(e) && e.toString === ue ? JSON.stringify(e, null, 2) : String(e);
function pe(e, t = "") {
    return e.reduce((e, n, r) => r === 0 ? e + n : e + t + n, "");
}
var me = (e) => !J(e) || W(e);
function he(e, t) {
    if (me(e) || me(t)) throw Error("Invalid value");
    let n = [{
        src: e,
        des: t
    }];
    for (; n.length;) {
        let { src: e, des: t } = n.pop();
        Object.keys(e).forEach((r) => {
            r !== "__proto__" && (J(e[r]) && !J(t[r]) && (t[r] = Array.isArray(e[r]) ? [] : B()), me(t[r]) || me(e[r]) ? t[r] = e[r] : n.push({
                src: e[r],
                des: t[r]
            }));
        });
    }
}
//#endregion
//#region node_modules/.pnpm/@intlify+message-compiler@11.3.0/node_modules/@intlify/message-compiler/dist/message-compiler.mjs
function ge(e, t, n) {
    return {
        line: e,
        column: t,
        offset: n
    };
}
function _e(e, t, n) {
    let r = {
        start: e,
        end: t
    };
    return n != null && (r.source = n), r;
}
var X = {
    EXPECTED_TOKEN: 1,
    INVALID_TOKEN_IN_PLACEHOLDER: 2,
    UNTERMINATED_SINGLE_QUOTE_IN_PLACEHOLDER: 3,
    UNKNOWN_ESCAPE_SEQUENCE: 4,
    INVALID_UNICODE_ESCAPE_SEQUENCE: 5,
    UNBALANCED_CLOSING_BRACE: 6,
    UNTERMINATED_CLOSING_BRACE: 7,
    EMPTY_PLACEHOLDER: 8,
    NOT_ALLOW_NEST_PLACEHOLDER: 9,
    INVALID_LINKED_FORMAT: 10,
    MUST_HAVE_MESSAGES_IN_PLURAL: 11,
    UNEXPECTED_EMPTY_LINKED_MODIFIER: 12,
    UNEXPECTED_EMPTY_LINKED_KEY: 13,
    UNEXPECTED_LEXICAL_ANALYSIS: 14,
    UNHANDLED_CODEGEN_NODE_TYPE: 15,
    UNHANDLED_MINIFIER_NODE_TYPE: 16
};
X.EXPECTED_TOKEN, X.INVALID_TOKEN_IN_PLACEHOLDER, X.UNTERMINATED_SINGLE_QUOTE_IN_PLACEHOLDER, X.UNKNOWN_ESCAPE_SEQUENCE, X.INVALID_UNICODE_ESCAPE_SEQUENCE, X.UNBALANCED_CLOSING_BRACE, X.UNTERMINATED_CLOSING_BRACE, X.EMPTY_PLACEHOLDER, X.NOT_ALLOW_NEST_PLACEHOLDER, X.INVALID_LINKED_FORMAT, X.MUST_HAVE_MESSAGES_IN_PLURAL, X.UNEXPECTED_EMPTY_LINKED_MODIFIER, X.UNEXPECTED_EMPTY_LINKED_KEY, X.UNEXPECTED_LEXICAL_ANALYSIS, X.UNHANDLED_CODEGEN_NODE_TYPE, X.UNHANDLED_MINIFIER_NODE_TYPE;
function ve(e, t, n = {}) {
    let { domain: r, messages: i, args: a } = n, o = SyntaxError(String(e));
    return o.code = e, t && (o.location = t), o.domain = r, o;
}
function ye(e) {
    throw e;
}
var be = " ", xe = "\r", Z = "\n", Se = "\u2028", Ce = "\u2029";
function we(e) {
    let t = e, n = 0, r = 1, i = 1, a = 0, o = (e) => t[e] === xe && t[e + 1] === Z, s = (e) => t[e] === Z, c = (e) => t[e] === Ce, l = (e) => t[e] === Se, u = (e) => o(e) || s(e) || c(e) || l(e), d = () => n, f = () => r, p = () => i, m = () => a, h = (e) => o(e) || c(e) || l(e) ? Z : t[e], g = () => h(n), _ = () => h(n + a);
    function v() {
        return a = 0, u(n) && (r++, i = 0), o(n) && n++, n++, i++, t[n];
    }
    function y() {
        return o(n + a) && a++, a++, t[n + a];
    }
    function b() {
        n = 0, r = 1, i = 1, a = 0;
    }
    function x(e = 0) {
        a = e;
    }
    function S() {
        let e = n + a;
        for (; e !== n;) v();
        a = 0;
    }
    return {
        index: d,
        line: f,
        column: p,
        peekOffset: m,
        charAt: h,
        currentChar: g,
        currentPeek: _,
        next: v,
        peek: y,
        reset: b,
        resetPeek: x,
        skipToPeek: S
    };
}
var Te = void 0, Ee = "'", De = "tokenizer";
function Oe(e, t = {}) {
    let n = t.location !== !1, r = we(e), i = () => r.index(), a = () => ge(r.line(), r.column(), r.index()), o = a(), s = i(), c = {
        currentType: 13,
        offset: s,
        startLoc: o,
        endLoc: o,
        lastType: 13,
        lastOffset: s,
        lastStartLoc: o,
        lastEndLoc: o,
        braceNest: 0,
        inLinked: !1,
        text: ""
    }, l = () => c, { onError: u } = t;
    function d(e, t, r, ...i) {
        let a = l();
        t.column += r, t.offset += r, u && u(ve(e, n ? _e(a.startLoc, t) : null, {
            domain: De,
            args: i
        }));
    }
    function f(e, t, r) {
        e.endLoc = a(), e.currentType = t;
        let i = { type: t };
        return n && (i.loc = _e(e.startLoc, e.endLoc)), r != null && (i.value = r), i;
    }
    let p = (e) => f(e, 13);
    function m(e, t) {
        return e.currentChar() === t ? (e.next(), t) : (d(X.EXPECTED_TOKEN, a(), 0, t), "");
    }
    function h(e) {
        let t = "";
        for (; e.currentPeek() === be || e.currentPeek() === Z;) t += e.currentPeek(), e.peek();
        return t;
    }
    function g(e) {
        let t = h(e);
        return e.skipToPeek(), t;
    }
    function _(e) {
        if (e === Te) return !1;
        let t = e.charCodeAt(0);
        return t >= 97 && t <= 122 || t >= 65 && t <= 90 || t === 95;
    }
    function v(e) {
        if (e === Te) return !1;
        let t = e.charCodeAt(0);
        return t >= 48 && t <= 57;
    }
    function y(e, t) {
        let { currentType: n } = t;
        if (n !== 2) return !1;
        h(e);
        let r = _(e.currentPeek());
        return e.resetPeek(), r;
    }
    function b(e, t) {
        let { currentType: n } = t;
        if (n !== 2) return !1;
        h(e);
        let r = v(e.currentPeek() === "-" ? e.peek() : e.currentPeek());
        return e.resetPeek(), r;
    }
    function x(e, t) {
        let { currentType: n } = t;
        if (n !== 2) return !1;
        h(e);
        let r = e.currentPeek() === Ee;
        return e.resetPeek(), r;
    }
    function S(e, t) {
        let { currentType: n } = t;
        if (n !== 7) return !1;
        h(e);
        let r = e.currentPeek() === ".";
        return e.resetPeek(), r;
    }
    function C(e, t) {
        let { currentType: n } = t;
        if (n !== 8) return !1;
        h(e);
        let r = _(e.currentPeek());
        return e.resetPeek(), r;
    }
    function w(e, t) {
        let { currentType: n } = t;
        if (!(n === 7 || n === 11)) return !1;
        h(e);
        let r = e.currentPeek() === ":";
        return e.resetPeek(), r;
    }
    function T(e, t) {
        let { currentType: n } = t;
        if (n !== 9) return !1;
        let r = () => {
            let t = e.currentPeek();
            return t === "{" ? _(e.peek()) : t === "@" || t === "|" || t === ":" || t === "." || t === be || !t ? !1 : t === Z ? (e.peek(), r()) : ee(e, !1);
        }, i = r();
        return e.resetPeek(), i;
    }
    function E(e) {
        h(e);
        let t = e.currentPeek() === "|";
        return e.resetPeek(), t;
    }
    function ee(e, t = !0) {
        let n = (t = !1, r = "") => {
            let i = e.currentPeek();
            return i === "{" || i === "@" || !i ? t : i === "|" ? !(r === be || r === Z) : i === be ? (e.peek(), n(!0, be)) : i === Z ? (e.peek(), n(!0, Z)) : !0;
        }, r = n();
        return t && e.resetPeek(), r;
    }
    function D(e, t) {
        let n = e.currentChar();
        return n === Te ? Te : t(n) ? (e.next(), n) : null;
    }
    function O(e) {
        let t = e.charCodeAt(0);
        return t >= 97 && t <= 122 || t >= 65 && t <= 90 || t >= 48 && t <= 57 || t === 95 || t === 36;
    }
    function k(e) {
        return D(e, O);
    }
    function A(e) {
        let t = e.charCodeAt(0);
        return t >= 97 && t <= 122 || t >= 65 && t <= 90 || t >= 48 && t <= 57 || t === 95 || t === 36 || t === 45;
    }
    function j(e) {
        return D(e, A);
    }
    function te(e) {
        let t = e.charCodeAt(0);
        return t >= 48 && t <= 57;
    }
    function M(e) {
        return D(e, te);
    }
    function N(e) {
        let t = e.charCodeAt(0);
        return t >= 48 && t <= 57 || t >= 65 && t <= 70 || t >= 97 && t <= 102;
    }
    function P(e) {
        return D(e, N);
    }
    function ne(e) {
        let t = "", n = "";
        for (; t = M(e);) n += t;
        return n;
    }
    function F(e) {
        let t = "";
        for (;;) {
            let n = e.currentChar();
            if (n === "\\") {
                let r = e.peek();
                r === "{" || r === "}" || r === "@" || r === "|" || r === "\\" ? (t += n + r, e.next(), e.next()) : (e.resetPeek(), t += n, e.next());
            } else if (n === "{" || n === "}" || n === "@" || n === "|" || !n) break;
            else if (n === be || n === Z) if (ee(e)) t += n, e.next();
            else if (E(e)) break;
            else t += n, e.next();
            else t += n, e.next();
        }
        return t;
    }
    function I(e) {
        g(e);
        let t = "", n = "";
        for (; t = j(e);) n += t;
        let r = e.currentChar();
        if (r && r !== "}" && r !== Te && r !== be && r !== Z && r !== "　") {
            let t = oe(e);
            return d(X.INVALID_TOKEN_IN_PLACEHOLDER, a(), 0, n + t), n + t;
        }
        return e.currentChar() === Te && d(X.UNTERMINATED_CLOSING_BRACE, a(), 0), n;
    }
    function re(e) {
        g(e);
        let t = "";
        return e.currentChar() === "-" ? (e.next(), t += `-${ne(e)}`) : t += ne(e), e.currentChar() === Te && d(X.UNTERMINATED_CLOSING_BRACE, a(), 0), t;
    }
    function L(e) {
        return e !== Ee && e !== Z;
    }
    function ie(e) {
        g(e), m(e, "'");
        let t = "", n = "";
        for (; t = D(e, L);) t === "\\" ? n += ae(e) : n += t;
        let r = e.currentChar();
        return r === Z || r === Te ? (d(X.UNTERMINATED_SINGLE_QUOTE_IN_PLACEHOLDER, a(), 0), r === Z && (e.next(), m(e, "'")), n) : (m(e, "'"), n);
    }
    function ae(e) {
        let t = e.currentChar();
        switch (t) {
            case "\\":
            case "'": return e.next(), `\\${t}`;
            case "u": return R(e, t, 4);
            case "U": return R(e, t, 6);
            default: return d(X.UNKNOWN_ESCAPE_SEQUENCE, a(), 0, t), "";
        }
    }
    function R(e, t, n) {
        m(e, t);
        let r = "";
        for (let i = 0; i < n; i++) {
            let n = P(e);
            if (!n) {
                d(X.INVALID_UNICODE_ESCAPE_SEQUENCE, a(), 0, `\\${t}${r}${e.currentChar()}`);
                break;
            }
            r += n;
        }
        return `\\${t}${r}`;
    }
    function z(e) {
        return e !== "{" && e !== "}" && e !== be && e !== Z;
    }
    function oe(e) {
        g(e);
        let t = "", n = "";
        for (; t = D(e, z);) n += t;
        return n;
    }
    function B(e) {
        let t = "", n = "";
        for (; t = k(e);) n += t;
        return n;
    }
    function V(e) {
        let t = (n) => {
            let r = e.currentChar();
            return r === "{" || r === "@" || r === "|" || r === "(" || r === ")" || !r || r === be ? n : (n += r, e.next(), t(n));
        };
        return t("");
    }
    function se(e) {
        g(e);
        let t = m(e, "|");
        return g(e), t;
    }
    function ce(e, t) {
        let n = null;
        switch (e.currentChar()) {
            case "{": return t.braceNest >= 1 && d(X.NOT_ALLOW_NEST_PLACEHOLDER, a(), 0), e.next(), n = f(t, 2, "{"), g(e), t.braceNest++, n;
            case "}": return t.braceNest > 0 && t.currentType === 2 && d(X.EMPTY_PLACEHOLDER, a(), 0), e.next(), n = f(t, 3, "}"), t.braceNest--, t.braceNest > 0 && g(e), t.inLinked && t.braceNest === 0 && (t.inLinked = !1), n;
            case "@": return t.braceNest > 0 && d(X.UNTERMINATED_CLOSING_BRACE, a(), 0), n = H(e, t) || p(t), t.braceNest = 0, n;
            default: {
                let r = !0, i = !0, o = !0;
                if (E(e)) return t.braceNest > 0 && d(X.UNTERMINATED_CLOSING_BRACE, a(), 0), n = f(t, 1, se(e)), t.braceNest = 0, t.inLinked = !1, n;
                if (t.braceNest > 0 && (t.currentType === 4 || t.currentType === 5 || t.currentType === 6)) return d(X.UNTERMINATED_CLOSING_BRACE, a(), 0), t.braceNest = 0, U(e, t);
                if (r = y(e, t)) return n = f(t, 4, I(e)), g(e), n;
                if (i = b(e, t)) return n = f(t, 5, re(e)), g(e), n;
                if (o = x(e, t)) return n = f(t, 6, ie(e)), g(e), n;
                if (!r && !i && !o) return n = f(t, 12, oe(e)), d(X.INVALID_TOKEN_IN_PLACEHOLDER, a(), 0, n.value), g(e), n;
                break;
            }
        }
        return n;
    }
    function H(e, t) {
        let { currentType: n } = t, r = null, i = e.currentChar();
        switch ((n === 7 || n === 8 || n === 11 || n === 9) && (i === Z || i === be) && d(X.INVALID_LINKED_FORMAT, a(), 0), i) {
            case "@": return e.next(), r = f(t, 7, "@"), t.inLinked = !0, r;
            case ".": return g(e), e.next(), f(t, 8, ".");
            case ":": return g(e), e.next(), f(t, 9, ":");
            default: return E(e) ? (r = f(t, 1, se(e)), t.braceNest = 0, t.inLinked = !1, r) : S(e, t) || w(e, t) ? (g(e), H(e, t)) : C(e, t) ? (g(e), f(t, 11, B(e))) : T(e, t) ? (g(e), i === "{" ? ce(e, t) || r : f(t, 10, V(e))) : (n === 7 && d(X.INVALID_LINKED_FORMAT, a(), 0), t.braceNest = 0, t.inLinked = !1, U(e, t));
        }
    }
    function U(e, t) {
        let n = { type: 13 };
        if (t.braceNest > 0) return ce(e, t) || p(t);
        if (t.inLinked) return H(e, t) || p(t);
        switch (e.currentChar()) {
            case "{": return ce(e, t) || p(t);
            case "}": return d(X.UNBALANCED_CLOSING_BRACE, a(), 0), e.next(), f(t, 3, "}");
            case "@": return H(e, t) || p(t);
            default:
                if (E(e)) return n = f(t, 1, se(e)), t.braceNest = 0, t.inLinked = !1, n;
                if (ee(e)) return f(t, 0, F(e));
                break;
        }
        return n;
    }
    function W() {
        let { currentType: e, offset: t, startLoc: n, endLoc: o } = c;
        return c.lastType = e, c.lastOffset = t, c.lastStartLoc = n, c.lastEndLoc = o, c.offset = i(), c.startLoc = a(), r.currentChar() === Te ? f(c, 13) : U(r, c);
    }
    return {
        nextToken: W,
        currentOffset: i,
        currentPosition: a,
        context: l
    };
}
var ke = "parser", Ae = /(?:\\\\|\\'|\\u([0-9a-fA-F]{4})|\\U([0-9a-fA-F]{6}))/g, je = /\\([\\@{}|])/g;
function Me(e, t) {
    return t;
}
function Ne(e, t, n) {
    switch (e) {
        case "\\\\": return "\\";
        case "\\'": return "'";
        default: {
            let e = parseInt(t || n, 16);
            return e <= 55295 || e >= 57344 ? String.fromCodePoint(e) : "�";
        }
    }
}
function Pe(e = {}) {
    let t = e.location !== !1, { onError: n } = e;
    function r(e, r, i, a, ...o) {
        let s = e.currentPosition();
        s.offset += a, s.column += a, n && n(ve(r, t ? _e(i, s) : null, {
            domain: ke,
            args: o
        }));
    }
    function i(e, n, r) {
        let i = { type: e };
        return t && (i.start = n, i.end = n, i.loc = {
            start: r,
            end: r
        }), i;
    }
    function a(e, n, r, i) {
        t && (e.end = n, e.loc && (e.loc.end = r));
    }
    function o(e, t) {
        let n = e.context(), r = i(3, n.offset, n.startLoc);
        return r.value = t.replace(je, Me), a(r, e.currentOffset(), e.currentPosition()), r;
    }
    function s(e, t) {
        let { lastOffset: n, lastStartLoc: r } = e.context(), o = i(5, n, r);
        return o.index = parseInt(t, 10), e.nextToken(), a(o, e.currentOffset(), e.currentPosition()), o;
    }
    function c(e, t) {
        let { lastOffset: n, lastStartLoc: r } = e.context(), o = i(4, n, r);
        return o.key = t, e.nextToken(), a(o, e.currentOffset(), e.currentPosition()), o;
    }
    function l(e, t) {
        let { lastOffset: n, lastStartLoc: r } = e.context(), o = i(9, n, r);
        return o.value = t.replace(Ae, Ne), e.nextToken(), a(o, e.currentOffset(), e.currentPosition()), o;
    }
    function u(e) {
        let t = e.nextToken(), n = e.context(), { lastOffset: o, lastStartLoc: s } = n, c = i(8, o, s);
        return t.type === 11 ? (t.value ?? r(e, X.UNEXPECTED_LEXICAL_ANALYSIS, n.lastStartLoc, 0, Fe(t)), c.value = t.value || "", a(c, e.currentOffset(), e.currentPosition()), { node: c }) : (r(e, X.UNEXPECTED_EMPTY_LINKED_MODIFIER, n.lastStartLoc, 0), c.value = "", a(c, o, s), {
            nextConsumeToken: t,
            node: c
        });
    }
    function d(e, t) {
        let n = e.context(), r = i(7, n.offset, n.startLoc);
        return r.value = t, a(r, e.currentOffset(), e.currentPosition()), r;
    }
    function f(e) {
        let t = e.context(), n = i(6, t.offset, t.startLoc), o = e.nextToken();
        if (o.type === 8) {
            let t = u(e);
            n.modifier = t.node, o = t.nextConsumeToken || e.nextToken();
        }
        switch (o.type !== 9 && r(e, X.UNEXPECTED_LEXICAL_ANALYSIS, t.lastStartLoc, 0, Fe(o)), o = e.nextToken(), o.type === 2 && (o = e.nextToken()), o.type) {
            case 10:
                o.value ?? r(e, X.UNEXPECTED_LEXICAL_ANALYSIS, t.lastStartLoc, 0, Fe(o)), n.key = d(e, o.value || "");
                break;
            case 4:
                o.value ?? r(e, X.UNEXPECTED_LEXICAL_ANALYSIS, t.lastStartLoc, 0, Fe(o)), n.key = c(e, o.value || "");
                break;
            case 5:
                o.value ?? r(e, X.UNEXPECTED_LEXICAL_ANALYSIS, t.lastStartLoc, 0, Fe(o)), n.key = s(e, o.value || "");
                break;
            case 6:
                o.value ?? r(e, X.UNEXPECTED_LEXICAL_ANALYSIS, t.lastStartLoc, 0, Fe(o)), n.key = l(e, o.value || "");
                break;
            default: {
                r(e, X.UNEXPECTED_EMPTY_LINKED_KEY, t.lastStartLoc, 0);
                let s = e.context(), c = i(7, s.offset, s.startLoc);
                return c.value = "", a(c, s.offset, s.startLoc), n.key = c, a(n, s.offset, s.startLoc), {
                    nextConsumeToken: o,
                    node: n
                };
            }
        }
        return a(n, e.currentOffset(), e.currentPosition()), { node: n };
    }
    function p(e) {
        let t = e.context(), n = i(2, t.currentType === 1 ? e.currentOffset() : t.offset, t.currentType === 1 ? t.endLoc : t.startLoc);
        n.items = [];
        let u = null;
        do {
            let i = u || e.nextToken();
            switch (u = null, i.type) {
                case 0:
                    i.value ?? r(e, X.UNEXPECTED_LEXICAL_ANALYSIS, t.lastStartLoc, 0, Fe(i)), n.items.push(o(e, i.value || ""));
                    break;
                case 5:
                    i.value ?? r(e, X.UNEXPECTED_LEXICAL_ANALYSIS, t.lastStartLoc, 0, Fe(i)), n.items.push(s(e, i.value || ""));
                    break;
                case 4:
                    i.value ?? r(e, X.UNEXPECTED_LEXICAL_ANALYSIS, t.lastStartLoc, 0, Fe(i)), n.items.push(c(e, i.value || ""));
                    break;
                case 6:
                    i.value ?? r(e, X.UNEXPECTED_LEXICAL_ANALYSIS, t.lastStartLoc, 0, Fe(i)), n.items.push(l(e, i.value || ""));
                    break;
                case 7: {
                    let t = f(e);
                    n.items.push(t.node), u = t.nextConsumeToken || null;
                    break;
                }
            }
        } while (t.currentType !== 13 && t.currentType !== 1);
        return a(n, t.currentType === 1 ? t.lastOffset : e.currentOffset(), t.currentType === 1 ? t.lastEndLoc : e.currentPosition()), n;
    }
    function m(e, t, n, o) {
        let s = e.context(), c = o.items.length === 0, l = i(1, t, n);
        l.cases = [], l.cases.push(o);
        do {
            let t = p(e);
            c ||= t.items.length === 0, l.cases.push(t);
        } while (s.currentType !== 13);
        return c && r(e, X.MUST_HAVE_MESSAGES_IN_PLURAL, n, 0), a(l, e.currentOffset(), e.currentPosition()), l;
    }
    function h(e) {
        let t = e.context(), { offset: n, startLoc: r } = t, i = p(e);
        return t.currentType === 13 ? i : m(e, n, r, i);
    }
    function g(n) {
        let o = Oe(n, z({}, e)), s = o.context(), c = i(0, s.offset, s.startLoc);
        return t && c.loc && (c.loc.source = n), c.body = h(o), e.onCacheKey && (c.cacheKey = e.onCacheKey(n)), s.currentType !== 13 && r(o, X.UNEXPECTED_LEXICAL_ANALYSIS, s.lastStartLoc, 0, n[s.offset] || ""), a(c, o.currentOffset(), o.currentPosition()), c;
    }
    return { parse: g };
}
function Fe(e) {
    if (e.type === 13) return "EOF";
    let t = (e.value || "").replace(/\r?\n/gu, "\\n");
    return t.length > 10 ? t.slice(0, 9) + "…" : t;
}
function Ie(e, t = {}) {
    let n = {
        ast: e,
        helpers: /* @__PURE__ */ new Set()
    };
    return {
        context: () => n,
        helper: (e) => (n.helpers.add(e), e)
    };
}
function Le(e, t) {
    for (let n = 0; n < e.length; n++) Re(e[n], t);
}
function Re(e, t) {
    switch (e.type) {
        case 1:
            Le(e.cases, t), t.helper("plural");
            break;
        case 2:
            Le(e.items, t);
            break;
        case 6:
            Re(e.key, t), t.helper("linked"), t.helper("type");
            break;
        case 5:
            t.helper("interpolate"), t.helper("list");
            break;
        case 4:
            t.helper("interpolate"), t.helper("named");
            break;
    }
}
function ze(e, t = {}) {
    let n = Ie(e);
    n.helper("normalize"), e.body && Re(e.body, n);
    let r = n.context();
    e.helpers = Array.from(r.helpers);
}
function Be(e) {
    let t = e.body;
    return t.type === 2 ? Ve(t) : t.cases.forEach((e) => Ve(e)), e;
}
function Ve(e) {
    if (e.items.length === 1) {
        let t = e.items[0];
        (t.type === 3 || t.type === 9) && (e.static = t.value, delete t.value);
    } else {
        let t = [];
        for (let n = 0; n < e.items.length; n++) {
            let r = e.items[n];
            if (!(r.type === 3 || r.type === 9) || r.value == null) break;
            t.push(r.value);
        }
        if (t.length === e.items.length) {
            e.static = pe(t);
            for (let t = 0; t < e.items.length; t++) {
                let n = e.items[t];
                (n.type === 3 || n.type === 9) && delete n.value;
            }
        }
    }
}
function He(e) {
    switch (e.t = e.type, e.type) {
        case 0: {
            let t = e;
            He(t.body), t.b = t.body, delete t.body;
            break;
        }
        case 1: {
            let t = e, n = t.cases;
            for (let e = 0; e < n.length; e++) He(n[e]);
            t.c = n, delete t.cases;
            break;
        }
        case 2: {
            let t = e, n = t.items;
            for (let e = 0; e < n.length; e++) He(n[e]);
            t.i = n, delete t.items, t.static && (t.s = t.static, delete t.static);
            break;
        }
        case 3:
        case 9:
        case 8:
        case 7: {
            let t = e;
            t.value && (t.v = t.value, delete t.value);
            break;
        }
        case 6: {
            let t = e;
            He(t.key), t.k = t.key, delete t.key, t.modifier && (He(t.modifier), t.m = t.modifier, delete t.modifier);
            break;
        }
        case 5: {
            let t = e;
            t.i = t.index, delete t.index;
            break;
        }
        case 4: {
            let t = e;
            t.k = t.key, delete t.key;
            break;
        }
        default:
    }
    delete e.type;
}
function Ue(e, t) {
    let { sourceMap: n, filename: r, breakLineCode: i, needIndent: a } = t, o = t.location !== !1, s = {
        filename: r,
        code: "",
        column: 1,
        line: 1,
        offset: 0,
        map: void 0,
        breakLineCode: i,
        needIndent: a,
        indentLevel: 0
    };
    o && e.loc && (s.source = e.loc.source);
    let c = () => s;
    function l(e, t) {
        s.code += e;
    }
    function u(e, t = !0) {
        let n = t ? i : "";
        l(a ? n + "  ".repeat(e) : n);
    }
    function d(e = !0) {
        let t = ++s.indentLevel;
        e && u(t);
    }
    function f(e = !0) {
        let t = --s.indentLevel;
        e && u(t);
    }
    function p() {
        u(s.indentLevel);
    }
    return {
        context: c,
        push: l,
        indent: d,
        deindent: f,
        newline: p,
        helper: (e) => `_${e}`,
        needIndent: () => s.needIndent
    };
}
function We(e, t) {
    let { helper: n } = e;
    e.push(`${n("linked")}(`), Je(e, t.key), t.modifier ? (e.push(", "), Je(e, t.modifier), e.push(", _type")) : e.push(", undefined, _type"), e.push(")");
}
function Ge(e, t) {
    let { helper: n, needIndent: r } = e;
    e.push(`${n("normalize")}([`), e.indent(r());
    let i = t.items.length;
    for (let n = 0; n < i && (Je(e, t.items[n]), n !== i - 1); n++) e.push(", ");
    e.deindent(r()), e.push("])");
}
function Ke(e, t) {
    let { helper: n, needIndent: r } = e;
    if (t.cases.length > 1) {
        e.push(`${n("plural")}([`), e.indent(r());
        let i = t.cases.length;
        for (let n = 0; n < i && (Je(e, t.cases[n]), n !== i - 1); n++) e.push(", ");
        e.deindent(r()), e.push("])");
    }
}
function qe(e, t) {
    t.body ? Je(e, t.body) : e.push("null");
}
function Je(e, t) {
    let { helper: n } = e;
    switch (t.type) {
        case 0:
            qe(e, t);
            break;
        case 1:
            Ke(e, t);
            break;
        case 2:
            Ge(e, t);
            break;
        case 6:
            We(e, t);
            break;
        case 8:
            e.push(JSON.stringify(t.value), t);
            break;
        case 7:
            e.push(JSON.stringify(t.value), t);
            break;
        case 5:
            e.push(`${n("interpolate")}(${n("list")}(${t.index}))`, t);
            break;
        case 4:
            e.push(`${n("interpolate")}(${n("named")}(${JSON.stringify(t.key)}))`, t);
            break;
        case 9:
            e.push(JSON.stringify(t.value), t);
            break;
        case 3:
            e.push(JSON.stringify(t.value), t);
            break;
        default:
    }
}
var Ye = (e, t = {}) => {
    let n = K(t.mode) ? t.mode : "normal", r = K(t.filename) ? t.filename : "message.intl", i = !!t.sourceMap, a = t.breakLineCode == null ? n === "arrow" ? ";" : "\n" : t.breakLineCode, o = t.needIndent ? t.needIndent : n !== "arrow", s = e.helpers || [], c = Ue(e, {
        mode: n,
        filename: r,
        sourceMap: i,
        breakLineCode: a,
        needIndent: o
    });
    c.push(n === "normal" ? "function __msg__ (ctx) {" : "(ctx) => {"), c.indent(o), s.length > 0 && (c.push(`const { ${pe(s.map((e) => `${e}: _${e}`), ", ")} } = ctx`), c.newline()), c.push("return "), Je(c, e), c.deindent(o), c.push("}"), delete e.helpers;
    let { code: l, map: u } = c.context();
    return {
        ast: e,
        code: l,
        map: u ? u.toJSON() : void 0
    };
};
function Xe(e, t = {}) {
    let n = z({}, t), r = !!n.jit, i = !!n.minify, a = n.optimize == null ? !0 : n.optimize, o = Pe(n).parse(e);
    return r ? (a && Be(o), i && He(o), {
        ast: o,
        code: ""
    }) : (ze(o, n), Ye(o, n));
}
function Ze(e) {
    return J(e) && st(e) === 0 && (U(e, "b") || U(e, "body"));
}
var Qe = ["b", "body"];
function $e(e) {
    return mt(e, Qe);
}
var et = ["c", "cases"];
function tt(e) {
    return mt(e, et, []);
}
var nt = ["s", "static"];
function rt(e) {
    return mt(e, nt);
}
var it = ["i", "items"];
function at(e) {
    return mt(e, it, []);
}
var ot = ["t", "type"];
function st(e) {
    return mt(e, ot);
}
var ct = ["v", "value"];
function lt(e, t) {
    let n = mt(e, ct);
    if (n != null) return n;
    throw gt(t);
}
var ut = ["m", "modifier"];
function dt(e) {
    return mt(e, ut);
}
var ft = ["k", "key"];
function pt(e) {
    let t = mt(e, ft);
    if (t) return t;
    throw gt(6);
}
function mt(e, t, n) {
    for (let n = 0; n < t.length; n++) {
        let r = t[n];
        if (U(e, r) && e[r] != null) return e[r];
    }
    return n;
}
var ht = [
    ...Qe,
    ...et,
    ...nt,
    ...it,
    ...ft,
    ...ut,
    ...ct,
    ...ot
];
function gt(e) {
    return /* @__PURE__ */ Error(`unhandled node type: ${e}`);
}
function _t(e) {
    return (t) => vt(t, e);
}
function vt(e, t) {
    let n = $e(t);
    if (n == null) throw gt(0);
    if (st(n) === 1) {
        let t = tt(n);
        return e.plural(t.reduce((t, n) => [...t, yt(e, n)], []));
    } else return yt(e, n);
}
function yt(e, t) {
    let n = rt(t);
    if (n != null) return e.type === "text" ? n : e.normalize([n]);
    {
        let n = at(t).reduce((t, n) => [...t, bt(e, n)], []);
        return e.normalize(n);
    }
}
function bt(e, t) {
    let n = st(t);
    switch (n) {
        case 3: return lt(t, n);
        case 9: return lt(t, n);
        case 4: {
            let r = t;
            if (U(r, "k") && r.k) return e.interpolate(e.named(r.k));
            if (U(r, "key") && r.key) return e.interpolate(e.named(r.key));
            throw gt(n);
        }
        case 5: {
            let r = t;
            if (U(r, "i") && L(r.i)) return e.interpolate(e.list(r.i));
            if (U(r, "index") && L(r.index)) return e.interpolate(e.list(r.index));
            throw gt(n);
        }
        case 6: {
            let n = t, r = dt(n), i = pt(n);
            return e.linked(bt(e, i), r ? bt(e, r) : void 0, e.type);
        }
        case 7: return lt(t, n);
        case 8: return lt(t, n);
        default: throw Error(`unhandled node on format message part: ${n}`);
    }
}
var xt = (e) => e, St = B();
function Ct(e, t = {}) {
    let n = !1, r = t.onError || ye;
    return t.onError = (e) => {
        n = !0, r(e);
    }, {
        ...Xe(e, t),
        detectError: n
    };
}
/* @__NO_SIDE_EFFECTS__ */
function wt(e, t) {
    if (K(e)) {
        q(t.warnHtmlMessage) && t.warnHtmlMessage;
        let n = (t.onCacheKey || xt)(e), r = St[n];
        if (r) return r;
        let { ast: i, detectError: a } = Ct(e, {
            ...t,
            location: !1,
            jit: !0
        }), o = _t(i);
        return a ? o : St[n] = o;
    } else {
        let t = e.cacheKey;
        return t ? St[t] || (St[t] = _t(e)) : _t(e);
    }
}
var Q = {
    INVALID_ARGUMENT: 17,
    INVALID_DATE_ARGUMENT: 18,
    INVALID_ISO_DATE_ARGUMENT: 19,
    NOT_SUPPORT_NON_STRING_MESSAGE: 20,
    NOT_SUPPORT_LOCALE_PROMISE_VALUE: 21,
    NOT_SUPPORT_LOCALE_ASYNC_FUNCTION: 22,
    NOT_SUPPORT_LOCALE_TYPE: 23
};
function Tt(e) {
    return ve(e, null, void 0);
}
Q.INVALID_ARGUMENT, Q.INVALID_DATE_ARGUMENT, Q.INVALID_ISO_DATE_ARGUMENT, Q.NOT_SUPPORT_NON_STRING_MESSAGE, Q.NOT_SUPPORT_LOCALE_PROMISE_VALUE, Q.NOT_SUPPORT_LOCALE_ASYNC_FUNCTION, Q.NOT_SUPPORT_LOCALE_TYPE;
function Et(e, t) {
    return t.locale == null ? Ot(e.locale) : Ot(t.locale);
}
var Dt;
function Ot(e) {
    if (K(e)) return e;
    if (G(e)) {
        if (e.resolvedOnce && Dt != null) return Dt;
        if (e.constructor.name === "Function") {
            let t = e();
            if (le(t)) throw Tt(Q.NOT_SUPPORT_LOCALE_PROMISE_VALUE);
            return Dt = t;
        } else throw Tt(Q.NOT_SUPPORT_LOCALE_ASYNC_FUNCTION);
    } else throw Tt(Q.NOT_SUPPORT_LOCALE_TYPE);
}
function kt(e, t, n) {
    return [...new Set([n, ...W(t) ? t : J(t) ? Object.keys(t) : K(t) ? [t] : [n]])];
}
function At(e, t, n) {
    let r = K(n) ? n : Kt, i = e;
    i.__localeChainCache ||= /* @__PURE__ */ new Map();
    let a = i.__localeChainCache.get(r);
    if (!a) {
        a = [];
        let e = [n];
        for (; W(e);) e = jt(a, e, t);
        let o = W(t) || !Y(t) ? t : t.default ? t.default : null;
        e = K(o) ? [o] : o, W(e) && jt(a, e, !1), i.__localeChainCache.set(r, a);
    }
    return a;
}
function jt(e, t, n) {
    let r = !0;
    for (let i = 0; i < t.length && q(r); i++) {
        let a = t[i];
        K(a) && (r = Mt(e, t[i], n));
    }
    return r;
}
function Mt(e, t, n) {
    let r, i = t.split("-");
    do
        r = Nt(e, i.join("-"), n), i.splice(-1, 1);
    while (i.length && r === !0);
    return r;
}
function Nt(e, t, n) {
    let r = !1;
    if (!e.includes(t) && (r = !0, t)) {
        r = t[t.length - 1] !== "!";
        let i = t.replace(/!/g, "");
        e.push(i), (W(n) || Y(n)) && n[i] && (r = n[i]);
    }
    return r;
}
var Pt = [];
Pt[0] = {
    w: [0],
    i: [3, 0],
    "[": [4],
    o: [7]
}, Pt[1] = {
    w: [1],
    ".": [2],
    "[": [4],
    o: [7]
}, Pt[2] = {
    w: [2],
    i: [3, 0],
    0: [3, 0]
}, Pt[3] = {
    i: [3, 0],
    0: [3, 0],
    w: [1, 1],
    ".": [2, 1],
    "[": [4, 1],
    o: [7, 1]
}, Pt[4] = {
    "'": [5, 0],
    "\"": [6, 0],
    "[": [4, 2],
    "]": [1, 3],
    o: 8,
    l: [4, 0]
}, Pt[5] = {
    "'": [4, 0],
    o: 8,
    l: [5, 0]
}, Pt[6] = {
    "\"": [4, 0],
    o: 8,
    l: [6, 0]
};
var Ft = /^\s?(?:true|false|-?[\d.]+|'[^']*'|"[^"]*")\s?$/;
function It(e) {
    return Ft.test(e);
}
function Lt(e) {
    let t = e.charCodeAt(0);
    return t === e.charCodeAt(e.length - 1) && (t === 34 || t === 39) ? e.slice(1, -1) : e;
}
function Rt(e) {
    if (e == null) return "o";
    switch (e.charCodeAt(0)) {
        case 91:
        case 93:
        case 46:
        case 34:
        case 39: return e;
        case 95:
        case 36:
        case 45: return "i";
        case 9:
        case 10:
        case 13:
        case 160:
        case 65279:
        case 8232:
        case 8233: return "w";
    }
    return "i";
}
function zt(e) {
    let t = e.trim();
    return e.charAt(0) === "0" && isNaN(parseInt(e)) ? !1 : It(t) ? Lt(t) : "*" + t;
}
function Bt(e) {
    let t = [], n = -1, r = 0, i = 0, a, o, s, c, l, u, d, f = [];
    f[0] = () => {
        o === void 0 ? o = s : o += s;
    }, f[1] = () => {
        o !== void 0 && (t.push(o), o = void 0);
    }, f[2] = () => {
        f[0](), i++;
    }, f[3] = () => {
        if (i > 0) i--, r = 4, f[0]();
        else {
            if (i = 0, o === void 0 || (o = zt(o), o === !1)) return !1;
            f[1]();
        }
    };
    function p() {
        let t = e[n + 1];
        if (r === 5 && t === "'" || r === 6 && t === "\"") return n++, s = "\\" + t, f[0](), !0;
    }
    for (; r !== null;) if (n++, a = e[n], !(a === "\\" && p())) {
        if (c = Rt(a), d = Pt[r], l = d[c] || d.l || 8, l === 8 || (r = l[0], l[1] !== void 0 && (u = f[l[1]], u && (s = a, u() === !1)))) return;
        if (r === 7) return t;
    }
}
var Vt = /* @__PURE__ */ new Map();
function Ht(e, t) {
    return J(e) ? e[t] : null;
}
function Ut(e, t) {
    if (!J(e)) return null;
    let n = Vt.get(t);
    if (n || (n = Bt(t), n && Vt.set(t, n)), !n) return null;
    let r = n.length, i = e, a = 0;
    for (; a < r;) {
        let e = n[a];
        if (ht.includes(e) && Ze(i) || !J(i) || !U(i, e)) return null;
        let t = i[e];
        if (t === void 0 || G(i)) return null;
        i = t, a++;
    }
    return i;
}
var Wt = {
    NOT_FOUND_KEY: 1,
    FALLBACK_TO_TRANSLATE: 2,
    CANNOT_FORMAT_NUMBER: 3,
    FALLBACK_TO_NUMBER_FORMAT: 4,
    CANNOT_FORMAT_DATE: 5,
    FALLBACK_TO_DATE_FORMAT: 6,
    EXPERIMENTAL_CUSTOM_MESSAGE_COMPILER: 7,
    INVALID_NUMBER_ARGUMENT: 8,
    INVALID_DATE_ARGUMENT: 9
};
Wt.NOT_FOUND_KEY, Wt.FALLBACK_TO_TRANSLATE, Wt.CANNOT_FORMAT_NUMBER, Wt.FALLBACK_TO_NUMBER_FORMAT, Wt.CANNOT_FORMAT_DATE, Wt.FALLBACK_TO_DATE_FORMAT, Wt.EXPERIMENTAL_CUSTOM_MESSAGE_COMPILER, Wt.INVALID_NUMBER_ARGUMENT, Wt.INVALID_DATE_ARGUMENT;
var Gt = "11.3.0", Kt = "en-US", qt = (e) => `${e.charAt(0).toLocaleUpperCase()}${e.substr(1)}`;
function Jt() {
    return {
        upper: (e, t) => t === "text" && K(e) ? e.toUpperCase() : t === "vnode" && J(e) && "__v_isVNode" in e ? e.children.toUpperCase() : e,
        lower: (e, t) => t === "text" && K(e) ? e.toLowerCase() : t === "vnode" && J(e) && "__v_isVNode" in e ? e.children.toLowerCase() : e,
        capitalize: (e, t) => t === "text" && K(e) ? qt(e) : t === "vnode" && J(e) && "__v_isVNode" in e ? qt(e.children) : e
    };
}
var Yt;
function Xt(e) {
    Yt = e;
}
var Zt;
function Qt(e) {
    Zt = e;
}
var $t;
function en(e) {
    $t = e;
}
var tn = null, nn = (e) => {
    tn = e;
}, rn = () => tn, an = 0;
function on(e = {}) {
    let t = G(e.onWarn) ? e.onWarn : P, n = K(e.version) ? e.version : Gt, r = K(e.locale) || G(e.locale) ? e.locale : Kt, i = G(r) ? Kt : r, a = W(e.fallbackLocale) || Y(e.fallbackLocale) || K(e.fallbackLocale) || e.fallbackLocale === !1 ? e.fallbackLocale : i, o = Y(e.messages) ? e.messages : sn(i), s = Y(e.datetimeFormats) ? e.datetimeFormats : sn(i), c = Y(e.numberFormats) ? e.numberFormats : sn(i), l = z(B(), e.modifiers, Jt()), u = e.pluralRules || B(), d = G(e.missing) ? e.missing : null, f = q(e.missingWarn) || ae(e.missingWarn) ? e.missingWarn : !0, p = q(e.fallbackWarn) || ae(e.fallbackWarn) ? e.fallbackWarn : !0, m = !!e.fallbackFormat, h = !!e.unresolving, g = G(e.postTranslation) ? e.postTranslation : null, _ = Y(e.processor) ? e.processor : null, v = q(e.warnHtmlMessage) ? e.warnHtmlMessage : !0, y = !!e.escapeParameter, b = G(e.messageCompiler) ? e.messageCompiler : Yt, x = G(e.messageResolver) ? e.messageResolver : Zt || Ht, S = G(e.localeFallbacker) ? e.localeFallbacker : $t || kt, C = J(e.fallbackContext) ? e.fallbackContext : void 0, w = e, T = J(w.__datetimeFormatters) ? w.__datetimeFormatters : /* @__PURE__ */ new Map(), E = J(w.__numberFormatters) ? w.__numberFormatters : /* @__PURE__ */ new Map(), ee = J(w.__meta) ? w.__meta : {};
    an++;
    let D = {
        version: n,
        cid: an,
        locale: r,
        fallbackLocale: a,
        messages: o,
        modifiers: l,
        pluralRules: u,
        missing: d,
        missingWarn: f,
        fallbackWarn: p,
        fallbackFormat: m,
        unresolving: h,
        postTranslation: g,
        processor: _,
        warnHtmlMessage: v,
        escapeParameter: y,
        messageCompiler: b,
        messageResolver: x,
        localeFallbacker: S,
        fallbackContext: C,
        onWarn: t,
        __meta: ee
    };
    return D.datetimeFormats = s, D.numberFormats = c, D.__datetimeFormatters = T, D.__numberFormatters = E, D;
}
var sn = (e) => ({ [e]: B() });
function cn(e, t, n, r, i) {
    let { missing: a, onWarn: o } = e;
    if (a !== null) {
        let r = a(e, n, t, i);
        return K(r) ? r : t;
    } else return t;
}
function ln(e, t, n) {
    let r = e;
    r.__localeChainCache = /* @__PURE__ */ new Map(), e.localeFallbacker(e, n, t);
}
function un(e, t) {
    return e === t ? !1 : e.split("-")[0] === t.split("-")[0];
}
function dn(e, t) {
    let n = t.indexOf(e);
    if (n === -1) return !1;
    for (let r = n + 1; r < t.length; r++) if (un(e, t[r])) return !0;
    return !1;
}
var fn = typeof Intl < "u";
fn && Intl.DateTimeFormat, fn && Intl.NumberFormat;
function pn(e, ...t) {
    let { datetimeFormats: n, unresolving: r, fallbackLocale: i, onWarn: a, localeFallbacker: o } = e, { __datetimeFormatters: s } = e;
    if (!K(t[0]) && !ie(t[0]) && !L(t[0])) return "";
    let [c, l, u, d] = hn(...t), f = q(u.missingWarn) ? u.missingWarn : e.missingWarn;
    q(u.fallbackWarn) ? u.fallbackWarn : e.fallbackWarn;
    let p = !!u.part, m = Et(e, u), h = o(e, i, m);
    if (!K(c) || c === "") return new Intl.DateTimeFormat(m.replace(/!/g, ""), d).format(l);
    let g = {}, _, v = null;
    for (let t = 0; t < h.length && (_ = h[t], g = n[_] || {}, v = g[c], !Y(v)); t++) cn(e, c, _, f, "datetime format");
    if (!Y(v) || !K(_)) return r ? -1 : c;
    let y = `${_}__${c}`;
    R(d) || (y = `${y}__${JSON.stringify(d)}`);
    let b = s.get(y);
    return b || (b = new Intl.DateTimeFormat(_, z({}, v, d)), s.set(y, b)), p ? b.formatToParts(l) : b.format(l);
}
var mn = [
    "localeMatcher",
    "weekday",
    "era",
    "year",
    "month",
    "day",
    "hour",
    "minute",
    "second",
    "timeZoneName",
    "formatMatcher",
    "hour12",
    "timeZone",
    "dateStyle",
    "timeStyle",
    "calendar",
    "dayPeriod",
    "numberingSystem",
    "hourCycle",
    "fractionalSecondDigits"
];
function hn(...e) {
    let [t, n, r, i] = e, a = B(), o = B(), s;
    if (K(t)) {
        let e = t.match(/(\d{4}-\d{2}-\d{2})(T|\s)?(.*)/);
        if (!e) throw Tt(Q.INVALID_ISO_DATE_ARGUMENT);
        let n = e[3] ? e[3].trim().startsWith("T") ? `${e[1].trim()}${e[3].trim()}` : `${e[1].trim()}T${e[3].trim()}` : e[1].trim();
        s = new Date(n);
        try {
            s.toISOString();
        } catch {
            throw Tt(Q.INVALID_ISO_DATE_ARGUMENT);
        }
    } else if (ie(t)) {
        if (isNaN(t.getTime())) throw Tt(Q.INVALID_DATE_ARGUMENT);
        s = t;
    } else if (L(t)) s = t;
    else throw Tt(Q.INVALID_ARGUMENT);
    return K(n) ? a.key = n : Y(n) && Object.keys(n).forEach((e) => {
        mn.includes(e) ? o[e] = n[e] : a[e] = n[e];
    }), K(r) ? a.locale = r : Y(r) && (o = r), Y(i) && (o = i), [
        a.key || "",
        s,
        a,
        o
    ];
}
function gn(e, t, n) {
    let r = e;
    for (let e in n) {
        let n = `${t}__${e}`;
        r.__datetimeFormatters.has(n) && r.__datetimeFormatters.delete(n);
    }
}
function _n(e, ...t) {
    let { numberFormats: n, unresolving: r, fallbackLocale: i, onWarn: a, localeFallbacker: o } = e, { __numberFormatters: s } = e;
    if (!L(t[0])) return "";
    let [c, l, u, d] = yn(...t), f = q(u.missingWarn) ? u.missingWarn : e.missingWarn;
    q(u.fallbackWarn) ? u.fallbackWarn : e.fallbackWarn;
    let p = !!u.part, m = Et(e, u), h = o(e, i, m);
    if (!K(c) || c === "") return new Intl.NumberFormat(m.replace(/!/g, ""), d).format(l);
    let g = {}, _, v = null;
    for (let t = 0; t < h.length && (_ = h[t], g = n[_] || {}, v = g[c], !Y(v)); t++) cn(e, c, _, f, "number format");
    if (!Y(v) || !K(_)) return r ? -1 : c;
    let y = `${_}__${c}`;
    R(d) || (y = `${y}__${JSON.stringify(d)}`);
    let b = s.get(y);
    return b || (b = new Intl.NumberFormat(_, z({}, v, d)), s.set(y, b)), p ? b.formatToParts(l) : b.format(l);
}
var vn = [
    "localeMatcher",
    "style",
    "currency",
    "currencyDisplay",
    "currencySign",
    "useGrouping",
    "minimumIntegerDigits",
    "minimumFractionDigits",
    "maximumFractionDigits",
    "minimumSignificantDigits",
    "maximumSignificantDigits",
    "compactDisplay",
    "notation",
    "signDisplay",
    "unit",
    "unitDisplay",
    "roundingMode",
    "roundingPriority",
    "roundingIncrement",
    "trailingZeroDisplay"
];
function yn(...e) {
    let [t, n, r, i] = e, a = B(), o = B();
    if (!L(t)) throw Tt(Q.INVALID_ARGUMENT);
    let s = t;
    return K(n) ? a.key = n : Y(n) && Object.keys(n).forEach((e) => {
        vn.includes(e) ? o[e] = n[e] : a[e] = n[e];
    }), K(r) ? a.locale = r : Y(r) && (o = r), Y(i) && (o = i), [
        a.key || "",
        s,
        a,
        o
    ];
}
function bn(e, t, n) {
    let r = e;
    for (let e in n) {
        let n = `${t}__${e}`;
        r.__numberFormatters.has(n) && r.__numberFormatters.delete(n);
    }
}
var xn = (e) => e, Sn = (e) => "", Cn = "text", wn = (e) => e.length === 0 ? "" : pe(e), Tn = fe;
function En(e, t) {
    return e = Math.abs(e), t === 2 ? e === 1 ? 0 : 1 : Math.min(e, 2);
}
function Dn(e) {
    let t = L(e.pluralIndex) ? e.pluralIndex : -1;
    return L(e.named?.count) ? e.named.count : L(e.named?.n) ? e.named.n : t;
}
function On(e = {}) {
    let t = e.locale, n = Dn(e), r = K(t) && G(e.pluralRules?.[t]) ? e.pluralRules[t] : En, i = r === En ? void 0 : En, a = (e) => e[r(n, e.length, i)], o = e.list || [], s = (e) => o[e], c = e.named || B();
    L(e.pluralIndex) && (c.count ||= e.pluralIndex, c.n ||= e.pluralIndex);
    let l = (e) => c[e];
    function u(t, n) {
        return (G(e.messages) ? e.messages(t, !!n) : J(e.messages) ? e.messages[t] : !1) || (e.parent ? e.parent.message(t) : Sn);
    }
    let d = (t) => e.modifiers ? e.modifiers[t] : xn, f = G(e.processor?.normalize) ? e.processor.normalize : wn, p = G(e.processor?.interpolate) ? e.processor.interpolate : Tn, m = {
        list: s,
        named: l,
        plural: a,
        linked: (e, ...t) => {
            let [n, r] = t, i = "text", a = "";
            t.length === 1 ? J(n) ? (a = n.modifier || a, i = n.type || i) : K(n) && (a = n || a) : t.length === 2 && (K(n) && (a = n || a), K(r) && (i = r || i));
            let o = u(e, !0)(m), s = o === "" || o === void 0 ? e : o, c = i === "vnode" && W(s) && a ? s[0] : s;
            return a ? d(a)(c, i) : c;
        },
        message: u,
        type: K(e.processor?.type) ? e.processor.type : Cn,
        interpolate: p,
        normalize: f,
        values: z(B(), o, c)
    };
    return m;
}
var kn = () => "", An = (e) => G(e);
function jn(e, ...t) {
    let { fallbackFormat: n, postTranslation: r, unresolving: i, messageCompiler: a, fallbackLocale: o, messages: s } = e, [c, l] = In(...t), u = q(l.missingWarn) ? l.missingWarn : e.missingWarn, d = q(l.fallbackWarn) ? l.fallbackWarn : e.fallbackWarn, f = q(l.escapeParameter) ? l.escapeParameter : e.escapeParameter, p = !!l.resolvedMessage, m = K(l.default) || q(l.default) ? q(l.default) ? a ? c : () => c : l.default : n ? a ? c : () => c : null, h = n || m != null && (K(m) || G(m)), g = Et(e, l);
    f && Mn(l);
    let [_, v, y] = p ? [
        c,
        g,
        s[g] || B()
    ] : Nn(e, c, g, o, d, u), b = _, x = c;
    if (!p && !(K(b) || Ze(b) || An(b)) && h && (b = m, x = b), !p && (!(K(b) || Ze(b) || An(b)) || !K(v))) return i ? -1 : c;
    let S = !1, C = An(b) ? b : Pn(e, c, v, b, x, () => {
        S = !0;
    });
    if (S) return b;
    let w = Fn(e, C, On(Rn(e, v, y, l))), T = r ? r(w, c) : w;
    return f && K(T) && (T = ce(T)), T;
}
function Mn(e) {
    W(e.list) ? e.list = e.list.map((e) => K(e) ? V(e) : e) : J(e.named) && Object.keys(e.named).forEach((t) => {
        K(e.named[t]) && (e.named[t] = V(e.named[t]));
    });
}
function Nn(e, t, n, r, i, a) {
    let { messages: o, onWarn: s, messageResolver: c, localeFallbacker: l } = e, u = l(e, r, n), d = B(), f, p = null;
    for (let n = 0; n < u.length && (f = u[n], d = o[f] || B(), (p = c(d, t)) === null && (p = d[t]), !(K(p) || Ze(p) || An(p))); n++) if (!dn(f, u)) {
        let n = cn(e, t, f, a, "translate");
        n !== t && (p = n);
    }
    return [
        p,
        f,
        d
    ];
}
function Pn(e, t, n, r, i, a) {
    let { messageCompiler: o, warnHtmlMessage: s } = e;
    if (An(r)) {
        let e = r;
        return e.locale = e.locale || n, e.key = e.key || t, e;
    }
    if (o == null) {
        let e = (() => r);
        return e.locale = n, e.key = t, e;
    }
    let c = o(r, Ln(e, n, i, r, s, a));
    return c.locale = n, c.key = t, c.source = r, c;
}
function Fn(e, t, n) {
    return t(n);
}
function In(...e) {
    let [t, n, r] = e, i = B();
    if (!K(t) && !L(t) && !An(t) && !Ze(t)) throw Tt(Q.INVALID_ARGUMENT);
    let a = L(t) ? String(t) : (An(t), t);
    return L(n) ? i.plural = n : K(n) ? i.default = n : Y(n) && !R(n) ? i.named = n : W(n) && (i.list = n), L(r) ? i.plural = r : K(r) ? i.default = r : Y(r) && z(i, r), [a, i];
}
function Ln(e, t, n, r, i, a) {
    return {
        locale: t,
        key: n,
        warnHtmlMessage: i,
        onError: (e) => {
            throw a && a(e), e;
        },
        onCacheKey: (e) => I(t, n, e)
    };
}
function Rn(e, t, n, r) {
    let { modifiers: i, pluralRules: a, messageResolver: o, fallbackLocale: s, fallbackWarn: c, missingWarn: l, fallbackContext: u } = e, d = {
        locale: t,
        modifiers: i,
        pluralRules: a,
        messages: (r, i) => {
            let a = o(n, r);
            if (a == null && (u || i)) {
                let [, , n] = Nn(u || e, r, t, s, c, l);
                a = o(n, r);
            }
            if (K(a) || Ze(a)) {
                let n = !1, i = Pn(e, r, t, a, r, () => {
                    n = !0;
                });
                return n ? kn : i;
            } else if (An(a)) return a;
            else return kn;
        }
    };
    return e.processor && (d.processor = e.processor), r.list && (d.list = r.list), r.named && (d.named = r.named), L(r.plural) && (d.pluralIndex = r.plural), d;
}
//#endregion
//#region node_modules/.pnpm/vue-i18n@11.3.0_vue@3.5.31_typescript@6.0.2_/node_modules/vue-i18n/dist/vue-i18n.mjs
var zn = "11.3.0", $ = {
    UNEXPECTED_RETURN_TYPE: 24,
    INVALID_ARGUMENT: 25,
    MUST_BE_CALL_SETUP_TOP: 26,
    NOT_INSTALLED: 27,
    REQUIRED_VALUE: 28,
    INVALID_VALUE: 29,
    CANNOT_SETUP_VUE_DEVTOOLS_PLUGIN: 30,
    NOT_INSTALLED_WITH_PROVIDE: 31,
    UNEXPECTED_ERROR: 32,
    NOT_COMPATIBLE_LEGACY_VUE_I18N: 33,
    NOT_AVAILABLE_COMPOSITION_IN_LEGACY: 34
};
function Bn(e, ...t) {
    return ve(e, null, void 0);
}
$.UNEXPECTED_RETURN_TYPE, $.INVALID_ARGUMENT, $.MUST_BE_CALL_SETUP_TOP, $.NOT_INSTALLED, $.UNEXPECTED_ERROR, $.REQUIRED_VALUE, $.INVALID_VALUE, $.CANNOT_SETUP_VUE_DEVTOOLS_PLUGIN, $.NOT_INSTALLED_WITH_PROVIDE, $.NOT_COMPATIBLE_LEGACY_VUE_I18N, $.NOT_AVAILABLE_COMPOSITION_IN_LEGACY;
var Vn = /* @__PURE__ */ F("__translateVNode"), Hn = /* @__PURE__ */ F("__datetimeParts"), Un = /* @__PURE__ */ F("__numberParts"), Wn = F("__setPluralRules");
F("__intlifyMeta");
var Gn = /* @__PURE__ */ F("__injectWithOption"), Kn = /* @__PURE__ */ F("__dispose"), qn = {
    FALLBACK_TO_ROOT: 10,
    NOT_FOUND_PARENT_SCOPE: 11,
    IGNORE_OBJ_FLATTEN: 12,
    DEPRECATE_LEGACY_MODE: 13,
    DEPRECATE_TRANSLATE_CUSTOME_DIRECTIVE: 14,
    DUPLICATE_USE_I18N_CALLING: 15
};
qn.FALLBACK_TO_ROOT, qn.NOT_FOUND_PARENT_SCOPE, qn.IGNORE_OBJ_FLATTEN, qn.DEPRECATE_LEGACY_MODE, qn.DEPRECATE_TRANSLATE_CUSTOME_DIRECTIVE, qn.DUPLICATE_USE_I18N_CALLING;
function Jn(e) {
    if (!J(e) || Ze(e)) return e;
    for (let t in e) if (U(e, t)) if (!t.includes(".")) J(e[t]) && Jn(e[t]);
    else {
        let n = t.split("."), r = n.length - 1, i = e, a = !1;
        for (let e = 0; e < r; e++) {
            if (n[e] === "__proto__") throw Error(`unsafe key: ${n[e]}`);
            if (n[e] in i || (i[n[e]] = B()), !J(i[n[e]])) {
                a = !0;
                break;
            }
            i = i[n[e]];
        }
        if (a || (Ze(i) ? ht.includes(n[r]) || delete e[t] : (i[n[r]] = e[t], delete e[t])), !Ze(i)) {
            let e = i[n[r]];
            J(e) && Jn(e);
        }
    }
    return e;
}
function Yn(e, t) {
    let { messages: n, __i18n: r, messageResolver: i, flatJson: a } = t, o = Y(n) ? n : W(r) ? B() : { [e]: B() };
    if (W(r) && r.forEach((e) => {
        if ("locale" in e && "resource" in e) {
            let { locale: t, resource: n } = e;
            t ? (o[t] = o[t] || B(), he(n, o[t])) : he(n, o);
        } else K(e) && he(JSON.parse(e), o);
    }), i == null && a) for (let e in o) U(o, e) && Jn(o[e]);
    return o;
}
function Xn(e) {
    return e.type;
}
function Zn(e, t, n) {
    let r = J(t.messages) ? t.messages : B();
    "__i18nGlobal" in n && (r = Yn(e.locale.value, {
        messages: r,
        __i18n: n.__i18nGlobal
    }));
    let i = Object.keys(r);
    if (i.length && i.forEach((t) => {
        e.mergeLocaleMessage(t, r[t]);
    }), J(t.datetimeFormats)) {
        let n = Object.keys(t.datetimeFormats);
        n.length && n.forEach((n) => {
            e.mergeDateTimeFormat(n, t.datetimeFormats[n]);
        });
    }
    if (J(t.numberFormats)) {
        let n = Object.keys(t.numberFormats);
        n.length && n.forEach((n) => {
            e.mergeNumberFormat(n, t.numberFormats[n]);
        });
    }
}
function Qn(e) {
    return l(n, null, e, 0);
}
function $n() {
    let t = "currentInstance";
    return t in e ? e[t] : e.getCurrentInstance();
}
var er = () => [], tr = () => !1, nr = 0;
function rr(e) {
    return ((t, n, r, i) => e(n, r, $n() || void 0, i));
}
function ir(e = {}) {
    let { __root: t, __injectWithOption: n } = e, i = t === void 0, a = e.flatJson, o = ne ? x : w, s = q(e.inheritLocale) ? e.inheritLocale : !0, c = o(t && s ? t.locale.value : K(e.locale) ? e.locale : Kt), l = o(t && s ? t.fallbackLocale.value : K(e.fallbackLocale) || W(e.fallbackLocale) || Y(e.fallbackLocale) || e.fallbackLocale === !1 ? e.fallbackLocale : c.value), u = o(Yn(c.value, e)), d = o(Y(e.datetimeFormats) ? e.datetimeFormats : { [c.value]: {} }), f = o(Y(e.numberFormats) ? e.numberFormats : { [c.value]: {} }), p = t ? t.missingWarn : q(e.missingWarn) || ae(e.missingWarn) ? e.missingWarn : !0, m = t ? t.fallbackWarn : q(e.fallbackWarn) || ae(e.fallbackWarn) ? e.fallbackWarn : !0, h = t ? t.fallbackRoot : q(e.fallbackRoot) ? e.fallbackRoot : !0, g = !!e.fallbackFormat, _ = G(e.missing) ? e.missing : null, v = G(e.missing) ? rr(e.missing) : null, y = G(e.postTranslation) ? e.postTranslation : null, b = t ? t.warnHtmlMessage : q(e.warnHtmlMessage) ? e.warnHtmlMessage : !0, S = !!e.escapeParameter, C = t ? t.modifiers : Y(e.modifiers) ? e.modifiers : {}, T = e.pluralRules || t && t.pluralRules, E;
    E = (() => {
        i && nn(null);
        let t = {
            version: zn,
            locale: c.value,
            fallbackLocale: l.value,
            messages: u.value,
            modifiers: C,
            pluralRules: T,
            missing: v === null ? void 0 : v,
            missingWarn: p,
            fallbackWarn: m,
            fallbackFormat: g,
            unresolving: !0,
            postTranslation: y === null ? void 0 : y,
            warnHtmlMessage: b,
            escapeParameter: S,
            messageResolver: e.messageResolver,
            messageCompiler: e.messageCompiler,
            __meta: { framework: "vue" }
        };
        t.datetimeFormats = d.value, t.numberFormats = f.value, t.__datetimeFormatters = Y(E) ? E.__datetimeFormatters : void 0, t.__numberFormatters = Y(E) ? E.__numberFormatters : void 0;
        let n = on(t);
        return i && nn(n), n;
    })(), ln(E, c.value, l.value);
    function ee() {
        return [
            c.value,
            l.value,
            u.value,
            d.value,
            f.value
        ];
    }
    let D = r({
        get: () => c.value,
        set: (e) => {
            E.locale = e, c.value = e;
        }
    }), k = r({
        get: () => l.value,
        set: (e) => {
            E.fallbackLocale = e, l.value = e, ln(E, c.value, e);
        }
    }), A = r(() => u.value), j = /* @__PURE__ */ r(() => d.value), te = /* @__PURE__ */ r(() => f.value);
    function M() {
        return G(y) ? y : null;
    }
    function N(e) {
        y = e, E.postTranslation = e;
    }
    function P() {
        return _;
    }
    function F(e) {
        e !== null && (v = rr(e)), _ = e, E.missing = v;
    }
    let I = (e, n, r, a, o, s) => {
        ee();
        let c;
        try {
            i || (E.fallbackContext = t ? rn() : void 0), c = e(E);
        } finally {
            i || (E.fallbackContext = void 0);
        }
        if (r !== "translate exists" && L(c) && c === -1 || r === "translate exists" && !c) {
            let [e, r] = n();
            return t && h ? a(t) : o(e);
        } else if (s(c)) return c;
        else
 /* istanbul ignore next */
        throw Bn($.UNEXPECTED_RETURN_TYPE);
    };
    function re(...e) {
        return I((t) => Reflect.apply(jn, null, [t, ...e]), () => In(...e), "translate", (t) => Reflect.apply(t.t, t, [...e]), (e) => e, (e) => K(e));
    }
    function ie(...e) {
        let [t, n, r] = e;
        if (r && !J(r)) throw Bn($.INVALID_ARGUMENT);
        return re(t, n, z({ resolvedMessage: !0 }, r || {}));
    }
    function R(...e) {
        return I((t) => Reflect.apply(pn, null, [t, ...e]), () => hn(...e), "datetime format", (t) => Reflect.apply(t.d, t, [...e]), () => "", (e) => K(e) || W(e));
    }
    function oe(...e) {
        return I((t) => Reflect.apply(_n, null, [t, ...e]), () => yn(...e), "number format", (t) => Reflect.apply(t.n, t, [...e]), () => "", (e) => K(e) || W(e));
    }
    function B(e) {
        return e.map((e) => K(e) || L(e) || q(e) ? Qn(String(e)) : e);
    }
    let V = {
        normalize: B,
        interpolate: (e) => e,
        type: "vnode"
    };
    function se(...e) {
        return I((t) => {
            let n, r = t;
            try {
                r.processor = V, n = Reflect.apply(jn, null, [r, ...e]);
            } finally {
                r.processor = null;
            }
            return n;
        }, () => In(...e), "translate", (t) => t[Vn](...e), (e) => [Qn(e)], (e) => W(e));
    }
    function ce(...e) {
        return I((t) => Reflect.apply(_n, null, [t, ...e]), () => yn(...e), "number format", (t) => t[Un](...e), er, (e) => K(e) || W(e));
    }
    function H(...e) {
        return I((t) => Reflect.apply(pn, null, [t, ...e]), () => hn(...e), "datetime format", (t) => t[Hn](...e), er, (e) => K(e) || W(e));
    }
    function le(e) {
        T = e, E.pluralRules = T;
    }
    function ue(e, t) {
        return I(() => {
            if (!e) return !1;
            let n = K(t) ? t : c.value, r = K(t) ? [n] : At(E, l.value, n);
            for (let t = 0; t < r.length; t++) {
                let n = pe(r[t]), i = E.messageResolver(n, e);
                if (i === null && (i = n[e]), Ze(i) || An(i) || K(i)) return !0;
            }
            return !1;
        }, () => [e], "translate exists", (n) => Reflect.apply(n.te, n, [e, t]), tr, (e) => q(e));
    }
    function de(e) {
        let t = null, n = At(E, l.value, c.value);
        for (let r = 0; r < n.length; r++) {
            let i = u.value[n[r]] || {}, a = E.messageResolver(i, e);
            if (a != null) {
                t = a;
                break;
            }
        }
        return t;
    }
    function fe(e) {
        return de(e) ?? (t && t.tm(e) || {});
    }
    function pe(e) {
        return u.value[e] || {};
    }
    function me(e, t) {
        if (a) {
            let n = { [e]: t };
            for (let e in n) U(n, e) && Jn(n[e]);
            t = n[e];
        }
        u.value[e] = t, E.messages = u.value;
    }
    function ge(e, t) {
        u.value[e] = u.value[e] || {};
        let n = { [e]: t };
        if (a) for (let e in n) U(n, e) && Jn(n[e]);
        t = n[e], he(t, u.value[e]), E.messages = u.value;
    }
    function _e(e) {
        return d.value[e] || {};
    }
    function X(e, t) {
        d.value[e] = t, E.datetimeFormats = d.value, gn(E, e, t);
    }
    function ve(e, t) {
        d.value[e] = z(d.value[e] || {}, t), E.datetimeFormats = d.value, gn(E, e, t);
    }
    function ye(e) {
        return f.value[e] || {};
    }
    function be(e, t) {
        f.value[e] = t, E.numberFormats = f.value, bn(E, e, t);
    }
    function xe(e, t) {
        f.value[e] = z(f.value[e] || {}, t), E.numberFormats = f.value, bn(E, e, t);
    }
    nr++, t && ne && (O(t.locale, (e) => {
        s && (c.value = e, E.locale = e, ln(E, c.value, l.value));
    }), O(t.fallbackLocale, (e) => {
        s && (l.value = e, E.fallbackLocale = e, ln(E, c.value, l.value));
    }));
    let Z = {
        id: nr,
        locale: D,
        fallbackLocale: k,
        get inheritLocale() {
            return s;
        },
        set inheritLocale(e) {
            s = e, e && t && (c.value = t.locale.value, l.value = t.fallbackLocale.value, ln(E, c.value, l.value));
        },
        get availableLocales() {
            return Object.keys(u.value).sort();
        },
        messages: A,
        get modifiers() {
            return C;
        },
        get pluralRules() {
            return T || {};
        },
        get isGlobal() {
            return i;
        },
        get missingWarn() {
            return p;
        },
        set missingWarn(e) {
            p = e, E.missingWarn = p;
        },
        get fallbackWarn() {
            return m;
        },
        set fallbackWarn(e) {
            m = e, E.fallbackWarn = m;
        },
        get fallbackRoot() {
            return h;
        },
        set fallbackRoot(e) {
            h = e;
        },
        get fallbackFormat() {
            return g;
        },
        set fallbackFormat(e) {
            g = e, E.fallbackFormat = g;
        },
        get warnHtmlMessage() {
            return b;
        },
        set warnHtmlMessage(e) {
            b = e, E.warnHtmlMessage = e;
        },
        get escapeParameter() {
            return S;
        },
        set escapeParameter(e) {
            S = e, E.escapeParameter = e;
        },
        t: re,
        getLocaleMessage: pe,
        setLocaleMessage: me,
        mergeLocaleMessage: ge,
        getPostTranslationHandler: M,
        setPostTranslationHandler: N,
        getMissingHandler: P,
        setMissingHandler: F,
        [Wn]: le
    };
    return Z.datetimeFormats = j, Z.numberFormats = te, Z.rt = ie, Z.te = ue, Z.tm = fe, Z.d = R, Z.n = oe, Z.getDateTimeFormat = _e, Z.setDateTimeFormat = X, Z.mergeDateTimeFormat = ve, Z.getNumberFormat = ye, Z.setNumberFormat = be, Z.mergeNumberFormat = xe, Z[Gn] = n, Z[Vn] = se, Z[Hn] = H, Z[Un] = ce, Z;
}
var ar = {
    tag: { type: [String, Object] },
    locale: { type: String },
    scope: {
        type: String,
        validator: (e) => e === "parent" || e === "global",
        default: "parent"
    },
    i18n: { type: Object }
};
z({
    keypath: {
        type: String,
        required: !0
    },
    plural: {
        type: [Number, String],
        validator: (e) => L(e) || !isNaN(e)
    }
}, ar), z({
    value: {
        type: Number,
        required: !0
    },
    format: { type: [String, Object] }
}, ar);
var or = /* @__PURE__ */ F("global-vue-i18n");
function sr(e = {}) {
    let t = $n();
    if (t == null) throw Bn($.MUST_BE_CALL_SETUP_TOP);
    if (!t.isCE && t.appContext.app != null && !t.appContext.app.__VUE_I18N_SYMBOL__) throw Bn($.NOT_INSTALLED);
    let n = cr(t), r = ur(n), i = Xn(t), a = lr(e, i);
    if (a === "global") return Zn(r, e, i), r;
    if (a === "parent") {
        let i = dr(n, t, e.__useComponent);
        return i ??= r, i;
    }
    let o = n, s = o.__getInstance(t);
    if (s == null) {
        let n = z({}, e);
        "__i18n" in i && (n.__i18n = i.__i18n), r && (n.__root = r), s = ir(n), o.__composerExtend && (s[Kn] = o.__composerExtend(s)), pr(o, t, s), o.__setInstance(t, s);
    }
    return s;
}
function cr(e) {
    let t = f(e.isCE ? or : e.appContext.app.__VUE_I18N_SYMBOL__);
    /* istanbul ignore if */
    if (!t) throw Bn(e.isCE ? $.NOT_INSTALLED_WITH_PROVIDE : $.UNEXPECTED_ERROR);
    return t;
}
function lr(e, t) {
    return R(e) ? "__i18n" in t ? "local" : "global" : e.useScope ? e.useScope : "local";
}
function ur(e) {
    return e.mode === "composition" ? e.global : e.global.__composer;
}
function dr(e, t, n = !1) {
    let r = null, i = t.root, a = fr(t, n);
    for (; a != null;) {
        let t = e;
        if (e.mode === "composition" && (r = t.__getInstance(a)), r != null || i === a) break;
        a = a.parent;
    }
    return r;
}
function fr(e, t = !1) {
    return e == null ? null : t && e.vnode.ctx || e.parent;
}
function pr(e, t, n) {
    _(() => {}, t), v(() => {
        let r = n;
        e.__deleteInstance(t);
        let i = r[Kn];
        i && (i(), delete r[Kn]);
    }, t);
}
z({
    value: {
        type: [Number, Date],
        required: !0
    },
    format: { type: [String, Object] }
}, ar), Xt(wt), Qt(Ut), en(At);
//#endregion
//#region resources/js/api.ts
async function mr(e, t) {
    return (await e.get("/api/v1/lr-dispatch/workspace", { params: {
        date_from: t.from || void 0,
        date_to: t.to || void 0
    } })).data;
}
async function hr(e) {
    return (await e.get("/api/v1/lr-tracking/live")).data;
}
async function gr(e) {
    return (await e.get("/api/v1/lr-tracking/devices")).data;
}
async function _r(e, t) {
    return (await e.post("/api/v1/lr-tracking/devices", t)).data;
}
async function vr(e, t, n) {
    return (await e.post(`/api/v1/lr-tracking/lorries/${t}/start`, { device_id: n })).data;
}
async function yr(e, t) {
    return (await e.post(`/api/v1/lr-tracking/lorries/${t}/stop`)).data;
}
//#endregion
//#region resources/js/components/LrWorkspaceCard.vue?vue&type=script&setup=true&lang.ts
var br = { class: "flex items-start justify-between gap-2" }, xr = { class: "min-w-0" }, Sr = { class: "font-semibold text-heading" }, Cr = { class: "text-xs text-subtle" }, wr = { class: "shrink-0 rounded bg-surface-tertiary px-1.5 py-0.5 text-[10px] font-semibold text-muted" }, Tr = { class: "mt-2 flex items-center gap-1 text-sm font-medium text-body" }, Er = { class: "truncate" }, Dr = { class: "truncate" }, Or = { class: "mt-1 truncate text-xs text-muted" }, kr = { class: "mt-1 truncate text-xs text-muted" }, Ar = {
    key: 0,
    class: "mt-2 rounded bg-surface-secondary p-2 text-xs text-muted"
}, jr = { key: 0 }, Mr = {
    key: 1,
    class: "mt-1"
}, Nr = {
    key: 1,
    class: "mt-2 flex flex-wrap gap-1"
}, Pr = /* @__PURE__ */ u({
    __name: "LrWorkspaceCard",
    props: { card: {} },
    setup(e) {
        let n = e, c = r(() => n.card.flags.filter((e) => e !== "no_lorry"));
        return (n, r) => {
            let u = C("BaseIcon"), d = C("router-link");
            return y(), i(d, {
                to: e.card.links.related || `/admin/modules/lr-receipts/dispatch-board/${e.card.id}/related-documents`,
                class: "block w-full rounded-lg border border-line-default bg-surface p-3 text-left shadow-sm transition hover:border-primary-300 hover:shadow focus:outline-none focus:ring-2 focus:ring-primary-500"
            }, {
                default: k(() => [
                    s("div", br, [s("div", xr, [s("p", Sr, T(e.card.number), 1), s("p", Cr, T(e.card.formatted_date), 1)]), s("span", wr, T(n.$t("lr_dispatch.days_in_stage", { count: e.card.days_in_stage })), 1)]),
                    s("div", Tr, [
                        s("span", Er, T(e.card.from || "-"), 1),
                        l(u, {
                            name: "ArrowRightIcon",
                            class: "size-4 shrink-0 text-subtle"
                        }),
                        s("span", Dr, T(e.card.to || "-"), 1)
                    ]),
                    s("p", Or, T(e.card.consignor || e.card.consignee || "-"), 1),
                    s("p", kr, T(e.card.lorry_numbers.join(", ") || n.$t("lr_dispatch.not_on_lorry_yet")), 1),
                    e.card.follow_up ? (y(), o("div", Ar, [e.card.follow_up.due_date ? (y(), o("p", jr, T(n.$t("lr_dispatch.follow_up_due")) + ": " + T(e.card.follow_up.formatted_due_date || e.card.follow_up.due_date), 1)) : a("", !0), e.card.follow_up.notes ? (y(), o("p", Mr, T(e.card.follow_up.notes), 1)) : a("", !0)])) : a("", !0),
                    c.value.length ? (y(), o("div", Nr, [(y(!0), o(t, null, S(c.value, (e) => (y(), o("span", {
                        key: e,
                        class: "rounded bg-alert-error-bg px-1.5 py-0.5 text-[10px] font-medium text-alert-error-text"
                    }, T(n.$t(`lr_dispatch.flags.${e}`)), 1))), 128))])) : a("", !0)
                ]),
                _: 1
            }, 8, ["to"]);
        };
    }
}), Fr = { class: "rounded-lg border border-line-default bg-surface p-4" }, Ir = { class: "flex items-start justify-between gap-3" }, Lr = { class: "min-w-0" }, Rr = { class: "mt-1 break-words text-lg font-semibold text-heading" }, zr = { class: "text-sm text-muted" }, Br = { key: 0 }, Vr = { class: "mt-3 flex flex-wrap gap-2" }, Hr = { key: 0 }, Ur = ["aria-label"], Wr = { class: "font-medium text-heading" }, Gr = { class: "mt-1 text-xs text-muted" }, Kr = { class: "mt-2 flex flex-wrap items-center gap-3 text-sm" }, qr = ["href"], Jr = {
    key: 0,
    href: "https://www.openstreetmap.org/copyright",
    target: "_blank",
    rel: "noopener noreferrer",
    class: "text-xs text-muted"
}, Yr = { class: "mt-3 grid grid-cols-3 gap-2 text-sm" }, Xr = { class: "text-xs text-subtle" }, Zr = ["title"], Qr = { class: "text-xs text-subtle" }, $r = { class: "mt-1 text-body" }, ei = { key: 0 }, ti = { class: "text-xs text-subtle" }, ni = { class: "mt-1 text-body" }, ri = { key: 0 }, ii = {
    key: 1,
    class: "text-sm text-muted"
}, ai = { class: "mt-4 border-t border-line-default pt-4" }, oi = { class: "text-sm text-body" }, si = { class: "font-medium" }, ci = { class: "mt-3 block text-sm text-body" }, li = { class: "mb-1 block" }, ui = ["disabled"], di = {
    value: 0,
    disabled: ""
}, fi = ["value"], pi = { class: "mt-3 flex flex-wrap gap-2" }, mi = ["disabled"], hi = ["disabled"], gi = ["disabled"], _i = {
    key: 0,
    class: "mt-2 text-sm text-muted"
}, vi = { class: "mt-4 flex justify-end border-t border-line-default pt-3" }, yi = ["disabled"], bi = /* @__PURE__ */ u({
    __name: "LrTrackingTripCard",
    props: /* @__PURE__ */ p({
        trip: {},
        devices: {},
        canManage: { type: Boolean },
        busy: { type: Boolean },
        refreshing: { type: Boolean }
    }, {
        modelValue: { required: !0 },
        modelModifiers: {}
    }),
    emits: /* @__PURE__ */ p([
        "start",
        "stop",
        "register",
        "refresh"
    ], ["update:modelValue"]),
    setup(e) {
        let n = e, i = E(e, "modelValue"), { t: u } = sr(), d = r(() => n.trip.position ? `https://www.google.com/maps/search/?api=1&query=${n.trip.position.latitude},${n.trip.position.longitude}` : ""), f = r(() => ({
            "bg-alert-success-bg text-alert-success-text": n.trip.status === "LIVE",
            "bg-alert-warning-bg text-alert-warning-text": [
                "DELAYED",
                "STALE",
                "WAITING"
            ].includes(n.trip.status),
            "bg-alert-error-bg text-alert-error-text": n.trip.status === "OFFLINE",
            "bg-surface-tertiary text-muted": n.trip.status === "UNTRACKED"
        }));
        function p(e) {
            let t = Math.max(0, Math.floor((Date.now() - new Date(e).getTime()) / 1e3));
            if (t < 60) return u("lr_tracking.seconds_ago", { count: t });
            let n = Math.floor(t / 60);
            return n < 60 ? u("lr_tracking.minutes_ago", { count: n }) : m(e);
        }
        function m(e) {
            return new Intl.DateTimeFormat(void 0, {
                dateStyle: "medium",
                timeStyle: "short"
            }).format(new Date(e));
        }
        return (n, r) => {
            let u = C("router-link");
            return y(), o("article", Fr, [
                s("div", Ir, [s("div", Lr, [
                    l(u, {
                        to: e.trip.view_url,
                        class: "text-sm font-semibold text-primary-600"
                    }, {
                        default: k(() => [c(T(e.trip.number), 1)]),
                        _: 1
                    }, 8, ["to"]),
                    s("h3", Rr, T(e.trip.lorry_no || e.trip.number), 1),
                    s("p", zr, [c(T(e.trip.driver || n.$t("lr_tracking.no_driver")), 1), e.trip.driver_phone ? (y(), o("span", Br, " · " + T(e.trip.driver_phone), 1)) : a("", !0)])
                ]), s("span", { class: h(["shrink-0 rounded-full px-2 py-1 text-xs font-medium", f.value]) }, T(n.$t(`lr_tracking.statuses.${e.trip.status}`)), 3)]),
                s("div", Vr, [(y(!0), o(t, null, S(e.trip.lrs, (e) => (y(), o("span", {
                    key: e.id,
                    class: "rounded border border-line-default px-2 py-1 text-xs text-body"
                }, [c(T(e.number), 1), e.from || e.to ? (y(), o("span", Hr, " · " + T(e.from || "—") + " → " + T(e.to || "—"), 1)) : a("", !0)]))), 128))]),
                s("section", {
                    class: "mt-4 rounded-md bg-surface-secondary p-3",
                    "aria-label": n.$t("lr_tracking.location")
                }, [e.trip.position ? (y(), o(t, { key: 0 }, [
                    s("p", Wr, T(e.trip.position.address || n.$t("lr_tracking.address_unavailable")), 1),
                    s("p", Gr, T(n.$t("lr_tracking.coordinates")) + ": " + T(e.trip.position.latitude.toFixed(6)) + ", " + T(e.trip.position.longitude.toFixed(6)), 1),
                    s("div", Kr, [s("a", {
                        href: d.value,
                        target: "_blank",
                        rel: "noopener noreferrer",
                        class: "font-medium text-primary-600"
                    }, T(n.$t("lr_tracking.open_maps")), 9, qr), e.trip.position.address ? (y(), o("a", Jr, T(n.$t("lr_tracking.osm_attribution")), 1)) : a("", !0)]),
                    s("dl", Yr, [
                        s("div", null, [s("dt", Xr, T(n.$t("lr_tracking.last_gps")), 1), s("dd", {
                            class: "mt-1 text-body",
                            title: m(e.trip.position.fix_time)
                        }, T(p(e.trip.position.server_time)), 9, Zr)]),
                        s("div", null, [s("dt", Qr, T(n.$t("lr_tracking.speed")), 1), s("dd", $r, [c(T(e.trip.position.speed_kmh ?? "—"), 1), e.trip.position.speed_kmh == null ? a("", !0) : (y(), o("span", ei, " km/h"))])]),
                        s("div", null, [s("dt", ti, T(n.$t("lr_tracking.accuracy")), 1), s("dd", ni, [c(T(e.trip.position.accuracy ?? "—"), 1), e.trip.position.accuracy == null ? a("", !0) : (y(), o("span", ri, " m"))])])
                    ])
                ], 64)) : (y(), o("p", ii, T(e.trip.assignment ? n.$t("lr_tracking.no_position") : n.$t("lr_tracking.not_started")), 1))], 8, Ur),
                s("div", ai, [s("p", oi, [s("span", si, T(n.$t("lr_tracking.device")) + ":", 1), c(" " + T(e.trip.assignment?.device.label || n.$t("lr_tracking.no_device")), 1)]), e.canManage ? (y(), o(t, { key: 0 }, [
                    s("label", ci, [s("span", li, T(e.trip.assignment ? n.$t("lr_tracking.change_phone") : n.$t("lr_tracking.choose_device")), 1), A(s("select", {
                        "onUpdate:modelValue": r[0] ||= (e) => i.value = e,
                        class: "w-full",
                        disabled: e.busy
                    }, [s("option", di, T(n.$t("lr_tracking.choose_device")), 1), (y(!0), o(t, null, S(e.devices, (e) => (y(), o("option", {
                        key: e.id,
                        value: e.id
                    }, T(e.label) + " · " + T(e.driver_name || "—"), 9, fi))), 128))], 8, ui), [[
                        ee,
                        i.value,
                        void 0,
                        { number: !0 }
                    ]])]),
                    s("div", pi, [
                        s("button", {
                            type: "button",
                            class: "rounded-md bg-btn-primary px-3 py-2 text-sm text-white",
                            disabled: e.busy || !i.value || !e.devices.length || i.value === e.trip.assignment?.device.id,
                            onClick: r[1] ||= (e) => n.$emit("start")
                        }, T(e.trip.assignment ? n.$t("lr_tracking.change_device_action") : n.$t("lr_tracking.start")), 9, mi),
                        s("button", {
                            type: "button",
                            class: "rounded-md border border-line-default px-3 py-2 text-sm text-body",
                            disabled: e.busy,
                            onClick: r[2] ||= (e) => n.$emit("register")
                        }, T(n.$t("lr_tracking.register_first")), 9, hi),
                        e.trip.assignment ? (y(), o("button", {
                            key: 0,
                            type: "button",
                            class: "rounded-md border border-danger px-3 py-2 text-sm text-danger",
                            disabled: e.busy,
                            onClick: r[3] ||= (e) => n.$emit("stop")
                        }, T(n.$t("lr_tracking.stop")), 9, gi)) : a("", !0)
                    ]),
                    !e.devices.length && !e.trip.assignment ? (y(), o("p", _i, T(n.$t("lr_tracking.no_devices")), 1)) : a("", !0)
                ], 64)) : a("", !0)]),
                s("div", vi, [s("button", {
                    type: "button",
                    class: "text-sm text-primary-600",
                    disabled: e.refreshing,
                    onClick: r[4] ||= (e) => n.$emit("refresh")
                }, T(n.$t("lr_dispatch.refresh")), 9, yi)])
            ]);
        };
    }
}), xi = {
    class: "space-y-4",
    "aria-labelledby": "track-live-heading"
}, Si = { class: "flex flex-col justify-between gap-3 xl:flex-row xl:items-center" }, Ci = {
    id: "track-live-heading",
    class: "text-lg font-semibold text-heading"
}, wi = { class: "text-sm text-muted" }, Ti = {
    key: 0,
    class: "mt-1 text-xs text-subtle"
}, Ei = { class: "flex flex-wrap gap-2" }, Di = ["disabled"], Oi = { class: "grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-6" }, ki = ["onClick"], Ai = { class: "block text-xs text-subtle" }, ji = { class: "mt-1 block text-xl font-semibold text-heading" }, Mi = {
    key: 0,
    role: "alert",
    class: "rounded-md bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Ni = { class: "flex flex-col gap-2 md:flex-row" }, Pi = { class: "flex-1 text-sm text-body" }, Fi = { class: "sr-only" }, Ii = ["placeholder"], Li = { class: "text-sm text-body" }, Ri = { class: "sr-only" }, zi = { value: "" }, Bi = ["value"], Vi = ["aria-label"], Hi = {
    key: 0,
    class: "rounded-lg border border-line-default bg-surface p-5 text-sm text-muted"
}, Ui = {
    key: 1,
    class: "rounded-lg border border-line-default bg-surface p-5 text-sm text-muted"
}, Wi = { class: "flex items-center justify-between gap-4" }, Gi = {
    id: "devices-tracking-title",
    class: "text-lg font-semibold text-heading"
}, Ki = ["aria-label"], qi = { class: "mt-4 text-sm text-muted" }, Ji = { class: "mt-4 space-y-2" }, Yi = { class: "font-medium text-heading" }, Xi = { class: "text-muted" }, Zi = { key: 0 }, Qi = { class: "mt-2 text-xs text-subtle" }, $i = { class: "break-all text-body" }, ea = { class: "text-xs text-subtle" }, ta = { class: "break-all text-body" }, na = { class: "font-medium text-heading" }, ra = { class: "block text-sm text-body" }, ia = { class: "mb-1 block" }, aa = { class: "grid gap-3 md:grid-cols-2" }, oa = { class: "block text-sm text-body" }, sa = { class: "mb-1 block" }, ca = { class: "block text-sm text-body" }, la = { class: "mb-1 block" }, ua = ["disabled"], da = {
    key: 0,
    class: "mt-4 rounded-md bg-alert-success-bg p-3 text-sm text-alert-success-text"
}, fa = { class: "font-medium" }, pa = { class: "mt-2" }, ma = { class: "break-all" }, ha = { class: "break-all" }, ga = { class: "mt-2" }, _a = {
    key: 1,
    role: "alert",
    class: "mt-4 rounded-md bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, va = /* @__PURE__ */ u({
    __name: "LrLiveTracking",
    props: { client: { type: [Function, Object] } },
    setup(e) {
        let n = e, { t: l } = sr(), u = x(null), d = x([]), f = x(!1), p = x(""), v = x(""), C = x(""), w = x(""), E = x(null), k = x(null), j = x(""), M = x(!1), N = x(null), P = x(null), ne = x(null), F = b({
            label: "",
            driver_name: "",
            driver_phone: ""
        }), I = b({}), re = [
            "LIVE",
            "DELAYED",
            "STALE",
            "OFFLINE",
            "WAITING",
            "UNTRACKED"
        ], L = null, ie, ae = 0, R = r(() => {
            let e = u.value?.summary;
            return [
                "active",
                "live",
                "delayed",
                "stale",
                "offline",
                "untracked"
            ].map((t) => ({
                key: t,
                value: e?.[t] ?? 0
            }));
        }), z = r(() => d.value.filter((e) => e.status === "ACTIVE")), oe = r(() => {
            let e = C.value.trim().toLowerCase();
            return u.value?.trips.filter((t) => {
                let n = !w.value || (w.value === "active" ? t.assignment !== null : t.status.toLowerCase() === w.value.toLowerCase()), r = [
                    t.number,
                    t.lorry_no,
                    t.driver,
                    t.driver_phone,
                    ...t.lrs.flatMap((e) => [
                        e.number,
                        e.from,
                        e.to
                    ])
                ].filter(Boolean).join(" ").toLowerCase();
                return n && (!e || r.includes(e));
            }) || [];
        });
        function B(e) {
            let t = new Set((u.value?.trips || []).filter((t) => t.id !== e.id).map((e) => e.assignment?.device.id).filter((e) => typeof e == "number"));
            return z.value.filter((e) => !t.has(e.id));
        }
        async function V() {
            let e = ++ae;
            f.value = !0;
            try {
                let t = await hr(n.client);
                if (e !== ae) return;
                u.value = t.data, v.value = (/* @__PURE__ */ new Date()).toLocaleTimeString(), p.value = "";
                for (let e of u.value.trips) {
                    let t = B(e), n = e.assignment?.device.id;
                    (!I[e.id] || !t.some((t) => t.id === I[e.id])) && (I[e.id] = n ?? t[0]?.id ?? 0);
                }
            } catch (t) {
                e === ae && (p.value = ce(t, l("lr_tracking.load_error")));
            } finally {
                e === ae && (f.value = !1);
            }
        }
        async function se() {
            await Promise.all([V(), H()]);
        }
        function ce(e, t) {
            return (e?.response)?.data?.message || t;
        }
        async function H() {
            try {
                d.value = (await gr(n.client)).data;
                for (let e of u.value?.trips || []) I[e.id] || (I[e.id] = e.assignment?.device.id ?? B(e)[0]?.id ?? 0);
            } catch (e) {
                j.value = ce(e, l("lr_tracking.devices_error"));
            }
        }
        async function U(e) {
            P.value = e ?? null, k.value = "devices", j.value = "", await H();
        }
        function W() {
            k.value = null, j.value = "", P.value = null, ne.value = null;
        }
        O(k, async (e) => {
            e ? (L = document.activeElement instanceof HTMLElement ? document.activeElement : null, await m(), E.value?.querySelector("button")?.focus()) : (L?.focus(), L = null);
        });
        function G(e) {
            if (!k.value) return;
            if (e.key === "Escape") {
                e.preventDefault(), W();
                return;
            }
            if (e.key !== "Tab" || !E.value) return;
            let t = Array.from(E.value.querySelectorAll("button, a[href], input, select, textarea, [tabindex]:not([tabindex=\"-1\"])")).filter((e) => !e.hasAttribute("disabled"));
            if (!t.length) return;
            let n = t[0], r = t[t.length - 1];
            e.shiftKey && document.activeElement === n ? (e.preventDefault(), r.focus()) : !e.shiftKey && document.activeElement === r && (e.preventDefault(), n.focus());
        }
        async function K() {
            M.value = !0, j.value = "";
            try {
                let e = await _r(n.client, {
                    label: F.label,
                    driver_name: F.driver_name || null,
                    driver_phone: F.driver_phone || null
                });
                ne.value = e.data.setup || null, P.value && (I[P.value] = e.data.id), Object.assign(F, {
                    label: "",
                    driver_name: "",
                    driver_phone: ""
                }), await H();
            } catch (e) {
                j.value = ce(e, l("lr_tracking.register_error"));
            } finally {
                M.value = !1;
            }
        }
        async function q(e) {
            let t = I[e.id];
            if (t) {
                N.value = e.id, p.value = "";
                try {
                    await vr(n.client, e.id, t), await V();
                } catch (e) {
                    p.value = ce(e, l("lr_tracking.start_error"));
                } finally {
                    N.value = null;
                }
            }
        }
        async function J(e) {
            if (window.confirm(l("lr_tracking.stop_confirm"))) {
                N.value = e.id, p.value = "";
                try {
                    await yr(n.client, e.id), I[e.id] = 0, await V();
                } catch (e) {
                    p.value = ce(e, l("lr_tracking.stop_error"));
                } finally {
                    N.value = null;
                }
            }
        }
        return _(async () => {
            document.addEventListener("keydown", G), await Promise.all([V(), H()]);
            let e = Math.max(10, u.value?.refresh_seconds || 25);
            ie = setInterval(() => {
                document.visibilityState === "visible" && !k.value && V();
            }, e * 1e3);
        }), g(() => {
            document.removeEventListener("keydown", G), ie && clearInterval(ie);
        }), (e, n) => (y(), o("section", xi, [
            s("div", Si, [s("div", null, [
                s("h2", Ci, T(e.$t("lr_tracking.title")), 1),
                s("p", wi, T(e.$t("lr_tracking.subtitle")), 1),
                v.value ? (y(), o("p", Ti, T(e.$t("lr_tracking.updated", { time: v.value })), 1)) : a("", !0)
            ]), s("div", Ei, [s("button", {
                type: "button",
                class: "rounded-md border border-line-default px-3 py-2 text-sm text-body",
                disabled: f.value,
                onClick: se
            }, T(e.$t("lr_dispatch.refresh")), 9, Di), u.value?.capabilities.manage ? (y(), o("button", {
                key: 0,
                type: "button",
                class: "rounded-md border border-line-default px-3 py-2 text-sm text-body",
                onClick: n[0] ||= (e) => U()
            }, T(e.$t("lr_tracking.devices")), 1)) : a("", !0)])]),
            s("div", Oi, [(y(!0), o(t, null, S(R.value, (t) => (y(), o("button", {
                key: t.key,
                type: "button",
                class: h(["rounded-lg border bg-surface p-3 text-left", w.value === t.key ? "border-primary-500" : "border-line-default"]),
                onClick: (e) => w.value = w.value === t.key ? "" : t.key
            }, [s("span", Ai, T(e.$t(`lr_tracking.summary.${t.key}`)), 1), s("span", ji, T(t.value), 1)], 10, ki))), 128))]),
            p.value ? (y(), o("p", Mi, T(p.value), 1)) : a("", !0),
            s("div", Ni, [s("label", Pi, [s("span", Fi, T(e.$t("lr_tracking.search")), 1), A(s("input", {
                "onUpdate:modelValue": n[1] ||= (e) => C.value = e,
                type: "search",
                class: "w-full",
                placeholder: e.$t("lr_tracking.search")
            }, null, 8, Ii), [[D, C.value]])]), s("label", Li, [s("span", Ri, T(e.$t("lr_tracking.status")), 1), A(s("select", {
                "onUpdate:modelValue": n[2] ||= (e) => w.value = e,
                class: "w-full md:w-52"
            }, [s("option", zi, T(e.$t("lr_tracking.all_statuses")), 1), (y(), o(t, null, S(re, (t) => s("option", {
                key: t,
                value: t
            }, T(e.$t(`lr_tracking.statuses.${t}`)), 9, Bi)), 64))], 512), [[ee, w.value]])])]),
            s("section", {
                class: "grid items-start gap-4 xl:grid-cols-2",
                "aria-label": e.$t("lr_tracking.trips")
            }, [f.value && !u.value ? (y(), o("p", Hi, T(e.$t("lr_dispatch.loading")), 1)) : oe.value.length ? a("", !0) : (y(), o("p", Ui, T(e.$t("lr_tracking.empty")), 1)), (y(!0), o(t, null, S(oe.value, (e) => (y(), i(bi, {
                key: e.id,
                modelValue: I[e.id],
                "onUpdate:modelValue": (t) => I[e.id] = t,
                trip: e,
                devices: B(e),
                "can-manage": u.value?.capabilities.manage === !0,
                busy: N.value === e.id,
                refreshing: f.value,
                onStart: (t) => q(e),
                onStop: (t) => J(e),
                onRegister: (t) => U(e.id),
                onRefresh: se
            }, null, 8, [
                "modelValue",
                "onUpdate:modelValue",
                "trip",
                "devices",
                "can-manage",
                "busy",
                "refreshing",
                "onStart",
                "onStop",
                "onRegister"
            ]))), 128))], 8, Vi),
            k.value ? (y(), o("div", {
                key: 1,
                class: "fixed inset-0 z-[1000] flex items-center justify-center bg-black/40 p-4",
                role: "presentation",
                onClick: te(W, ["self"])
            }, [s("section", {
                ref_key: "dialogElement",
                ref: E,
                tabindex: "-1",
                class: "max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-lg border border-line-default bg-surface p-5 shadow-xl",
                role: "dialog",
                "aria-modal": "true",
                "aria-labelledby": "devices-tracking-title"
            }, [
                s("div", Wi, [s("h3", Gi, T(e.$t("lr_tracking.devices")), 1), s("button", {
                    type: "button",
                    class: "rounded-md border border-line-default px-3 py-1 text-sm text-body",
                    "aria-label": e.$t("general.close"),
                    onClick: W
                }, "×", 8, Ki)]),
                k.value === "devices" ? (y(), o(t, { key: 0 }, [
                    s("p", qi, T(e.$t("lr_tracking.device_explanation")), 1),
                    s("div", Ji, [(y(!0), o(t, null, S(d.value, (n) => (y(), o("article", {
                        key: n.id,
                        class: "rounded-md border border-line-default p-3 text-sm"
                    }, [
                        s("p", Yi, T(n.label), 1),
                        s("p", Xi, [c(T(n.driver_name || "—"), 1), n.driver_phone ? (y(), o("span", Zi, " · " + T(n.driver_phone), 1)) : a("", !0)]),
                        n.setup ? (y(), o(t, { key: 0 }, [s("p", Qi, [c(T(e.$t("lr_tracking.server_url")) + ": ", 1), s("code", $i, T(n.setup.server_url || "—"), 1)]), s("p", ea, [c(T(e.$t("lr_tracking.device_id")) + ": ", 1), s("code", ta, T(n.setup.device_id), 1)])], 64)) : a("", !0)
                    ]))), 128))]),
                    s("form", {
                        class: "mt-5 space-y-3 border-t border-line-default pt-4",
                        onSubmit: te(K, ["prevent"])
                    }, [
                        s("h4", na, T(e.$t("lr_tracking.add_device")), 1),
                        s("label", ra, [s("span", ia, T(e.$t("lr_tracking.device_label")), 1), A(s("input", {
                            "onUpdate:modelValue": n[3] ||= (e) => F.label = e,
                            required: "",
                            maxlength: "100",
                            class: "w-full"
                        }, null, 512), [[
                            D,
                            F.label,
                            void 0,
                            { trim: !0 }
                        ]])]),
                        s("div", aa, [s("label", oa, [s("span", sa, T(e.$t("lr_tracking.driver_name")), 1), A(s("input", {
                            "onUpdate:modelValue": n[4] ||= (e) => F.driver_name = e,
                            class: "w-full"
                        }, null, 512), [[
                            D,
                            F.driver_name,
                            void 0,
                            { trim: !0 }
                        ]])]), s("label", ca, [s("span", la, T(e.$t("lr_tracking.driver_phone")), 1), A(s("input", {
                            "onUpdate:modelValue": n[5] ||= (e) => F.driver_phone = e,
                            maxlength: "40",
                            class: "w-full"
                        }, null, 512), [[
                            D,
                            F.driver_phone,
                            void 0,
                            { trim: !0 }
                        ]])])]),
                        s("button", {
                            type: "submit",
                            class: "rounded-md bg-btn-primary px-3 py-2 text-sm text-white",
                            disabled: M.value
                        }, T(e.$t("lr_tracking.register")), 9, ua)
                    ], 32),
                    ne.value ? (y(), o("div", da, [
                        s("p", fa, T(e.$t("lr_tracking.setup_created")), 1),
                        s("p", pa, [c(T(e.$t("lr_tracking.server_url")) + ": ", 1), s("code", ma, T(ne.value.server_url || "—"), 1)]),
                        s("p", null, [c(T(e.$t("lr_tracking.device_id")) + ": ", 1), s("code", ha, T(ne.value.device_id), 1)]),
                        s("p", ga, T(e.$t("lr_tracking.setup_steps")), 1)
                    ])) : a("", !0),
                    P.value ? (y(), o("button", {
                        key: 1,
                        type: "button",
                        class: "mt-4 rounded-md bg-btn-primary px-3 py-2 text-sm text-white",
                        onClick: W
                    }, T(e.$t("lr_tracking.back_to_card")), 1)) : a("", !0)
                ], 64)) : a("", !0),
                j.value ? (y(), o("p", _a, T(j.value), 1)) : a("", !0)
            ], 512)])) : a("", !0)
        ]));
    }
});
//#endregion
//#region resources/js/support/period.ts
function ya(e) {
    return `${e.getFullYear()}-${String(e.getMonth() + 1).padStart(2, "0")}-${String(e.getDate()).padStart(2, "0")}`;
}
function ba(e) {
    let t = /* @__PURE__ */ new Date(), n = new Date(t.getFullYear(), t.getMonth(), t.getDate()), r = new Date(n);
    return e === "week" ? (n.setDate(n.getDate() - (n.getDay() + 6) % 7), r = new Date(n), r.setDate(r.getDate() + 6)) : e === "month" ? (n = new Date(t.getFullYear(), t.getMonth(), 1), r = new Date(t.getFullYear(), t.getMonth() + 1, 0)) : e === "year" && (n = new Date(t.getFullYear(), 0, 1), r = new Date(t.getFullYear(), 11, 31)), {
        from: ya(n),
        to: ya(r)
    };
}
function xa(e) {
    return [
        "today",
        "week",
        "month",
        "year"
    ].map((t) => ({
        key: t,
        label: e(`lr_dispatch.periods.${t}`),
        range: () => ba(t)
    }));
}
//#endregion
//#region resources/js/pages/LrControlTowerPage.vue?vue&type=script&setup=true&lang.ts
var Sa = { class: "space-y-5 p-4 md:p-6" }, Ca = { class: "flex flex-col justify-between gap-3 sm:flex-row sm:items-center" }, wa = { class: "text-2xl font-semibold text-heading" }, Ta = { class: "text-sm text-muted" }, Ea = {
    key: 0,
    class: "text-xs text-subtle"
}, Da = { class: "flex flex-wrap items-center gap-2" }, Oa = ["disabled"], ka = { class: "flex gap-2 border-b border-line-default" }, Aa = ["onClick"], ja = {
    key: 0,
    class: "rounded bg-alert-error-bg p-3 text-sm text-alert-error-text"
}, Ma = { class: "grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6" }, Na = { class: "text-xs text-subtle" }, Pa = { class: "md:hidden" }, Fa = {
    class: "sticky z-10 -mx-4 border-y border-line-default glass px-4 py-2",
    style: { top: "var(--app-top-inset)" }
}, Ia = ["aria-label"], La = [
    "id",
    "aria-selected",
    "tabindex",
    "onClick"
], Ra = { class: "text-xs tabular opacity-70" }, za = ["aria-labelledby"], Ba = { class: "space-y-2" }, Va = {
    key: 0,
    class: "p-4 text-center text-sm text-subtle"
}, Ha = { class: "hidden gap-4 md:grid md:grid-cols-2 xl:grid-cols-4" }, Ua = { class: "mb-3 flex items-center justify-between px-1" }, Wa = { class: "flex items-center gap-2 font-semibold text-heading" }, Ga = { class: "rounded-full bg-surface-tertiary px-2 py-0.5 text-xs text-muted" }, Ka = { class: "space-y-2" }, qa = {
    key: 0,
    class: "p-4 text-center text-sm text-subtle"
}, Ja = {
    key: 1,
    class: "grid gap-4 lg:grid-cols-2"
}, Ya = { class: "flex items-start justify-between gap-3" }, Xa = {
    key: 1,
    class: "font-semibold text-heading"
}, Za = { class: "mt-1 text-lg font-semibold text-heading" }, Qa = { class: "text-sm text-muted" }, $a = { class: "rounded bg-surface-tertiary px-2 py-1 text-xs font-semibold text-muted" }, eo = { class: "mt-3 grid grid-cols-3 gap-2 text-center text-sm" }, to = { class: "rounded bg-surface-secondary p-2" }, no = { class: "text-xs text-subtle" }, ro = { class: "font-semibold text-heading" }, io = { class: "rounded bg-surface-secondary p-2" }, ao = { class: "text-xs text-subtle" }, oo = { class: "font-semibold text-heading" }, so = { class: "rounded bg-surface-secondary p-2" }, co = { class: "text-xs text-subtle" }, lo = { class: "font-semibold text-heading" }, uo = { class: "mt-3 flex flex-wrap gap-2" }, fo = { class: "mt-3 flex justify-end text-sm" }, po = ["onClick"], mo = /* @__PURE__ */ u({
    __name: "LrControlTowerPage",
    props: { client: { type: [Function, Object] } },
    setup(e) {
        let { t: n } = sr(), u = e, d = x(null), f = x(!1), p = x(""), v = x(""), w = x(null), E = x("board"), ee = x("BOOKED"), D = r(() => [
            "board",
            "trips",
            ...d.value?.capabilities.view_tracking ? ["track-live"] : []
        ]), O = b({
            customerId: "",
            lrNumber: ""
        }), A = x({
            preset: "month",
            ...ba("month")
        }), M = x(!1), N, P = 0, ne = r(() => {
            let e = d.value?.summary;
            return e ? [
                {
                    key: "total_lrs",
                    value: e.total_lrs
                },
                {
                    key: "in_transit",
                    value: e.in_transit
                },
                {
                    key: "attention",
                    value: e.attention,
                    danger: e.attention > 0
                },
                {
                    key: "pod_missing",
                    value: e.pod_missing,
                    danger: e.pod_missing > 0
                },
                {
                    key: "not_invoiced",
                    value: e.not_invoiced
                }
            ] : [];
        }), F = r(() => xa(n)), I = r(() => {
            let e = d.value?.period.from || A.value.from, t = d.value?.period.to || A.value.to;
            return e && t ? `${e} – ${t}` : "";
        });
        function re(e) {
            let t = O.lrNumber.trim().toLowerCase();
            return (!O.customerId || e.consignor_id === Number(O.customerId)) && (!t || e.number.toLowerCase().includes(t));
        }
        let L = r(() => d.value?.columns.map((e) => ({
            ...e,
            cards: e.cards.filter(re)
        })) || []), ie = r(() => L.value.flatMap((e) => e.cards)), ae = r(() => new Map(ie.value.map((e) => [e.id, e]))), R = r(() => L.value), z = r(() => R.value.find((e) => e.status === ee.value) ?? R.value[0]);
        function oe(e) {
            ee.value = e, m(() => document.getElementById(`dispatch-stage-tab-${e}`)?.focus());
        }
        function B(e) {
            let t = (R.value.findIndex((e) => e.status === z.value?.status) + e + R.value.length) % R.value.length, n = R.value[t];
            n && oe(n.status);
        }
        function V(e) {
            let t = e < 0 ? R.value.at(-1) : R.value[0];
            t && oe(t.status);
        }
        let se = r(() => d.value?.trips.map((e) => {
            let t = e.lrs.filter((e) => ae.value.has(e.id));
            return {
                ...e,
                lrs: t,
                lr_count: t.length,
                pod_count: t.filter((e) => e.has_pod).length,
                pod_pending_count: t.filter((e) => e.pod_pending).length,
                attention: t.filter((e) => ae.value.get(e.id)?.needs_attention).length
            };
        }).filter((e) => e.lrs.length > 0) || []);
        function ce() {
            H();
        }
        async function H() {
            let e = ++P;
            f.value = !0;
            try {
                let t = await mr(u.client, {
                    from: A.value.from || "",
                    to: A.value.to || ""
                });
                if (e !== P) return;
                d.value = t.data, v.value = (/* @__PURE__ */ new Date()).toLocaleTimeString(), p.value = "";
            } catch {
                e === P && (p.value = n("lr_dispatch.load_error"));
            } finally {
                e === P && (f.value = !1);
            }
        }
        function U() {
            M.value && W(), M.value = !M.value;
        }
        function W() {
            Object.assign(O, {
                customerId: "",
                lrNumber: ""
            });
        }
        function G(e) {
            return {
                BOOKED: "bg-status-blue",
                IN_TRANSIT: "bg-status-yellow",
                DELIVERED: "bg-status-green",
                SETTLED: "bg-status-purple"
            }[e];
        }
        async function K(e) {
            w.value = e, await m(), window.print(), w.value = null;
        }
        return _(() => {
            try {
                let e = JSON.parse(sessionStorage.getItem("lr-dispatch.filters") || "null");
                e?.period && typeof e.period.preset == "string" && (A.value = {
                    preset: e.period.preset,
                    from: e.period.from || null,
                    to: e.period.to || null
                }), Object.assign(O, {
                    customerId: e?.filters?.customerId || "",
                    lrNumber: e?.filters?.lrNumber || ""
                });
            } catch {}
            H(), N = setInterval(() => {
                document.visibilityState === "visible" && E.value !== "track-live" && H();
            }, 6e4);
        }), g(() => {
            sessionStorage.setItem("lr-dispatch.filters", JSON.stringify({
                period: A.value,
                filters: O
            })), N && clearInterval(N);
        }), (e, n) => {
            let r = C("BasePeriodPicker"), m = C("BaseIcon"), g = C("BaseButton"), _ = C("BaseCustomerSelectInput"), b = C("BaseInputGroup"), x = C("BaseInput"), N = C("BaseFilterWrapper"), P = C("router-link");
            return y(), o("div", Sa, [
                s("header", Ca, [s("div", null, [
                    s("h1", wa, T(e.$t("lr_dispatch.title")), 1),
                    s("p", Ta, T(e.$t("lr_dispatch.explanation")), 1),
                    v.value ? (y(), o("p", Ea, T(e.$t("lr_dispatch.last_updated", { time: v.value })), 1)) : a("", !0)
                ]), s("div", Da, [
                    E.value === "track-live" ? a("", !0) : (y(), i(r, {
                        key: 0,
                        modelValue: A.value,
                        "onUpdate:modelValue": [n[0] ||= (e) => A.value = e, ce],
                        presets: F.value,
                        summary: I.value
                    }, null, 8, [
                        "modelValue",
                        "presets",
                        "summary"
                    ])),
                    E.value === "track-live" ? a("", !0) : (y(), i(g, {
                        key: 1,
                        variant: "primary-outline",
                        "aria-expanded": M.value,
                        onClick: U
                    }, {
                        right: k((e) => [l(m, {
                            name: M.value ? "XMarkIcon" : "FunnelIcon",
                            class: h(e.class)
                        }, null, 8, ["name", "class"])]),
                        default: k(() => [c(T(e.$t("general.filter")) + " ", 1)]),
                        _: 1
                    }, 8, ["aria-expanded"])),
                    E.value === "track-live" ? a("", !0) : (y(), o("button", {
                        key: 2,
                        type: "button",
                        class: "rounded-md border border-line-default px-3 py-2 text-sm text-body",
                        disabled: f.value,
                        onClick: H
                    }, [l(m, {
                        name: "ArrowPathIcon",
                        class: "mr-1 inline size-4"
                    }), c(T(e.$t("lr_dispatch.refresh")), 1)], 8, Oa))
                ])]),
                s("nav", ka, [(y(!0), o(t, null, S(D.value, (t) => (y(), o("button", {
                    key: t,
                    type: "button",
                    class: h(["border-b-2 px-4 py-2 text-sm font-medium", E.value === t ? "border-primary-500 text-primary-600" : "border-transparent text-muted"]),
                    onClick: (e) => E.value = t
                }, T(e.$t(`lr_dispatch.views.${t}`)), 11, Aa))), 128))]),
                p.value && E.value !== "track-live" ? (y(), o("p", ja, T(p.value), 1)) : a("", !0),
                d.value && E.value !== "track-live" ? (y(), o(t, { key: 1 }, [
                    s("section", Ma, [(y(!0), o(t, null, S(ne.value, (t) => (y(), o("div", {
                        key: t.key,
                        class: "rounded-lg border border-line-default bg-surface p-3"
                    }, [s("p", Na, T(e.$t(`lr_dispatch.kpis.${t.key}`)), 1), s("p", { class: h(["mt-1 text-lg font-semibold", t.danger ? "text-danger" : "text-heading"]) }, T(t.value), 3)]))), 128))]),
                    l(N, {
                        show: M.value,
                        "row-on-xl": !0,
                        onClear: W
                    }, {
                        default: k(() => [l(b, { label: e.$t("customers.customer", 1) }, {
                            default: k(() => [l(_, {
                                modelValue: O.customerId,
                                "onUpdate:modelValue": n[1] ||= (e) => O.customerId = e,
                                placeholder: e.$t("customers.type_or_click"),
                                "value-prop": "id",
                                label: "name"
                            }, null, 8, ["modelValue", "placeholder"])]),
                            _: 1
                        }, 8, ["label"]), l(b, {
                            label: e.$t("lr_dispatch.lr_number_search"),
                            class: "xl:min-w-64 xl:flex-1"
                        }, {
                            default: k(() => [l(x, {
                                modelValue: O.lrNumber,
                                "onUpdate:modelValue": n[2] ||= (e) => O.lrNumber = e,
                                type: "search"
                            }, {
                                left: k((e) => [l(m, {
                                    name: "HashtagIcon",
                                    class: h(e.class)
                                }, null, 8, ["class"])]),
                                _: 1
                            }, 8, ["modelValue"])]),
                            _: 1
                        }, 8, ["label"])]),
                        _: 1
                    }, 8, ["show"]),
                    E.value === "board" ? (y(), o(t, { key: 0 }, [s("section", Pa, [s("div", Fa, [s("div", {
                        class: "flex gap-2 overflow-x-auto [scrollbar-width:none]",
                        role: "tablist",
                        "aria-label": e.$t("lr_dispatch.all_stages")
                    }, [(y(!0), o(t, null, S(R.value, (t) => (y(), o("button", {
                        id: `dispatch-stage-tab-${t.status}`,
                        key: t.status,
                        type: "button",
                        role: "tab",
                        class: h(["flex h-9 shrink-0 items-center gap-2 whitespace-nowrap rounded-full border px-3.5 text-sm font-medium focus:outline-hidden focus-visible:ring-2 focus-visible:ring-focus", z.value?.status === t.status ? "border-transparent bg-heading text-surface" : "border-line-default bg-surface text-body"]),
                        "aria-selected": z.value?.status === t.status,
                        "aria-controls": "dispatch-stage-panel",
                        tabindex: z.value?.status === t.status ? 0 : -1,
                        onClick: (e) => ee.value = t.status,
                        onKeydown: [
                            n[3] ||= j(te((e) => B(-1), ["prevent"]), ["left"]),
                            n[4] ||= j(te((e) => B(1), ["prevent"]), ["right"]),
                            n[5] ||= j(te((e) => V(0), ["prevent"]), ["home"]),
                            n[6] ||= j(te((e) => V(-1), ["prevent"]), ["end"])
                        ]
                    }, [
                        s("span", { class: h(["size-2 rounded-full", G(t.status)]) }, null, 2),
                        c(" " + T(e.$t(`lr_dispatch.stages.${t.status}`)) + " ", 1),
                        s("span", Ra, T(t.cards.length), 1)
                    ], 42, La))), 128))], 8, Ia)]), z.value ? (y(), o("div", {
                        key: 0,
                        id: "dispatch-stage-panel",
                        role: "tabpanel",
                        "aria-labelledby": `dispatch-stage-tab-${z.value.status}`,
                        class: "mt-3 rounded-lg bg-surface-secondary p-2"
                    }, [s("div", Ba, [(y(!0), o(t, null, S(z.value.cards, (e) => (y(), i(Pr, {
                        key: e.id,
                        card: e
                    }, null, 8, ["card"]))), 128)), z.value.cards.length ? a("", !0) : (y(), o("p", Va, T(e.$t("lr_dispatch.empty_stage")), 1))])], 8, za)) : a("", !0)]), s("section", Ha, [(y(!0), o(t, null, S(L.value, (n) => (y(), o("div", {
                        key: n.status,
                        class: "min-w-0 rounded-lg bg-surface-secondary p-2"
                    }, [s("div", Ua, [s("h2", Wa, [s("span", { class: h(["size-2 rounded-full", G(n.status)]) }, null, 2), c(T(e.$t(`lr_dispatch.stages.${n.status}`)), 1)]), s("span", Ga, T(n.cards.length), 1)]), s("div", Ka, [(y(!0), o(t, null, S(n.cards, (e) => (y(), i(Pr, {
                        key: e.id,
                        card: e
                    }, null, 8, ["card"]))), 128)), n.cards.length ? a("", !0) : (y(), o("p", qa, T(e.$t("lr_dispatch.empty_stage")), 1))])]))), 128))])], 64)) : E.value === "trips" ? (y(), o("section", Ja, [(y(!0), o(t, null, S(se.value, (n) => (y(), o("article", {
                        key: n.id,
                        class: h(["rounded-lg border border-line-default bg-surface p-4", { "print-trip": w.value === n.id }])
                    }, [
                        s("div", Ya, [s("div", null, [
                            d.value.capabilities.view_documents ? (y(), i(P, {
                                key: 0,
                                to: n.view_url,
                                class: "font-semibold text-primary-600"
                            }, {
                                default: k(() => [c(T(n.number), 1)]),
                                _: 2
                            }, 1032, ["to"])) : (y(), o("span", Xa, T(n.number), 1)),
                            s("h3", Za, T(n.lorry_no || "-"), 1),
                            s("p", Qa, T(n.formatted_date) + " · " + T(n.driver || "-") + " · " + T(n.owner || "-"), 1)
                        ]), s("span", $a, T(n.status), 1)]),
                        s("div", eo, [
                            s("div", to, [s("p", no, T(e.$t("lr_dispatch.lrs")), 1), s("p", ro, T(n.lr_count), 1)]),
                            s("div", io, [s("p", ao, T(e.$t("lr_dispatch.pod")), 1), s("p", oo, T(n.pod_count) + "/" + T(n.lr_count), 1)]),
                            s("div", so, [s("p", co, T(e.$t("lr_dispatch.kpis.attention")), 1), s("p", lo, T(n.attention), 1)])
                        ]),
                        s("div", uo, [(y(!0), o(t, null, S(n.lrs, (e) => (y(), i(P, {
                            key: e.id,
                            to: `/admin/modules/lr-receipts/dispatch-board/${e.id}/related-documents`,
                            class: "rounded border border-line-default px-2 py-1 text-xs text-body"
                        }, {
                            default: k(() => [c(T(e.number) + " · " + T(e.from) + " → " + T(e.to) + " · " + T(e.has_pod ? "POD ✓" : e.pod_pending ? "POD ?" : "POD —"), 1)]),
                            _: 2
                        }, 1032, ["to"]))), 128))]),
                        s("div", fo, [s("button", {
                            type: "button",
                            class: "text-primary-600",
                            onClick: (e) => K(n.id)
                        }, T(e.$t("lr_dispatch.print_manifest")), 9, po)])
                    ], 2))), 128))])) : a("", !0)
                ], 64)) : a("", !0),
                E.value === "track-live" ? (y(), i(va, {
                    key: 2,
                    client: u.client
                }, null, 8, ["client"])) : a("", !0)
            ]);
        };
    }
});
function ho(e, t) {
    return u({ setup: (n, { attrs: r }) => () => d(t, {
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
function go(e) {
    e.registerPage({
        id: "dispatch-board",
        module: "lr-receipts",
        path: "dispatch-board",
        component: ho(e, mo),
        meta: {
            ability: "lr-receipts:view-dispatch-board",
            title: "lr_dispatch.title"
        }
    });
}
//#endregion
//#region resources/js/init.ts
window.InvoiceShelf.booting((e, t, n) => {
    n.addMessages({ en: N }), go(n);
});
//#endregion
