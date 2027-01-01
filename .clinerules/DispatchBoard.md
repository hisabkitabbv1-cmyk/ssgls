# Hisabkitabb Transport Dispatch Board

## Status

This is the target domain and implementation specification for the Hisabkitabb Transport
Dispatch Board and Trip-level finance workspace. The agreed architecture is complete; the new
Trip-based implementation has not started. Treat the current Lorry Receipt-driven board
as a prototype, not as the target domain model.

**Testing hold (2026-12-31): do not run tests, test suites, test databases, or test containers
until the user explicitly announces that the application is complete and requests final testing.**
The normal TDD and verification instructions in this document are paused. Do not record unrun
checks as passing; the user will lift this hold explicitly.

The implementation belongs in `/home/mukesh_sm/ssgls/Modules/LrReceipts/`. It must follow
the host application's architectural discipline: thin controllers, Form Requests,
transactional application services, explicit API Resources, company-scoped authorization,
separate query services, typed frontend APIs, and focused Vue pages.

Useful host references:

- `/home/mukesh_sm/ssgls/app/Domains/Sales/Http/Controllers/Company/InvoicesController.php`
- `/home/mukesh_sm/ssgls/app/Domains/Sales/Application/InvoiceService.php`
- `/home/mukesh_sm/ssgls/app/Domains/Receivables/Application/PaymentService.php`
- `/home/mukesh_sm/ssgls/app/Domains/Purchases/Application/ChallanSettlementService.php`
- `/home/mukesh_sm/ssgls/Modules/LrReceipts/app/Http/Middleware/CompanyModuleEnabled.php`
- `/home/mukesh_sm/ssgls/AGENTS.md`

## Delivery Summary

Last updated: 2027-01-01 — Trip P&L uses actual cash receipts, Board State has four derived values, and legacy LR cutoff repairs are verified.

| Workstream | Agreed scope | Status | Verification |
| --- | --- | --- | --- |
| Domain foundation | Trips, stops, journey legs, delivery events, invariants | Complete | Trip transitions, active-leg, shared-stop, delivery, exception, and backfill tests passed |
| Company enablement | Enabled Hisabkitabb Transport company only; vanilla behavior elsewhere | Complete | Ability/gate tests passed; disabled local Company 3 returns 403 on Trips, Board, and Finance |
| Vehicle/Driver registry | Reusable vehicles, existing Driver profiles, Trip snapshots | Complete | Vehicle/Driver tests passed; live backfill created 117 reusable vehicles |
| Trip planning | Multi-customer LR selection, automatic stops, Trip CRUD | Complete | Mixed-customer/shared-stop, empty-Trip, assignment, and prefill tests passed |
| Dispatch/Tracking | Trip dispatch, existing Traccar setup, automatic start on dispatch | Code/tests complete; local GPS pending | Automatic/no-phone dispatch tests passed; local unconfigured Traccar correctly returns 503 |
| Delivery/Transfers | Shared stops, individual/bulk delivery, exceptions, full leg history | Complete | Bulk independent events, exception reasons, repeated-leg history, and cancellation tests passed |
| POD | Independent upload, review, rejection, and history | Complete | Existing POD permission/review regressions and delivery-without-POD tests passed |
| Financial documents | Atomic planner Trip + linked Lorry Receipt; legacy manual compatibility; customer Invoice Receipts | Implemented; final acceptance pending | Static checks and builds passed for the new planner path; tests remain on hold |
| Operations UI | Application-styled Board, Trips, Destination planner, additive manifests, and POD Center | Implemented; final acceptance pending | Module typecheck, zero-warning lint, production bundle, host production build, and 33 semantic status checks passed; new Destination/Add LRs behavior awaits final testing |
| Finance UI | Trip Detail Finance card and Finance Report | Implemented; final acceptance pending | Static checks and module builds passed; tests remain on hold |
| AI Assistant | Trip-aware Board, Trip/journey, finance, tracking, and safe provider errors | Implemented; live model acceptance blocked by network policy | Live tools verified on real company data; Pint/syntax checks passed; OpenRouter is blocked by the organization gateway; tests remain on hold |
| Migration | Non-destructive historical backfill and compatibility | Locally verified | Inclusive 2026-12-26 POD/tracking/delivery repair is idempotent across enabled companies; zero duplicate active LRs |
| Regression/performance | Host, portal, permissions, builds, and query budgets | Focused verification complete | 101 transport tests/847 assertions plus affected host suites passed; clean full CI and browser/query-budget acceptance remain |


**Progress protocol:** update this table after every completed implementation checkpoint. A
workstream is complete only when its code and required verification are complete. Record test
results, unresolved issues, and the next action in section 19. Do not mark a row complete from
file creation alone. Internal checkpoints support one coordinated end-to-end implementation;
they are not separate or visually inconsistent product releases.

## Company enablement gate

This feature is for Hisabkitabb Transport when `LrReceipts` is enabled for that company. Use
the application's existing two-sided switch; never hardcode a company name, slug, or ID.

- The module must be installed and enabled globally and enabled for the active company.
- Backend host integrations use `ModuleSwitch::lrReceipts()` or
  `ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, $companyId)` as appropriate.
- Staff module APIs retain `CompanyModuleEnabled` after `auth:sanctum`, `company`, and `bouncer`.
- Frontend pages and actions use `lrReceiptsEnabled()`, module registration, and the existing
  router module guard; a hidden menu alone is never treated as authorization.
- Customer LR/POD/tracking endpoints check the route company and authenticated customer.
- Event listeners, notifications, scheduled jobs, backfills, and repair commands check the
  record's company, not whichever company happens to be active in the request.
- All queries remain company-scoped and Bouncer abilities remain company-scoped.
- With the switch off, receipt pages/APIs are unavailable and the host follows its ordinary
  InvoiceShelf behavior without partial transport UI or writes.
- Add regression tests for the enabled transport company, an opted-out sibling company, other
  companies' records, and direct API/portal access that bypasses the menu.

## Reuse and compatibility map

Reuse proven host behavior wherever it exists. Add new code only for the Trip operational
domain and the adaptations below; do not build a parallel accounting, POD, or tracking engine.

| Capability | Existing application behavior to reuse | Required Trip adaptation |
| --- | --- | --- |
| Application UI | Host layout, globally registered `Base*` components, semantic theme tokens | Compose focused module pages with the same visual vocabulary |
| Module runtime | Extension client/router/notifier and `injectedPage()` | Do not assume host Pinia/router injections inside module pages |
| Receipt forms | Existing LR, Invoice Receipt, and Lorry Receipt forms | Add Trip-aware prefill/reference without replacing financial forms |
| Financial writes | `InvoiceService`, document items, payment and settlement services | Extend validation/linkage in the existing transaction path |
| Driver registry | Existing company `DRIVER` party profiles | Expose supported phone field and store Trip snapshots |
| Vehicle registry | No equivalent reusable registry exists | Add company vehicles and Trip snapshots |
| POD | Existing media, review history, portal, and abilities | Relate review to delivery without coupling their states |
| Tracking | Existing Traccar devices, setup, positions, history, and address | Change active assignment source from Lorry Receipt to Trip/current leg |
| Company gate | Global plus company `ModuleSwitch` and frontend module guard | Cover every new API, listener, job, command, and page |
| Trip operations | No proper Trip aggregate exists | Add Trips, stops, journey legs, delivery events, and focused services |

### Frontend runtime boundaries

The module Vite build makes the host's globally registered `Base*` components available, so new
screens must use them rather than recreating buttons, fields, modals, badges, or cards with a
new style. Module pages still do not run with the host's Pinia/router injections. Continue to
inject the extension client, router, and notifier through `injectedPage()` and keep module state
in typed module stores/composables. Do not import host Pinia stores and assume they will work.

### Receipt write-path adaptations

1. **Multi-Trip Lorry Receipt history:** the current `LrLinkService::resolveLorryLrs()` and
   `carriedOnLorry()` prohibit an LR from appearing on more than one Lorry Receipt. Replace that
   operational assumption. An LR may have historical financial links to different Trip Lorry
   Receipts after transfers, but may not repeat on the same Lorry Receipt. The existing composite
   uniqueness on `(lorry_invoice_id, lr_invoice_id)` already supports this; no global LR uniqueness
   should be introduced.
2. **Current assignment source:** stop using `lorryCarrying()` and first/only Lorry Receipt links
   as current operational truth. Journey legs determine current assignment; Lorry Receipt links
   remain historical financial associations. Preserve related-document history across all legs.
3. **Trip-bound Lorry Receipt form:** add a company-validated Trip reference to the existing
   create/update path. Prefill vehicle/driver/route/LRs from Trip snapshots and active manifest.
   A Trip-bound financial form must not silently change the operational LR manifest. Standalone
   legacy receipt behavior remains through compatibility adapters until the new flow is accepted.
4. **Same-customer customer billing:** extend `prepareInvoiceReceiptItems()` and its existing
   `InvoiceService` create/update callers to validate the Invoice Receipt customer against every
   source LR's `customer_id`. Preserve LR row locking, duplicate-line rejection, and one-bill-per-LR
   behavior. Do not create a separate billing engine.
5. **Constraint safety:** do not add a new database uniqueness rule to existing receipt data before
   auditing a production copy for duplicates. Preserve transactional application invariants first;
   add a constraint only when existing data and all supported databases are verified compatible.
6. **Response compatibility:** introduce explicit Trip operational/financial Resources on new
   endpoints while retaining temporary adapters for legacy array responses. Do not break current
   receipt, POD, tracking, portal, payment, or settlement consumers during the transition.
7. **Background gates:** repair/backfill commands must check `ModuleSwitch` for every record's
   company, including single-company, selected-LR, and all-company execution paths. The current
   prototype `SyncDispatch` command does not independently perform that check.

## 1. Goals

Build a complete transport operations feature around a proper Trip lifecycle:

- Plan and dispatch vehicles.
- Carry multiple LRs for different consignees and destinations.
- Support one origin, multiple delivery stops, and transfer stops.
- Track vehicles independently from delivery and POD state.
- Preserve the complete journey when an LR moves across several Trips.
- Record physical delivery, exceptions, and POD review independently.
- Create customer and transporter financial documents without coupling them to GPS state.
- Provide a fast outstanding-work board and Trip-level finance workspace.
- Preserve existing LR, Lorry Receipt, Invoice Receipt, POD, and tracking history during migration.

## 2. Non-goals

- Do not make Lorry Receipts the operational source of truth.
- Do not represent all transport state as one `BOOKED → SETTLED` pipeline.
- Do not let cross-column drag-and-drop create transport facts.
- Do not require POD approval or financial settlement before completing a Trip.
- Do not use GPS freshness as evidence of physical delivery.
- Do not expose financial amounts through operational API Resources.
- Do not allocate Trip costs artificially to individual LRs.
- Do not change ordinary Invoice, Estimate, Bill, or Supplier Payment behavior.

## 3. Domain model

### LR Receipt

The customer-facing consignment record. It identifies consignor, consignee, route, goods,
freight, and the final contractual delivery. It is not a vehicle journey and may be carried
by more than one Trip before final delivery.

### Trip

The operational aggregate for one vehicle journey. It owns vehicle and driver snapshots, one origin,
ordered stops, journey legs, dispatch/completion, tracking, operational history, optional additional
expenses, and the Lorry Receipt association.
A Trip created through the planner receives its linked Lorry Receipt in the same transaction.
Legacy Trips may predate that receipt or any Invoice Receipt.

### Vehicle Registry and Driver Profile

A reusable, company-scoped Vehicle Registry records registration number, vehicle type,
capacity, optional owner party profile, and active status. Registration number is unique per company.

