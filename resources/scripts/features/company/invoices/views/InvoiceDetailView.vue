<template>
  <div v-if="invoiceData" class="flex min-h-full">

    <BasePage class="min-w-0">
      <BasePageHeader :help="$t(invoiceData?.type === 'CREDIT_NOTE' ? 'page_help.credit_notes' : (isReceiptMode ? receiptGroup + '.page_help' : 'page_help.invoices'))" :title="pageTitle">
        <BaseLrReturnBreadcrumb :title="pageTitle">
          <BaseBreadcrumb>
          <!-- Hisabkitabb feature v1 changes — receipt breadcrumbs. -->
          <BaseBreadcrumbItem v-if="isReceiptMode" :title="$t(receiptGroup + '.title')" :to="receiptBasePath" />
          <BaseBreadcrumbItem v-else :title="$t('invoices.invoice', 2)" to="/admin/invoices" />
          </BaseBreadcrumb>
        </BaseLrReturnBreadcrumb>

        <div class="flex flex-wrap items-center gap-1.5 mt-2">
          <BaseInvoiceStatusBadge :status="invoiceData.status">
            <BaseInvoiceStatusLabel :status="invoiceData.status" />
          </BaseInvoiceStatusBadge>
          <BasePaidStatusBadge v-if="invoiceData.overdue" status="OVERDUE">
            {{ $t('invoices.overdue') }}
          </BasePaidStatusBadge>
          <BasePaidStatusBadge
            v-else-if="invoiceData.type !== 'CREDIT_NOTE'"
            :status="invoiceData.paid_status"
          >
            <BaseInvoiceStatusLabel :status="invoiceData.paid_status" />
          </BasePaidStatusBadge>
        </div>

        <template v-if="!isPhone" #actions>
      <!-- Hisabkitabb feature v1 changes — LR and lorry receipts: never sent;
           no receipt records a payment (a receipt is not a receivable). -->
          <BaseButton
            v-if="invoiceData.status === 'DRAFT' && canSend && canSendDocument"
            :disabled="isMarkAsSent"
            variant="white"
            @click="onMarkAsSent"
          >
            {{ $t('invoices.mark_as_sent') }}
          </BaseButton>

          <BaseButton
            v-if="invoiceData.status === 'DRAFT' && canSend && canSendDocument"
            variant="primary"
            @click="onSendInvoice"
          >
            <template #left="slotProps">
              <BaseIcon name="PaperAirplaneIcon" :class="slotProps.class" />
            </template>
            {{ $t('invoices.send_invoice') }}
          </BaseButton>

          <router-link
            v-if="canRecordPayment && (!isReceiptMode || isInvoiceReceipt)"
            :to="`/admin/payments/${$route.params.id}/create`"
            class="inline-flex rounded-lg"
          >
            <BaseButton tag="span" variant="primary">
              <template #left="slotProps">
                <BaseIcon name="BanknotesIcon" :class="slotProps.class" />
              </template>
              {{ $t('invoices.record_payment') }}
            </BaseButton>
          </router-link>

          <ExtensionSlot name="entity" entity="invoice" area="actions:detail" :context="extensionContext" />

          <InvoiceDropdown
            :row="invoiceData"
            :load-data="refreshInvoiceList"
            :can-edit="canEdit"
            :can-view="canView"
            :can-create="canCreate"
            :can-delete="canDelete"
            :can-send="canSend"
            :can-create-payment="canCreatePayment"
            :can-create-estimate="canCreateEstimate"
          />
        </template>
      </BasePageHeader>

      <!-- What the document says, without opening it -->
      <BaseStatStrip :columns="5">
        <BaseStat v-if="!isReceiptMode || invoiceData.invoice_pdf_url" :label="$t('dashboard.recent_invoices_card.amount_due')" emphasis>
          <BaseFormatMoney :amount="invoiceData.due_amount" :currency="documentCurrency" />
        </BaseStat>
        <BaseStat v-if="!isReceiptMode || invoiceData.invoice_pdf_url" :label="$t('invoices.total')">
          <BaseFormatMoney :amount="invoiceData.total" :currency="documentCurrency" />
        </BaseStat>
        <BaseStat :label="$t(isReceiptMode ? (isLorryReceipt ? 'lorry_receipts.party' : receiptGroup + '.consignor') : 'invoices.customer')">
          <router-link
            v-if="invoiceData.customer?.id"
            :to="`/admin/customers/${invoiceData.customer.id}/view`"
            class="hover:text-primary-600"
            :class="{ uppercase: isReceiptMode }"
          >
            {{ invoiceData.customer.name }}
          </router-link>
        </BaseStat>
        <BaseStat :label="detailDateLabel">
          {{ invoiceData.formatted_invoice_date }}
        </BaseStat>
        <BaseStat :label="$t(isReceiptMode ? (isLorryReceipt ? 'lorry_receipts.lorry_no' : receiptGroup + '.truck_no') : 'invoices.due_date')">
          <span v-if="isLorryReceipt">
            {{ invoiceData.tr_lorry_no || '-' }}
          </span>
          <span v-else-if="isReceiptMode">
            {{ consignmentText('tr_truck_no') }}
          </span>
          <span v-else :class="invoiceData.overdue ? 'text-status-red' : ''">
            {{ invoiceData.formatted_due_date || '-' }}
          </span>
        </BaseStat>
      </BaseStatStrip>

      <!-- Keep POD management on the LR itself; the full document chain stays
           on Dispatch Board → Related Documents. Both use the same LR files. -->
      <LrChainSummary
        v-if="receiptType === 'LR_RECEIPT' && invoiceData?.id"
        class="mt-4 block"
        :invoice-id="invoiceData.id"
        :currency="documentCurrency ?? undefined"
        :can-edit="canManagePod"
        :can-review="canReviewPod"
        pod-only
      />

      <!-- Hisabkitabb feature v1 changes — transport details belong to the LR;
           invoice receipts keep their details on the consignment lines. -->
      <BaseCard v-if="receiptType === 'LR_RECEIPT'" class="mt-4">
        <h2 class="mb-4 font-semibold text-section text-heading">
          {{ $t(receiptGroup + '.transport_details') }}
        </h2>
        <dl class="grid grid-cols-2 gap-4 text-sm md:grid-cols-4">
          <div>
            <dt class="text-subtle">{{ $t(receiptGroup + '.consignee') }}</dt>
            <dd class="mt-1 font-medium text-heading">
              <router-link
                v-if="invoiceData.consignee?.id"
                :to="`/admin/customers/${invoiceData.consignee.id}/view`"
                class="uppercase hover:text-primary-600"
              >
                {{ invoiceData.consignee.name }}
              </router-link>
              <span v-else>-</span>
            </dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t(receiptGroup + '.from_station') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ consignmentText('tr_from_name') }}</dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t(receiptGroup + '.to_station') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ consignmentText('tr_to_name') }}</dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t(receiptGroup + '.mode_of_payment') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ invoiceData.tr_mode_of_payment || '-' }}</dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t(receiptGroup + '.gst_payable_by') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ invoiceData.tr_gst_payable_by || '-' }}</dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t(receiptGroup + '.description_goods') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ invoiceData.tr_description_goods || '-' }}</dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t(receiptGroup + '.charged_weight') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ consignmentText('tr_charged_weight') }}</dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t(receiptGroup + '.net_amount') }}</dt>
            <dd class="mt-1 font-medium text-heading">
              <BaseFormatMoney
                v-if="invoiceData.tr_net_amount !== null && invoiceData.tr_net_amount !== undefined"
                :amount="invoiceData.tr_net_amount"
                :currency="documentCurrency"
              />
              <span v-else>-</span>
            </dd>
          </div>
        </dl>
      </BaseCard>

      <!-- Hisabkitabb feature v1 changes — the lorry challan: its lorry
           details, hire and settlement figures. -->
      <BaseCard v-if="isLorryReceipt" class="mt-4">
        <h2 class="mb-4 font-semibold text-section text-heading">
          {{ $t('lorry_receipts.lorry_details') }}
        </h2>
        <dl class="grid grid-cols-2 gap-4 text-sm md:grid-cols-4">
          <div>
            <dt class="text-subtle">{{ $t('lorry_receipts.lorry_no') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ invoiceData.tr_lorry_no || '-' }}</dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t('lorry_receipts.no_of_pages') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ invoiceData.tr_no_of_pages || '-' }}</dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t('lorry_receipts.no_of_packages') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ invoiceData.tr_no_of_packages || '-' }}</dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t('lorry_receipts.regd_at') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ invoiceData.tr_regd_at || '-' }}</dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t('lorry_receipts.received_no_bilties') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ invoiceData.tr_received_no_bilties || '-' }}</dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t('lorry_receipts.lorry_hire_amount') }}</dt>
            <dd class="mt-1 font-medium text-heading">
              <BaseFormatMoney
                v-if="invoiceData.tr_lorry_hire_amount !== null && invoiceData.tr_lorry_hire_amount !== undefined"
                :amount="invoiceData.tr_lorry_hire_amount"
                :currency="documentCurrency"
              />
              <span v-else>-</span>
            </dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t('lorry_receipts.advance_amount') }}</dt>
            <dd class="mt-1 font-medium text-heading">
              <BaseFormatMoney
                v-if="invoiceData.tr_advance_amount !== null && invoiceData.tr_advance_amount !== undefined"
                :amount="invoiceData.tr_advance_amount"
                :currency="documentCurrency"
              />
              <span v-else>-</span>
            </dd>
          </div>
          <div v-if="!(Number(invoiceData.tr_final_amount_paid ?? 0) > 0)">
            <dt class="text-subtle">{{ $t('lorry_receipts.net_amount_payable') }}</dt>
            <dd class="mt-1 font-medium text-heading">
              <BaseFormatMoney
                v-if="invoiceData.tr_net_amount_payable !== null && invoiceData.tr_net_amount_payable !== undefined"
                :amount="invoiceData.tr_net_amount_payable"
                :currency="documentCurrency"
              />
              <span v-else>-</span>
            </dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t('lorry_receipts.final_amount_paid') }}</dt>
            <dd class="mt-1 font-medium text-heading">
              <BaseFormatMoney
                v-if="invoiceData.tr_final_amount_paid !== null && invoiceData.tr_final_amount_paid !== undefined"
                :amount="invoiceData.tr_final_amount_paid"
                :currency="documentCurrency"
              />
              <span v-else>-</span>
            </dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t('lorry_receipts.advance_on') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ invoiceData.tr_advance_on || '-' }}</dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t('lorry_receipts.final_balance_on') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ invoiceData.tr_final_balance_on || '-' }}</dd>
          </div>
          <div>
            <dt class="text-subtle">{{ $t('lorry_receipts.balance_payable_at') }}</dt>
            <dd class="mt-1 font-medium text-heading">{{ invoiceData.tr_balance_payable_at || '-' }}</dd>
          </div>
        </dl>
      </BaseCard>

      <!-- Credit note: link back to the invoice it reverses -->
      <div
        v-if="invoiceData.type === 'CREDIT_NOTE'"
        class="px-4 py-3 text-sm rounded-xl bg-status-red-bg text-status-red"
      >
        <div class="flex flex-wrap items-center gap-2">
          <span class="font-semibold">{{ $t('invoices.credit_note') }}</span>
          <span v-if="invoiceData.related_invoice">
            {{ $t('invoices.original_invoice') }}:
            <router-link
              :to="`/admin/invoices/${invoiceData.related_invoice.id}/view`"
              class="font-medium underline"
            >
              {{ invoiceData.related_invoice.invoice_number }}
            </router-link>
          </span>
        </div>
        <p v-if="invoiceData.credit_reason" class="mt-1 text-xs">
          {{ $t('invoices.credit_note_reason') }}: {{ invoiceData.credit_reason }}
        </p>
      </div>

      <!-- Credited: links to the credit notes that reverse this invoice. A
           partial credit reads softer than a full reversal, since the invoice
           is still live for the remainder. -->
      <div
        v-if="invoiceData.type !== 'CREDIT_NOTE' && isCredited"
        class="flex flex-wrap items-center gap-2 px-4 py-3 text-sm rounded-xl bg-status-yellow-bg text-status-yellow"
      >
        <span class="font-semibold">
          {{ isFullyCredited ? $t('invoices.cancelled') : $t('invoices.partially_credited') }}
        </span>
        <span>
          {{
            isFullyCredited
              ? $t('invoices.cancelled_via_credit_note')
              : $t('invoices.partially_credited_via_credit_notes')
          }}:
          <router-link
            v-for="creditNote in invoiceData.credit_notes"
            :key="creditNote.id"
            :to="`/admin/invoices/${creditNote.id}/view`"
            class="ms-1 font-medium underline"
          >
            {{ creditNote.invoice_number }}
          </router-link>
        </span>
        <span v-if="invoiceData.credited_total" class="font-medium">
          {{ $t('invoices.credited_amount') }}:
          <BaseFormatMoney
            :amount="invoiceData.credited_total"
            :currency="invoiceData.customer?.currency"
          />
        </span>
      </div>

      <BaseCard v-if="invoicePaymentAllocations.length">
        <h2 class="mb-2 font-semibold text-section text-heading">{{ $t('invoices.allocated_payments') }}</h2>
        <div class="divide-y divide-line-light">
          <div v-for="allocation in invoicePaymentAllocations" :key="allocation.id" class="flex items-center justify-between gap-4 py-3 text-sm">
            <div>
              <router-link v-if="allocation.payment" :to="`/admin/payments/${allocation.payment.id}/view`" class="font-medium text-primary-600 hover:text-primary-700">
                {{ allocation.payment.payment_number }}
              </router-link>
              <span v-else class="font-medium text-heading">{{ $t('payments.payment') }}</span>
              <span v-if="allocation.payment?.formatted_payment_date" class="block mt-0.5 text-xs text-muted">{{ allocation.payment.formatted_payment_date }}</span>
            </div>
            <div class="text-end">
              <BaseFormatMoney :amount="allocation.amount + (allocation.tds_amount ?? 0) + (allocation.other_deduction_amount ?? 0)" :currency="invoiceData.customer?.currency" class="font-medium text-heading" />
              <div v-if="allocation.tds_amount || allocation.other_deduction_amount" class="text-xs text-muted">
                Bank: <BaseFormatMoney :amount="allocation.amount" :currency="invoiceData.customer?.currency" />
                <span v-if="allocation.tds_amount"> | TDS: <BaseFormatMoney :amount="allocation.tds_amount" :currency="invoiceData.customer?.currency" /></span>
                <span v-if="allocation.other_deduction_amount"> | Other: <BaseFormatMoney :amount="allocation.other_deduction_amount" :currency="invoiceData.customer?.currency" /></span>
              </div>
            </div>
          </div>
        </div>
      </BaseCard>

      <InvoiceRemindersCard
        v-if="!isReceiptMode"
        :invoice-id="invoiceData.id"
        :invoice-status="`${invoiceData.status}:${invoiceData.paid_status}`"
        :can-send="canSend"
      />

      <ExtensionSlot name="entity" entity="invoice" area="panels" :context="extensionContext" />

      <AuditTimeline
        v-if="invoiceData?.id && (!isReceiptMode || invoiceData.invoice_pdf_url)"
        :endpoint="`/api/v1/invoices/${invoiceData.id}/audit-events`"
      />

      <BasePdfPreview
        ref="pdfPreview"
        :src="shareableLink"
        :title="`${invoiceData.invoice_number}.pdf`"
      />

      <!-- Phones: the next step for this invoice, within thumb reach -->
      <!-- Hisabkitabb feature v1 changes — a receipt is never sent, never
           paid through an allocation and has no PDF yet. -->
      <BaseActionBar>
        <BaseButton
          v-if="invoiceData.status === 'DRAFT' && canSend && canSendDocument"
          variant="primary"
          class="flex-1"
          @click="onSendInvoice"
        >
          <template #left="slotProps">
            <BaseIcon name="PaperAirplaneIcon" :class="slotProps.class" />
          </template>
          {{ $t('invoices.send_invoice') }}
        </BaseButton>
        <BaseButton
          v-else-if="canRecordPayment && (!isReceiptMode || isInvoiceReceipt)"
          variant="primary"
          class="flex-1"
          @click="$router.push(`/admin/payments/${$route.params.id}/create`)"
        >
          <template #left="slotProps">
            <BaseIcon name="BanknotesIcon" :class="slotProps.class" />
          </template>
          {{ $t('invoices.record_payment') }}
        </BaseButton>
        <ExtensionSlot name="entity" entity="invoice" area="actions:detail" :context="extensionContext" />
        <BaseButton v-if="!isReceiptMode || invoiceData.invoice_pdf_url" variant="white" class="flex-1" @click="openPdf">
          <template #left="slotProps">
            <BaseIcon name="ArrowUpOnSquareIcon" :class="slotProps.class" />
          </template>
          {{ $t('pdf.open_pdf') }}
        </BaseButton>
        <InvoiceDropdown
          :row="invoiceData"
          :load-data="refreshInvoiceList"
          :can-edit="canEdit"
          :can-view="canView"
          :can-create="canCreate"
          :can-delete="canDelete"
          :can-send="canSend"
          :can-create-payment="canCreatePayment"
          :can-create-estimate="canCreateEstimate"
        />
      </BaseActionBar>
    </BasePage>

    <!-- The other invoices, beside the one on screen (wide screens only) -->
    <RecordListPane
      ref="listPane"
      :search="searchData.searchText"
      :search-placeholder="sidebarSearchPlaceholder"
      :sort-options="sortOptions"
      :sort-field="searchData.orderByField"
      :ascending="getOrderBy"
      :loading="isLoading"
      :empty="!invoiceList?.length"
      :empty-text="$t('invoices.no_matching_invoices')"
      @update:search="onSearchText"
      @update:sort-field="setSortField"
      @toggle-order="sortData"
    >
      <RecordListItem
        v-for="invoice in (invoiceList ?? []).filter(Boolean)"
        :id="'invoice-' + invoice.id"
        :key="invoice.id"
        :to="recordListPath(invoice)"
        :active="hasActiveUrl(invoice.id)"
        :title="recordListTitle(invoice)"
        :subtitle="recordListSubtitle(invoice)"
        :meta="invoice.formatted_invoice_date"
      >
        <template #badges>
          <BaseInvoiceStatusBadge :status="invoice.status">
            <BaseInvoiceStatusLabel :status="invoice.status" />
          </BaseInvoiceStatusBadge>
          <BaseStatusPill
            v-if="invoice.type !== 'CREDIT_NOTE' && invoice.credited_status === 'FULL'"
            tone="yellow"
          >
            {{ $t('invoices.cancelled') }}
          </BaseStatusPill>
          <BaseStatusPill
            v-else-if="invoice.type !== 'CREDIT_NOTE' && invoice.credited_status === 'PARTIAL'"
            tone="yellow"
          >
            {{ $t('invoices.partially_credited') }}
          </BaseStatusPill>
        </template>
        <template #amount>
          <BaseFormatMoney :amount="invoice.total" :currency="invoice.customer?.currency" />
        </template>
      </RecordListItem>
    </RecordListPane>

    <SendInvoiceModal />
    <CreditNoteModal />
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useInvoiceStore } from '../store'
import InvoiceDropdown from '../components/InvoiceDropdown.vue'
import InvoiceRemindersCard from '../components/InvoiceRemindersCard.vue'
import SendInvoiceModal from '../components/SendInvoiceModal.vue'
import CreditNoteModal from '../components/CreditNoteModal.vue'
import RecordListPane from '@/scripts/components/layout/RecordListPane.vue'
import RecordListItem from '@/scripts/components/layout/RecordListItem.vue'
import BasePdfPreview from '@/scripts/components/base/BasePdfPreview.vue'
import AuditTimeline from '@/scripts/components/AuditTimeline.vue'
import { useBreakpoints } from '@/scripts/composables/use-breakpoints'
import { useUserStore } from '../../../../stores/user.store'
import { useDialogStore } from '../../../../stores/dialog.store'
import { useModalStore } from '../../../../stores/modal.store'
import type { Invoice, InvoicePaymentAllocation } from '../../../../types/domain/invoice'
import { scrollBehavior } from '@/scripts/utils/motion'
import LrChainSummary from '../components/LrChainSummary.vue'
import ExtensionSlot from '@/scripts/extensions/ExtensionSlot.vue'
import { entityContext } from '@/scripts/extensions/records'

