const { Fragment: e, computed: t, createBlock: n, createCommentVNode: r, createElementBlock: i, createElementVNode: a, createTextVNode: o, createVNode: s, defineComponent: c, getCurrentInstance: l, h: u, normalizeClass: d, onMounted: f, openBlock: p, ref: m, renderList: h, resolveComponent: g, toDisplayString: _, withCtx: v } = window.__invoiceshelf_vue;
//#region resources/js/api/lr-dispatch.ts
var y = "/api/v1/lr-dispatch/board";
async function b(e) {
 let { data: t } = await e.get(y);
 return t.data;
}
//#endregion
//#region resources/js/components/LrDispatchCard.vue?vue&type=script&setup=true&lang.ts
var x = { class: "flex items-center justify-between gap-2" }, S = { class: "font-semibold text-primary-600" }, C = { class: "text-xs text-muted" }, w = { class: "mt-1 text-sm text-body" }, T = { class: "mt-1 truncate text-xs text-muted" }, E = { key: 0 }, D = { class: "mt-2 flex flex-wrap items-center gap-1.5 text-xs" }, O = { class: "rounded bg-surface-secondary px-1.5 py-0.5 text-heading" }, k = {
 key: 0,
 class: "rounded bg-surface-secondary px-1.5 py-0.5 text-muted"
}, A = {
 key: 1,
 class: "rounded px-1.5 py-0.5 font-medium text-alert-success-text"
}, j = {
 key: 0,
 class: "mt-2 flex flex-wrap gap-1.5 text-xs"
}, M = /* @__PURE__ */ c({
 __name: "LrDispatchCard",
 props: { card: {} },
 setup(t) {
 let s = [
 "pod_missing",
 "invoice_overdue",
 "owner_due"
 ];
 return (c, l) => {
 let u = g("router-link");
 return p(), n(u, {
 to: `/admin/lr-receipts/${t.card.id}/related-documents`,
 class: "block rounded-lg border border-line-default bg-surface p-3 hover:border-line-strong"
 }, {
 default: v(() => [
 a("div", x, [a("span", S, _(t.card.number), 1), a("span", C, _(c.$t("lr_dispatch.days_in_stage", { days: t.card.days_in_stage })), 1)]),
 a("p", w, _(t.card.from || "-") + " → " + _(t.card.to || "-"), 1),
 a("p", T, [o(_(t.card.consignor || "-") + " ", 1), t.card.consignee ? (p(), i("span", E, " → " + _(t.card.consignee), 1)) : r("", !0)]),
 a("div", D, [
 a("span", O, _(t.card.lorry_numbers.length ? t.card.lorry_numbers.join(", ") : c.$t("lr_dispatch.no_lorry")), 1),
 t.card.billed_on ? (p(), i("span", k, _(c.$t("lr_dispatch.billed_on", { receipt: t.card.billed_on })), 1)) : r("", !0),
 t.card.has_pod ? (p(), i("span", A, _(c.$t("lr_dispatch.pod_uploaded")), 1)) : r("", !0)
 ]),
 t.card.flags.length ? (p(), i("div", j, [(p(!0), i(e, null, h(t.card.flags, (e) => (p(), i("span", {
 key: e,
 class: d(["rounded px-1.5 py-0.5 font-medium", s.includes(e) ? "bg-alert-error-bg text-alert-error-text" : "bg-alert-warning-bg text-alert-warning-text"])
 }, _(c.$t(`lr_dispatch.flag_${e}`)), 3))), 128))])) : r("", !0)
 ]),
 _: 1
 }, 8, ["to"]);
 };
 }
});
//#endregion
//#region resources/js/support/i18n.ts
function N() {
 return l()?.appContext.config.globalProperties.$t ?? ((e) => e);
}
//#endregion
//#region resources/js/pages/LrDispatchBoardPage.vue?vue&type=script&setup=true&lang.ts
var P = { class: "mb-4 flex flex-wrap items-end gap-3" }, F = { class: "min-w-64 flex-1" }, I = ["aria-pressed"], L = { class: "mb-4 text-sm text-muted" }, R = {
 key: 0,
 class: "ms-2"
}, z = { class: "flex gap-4 overflow-x-auto pb-4" }, B = { class: "mb-3 flex items-center justify-between" }, V = { class: "font-semibold text-section text-heading" }, H = { class: "text-xs font-medium text-muted" }, U = { class: "flex-1 space-y-2" }, W = {
 key: 0,
 class: "py-6 text-center text-sm text-muted"
}, G = /* @__PURE__ */ c({
 __name: "LrDispatchBoardPage",
 props: {
 client: { type: [Function, Object] },
 notify: { type: Function },
 router: {}
 },
 setup(c) {
 let l = c, u = N(), y = m([]), x = m(""), S = m(!1);
 function C(e, t) {
 return t === "" ? !0 : [
 e.number,
 e.consignor,
 e.consignee,
 e.billed_on,
 ...e.lorry_numbers
 ].filter(Boolean).some((e) => String(e).toLowerCase().includes(t));
 }
 let w = t(() => x.value.trim().toLowerCase()), T = t(() => y.value.map((e) => ({
 status: e.status,
 cards: e.cards.filter((e) => C(e, w.value) && (!S.value || e.needs_attention))
 }))), E = t(() => y.value.reduce((e, t) => e + t.cards.length, 0)), D = t(() => T.value.reduce((e, t) => e + t.cards.length, 0)), O = t(() => T.value.reduce((e, t) => e + t.cards.filter((e) => e.needs_attention).length, 0));
 function k() {
 x.value = "", S.value = !1;
 }
 async function A() {
 try {
 y.value = await b(l.client);
 } catch {
 l.notify("error", u("lr_dispatch.load_failed"));
 }
 }
 return f(A), (t, l) => {
 let u = g("BaseBreadcrumbItem"), f = g("BaseBreadcrumb"), m = g("BaseIcon"), y = g("BaseButton"), b = g("BasePageHeader"), C = g("BaseInput"), w = g("BaseInputGroup"), A = g("BaseCard"), j = g("BasePage");
 return p(), n(j, null, {
 default: v(() => [
 s(b, {
 title: t.$t("lr_dispatch.title"),
 subtitle: t.$t("lr_dispatch.subtitle")
 }, {
 actions: v(() => [s(y, {
 variant: "white",
 onClick: l[0] ||= (e) => c.router.push("/admin/lr-receipts")
 }, {
 left: v((e) => [s(m, {
 name: "ArrowLeftIcon",
 class: d(e.class)
 }, null, 8, ["class"])]),
 default: v(() => [o(" " + _(t.$t("lr_dispatch.back_to_lr_list")), 1)]),
 _: 1
 })]),
 default: v(() => [s(f, null, {
 default: v(() => [s(u, {
 title: t.$t("lr_receipts.title"),
 to: "/admin/lr-receipts"
 }, null, 8, ["title"]), s(u, { title: t.$t("lr_dispatch.title") }, null, 8, ["title"])]),
 _: 1
 })]),
 _: 1
 }, 8, ["title", "subtitle"]),
 a("div", P, [
 a("div", F, [s(w, { label: t.$t("lr_dispatch.search") }, {
 default: v(() => [s(C, {
 modelValue: x.value,
 "onUpdate:modelValue": l[1] ||= (e) => x.value = e,
 placeholder: t.$t("lr_dispatch.search_placeholder")
 }, null, 8, ["modelValue", "placeholder"])]),
 _: 1
 }, 8, ["label"])]),
 a("button", {
 type: "button",
 class: d(["h-10 rounded-md border border-line-default px-3 text-sm font-medium", S.value ? "bg-primary-600 text-white" : "bg-surface text-heading"]),
 "aria-pressed": S.value,
 onClick: l[2] ||= (e) => S.value = !S.value
 }, _(t.$t("lr_dispatch.attention_only")), 11, I),
 x.value || S.value ? (p(), n(y, {
 key: 0,
 variant: "white",
 onClick: k
 }, {
 default: v(() => [o(_(t.$t("lr_dispatch.filter_clear")), 1)]),
 _: 1
 })) : r("", !0)
 ]),
 a("p", L, [o(_(t.$t("lr_dispatch.attention_count", { count: O.value })) + " ", 1), x.value || S.value ? (p(), i("span", R, " · " + _(t.$t("lr_dispatch.showing", {
 shown: D.value,
 total: E.value
 })), 1)) : r("", !0)]),
 a("div", z, [(p(!0), i(e, null, h(T.value, (o) => (p(), n(A, {
 key: o.status,
 "container-class": "flex w-72 shrink-0 flex-col p-3 bg-surface-secondary"
 }, {
 default: v(() => [
 a("div", B, [a("h2", V, _(t.$t(`lr_dispatch.stage_${o.status}`)), 1), a("span", H, _(o.cards.length), 1)]),
 a("div", U, [(p(!0), i(e, null, h(o.cards, (e) => (p(), n(M, {
 key: e.id,
 card: e
 }, null, 8, ["card"]))), 128))]),
 o.cards.length ? r("", !0) : (p(), i("p", W, _(t.$t("lr_dispatch.empty_stage")), 1))
 ]),
 _: 2
 }, 1024))), 128))])
 ]),
 _: 1
 });
 };
 }
});
function K(e, t) {
 return c({ setup: (n, { attrs: r }) => () => u(t, {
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
function q(e) {
 e.registerPage({
 id: "dispatch-board",
 module: "lr-receipts",
 path: "dispatch-board",
 component: K(e, G),
 meta: {
 ability: "lr-receipts:view-dispatch-board",
 title: "lr_dispatch.title"
 }
 });
}
//#endregion
//#region resources/js/init.ts
window.InvoiceShelf.booting((e, t, n) => {
 q(n);
});
//#endregion