Trips continue to use the existing `DRIVER` party profiles shared with Lorry Receipts. Do not
create a second driver registry. Add phone number to the existing Driver form (the backend and
receipt fields already support it), retaining name, address, licence, validity, and RTO fields.
Trip creation stores vehicle/driver references and immutable display/contact/licence snapshots;
later registry edits never rewrite historical Trips. Manually created Lorry Receipts prefill
from those snapshots without changing their existing save/payment behavior.

A Driver profile and a tracking device are different records: the former is a person, while the
latter is a replaceable physical phone. A tracking device may reference a Driver profile and
prefill its name/phone, but it retains its own Traccar identity and reporting history.

### Trip Stop

An ordered operational stop belonging to a Trip. Initial stop types are `DELIVERY` and
`TRANSFER`. A stop records destination/contact details, planned and actual arrival, and
completion. Arriving at a transfer stop is not final LR delivery.

### LR Journey Leg

One LR's assignment to one Trip. An LR has many historical legs but at most one active leg;
an assigned or in-transit LR must have exactly one. Each leg records its Trip, destination
stop, sequence, assignment/dispatch/end timestamps, actors, outcome, transfer reason, and
Trip-specific From Station, To Station, package, Actual Weight, and Charge Weight snapshots.
These editable snapshots are copied from the LR by default and never rewrite the booked LR.
Transfers close the current leg and create the next
leg atomically; they never overwrite journey history.

### Delivery Event

The final physical outcome for an LR at a stop. Initial outcomes are `DELIVERED`,
`UNDELIVERED`, `RETURNED`, and `CANCELLED`. Exceptions require a reason. Keep the event
model extensible for future shortage/damage quantities without delaying the initial release.

### Lorry Receipt

The internal transporter document for a Trip. **Every Trip follows this same document
process.** It records transporter-side charges and supplier-payment settlement using the existing financial architecture.
It is not the dispatch lifecycle.

### Invoice Receipt

The customer bill for one or more LRs. Multiple LRs **for the same customer** can be
consolidated into one Invoice Receipt; LRs belonging to different customers require separate
bills even when they share a Trip. Each LR can be billed only once. Operational delivery must
not wait for billing, and Trip revenue may span several customer Invoice Receipts.

### POD

Delivery documentation for an LR. POD upload, review, approval, and rejection are separate
from the physical delivery event.

### Tracking Assignment

The association between one Trip and one tracking phone/device. LRs derive their current
tracking view through their active journey leg. Historical legs retain their tracking history.

### Trip Expense

An additional operational cost such as fuel, toll, parking, or driver allowance. Trip
expenses never replace the required Lorry Receipt and must not duplicate costs already
recorded on it.

## 4. Document and lifecycle rules

1. Every Trip requires exactly one Lorry Receipt.
2. Saving the Trip planner creates the Trip, manifest, journey legs, and linked Lorry Receipt in
   one transaction through `TripLorryReceiptService` and the existing `InvoiceService`.
3. The receipt stores the selected Owner/Driver/Broker snapshots, Paid To party, selected LR
   numbers, Lorry Hire, Advance Paid, Balance Due, and available route details.
4. Every Trip uses the same Lorry Receipt and payment workflow.
5. Trip operational state remains independent from customer and supplier settlement.
6. A legacy Trip can be dispatched and tracked while its Lorry Receipt is pending.
7. Trip financial closure requires its Lorry Receipt and the applicable settlement.
8. One Lorry Receipt belongs to at most one Trip.
9. A newly planned Trip has its linked receipt immediately; only older Trips without one show
   `NO_LORRY_RECEIPT` / **No Lorry Receipt**.
10. Every LR eventually requires customer billing, but billing may happen after delivery.
11. One Invoice Receipt may consolidate several LR consignment lines for one customer; another
    customer on the same Trip requires a separate Invoice Receipt.
12. One LR may appear on only one Invoice Receipt.
13. Operational delivery, POD review, customer payment, and transporter payment never
    implicitly change one another.
14. A Trip may have no assigned LRs; empty Trips must still appear in Trip lists.
15. Manual Lorry Receipt creation remains available only for legacy Trips that do not yet have a
    linked receipt.
16. One Trip may carry eligible LRs from any number of customers; customer selection is a
    search/filter aid, never a single-customer Trip restriction.
17. Origin and stops are suggested from LR routes. LRs sharing a physical delivery location
    share one stop but retain separate delivery events, POD, billing, and journey history.
18. A selected registered tracking phone starts automatically when the Trip is dispatched;
    tracking remains optional and its absence does not block dispatch.
19. An LR transferred through several Trips may appear on each Trip's historical Lorry Receipt;
    it may not repeat on the same Lorry Receipt, and these links never determine current assignment.
20. A Trip-bound Lorry Receipt form may edit financial details but may not silently change the
    Trip's operational manifest; vehicle/driver/route/LR values prefill from the Trip.
21. Invoice Receipt create/update validation rejects every source LR whose `customer_id` differs
    from the bill's customer while retaining the existing one-bill-per-LR transaction checks.

## 5. Independent state machines

### Trip operations

`PLANNED → DISPATCHED → COMPLETED`, with `CANCELLED` as an explicit terminal state.

- Planned Trips may change vehicle, driver, stops, and assignments.
- Dispatch records actor and timestamp and moves assigned active legs to `IN_TRANSIT`.
- Completion requires every active LR leg to have a final outcome.
- POD approval and financial settlement do not block Trip completion.
- Cancellation requires a reason and explicit handling of assigned LRs.

### LR operations

`BOOKED`, `ASSIGNED`, `IN_TRANSIT`, `AWAITING_TRANSFER`, `DELIVERED`,
`UNDELIVERED`, `RETURNED`, `CANCELLED`.

- New LR: `BOOKED`.
- Assignment to a planned Trip: `ASSIGNED`.
- Dispatch of its current Trip: `IN_TRANSIT`.
- Arrival at a transfer stop: `AWAITING_TRANSFER`.
- Assignment to another Trip: new leg, `ASSIGNED`, preserving prior legs.
- Final physical delivery: `DELIVERED`.
- Exception outcomes require reasons and remain independent of POD and finance.

### Dispatch Board display State

Board cards, the details header, and the State filter expose only `BOOKED`, `IN_TRANSIT`,
`DELIVERED`, and derived `SETTLED`. The API keeps raw `status` for operational history and adds
`board_status` for this display contract:

- Fully customer-paid LR: `SETTLED`.
- Otherwise, raw `IN_TRANSIT`: `IN_TRANSIT`.
- Otherwise, raw `DELIVERED`: `DELIVERED`.
- Every other open operational state: `BOOKED`.

`SETTLED` is not a stored lifecycle state. Paid LRs are excluded from the other three State filters;
`ASSIGNED`, `AWAITING_TRANSFER`, `UNDELIVERED`, `RETURNED`, and `CANCELLED` remain valid backend
history but are retired Board filter inputs.

### POD

`MISSING`, `PENDING_APPROVAL`, `APPROVED`, `REJECTED`.

A delivered LR may have any applicable POD state. POD review never changes the recorded
physical delivery timestamp or the Trip tracking state.

### Tracking

`UNTRACKED`, `WAITING`, `LIVE`, `DELAYED`, `STALE`, `OFFLINE`.

Tracking belongs to the Trip. GPS health is operational telemetry, not proof of delivery.

### Customer finance

`UNBILLED → DUE → PARTIALLY_PAID → PAID`.

`OVERDUE` is a derived warning based on the Invoice Receipt due date, not an operational
status. Multiple LRs on one Invoice Receipt use their own consignment lines for revenue.

### Transporter finance

For every Trip:

`NO_LORRY_RECEIPT → DUE → PARTIALLY_PAID → PAID`.

`NO_LORRY_RECEIPT` is retained for legacy Trips whose Lorry Receipt does not exist yet. New
planner saves cannot remain without a receipt because Trip and receipt creation are atomic.

## 6. Core workflows

### Create and dispatch a Trip

1. Start independently or from selected LRs.
2. Filter eligible LRs by customer, select them into a persistent manifest, then change customer
   and repeat as needed. An All Customers option and LR/route search remain available.
3. Select Owner, Driver, and Broker profiles, choose Paid To from those profiles, and enter
   Lorry Hire and Advance Paid; Balance Due is derived.
4. Review per-LR Trip Details on the Destination step. From Station, To Station, packages,
   Actual Weight, and Charge Weight are editable Trip snapshots; LR Number stays tied to the
   selected LR. The backend derives internal delivery stops from the edited destinations and
   consignees without exposing a manual stop editor or altering booked LR routes.
5. Select an existing tracking phone, register a new Traccar Client phone, or set it up later.
6. Save as `PLANNED`; assigned LRs become `ASSIGNED`, and the linked Lorry Receipt is created in
   the same transaction with the selected LR numbers, party snapshots, route, and freight values.
7. Review Trip Detail and dispatch explicitly. Dispatch moves legs to `IN_TRANSIT` and starts
   the selected phone's Trip assignment automatically.

### Add LRs to an existing Trip

1. Trip Detail exposes `Add LRs` for Planned and Dispatched Trips; Completed and Cancelled Trips
   cannot accept additional LRs.
2. Select eligible `BOOKED`/`AWAITING_TRANSFER` LRs without another active leg and enter the same
   per-LR Trip Details used by the planner. The operation is additive and never recreates the
   existing manifest or its delivery history.
3. Reuse a matching open delivery stop or append a new internal stop. A completed stop is never
   reopened implicitly; a later delivery at that location creates another stop visit.
4. Added legs become `ASSIGNED` on a Planned Trip and `IN_TRANSIT` on a Dispatched Trip. The
   latter receive the Trip's current tracking automatically, while POD and billing stay independent.
5. Create the legs/stops and update the linked Lorry Receipt's exact LR list in one transaction,
   without changing freight, advance, or settlement values. Record an audited addition event.

### Transfer an LR

1. Arrive at a transfer stop and close the active leg with a transfer outcome.
2. Set the LR to `AWAITING_TRANSFER` and retain its prior Trip/tracking history.
3. Assign a subsequent Trip, creating a new leg and destination stop.
4. Dispatch that Trip to resume `IN_TRANSIT` and current-leg customer tracking.

### Deliver an LR

1. Select the active leg and its destination stop.
2. Record receiver, timestamp, notes, and `DELIVERED` or an exception outcome.
3. Require a reason for undelivered, returned, or cancelled outcomes.
4. Keep POD missing/pending until the customer supplies acceptable documentation.
5. Allow Invoice Receipt creation independently of POD approval, consolidating only LRs for
   the bill's customer.
6. Mark vehicle arrival once per stop. `Deliver All at This Stop` may share receiver/time input,
   but must create a separate delivery event for each selected LR; exceptions stay individual.
7. Complete a stop when all its LRs have final outcomes and complete the Trip when all active
   legs have final outcomes, without waiting for POD or financial settlement.

## 7. Dispatch Operations workspace

### Dispatch Board

Provide Board and List views. Default to open/outstanding LRs in the current calendar month
using the Dashboard period picker in the shared page header; previous month, fiscal years, last 12 months, and custom ranges are supported. Dispatch Board, Trips, and POD Center share the selected period. Filters cover search, consignor/consignee, Trip, vehicle/driver, route,
operational state, POD, tracking, customer billing, transporter document state, follow-ups,
and the selected document-date period.

Cards show LR/route, current Trip and leg, vehicle/driver, tracking health,
delivery stop, POD, Invoice Receipt state, Lorry Receipt state where authorized, follow-up,
and age in state. Actions include create/assign/open Trip, transfer, delivery/exception,
POD, manual Lorry Receipt creation, Invoice Receipt creation, and full LR workspace.

Cross-column dragging never changes a business state. Use explicit, audited domain actions.

### Trips index and detail

