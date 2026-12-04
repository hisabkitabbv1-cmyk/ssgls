// [Hisabkitabb feature v1] The company's document-type switches: which kinds
// of sales document the sidebar, the New buttons and the search groups show.
// Absent setting means enabled — the default is everything on — and the
// purchases side has no switch at all.
import { computed } from 'vue'
import { useCompanyStore } from '@/scripts/stores/company.store'

export function useDocumentTypes() {
  const companyStore = useCompanyStore()

  const enabled = (key: string): boolean =>
    companyStore.selectedCompanySettings[key] !== 'NO'

  return {
    showInvoices: computed(() => enabled('show_invoices')),
    showEstimates: computed(() => enabled('show_estimates')),
    // [Hisabkitabb feature v1] the quotations switch, the rate-card document
    // kind that shares the estimates table.
    showQuotations: computed(() => enabled('show_quotations')),
    showInvoiceReceipts: computed(() => enabled('show_invoice_receipts')),
    showLrReceipts: computed(() => enabled('show_lr_receipts')),
    showLorryReceipts: computed(() => enabled('show_lorry_receipts')),
  }
}
