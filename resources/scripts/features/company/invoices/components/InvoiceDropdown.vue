<template>
  <BaseDropdown :label="$t('general.actions_for', { name: row.invoice_number })">
    <template #activator>
      <span v-if="isDetailView" data-overflow class="inline-flex items-center justify-center border rounded-lg w-11 h-11 md:w-9 md:h-9 bg-surface border-line-default text-body hover:bg-hover">
        <BaseIcon name="EllipsisHorizontalIcon" class="w-5 h-5" />
      </span>
      <span v-else class="inline-flex items-center justify-center rounded-lg w-9 h-9 text-muted hover:bg-hover-strong hover:text-heading">
        <BaseIcon name="EllipsisHorizontalIcon" class="w-5 h-5" />
      </span>
    </template>

    <!-- Edit Invoice -->
    <!-- Hisabkitabb feature v1 changes — a receipt edits on its own page,
         picked by the row's document kind. -->
    <BaseDropdownItem v-if="canEdit" v-show="row.allow_edit" :to="editPath">
      <BaseIcon
        name="PencilIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t('general.edit') }}
    </BaseDropdownItem>

    <!-- Copy PDF url -->
    <BaseDropdownItem v-if="isDetailView" @click="copyPdfUrl">
      <BaseIcon
        name="LinkIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t('general.copy_pdf_url') }}
    </BaseDropdownItem>

    <!-- View Invoice -->
    <BaseDropdownItem v-if="!isDetailView && canView" :to="viewPath">
      <BaseIcon
        name="EyeIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t('general.view') }}
    </BaseDropdownItem>

    <!-- Hisabkitabb v1 — a receipt downloads its PDF from this menu. -->
    <BaseDropdownItem v-if="receiptDownloadKey" @click="downloadLrReceipt">
      <BaseIcon
        name="ArrowDownTrayIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t(receiptDownloadKey) }}
    </BaseDropdownItem>

    <!-- Send Invoice Mail -->
    <!-- Hisabkitabb v1 — only an LR receipt is sent from this menu, as "Send LR Receipt". -->
    <BaseDropdownItem v-if="canSendInvoice && isLrReceipt" @click="sendInvoice">
      <BaseIcon
        name="PaperAirplaneIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t('lr_receipts.send_receipt') }}
    </BaseDropdownItem>

    <!-- Resend Invoice -->
    <!-- Hisabkitabb v1 — receipts other than LR receipts are not resent from this menu. -->
    <BaseDropdownItem v-if="canReSendInvoice && !isDetailView && isLrReceipt" @click="sendInvoice">
      <BaseIcon
        name="PaperAirplaneIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t('invoices.resend_invoice') }}
    </BaseDropdownItem>

    <!-- Record Payment -->
    <BaseDropdownItem
      v-if="
        (!row.type || row.type === 'INVOICE' || row.type === 'INVOICE_RECEIPT') &&
        row.status === 'SENT' &&
        row.due_amount > 0 &&
        !isDetailView &&
        canCreatePayment
      "
      :to="`/admin/payments/${row.id}/create`"
    >
      <BaseIcon
        name="CreditCardIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t('invoices.record_payment') }}
    </BaseDropdownItem>

    <!-- Mark as Sent -->
    <BaseDropdownItem v-if="row.status === 'DRAFT' && !isDetailView && canSend" @click="onMarkAsSent">
      <BaseIcon
        name="CheckCircleIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t('invoices.mark_as_sent') }}
    </BaseDropdownItem>

    <!-- Hisabkitabb feature v1 changes — an LR receipt's related documents
         page: the receipts and payments that follow the LR, and its POD. -->
    <BaseDropdownItem v-if="row.type === 'LR_RECEIPT' && !isDetailView" :to="relatedDocumentsPath">
      <BaseIcon
        name="FolderOpenIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t('lr_receipts.related_documents') }}
    </BaseDropdownItem>

    <!-- Hisabkitabb — upload the proof of delivery of an LR receipt: the
         related-documents page owns the upload. -->
    <BaseDropdownItem v-if="isLrReceipt && !isDetailView" :to="relatedDocumentsPath">
      <BaseIcon
        name="ArrowUpTrayIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t('lr_receipts.upload_pod') }}
    </BaseDropdownItem>

    <!-- Clone Invoice -->
    <!-- Hisabkitabb v1 — receipts are not cloned from this menu. -->
    <BaseDropdownItem v-if="canCreate && !isReceipt" @click="cloneInvoiceData">
      <BaseIcon
        name="DocumentTextIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t('invoices.clone_invoice') }}
    </BaseDropdownItem>

    <!-- Convert to Estimate -->
    <!-- Hisabkitabb v1 — receipts do not convert to estimates. -->
    <BaseDropdownItem v-if="canCreateEstimate && !isReceipt" @click="convertToEstimate">
      <BaseIcon
        name="DocumentIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t('invoices.convert_to_estimate') }}
    </BaseDropdownItem>

    <!-- Create Credit Note (Stornorechnung) -->
    <BaseDropdownItem v-if="canCreateCreditNote" @click="createCreditNote">
      <BaseIcon
        name="ReceiptRefundIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t('invoices.create_credit_note') }}
    </BaseDropdownItem>

    <!-- Delete Invoice -->
    <BaseDropdownItem v-if="canDelete" @click="removeInvoice">
      <BaseIcon
        name="TrashIcon"
        class="w-5 h-5 me-3 text-subtle group-hover:text-muted"
      />
      {{ $t('general.delete') }}
    </BaseDropdownItem>
    <!-- Module actions; see registerEntityAction('invoice', 'list', ...) -->
    <ExtensionSlot
      v-if="table"
      name="entity"
      entity="invoice"
      area="actions:list"
      :context="extensionContext"
    />
  </BaseDropdown>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import { useInvoiceStore } from '../store'
