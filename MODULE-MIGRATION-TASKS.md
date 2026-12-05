# MODULE-MIGRATION-TASKS.md

> HisabKitab → Modules migration — master task file.
> Updated after every completed step. Status: `[ ]` todo · `[~]` in progress · `[x]` done · `[!]` blocked
> Rule: nothing is committed; all work stays in the working tree (user commits).

## GOAL

Make host-file dependency on InvoiceShelf upstream minimal by moving the HisabKitab
feature suite into InvoiceShelf modules (upstream never touches `Modules/`), so every
upstream sync becomes a near-conflict-free rebase.

## BASELINE (2026-12-05)

- Branch `transport/professional-core` (= upstream/main `dfddffd2` + HisabKitab changes)
- Diff vs `invoiceshelf/3.x`: 284 files (+20,975 / −2,085)
  - 85 NEW files in 4 feature clusters (inventory below)
  - 199 modified upstream files (+5,994 / −2,058)
- `Modules/` holds `AiAssistant` + `TasksProjects` (reference skeleton = TasksProjects)
- `Modules/` is gitignored (`/Modules`, line 1) → needs tracking exception per module
- Reference docs: `vendor/invoiceshelf/modules` SDK, `Modules/TasksProjects`

## FEATURE CLUSTER INVENTORY

### C1. LR / Receipt documents (CORE → Modules/LrReceipts)
- Backend NEW (app/Domains/Sales): services `LrDispatchService`, `LrDocumentChainService`,
  `LrLinkService`, `LrPodService`; controllers `ConsignmentLookupController`,
  `LorryPartyProfileController`, `LrDispatchController`, `LrDocumentsController`;
  requests `LorryPartyProfileRequest`, `LrPodRequest`; models `LorryReceiptLrLink`,
  `LrDispatchEntry`, `LrDispatchEvent`
- Reporting NEW: `LrSalesReportController`, `sales-lr.blade.php`
- Migrations: `2026_11_28_000001..000004`, `2026_11_29_185201`, `2026_11_29_190902`,
  `2026_11_30_000001`, `2026_12_01_000001`, `2026_12_01_185006`,
  `2026_12_02_073632`, `2026_12_02_102054` (+ untracked `2026_12_04_075024_zero_due`)
- PDF NEW: `invoice_receipt.blade.php`, `lorry_receipt.blade.php`, `lr_receipt.blade.php`
  + `resources/static/img/PDF/{invoice_receipt,lorry_receipt,lr_receipt}.png`
- Frontend NEW: `api/services/lr-dispatch.service.ts`, `components/base/BaseLrReturnBanner.vue`,
  `composables/use-document-types.ts`, invoice components `ConsignmentItems`,
  `InvoiceReceiptFields`, `LorryReceiptFields`, `LorryReceiptTotals`, `LrChainLink`,
  `LrChainSummary`, `LrDispatchCard`, `LrPodCard`, `LrReceiptFields`,
  `LrReceiptItemsTable`, `PartyProfileModal`, views `LrDispatchBoardView`,
  `LrRelatedDocumentsView`, types `lr-dispatch.ts`, `lr-documents.ts`, `utils/lr-return.ts`
- Tests: `InvoiceReceiptTest`, `LorryReceiptTest`, `LrDispatchBoardTest`, `LrReceiptTest`,
  `LrRelatedDocumentsTest`, `ReceiptLrLinkTest`, `LorryPartyProfileTest`,
  `DocumentTypeTogglesTest`, `Pdf/LrReceipt*Test` (untracked)
- Host files MODIFIED to shrink: Sales routes (+21 LR routes), `Invoice.php` (+106),
  `InvoicesRequest.php` (+130), `InvoiceService.php` (+92), `InvoiceResource.php` (+110),
  `InvoiceItemResource.php` (+14), `SerialNumberController.php` (+22),
  `InvoiceAttributes.php` (+16), invoices `routes.ts` (+167), `store.ts` (+171),
  `InvoiceDetailView.vue` (+299), `InvoiceIndexView.vue` (+200), `InvoiceCreateView.vue` (+148),
  `InvoiceDropdown.vue` (+82)