interface Props {
  canEdit?: boolean
  canView?: boolean
  canCreate?: boolean
  canDelete?: boolean
  canSend?: boolean
  canCreatePayment?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  canEdit: false,
  canView: false,
  canCreate: false,
  canDelete: false,
  canSend: false,
  canCreatePayment: false,
})

const ABILITIES = {
  EDIT: 'edit-invoice',
  VIEW: 'view-invoice',
  CREATE: 'create-invoice',
  DELETE: 'delete-invoice',
  SEND: 'send-invoice',
  CREATE_PAYMENT: 'create-payment',
} as const

const invoiceStore = useInvoiceStore()
const userStore = useUserStore()
const dialogStore = useDialogStore()
const modalStore = useModalStore()
const { t } = useI18n()
const route = useRoute()

function receiptAbility(action: 'create' | 'edit' | 'view' | 'delete' | 'send'): string | null {
  if (!receiptType.value) return null
  const prefix = receiptType.value === 'INVOICE_RECEIPT'
    ? 'invoice-receipts'
    : receiptType.value === 'LORRY_RECEIPT' ? 'lorry-receipts' : 'lr-receipts'
  if (action === 'send' && receiptType.value !== 'LR_RECEIPT') action = 'edit'
  return `lr-receipts:${action}-${prefix}`
}

