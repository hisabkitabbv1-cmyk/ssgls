<template>
  <!-- Hisabkitabb feature v1 changes — the Related Documents page of one LR
       receipt: the invoice receipts that bill it, the lorry receipts that carry
       it with their bills and payments, and the proof of delivery. Read-only
       except the proof of delivery. -->
  <BasePage>
    <BasePageHeader
      :title="$t('lr_receipts.related_documents')"
      :subtitle="data?.lr.number ?? ''"
      :help="$t('lr_receipts.related_documents_help')"
    >
      <BaseBreadcrumb :back-to="dispatchBoardPath" :back-label="$t('lr_receipts.dispatch_board')">
        <BaseBreadcrumbItem :title="$t('lr_receipts.dispatch_board')" to="/admin/modules/lr-receipts/dispatch-board" />
        <BaseBreadcrumbItem :title="data?.lr.number ?? ''" />
        <BaseBreadcrumbItem :title="$t('lr_receipts.related_documents')" />
      </BaseBreadcrumb>

      <template #actions>
        <BaseButton v-if="canEdit" variant="white" @click="openEditor">
          {{ $t('general.edit') }}
        </BaseButton>
      </template>
    </BasePageHeader>

    <BaseContentPlaceholders v-if="loading && !data">
      <BaseContentPlaceholdersBox class="h-32 w-full" />
    </BaseContentPlaceholders>

    <template v-if="data">
      <BaseStatStrip :columns="4">
        <BaseStat :label="$t('lr_receipts.route')">
          {{ data.lr.from || '-' }} → {{ data.lr.to || '-' }}
        </BaseStat>
        <BaseStat :label="$t('lr_receipts.consignor')">{{ data.lr.consignor || '-' }}</BaseStat>
        <BaseStat :label="$t('lr_receipts.consignee')">{{ data.lr.consignee || '-' }}</BaseStat>
        <BaseStat :label="$t('lr_receipts.pod_status')" emphasis>
          {{ data.pod.files.length ? $t('lr_receipts.pod_received') : $t('lr_receipts.pod_missing') }}
        </BaseStat>
      </BaseStatStrip>

      <div class="grid items-start gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
          <!-- Invoice receipts: who is billed for this LR -->
          <BaseCard container-class="p-4 md:p-5">
            <div class="mb-3 flex items-center justify-between gap-3">
              <h2 class="font-semibold text-section text-heading">
                {{ $t('lr_receipts.billed_to_customer') }}
              </h2>
              <BaseButton v-if="!data.invoice_receipts.length && canCreateInvoiceReceipt" size="sm" variant="white" @click="openCreate('/admin/invoice-receipts/create')">
                {{ $t('lr_receipts.create_invoice_receipt') }}
              </BaseButton>
            </div>

            <p v-if="!data.invoice_receipts.length" class="text-sm text-muted">
              {{ $t('lr_receipts.not_billed_yet') }}
            </p>

            <div
              v-for="receipt in data.invoice_receipts"
              :key="receipt.id"
              class="border-t border-line-default py-3 first:border-t-0"
            >
              <div class="flex flex-wrap items-center justify-between gap-2">
                <LrChainLink
                  v-if="data.capabilities.view_invoice_receipts"
                  :path="`/admin/invoice-receipts/${receipt.id}/view`"
                  :label="receipt.number"
                  :query="returnQuery"
                />
                <span v-else class="font-medium text-heading">{{ receipt.number }}</span>
                <BaseInvoiceStatusBadge :status="receipt.status">
                  <BaseInvoiceStatusLabel :status="receipt.status" />
                </BaseInvoiceStatusBadge>
              </div>
              <p class="mt-1 text-sm text-muted">
                {{ receipt.customer || '-' }} · {{ receipt.date }}
              </p>

              <div v-if="receipt.consignment" class="mt-3 rounded-lg bg-surface-secondary p-3">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-subtle">
                  {{ $t('lr_receipts.this_lr_consignment') }}
                </h3>
                <dl class="mt-1 divide-y divide-line-light">
                  <LrDetailField :label="$t('lr_receipts.consignment_number')" :value="receipt.consignment.consignment_no" />
                  <LrDetailField :label="$t('invoice_receipts.rate')" :amount="receipt.consignment.rate" :currency="lrCurrency" />
                  <LrDetailField :label="$t('invoice_receipts.other_charge')" :amount="receipt.consignment.other_charge" :currency="lrCurrency" />
                  <LrDetailField :label="$t('invoice_receipts.lr_charge')" :amount="receipt.consignment.lr_charge" :currency="lrCurrency" />
                  <LrDetailField :label="$t('invoice_receipts.dd_charge')" :amount="receipt.consignment.dd_charge" :currency="lrCurrency" />
                  <LrDetailField :label="$t('lr_receipts.this_lr_billed_amount')" :amount="receipt.consignment.amount" :currency="lrCurrency" />
                </dl>
              </div>

              <div v-if="data.capabilities.view_revenue" class="mt-3 border-t border-line-light pt-2">
                <p class="text-xs font-semibold uppercase tracking-wide text-subtle">{{ $t('lr_receipts.whole_invoice_receipt') }}</p>
                <dl>
                  <LrDetailField :label="$t('lr_receipts.receipt_total')" :amount="receipt.total" :currency="lrCurrency" />
                  <LrDetailField :label="$t('lr_receipts.receipt_balance')" :amount="receipt.due_amount" :currency="lrCurrency" />
                </dl>
              </div>
              <ul v-if="data.capabilities.view_revenue && receipt.payments.length" class="mt-2 space-y-1 text-sm">
                <li
                  v-for="(payment, index) in receipt.payments"
                  :key="`${receipt.id}-${index}`"
                  class="flex justify-between gap-3"
                >
                  <LrChainLink
                    v-if="payment.id"
                    :path="`/admin/payments/${payment.id}/view`"
                    :label="payment.number ?? '-'"
                    :query="returnQuery"
                  />
                  <span v-else>-</span>
                  <span class="text-muted">
                    {{ payment.date }}
                    <BaseFormatMoney :amount="payment.amount" :currency="lrCurrency" />
                  </span>
                </li>
              </ul>
            </div>
          </BaseCard>

          <!-- Lorry receipts: who carries it, what is owed to the owner -->
          <BaseCard container-class="p-4 md:p-5">
            <div class="mb-3 flex items-center justify-between gap-3">
              <h2 class="font-semibold text-section text-heading">
                {{ $t('lr_receipts.carried_by_lorry') }}
              </h2>
              <BaseButton v-if="!data.lorry_receipts.length && canCreateLorryReceipt" size="sm" variant="white" @click="openCreate('/admin/lorry-receipts/create')">
                {{ $t('lr_receipts.create_lorry_receipt') }}
              </BaseButton>
            </div>

            <p v-if="!data.lorry_receipts.length" class="text-sm text-muted">
              {{ $t('lr_receipts.not_on_lorry_yet') }}
            </p>

            <div
              v-for="lorry in data.lorry_receipts"
              :key="lorry.id"
              class="border-t border-line-default py-3 first:border-t-0"
            >
              <div class="flex flex-wrap items-center justify-between gap-2">
                <LrChainLink
                  v-if="data.capabilities.view_lorry_receipts"
                  :path="`/admin/lorry-receipts/${lorry.id}/view`"
                  :label="lorry.number"
                  :query="returnQuery"
                />
                <span v-else class="font-medium text-heading">{{ lorry.number }}</span>
                <span class="text-sm text-muted">{{ lorry.lorry_no || '-' }} · {{ lorry.date }}</span>
              </div>

              <div v-if="lorry.hire_particulars && lorry.final_payment_details" class="mt-4 space-y-4">
                <div class="rounded-lg bg-surface-secondary p-3">
                  <p class="text-xs font-semibold uppercase tracking-wide text-subtle">{{ $t('lr_receipts.supplier_cost') }}</p>
                  <p class="mt-1 text-xl font-semibold text-heading"><BaseFormatMoney :amount="lorry.supplier_cost" :currency="lrCurrency" /></p>
                  <p class="text-xs text-muted">{{ $t('lr_receipts.supplier_cost_explanation') }}</p>
                </div>

                <section>
                  <h3 class="font-medium text-heading">{{ $t('lr_receipts.section_c_hire_particulars') }}</h3>
                  <dl class="mt-1 divide-y divide-line-light">
                    <LrDetailField :label="$t('lorry_receipts.paid_to')" :value="lorry.hire_particulars.paid_to" />
                    <LrDetailField v-if="lorry.hire_particulars.lorry_hire_amount !== 0" :label="$t('lorry_receipts.lorry_hire_amount')" :amount="lorry.hire_particulars.lorry_hire_amount" :currency="lrCurrency" />
                    <LrDetailField v-if="lorry.hire_particulars.other_charges_amount !== 0" :label="$t('lorry_receipts.add_other_charges')" :amount="lorry.hire_particulars.other_charges_amount" :currency="lrCurrency" />
                    <LrDetailField :label="$t('lorry_receipts.advance_payment_method')" :value="lorry.hire_particulars.advance_payment_method" />
                    <LrDetailField :label="$t('lorry_receipts.advance_on')" :value="lorry.hire_particulars.advance_on" />
                    <LrDetailField :label="$t('lorry_receipts.bank')" :value="lorry.hire_particulars.advance_bank" />
                    <LrDetailField v-if="lorry.hire_particulars.advance_amount !== 0" :label="$t('lorry_receipts.advance_amount')" :amount="lorry.hire_particulars.advance_amount" :currency="lrCurrency" />
                    <LrDetailField v-if="lorry.hire_particulars.balance_remaining !== 0" :label="$t('lorry_receipts.balance_remaining')" :amount="lorry.hire_particulars.balance_remaining" :currency="lrCurrency" />
                    <LrDetailField :label="$t('lorry_receipts.loaded_by')" :value="lorry.hire_particulars.loaded_by" />
                  </dl>
                </section>

                <section>
                  <h3 class="font-medium text-heading">{{ $t('lr_receipts.section_e_final_payment') }}</h3>
                  <dl class="mt-1 divide-y divide-line-light">
                    <LrDetailField :label="$t('lorry_receipts.final_paid_to')" :value="lorry.final_payment_details.final_paid_to" />
                    <LrDetailField v-if="lorry.final_payment_details.detention_amount !== 0" :label="$t('lorry_receipts.add_detention_rs')" :amount="lorry.final_payment_details.detention_amount" :currency="lrCurrency" />
                    <LrDetailField v-if="lorry.final_payment_details.extra_hire_amount !== 0" :label="$t('lorry_receipts.extra_hire_amount')" :amount="lorry.final_payment_details.extra_hire_amount" :currency="lrCurrency" />
                    <LrDetailField v-if="lorry.final_payment_details.final_other_amount !== 0" :label="$t('lorry_receipts.final_other_amount')" :amount="lorry.final_payment_details.final_other_amount" :currency="lrCurrency" />
                    <LrDetailField v-if="lorry.final_payment_details.less_advance_other_branch_amount !== 0" :label="$t('lorry_receipts.less_advance_other_branch')" :amount="lorry.final_payment_details.less_advance_other_branch_amount" :currency="lrCurrency" />
                    <LrDetailField v-if="lorry.final_payment_details.less_deduction_claims_amount !== 0" :label="$t('lorry_receipts.less_deduction_claims')" :amount="lorry.final_payment_details.less_deduction_claims_amount" :currency="lrCurrency" />
                    <LrDetailField :label="$t('lorry_receipts.final_balance_paid_at')" :value="lorry.final_payment_details.final_balance_paid_at" />
                    <LrDetailField :label="$t('lorry_receipts.final_balance_on')" :value="lorry.final_payment_details.final_balance_on" />
                    <LrDetailField :label="$t('lorry_receipts.final_payment_method')" :value="lorry.final_payment_details.final_payment_method" />
                    <LrDetailField :label="$t('lorry_receipts.final_bank')" :value="lorry.final_payment_details.final_bank" />
                    <LrDetailField v-if="lorry.final_payment_details.final_amount_paid !== 0" :label="$t('lorry_receipts.final_amount_paid')" :amount="lorry.final_payment_details.final_amount_paid" :currency="lrCurrency" />
                    <LrDetailField v-if="lorry.final_payment_details.net_amount_payable !== 0" :label="$t('lorry_receipts.net_amount_payable')" :amount="lorry.final_payment_details.net_amount_payable" :currency="lrCurrency" />
                  </dl>
                </section>
              </div>
            </div>
          </BaseCard>

          <BaseCard
            v-if="data.capabilities.view_profitability && data.lorry_receipts.some(lorry => lorry.trip_analysis)"
            container-class="p-4 md:p-5"
          >
            <h2 class="mb-3 font-semibold text-section text-heading">{{ $t('lr_receipts.trip_analysis') }}</h2>
            <div
              v-for="lorry in data.lorry_receipts.filter(lorry => lorry.trip_analysis)"
              :key="`analysis-${lorry.id}`"
              class="border-t border-line-default py-4 first:border-t-0 first:pt-0"
            >
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <p class="font-medium text-heading">{{ lorry.number }}<span v-if="lorry.lorry_no"> · {{ lorry.lorry_no }}</span></p>
                  <p class="mt-1 text-xs text-muted">{{ $t('lr_receipts.trip_lrs', { count: lorry.trip_analysis!.lr_count }) }}</p>
                </div>
                <span class="rounded-full px-2.5 py-1 text-xs font-medium" :class="tripStatusClass(lorry.trip_analysis!.status)">
                  {{ $t(`lr_receipts.trip_results.${lorry.trip_analysis!.status}`) }}
                </span>
              </div>
              <dl class="mt-3 grid gap-x-5 sm:grid-cols-2">
                <LrDetailField :label="$t('lr_receipts.trip_customer_billing')" :amount="lorry.trip_analysis!.customer_billing" :currency="lrCurrency" />
                <LrDetailField :label="$t('lr_receipts.supplier_cost')" :amount="lorry.trip_analysis!.supplier_cost" :currency="lrCurrency" />
                <LrDetailField :label="$t('lr_receipts.trip_result')" :amount="lorry.trip_analysis!.result" :currency="lrCurrency" />
                <LrDetailField :label="$t('lr_receipts.profit_margin')" :value="formatMargin(lorry.trip_analysis!.margin_percent)" />
              </dl>
              <p class="mt-3 text-xs text-muted">{{ $t('lr_receipts.trip_analysis_explanation') }}</p>
            </div>
          </BaseCard>
        </div>

        <div class="space-y-5">
          <LrPodCard
            :invoice-id="data.lr.id"
            :files="data.pod.files"
            :required="data.pod.required"
            :can-edit="data.capabilities.manage_pod"
            :can-review="data.capabilities.review_pod"
            @changed="load"
            @error="showError"
          />

          <BaseCard container-class="p-4 md:p-5">
            <h2 class="mb-3 font-semibold text-section text-heading">{{ $t('lr_receipts.dispatch_follow_up') }}</h2>
            <section v-if="data.contacts.length" class="mb-5 border-b border-line-light pb-5" aria-labelledby="lr-follow-up-contacts">
              <h3 id="lr-follow-up-contacts" class="text-sm font-medium text-heading">{{ $t('lr_receipts.people_to_contact') }}</h3>
              <div class="mt-3 space-y-3">
                <article
                  v-for="(contact, index) in data.contacts"
                  :key="`${contact.role}-${contact.lorry_receipt?.id ?? 'lr'}-${index}`"
                  class="rounded-md bg-surface-secondary p-3"
                >
                  <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                      <p class="text-xs font-medium uppercase tracking-wide text-muted">{{ $t(`lr_receipts.contact_roles.${contact.role}`) }}</p>
                      <p v-if="contact.name" class="mt-1 break-words text-sm font-medium text-heading">{{ contact.name }}</p>
                      <p v-if="contact.lorry_receipt" class="mt-1 text-xs text-subtle">
                        {{ contact.lorry_receipt.number }}<span v-if="contact.lorry_receipt.lorry_no"> · {{ contact.lorry_receipt.lorry_no }}</span>
                      </p>
                    </div>
                    <a
                      v-if="callHref(contact.phone)"
                      :href="callHref(contact.phone)!"
                      :aria-label="callLabel(contact)"
                      class="shrink-0 rounded-md border border-line-default px-3 py-1.5 text-xs font-medium text-primary-600 md:hidden"
                    >
                      {{ $t('lr_receipts.call') }}
                    </a>
                  </div>
                  <p v-if="contact.phone" class="mt-1 break-words text-sm text-body">
                    <span class="text-muted">{{ $t('lr_receipts.mobile') }}:</span> {{ contact.phone }}
                  </p>
                </article>
              </div>
            </section>
            <form class="space-y-3" @submit.prevent="saveFollowUp">
              <label class="block text-sm text-muted">
                {{ $t('lr_receipts.assigned_to') }}
                <select v-model="followForm.assigned_to" :disabled="!data.capabilities.manage_dispatch" class="mt-1 w-full rounded-md">
                  <option :value="null">{{ $t('lr_receipts.unassigned') }}</option>
                  <option v-for="assignee in data.dispatch.assignees" :key="assignee.id" :value="assignee.id">{{ assignee.name }}</option>
                </select>
              </label>
              <label class="block text-sm text-muted">
                {{ $t('lr_receipts.follow_up_due_date') }}
                <input v-model="followForm.due_date" type="date" :disabled="!data.capabilities.manage_dispatch" class="mt-1 w-full rounded-md" />
              </label>
              <label class="block text-sm text-muted">
                {{ $t('lr_receipts.follow_up_notes') }}
                <textarea v-model="followForm.notes" rows="3" :disabled="!data.capabilities.manage_dispatch" class="mt-1 w-full rounded-md" />
              </label>
              <label class="flex items-center gap-2 text-sm text-body">
                <input v-model="followForm.resolved" type="checkbox" :disabled="!data.capabilities.manage_dispatch" />
                {{ $t('lr_receipts.follow_up_resolved') }}
              </label>
              <BaseButton v-if="data.capabilities.manage_dispatch" type="submit" :loading="savingFollowUp">
                {{ $t('general.save') }}
              </BaseButton>
            </form>
          </BaseCard>
        </div>
      </div>

      <BaseCard container-class="mt-5 p-4 md:p-5">
        <h2 class="mb-4 font-semibold text-section text-heading">{{ $t('lr_receipts.dispatch_timeline') }}</h2>
        <p v-if="!data.dispatch.timeline.length" class="text-sm text-muted">{{ $t('lr_receipts.no_timeline') }}</p>
        <ol v-else class="space-y-4 border-l border-line-default pl-4">
          <li v-for="event in data.dispatch.timeline" :key="event.id" class="relative">
            <span class="absolute -left-[21px] top-1.5 size-2 rounded-full bg-primary-500" />
            <p class="text-sm font-medium text-heading">{{ event.from_status || $t('lr_receipts.created') }} → {{ event.to_status }}</p>
            <p class="text-sm text-muted">{{ event.changed_at }}</p>
            <p class="text-xs text-subtle">{{ event.actor || $t('lr_receipts.system') }} · {{ event.source }}</p>
          </li>
        </ol>
      </BaseCard>
    </template>
  </BasePage>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import { invoiceService } from '@/scripts/api/services/invoice.service'
