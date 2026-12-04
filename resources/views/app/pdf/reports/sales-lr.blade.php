@extends('app.pdf.reports.partials.layout')

@section('report-title', __('pdf_lr_sales_label'))
@section('footer-label', __('pdf_total_sales_label'))

{{-- Block form rather than the inline @section($name, $value) one: the inline
     form escapes what it is given, and format_money_pdf() returns markup. --}}
@section('footer-value'){!! format_money_pdf($totalAmount, $currency) !!}@endsection

@section('report-body')
    <div class="report-section">
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 14%">@lang('pdf_lr_no')</th>
                    <th class="report-col-date">@lang('pdf_report_date_label')</th>
                    <th style="width: 16%">@lang('pdf_invoice_number')</th>
                    <th>@lang('pdf_report_customer_label')</th>
                    <th class="report-amount report-col-amount">@lang('pdf_amount_label')</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($lrRows as $row)
                    <tr>
                        <td>{{ $row->lr_number }}</td>
                        <td>{{ $row->dates }}</td>
                        <td>{{ $row->invoice_numbers }}</td>
                        <td>{{ $row->customer_names }}</td>
                        <td class="report-amount">{!! format_money_pdf($row->total_amount, $currency) !!}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="report-muted" colspan="5">@lang('pdf_report_no_records')</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
