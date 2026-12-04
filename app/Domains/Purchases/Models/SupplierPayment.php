<?php

namespace App\Domains\Purchases\Models;

use App\Domains\Accounts\Models\CompanySetting;
use App\Domains\Money\Models\Currency;
use App\Domains\Purchases\Application\SupplierPaymentReceiptService;
use App\Domains\Receivables\Models\PaymentMethod;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierPayment extends Model
{
    /** The company setting that holds this document's number format. */
    public const NUMBER_FORMAT_SETTING = 'supplier_payment_number_format';

    /** The number format used while the company has not set one. */
    public const DEFAULT_NUMBER_FORMAT = '{{SERIES:SP}}{{DELIMITER:-}}{{SEQUENCE:6}}';

    protected $table = 'supplier_payments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'base_amount' => 'integer',
            'exchange_rate' => 'float',
        ];
    }

    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where($this->qualifyColumn('company_id'), $companyId);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'currency_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SupplierPaymentAllocation::class, 'supplier_payment_id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(SupplierRefund::class, 'supplier_payment_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id');
    }

    // HisabKitab feature — the receipt side of a supplier payment, mirroring
    // what a sales payment carries for its customer.
    public function getFormattedPaymentDateAttribute(): string
    {
        return Carbon::parse($this->payment_date)
            ->translatedFormat(CompanySetting::getSetting('carbon_date_format', $this->company_id));
    }

    /**
     * Shareable link to the rendered receipt. Possession of the hash is the
     * ticket, exactly as with a sales payment's PDF.
     */
    public function getPaymentPdfUrlAttribute(): string
    {
        return url('/supplier-payments/pdf/'.$this->unique_hash);
    }

    /**
     * View data for the PDF renderer.
     */
    public function getPDFData(): mixed
    {
        return app(SupplierPaymentReceiptService::class)->getPdfData($this);
    }

    /**
     * The supplier's address block for print.
     */
    public function getSupplierAddress(): string|false
    {
        if (! $this->supplier) {
            return false;
        }

        // The addresses column is a JSON list of address rows on the supplier.
        $addresses = $this->supplier->addresses;
        $addressLines = [];
        foreach (is_array($addresses) ? $addresses : preg_split('/\r\n|\r|\n/', (string) $addresses) as $line) {
            $addressLines = [...$addressLines, ...(is_array($line) ? array_values(array_filter($line, 'is_string')) : [$line])];
        }

        $lines = array_filter([
            $this->supplier->contact_name,
            $this->supplier->phone,
            $this->supplier->email,
            ...$addressLines,
        ]);

        return '<h3>'.e($this->supplier->name).'</h3><br>'.implode('<br>', array_map('e', $lines));
    }

    public function getAvailableAmountAttribute(): int
    {
        if ($this->status !== 'OPEN') {
            return 0;
        }

        return (int) $this->amount
            - (int) $this->allocations->sum('amount')
            - (int) $this->refunds->where('status', 'OPEN')->sum('amount');
    }

    /**
     * Bind route parameters only to the current company's records.
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)
            ->where($this->qualifyColumn('company_id'), (int) request()->header('company'));
    }
}
