import { defineMessages } from '@/support/messages'

/**
 * HisabKitab feature — the module's frontend strings, merged into the host's
 * i18n at boot. The bundle carries them, so the host locale files do not.
 */
export const messages = defineMessages({
  lr_dispatch: {
    search: 'Search by LR number, party, lorry number or invoice',
    search_placeholder: 'LR number, party, lorry number or invoice',
    title: 'Dispatch Board',
    subtitle: 'Each LR moves on its own, from booking to settlement',
    back_to_lr_list: 'Back to LR receipts',
    stage_BOOKED: 'Booked',
    stage_IN_TRANSIT: 'In transit',
    stage_DELIVERED: 'Delivered',
    stage_SETTLED: 'Settled',
    empty_stage: 'Nothing here yet',
    days_in_stage: '{days} days',
    no_lorry: 'No lorry yet',
    billed_on: 'Billed on {receipt}',
    pod_uploaded: 'POD uploaded',
    pod_missing: 'POD missing',
    flag_no_lorry: 'No lorry yet',
    flag_pod_missing: 'POD missing',
    flag_not_invoiced: 'Not invoiced',
    flag_invoice_overdue: 'Invoice overdue',
    flag_owner_due: 'Pay owner',
    attention_only: 'Needs attention only',
    attention_count: '{count} need attention',
    filter_clear: 'Clear filters',
    showing: 'Showing {shown} of {total}',
    load_failed: 'Could not load the dispatch board',
  },
})
