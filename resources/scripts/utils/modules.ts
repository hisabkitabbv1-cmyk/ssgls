// HisabKitab feature — the module feature gates.
//
// The bootstrap carries the enabled module names (Module::where('enabled')),
// and the host views ask this helper before rendering anything a module owns:
// the receipt screens, the dispatch cards, the "new receipt" shortcuts. With
// the module off, the host views fall back to the vanilla invoice UI.
import { useGlobalStore } from '@/scripts/stores/global.store'

export function isModuleEnabled(name: string): boolean {
  return useGlobalStore().enabledModules.includes(name)
}

/** The LrReceipts module: LR receipts, lorry receipts, invoice receipts, dispatch board. */
export function lrReceiptsEnabled(): boolean {
  return isModuleEnabled('LrReceipts')
}

/** The route meta document kinds the receipts screens serve. */
export const RECEIPT_DOCUMENT_TYPES = ['INVOICE_RECEIPT', 'LR_RECEIPT', 'LORRY_RECEIPT'] as const
