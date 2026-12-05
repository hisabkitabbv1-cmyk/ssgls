import { computed } from 'vue'
import type { RouteLocationRaw } from 'vue-router'
import { useUserStore } from '@/scripts/stores/user.store'
import { useCompanyStore } from '@/scripts/stores/company.store'
import { useGlobalStore } from '@/scripts/stores/global.store'
import { ABILITIES } from '@/scripts/config/abilities'
import { extensionItems, extensionRegistry } from '@/scripts/extensions/runtime'
import type { CreateActionContribution } from '@/scripts/extensions/types'

export interface CreateAction {
  label: string
  icon: string
  to: RouteLocationRaw
}

const ACTIONS: Array<CreateAction & { ability: string }> = [
  // HisabKitab feature — the vanilla quick-creates (upstream's New Invoice and
  // New Estimate) belong to the Invoice side of the master switch; the
  // transport suite adds its receipt and quotation entries, shown only while
  // the module is on for the company — and then the vanilla two leave.
  { label: 'invoices.new_invoice', icon: 'DocumentTextIcon', to: '/admin/invoices/create', ability: ABILITIES.CREATE_INVOICE },
  { label: 'estimates.new_estimate', icon: 'DocumentIcon', to: '/admin/estimates/create', ability: ABILITIES.CREATE_ESTIMATE },
  { label: 'invoice_receipts.new_receipt', icon: 'DocumentDuplicateIcon', to: '/admin/invoice-receipts/create', ability: ABILITIES.CREATE_INVOICE },
  { label: 'lr_receipts.new_receipt', icon: 'TruckIcon', to: '/admin/lr-receipts/create', ability: ABILITIES.CREATE_INVOICE },
  { label: 'lorry_receipts.new_receipt', icon: 'ClipboardDocumentListIcon', to: '/admin/lorry-receipts/create', ability: ABILITIES.CREATE_INVOICE },
  { label: 'quotations.new_quotation', icon: 'ClipboardDocumentListIcon', to: '/admin/quotations/create', ability: ABILITIES.CREATE_ESTIMATE },
  { label: 'payments.new_payment', icon: 'CreditCardIcon', to: '/admin/payments/create', ability: ABILITIES.CREATE_PAYMENT },
  { label: 'expenses.new_expense', icon: 'CalculatorIcon', to: '/admin/expenses/create', ability: ABILITIES.CREATE_EXPENSE },
  { label: 'customers.new_customer', icon: 'UserIcon', to: '/admin/customers/create', ability: ABILITIES.CREATE_CUSTOMER },
]

/**
 * The "New …" actions the current user may take, for the header's New menu
 * and the search palette. Empty in administration mode, which has no company
 * to create documents in.
 */
export function useCreateActions() {
  const userStore = useUserStore()
  const companyStore = useCompanyStore()
  const globalStore = useGlobalStore()

  const createActions = computed<CreateAction[]>(() => {
    if (companyStore.isAdminMode) {
      return []
    }

    // HisabKitab feature — the receipt quick-creates belong to the
    // LrReceipts module; they appear only while it is enabled. The vanilla
    // New Invoice and New Estimate follow the same switch in reverse: on the
    // Transport side the company creates receipts and quotations, not
    // invoices and estimates.
    const receiptsEnabled = globalStore.enabledModules.includes('LrReceipts')

    const hostActions = ACTIONS.filter((action) => {
      const isReceiptEntry = /invoice-receipts|lr-receipts|lorry-receipts/.test(String(action.to))

      // HisabKitab feature — quotations belong to the transport suite: they
      // follow the same per-company master switch as the receipts.
      const isQuotationEntry = action.to === '/admin/quotations/create'

      if ((isReceiptEntry || isQuotationEntry) && !receiptsEnabled) {
        return false
      }

      // HisabKitab feature — upstream's vanilla creates leave the Transport
      // side, mirroring how the receipts leave the vanilla side.
      const isVanillaEntry = action.to === '/admin/invoices/create' || action.to === '/admin/estimates/create'

      if (isVanillaEntry && receiptsEnabled) {
        return false
      }

      return userStore.hasAbilities(action.ability)
    }).map(
      ({ label, icon, to }) => ({ label, icon, to }),
    )

    const moduleActions = extensionItems(extensionRegistry.createActions.value)
      .filter((action: CreateActionContribution) =>
        !action.ability || userStore.hasAbilities(action.ability),
      )
      .map(({ label, icon, to }) => ({
        label,
        icon,
        to,
      }))

    return [...hostActions, ...moduleActions]
  })

  return { createActions }
}