const canEdit = computed<boolean>(() => {
  return props.canEdit || userStore.hasAbilities(receiptAbility('edit') ?? ABILITIES.EDIT)
})

const canReviewPod = computed<boolean>(() => userStore.hasAbilities('lr-receipts:review-pod'))
const canManagePod = computed<boolean>(() => userStore.hasAbilities('lr-receipts:manage-pod'))

const canView = computed<boolean>(() => {
  return props.canView || userStore.hasAbilities(receiptAbility('view') ?? ABILITIES.VIEW)
})

const canCreate = computed<boolean>(() => {
  return props.canCreate || userStore.hasAbilities(receiptAbility('create') ?? ABILITIES.CREATE)
})

const canDelete = computed<boolean>(() => {
  return props.canDelete || userStore.hasAbilities(receiptAbility('delete') ?? ABILITIES.DELETE)
})

const canSend = computed<boolean>(() => {
  return props.canSend || userStore.hasAbilities(receiptAbility('send') ?? ABILITIES.SEND)
})

const canCreatePayment = computed<boolean>(() => {
  return (
    props.canCreatePayment || userStore.hasAbilities(ABILITIES.CREATE_PAYMENT)
  )
})

const canCreateEstimate = computed<boolean>(() => {
  return userStore.hasAbilities('create-estimate')
})