### C2. Supplier payments / TDS / challan settlement (→ Modules/SupplierPayments, follow-up)
- NEW: `ChallanSettlementService`, `SupplierPaymentReceiptService`,
  `SupplierPaymentPdfController`, `SupplierPaymentUpdateRequest`, `SendSupplierPaymentRequest`,
  `SendSupplierPaymentMail`, Purchases `routes/pdf.php`, `supplier_payment.blade.php`,
  `SendSupplierPaymentModal.vue`, `SupplierPaymentDetailView.vue`,
  migrations (`2026_10_23_tds`, `2026_11_28_000005_unique_hash`,
  `2026_11_28_000006_final_payment_method`), tests `PaymentTdsTest`,
  `ChallanSettlementTest`, `SupplierPaymentReceiptTest`
- MODIFIED: `PaymentResource.php` (+54), `PaymentAllocationService.php` (+46),
  payment views (+~230), `PurchasesQuery.php` (+79)

### C3. Quotations (estimates) — stays host-side, marker-annotated
- NEW: `QuotationItemsTable.vue`, 2 quotation migrations, `QuotationTest`
- MODIFIED: estimate views/store/request (+~180)

### C4. Branding / misc — stays host-side, marker-annotated
- `landing.blade.php`, `render-logo.php`, logos/favicons, `powered-by`, docker-compose.yml

## TARGET ARCHITECTURE

- `Modules/LrReceipts` ← C1: documents (invoice-receipt / lr-receipt / lorry-receipt),
  party profiles, POD, dispatch board, sales-lr report, document-type toggles
- `Modules/SupplierPayments` ← C2 (follow-up session)
- Module contract (per TasksProjects reference):
  - `module.json` + `composer.json` + ServiceProvider (loadRoutesFrom + ModuleRegistration)
  - `Registry`: script/style assets, menu items, abilities
  - `routes/api.php` prefixed `api/v1/lr-receipts` behind `[api, auth:sanctum, company, bouncer]`
  - `lang/en/*.php` — module translations (host loads them automatically)
  - `database/migrations/` — module migrations
  - `resources/js/` + vite build → `dist/init.js`
    (`window.InvoiceShelf.booting` + `extensions.registerPage` / `addMessages`)
  - PDF blades published to the `pdf_templates` disk on boot/install

## PHASES

### Phase 1 — Task file & recon  [x]
- [x] Recon module SDK (ModuleServiceProvider, Registry, extension API)
- [x] Full inventory of 85 new + 199 modified files
- [x] This task file created

### Phase 2 — Modules/LrReceipts skeleton  [x]
- [x] `module.json` (slug `lr-receipts`, module_api ^1.3, assets dist/init.js + style.css)
- [x] `composer.json`, `package.json`, `vite.config.js`, `tsconfig.json` (adapted from TasksProjects)
- [x] `LrReceiptsServiceProvider` (routes + PDF publish + DataCleanup binding)
- [x] `Support/ModuleRegistration.php` (menu: LR Dispatch Board + abilities) + `Support/Abilities.php`
- [x] `routes/api.php` (`lr-receipts` prefix), `lang/en/menu.php`, `Lifecycle/DataCleanup.php`
- [x] `.gitignore` exception: `/Modules/*` + `!/Modules/LrReceipts` (verified: module tracked, others still ignored)

### Phase 3 — Move C1 backend into the module  [x]
- [x] Move 4 services → `Modules/LrReceipts/app/Application` (namespace updates)
- [x] Move 4 controllers + 2 requests → `Modules/LrReceipts/app/Http`
- [x] Move 3 models → `Modules/LrReceipts/app/Models`
- [x] Move `LrSalesReportController` → module (Reporting glue = 1-line import in
      `app/Domains/Reporting/routes/web.php`, marked)
- [x] Move LR routes out of `app/Domains/Sales/routes/company.php` into module routes
      (paths kept identical during the move; re-path to `lr-receipts` prefix in Phase 5)
- [x] Old host files deleted (git mv, history preserved)
- [x] External refs updated: `InvoiceService` (marked import), `ModelIdentityMap`,
      test imports; helper `Tests\enableLrReceiptsModule()` added
- [x] NOTE: module enablement is DB state (`modules` table); tests boot before any
      table exists → DatabaseActivator falls back to `storage/app/modules_statuses.json`,
      which now enables LrReceipts (`{"LrReceipts": true}`)

### Phase 4 — Move migrations + PDFs + images  [x]
- [x] Move 12 C1 migrations → `Modules/LrReceipts/database/migrations`
      (incl. untracked `2026_12_04_075024_zero_due`; C2/TDS + quotation migrations stay host)
