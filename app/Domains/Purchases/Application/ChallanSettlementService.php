<?php

namespace App\Domains\Purchases\Application;

// Hisabkitab feature
use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Purchases\Models\Bill;
use App\Domains\Purchases\Models\ExpenseCategory;
use App\Domains\Purchases\Models\Supplier;
use App\Domains\Purchases\Models\SupplierPayment;
use App\Domains\Sales\Models\Invoice;
use App\Support\MoneyConversion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Keeps a lorry receipt (challan) and its Purchases side in step.
 *
 * A challan owes its lorry party money: the hire and charges it records, less
 * the deductions, of which part may already have been paid as an advance and
 * the rest settled at the end. This service mirrors that debt as one bill on
 * the party's supplier record and records the advance and the final payment as
 * supplier payments allocated to the bill, so the bill settles to zero exactly
 * when the challan's Net Amount Payable has been paid — a damage or detention
 * charge enlarges the bill on the next sync, and the final payment always
 * settles it fully without leaving an unallocated advance behind.
 *
 * Bill total = advance + Net Amount Payable, where the net payable follows the
 * arithmetic the PDF prints: Balance Payable (hire + other charges − advance)
 * + detention + extra hire + final other charges, less the two "Less" rows,
 * floored at zero. The net payable is recomputed here, never trusted from the
 * client.
 */
class ChallanSettlementService
{
    /** The expense category challan bills are booked under. */
    private const EXPENSE_CATEGORY = 'Lorry Hire';

    public function __construct(
        private readonly PurchaseDocumentService $documents,
        private readonly SupplierSettlementService $settlements,
    ) {}

    /**
     * Post or refresh the bill and its payments after a challan is saved.
     * Never throws into the challan's own save path: the caller wraps this in
     * a warning log so a ledger problem cannot stop a receipt.
     */
    public function sync(Invoice $challan, ?int $actorId = null): void
    {
        if ($challan->type !== Invoice::TYPE_LORRY_RECEIPT) {
            return;
        }

        $companyId = (int) $challan->company_id;

        DB::transaction(function () use ($challan, $companyId, $actorId): void {
            $net = $this->recomputeNetPayable($challan);

            // Nothing is owed on this challan — nothing to settle.
            if ($net <= 0) {
                return;
            }

            // The bill is found first so a challan without a party profile
            // keeps paying the supplier it already has instead of minting a
            // fresh one on every sync.
            $bill = $challan->tr_bill_id
                ? Bill::query()->forCompany($companyId)->find($challan->tr_bill_id)
                : null;

            $supplier = $this->resolveSupplier($challan, $bill);
            $bill = $this->ensureBill($challan, $companyId, $actorId, $supplier, $net);

            if ($bill->status === 'VOID') {
                return;
            }

            // Payments follow the supplier the bill actually carries, so the
            // ledger never mixes two parties on one bill.
            $billSupplier = Supplier::query()->forCompany($companyId)->find($bill->supplier_id);

            $this->syncPayments($challan, $bill, $billSupplier, $actorId);
        });
    }

    /**
     * Detach the challan's ledger before it is deleted: its payments' money
     * stays with the supplier (it really was paid), but the bill is released
     * and voided so no open debt outlives its receipt.
     */
    public function detach(Invoice $challan): void
    {
        if ($challan->type !== Invoice::TYPE_LORRY_RECEIPT || ! $challan->tr_bill_id) {
            return;
        }

        $companyId = (int) $challan->company_id;
        $bill = Bill::query()->forCompany($companyId)->find($challan->tr_bill_id);

        if (! $bill || $bill->status === 'VOID') {
            return;
        }

        DB::transaction(function () use ($bill, $challan, $companyId): void {
            foreach (['tr_advance_supplier_payment_id', 'tr_final_supplier_payment_id'] as $column) {
                if ($challan->{$column}) {
                    SupplierPayment::query()
                        ->forCompany($companyId)
                        ->find($challan->{$column})
                        ?->allocations()
                        ->delete();
                }
            }

            $this->settlements->recalculate($bill);

            try {
                $this->documents->act($bill, 'void', 'Lorry receipt '.$challan->invoice_number.' was deleted.');
            } catch (Throwable $e) {
                // A supplier credit on the bill keeps it from voiding; the bill
                // stands as it is rather than failing the deletion.
                Log::warning('challan_bill_void_failed', ['bill_id' => $bill->id, 'error' => $e->getMessage()]);
            }
        });
    }