const invoiceData = ref<Invoice | null>(null)
const isMarkAsSent = ref<boolean>(false)
const isLoading = ref<boolean>(false)

// Hisabkitabb feature v1 changes — an LR Receipt renders its own labels,
// transport card and actions; keyed off the document, not the route.
// Hisabkitabb feature v1 changes — receipt mode: any of the three receipt
// kinds reuses this view; the document's own type drives the labels and
// which detail card renders.
const RECEIPT_TYPES = ['INVOICE_RECEIPT', 'LR_RECEIPT', 'LORRY_RECEIPT']

const receiptType = computed<string | null>(() => {
  const type = invoiceData.value?.type
  return type && RECEIPT_TYPES.includes(type) ? type : null
})

const isReceiptMode = computed<boolean>(() => receiptType.value !== null)

// Hisabkitabb — an invoice receipt can be sent like an invoice; LR and lorry
// receipts are not sent from here.
const canSendDocument = computed<boolean>(
  () => !isReceiptMode.value || receiptType.value === 'INVOICE_RECEIPT',
)

// Invoice receipts keep the route on each consignment line, not on the
// document, so the card reads the lines when the document field is empty.
const isInvoiceReceipt = computed<boolean>(() => receiptType.value === 'INVOICE_RECEIPT')

function consignmentText(field: 'tr_from_name' | 'tr_to_name' | 'tr_charged_weight' | 'tr_truck_no'): string {
  const documentValue = invoiceData.value?.[field]

  if (documentValue) {
    return documentValue
  }

  const values = [
    ...new Set(
      (invoiceData.value?.items ?? [])
        .map((item) => (item as unknown as Record<string, unknown>)[field])
        .filter((value): value is string => typeof value === 'string' && value !== ''),
    ),
  ]

  return values.length ? values.join(', ') : '-'
}