The index includes Planned, Dispatched, Completed, and Cancelled Trips, including empty
Trips, with vehicle/driver, tracking, exceptions, no-Lorry-Receipt, and date filters.

Trip Detail currently uses one Invoice Receipt-style page without a tab bar; the Hisabkitabb tab is
temporarily hidden while its API and accounting behavior remain available for a later iteration.

- The host `BasePage`/`BasePageHeader`, breadcrumb, status badges, detail cards, `BasePdfPreview`, and
  mobile `BaseActionBar` mirror Invoice Receipt detail. LR/Trip/consignor/date/truck values are consolidated
  in Transport Details rather than a separate stat strip.
- The host `RecordListPane`/`RecordListItem` LR rows retain Invoice Receipt search/sort controls and fonts,
  with POD/Billing badges on each row. Record Payment and an Invoice-style Actions menu provide the page
  actions. A pinned Finance card below the LR rows opens the Trip Finance Report workspace.

### POD and exception queues

Provide focused queues for delivered-without-POD, pending/rejected POD, exceptions,
awaiting-transfer LRs, and overdue follow-ups.

## 8. Trip Finance

Finance lives on Trip Detail through the permission-gated Finance card and Finance Report. There is no
separate Finance Control Tower page, `/admin/modules/lr-receipts/finance` route, or control-tower API.

- Customer Invoice Receipt amounts include only consignment lines belonging to the Trip's LRs.
- Customer payments show allocated cash, TDS, other deductions, and their total settlement.
- Supplier Payment is the Lorry Receipt's Net Amount Payable; its balance remains available separately.
- Payment Received is actual bank/cash allocation only; TDS, other deductions, and non-cash adjustments are excluded.
- `Actual Payment Received − Supplier Net Amount Payable = Trip Profit & Loss` once any cash receipt exists.
- With zero cash receipts, P&L is `—` / Awaiting Customer Payment, not a negative supplier-cost calculation.
- Additional Trip expenses do not alter this P&L calculation.
- Costs stay at Trip level. Do not show per-LR profit unless a future, explicitly approved allocation rule
  is introduced.

## 9. Backend architecture

### HTTP layer

- Thin controllers that authorize, call a service/query, and return a Resource/response.
- Form Requests for every write, including transition-specific reasons and timestamps.
- Explicit API Resources; never return loose service `toArray()` payloads.
- Separate operational, tracking, POD, and financial Resources.
- Company-scoped route resolution and Bouncer abilities through the existing module middleware.

### Application services

Use focused services instead of expanding the prototype `LrWorkspaceService`:

- `VehicleService`: reusable vehicle registration and snapshots.
- `EligibleLrQuery`: company/customer-filtered LR eligibility and persistent manifest inputs.
- `TripService`: planning and editing.
- `TripLorryReceiptService`: atomic Lorry Receipt composition through the existing `InvoiceService`,
  including party snapshots, Paid To, freight values, route details, and exact manifest linkage.
- `TripStopPlanner`: route-derived stop suggestions, shared-stop grouping, and validation.
- `TripAssignmentService`: LR assignment/removal.
- `TripDispatchService`: dispatch, completion, cancellation.
- `JourneyLegService`: active-leg invariants.
- `TransferService`: atomic multi-leg transfers.
- `DeliveryService`: stop delivery and final outcomes.
- `DeliveryExceptionService`: exception reasons and follow-up.
- `DispatchBoardQuery`: filtered operational reads.
- `TripQuery`: Trip lists and detail reads.
- `TripFinanceQuery`: Trip-level financial documents, receipts, and P&L.

Refactor existing POD and tracking services around Trip/current-leg relationships. Retain
Invoice Receipt linkage and supplier settlement services. Multi-record writes are
transactional; notifications and projections run after commit.

### Required invariants

- At most one active journey leg per LR; assigned/in-transit LRs must have exactly one.
- At most one active tracking assignment per Trip; tracked Trips have exactly one.
- One device cannot serve two active Trips.
- One active/current operational projection per LR.
- One Lorry Receipt at most per Trip, created manually for either carriage type.
- One Trip at most per Lorry Receipt.
- One Invoice Receipt at most per LR through its source consignment line.
- Transfer arrival is not final delivery.
- POD, customer finance, transporter finance, and GPS state remain independent.
- Operational responses contain no revenue, cost, profit, or payment amounts.

## 10. Database design

New primary records:

- `lr_vehicles`: company, registration number (unique per company), type, capacity, optional
  owner party profile, status, notes; reference columns follow host integer conventions.
- `lr_trips`: company, Trip number, carriage type, state, vehicle/driver references and
  snapshots, origin, schedule, dispatch/completion/cancellation, optional Lorry Receipt.
- `lr_trip_stops`: Trip, sequence, `DELIVERY`/`TRANSFER`, destination/contact, planned and
  actual arrival/completion, state.
- `lr_journey_legs`: LR, Trip, destination stop, sequence, assignment/outcome state,
  assigned/dispatched/ended timestamps and actors, transfer reason, and nullable Trip-specific
  route/package/weight snapshots.
- `lr_delivery_events`: LR, leg, stop, outcome, receiver, timestamp, actor, exception
  reason/notes; extensible for future shortage/damage quantities.
- `lr_trip_expenses`: Trip, category, amount, date, notes, optional host expense reference.

Retain and adapt existing records:

- `tr_lorry_party_profiles`: existing Owner/Driver/Broker registry; reuse Driver profiles and
  expose their already-supported phone field in the shared form.
- `lr_tracking_devices`: retain Traccar identifiers/setup and add optional `driver_profile_id`;
  do not merge phones into Driver profiles or auto-match historical records unreliably.
- `lr_dispatch_entries`: current LR operational projection.
- `lr_dispatch_events`: status history.
- `lr_pod_reviews`: independent POD state.
- `lr_tracking_assignments`: migrate from Lorry Receipt reference to `trip_id`.
- `invoice_items.source_lr_invoice_id`: unique customer-billing linkage.

Treat `lorry_receipt_lr_links` as legacy migration/financial linkage, not operational truth.
Follow `/home/mukesh_sm/ssgls/AGENTS.md`: reference columns are `unsignedInteger`, indexes
are explicit, no new database-level foreign-key constraints, and every migration/query must
work on MySQL, PostgreSQL, and SQLite.

## 11. API shape

New module endpoints use `/api/v1/lr-receipts/`; keep temporary compatibility adapters for
legacy paths until the new UI is verified.

```text
GET   /dispatch/board
GET   /lrs/eligible
GET   /vehicles
POST  /vehicles
PATCH /vehicles/{vehicle}
GET   /trips
POST  /trips
GET   /trips/{trip}
GET   /trips/{trip}/lorry-details
GET   /trips/{trip}/hisabkitabb
GET   /trips/{trip}/finance-report
PATCH /trips/{trip}
POST  /trips/{trip}/dispatch
POST  /trips/{trip}/complete
POST  /trips/{trip}/cancel
PUT   /trips/{trip}/stops
POST  /trips/{trip}/assignments
POST  /lrs/{lr}/transfers
POST  /journey-legs/{leg}/delivery
POST  /journey-legs/{leg}/exception
POST  /trips/{trip}/tracking/start
POST  /trips/{trip}/tracking/stop
GET   /tracking/live
GET   /tracking/devices
POST  /tracking/devices
GET   /trips/{trip}/tracking/history
```

Planner Trip create/update composes the linked Lorry Receipt in the same transaction. The separate
`lorry-details` endpoint provides permission-gated financial values when editing a Planned Trip.
Manual Lorry Receipt creation remains only for legacy Trips without a linked receipt. There is no
generic `move card` endpoint. Existing Invoice Receipt, Lorry Receipt, and POD endpoints remain.

## 12. Frontend architecture and screen contract

Follow Tasks & Projects for feature boundaries: typed API wrappers, dedicated pages, focused
components, shared state only across views, and explicit operational/financial contracts.
Tasks & Projects supplies composition and interaction discipline, not a new visual theme.

### Application UI contract

- Use the host page layout, shared form controls, contact pickers, tables, cards, buttons,
  badges, modals/drawers, empty states, and notification patterns already used by the app.
- Use semantic theme tokens from `/home/mukesh_sm/ssgls/resources/css/themes.css` and
  `/home/mukesh_sm/ssgls/resources/css/invoiceshelf.css`; do not add a transport-specific
  palette, typography, card language, sidebar, or component library.
- Reuse the existing LR, Invoice Receipt, Lorry Receipt, Driver/Party, POD, and portal forms
  wherever possible. New Trip screens must feel like the same application, not a separate SPA.
- Preserve keyboard/focus behavior, WCAG checks, responsive layouts, and Board/List parity.
- Module pages remain behind the existing frontend module guard and per-page abilities.
- No cross-column dragging changes business state. Stop reordering before dispatch is allowed.
- No duplicate/dead Board implementation or stale prototype types remain after acceptance.

#### Transport status badge convention

Use `TransportStatusBadge` and the single mapping in `resources/js/support/status.ts` for
operational, POD, customer-billing, transporter-document, and tracking states. It renders the
host `BaseStatusPill`; do not pass Tailwind class names to `BaseBadge`, whose color props expect
CSS color values. Unknown states fall back to gray rather than implying success.

- Operational state is the primary badge and stays in the card/table state position. Secondary
  card badges carry explicit `POD`, `Billing`, `Transporter`, and `Tracking` labels so `DUE` or
  `PAID` cannot be confused with physical delivery.
- Gray means booked/planned, unbilled, untracked, or another neutral state. Blue means assigned,
  dispatched, waiting, or pending review. Purple means actively in transit or partially paid.
- Amber means attention is needed: awaiting transfer, missing POD, due/no-Lorry-Receipt finance,
  delayed, or stale tracking. Green is reserved for delivered/completed, approved, paid, or live.
- Red means an exception or urgent state: undelivered, returned, cancelled, rejected POD,
  overdue billing, or offline tracking. Overdue billing remains a derived red warning over `DUE`.
- Add every new state to the shared mapping and its tests before using it on another screen;
  do not introduce page-specific color functions or a second transport badge vocabulary.

### Screen 1 — Dispatch Operations landing page

The existing Dispatch Board menu opens a page headed `Dispatch Operations` with a `New Trip`
action. The Trip planner begins with LR selection and provides a `New LR` action through the
existing LR form. Its Trip-context breadcrumb returns to Trip creation instead of the LR index.
Top-level views are Dispatch Board, Trips, and POD Center. The header tagline is
`Every LR in Sight. Every Action on Time.` Dispatch Board places its List View and Filter controls in the shared
tab row; those controls are hidden on Trips and POD Center. The Board has no KPI counter strip.

The default is outstanding LRs in the current calendar month. A Dashboard-style period selector in the shared
header reloads Dispatch Board, Trips, and POD Center for the chosen month, fiscal/custom period. Dispatch Board and
POD Center use LR document dates; Trips use planned dispatch dates, and unscheduled Trips are excluded while a dated
period is active.
Common filters cover search, state, vehicle,
and route; advanced filters cover parties, Trip, POD, tracking, billing, Lorry Receipt,
follow-up, and the selected document period. Board/List share filters and server pagination.

Board groups are Booked, In Transit, Delivered, and Settled. Customer-paid LRs appear only in Settled as a display
grouping; their operational state and independent financial state are not changed. Delivered unpaid LRs remain in
Delivered, while Assigned, Awaiting Transfer, and open exceptions remain with other outstanding work in Booked.
Cards show LR/route, current Trip/leg, vehicle/driver, tracking locality
and freshness, next stop, POD/billing/document badges where authorized, follow-up, and age. There is no Open button:
clicking or keyboard-activating a card opens its current or latest associated Trip and selects that LR. The Trip
breadcrumb returns to the originating Board/List view with its period, filters, sort, and page preserved. Card menus expose only valid permitted actions. New Trip opens the dedicated planner. Small
screens collapse filters and use status-grouped lists. List view uses seven server-paginated rows, places Trips where
LR Number previously appeared, and moves LR Number to the former Trip column.

