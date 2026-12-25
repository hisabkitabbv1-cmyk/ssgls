<?php

namespace App\Domains\Sales\Concerns;

/**
 * Uniform presentation for identifiers and free text on transport documents.
 * Values are normalized when read, so existing records need no data rewrite.
 */
trait HasUppercaseTransportText
{
    public function getTrTruckNoAttribute($value): ?string
    {
        return $this->uppercaseTransportText($value);
    }

    public function getTrConsignorAttribute($value): ?string
    {
        return $this->uppercaseTransportText($value);
    }

    public function getTrConsigneeAttribute($value): ?string
    {
        return $this->uppercaseTransportText($value);
    }

    public function getTrFromNameAttribute($value): ?string
    {
        return $this->uppercaseTransportText($value);
    }

    public function getTrToNameAttribute($value): ?string
    {
        return $this->uppercaseTransportText($value);
    }

    public function getTrDeliveryAtAttribute($value): ?string
    {
        return $this->uppercaseTransportText($value);
    }

    public function getTrDescriptionGoodsAttribute($value): ?string
    {
        return $this->uppercaseTransportText($value);
    }

    public function getTrPartyInvoiceNoAttribute($value): ?string
    {
        return $this->uppercaseTransportText($value);
    }

    public function getTrPartyInvNoAttribute($value): ?string
    {
        return $this->uppercaseTransportText($value);
    }

    public function getTrConsignorGstAttribute($value): ?string
    {
        return $this->uppercaseTransportText($value);
    }

    public function getTrConsigneeGstAttribute($value): ?string
    {
        return $this->uppercaseTransportText($value);
    }

    public function getTrEwayBillNoAttribute($value): ?string
    {
        return $this->uppercaseTransportText($value);
    }

    private function uppercaseTransportText($value): ?string
    {
        return $value === null ? null : mb_strtoupper((string) $value, 'UTF-8');
    }
}