const isLorryReceipt = computed<boolean>(() => receiptType.value === 'LORRY_RECEIPT')

const receiptGroup = computed<string>(() => {
  if (receiptType.value === 'INVOICE_RECEIPT') return 'invoice_receipts'
  if (receiptType.value === 'LORRY_RECEIPT') return 'lorry_receipts'
  return 'lr_receipts'
})

const receiptBasePath = computed<string>(() => {
  if (receiptType.value === 'INVOICE_RECEIPT') return '/admin/invoice-receipts'
  if (receiptType.value === 'LORRY_RECEIPT') return '/admin/lorry-receipts'
  return '/admin/lr-receipts'
})

// Hisabkitabb feature v1 changes — the sidebar list routes each record by
// its own document kind.
function recordListPath(invoice: Invoice): string {
  if (invoice.type === 'INVOICE_RECEIPT') return `/admin/invoice-receipts/${invoice.id}/view`
  if (invoice.type === 'LORRY_RECEIPT') return `/admin/lorry-receipts/${invoice.id}/view`
  if (invoice.type === 'LR_RECEIPT') return `/admin/lr-receipts/${invoice.id}/view`
  return `/admin/invoices/${invoice.id}/view`
}

const sidebarSearchPlaceholder = computed<string>(() => {
  if (receiptType.value === 'LR_RECEIPT') return t('lr_receipts.search_placeholder')
  if (receiptType.value === 'INVOICE_RECEIPT') return t('invoice_receipts.search_placeholder')
  if (receiptType.value === 'LORRY_RECEIPT') return t('lorry_receipts.search_placeholder')
  return ''
})