### Screen 2 — Trip Create/Edit

A dedicated four-step page, also reusable for editing a Planned Trip:

1. **Select LRs:** customer, operational status, document-date range, and LR/route filters sit
   in the LR Receipt-style collapsible header panel beside a `New LR` action. Eligible LRs use
   the host `BaseTable` with five server-paginated rows and Customer/LR, route, consignee, and
   truck-number columns. Selections persist across filters and pages. Row checkboxes and the
   table-header checkbox select or deselect LRs on the current page without a separate manifest
   panel or standalone bulk-action buttons. Only
   `BOOKED`/`AWAITING_TRANSFER` LRs without another active assignment are eligible. Never
   silently remove an LR from another Trip.
2. **Lorry Details:** the Vehicle & Schedule controls are removed. Match the Lorry Receipt's
   Select Party card with Owner, Driver, and Broker contact pickers, including module-owned
   create/edit profile modals. A Freight Rate Card contains Paid To (limited to those three
   selected profiles), Lorry Hire, Advance Paid, and calculated Balance Due.
3. **Destination:** show one Trip Details card per selected LR, using the Lorry Receipt field
   layout: From, To, read-only LR Number, No. of Packages, Actual Weight, and Charge Weight.
   Values auto-fill from the LR and remain editable Trip-leg snapshots. To Station is required. Internal delivery stops are derived from destination/consignee groupings; the
   planner has no Rebuild Suggestions, mixed-origin confirmation, manual stop type/contact,
   merge, split, reorder, move-LR, add-stop, or remove-stop controls. Multiple origins are
   summarized without choosing one silently, and booked LR routes are never changed.
4. **Track:** use the Select Party-style `BaseContactPicker` in a Select Tracking Device card.
   Existing devices can be searched, selected, or cleared. `Add New Device` opens Tracking Device
   Registration with Driver Name and Driver Phone prefilled from the Step 2 Driver profile when
   available. The backend defaults an omitted device label to `Mobile`; no label field is shown.
   Successful registration selects the reusable device and highlights Server URL and Device
   Identifier with copy actions and Traccar Client APK instructions. No review-summary fields remain.

`Save as Planned` creates the Trip/legs and linked Lorry Receipt atomically and opens Trip Detail;
it does not dispatch. Vehicle/stops/assignments lock after dispatch except controlled actions.

### Vehicle and Driver management

The Trips index exposes a `Vehicle Registry` action using the host table/form patterns. Staff
can search, create, edit, deactivate, and inspect registration number, type/capacity, optional
owner profile, and status. Historical Trips retain snapshots after edits/deactivation. Driver
creation/editing continues through the existing Party Profile modal with its phone field now
available; there is no second Driver page with competing records.

### Screen 3 — Trip Detail

Trip Detail has no tab bar or Finance modal. The page mirrors Invoice Receipt detail using `BasePage`,
`BasePageHeader`, the Trips breadcrumb, Trip state badge, desktop header actions, detail cards,
`BasePdfPreview`, and the mobile `BaseActionBar`. LR views show Upload POD in the header for the selected LR.
The Finance view instead shows a blue Complete Trip button for a Dispatched Trip. Completion reuses the
existing transition and requires every active LR leg to have a final outcome. An Invoice-style Actions menu
remains available in both views.

The same host `RecordListPane` and `RecordListItem` rows provide Invoice Receipt search, sorting, order,
and typography. Each row shows LR number, consignor/route, date, POD, and Billing badges. Transport Details
contains LR/Trip numbers, consignor/consignee, LR date, truck, route, delivery stop, driver, and origin.
The selected LR PDF remains in the main page with an explicit LR Receipt title. A Finance card below all LR
rows shows permission-gated Supplier Payment, Invoice Receipt, Payment Received, and color-coded Profit &
Loss. Selecting it replaces the LR PDF with the Trip Finance Report and Finance Actions for Create Invoice
Receipt, Edit Lorry Receipt, and Edit LR. LR-specific actions retain the last selected LR; receipt/payment
return links restore the Trip, Finance/LR view, and selected LR. Record Payment is not a Trip Detail action.

Actions contains Add LR, Mark As Delivered through the existing delivery modal, and downloads for the LR
Receipt, selected LR's Invoice Receipt, Trip Lorry Receipt, latest actual POD file, and a Trip Finance
Report PDF. Standalone Delivered and Open PDF buttons are not retained on this page. Downloads use
authenticated requests and existing permission gates. The finance report uses the same `TripFinanceQuery`
and resource permissions as the financial cards, preserving Trip-level P&L without per-LR allocation or
payment proration.

The existing Trip finance API retains Supplier Payment, Trip-scoped Invoice Receipt, Customer Payment,
and Profit & Loss data for the temporarily hidden Hisabkitabb UI and the current financial cards.
Supplier Total is Net Amount Payable, excluding Advance Paid as a charge. Invoice amounts include only
this Trip's consignment lines, even on shared bills. Customer payments show allocated cash, TDS, other
deductions, and their settlement total per bill. Trip Detail Profit & Loss uses actual bank/cash Payment
Received from Customer, excluding TDS/other deductions, minus supplier Net Amount Payable. It remains
unavailable (`—` / Awaiting Customer Payment) until the first cash receipt. Additional Trip expenses
are not included in this P&L calculation.

### Screen 4 — LRs, shared stops, delivery, and exceptions

Group the manifest by stop with customer, consignee, LR, packages, operational/POD state, and
permitted actions. Print an amount-free operational manifest. `Mark Arrived` records one
vehicle arrival; it never marks all LRs delivered.

Each LR has Record Delivery, Record Exception, View Journey, Upload POD, Create Invoice
Receipt, and Open LR Workspace where valid. Delivery captures stop/leg, actual time, receiver,
optional phone/notes, and actor. `Deliver All at This Stop` may apply common receiver/time to
selected LRs but writes one event per LR. POD remains independent and billing remains unbilled.

Exception captures `UNDELIVERED`, `RETURNED`, or `CANCELLED`, actual time, mandatory reason,
optional notes/follow-up, and actor. It does not implicitly change POD, billing, transporter
payment, or other LRs. Transfer stops expose Arrive & Transfer instead of final delivery.
View Journey shows all prior/current legs and tracking associations.

### Screen 5 — Tracking registration and live position

Retain the existing Traccar Client workflow. Device registration creates a random `dt_…`
identity in Traccar, stores the company device, and displays configured `Server URL` and
`Device Identifier` with copy actions and APK setup instructions. These setup values are
visible only with Manage Transport Tracking; Traccar API credentials never reach the SPA.

The device selector distinguishes available devices from phones serving another active Trip.
Registering during Trip planning leaves a reusable registered phone if planning is cancelled;
it does not create a Trip assignment by itself. A selected driver prefills device contact data,
but driver and phone records remain separate.

Dispatch activates the selected assignment automatically. All LRs on a Trip derive their
current position through their active legs; transferred LRs switch to the new Trip while old
legs retain history. Customer responses expose only the current customer-safe leg and never
fleet-wide data or setup secrets.

Traccar/Nominatim supplies reverse-geocoded `address`; Laravel does not introduce another
geocoder. Display it as nearby locality/city with freshness, speed, accuracy, coordinates,
Open in Maps, and route history. If geocoding fails, retain coordinates/map link. GPS health
never changes delivery state.

### Screen 6 — POD Center and financial documents

POD Center offers only All, Missing, Pending Approval, and Rejected queues with eight server-paginated rows.
It uses the shared selected period and LR document dates rather than forcing all dates.
Each row's ellipsis menu provides Upload POD, Download LR, and View Trip where available; there is no Open LR
button. Upload POD opens the shared LR Proof of Delivery panel in a modal, using the profile-photo-style local
preview with an X to discard a selection before the explicit upload action. The empty POD picker is blank rather
than showing a profile avatar; existing avatar uploaders retain their defaults. There is no separate Replace POD
control; replacing a saved file means removing it first. The panel retains download/removal, approval, and
rejection through permission-gated host and module adapters. Staff/customer
upload keeps physical delivery time unchanged and creates `PENDING_APPROVAL`. Approve records reviewer/time;
rejection requires a reason and re-upload preserves review history. POD never blocks Trip completion, Invoice
Receipt creation, or Lorry Receipt settlement.

Use existing Invoice Receipt and Lorry Receipt forms rather than visually different financial
screens. Invoice Receipt consolidation is limited to one customer's LRs; different customers
on one Trip are billed separately. Every Trip's Lorry Receipt is manual, starts pending, and
can be created before or after dispatch/delivery. Financial actions remain permission-gated.

Enhance the existing related-documents page with complete journey legs, current Trip,
delivery events, POD, Invoice Receipt, and Lorry Receipt links. Trip Detail provides the Finance card and
Finance Report through the same application UI vocabulary.

## 13. Permissions, audit, and notifications

Retain existing dispatch, POD, tracking, revenue, cost, and profit abilities. Add granular
abilities for managing Trips, managing vehicles, recording delivery, managing transfers, and
managing Trip expenses. Reuse existing party-profile abilities for Driver registration.
Register abilities through the module registration system and preset rules.
Operational staff must not gain financial fields merely because they can view the board.

Audit Trip creation/edit/dispatch/completion/cancellation, assignments/transfers, delivery
and exceptions, vehicle/driver/device changes, Trip expenses, and manual Lorry Receipt
creation. Existing POD and host financial services retain their own audit/history.

Notify for follow-up assignment, customer POD awaiting review, delivery exceptions, and
appropriate daily digests for delivered-unbilled, no-Lorry-Receipt, owner-due, and tracking
health. Do not send a notification for every repeated GPS disconnection.

## 14. Migration from the prototype

Migration must be non-destructive and tested against a production database copy:

1. Add Trip-based tables and services without dropping existing receipt data.
2. Create operational Trips only from existing Lorry Receipts with linked LRs or tracking
   assignments; an unrelated financial Lorry Receipt does not automatically become a Trip.
3. Create one historical journey leg per existing LR–lorry link.
4. Generate delivery/transfer stops from LR destinations and preserve source references.
5. Move existing tracking assignments to their corresponding Trip.
6. Backfill reusable vehicles from distinct company vehicle/registration numbers where reliable;
   retain source references and flag ambiguous duplicates for review rather than merging blindly.
7. Preserve all existing Lorry Receipts, owner bills, supplier payments, Invoice Receipts,
   POD reviews, dispatch history, and customer receipts.
8. Map old `SETTLED` to operational `DELIVERED` plus independently derived financial state.
9. Mark inferred migration timestamps/statuses with a migration source; do not present them
   as newly observed GPS or delivery events.
10. Verify at most one active leg per LR, exactly one for assigned/in-transit LRs, and no
    duplicate customer-billing links.
11. Run old/new comparisons before switching reads and keep temporary compatibility adapters.
12. Remove legacy assignment behavior only after the new workflows pass acceptance tests.
13. During an explicit company-gated backfill only, every LR with document date **on or before
    2026-12-26** receives a missing-POD exemption. A fully paid cutoff LR also receives an inferred
    `DELIVERED` projection and a migration-only `APPROVED` POD review with `LEGACY` source, null media,
    and null actors; no POD file or real upload/review event is fabricated. Current tracking is suppressed
    for every cutoff LR. Active assignments stop only on all-legacy Trips; mixed-Trip tracking remains
    available to newer LRs. Paid delivery inference never closes an active newly planned operational leg.
    Newer LRs retain normal POD, delivery, and tracking rules, and live payment writes never trigger delivery.

