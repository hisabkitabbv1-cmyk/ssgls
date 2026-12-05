// HisabKitab feature — the receipt screens (re-skinned invoice views) exist
// only while their module is on. With the module off, any deep link or stale
// bookmark into them falls back to the vanilla invoice list, so the install
// degrades to plain InvoiceShelf instead of dead-end screens. With the module
// on, the reverse: a deep link into upstream's invoices/estimates screens
// lands on the same record as a receipt or a rate-card quotation, so the
// Transport switch never exposes a vanilla screen either.
import type { NavigationGuardWithThis } from 'vue-router'
import { RECEIPT_DOCUMENT_TYPES, lrReceiptsEnabled } from '@/scripts/utils/modules'

export const moduleDocumentTypeGuard: NavigationGuardWithThis<undefined> = (to) => {
  const documentType = to.meta?.documentType as string | undefined

  const isReceiptKind = documentType !== undefined
    && RECEIPT_DOCUMENT_TYPES.includes(documentType as (typeof RECEIPT_DOCUMENT_TYPES)[number])

  if (isReceiptKind && !lrReceiptsEnabled()) {
    return { path: '/admin/invoices' }
  }

  if (to.path.startsWith('/admin/modules/lr-receipts') && !lrReceiptsEnabled()) {
    return { path: '/admin/dashboard' }
  }

  if (!documentType && lrReceiptsEnabled()) {
    const path = to.path

    if (path === '/admin/invoices' || path.startsWith('/admin/invoices/')) {
      return { path: path.replace('/admin/invoices', '/admin/invoice-receipts'), query: to.query, hash: to.hash }
    }

    if (path === '/admin/estimates' || path.startsWith('/admin/estimates/')) {
      return { path: path.replace('/admin/estimates', '/admin/quotations'), query: to.query, hash: to.hash }
    }
  }

  return true
}