const detailDateLabel = computed<string>(() => {
  if (isLorryReceipt.value) return t('lorry_receipts.receipt_date')
  if (receiptType.value === 'LR_RECEIPT') return t('lr_receipts.lr_date')
  return t('invoices.invoice_date')
})

function recordListTitle(invoice: Invoice & Record<string, unknown>): string {
  if (invoice.type === 'LORRY_RECEIPT') {
    const lorryParty = [invoice.tr_paid_to, invoice.tr_broker_name, invoice.tr_owner_name]
      .map((val) => String(val ?? '').trim())
      .find((val) => val.length > 0)
    if (lorryParty) return lorryParty
  }
  return invoice.customer?.name ?? ''
}

function recordListSubtitle(invoice: Invoice & Record<string, unknown>): string {
  const num = invoice.invoice_number ?? ''
  const vehicle = String(invoice.tr_truck_no ?? invoice.tr_lorry_no ?? '').trim()
  return vehicle ? `${num} · ${vehicle}` : num
}

const invoiceList = ref<Invoice[] | null>(null)
const currentPageNumber = ref<number>(1)
const lastPageNumber = ref<number>(1)
const listPane = ref<InstanceType<typeof RecordListPane> | null>(null)
const invoiceListSection = computed<HTMLElement | null>(() => listPane.value?.listEl ?? null)