## 15. Performance requirements

- Default board query is open/outstanding within the resolved fiscal period, with bounded custom ranges.
- Filter and paginate on the server; large boards use bounded columns plus counts/load-more.
- Use eager loading/batched maps and prevent N+1 document, POD, tracking, and finance lookups.
- GET board requests do not run a full historical synchronization.
- Maintain current-state projections after committed writes and provide an idempotent repair
  command instead of rebuilding everything on each request.
- Preserve request-race handling for polling and avoid notification-driven polling storms.
- Add indexes for company/state, active leg, Trip/stop sequence, tracking Trip, and billing link.

## 16. Coordinated implementation phases

These are internal engineering checkpoints for one complete implementation, not separate UI
releases. After each checkpoint, update the Delivery Summary and section 19 with verification.

### Phase 1 — Domain foundation and gates

- [ ] Encode state/transition and enabled/disabled-company tests before implementation.
- [ ] Add migrations, models, relationships, invariant checks, and company-scoped queries.
- [ ] Add Vehicle Registry plus vehicle/driver snapshots and historical backfill.
- [ ] Reuse Driver profiles and expose their phone field without breaking Lorry Receipts.
- [ ] Test both carriage types requiring the same manual Lorry Receipt process.

### Phase 2 — Trip planning

- [ ] Implement Trip CRUD, multi-customer eligible-LR query, persistent manifest inputs,
  automatic/shared stop planning, LR assignment, Resources, routes, and permissions.
- [ ] Implement Trip index/detail APIs, including empty Trips.
- [ ] Add the explicit manual `Create Lorry Receipt` action for every Trip through the existing
  form/save path, with Trip prefill and operational-manifest protection.
- [ ] Adapt `LrLinkService` for multi-Trip historical Lorry Receipt links and same-customer
  Invoice Receipt validation without changing ordinary document behavior.
- [ ] Verify same-customer-only Invoice Receipt consolidation across a mixed-customer Trip.

### Phase 3 — Dispatch and tracking

- [ ] Implement dispatch, completion, cancellation, and amount-free manifests.
- [ ] Move tracking assignments to Trip and current-leg customer tracking.
- [ ] Preserve Traccar registration/setup, link phones optionally to Driver profiles, and start
  the selected phone automatically on dispatch without making tracking mandatory.
- [ ] Preserve reverse-geocoded locality, coordinate fallback, and history across transfers.

### Phase 4 — Delivery and transfers

- [ ] Implement delivery events, shared-stop arrival, per-LR bulk delivery, and independent POD.
- [ ] Implement atomic multi-leg transfers and complete operational timelines.
- [ ] Implement undelivered, returned, and cancelled reasons and follow-up queues.

### Phase 5 — Dispatch Operations frontend

- [ ] Build the agreed application-native Board/List, Trip planner/detail, manifest, tracking,
  delivery, transfer, and POD Center screens using shared host components/theme tokens.
- [ ] Keep Lorry Receipt manually creatable for legacy Trips without linked receipts.
- [ ] Verify responsive, keyboard, accessible, and enabled/disabled-company interactions.

### Phase 6 — Trip finance workspace

- [ ] Build Trip Detail customer billing/payment and transporter document/pending-payment values.
- [ ] Support per-customer Invoice Receipt consolidation across mixed-customer Trip revenue.
- [ ] Add Trip-level cash-receipt P&L without per-LR allocation.

### Phase 7 — Cleanup and rollout

- [ ] Verify production-copy migration, performance, and compatibility.
- [ ] Remove obsolete prototype code only after the complete replacement passes acceptance.
- [ ] Update module documentation, Delivery Summary, progress log, and release notes.

## 17. Required tests

### Unit

- Every allowed/forbidden Trip and LR transition.
- One active leg and repeated transfers.
- Transfer stop versus final delivery.
- Mandatory exception reasons.
- Independent delivery/POD/tracking states.
- Every Trip starts with its linked Lorry Receipt and follows the same supplier settlement process.
- A transferred LR may link to different Trip Lorry Receipts, never twice on one receipt, and
  Trip-bound financial edits cannot alter the operational manifest.
- Vehicle registration-number uniqueness, Driver reuse, and immutable Trip snapshots.
- Multi-customer manifests and route-derived shared/separate stop suggestions.
- Bulk shared-stop delivery still creates one independent event per LR.
- Consolidated Invoice Receipts for one customer, rejection of cross-customer lines, and
  one-bill-per-LR enforcement.
- Selected-phone automatic tracking start on dispatch and no-phone dispatch.
- Trip-level P&L from actual bank/cash receipts minus supplier Net Amount Payable, excluding deductions,
  returning null before the first receipt and never allocating profit per LR.

### Feature

- Trip planning across several customers, automatic multi-stop manifests, shared-stop arrival,
  individual/bulk delivery, dispatch/completion/cancellation.
- Traccar registration returns protected Server URL/Device Identifier; dispatch activates the
  selected device; locality/address and coordinate fallback remain customer-safe.
- Multi-leg transfer and current-leg customer tracking.
- Delivery without POD followed by later POD approval.
- Manual Lorry Receipt creation/prefill and settlement for legacy Trips, including a
  transferred LR appearing in two Trips' historical financial links.
- Customer Invoice Receipt creation after delivery and consolidated LR lines.
- Company isolation, enabled/disabled module gates, Bouncer abilities, financial-field isolation,
  and no transport writes/projections/notifications for an opted-out sibling company.
- Legacy compatibility and historical backfill invariants.

### Frontend and regression

- Typed API/build/lint checks for the module and host frontend.
- Outstanding default excludes older out-of-period LRs; explicit ranges include them and scope counters.
- Empty Trips appear; no duplicate/dead board implementations remain.
- Ordinary LR Receipt, Invoice Receipt, Lorry Receipt, POD, payment, and portal tests remain green.
- Run focused module tests first, then host regression tests, Pint on modified PHP, and the
  required frontend build after files under `resources/` or module frontend files change.

## 18. End-to-end acceptance scenario

1. Create four LRs across two customers, two consignees, and two destinations; two LRs for
   one customer share the same physical delivery stop.
2. Create a Trip using the Vehicle Registry and an existing Driver profile.
   Select LRs across both customers, confirm automatic origin/shared-stop suggestions, and
   leave its Lorry Receipt pending.
3. Register/select a Traccar Client phone, dispatch the Trip, verify automatic tracking start,
   and exercise live locality plus an offline/coordinate-fallback interval.
4. Transfer the other customer's LR to a second Trip and preserve both journey legs.
5. Record shared-stop delivery for the two same-customer LRs without POD, verifying one
   arrival and separate delivery events; upload and approve one POD later.
6. Record final delivery for the transferred LR on the second Trip.
7. Record an undelivered exception for the fourth LR with a mandatory reason.
8. Manually create and settle Lorry Receipts for both Trips.
9. Create one consolidated Invoice Receipt for the two same-customer delivered LRs and a
   separate Invoice Receipt for the other customer's delivered LR.
10. Verify customer finance, transporter finance, and Trip P&L independently across those customer bills,
    using actual cash receipts minus supplier Net Amount Payable without deductions or per-LR allocation.
11. Verify no-Lorry-Receipt queues include either ownership type before manual creation.
12. Verify the customer portal sees only the current journey leg and safe current tracking.
13. Verify restricted staff and other companies cannot access operational or financial data.
14. Disable the module for a sibling company and verify transport pages/APIs are unavailable,
    background work does not write transport projections, and ordinary host behavior remains.

The feature is complete only when this scenario, migration checks, permission boundaries,
and host regressions pass. Do not substitute the prototype Lorry Receipt-driven lifecycle
for the Trip-based model described here.

## 19. Progress log

Update this log at every implementation checkpoint together with the Delivery Summary. Include
what changed, tests/builds actually run and their results, known issues, and the next action.
Never record unrun checks as passing.

### 2026-12-30 — Specification consolidated

- Agreed Trip-based operations, manual Lorry Receipt for every Trip, multi-customer manifests,
  route-derived shared stops, reusable vehicles, existing Driver profiles, Traccar-on-dispatch,
  independent delivery/POD/finance, and application-native UI contracts.
- Added the company enablement gate, Delivery Summary, phased runbook, and acceptance coverage.
- Audited host reuse and recorded frontend runtime boundaries, multi-Trip Lorry Receipt linkage,
  same-customer billing validation, Trip-bound form behavior, and constraint/command safeguards.
- Implementation: not started.
- Verification: document structure and required-rule checks only; no application tests run.
- Next action: Phase 1 domain/state tests and schema foundation.


### 2026-12-30 — Trip implementation and local rollout

- Implemented the Trip aggregate, vehicle registry and snapshots, multi-customer manifests,
  route-derived stops, dispatch/completion/cancellation, delivery events, exceptions, transfers,
  Trip tracking, independent POD, manual Lorry Receipt linkage, same-customer Invoice Receipts,
  Trip expenses, operational Resources, Finance Control Tower, and company/ability gates.
- Replaced the prototype frontend with Dispatch Operations, Trip planner/detail, Trips, POD Center,
  Vehicle Registry, tracking, and Finance pages. Added `?lr_id=` Invoice Receipt prefill and retained
  the existing financial forms and host workflows.
- Added the non-destructive `lr-receipts:backfill-trips` command and gated background synchronization.
  Historical Lorry Receipt links remain financial history; current assignment comes from journey legs.
- Final focused backend run: **83 tests / 554 assertions passed**, including **12 Trip tests / 112
  assertions**. Previously failing non-updater host groups then passed **27 tests / 93 assertions**;
  updater groups passed **18 tests / 54 assertions** with `CONTAINERIZED=false`, their intended mode.
- An initial full parallel run reached **2,596 passed / 21 failed (17,908 assertions)**. The transport
  fixture/catalogue failures were corrected and all failing groups passed the serial reruns above. A
  second clean full-suite run has not been performed, so the full suite is not recorded as passing.
- Module ESLint passed with zero warnings; module TypeScript, Vite bundle verification, host production
  build, and Pint on modified PHP passed. The final Invoice Receipt prefill edit was rebuilt successfully.
- Backed up the local MySQL database to `/tmp/ssgls-pre-trip-backup.sql`, rebuilt/recreated `ssgls-app`,
  and ran all three `2026_12_30` module migrations. The first backfill created **118 Trips, 144 legs,
  117 vehicles, and 3 Trip tracking assignments** for Company 1; Company 2 had no eligible legacy source
  rows. The second run created **zero** new records. Verification found **zero LRs with duplicate active
  legs**. Existing receipts, POD, payments, and tracking records were retained.
- Live HTTP smoke checks passed for health, Trips, Trip detail/timeline/history, eligible LRs, Vehicles,
  Dispatch Board, POD filtering, and Finance. Board summary returned 179 open, 35 unassigned, and 143
  in-transit LRs. Disabled Company 3 returned 403 on Trips, Board, and Finance. The temporary smoke API
  token was revoked.
- Local Traccar is not configured. New Trip live/history endpoints now return the legacy-compatible 503
  `The tracking service is unavailable.` response instead of a 500; real GPS ingestion was not exercised.
- Known remaining verification: configure Traccar and exercise live GPS/browser acceptance, run clean full
  CI, rehearse against a separate production copy, and measure large-board/finance query and payload budgets.
- Next action: perform those external acceptance checks; no known implementation blocker remains.



### 2026-12-30 — Dispatch Board period selection

- Added the Dashboard-style period picker with current/previous fiscal year, last 12 months, and
  validated custom ranges. Board cards, totals, and summary counters now use the selected period.
- POD Center explicitly retains its all-dates operational queues. Rapid period changes ignore stale
  responses, and duplicate advanced date fields were removed.