    /**
     * The supplier the challan's party pays through: the party profile's link
     * when it has one, a supplier created from the profile when it does not,
     * the legacy owner line on the challan when no profile exists, and — only
     * when nothing at all is known — a placeholder named after the receipt so
     * the bill can still exist and be corrected later.
     */
    public function resolveSupplier(Invoice $challan, ?Bill $bill = null): Supplier
    {
        $companyId = (int) $challan->company_id;

        $profile = DB::table('tr_lorry_party_profiles')
            ->where('company_id', $companyId)
            ->where('customer_id', $challan->customer_id)
            ->first();

        if ($profile?->supplier_id) {
            $supplier = Supplier::query()->forCompany($companyId)->find($profile->supplier_id);

            if ($supplier) {
                return $supplier;
            }
        }

        // No profile ties this challan to a supplier: stay with the one the
        // bill already carries rather than creating a second one.
        if (! $profile && $bill) {
            $supplier = Supplier::query()->forCompany($companyId)->find($bill->supplier_id);

            if ($supplier) {
                return $supplier;
            }
        }

        $name = trim((string) ($profile->name ?? ''));

        if ($name === '') {
            // Legacy challans keep the owner's name as plain text on the row.
            $name = trim((string) $challan->tr_owner_name);
        }

        if ($name === '') {
            $name = 'LR '.$challan->invoice_number;
        }

        $supplier = Supplier::create([
            'company_id' => $companyId,
            'name' => $name,
            'phone' => $profile->phone ?? null,
            'tax_id' => $profile->pan_number ?? null,
            'currency_id' => (int) CompanySetting::getSetting('currency', $companyId),
            'enabled' => true,
        ]);

        if ($profile) {
            DB::table('tr_lorry_party_profiles')
                ->where('id', $profile->id)
                ->update(['supplier_id' => $supplier->id]);
        }

        return $supplier;
    }

    /**
     * Recompute the Net Amount Payable from the challan's own figures — the
     * same arithmetic the PDF prints — and correct the stored value when it
     * has drifted.
     */
    private function recomputeNetPayable(Invoice $challan): int
    {
        // HisabKitab feature — the net payable is the sum of the hire
        // particulars and final payment charges, less the two "Less"
        // deductions; the advance is a payment, not a charge, so it does not
        // reduce the net. Mirrors the create form's arithmetic.
        $charges = (int) $challan->tr_lorry_hire_amount
            + (int) $challan->tr_other_charges_amount
            + (int) $challan->tr_detention_amount
            + (int) $challan->tr_extra_hire_amount
            + (int) $challan->tr_final_other_amount;

        $net = max(
            $charges
                - (int) $challan->tr_less_advance_other_branch_amount
                - (int) $challan->tr_less_deduction_claims_amount,
            0,
        );

        if ((int) $challan->tr_net_amount_payable !== $net) {
            $challan->forceFill(['tr_net_amount_payable' => $net])->saveQuietly();
        }

        return $net;
    }