import { client } from '@/scripts/api/client'
import { useUserStore } from '@/scripts/stores/user.store'
import { useNotificationStore } from '@/scripts/stores/notification.store'
import {
  handleApiError,
  getErrorTranslationKey,
} from '@/scripts/utils/error-handling'
import type { Currency } from '@/scripts/types/domain/currency'
import type { LrFollowUpContact, LrRelatedDocuments, LrTripAnalysisStatus } from '@/scripts/types/domain/lr-documents'
import LrPodCard from '../components/LrPodCard.vue'
import LrChainLink from '../components/LrChainLink.vue'
import LrDetailField from '../components/LrDetailField.vue'
import { lrReturnQuery } from '@/scripts/utils/lr-return'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const user = useUserStore()
const notificationStore = useNotificationStore()

const id = Number(route.params.id)
const data = ref<LrRelatedDocuments | null>(null)
const lrCurrency = ref<Currency | undefined>(undefined)
const loading = ref<boolean>(false)
const savingFollowUp = ref<boolean>(false)
const followForm = reactive({
  assigned_to: null as number | null,
  due_date: null as string | null,
  notes: null as string | null,
  resolved: false,
})

// The context every chain link carries, so each document can return here.
const returnQuery = computed(() =>
  data.value ? lrReturnQuery({ id: data.value.lr.id, number: data.value.lr.number }) : {},
)
const canEdit = computed<boolean>(() => user.hasAbilities('lr-receipts:edit-lr-receipts'))
const dispatchBoardPath = '/admin/modules/lr-receipts/dispatch-board'
function openCreate(path: string): void {
  router.push({ path, query: { prefill_lr: String(id), ...returnQuery.value } })
}
function openEditor(): void {
  router.push({ path: `/admin/lr-receipts/${id}/edit`, query: returnQuery.value })
}
const canCreateInvoiceReceipt = computed<boolean>(() => user.hasAbilities('lr-receipts:create-invoice-receipts'))
const canCreateLorryReceipt = computed<boolean>(() => user.hasAbilities('lr-receipts:create-lorry-receipts'))