- Final verification: **84 transport tests / 574 assertions passed**, including 13 Trip tests /
  132 assertions. Module ESLint, TypeScript, production build, bundle verification, Pint, and diff
  checks passed. Live MySQL returned the company fiscal period (2026-04-01 through 2027-03-31),
  exact custom periods, all-dates POD queues, and 422 for a reversed range. Deployed bundle checksum
  matched the verified build; the temporary smoke token was revoked.

### 2026-12-30 — Trips index table alignment

- Replaced the custom Trips table and Previous/Next buttons with the host `BaseTable` used by
  Invoice Receipts, including standard typography, responsive rows, numbered pagination, and
  page-local checkbox selection with a clear-selection action.
- Added the planned-dispatch Date column and a separate Status column. Trip Number now opens
  Trip Detail directly; the standalone Open button was removed. The row menu provides View Trip,
  Edit Planned Trip, and the applicable Lorry Receipt action without bypassing dispatch confirmation.
- Verification: module ESLint, TypeScript, production build, bundle verification, and diff checks
  passed. The deployed bundle checksum matched the verified build and live health returned 200.
  No backend behavior or API response changed.

### 2026-12-30 — Server-sorted Trips and Dispatch List tables

- Added allowlisted, validated `orderByField` / `orderBy` sorting with deterministic ID tie-breakers
  to Trip and Dispatch Board queries. Existing default ordering remains when no sort is selected.
- Trip Date, Number, Vehicle, Driver, Origin, Carriage, and Status columns now sort through the API;
  Vehicle and Driver use separate columns. Derived manifest/document values remain non-sortable.
- Replaced the custom Dispatch List with the host `BaseTable`, including standard pagination,
  responsive rows, checkbox selection, linked LR numbers, badges, and an action menu. Board cards,
  periods, counters, filters, modal actions, and POD upload retain their existing behavior.
- Restored explicit validation for every existing Board filter and added coverage for combined
  filters, sorting across server pages, tied values, and rejected unsafe sort input.
- Verification: **87 transport tests / 666 assertions passed**, including 16 Trip tests / 218
  assertions. Pint, module ESLint, TypeScript, production build, bundle verification, and diff
  checks passed. Live MySQL verified Trip/Board ordering, existing filters, 422 for invalid sorts,
  and a matching deployed bundle checksum. The temporary smoke token was revoked.

### 2026-12-30 — Current Trip links and migrated challan numbers

- Dispatch List LR numbers are plain text again. Current Trip numbers are keyboard-accessible links
  to Trip Detail, while vehicles remain plain text and the row menu retains its mobile Trip action.
- Historical backfill now uses the linked Lorry Receipt challan number instead of `LEGACY-{id}`.
  Existing migrated Trips are repaired idempotently before the already-migrated skip. Empty,
  over-length, and globally conflicting numbers retain their safe fallback and are counted as conflicts.
- New operational Trips retain their independent `TRIP-{id}` numbers; financial links, journey history,
  timestamps, and new Trip numbering were not changed.
- Verification: **88 transport tests / 676 assertions passed**, including 17 Trip tests / 234 assertions;
  the final migration rerun passed 2 tests / 18 assertions. Pint, module ESLint, TypeScript, production
  build, bundle verification, and diff checks passed.
- Live preflight found 118 eligible migrated Trips with valid, unique, collision-free challan numbers.
  Backed up `lr_trips` to `/tmp/ssgls-pre-challan-renumber-lr_trips.sql`, renamed all 118 with zero
  conflicts, then verified zero creations/renames on the second run, zero remaining `LEGACY-` values,
  and zero challan mismatches. The deployed frontend bundle matches the verified build.

### 2026-12-30 — Semantic transport status badges

- Replaced every module `BaseBadge` call with the shared `TransportStatusBadge` and host
  `BaseStatusPill`. The old calls supplied Tailwind class names to props that expect CSS colors,
  so invalid inline styles fell back to green for every state.
- Centralized operational, POD, billing, transporter-document, and tracking tone mappings.
  Operational state remains primary; mobile secondary badges now include explicit domain labels,
  including `Billing DUE`, `Transporter PAID`, and `Tracking UNTRACKED`.
- Added a persistent 33-case status verification script and documented the shared convention so
  future states cannot introduce page-specific colors. Unknown states safely fall back to gray.
- Verification: all 33 mappings plus unknown-state fallback and formatting passed; module ESLint,
  TypeScript, production build, bundle verification, host production build, and source checks passed.
  Deployed module/host checksums match the verified builds and live health returned 200.
- The optional backend regression rerun did not complete because host PHP lacks SQLite and the
  isolated MySQL migration was too slow after interrupted attempts; its test database was removed.
  No PHP/backend behavior changed in this checkpoint, so no backend pass is claimed.
- Next action: hard-refresh and visually smoke-test the mobile card hierarchy, secondary badge
  wrapping, dark mode, and desktop table badges.

### 2026-12-31 — Fully paid legacy delivery and POD/tracking exemptions

- Added an explicit, company-gated backfill repair for migration-marked LRs whose customer Invoice
  Receipt is fully paid. Active legs become `DELIVERED` with an inferred migration event; POD becomes
  optional without fake approvals. Existing delivery events and payment/tracking history are retained.
- Stops and Trips complete only when no active legs remain. Mixed Trips stay dispatched in tests.
  Customer payment writes do not trigger delivery. LR edits now preserve an explicit POD exemption.
- POD Missing excludes exempt LRs, real POD reviews remain visible, and final-outcome cards no longer
  show irrelevant current tracking. Nullable statuses are hidden on mobile and shown as dashes in tables.
- Verification: **101 transport tests / 847 assertions passed**, including the new mixed-Trip,
  already-delivered, idempotency, board, POD-edit, and tracking cases. ESLint, TypeScript, 33 status
  mappings, Pint, module/host production builds, and bundle verification passed.
- Backed up MySQL to `/tmp/ssgls-pre-legacy-paid-delivery.sql`. Live repair created **85 inferred
  deliveries**, **86 POD exemptions**, completed **74 stops** and **68 Trips**. All 69 paid-affected
  legacy Trips are completed; 49 other legacy Trips remain dispatched. The second run changed zero
  records and found zero paid active legs, paid POD requirements, duplicate active legs, or active
  tracking assignments on completed Trips.
- Live API returned repaired LR 105 as `DELIVERED` with null POD/tracking states. Temporary token
  revoked, deployed checksums matched, and application health returned 200.
- Next action: hard-refresh the Board/POD Center and visually verify historical cards and queues.

### 2026-12-31 — Trip planner Lorry Details and linked receipt creation

- Replaced Vehicle & Schedule with Lorry Details: Owner/Driver/Broker contact pickers, module-owned
  profile create/edit modals, and a Freight Rate Card containing Paid To, Lorry Hire, Advance Paid,
  and calculated Balance Due. Paid To is limited to the three selected profiles.
- Removed planner vehicle registration, carriage, scheduling, and old driver-modal state/payload code.
  Origin is now nullable until LR route suggestions provide it; new planner Trips default to HIRED.
- Added `TripLorryReceiptService` to create or update the linked Lorry Receipt through the existing
  `InvoiceService` inside the Trip transaction. It reuses normal receipt numbering, exact manifest
  linkage, party snapshots, supplier bill/advance settlement, and financial edit behavior.
- Added permission-gated `GET /trips/{trip}/lorry-details` for Planned Trip editing. Operational
  resources still expose no financial amounts. Legacy Trips without receipts retain manual creation.
- Verification under the testing hold: PHP syntax/Pint, module ESLint, TypeScript, production build,
  bundle verification, and diff checks only. No tests or test databases were run.
- Local MySQL migration `2026_12_31_000001_make_lr_trip_origin_optional` ran successfully in
  `ssgls-app`. The application image/code volume was rebuilt and the deployed bundle checksum matched.
- Next action: visually verify planner create/edit and perform final transactional/API acceptance when
  the user lifts the testing hold.

### 2026-12-31 — Destination Trip Details and additive Trip manifests

- Replaced Route & Stops with Destination: one auto-filled Trip Details card per selected LR, with
  editable Trip-specific From/To, packages, Actual Weight, and Charge Weight; LR Number stays tied
  to the selected LR. Removed the manual stop editor and all obsolete planner controls/state/types.
  The shared Trip Details cards use the concise visible labels `From` and `To` in both planning and
  additive manifests; backend snapshot field names and validation remain unchanged.
- Added nullable journey-leg snapshots with LR fallbacks. Planned edits preserve them, transfers
  carry them forward, internal delivery stops derive from edited destinations/consignees, and the
  linked Lorry Receipt uses the leg route and safe single-LR package/weight mapping.
- Added additive `Add LRs` to Planned and Dispatched Trip Detail using the shared LR selector and
  Trip Details cards. New legs become Assigned or In Transit respectively, open stops are reused,
  completed stops are not reopened, and linked receipts update in the same transaction without
  changing freight, advance, or settlement values. Existing legs and delivery history are untouched.
- Verification under the testing hold: PHP syntax/Pint, module ESLint, TypeScript, module production
  build and bundle verification, host production build, and diff checks passed. No tests or test
  databases were run.
- Backed up MySQL to `/tmp/ssgls-pre-destination-trip-details.sql`. The first migration process was
  terminated after three columns; the migration was made column-idempotent and its retry completed
  successfully. All five columns and the migration record were verified.
- Rebuilt/recreated `ssgls-app`, synchronized the persistent module volume, and matched deployed
  module/host checksums to the verified builds. `/up` returned 200 after startup.
- Next action: visually verify Destination and Add LRs, then perform final transactional/API
  acceptance when the user lifts the testing hold.

### 2026-12-31 — Track device selector and registration

- Renamed Tracking & Review to Track and replaced the complete old section with a Select Party-style
  Select Tracking Device card. Removed the old dropdown, review summary, modal, state, and functions.
- Added Tracking Device Registration with only Driver Name and Driver Phone, prefilled from the
  selected Driver profile. Device Label is absent from the screen and defaults to `Mobile` in the
  backend; existing API callers may still supply a custom label.
- Successful registration selects the reusable device and highlights Server URL and Device Identifier
  with copy actions and Traccar Client APK instructions. Trip saving and automatic dispatch behavior
  are unchanged.
- Verification under the testing hold: PHP syntax/Pint, module ESLint, TypeScript, production build,
  bundle verification, and diff checks passed. No tests or test databases were run.
- Deployed the backend/components/module bundle to `ssgls-app`; deployed checksum matches and the
  application remains healthy. The tracking picker uses the same responsive grid width as Select
  Party, and the final `Done` action saves and opens `/admin/modules/lr-receipts/trips/{id}`.
- Next action: visually verify device selection, Driver prefill, registration errors, setup copying,
  and final tracking acceptance when the testing hold is lifted.

### 2027-01-01 — Trip Detail Overview and Hisabkitabb

- Rebuilt Trip Detail with exactly Overview and Hisabkitabb tabs. The header retains only Add LR and
  Complete Trip where valid; Dispatch Trip moved to the Trips index with its confirmation dialog.
  Open/Create Lorry Receipt, carriage labels, and the old manifest/tracking/finance/timeline tabs are gone.
- Overview reuses `TransportCard` and `DispatchCardFactory` for the Trip's complete manifest, including
  delivered LRs whose legs are no longer active. Cards have only Upload POD and Delivered actions.
- Added company-scoped Trip LR and Hisabkitabb endpoints with explicit Resources and ability filtering.
  Supplier Total uses Net Amount Payable without adding Advance; shared Invoice Receipts include only
  this Trip's consignment lines; customer payments expose per-invoice cash, TDS, and other deductions;
  contribution subtracts supplier cost and additional Trip expenses without per-LR allocation.
