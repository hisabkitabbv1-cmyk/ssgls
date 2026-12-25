import type { RouteRecordRaw } from 'vue-router'

const InvoiceIndexView = () => import('./views/InvoiceIndexView.vue')
const InvoiceCreateView = () => import('./views/InvoiceCreateView.vue')
const InvoiceDetailView = () => import('./views/InvoiceDetailView.vue')
const LrRelatedDocumentsView = () => import('./views/LrRelatedDocumentsView.vue')
// HisabKitab feature — the LR dispatch board moved to the LrReceipts module
// (menu: /admin/modules/lr-receipts/dispatch-board); the host route is gone.

export const invoiceRoutes: RouteRecordRaw[] = [
  {
    path: 'invoices',
    name: 'invoices.index',
    component: InvoiceIndexView,
    meta: {
      requiresAuth: true,
      ability: 'view-invoice',
      title: 'invoices.title',
    },
  },
  {
    path: 'invoices/create',
    name: 'invoices.create',
    component: InvoiceCreateView,
    meta: {
      requiresAuth: true,
      ability: 'create-invoice',
      title: 'invoices.new_invoice',
    },
  },
  {
    path: 'invoices/:id/edit',
    name: 'invoices.edit',
    component: InvoiceCreateView,
    meta: {
      requiresAuth: true,
      ability: 'edit-invoice',
      title: 'invoices.edit_invoice',
    },
  },
  {
    path: 'invoices/:id/view',
    name: 'invoices.view',
    component: InvoiceDetailView,
    meta: {
      requiresAuth: true,
      ability: 'view-invoice',
      title: 'invoices.title',
    },
  },

  // Hisabkitabb feature v1 changes — LR Receipt routes. The same invoice
  // views serve the document kind; meta.documentType drives the type filter,
  // the form fields and the labels.
  {
    path: 'lr-receipts',
    name: 'lr-receipts.index',
    component: InvoiceIndexView,
    meta: {
      requiresAuth: true,
      ability: 'lr-receipts:view-lr-receipts',
      title: 'lr_receipts.title',
      documentType: 'LR_RECEIPT',
    },
  },
  {
    path: 'lr-receipts/create',
    name: 'lr-receipts.create',
    component: InvoiceCreateView,
    meta: {
      requiresAuth: true,
      ability: 'lr-receipts:create-lr-receipts',
      title: 'lr_receipts.new_receipt',
      documentType: 'LR_RECEIPT',
    },
  },
  {
    path: 'lr-receipts/:id/edit',
    name: 'lr-receipts.edit',
    component: InvoiceCreateView,
    meta: {
      requiresAuth: true,
      ability: 'lr-receipts:edit-lr-receipts',
      title: 'lr_receipts.edit_receipt',
      documentType: 'LR_RECEIPT',
    },
  },
  {
    path: 'lr-receipts/:id/view',
    name: 'lr-receipts.view',
    component: InvoiceDetailView,
    meta: {
      requiresAuth: true,
      ability: 'lr-receipts:view-lr-receipts',
      title: 'lr_receipts.title',
      documentType: 'LR_RECEIPT',
    },
  },

  // Dispatch-owned LR workspace. The legacy LR Receipts URL below redirects here.
  {
    path: 'modules/lr-receipts/dispatch-board/:id/related-documents',
    name: 'lr-dispatch.related-documents',
    component: LrRelatedDocumentsView,
    meta: {
      requiresAuth: true,
      ability: ['lr-receipts:view-lr-receipts', 'lr-receipts:view-dispatch-board'],
      title: 'lr_receipts.related_documents',
      documentType: 'LR_RECEIPT',
    },
  },
  {
    path: 'lr-receipts/:id/related-documents',
    name: 'lr-receipts.related-documents',
    redirect: (to) => ({
      name: 'lr-dispatch.related-documents',
      params: { id: to.params.id },
      query: to.query,
    }),
  },

  // Hisabkitabb feature v1 changes — Invoice Receipt routes; the same invoice
  // views serve this document kind (see lr-receipts above).
  {
    path: 'invoice-receipts',
    name: 'invoice-receipts.index',
    component: InvoiceIndexView,
    meta: {
      requiresAuth: true,
      ability: 'lr-receipts:view-invoice-receipts',
      title: 'invoice_receipts.title',
      documentType: 'INVOICE_RECEIPT',
    },
  },
  {
    path: 'invoice-receipts/create',
    name: 'invoice-receipts.create',
    component: InvoiceCreateView,
    meta: {
      requiresAuth: true,
      ability: 'lr-receipts:create-invoice-receipts',
      title: 'invoice_receipts.new_receipt',
      documentType: 'INVOICE_RECEIPT',
    },
  },
  {
    path: 'invoice-receipts/:id/edit',
    name: 'invoice-receipts.edit',
    component: InvoiceCreateView,
    meta: {
      requiresAuth: true,
      ability: 'lr-receipts:edit-invoice-receipts',
      title: 'invoice_receipts.edit_receipt',
      documentType: 'INVOICE_RECEIPT',
    },
  },
  {
    path: 'invoice-receipts/:id/view',
    name: 'invoice-receipts.view',
    component: InvoiceDetailView,
    meta: {
      requiresAuth: true,
      ability: 'lr-receipts:view-invoice-receipts',
      title: 'invoice_receipts.title',
      documentType: 'INVOICE_RECEIPT',
    },
  },

  // Hisabkitabb feature v1 changes — Lorry Receipt (challan) routes; the one
  // receipt kind without line items.
  {
    path: 'lorry-receipts',
    name: 'lorry-receipts.index',
    component: InvoiceIndexView,
    meta: {
      requiresAuth: true,
      ability: 'lr-receipts:view-lorry-receipts',
      title: 'lorry_receipts.title',
      documentType: 'LORRY_RECEIPT',
    },
  },
  {
    path: 'lorry-receipts/create',
    name: 'lorry-receipts.create',
    component: InvoiceCreateView,
    meta: {
      requiresAuth: true,
      ability: 'lr-receipts:create-lorry-receipts',
      title: 'lorry_receipts.new_receipt',
      documentType: 'LORRY_RECEIPT',
    },
  },
  {
    path: 'lorry-receipts/:id/edit',
    name: 'lorry-receipts.edit',
    component: InvoiceCreateView,
    meta: {
      requiresAuth: true,
      ability: 'lr-receipts:edit-lorry-receipts',
      title: 'lorry_receipts.edit_receipt',
      documentType: 'LORRY_RECEIPT',
    },
  },
  {
    path: 'lorry-receipts/:id/view',
    name: 'lorry-receipts.view',
    component: InvoiceDetailView,
    meta: {
      requiresAuth: true,
      ability: 'lr-receipts:view-lorry-receipts',
      title: 'lorry_receipts.title',
      documentType: 'LORRY_RECEIPT',
    },
  },
]