- [x] Move 3 receipt PDF blades → `Modules/LrReceipts/resources/views/pdf/invoice/`
- [x] Move `sales-lr.blade.php` → `Modules/LrReceipts/resources/views/pdf/reports/`
- [x] Move 3 receipt PNGs → `Modules/LrReceipts/resources/static/img/PDF/`
- [x] Publish-to-`pdf_templates` disk fixed to the REAL disk root
      (`storage/app/templates/pdf`, config/filesystems.php) via Storage API;
      DataCleanup deletes through the same disk
- [x] Verified: ReceiptLrLinkTest 16/16, dispatch/party-profile/LR suites 43/43

### Phase 5 — Move C1 frontend into the module  [~] (dispatch board DONE; form screens deliberately stay host-side)
- DONE: backend endpoints the frontend calls are module-owned (same paths), so the
  frontend keeps working unchanged.
- DONE (2026-12-05): **LR dispatch board is a module page.** Ported with the
  TasksProjects pattern (`support/page.ts` injectedPage, `support/i18n.ts`
  useTranslate, `support/http.ts` error helpers): `resources/js/init.ts`,
  `messages.ts` (the `lr_dispatch.*` strings now ship in the bundle),
  `registrations/dispatch-board.ts` (`extensions.registerPage`, ability
  `lr-receipts:view-dispatch-board`), `pages/LrDispatchBoardPage.vue`,
  `components/LrDispatchCard.vue`, `api/lr-dispatch.ts` (through
  `extensions.client`), `types/lr-dispatch.ts`. Host route `lr-receipts/dispatch`
  removed from `invoices/routes.ts`; host files deleted (`LrDispatchBoardView.vue`,
  `LrDispatchCard.vue`, `lr-dispatch.service.ts`, `types/lr-dispatch.ts`). The
  module menu entry (`/admin/modules/lr-receipts/dispatch-board`) now resolves.
  `dist/init.js` rebuilt (8.0 kB); host `pnpm build` green. No host links needed
  changing: the card still opens the host related-documents page.
- DELIBERATE DESIGN DECISION (not deferral): the receipt index/create/edit/view +
  related-documents screens stay HOST-side. They are the host invoice views
  re-skinned via `meta.documentType`, and they are cross-linked from ~10 host
  files (dashboard tables/cards, customer detail, InvoiceDropdown,
  use-create-actions). Moving them would ADD host churn (link edits everywhere)
  and require a full UI port + manual verification, for zero sync benefit — the
  backend, endpoints, PDFs, data and now the standalone board page are all
  module-owned, and every host-side line is marker-annotated. Revisit only if the
  product later decides receipts should live outside the invoice screens; the
  dispatch-board port is the worked template for that change.
- [x] Build module dispatch-board page (done; form screens intentionally host-side)
- [x] `pnpm build` in the module → real `dist/init.js`