    /**
     * The bill that carries the challan's debt: created the ordinary way on
     * first sync, and re-sized on later syncs. A bill that already carries
     * payments is financially locked for the ordinary update path, but the
     * numbers are this service's own, so it adjusts the totals directly and
     * re-derives what is still due from the allocations that remain.
     */
    private function ensureBill(Invoice $challan, int $companyId, ?int $actorId, Supplier $supplier, int $net): Bill
    {
        $rate = $this->rateFor($companyId, $challan);
        $documentDate = substr((string) $challan->invoice_date, 0, 10);
        $dueDate = $challan->due_date ? substr((string) $challan->due_date, 0, 10) : $documentDate;

        if ($dueDate < $documentDate) {
            $dueDate = $documentDate;
        }

        $bill = $challan->tr_bill_id
            ? Bill::query()->forCompany($companyId)->find($challan->tr_bill_id)
            : null;

        if (! $bill) {
            $bill = $this->documents->saveBill(null, $companyId, $actorId, [
                'supplier_id' => $supplier->id,
                'currency_id' => (int) $challan->currency_id,
                'exchange_rate' => $rate,
                'reference' => 'Lorry Receipt '.$challan->invoice_number,
                'document_date' => $documentDate,
                'due_date' => $dueDate,
                'status' => 'OPEN',
                'notes' => 'Generated from lorry receipt '.$challan->invoice_number,
                'items' => [
                    // HisabKitab feature — the net payable already carries the
                    // whole charge total, so the advance is only a payment
                    // against it, never part of the bill's total.
                    $this->billLine($challan, $companyId, $net),
                ],
            ]);

            $challan->forceFill(['tr_bill_id' => $bill->id])->saveQuietly();

            return $bill;
        }

        if ($bill->status === 'VOID') {
            return $bill;
        }

        $total = $net;
        $bill = Bill::query()->forCompany($companyId)->lockForUpdate()->findOrFail($bill->id);

        if ((int) $bill->total === $total) {
            return $bill;
        }

        // Allocations must never exceed the bill: if the challan shrank below
        // what has already been allocated, keep the bill at the allocated
        // figure and let the released money surface on the payments instead.
        $allocated = (int) $bill->paymentAllocations()->lockForUpdate()->get()->sum('amount')
            + (int) $bill->creditAllocations()->lockForUpdate()->get()->sum('amount');

        if ($total < $allocated) {
            Log::warning('challan_bill_total_below_allocations', [
                'invoice_id' => $challan->id,
                'bill_id' => $bill->id,
                'total' => $total,
                'allocated' => $allocated,
            ]);
            $total = $allocated;
        }

        $baseTotal = MoneyConversion::toBaseMinor($total, $rate);

        // The bill keeps the supplier it already carries: re-pointing a bill
        // whose payments are allocated elsewhere would tear the ledger.
        $bill->fill([
            'sub_total' => $total,
            'total' => $total,
            'base_total' => $baseTotal,
        ])->save();

        $bill->items()->delete();
        $bill->items()->create($this->billLine($challan, $companyId, $total, $baseTotal));

        $this->settlements->recalculate($bill);

        return $bill;
    }

    /**
     * The advance or the final payment against the bill, found or created by
     * the link the challan carries, re-sized and fully re-allocated whenever
     * the challan's figures change.
     */
    /**
     * Record the advance and the final payment against the bill — but only
     * the part of the challan's paid money the bill does not already carry.
     * The old module booked its payments as plain allocations, so a challan
     * whose bill is already partly covered must not have that money recorded
     * a second time.
     */
    private function syncPayments(Invoice $challan, Bill $bill, ?Supplier $supplier, ?int $actorId): void
    {
        $advance = (int) $challan->tr_advance_amount;
        $final = (int) $challan->tr_final_amount_paid;

        $ownIds = array_filter([
            (int) $challan->tr_advance_supplier_payment_id,
            (int) $challan->tr_final_supplier_payment_id,
        ]);

        $paidByOthers = (int) $bill->paymentAllocations()
            ->when($ownIds, fn ($query) => $query->whereNotIn('supplier_payment_id', $ownIds))
            ->lockForUpdate()
            ->sum('amount');

        // Of the money the challan says it paid, only what the bill is still
        // missing may become a payment; the advance takes its share first.
        $representable = max($advance + $final - $paidByOthers, 0);
        $advanceTarget = min($advance, $representable);
        $finalTarget = min($final, $representable - $advanceTarget);

        $this->syncPayment($challan, $bill, $supplier, $actorId, 'advance', $advanceTarget);
        $this->syncPayment($challan, $bill, $supplier, $actorId, 'final', $finalTarget);
    }