async function load(): Promise<void> {
  loading.value = true

  try {
    const documents = await invoiceService.relatedDocuments(id)

    data.value = documents.data
    lrCurrency.value = documents.data.currency ?? undefined
    Object.assign(followForm, {
      assigned_to: documents.data.dispatch.follow_up?.assigned_to ?? null,
      due_date: documents.data.dispatch.follow_up?.due_date ?? null,
      notes: documents.data.dispatch.follow_up?.notes ?? null,
      resolved: !!documents.data.dispatch.follow_up?.resolved_at,
    })
  } catch (err) {
    showError(err)
  } finally {
    loading.value = false
  }
}

async function saveFollowUp(): Promise<void> {
  savingFollowUp.value = true
  try {
    await client.put(`/api/v1/lr-dispatch/lrs/${id}/follow-up`, followForm)
    await load()
  } catch (err) {
    showError(err)
  } finally {
    savingFollowUp.value = false
  }
}

function tripStatusClass(status: LrTripAnalysisStatus): string {
  return ({
    profit: 'bg-alert-success-bg text-alert-success-text',
    loss: 'bg-alert-error-bg text-alert-error-text',
    break_even: 'bg-alert-info-bg text-alert-info-text',
  } as Record<LrTripAnalysisStatus, string>)[status]
}

function formatMargin(value: number | null): string {
  if (value === null) return '—'
  return `${new Intl.NumberFormat(undefined, { maximumFractionDigits: 2 }).format(value)}%`
}

function callHref(phone: string | null): string | null {
  if (!phone) return null
  const normalized = phone.replace(/[^\d+]/g, '')
  return /\d/.test(normalized) ? `tel:${normalized}` : null
}

function callLabel(contact: LrFollowUpContact): string {
  return t('lr_receipts.call_person', {
    name: contact.name || t(`lr_receipts.contact_roles.${contact.role}`),
  })
}

function showError(err: unknown): void {
  const normalized = handleApiError(err)
  const translationKey = getErrorTranslationKey(normalized.message)

  notificationStore.showNotification({
    type: 'error',
    message: translationKey ? t(translationKey) : normalized.message,
  })
}

onMounted(load)
</script>
