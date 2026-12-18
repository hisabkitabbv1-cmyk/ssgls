// HisabKitab feature — the receipt screens (re-skinned invoice views) exist
// only while their module is on. With the module off, any deep link or stale
// bookmark into them falls back to the vanilla invoice list, so the install
// degrades to plain InvoiceShelf instead of dead-end screens. With the module
// on, the reverse: a deep link into upstream's invoices/estimates screens
// lands on the same record as a receipt or a rate-card quotation, so the
// Transport switch never exposes a vanilla screen either.
import type { NavigationGuardWithThis } from 'vue-router'
import { useGlobalStore } from '@/scripts/stores/global.store'
import { RECEIPT_DOCUMENT_TYPES, lrReceiptsEnabled } from '@/scripts/utils/modules'

/**
 * The module-mode redirect for a route, decided against the selected
 * company's module state (the bootstrap's per-company `modules` payload).
 * Returns the path to land on instead, or null when the route already fits
 * the company's mode.
 */
export function moduleModeRedirectFor(
  path: string,
  documentType: string | undefined,
): string | null {
  const isReceiptKind = documentType !== undefined
    && RECEIPT_DOCUMENT_TYPES.includes(documentType as (typeof RECEIPT_DOCUMENT_TYPES)[number])

  if (isReceiptKind && !lrReceiptsEnabled()) {
    return '/admin/invoices'
  }

  if (path.startsWith('/admin/modules/lr-receipts') && !lrReceiptsEnabled()) {
    return '/admin/dashboard'
  }

  if (!documentType && lrReceiptsEnabled()) {
    if (path === '/admin/invoices' || path.startsWith('/admin/invoices/')) {
      return path.replace('/admin/invoices', '/admin/invoice-receipts')
    }

    if (path === '/admin/estimates' || path.startsWith('/admin/estimates/')) {
      return path.replace('/admin/estimates', '/admin/quotations')
    }
  }

  return null
}

export const moduleDocumentTypeGuard: NavigationGuardWithThis<undefined> = (to) => {
  // The decision needs the per-company module state, which the bootstrap
  // loads from the company layout — after the first navigation has already
  // run. Earlier (a hard refresh, an opened bookmark) `enabledModules` is
  // empty and this guard cannot tell the modes apart; deciding then kicked
  // receipt deep links to /admin/invoices for Transport companies. So the
  // guard defers, and the layout re-applies `moduleModeRedirectFor` to
  // whatever route was opened once the bootstrap has landed.
  if (!useGlobalStore().isAppLoaded) {
    return true
  }

  const target = moduleModeRedirectFor(
    to.path,
    to.meta?.documentType as string | undefined,
  )

  if (target === null) {
    return true
  }

  return { path: target, query: to.query, hash: to.hash }
}