import { useDialogStore } from '../../../../stores/dialog.store'
import { useModalStore } from '../../../../stores/modal.store'
import { useNotificationStore } from '../../../../stores/notification.store'
import { absoluteDocumentUrl } from '@/scripts/utils/documents'
import {
  handleApiError,
  getErrorTranslationKey,
} from '../../../../utils/error-handling'
import type { Invoice } from '../../../../types/domain/invoice'
import ExtensionSlot from '@/scripts/extensions/ExtensionSlot.vue'
import { entityContext } from '@/scripts/extensions/records'
import { lrReceiptsEnabled } from '@/scripts/utils/modules'

interface TableRef {
  refresh: () => void
}

interface Props {
  row: Invoice & Record<string, unknown>
  table?: TableRef | null
  loadData?: () => void
  canEdit?: boolean
  canView?: boolean
  canCreate?: boolean
  canDelete?: boolean
  canSend?: boolean
  canCreatePayment?: boolean
  canCreateEstimate?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  table: null,
  loadData: () => {},
  canEdit: false,
  canView: false,
  canCreate: false,
  canDelete: false,
  canSend: false,
  canCreatePayment: false,
  canCreateEstimate: false,
})

const extensionContext = entityContext('invoice', 'list', () => props.row, () => {
  props.table?.refresh()
  props.loadData?.()
})

const invoiceStore = useInvoiceStore()
const dialogStore = useDialogStore()
const modalStore = useModalStore()
const notificationStore = useNotificationStore()
const { t } = useI18n()
const route = useRoute()
const router = useRouter()

const DETAIL_ROUTE_NAMES = new Set([
  'invoices.view',
  'lr-receipts.view',
  'invoice-receipts.view',
  'lorry-receipts.view',
])
const isDetailView = computed<boolean>(() => DETAIL_ROUTE_NAMES.has(String(route.name ?? '')))

// Hisabkitabb feature v1 changes — a receipt edits on its own page, picked
// by the row's document kind.
const RECEIPT_BASE_PATHS: Record<string, string> = {
  INVOICE_RECEIPT: '/admin/invoice-receipts',
  LR_RECEIPT: '/admin/lr-receipts',
  LORRY_RECEIPT: '/admin/lorry-receipts',
}

const receiptBasePath = computed<string | null>(() =>
  props.row.type ? (RECEIPT_BASE_PATHS[props.row.type] ?? null) : null,
)

// Hisabkitabb v1 — which kind of row this is, for the menu items.
// HisabKitab feature — with the module off, a receipt row (left over from an
// earlier install) falls back to the vanilla menu: no receipt items.
const isReceipt = computed<boolean>(() => lrReceiptsEnabled() && receiptBasePath.value !== null)
const isLrReceipt = computed<boolean>(() => lrReceiptsEnabled() && props.row.type === 'LR_RECEIPT')

// Every receipt downloads its own PDF from the menu, labelled for its kind.
const receiptDownloadKey = computed<string | null>(() => {
  if (!lrReceiptsEnabled()) return null
  if (props.row.type === 'LR_RECEIPT') return 'lr_receipts.download_receipt'
  if (props.row.type === 'INVOICE_RECEIPT') return 'invoice_receipts.download_receipt'
  if (props.row.type === 'LORRY_RECEIPT') return 'lorry_receipts.download_receipt'
  return null
})

function downloadLrReceipt(): void {
  window.open(absoluteDocumentUrl(`/invoices/pdf/${props.row.unique_hash}`), '_blank', 'noopener')
}

const editPath = computed<string>(
  () => `${receiptBasePath.value ?? '/admin/invoices'}/${props.row.id}/edit`,
)

const relatedDocumentsPath = computed<string>(
  () => `/admin/modules/lr-receipts/dispatch-board/${props.row.id}/related-documents`,
)

const viewPath = computed<string>(
  () => `${receiptBasePath.value ?? '/admin/invoices'}/${props.row.id}/view`,
)

const canReSendInvoice = computed<boolean>(() => {
  return (
    (props.row.status === 'SENT' || props.row.status === 'VIEWED') &&
    props.canSend
  )
})

const canSendInvoice = computed<boolean>(() => {
  return (
    props.row.status === 'DRAFT' &&
    !isDetailView.value &&
    props.canSend
  )
})

