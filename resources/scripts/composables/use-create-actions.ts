import { computed } from 'vue'
import type { RouteLocationRaw } from 'vue-router'
import { useUserStore } from '@/scripts/stores/user.store'
import { useCompanyStore } from '@/scripts/stores/company.store'
import { ABILITIES } from '@/scripts/config/abilities'
import { extensionItems, extensionRegistry } from '@/scripts/extensions/runtime'
import type { CreateActionContribution } from '@/scripts/extensions/types'

export interface CreateAction {
  label: string
  icon: string
  to: RouteLocationRaw
}

const ACTIONS: Array<CreateAction & { ability: string }> = [
  // Hisabkitabb feature v1 changes — receipt and quotation quick-create
  // entries (plain New Invoice and New Estimate stay hidden).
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

  const createActions = computed<CreateAction[]>(() => {
    if (companyStore.isAdminMode) {
      return []
    }

    const hostActions = ACTIONS.filter((action) => userStore.hasAbilities(action.ability)).map(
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