interface SearchData {
  orderBy: string | null
  orderByField: string | null
  searchText: string | null
}

const searchData = reactive<SearchData>({
  orderBy: null,
  orderByField: null,
  searchText: null,
})

const pageTitle = computed<string>(() => invoiceData.value?.invoice_number ?? '')

const { isPhone } = useBreakpoints()
const pdfPreview = ref<InstanceType<typeof BasePdfPreview> | null>(null)

const documentCurrency = computed(() => invoiceData.value?.currency ?? invoiceData.value?.customer?.currency ?? null)

/** Module actions and panels on this page; see registerEntityAction / registerEntityPanel. */
const extensionContext = entityContext('invoice', 'detail', () => invoiceData.value, () => loadInvoice())

// Payment can be recorded once the invoice has gone out and money is still owed
const canRecordPayment = computed<boolean>(() => {
  const invoice = invoiceData.value

  return (
    canCreatePayment.value &&
    !!invoice &&
    (invoice.status === 'SENT' || invoice.status === 'VIEWED') &&
    invoice.due_amount > 0
  )
})

const sortOptions = computed(() => [
  { value: 'invoice_date', label: t('reports.invoices.invoice_date') },
  { value: 'due_date', label: t('invoices.due_date') },
  { value: 'invoice_number', label: t('invoices.invoice_number') },
])

function setSortField(field: string): void {
  searchData.orderByField = field
  onSearched()
}

function openPdf(): void {
  pdfPreview.value?.openPdf()
}

// credited_status is only emitted where the creditNotes relation was loaded,
// so fall back to the relation itself rather than hiding the banner outright.
const isCredited = computed<boolean>(() => {
  const status = invoiceData.value?.credited_status

  if (status) {
    return status !== 'NONE'
  }

  return !!invoiceData.value?.credit_notes?.length
})

const isFullyCredited = computed<boolean>(() => {
  return invoiceData.value?.credited_status !== 'PARTIAL'
})

const invoicePaymentAllocations = computed<InvoicePaymentAllocation[]>(() => invoiceData.value?.payment_allocations ?? [])

const getOrderBy = computed<boolean>(() => {
  return searchData.orderBy === 'asc' || searchData.orderBy === null
})

const shareableLink = computed<string>(() => {
  return `/invoices/pdf/${invoiceData.value?.unique_hash ?? ''}`
})

// Any view route reuses this page: invoices, invoice receipts, LR and lorry
// receipts. Clicking another document in the side list changes only the id.
watch(
  () => route.params.id,
  (id) => {
    if (id && String(route.name ?? '').endsWith('.view')) {
      // The side list is rebuilt for this document's type: rows loaded for
      // another kind (say invoices, when opened from the lorry list) must go.
      loadInvoice().finally(() => refreshInvoiceList())
    }
  },
)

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
      isMarkAsSent.value = false
      await invoiceStore.markAsSent({
        id: invoiceData.value!.id,
        status: 'SENT',
      })
      invoiceData.value!.status = 'SENT' as Invoice['status']
      isMarkAsSent.value = true
      isMarkAsSent.value = false
    }
  })
}