// A credit note can only be created from a real invoice (never from another
// credit note), only while something is left to credit, never from a draft
// (nothing was issued yet), and only by users allowed to create invoices.
const canCreateCreditNote = computed<boolean>(() => {
  return (
    props.canCreate &&
    props.row.type !== 'CREDIT_NOTE' &&
    props.row.credited_status !== 'FULL' &&
    props.row.status !== 'DRAFT'
  )
})

/**
 * Turn an API failure into a toast, translating the server's message key when
 * it is one we know about so the user never sees a raw snake_case key.
 */
function showApiErrorNotification(err: unknown): void {
  const normalized = handleApiError(err)
  const translationKey = getErrorTranslationKey(normalized.message)
  notificationStore.showNotification({
    type: 'error',
    message: translationKey ? t(translationKey) : normalized.message,
  })
}

function removeInvoice(): void {
  dialogStore.openDialog({
    title: t('general.are_you_sure'),
    message: t('invoices.confirm_delete'),
    yesLabel: t('general.ok'),
    noLabel: t('general.cancel'),
    variant: 'danger',
    hideNoButton: false,
    size: 'lg',
  }).then(async (res: boolean) => {
    if (res) {
      const response = await invoiceStore.deleteInvoice({ ids: [props.row.id] })
      if (response.data.success) {
        const listPath = receiptBasePath.value ?? '/admin/invoices'
        if (route.path !== listPath) {
          router.push(listPath)
        }
        props.table?.refresh()
        props.loadData?.()
        invoiceStore.$patch((state) => {
          state.selectedInvoices = []
          state.selectAllField = false
        })
      }
    }
  })
}

function cloneInvoiceData(): void {
  dialogStore.openDialog({
    title: t('general.are_you_sure'),
    message: t('invoices.confirm_clone'),
    yesLabel: t('general.ok'),
    noLabel: t('general.cancel'),
    variant: 'primary',
    hideNoButton: false,
    size: 'lg',
  }).then(async (res: boolean) => {
    if (res) {
      // Cloning a credit note is refused by the server (422), so the reason
      // has to reach the user instead of failing silently.
      try {
        const response = await invoiceStore.cloneInvoice({ id: props.row.id })
        // Hisabkitabb feature v1 changes — a cloned receipt stays its own
        // kind and edits on its own page.
        const clone = response.data.data
        const basePath = clone?.type
          ? (RECEIPT_BASE_PATHS[clone.type] ?? '/admin/invoices')
          : '/admin/invoices'
        router.push(`${basePath}/${clone.id}/edit`)
      } catch (err: unknown) {
        showApiErrorNotification(err)
      }
    }
  })
}

function convertToEstimate(): void {
  dialogStore.openDialog({
    title: t('general.are_you_sure'),
    message: t('invoices.confirm_convert_to_estimate'),
    yesLabel: t('general.ok'),
    noLabel: t('general.cancel'),
    variant: 'primary',
    hideNoButton: false,
    size: 'lg',
  }).then(async (res: boolean) => {
    if (res) {
      // Same as clone(): converting a credit note is refused by the server.
      try {
        const response = await invoiceStore.convertToEstimate({ id: props.row.id })
        router.push(`/admin/estimates/${response.data.data.id}/edit`)
      } catch (err: unknown) {
        showApiErrorNotification(err)
      }
    }
  })
}

// Crediting is a form, not a confirmation: which lines and how much of each
// has to be chosen, so the modal owns the whole flow including its errors.
function createCreditNote(): void {
  modalStore.openModal({
    title: t('invoices.create_credit_note'),
    componentName: 'CreditNoteModal',
    id: props.row.id,
    size: 'lg',
    refreshData: () => {
      props.loadData?.()
      props.table?.refresh()
    },
  })
}

function onMarkAsSent(): void {
  dialogStore.openDialog({
    title: t('general.are_you_sure'),
    message: t('invoices.invoice_mark_as_sent'),
    yesLabel: t('general.ok'),
    noLabel: t('general.cancel'),
    variant: 'primary',
    hideNoButton: false,
    size: 'lg',
  }).then(async (res: boolean) => {
    if (res) {
      await invoiceStore.markAsSent({ id: props.row.id, status: 'SENT' })
      props.table?.refresh()
    }
  })
}

function sendInvoice(): void {
  modalStore.openModal({
    title: t('invoices.send_invoice'),
    componentName: 'SendInvoiceModal',
    id: props.row.id,
    data: props.row,
    variant: 'sm',
  })
}

function copyPdfUrl(): void {
  const pdfUrl = absoluteDocumentUrl(`/invoices/pdf/${props.row.unique_hash}`)
  copyToClipboard(pdfUrl)
  notificationStore.showNotification({
    type: 'success',
    message: t('general.copied_pdf_url_clipboard'),
  })
}

function copyToClipboard(text: string): void {
  if (navigator.clipboard && window.isSecureContext) {
    navigator.clipboard.writeText(text)
    return
  }
  const textarea = document.createElement('textarea')
  textarea.value = text
  textarea.style.position = 'fixed'
  textarea.style.opacity = '0'
  document.body.appendChild(textarea)
  textarea.focus()
  textarea.select()
  document.execCommand('copy')
  document.body.removeChild(textarea)
}
</script>