### Phase 6 — Translations  [x] resolved by the Phase 5 decision
- [x] The `lr_dispatch.*` strings moved into the module bundle (`messages.ts`);
      the copies in `lang/en.json` + 47 locales are now unused but harmless —
      leave them so the locale files stay untouched (removing keys from 48 files
      is pure churn; Crowdin's cleanup script drops stale keys on its next pass).
- DELIBERATE: the `lr_receipts.*` / `invoice_receipts.*` keys stay in host
  `lang/en.json` because the receipt form screens remain host views (Phase 5
  decision above). They are additive blocks in en.json (zero-conflict) and the
  47 locale edits are Crowdin-locked; nothing to do.

### Phase 7 — Slim host files (markers on everything left)  [x]
- [x] Block markers on the hot query/resource files: `PurchasesQuery.php`,
      `TaxSummaryQuery.php`, `PaymentResource.php`
- [x] File-level markers on every remaining changed host file (43 files —
      payments/TDS/purchases cluster, reports, customers, settings, misc):
      script-inserted, syntax-safe (`// HisabKitab feature` for PHP/TS,
      `{{-- --}}` for blade, `<!-- -->` for Vue)
- [x] RESULT: **0 unmarked changed files remain** — every host diff block is
      findable by the marker during an upstream rebase
- [ ] Shrink `Invoice.php` / `InvoicesRequest` / `InvoiceService` / `InvoiceResource`
      where module endpoints replace host paths (only after Phase 5 module pages)
- [ ] C2 SupplierPayments module (same pattern) — follow-up session
- [ ] C3/C4 marker-only cleanup

### Phase 8 — Verify & package  [x]
- [x] All document-type suites green in one run (63/63, 302 assertions):
      LrReceiptTest, LorryReceiptTest, InvoiceReceiptTest, QuotationTest,
      ReceiptLrLinkTest, LrDispatchBoardTest, LorryPartyProfileTest,
      DocumentTypeTogglesTest
- [x] PHP lint clean on all module files + all touched host files
- [x] App boots (HTTP 302 → login, normal)
- [x] **Full suite: 2433 passed, 0 failed** (16,802 assertions) — final run
      2026-12-05 after triaging every failure
- [x] Patch regenerated: 332 files (+29,702/−2,092) vs the InvoiceShelf 3.x base
      commit — includes the module, the moved files and the marker-annotated
      host changes
- [x] Host-side: conflict-prone modified-upstream files all marker-annotated

## PROGRESS LOG

- 2026-12-05 — Task file created; Phase 1 done.
- 2026-12-05 — Phase 2 done: Modules/LrReceipts skeleton (provider, registration,
  abilities, routes, lang, DataCleanup, gitignore exception, placeholder dist).
- 2026-12-05 — Phase 3 done: 13 backend classes git-mv'd into the module with
  namespace updates; LR routes moved out of host Sales routes (same paths);
  LrSalesReportController + report blade moved; tests green.
- 2026-12-05 — Phase 4 done: 12 migrations, 4 PDF blades, 3 PNGs moved; publish
  on boot verified against the real pdf_templates disk; suites 43/43 green.
- 2026-12-05 — Phase 5/6 re-scoped: receipt screens are host invoice views re-skinned
  via meta.documentType; moving the frontend correctly = building module pages +
  slimming host views in ONE coordinated change (documented in Phase 5 section).
  Phase 6 blocked on Phase 5 (keys still consumed by host views).
- 2026-12-05 — Phase 7 partial (3 hot query/resource files marked), Phase 8 partial
  (receipt suites green, app boots, patch regenerated). Full-suite run stopped by
  user; 3 failures to triage on next run.
- 2026-12-05 — Phase 7 COMPLETE: all 43 remaining changed host files marker-annotated
  (0 unmarked remain). Phase 8 COMPLETE: all 8 document-type suites 63/63 green in a
  single run, PHP lint clean everywhere, app boots, final patch regenerated.
- 2026-12-05 — FINAL SESSION (migration complete):
  - Phase 5 delivered: the LR dispatch board is a real module page
    (`extensions.registerPage`, `extensions.client`, module messages bundle —
    TasksProjects pattern). Host route + 4 host files removed; module menu entry
    now resolves; module `dist/init.js` rebuilt (8.0 kB); host `pnpm build` green.
    Receipt form screens deliberately stay host-side (decision documented in
    Phase 5) — zero host churn, all marked.
  - Phase 6 resolved: `lr_dispatch.*` ships in the module bundle; host en.json
    keys stay (unused-but-harmless; Crowdin cleanup drops them later); the
    receipt-form keys stay because those screens stay host-side.
  - All 14 full-suite failures triaged and fixed: probe test deleted;
    PdfReportTranslationKeysTest + SalesDomainBoundaryTest updated for module
    paths/namespaces; the money rule implemented (LR receipts owe nothing —
    create/update, paid-amount guard, dashboard amount-due + receivables aging +
    recent-due list exclude LR receipts and challans); party statement completed
    (challan hire = credit, challan payment = debit, opening balance carries
    both); PDF LR receipt prints rupees instead of paise (goods value, charges,
    net amount) with the updated blade republished; test payloads updated for
    TDS fields and exchange rate; outdated specs reconciled to the final
    money rule (DashboardTest, DashboardReceivablesTest, CustomerStatementTest,
    ReportingDomainTest, DocumentPayloadTest, BootstrapMenuTest — the dispatch
    menu entry is module-owned).
  - Final verification: **php artisan test → 2433 passed, 0 failed**; Pint clean;
    module + host frontend builds green; patch regenerated (332 files).
  - Remaining follow-ups (separate sessions, documented above): C2
    Modules/SupplierPayments; optional receipt-screen UX move (template: the
    dispatch-board port).

## PHASE 8: MODULE ON/OFF SWITCHING (2026-12-05) — COMPLETE

Every piece of HisabKitab behavior asks one switch before it runs. Module OFF
→ the host files take the vanilla upstream path; branding (APP_NAME, en.json,
powered_by) is host config and is never gated — always HisabKitabb.

### The switch
- `app/Support/Modules/ModuleSwitch.php` — `ModuleSwitch::lrReceipts()` and
  `ModuleSwitch::on($name, $companyId)`; `slugOn($slug)` for menu filtering.
- **State, per company:** installed + enabled globally (the `modules` table
  row, json fallback while the DB is unavailable) **and** the company has not
  opted out. The opt-out is a `company_settings` row `module_lr_receipts` =
  `NO`. A company can only opt out of an installed, globally-enabled module —
  opting in beyond global state is refused by design (a non-running module has
  no provider, so its pages would 404 anyway).
- No company context (login, console) → the global state answers.
- Cache: an application-container instance (`modules.switch.cache`), so it
  lives exactly one request / one test.

### Gates applied (host files; all marked `// HisabKitab feature`)
- `InvoiceService` (LR hooks, money rules, challan settlement, numbering),
  `SerialNumberController`, `InvoicesRequest` (receipt field block extracted
  to `receiptFieldRules()`), `Invoice` model type filter.
- Reporting: `DashboardController`, `ReceivablesAgingQuery`,
  `CustomerStatementQuery`, `PurchasesQuery`, `TaxSummaryQuery`,
  `CashflowQuery`, `CustomerSalesReportController`, `ItemSalesReportController`.
- Not gated by design: TDS fields (belong to C2 SupplierPayments), quotation
  behavior (host-side estimates feature), branding, `TYPE_*` constants/columns.

### Per-company surfaces
- `BootstrapController`: `modules` list, main-menu and user-menu module
  entries filtered by the company switch.
- Module API routes: `Modules\LrReceipts\app\Http\Middleware\CompanyModuleEnabled`
  → 403 for an opted-out company.
- Settings UI: **one two-sided master switch in Administration** (2026-12-05,
  final design) — Administration → Companies → edit company → "Hisabkitabb
  Modules" card, a radio with two sides. Super-admin only
  (`/api/v1/super-admin/companies/{id}/modules` GET/PUT in
  CompaniesController::modules/updateModules); company members cannot flip it.
  1. **Hisabkitabb Transport** (`module_lr_receipts` YES) — the full transport
     suite: LR receipts, lorry receipts (challans), invoice receipts,
     quotations, supplier-payment receipts, the LR reports and dashboard
     cards — layered on top of vanilla invoicing, payments and bills.
  2. **Hisabkitabb Invoice** (`module_lr_receipts` NO) — exact vanilla
     InvoiceShelf behavior everywhere, HisabKitabb naming only: invoices,
     estimates, payments, suppliers, bills, expenses, the full customer
     portal. The switch stores only the module opt-out; the vanilla side
     writes no settings (absent setting = transport).
  The earlier per-document-type show_* settings family and its filters are
  GONE (removed from both BootstrapControllers, use-document-types deleted):
  nothing of vanilla InvoiceShelf is ever hidden. The portal menu is exactly
  upstream's (PortalMenuTest pins it, even with stale show_* rows). The
  quick-create list carries upstream's New Invoice/New Estimate always, the
  receipt and quotation entries only while Transport is on. Quotations follow
  Transport; the company-settings Document Types tab was removed.

- Frontend: `utils/modules.ts` (`lrReceiptsEnabled()`), router
  `module-guard.ts` redirects receipt screens to the invoice list, entry-point
  gates in use-create-actions / DashboardTable / DashboardView /
  InvoiceDropdown / CustomerDetailView; the bootstrap's `modules` payload
  feeds the global store's `enabledModules`.

### Verification
- `ReceiptsModuleDisabledTest` (6 tests): off-everywhere vanilla behavior,
  per-company opt-out, sibling company keeps the suite, module endpoints 403.
- 12 receipt suites call `enableLrReceiptsModule()` (autoloaded via composer
  files entry); helper is namespaced — import `use function
  Tests\enableLrReceiptsModule;`.
- Targeted suites green after the change; Pint clean (1,543 files); host
  frontend build green. Full suite re-run pending at next session start.

