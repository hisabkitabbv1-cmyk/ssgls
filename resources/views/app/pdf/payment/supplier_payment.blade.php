{{-- Hisabkitabb feature v1 changes — the supplier payment receipt: the
     sales payment receipt's layout with the supplier standing in for the
     customer and bills standing in for invoices. --}}
<!DOCTYPE html>
<html>

<head>
    <title>@lang('pdf_payment_label') - {{ $payment->number }}</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />

@include("app.pdf.partials.fonts")

    <style type="text/css">
        /* -- Base -- */
        body {
            margin: 0px;
        }

        table {
            border-collapse: collapse;
        }

        hr {
            color: rgba(0, 0, 0, 0.2);
            border: 0.5px solid #EAF1FB;
            margin: 50px 0px;
        }

        .header-container {
            width: 100%;
            padding: 50px 30px 0px;
            margin-bottom: 50px;
        }

        .header-logo {
            text-transform: capitalize;
            color: #7675ff;
            padding-top: 0px;
        }

        .company-address-container {
            width: 50%;
            text-transform: capitalize;
            padding-left: 80px;
            margin-bottom: 2px;
        }

        .header-section-right {
            text-align: right;
        }

        .header {
            font-size: 20px;
            color: rgba(0, 0, 0, 0.7);
        }

        .company-details h1 {
            margin: 0;
            font-weight: bold;
            font-size: 15px;
            line-height: 22px;
            letter-spacing: 0.05em;
            text-align: left;
            max-width: 220px;
        }

        .company-address {
            margin-top: 0px;
            font-size: 12px;
            line-height: 15px;
            padding-right: 60px;
            color: #595959;
            word-wrap: break-word;
        }

        .content-wrapper {
            display: block;
            height: 200px;
        }

        .main-content {
            display: inline-block;
            padding-top: 20px
        }

        .supplier-address-container {
            display: block;
            float: left;
            width: 40%;
            padding: 0 0 0 30px;
        }

        .billing-address-label {
            padding-top: 5px;
            font-size: 12px;
            line-height: 18px;
            margin-bottom: 0px;
            color: #55547A;
        }

        .billing-address-name {
            padding: 0px;
            font-size: 15px;
            line-height: 22px;
            margin: 0px;
        }

        .billing-address {
            font-size: 10px;
            line-height: 15px;
            color: #595959;
            margin: 0px;
            width: 180px;
            word-wrap: break-word;
        }

        .payment-details-container {
            display: inline;
            position: absolute;
            width: 40%;
            height: 120px;
            left: 440px;
            padding: 5px 10px 0 0;
        }

        .attribute-label {
            font-size: 12px;
            line-height: 18px;
            text-align: left;
            color: #55547A
        }

        .attribute-value {
            font-size: 12px;
            line-height: 18px;
            text-align: right;
        }

        .content-heading {
            width: 100%;
            text-align: center;
            font-size: 24px;
            font-weight: bold;
            color: #55547A;
        }

        .total-display-box {
            box-sizing: border-box;
            float: right;
            padding: 12px 15px 15px 15px;
        }

        .total-display-label {
            display: inline;
            font-weight: bold;
            font-size: 14px;
            line-height: 21px;
            color: #595959;
        }

        .total-display-box .amount {
            float: right;
            font-weight: bold;
            font-size: 14px;
            line-height: 21px;
            text-align: right;
            color: #5851D8;
            margin-left: 150px;
        }

        /* -- Payment Records (the whole story of one LR) -- */

        .payment-records {
            clear: both;
            padding: 0px 30px;
            margin-top: 20px;
        }

        .records-heading {
            font-size: 14px;
            font-weight: bold;
            color: #55547A;
            margin: 20px 0px 10px;
        }

        .records-table {
            width: 100%;
        }

        .records-th {
            font-size: 12px;
            font-weight: bold;
            color: #55547A;
            text-align: right;
            border-bottom: 1px solid #E8E8E8;
            padding: 6px 8px;
        }

        .records-th-left {
            text-align: left;
        }

        .records-td {
            font-size: 12px;
            color: #595959;
            text-align: right;
            padding: 6px 8px;
        }

        .records-td-left {
            text-align: left;
            color: #55547A;
        }

        .records-total-td {
            font-size: 13px;
            font-weight: bold;
            color: #55547A;
            text-align: right;
            border-top: 1px solid #E8E8E8;
            padding: 8px;
        }

        .records-amount-td {
            font-size: 12px;
            color: #595959;
            text-align: right;
            padding: 6px 8px;
        }

        .company-address h3,
        .supplier-address-container h3,
        .billing-address h3 {
            margin-top: 0;
            margin-bottom: 6px;
        }
    </style>

</head>