- Corrected the Finance Tower fallback so Advance is not double-counted as supplier cost. Removed
  carriage-type fields, constants, writes, filters, sorting, frontend types, and test fixtures. Removed
  the obsolete Tracking/Transfer components and unused frontend API methods.
- Verification under the testing hold: PHP syntax, Pint on all 15 changed PHP files, module ESLint,
  TypeScript, production build, bundle verification, and diff checks passed. Repository-wide Pint still
  reports ten unrelated pre-existing style issues. No tests or test databases were run.
- Backed up MySQL to `/tmp/ssgls-pre-trip-hisabkitabb-redesign.sql`. Migration
  `2027_01_01_000001_drop_carriage_type_from_lr_trips_table` completed and the column's absence was
  verified. Deployed module code and bundle; checksums match and `/up` returned 200. Refreshed the stale
  Laravel route cache and verified that both `/trips/{trip}/hisabkitabb` and `/trips/{trip}/lrs` are registered.
- Next action: visually verify both tabs and perform transactional/financial acceptance when the user
  lifts the testing hold.

### 2027-01-01 — Invoice Receipt-style Trip workspace

- Restored the verified Overview/Hisabkitabb baseline from `stash@{0}` without dropping it, then replaced
  only the Overview card grid with a master/detail LR workspace. Dispatch Board cards are unchanged.
- Added a searchable/sortable LR list with operational/POD badges and responsive horizontal layout. The
  selected LR workspace provides Record POD, valid Delivered, customer finance, and its LR Receipt PDF
  through the host `BasePdfPreview`.
- Added exact per-LR Invoice Receipt consignment lines and related invoice payment allocations. Shared
  payments are detected across the entire invoice, including consignments outside the Trip, and are never
  prorated. One unchanged Trip Financial Summary appears above the PDF without per-LR cost/profit allocation.
- Refined the left panel to reuse the host Invoice Receipt `RecordListPane`/`RecordListItem` components
  directly. Search and sort controls are disabled; each row shows LR number, consignor/route, and date,
  and selects the workspace without navigation.
- Verification under the testing hold: PHP syntax/Pint, module TypeScript, zero-warning ESLint, module and
  host production builds, bundle verification, and diff checks passed. No tests or test databases were run.
- Deployed module code/components and the production module/host bundles. Deployed checksums match and
  `/up` returned 200.
- Next action: visually verify LR switching, PDF loading, shared-payment labels, POD/delivery actions, and
  responsive layouts; perform transactional acceptance when the testing hold is lifted.

### 2027-01-01 — Exact Invoice Receipt page structure

- Removed the Trip Detail tab bar and temporarily hid Hisabkitabb. Its component, finance endpoint, and
  accounting behavior remain available for a later iteration; selected-LR finance and the shared Trip
  Financial Summary remain visible.
- Replaced the custom Trip header/sections with the Invoice Receipt `BasePage`, `BasePageHeader`,
  `BaseLrReturnBreadcrumb`, status badge row, five-column `BaseStatStrip`, Transport Details card,
  `BasePdfPreview`, and phone `BaseActionBar`. The LR `RecordListPane` remains a sibling of the main page,
  exactly like Invoice Receipt detail.
- Preserved Record POD, valid Delivered, Add LR, Complete Trip, PDF opening, mobile actions, refresh after
  writes, and permission-gated financial cards.
- Verification under the testing hold: module TypeScript, zero-warning ESLint, production build, bundle
  verification, and diff checks passed. No tests or test databases were run.
- Deployed the module source and production bundle; deployed checksum matches and `/up` returned 200.
- Next action: visually compare Trip Detail with Invoice Receipt detail on desktop and phone and perform
  transactional acceptance when the testing hold is lifted.

### 2027-01-01 — Invoice-style LR filters, actions, and Finance dialog

- Restored the full host Invoice Receipt `RecordListPane` search, sort, order, and row typography. LR rows
  now include POD/Billing badges. Consolidated LR/Trip/consignor/date/truck values into Transport Details
  and removed the separate stat strip.
- Replaced standalone page actions with Record Payment, Finance, and an Invoice-style Actions dropdown.
  Record Payment uses the selected LR's SENT/VIEWED Invoice Receipt with a positive balance and the
  `create-payment` ability. Finance opens the unchanged previous `TripHisabkitabb` UI in a large modal.
- Actions includes Add LR, Mark As Delivered through the retained delivery modal, authenticated LR/Invoice/
  Lorry/POD downloads, and a new Trip Finance Report PDF. Latest POD media is batched per LR. Invoice status,
  balance and PDF metadata, Lorry PDF metadata, and payment ability remain permission-gated.
- Added `GET /trips/{trip}/finance-report` with the same company, module, and finance-ability boundaries as
  the dialog. Its PDF uses `TripFinanceQuery`/`TripFinanceResource`, so unauthorized sections are omitted
  and Trip contribution retains the agreed accounting rules.
- Verification under the testing hold: PHP syntax/Pint, module TypeScript, zero-warning ESLint, production
  build, bundle verification, route cache, and diff checks passed. No tests or test databases were run.
- Deployed backend, report Blade, routes, module source, and production bundle. Live smoke responses for Trip
  118 returned the new LR/finance fields and a 200 `application/pdf` report beginning `%PDF`; the temporary
  token was revoked. Deployed checksum matches and `/up` returned 200.
- Next action: visually verify search/sort, Finance dialog, action availability, and downloaded documents;
  perform transactional acceptance when the testing hold is lifted.

### 2027-01-01 — Finance card workspace and contextual returns

- Replaced the Finance header buttons and modal workflow with a Finance card below the searchable LR rows.
  The card shows permission-gated Supplier Payment, Invoice Receipt revenue, Payment Received as total
  settled cash/TDS/other deductions, and green/red Trip Profit & Loss without per-LR cost allocation.
- Selecting Finance replaces the LR PDF with the existing Trip Finance Report. Finance Actions above the
  report link to Create Invoice Receipt, Edit Lorry Receipt, Edit LR, and Record Payment while retaining the
  last selected LR as their explicit context. Document-edit abilities were added to the finance resource.
- LR PDF previews now use an explicit `LR Receipt - {LR number}` title; ordinary Invoice labels/templates
  were not changed. The three-dot Actions trigger retains the Invoice Receipt icon and styling.
- Added validated Trip return query context to the host return utilities and breadcrumbs. Invoice Receipt,
  Lorry Receipt, LR, and Payment create/edit saves preserve the Trip, Finance/LR view, and selected LR so
  their detail breadcrumbs return to the same Trip workspace. Payment creation now uses the shared return
  breadcrumb as well.
- Verification under the testing hold: PHP syntax/Pint, module ESLint, module TypeScript, module production
  build and bundle verification, targeted host ESLint, host production build, and diff checks passed. No
  tests or test databases were run.
- Deployed the changed backend/module source and module/host production bundles. Deployed checksums match;
  `/up` returned 200 on the exposed container port. Authenticated Trip 118 finance data included all three
  new action permissions and its report returned 200 `application/pdf` beginning `%PDF`; the temporary token
  was revoked and verified absent.
- Next action: visually verify Finance/LR selection, report loading, action availability, and Back to Trip
  navigation on desktop and phone; perform transactional acceptance when the testing hold is lifted.

### 2027-01-01 — Cash-receipt P&L and contextual header actions

- Changed Trip Detail Profit & Loss to settled Payment Received from Customer, including cash, TDS, and
  other deductions, minus supplier Net Amount Payable. Additional Trip expenses do not affect this P&L.
- Updated the Finance Report and retained finance components to display the same Payment Received − Supplier
  Payment formula. The Finance card consumes the corrected backend value.
- Replaced Record Payment with Upload POD only on LR headers, using the existing POD endpoint and refreshing
  the selected LR afterward. Record Payment was also removed from Finance Actions.
- Added a blue Complete Trip button only on the Finance header for Dispatched Trips. Its confirmation dialog
  calls the existing completion transition, which still requires final outcomes for every active LR leg.
- Verification under the testing hold: PHP syntax/Pint, module ESLint, TypeScript, production build, bundle
  verification, and diff checks passed. No tests or test databases were run.
- Deployed the backend, report Blade, module source, and production bundle; checksums match. Live Trip 118
  returned Payment Received 0, Supplier Payment 9,900,000, and P&L −9,900,000 with `formula_matches=true`;
  its report returned 200 `application/pdf` beginning `%PDF`. The temporary token was revoked.
- Next action: visually verify POD selection/upload and completion errors/success on desktop and phone;
  perform transactional acceptance when the testing hold is lifted.


### 2027-01-01 — Finance Tower removal and Dispatch Operations cleanup

- Removed the Finance Control Tower page registration, menu section, `/admin/modules/lr-receipts/finance`
  frontend route, `/api/v1/lr-receipts/finance/control-tower` endpoint, controller, query, resource, API
  wrapper/types, and obsolete feature-test block. Trip Detail's separate Finance card/report remains intact.
- Replaced the Dispatch Operations subtitle with `Every LR in Sight. Every Action on Time.` and added the
  tagline to persistent bundle verification.
- Deleted 14 dead files: four Finance Tower files, four unused Trip modal/detail components, the unused
  Vehicle Registry modal, three unused support helpers, and two obsolete type files. Removed unused Trip
  finance revenue/expense/payment-permission payload fields as well.
- Verification under the testing hold: PHP syntax/Pint, module ESLint, TypeScript, production build, bundle
  verification, import-graph/reference scans, and diff checks passed. No tests or test databases were run.
- Deployed the changed/deleted code and production bundle; checksums match. The old Finance API returned 404,
  Trip 118's Finance API retained P&L with a 200 response, the bundle contained the new tagline and no Finance
  Tower route/API markers, and `/up` returned 200. The temporary token was revoked.
- Next action: hard-refresh and visually verify Dispatch Board/Trips/POD Center navigation and Trip Detail

### 2027-01-01 — Focused POD Center and shared Proof of Delivery modal

- Limited POD Center to All, Missing, Pending Approval, and Rejected, removed the Approved/Exceptions/
  Awaiting Transfer tabs, and changed server pagination to eight rows. Existing backend exception filters
  remain available to other operational consumers.
- Replaced inline Upload/Review/Open LR controls with an ellipsis menu for Upload POD, Download LR, and View
  Trip. LR downloads use authenticated blob requests and Trip actions open the current Trip by ID.
- Extracted the LR Proof of Delivery UI into a host-shared `LrPodPanel`; the existing `LrPodCard` remains a
  thin host-service adapter. POD Center supplies its module client/capabilities through a separate adapter,
  avoiding host Pinia/router assumptions while retaining upload, replacement, review, rejection, download,
  and removal behavior in a modal.
- Verification under the testing hold: module ESLint, TypeScript, production build and bundle verification,
  targeted host ESLint, host production build, PHP syntax/Pint, and diff checks passed. No tests or test
  databases were run.
- Deployed module/host source and production bundles; checksums match. Live POD Board returned eight rows,
  91 total records, and 12 pages. LR 901 related documents returned its POD requirement and manage/review
  capabilities with a 200 response. `/up` returned 200; the temporary token was revoked.
- Next action: visually verify the four tabs, row menus, modal file operations, and responsive layouts;
  perform transactional acceptance when the testing hold is lifted.

  finance; perform transactional acceptance when the testing hold is lifted.


### 2027-01-01 — Profile-photo-style POD selection

- Changed the shared `LrPodPanel` uploader to the same avatar-mode `BaseFileUploader` interaction used by
  Account Settings → Profile Photo. Selecting an image shows its local square preview; X discards the local
  selection so another file can be chosen before the explicit Upload Proof of Delivery action. The POD picker
  suppresses only its default profile avatar through an opt-out on `BaseFileUploader`, leaving Profile Photo and
  other avatar uploaders unchanged. POD Center uses the standard small modal with compact padding, and its
  upload action sits outside the input group at natural width like the Profile Photo save action.
