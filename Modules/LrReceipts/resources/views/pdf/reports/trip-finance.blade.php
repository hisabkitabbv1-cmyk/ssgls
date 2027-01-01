@extends('app.pdf.reports.partials.layout')

@section('report-title', 'Trip Finance Report - '.$trip->trip_number)
@section('footer-label', $finance['permissions']['profit_loss'] ? 'Profit & Loss' : ($finance['permissions']['revenue'] ? 'Total Trip Revenue' : 'Supplier Balance'))
@section('footer-value')
    @if ($finance['permissions']['profit_loss'] && $finance['profit_loss']['contribution'] !== null)
        {!! format_money_pdf($finance['profit_loss']['contribution'], $currency) !!}
    @elseif ($finance['permissions']['profit_loss'])
        &mdash;
    @elseif ($finance['permissions']['revenue'])
        {!! format_money_pdf(collect($finance['invoice_receipts'])->sum('total_amount'), $currency) !!}
    @else
        {!! format_money_pdf($finance['supplier']['balance_due'] ?? 0, $currency) !!}
    @endif
@endsection

@section('report-body')
    @if ($finance['permissions']['supplier'])
        <div class="report-section">
            <p><strong>Supplier Payment</strong></p>
            @if ($finance['supplier'])
                <table class="report-table">
                    <thead><tr><th>Lorry Receipt</th><th>Vehicle</th><th class="report-amount">Lorry Hire</th><th class="report-amount">Advance Paid</th><th class="report-amount">Net Payable</th><th class="report-amount">Balance Due</th></tr></thead>
                    <tbody><tr><td>{{ $finance['supplier']['lorry_receipt_number'] }}</td><td>{{ $finance['supplier']['vehicle_number'] ?: '-' }}</td><td class="report-amount">{!! format_money_pdf($finance['supplier']['lorry_hire'], $currency) !!}</td><td class="report-amount">{!! format_money_pdf($finance['supplier']['advance_paid'], $currency) !!}</td><td class="report-amount">{!! format_money_pdf($finance['supplier']['total'], $currency) !!}</td><td class="report-amount">{!! format_money_pdf($finance['supplier']['balance_due'], $currency) !!}</td></tr></tbody>
                </table>
                <p class="report-muted">Net Amount Payable is the supplier charge. Advance Paid is a payment against it, not an additional charge.</p>
            @else
                <p class="report-muted">No Lorry Receipt is linked to this Trip.</p>
            @endif
        </div>
    @endif

    @if ($finance['permissions']['revenue'])
        <div class="report-section">
            <p><strong>Invoice Receipts</strong></p>
            <table class="report-table">
                <thead><tr><th>Invoice Receipt</th><th>Customer</th><th class="report-amount">Total (This Trip)</th></tr></thead>
                <tbody>
                    @forelse ($finance['invoice_receipts'] as $receipt)
                        <tr><td>{{ $receipt['invoice_number'] }}</td><td>{{ $receipt['customer'] ?: '-' }}</td><td class="report-amount">{!! format_money_pdf($receipt['total_amount'], $currency) !!}</td></tr>
                    @empty
                        <tr><td class="report-muted" colspan="3">No Invoice Receipts have been created for this Trip's LRs.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="report-section">
            <p><strong>Customer Payments</strong></p>
            <table class="report-table">
                <thead><tr><th>Payment</th><th>Invoice</th><th>Date</th><th class="report-amount">Cash / Allocated</th><th class="report-amount">TDS</th><th class="report-amount">Other</th><th class="report-amount">Settled</th></tr></thead>
                <tbody>
                    @forelse ($finance['customer_payments'] as $payment)
                        <tr><td>{{ $payment['payment_number'] }}</td><td>{{ $payment['invoice_number'] }}</td><td>{{ $payment['payment_date'] }}</td><td class="report-amount">{!! format_money_pdf($payment['amount'], $currency) !!}</td><td class="report-amount">{!! format_money_pdf($payment['tds_amount'], $currency) !!}</td><td class="report-amount">{!! format_money_pdf($payment['other_deduction_amount'], $currency) !!}</td><td class="report-amount">{!! format_money_pdf($payment['total_settled'], $currency) !!}</td></tr>
                    @empty
                        <tr><td class="report-muted" colspan="7">No customer payments have been allocated to this Trip's Invoice Receipts.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif

    @if ($finance['permissions']['profit_loss'] && $finance['profit_loss'])
        <div class="report-section">
            <p><strong>Profit &amp; Loss</strong></p>
            <table class="report-table">
                <tbody>
                    <tr><td>Payment Received from Customer (Bank / Cash)</td><td class="report-amount">{!! format_money_pdf($finance['profit_loss']['payment_received'], $currency) !!}</td></tr>
                    <tr><td>Supplier Payment</td><td class="report-amount">- {!! format_money_pdf($finance['profit_loss']['lorry_charges'], $currency) !!}</td></tr>
                    <tr><td><strong>Profit &amp; Loss</strong></td><td class="report-amount"><strong>@if ($finance['profit_loss']['contribution'] === null) &mdash; @else {!! format_money_pdf($finance['profit_loss']['contribution'], $currency) !!} @endif</strong></td></tr>
                </tbody>
            </table>
            <p class="report-muted">Profit &amp; Loss starts after actual bank/cash customer receipts are recorded. It excludes TDS and other deductions and subtracts supplier Net Amount Payable. Additional Trip expenses are not included.</p>
        </div>
    @endif
@endsection