    private function syncPayment(Invoice $challan, Bill $bill, ?Supplier $supplier, ?int $actorId, string $kind, int $target): void
    {
        $companyId = (int) $challan->company_id;
        $idColumn = $kind === 'advance' ? 'tr_advance_supplier_payment_id' : 'tr_final_supplier_payment_id';

        $payment = $challan->{$idColumn}
            ? SupplierPayment::query()->forCompany($companyId)->find($challan->{$idColumn})
            : null;

        if ($target <= 0) {
            // Nothing of this payment is left to represent on the bill — the
            // old module already booked that money, or the challan no longer
            // records it — so the payment the sync once recorded comes off.
            if ($payment) {
                $payment->allocations()->delete();
                $this->settlements->recalculate($bill);

                if ($payment->status === 'OPEN' && ! $payment->refunds()->exists()) {
                    $payment->delete();
                    $challan->forceFill([$idColumn => null])->saveQuietly();
                } else {
                    // Refunded money keeps its record; it only loses its hold
                    // on the bill.
                    Log::info('challan_payment_released_not_deleted', [
                        'invoice_id' => $challan->id,
                        'payment_id' => $payment->id,
                    ]);
                }
            }

            return;
        }

        $paymentDate = substr(
            (string) ($kind === 'advance'
                ? ($challan->tr_advance_on ?? $challan->invoice_date)
                : ($challan->tr_final_balance_on ?? $challan->invoice_date)),
            0,
            10,
        );
        $reference = 'Lorry Receipt '.$challan->invoice_number;
        $notes = $kind === 'advance'
            ? 'Advance against lorry receipt '.$challan->invoice_number
            : 'Final settlement of lorry receipt '.$challan->invoice_number;
        $method = $kind === 'advance'
            ? $this->paymentMethodId($companyId, $challan->tr_advance_payment_method_id)
            : $this->paymentMethodId($companyId, $challan->tr_final_payment_method_id);

        if (! $payment) {
            $payment = $this->settlements->recordPayment($companyId, $actorId, [
                'supplier_id' => $supplier->id,
                'currency_id' => (int) $bill->currency_id,
                'exchange_rate' => (float) $bill->exchange_rate,
                'amount' => $target,
                'payment_date' => $paymentDate,
                'payment_method_id' => $method,
                'reference' => $reference,
                'notes' => $notes,
                'allocations' => [
                    ['bill_id' => $bill->id, 'amount' => min($target, (int) $bill->due_amount)],
                ],
            ]);

            $challan->forceFill([$idColumn => $payment->id])->saveQuietly();

            return;
        }

        if ($payment->status !== 'OPEN') {
            Log::warning('challan_payment_not_syncable', [
                'invoice_id' => $challan->id,
                'payment_id' => $payment->id,
                'status' => $payment->status,
            ]);

            return;
        }

        if ((int) $payment->amount !== $target) {
            $payment->fill([
                'amount' => $target,
                'base_amount' => MoneyConversion::toBaseMinor($target, (float) $payment->exchange_rate),
                'payment_date' => $paymentDate,
                'payment_method_id' => $method,
                'reference' => $reference,
                'notes' => $notes,
            ])->save();
        }

        // Allocate the whole payment to the bill, up to what the bill still
        // owes on top of this payment's own allocation.
        $payment->load('allocations');
        $own = (int) $payment->allocations->where('bill_id', $bill->id)->sum('amount');
        $allocation = min($target, (int) $bill->due_amount + $own);

        if ($allocation !== $own) {
            $this->settlements->replaceAllocations($payment, [
                ['bill_id' => $bill->id, 'amount' => $allocation],
            ]);
        }
    }

    /**
     * The bill's single line: "Lorry Charges — LR 2457, 2458", the LR numbers
     * taken from the challan's "Received No of Bilties" (a comma-separated
     * string, one challan may cover several LRs). Without bilties the
     * challan's own number stands in.
     *
     * @return array<string, mixed>
     */
    private function billLine(Invoice $challan, int $companyId, int $total, ?int $baseTotal = null): array
    {
        $baseTotal ??= $total;

        $lrNumbers = trim((string) ($challan->tr_received_no_bilties ?? ''));
        $description = $lrNumbers !== ''
            ? 'Lorry Charges — LR '.$lrNumbers
            : 'Lorry Charges — Receipt '.$challan->invoice_number;

        return [
            'company_id' => $companyId,
            'description' => $description,
            'expense_category_id' => $this->expenseCategoryId($companyId),
            'quantity' => 1,
            'price' => $total,
            'sub_total' => $total,
            'discount_val' => 0,
            'tax' => 0,
            'total' => $total,
            'base_total' => $baseTotal,
        ];
    }

    private function expenseCategoryId(int $companyId): int
    {
        return ExpenseCategory::query()
            ->firstOrCreate(['company_id' => $companyId, 'name' => self::EXPENSE_CATEGORY])
            ->id;
    }

    private function rateFor(int $companyId, Invoice $challan): float
    {
        return (int) CompanySetting::getSetting('currency', $companyId) === (int) $challan->currency_id
            ? 1.0
            : (float) ($challan->exchange_rate ?: 1);
    }

    /**
     * The advance's payment method, kept only when the company still has it.
     */
    private function paymentMethodId(int $companyId, mixed $methodId): ?int
    {
        $methodId = (int) $methodId;

        if ($methodId <= 0) {
            return null;
        }

        return DB::table('payment_methods')
            ->where('company_id', $companyId)
            ->where('id', $methodId)
            ->exists() ? $methodId : null;
    }
}