<body>
    <div class="header-container">
        <table width="100%">
            <tr>
                @if ($logo)
                    <td width="50%" class="header-section-left">
                        <img style="height:50px" class="header-logo" src="{{ \App\Platform\Pdf\Rendering\ImageUtils::toBase64Src($logo) }}" alt="Company Logo">
                    @else
                        <td class="header-section-left" style="padding-top:0px;">
                            <h1 class="header-logo"> {{ $company->name }} </h1>
                @endif
                </td>
                <td width="50%" class="header-section-right company-details company-address">
                    {!! $company_address !!}
                </td>
            </tr>
        </table>
    </div>

    <hr style="border: 0.620315px solid #E8E8E8;">

    <p class="content-heading">
        <span>@lang('pdf_payment_receipt_label')</span>
    </p>

    <div class="content-wrapper">
        <div class="main-content">
            <div class="supplier-address-container">
                <div class="billing-address-container billing-address">
                    @if ($supplier_address)
                        @lang('pdf_paid_to')
                        {!! $supplier_address !!}
                    @endif
                </div>
                <div style="clear: both;"></div>
            </div>

            <div class="payment-details-container">
                <table width="100%">
                    <tr>
                        <td class="attribute-label">@lang('pdf_payment_date')</td>
                        <td class="attribute-value"> &nbsp;{{ $payment->formattedPaymentDate }}</td>
                    </tr>
                    <tr>
                        <td class="attribute-label">@lang('pdf_payment_number')</td>
                        <td class="attribute-value"> &nbsp;{{ $payment->number }}</td>
                    </tr>
                    <tr>
                        <td class="attribute-label">@lang('pdf_payment_mode')</td>
                        <td class="attribute-value">
                            &nbsp;{{ $payment->paymentMethod ? $payment->paymentMethod->name : '-' }}</td>
                    </tr>
                    {{-- Hisabkitabb feature v1 changes — the LR this receipt belongs to. --}}
                    @if ($challan)
                        <tr>
                            <td class="attribute-label">@lang('pdf_lr_no')</td>
                            <td class="attribute-value"> &nbsp;{{ $challan->tr_received_no_bilties }}</td>
                        </tr>
                        <tr>
                            <td class="attribute-label">@lang('pdf_challan_no')</td>
                            <td class="attribute-value"> &nbsp;{{ $challan->invoice_number }}</td>
                        </tr>
                    @endif
                    @foreach ($payment->allocations as $allocation)
                        @if ($allocation->bill && $allocation->bill->number)
                            <tr>
                                <td class="attribute-label">@lang('pdf_bills_label')</td>
                                <td class="attribute-value"> &nbsp;{{ $allocation->bill->number }}</td>
                            </tr>
                            <tr>
                                <td class="attribute-label">@lang('pdf_applied_amount')</td>
                                <td class="attribute-value"> &nbsp;{!! format_money_pdf($allocation->amount, $allocation->bill->currency) !!}</td>
                            </tr>
                        @endif
                    @endforeach
                    @php($unallocatedAmount = (int) $payment->amount - (int) $payment->allocations->sum('amount'))
                    @if ($unallocatedAmount > 0)
                        <tr>
                            <td class="attribute-label">@lang('pdf_available_balance')</td>
                            <td class="attribute-value"> &nbsp;{!! format_money_pdf($unallocatedAmount, $payment->currency) !!}</td>
                        </tr>
                    @endif
                </table>
            </div>
        </div>
        <div style="clear: both;"></div>
    </div>
    {{-- Hisabkitabb feature v1 changes — every payment made against this LR:
         the advance and the final settlement, with the combined total. --}}
    @if ($challanPayments)
        <div class="payment-records">
            <p class="records-heading">@lang('pdf_payment_records')</p>
            <table width="100%" class="records-table">
                <tr>
                    <th class="records-th records-th-left">@lang('pdf_payment_number')</th>
                    <th class="records-th">@lang('pdf_payment_date')</th>
                    <th class="records-th">@lang('pdf_payment_mode')</th>
                    <th class="records-th records-th-right">@lang('pdf_amount_label')</th>
                </tr>
                @foreach ($challanPayments as $row)
                    <tr class="records-tr">
                        <td class="records-td records-td-left">
                            {{ $row['role'] === 'advance' ? __('pdf_advance_payment') : __('pdf_final_settlement') }}
                            — {{ $row['payment']->number }}
                        </td>
                        <td class="records-td">{{ $row['payment']->formattedPaymentDate }}</td>
                        <td class="records-td">{{ $row['method'] ?? ($row['payment']->paymentMethod ? $row['payment']->paymentMethod->name : '-') }}</td>
                        <td class="records-td records-td-right">{!! format_money_pdf($row['payment']->amount, $row['payment']->currency) !!}</td>
                    </tr>
                @endforeach
                <tr class="records-total-tr">
                    <td colspan="3" class="records-total-td">@lang('pdf_total_paid')</td>
                    <td class="records-total-td records-td-right">{!! format_money_pdf($challanTotal, $payment->currency) !!}</td>
                </tr>
                {{-- Hisabkitabb feature v1 changes — the reconciliation: what
                     the challan came to against what was paid, and what that
                     leaves: a due amount, or an advance received back. --}}
                @if ($challanTotalAmount !== null)
                    <tr class="records-amount-tr">
                        <td colspan="3" class="records-amount-td">@lang('pdf_total_lorry_hire')</td>
                        <td class="records-amount-td records-td-right">{!! format_money_pdf($challanTotalAmount, $payment->currency) !!}</td>
                    </tr>
                    @php($challanBalance = $challanTotalAmount - $challanTotal)
                    <tr class="records-total-tr">
                        <td colspan="3" class="records-total-td">@lang($challanBalance < 0 ? 'pdf_advance_received' : 'pdf_due_amount')</td>
                        <td class="records-total-td records-td-right">{!! format_money_pdf(abs($challanBalance), $payment->currency) !!}</td>
                    </tr>
                @endif
            </table>
        </div>
    @endif

    {{-- Hisabkitabb feature v1 changes — a challan receipt closes with the
         whole payment, not the slice this one payment carried. --}}
    <div class="total-display-box">
        <p class="total-display-label">@lang($challanPayments ? 'pdf_total_paid' : 'pdf_payment_amount_paid_label')</p>
        <span class="amount">{!! format_money_pdf($challanPayments ? $challanTotal : $payment->amount, $payment->currency) !!}</span>
    </div>
    <div class="notes">
        @if ($receiptNote)
            <div class="notes-label">
                @lang('pdf_notes')
            </div>
            {!! $receiptNote !!}
        @elseif ($notes)
            <div class="notes-label">
                @lang('pdf_notes')
            </div>
            {!! $notes !!}
        @endif
    </div>
</body>

</html>