- Removed the separate Replace POD uploader. The selection control appears only when no saved POD exists;
  replacing a saved POD means removing it first. Failed uploads retain the selected preview for retry, and
  existing review, rejection, download, and saved-file removal behavior remains unchanged.
- Verification under the testing hold: module ESLint, TypeScript, production build and bundle verification,
  targeted host ESLint, host production build, and diff checks passed. No tests or test databases were run.
- Deployed the shared panel and module/host production bundles; checksums match and `/up` returned 200. No POD
  upload, removal, review, or other transactional mutation was performed during verification.
- Next action: visually verify image/PDF selection, X-to-discard, failed-upload retry, and successful upload;
  perform transactional acceptance when the testing hold is lifted.

### 2027-01-01 — Shared monthly Operations period and four-group Dispatch Board

- Moved the Dashboard-style period picker into the shared Dispatch Operations header with This Month as the default.
  Dispatch Board and POD Center filter LR document dates; Trips filter planned dispatch dates. Month, fiscal-year,
  last-12-months, and custom ranges survive tab switches, and invalid ranges remain validated by Form Requests.
- Changed Dispatch List to seven rows per page, swapped LR Number with the Trip column, and renamed that column Trips.
  The host server table accepts an optional initial page and honors its existing sort props for contextual returns.
- Reduced Board view to Booked, In Transit, Delivered, and Settled. Customer-paid LRs use the Settled display group;
  this does not create a new lifecycle state or couple operational delivery to finance.
- Removed the card Open button and modal-opening card event. Active and historical associated Trips are available
  through separate explicit card fields, so clicking or keyboard-activating any associated card opens Trip Detail and
  selects its LR without treating historical legs as current assignments. Trip Detail's source-aware breadcrumb and
  browser Back restore the originating Board/List period, filters, sorting, and page.
- Updated regression source for seven-row pagination, Trip period filtering/metadata, and historical associated-Trip
  responses. Verification under the testing hold: module ESLint, TypeScript, production build and bundle verification,
  targeted host ESLint, host production build, PHP syntax/Pint, and diff checks passed. No tests or test databases run.
- Deployed backend/module/host source and production bundles; checksums match and `/up` returned 200. Read-only smoke
  checks returned seven List rows, seven December Trips with intact pagination/period metadata, 36 December POD
  records with the selected period, and 422 for a reversed Trip range. Temporary tokens were revoked.
- Next action: visually verify shared period changes across all three tabs, four-column card navigation, seven-row
  List layout, and Back to Dispatch Board restoration on desktop and phone; run final tests when the hold is lifted.

### 2027-01-01 — Compact KPI-free Dispatch Board and tab-row controls

- Removed the five clickable KPI counters from Dispatch Operations. Their existing API summary remains unchanged for
  compatibility, but the Board UI no longer renders or consumes it.
- Removed consignor/consignee details from Board cards only; List rows and the details modal retain party information.
  Reduced card padding, route typography, internal gaps, badge spacing, column padding, and inter-card spacing so more
  LRs remain visible without changing card actions or status semantics.
- Moved List View/Board View and Filter into the shared tab row to the right of the section names. Both controls render
  only for Dispatch Board; Trips and POD Center remain unchanged. The period picker and New Trip header stay in place.
- Verification under the testing hold: module ESLint, TypeScript, production build, bundle verification, source checks,
  and diff checks passed. No tests or test databases were run.
- Deployed module source and production bundle; checksums match and `/up` returned 200. No backend or host bundle
  changes were required.
- Next action: visually verify card density, tab-row wrapping on smaller screens, and Board-only controls; run final
  tests when the hold is lifted.

### 2027-01-01 — Content-height LR cards

- Corrected the remaining excess vertical whitespace by overriding `BaseCard.containerClass`, whose default responsive
  padding had remained active beneath the earlier outer-card spacing change. Cards now use 8px vertical and 12px
  horizontal inner padding.
- Reduced gaps between cards to 4px and tightened Board column/header spacing. No fixed, minimum, or stretched card
  height was added: optional stops, wrapped badges, transporter/tracking states, and follow-ups expand each card only
  as much as its own content requires.
- Verification under the testing hold: module ESLint, TypeScript, production build, bundle verification, content-height
  source checks, and diff checks passed. No tests or test databases were run.
- Deployed both Board components and the production module bundle; checksums match and `/up` returned 200.
- Next action: visually confirm the tighter card heights and natural expansion with longer content; run final tests when
  the hold is lifted.


### 2027-01-01 — AI Assistant Trip integration

- Added a host-backed, read-only Transport data contract and adapter. New AI tools cover Trip search/detail,
  complete LR journey history, the Trip-aware Dispatch Board, permission-filtered Trip finance, and safe live/history
  tracking. Operational responses contain no financial amounts; finance sections independently enforce revenue,
  supplier-cost, and profitability abilities.
- Removed every AI call to legacy `LrDispatchService` synchronization. LR reads now use active journey legs for current
  assignment, retain historical financial Lorry Receipt links separately, and never rewrite dispatch entries/events.
  Board State counts are independently filtered and attention queries use current POD/billing/document/exception facts.
- Trip finance reuses `TripFinanceQuery` and presents actual bank/cash receipts, supplier Net Amount Payable, and
  nullable P&L. Live Trip 119 returned `₹0` received with P&L unavailable; Trip 52 returned `₹41,283` cash,
  `₹41,000` supplier cost, and `₹283` P&L while excluding `₹441` TDS. Cross-company Trip lookup returned not found.
- Live tool checks returned 118 Trips, full Trip 119 stops/manifest, LR 212's current Trip and delivered state, four
  independent Board State totals, and 76 current attention records. Dispatch entry/event counts were unchanged.
- Real chat API calls initially exposed a missing container proxy CA and then the organization gateway's OpenRouter
  403 block. The existing Samsung CA was trusted securely, without disabling verification. Provider HTML responses
  are now sanitized for OpenRouter and Gemini. Model-generated Trip answers could not be evaluated until outbound
  OpenRouter access is allowed or another accessible provider is configured.
- Added unexecuted regression sources for Trip tool filtering, any-of finance permissions, zero-receipt P&L, HTML
  provider errors, and attention reads without dispatch writes. Verification under the testing hold: PHP syntax,
  Pint, diff checks, and live read-only tool/API smoke calls only. No tests or test databases were run.
- Rebuilt and recreated the final production image. Deployed source checksums match, `/up` returns 200, final Trip
  search/Board/finance smoke calls pass, and the temporary chat API token was revoked.
- Next action: permit an AI provider through the organization gateway and rerun the real query/response matrix;
  run automated regression suites only after the testing hold is lifted.


### 2027-01-01 — Cash-only P&L, four Board States, and inclusive legacy cutoff

- Trip Payment Received now sums actual bank/cash allocations only. TDS and other deductions remain visible in
  per-payment settlement details but no longer inflate P&L. Contribution is null until the first cash receipt;
  the Finance card and PDF show `—`, then calculate actual receipts minus supplier Net Amount Payable.
- Added derived `board_status` with `BOOKED`, `IN_TRANSIT`, `DELIVERED`, and `SETTLED`. Cards, the details
  header, grouping, and State filters use it while raw operational `status` remains intact. Fully paid LRs
  appear only in Settled. Legacy missing-Lorry-Receipt display is now `NO_LORRY_RECEIPT` / No Lorry Receipt.
- Added the inclusive 2026-12-26 cutoff. Its company-gated repair exempts every old LR from missing POD,
  creates file-less migration POD approvals and Delivered projections for paid old LRs, and suppresses old-LR
  tracking. Only all-legacy Trips stop active assignments; mixed Trips and post-cutoff rules are preserved.
  Nullable `lr_pod_reviews.media_id` supports migration reviews without fabricating POD files.
- Verification under the testing hold: Pint, PHP syntax, module ESLint, TypeScript, production build, bundle
  verification, 34 status mappings, and diff checks passed. Regression source covers zero/partial/deduction-only
  receipts, four-state filtering, inclusive cutoff behavior, and normal post-cutoff rules. No tests were run.
- Backed up MySQL to `/tmp/ssgls-pre-legacy-cutoff-2027-01-01.sql`. The new migration ran successfully.
  Company 1 repaired 87 Delivered projections, 93 POD exemptions, 86 migration POD approvals, and one tracking
  assignment. Company 2 repaired 260 POD exemptions. The repeated all-company run changed zero records.
- Read-only checks found zero old POD requirements, all 87 paid old LRs latest-POD Approved and Delivered,
  zero active paid-old legs, zero all-legacy tracked Trips, and zero duplicate active legs. Paid LR 101 returned
  raw Delivered, Board Settled, POD Approved, and null tracking; old unpaid LR 103 returned null POD/tracking.
  Trip 25 excluded 44,100 TDS from Payment Received and matched its P&L formula. Trip 118 returned null P&L at
  zero receipts and its report returned 200 PDF. Deployed checksums match and `/up` returned 200.
- Next action: visually verify the four Board States and nullable Finance card/report; run final automated and
  transactional acceptance only after the testing hold is lifted.

### 2027-01-01 — Activity workspace removal

- Removed the shared Activity cards from Invoice Receipt and Payment details, their component and English copy,
  the Invoice/Payment audit-event read APIs, and the unused Trip Activity timeline endpoint/resource. Internal
  audit recording and the separate LR dispatch journey history remain intact for operational traceability.
- Verification under the testing hold: Pint, targeted host ESLint, host production build, JSON parsing, stale-reference
  scans, and diff checks passed. No tests or test databases were run.
- Rebuilt and recreated the production app, synchronized the persistent module sources, and confirmed all retired
  Activity route patterns have zero registered routes. Deleted backend/frontend files are absent, deployed assets
  contain no Activity copy or audit-event references, and `/up` returns 200.
### 2027-01-01 — InvoiceShelf 3.0.0-alpha.19 synchronization

- Fetched `invoiceShelf/3.x` at `cc1701f1` and reviewed all 19 commits from alpha.18. The repositories have no shared
  ancestor, so integration used an explicit alpha.18 three-way patch instead of an unrelated-history merge. Safety
  branch `backup/dispatch-pre-invoiceshelf-alpha19-20270101` retains the pre-sync tree.
- Added upstream company-scoping and mass-assignment protections, customer/session isolation, installation and update
  hardening, dependency updates, and security regression sources. Recurrence, PDF filename, payment-receipt, and most
  translation changes were already present locally.
- Resolved 14 overlaps without replacing custom services. Trip/LR finance, deductions, module gates, PDF behavior,
  receipt numbering, and portal document restrictions remain. `InvoiceAttributes` retains the upstream allowlist plus
  all 85 validated transport fields; internal legacy bookkeeping columns remain outside the write surface.
- No file under `Modules/` changed, the AI host adapter is unchanged, and the Activity removal remains intact.
- A document-specific write-path review caught two upstream allowlist regressions before commit. `EstimateAttributes`
  now explicitly retains all four Quotation term fields, and `RequestRows` retains all 12 LR consignment fields,
  `source_lr_invoice_id`, and all eight Quotation station/capacity fields. Internal credit-note source rows remain
  service-controlled. Regression sources cover Quotation create/update and Invoice Receipt source-LR persistence.
- Verification under the testing hold: dependency installation, Composer manifest validation, Laravel bootstrap,
  changed-file PHP syntax, Pint, targeted ESLint, host production build, translation/JSON parsing, conflict scans, and
  diff checks passed. No tests or test databases were run. The running production container was not replaced.
- Next action: review/commit the staged synchronization and run the upstream security plus host/transport regression
  suites when the testing hold is lifted.