function onSendInvoice(): void {
  modalStore.openModal({
    title: t('invoices.send_invoice'),
    componentName: 'SendInvoiceModal',
    id: invoiceData.value!.id,
    data: invoiceData.value,
    refreshData: () => loadInvoice(),
  })
}

function hasActiveUrl(id: number): boolean {
  return Number(route.params.id) === id
}

let listRequestSeq = 0

async function loadInvoices(
  pageNumber?: number,
  fromScrollListener = false,
  resetList = false,
): Promise<void> {
  if (isLoading.value && !resetList) return

  const requestSeq = ++listRequestSeq
  const params: Record<string, unknown> = {}

  const trimmedSearch = searchData.searchText?.trim() ?? ''
  if (trimmedSearch !== '') {
    params.search = trimmedSearch
  }
  if (searchData.orderBy != null) {
    params.orderBy = searchData.orderBy
  }
  if (searchData.orderByField != null) {
    params.orderByField = searchData.orderByField
  }

  isLoading.value = true
  const response = await invoiceStore.fetchInvoices({
    // Hisabkitabb feature v1 changes — a receipt's sidebar lists its own
    // kind only.
    type: receiptType.value ?? undefined,
    page: pageNumber,
    ...params,
  } as never).catch(() => null)

  if (requestSeq !== listRequestSeq) return
  isLoading.value = false

  // A failed page is skipped, and the next scroll or search tries again
  if (!response) return

  if (resetList) {
    invoiceList.value = [...response.data.data]
  } else {
    invoiceList.value = [...(invoiceList.value ?? []), ...response.data.data]
  }

  currentPageNumber.value = pageNumber ?? 1
  lastPageNumber.value = response.data.meta.last_page

  const invoiceFound = invoiceList.value.find(
    (inv) => inv.id === Number(route.params.id),
  )

  if (
    !fromScrollListener &&
    !invoiceFound &&
    currentPageNumber.value < lastPageNumber.value &&
    Object.keys(params).length === 0
  ) {
    loadInvoices(++currentPageNumber.value)
  }

  if (invoiceFound && !fromScrollListener) {
    setTimeout(() => scrollToInvoice(), 500)
  }
}

function scrollToInvoice(): void {
  const el = document.getElementById(`invoice-${route.params.id}`)
  const list = invoiceListSection.value
  if (el && list) {
    // Scroll the list pane alone; scrollIntoView would also move the page
    list.scrollTo({ top: el.offsetTop - list.offsetTop - 8, behavior: scrollBehavior() })
    el.classList.add('shake')
    addScrollListener()
  }
}

function addScrollListener(): void {
  invoiceListSection.value?.addEventListener('scroll', (ev) => {
    const target = ev.target as HTMLElement
    if (
      target.scrollTop > 0 &&
      target.scrollTop + target.clientHeight > target.scrollHeight - 200
    ) {
      if (currentPageNumber.value < lastPageNumber.value) {
        loadInvoices(++currentPageNumber.value, true)
      }
    }
  })
}

async function loadInvoice(): Promise<void> {
  const response = await invoiceStore.fetchInvoice(Number(route.params.id))
  if (response.data) {
    invoiceData.value = { ...response.data.data } as Invoice
  }
}

let searchTimeout: ReturnType<typeof setTimeout> | null = null

function onSearchText(value: string): void {
  searchData.searchText = value
  onSearched()
}

function onSearched(): void {
  if (searchTimeout) clearTimeout(searchTimeout)
  searchTimeout = setTimeout(() => {
    void loadInvoices(1, false, true)
  }, 500)
}

// Reset-and-refetch the sidebar list from page 1. Used after actions that
// change which invoices exist or their status (e.g. creating a credit
// note), since `loadInvoices()` alone only appends (it's built for
// infinite-scroll pagination) and would duplicate already-loaded rows.
function refreshInvoiceList(): void {
  void loadInvoices(1, false, true)
}

function sortData(): void {
  if (searchData.orderBy === 'asc') {
    searchData.orderBy = 'desc'
  } else {
    searchData.orderBy = 'asc'
  }
  onSearched()
}

// Initialize — the sidebar list needs the document's type, so it loads once
// the invoice has arrived. Loading both at once sent no type and listed no receipts.
loadInvoice().finally(() => loadInvoices())
</script>
