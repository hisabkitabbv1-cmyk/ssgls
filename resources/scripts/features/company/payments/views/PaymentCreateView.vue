<template>
  <BasePage class="relative payment-create">
    <form class="flex flex-col gap-4 md:gap-5" @submit.prevent="submitPaymentData">
      <!-- On phones Save moves to the bottom bar, still submitting this form -->
      <BasePageHeader :help="$t('page_help.payments')" :title="pageTitle" phone-actions="bar">
        <BaseLrReturnBreadcrumb :title="pageTitle">
          <BaseBreadcrumb>
            <BaseBreadcrumbItem :title="$t('general.home')" to="/admin/dashboard" />
            <BaseBreadcrumbItem :title="$t('payments.payment', 2)" to="/admin/payments" />
            <BaseBreadcrumbItem :title="pageTitle" to="#" active />
          </BaseBreadcrumb>
        </BaseLrReturnBreadcrumb>

        <template #actions>
          <BaseButton :loading="isSaving" :disabled="isSaving" :content-loading="isLoadingContent" variant="primary" type="submit">
            <template #left="slotProps">
              <BaseIcon v-if="!isSaving" name="ArrowDownOnSquareIcon" :class="slotProps.class" />
            </template>
            {{ isEdit ? $t('payments.update_payment') : $t('payments.save_payment') }}
          </BaseButton>
        </template>
      </BasePageHeader>

      <BaseCard container-class="p-4 md:p-5">
        <BaseInputGrid>
          <BaseInputGroup :label="$t('payments.date')" :content-loading="isLoadingContent" required>
            <BaseDatePicker v-model="paymentStore.currentPayment.payment_date" :content-loading="isLoadingContent" :calendar-button="true" calendar-button-icon="calendar" />
          </BaseInputGroup>

          <BaseInputGroup :label="$t('payments.payment_number')" :content-loading="isLoadingContent" required>
            <BaseInput v-model="paymentStore.currentPayment.payment_number" :content-loading="isLoadingContent" />
          </BaseInputGroup>

          <BaseInputGroup :label="$t('payments.customer')" :content-loading="isLoadingContent" required>
            <BaseCustomerSelectInput
              v-if="!isLoadingContent"
              v-model="paymentStore.currentPayment.customer_id"
              :selected-customer="paymentStore.currentPayment.customer"
              :content-loading="isLoadingContent"
              :placeholder="$t('customers.select_a_customer')"
              show-action
              @update:model-value="onManualCustomerSelect"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="tdsEnabled ? 'Total Settled' : $t('payments.amount')" :content-loading="isLoadingContent" required>
            <!-- HisabKitab feature — upstream keeps the amount editable; the
                 Transport side derives it from the settled rows. -->
            <BaseMoney
              v-if="!tdsEnabled"
              :key="String(paymentStore.currentPayment.currency)"
              v-model="amount"
              :currency="paymentStore.currentPayment.currency"
              :content-loading="isLoadingContent"
            />
            <BaseMoney
              v-else
              :key="paymentStore.currentPayment.currency_id ?? 'default'"
              :model-value="displayTopAmount"
              :currency="paymentStore.currentPayment.currency"
              :content-loading="isLoadingContent"
              input-class="font-base block w-full md:text-sm tabular border-line-light bg-surface-secondary text-heading rounded-lg cursor-not-allowed"
              disabled
            />
          </BaseInputGroup>

          <ExchangeRateConverter
            :store="exchangeRateStore"
            store-prop="currentPayment"
            :v="{ exchange_rate: { $error: false, $errors: [], $touch: () => {} } }"
            :is-loading="isLoadingContent"
            :is-edit="isEdit"
            :customer-currency="paymentStore.currentPayment.currency_id"
          />

          <BaseInputGroup :content-loading="isLoadingContent" :label="$t('payments.payment_mode')">
            <BaseMultiselect
              v-model="paymentStore.currentPayment.payment_method_id"
              :content-loading="isLoadingContent"
              label="name"
              value-prop="id"
              track-by="name"
              :options="paymentStore.paymentModes"
              :placeholder="$t('payments.select_payment_mode')"
              searchable
            />
          </BaseInputGroup>

          <!-- Custom fields join the form's own grid rather than forming a
               band of their own; they are attributes like the rest. -->
          <CustomFieldInput
            v-for="field in customFields"
            :key="field.id"
            :custom-field-scope="customFieldValidationScope"
            :field="field"
          />
        </BaseInputGrid>

        <section class="pt-5 mt-5 border-t border-line-light">
          <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <div>
              <h2 class="font-semibold text-section text-heading">{{ $t('payments.allocations') }}</h2>
              <p class="mt-1 text-sm text-muted">{{ $t('payments.allocations_description') }}</p>
            </div>
            <div class="flex gap-2">
              <BaseButton
                v-if="!tdsEnabled"
                type="button"
                size="sm"
                variant="primary-outline"
                :disabled="!eligibleInvoices.length || !amount"
                @click="allocateOldestFirst"
              >
                {{ $t('payments.allocate_oldest_first') }}
              </BaseButton>
              <BaseButton type="button" size="sm" variant="primary-outline" :disabled="!paymentStore.currentPayment.customer_id || !availableInvoices(0).length" @click="addAllocation">
                <template #left="slotProps"><BaseIcon name="PlusIcon" :class="slotProps.class" /></template>
                {{ $t('payments.add_allocation') }}
              </BaseButton>
            </div>
          </div>

          <div v-if="!paymentStore.currentPayment.customer_id" class="p-4 text-sm rounded-lg bg-surface-secondary text-muted">
            {{ $t('payments.select_customer_to_allocate') }}
          </div>

          <!-- Nothing open to apply it to: say so rather than offer buttons that do nothing -->
          <div v-else-if="!paymentStore.currentPayment.allocations.length" class="p-4 text-sm rounded-lg bg-surface-secondary text-muted" role="status">
            {{ !isLoadingInvoices && !eligibleInvoices.length ? $t('payments.no_open_invoices') : $t('payments.no_allocations') }}
          </div>

          <div v-else class="space-y-3">
            <!-- HisabKitab feature — upstream's row: invoice, amount, remove.
                 The Transport side adds TDS and the settled/balance columns. -->
            <template v-if="!tdsEnabled">
              <div v-for="(allocation, index) in paymentStore.currentPayment.allocations" :key="`${allocation.invoice_id}-${index}`" class="grid items-end gap-3 p-3 rounded-lg bg-surface-secondary md:grid-cols-[minmax(0,1fr)_12rem_auto]">
                <BaseInputGroup :label="$t('payments.invoice')">
                  <BaseMultiselect
                    v-model="allocation.invoice_id"
                    value-prop="id"
                    track-by="invoice_number"
                    label="invoice_number"
                    :options="availableInvoices(allocation.invoice_id)"
                    :loading="isLoadingInvoices"
                    :placeholder="$t('invoices.select_invoice')"
                  />
                </BaseInputGroup>
                <BaseInputGroup :label="$t('payments.amount')">
                  <BaseMoney :model-value="allocation.amount / 100" :currency="paymentStore.currentPayment.currency" @update:model-value="setAllocationAmount(index, $event)" />
                </BaseInputGroup>
                <div class="justify-self-end">
                  <BaseButton type="button" size="sm" variant="gray" :aria-label="$t('payments.remove_allocation')" @click="removeAllocation(index)">
                    <BaseIcon name="TrashIcon" />
                  </BaseButton>
                </div>
              </div>
            </template>
            <template v-else>
              <div v-for="(allocation, index) in paymentStore.currentPayment.allocations" :key="`${allocation.invoice_id}-${index}`" class="grid items-start gap-3 p-3 rounded-lg bg-surface-secondary md:grid-cols-[minmax(0,1.5fr)_10rem_10rem_10rem_9rem_auto]">
              <BaseInputGroup :label="$t('payments.invoice')">
                <BaseMultiselect
                  v-model="allocation.invoice_id"
                  value-prop="id"
                  track-by="invoice_number"
                  label="display_label"
                  :options="availableInvoices(allocation.invoice_id)"
                  :loading="isLoadingInvoices"
                  :placeholder="$t('invoices.select_invoice')"
                  searchable
                  @update:model-value="onInvoiceSelect(index, $event)"
                />
              </BaseInputGroup>
              <BaseInputGroup label="Bank Received">
                <BaseMoney :model-value="allocation.amount / 100" :currency="paymentStore.currentPayment.currency" @update:model-value="setAllocationAmount(index, $event)" />
              </BaseInputGroup>
              <BaseInputGroup label="TDS Deducted">
                <BaseMoney :model-value="(allocation.tds_amount ?? 0) / 100" :currency="paymentStore.currentPayment.currency" @update:model-value="setAllocationTds(index, $event)" />
              </BaseInputGroup>
              <BaseInputGroup label="Other Deduction">
                <BaseMoney :model-value="(allocation.other_deduction_amount ?? 0) / 100" :currency="paymentStore.currentPayment.currency" @update:model-value="setAllocationOtherDeduction(index, $event)" />
              </BaseInputGroup>
              <div class="flex flex-col justify-start">
                <span class="block text-sm font-medium text-heading mb-1">Total Settled</span>
                <div class="flex flex-col justify-center min-h-[38px]">
                  <span class="text-sm font-semibold text-heading whitespace-nowrap">
                    <BaseFormatMoney :amount="allocationSettlement(allocation)" :currency="paymentStore.currentPayment.currency" />
                  </span>
                  <span class="text-xs text-muted whitespace-nowrap">
                    Bal: <BaseFormatMoney :amount="Math.max(0, rowInvoiceDue(allocation.invoice_id) - allocationSettlement(allocation))" :currency="paymentStore.currentPayment.currency" />
                  </span>
                </div>
              </div>
              <div class="justify-self-end md:mt-6">
                <BaseButton type="button" size="sm" variant="gray" :aria-label="$t('payments.remove_allocation')" @click="removeAllocation(index)">
                  <BaseIcon name="TrashIcon" />
                </BaseButton>
              </div>
            </div>
            </template>
          </div>

          <!-- HisabKitab feature — upstream's footer on the vanilla side. -->
          <div v-if="!tdsEnabled" class="flex flex-wrap justify-end gap-x-8 gap-y-2 pt-4 mt-4 text-sm border-t border-line-light">
            <span class="text-muted">{{ $t('payments.allocated') }}: <BaseFormatMoney :amount="allocatedAmount" :currency="paymentStore.currentPayment.currency" /></span>
            <span :class="unallocatedAmount < 0 ? 'text-status-red' : 'text-heading'">{{ $t('payments.unapplied_credit') }}: <BaseFormatMoney :amount="Math.max(unallocatedAmount, 0)" :currency="paymentStore.currentPayment.currency" /></span>
          </div>
          <div v-else class="flex flex-wrap justify-between items-center gap-x-8 gap-y-2 pt-4 mt-4 text-sm border-t border-line-light">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs md:text-sm text-muted">
              <span>Invoices Total: <strong class="text-heading"><BaseFormatMoney :amount="selectedInvoicesTotal" :currency="paymentStore.currentPayment.currency" /></strong></span>
              <span>| Bank: <strong class="text-heading"><BaseFormatMoney :amount="totalAllocatedBank" :currency="paymentStore.currentPayment.currency" /></strong></span>
              <span v-if="totalAllocatedTds">| TDS: <strong class="text-primary-600"><BaseFormatMoney :amount="totalAllocatedTds" :currency="paymentStore.currentPayment.currency" /></strong></span>
              <span>| Other Deduction: <strong class="text-primary-600"><BaseFormatMoney :amount="totalAllocatedOtherDeduction" :currency="paymentStore.currentPayment.currency" /></strong></span>
              <span>| Total Settled: <strong class="text-emerald-600 dark:text-emerald-400 font-semibold"><BaseFormatMoney :amount="allocatedAmount" :currency="paymentStore.currentPayment.currency" /></strong></span>
            </div>
            <div class="flex items-center gap-6">
              <span class="text-muted">
                Remaining Due:
                <strong class="text-heading">
                  <BaseFormatMoney :amount="Math.max(selectedInvoicesTotal - allocatedAmount, 0)" :currency="paymentStore.currentPayment.currency" />
                </strong>
              </span>
            </div>
          </div>
        </section>

        <BaseInputGroup :label="$t('estimates.notes')" class="mt-5">
          <BaseCustomInput v-model="paymentStore.currentPayment.notes" :content-loading="isLoadingContent" :fields="paymentFields" />
        </BaseInputGroup>
      </BaseCard>
    </form>
  </BasePage>
</template>

<script setup lang="ts">
// HisabKitab feature — this file carries HisabKitab changes.
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { usePaymentStore } from '../store'
import CustomFieldInput from '@/scripts/features/shared/custom-fields/CustomFieldInput.vue'
import { useCustomFields } from '@/scripts/features/shared/custom-fields/use-custom-fields'
import { useCompanyStore } from '../../../../stores/company.store'
import { useNotificationStore } from '../../../../stores/notification.store'
import { handleApiError, getErrorTranslationKey } from '../../../../utils/error-handling'
import { invoiceService } from '../../../../api/services/invoice.service'
import { customerService } from '../../../../api/services/customer.service'
import { ExchangeRateConverter } from '../../../shared/document-form'
import { lrReceiptsEnabled } from '../../../../utils/modules'
import type { Invoice } from '../../../../types/domain/invoice'
import { readTripReturn, tripReturnQuery } from '@/scripts/utils/lr-return'

const route = useRoute()
const router = useRouter()
const tripReturn = computed(() => readTripReturn(route.query))
const { t } = useI18n()
const customFieldValidationScope = 'customFields'

const paymentStore = usePaymentStore()
const exchangeRateStore = paymentStore as unknown as Record<string, unknown> & { showExchangeRate: boolean }
const companyStore = useCompanyStore()
const notificationStore = useNotificationStore()

const isSaving = ref(false)
const isLoadingInvoices = ref(false)
const invoiceList = ref<Invoice[]>([])
const paymentFields = ref(['customer', 'company', 'customerCustom', 'payment', 'paymentCustom'])

function rowInvoiceDue(invoiceId: number): number {
  const invoice = invoiceList.value.find((inv) => inv.id === invoiceId)
  return invoice ? Number(invoice.due_amount || 0) : 0
}

function allocationSettlement(allocation: { amount: number; tds_amount?: number; other_deduction_amount?: number }): number {
  return allocation.amount + (allocation.tds_amount ?? 0) + (allocation.other_deduction_amount ?? 0)
}
// HisabKitab feature — TDS and the derived-amount flow are Transport-side
// only; a company on the vanilla (Invoice) side gets upstream's payments
// screen byte for byte.
const tdsEnabled = lrReceiptsEnabled()

// Upstream's editable top amount, used on the vanilla side.
const amount = computed<number>({
  get: () => paymentStore.currentPayment.amount / 100,
  set: (value) => { paymentStore.currentPayment.amount = Math.round(value * 100) },
})

const unallocatedAmount = computed(() => paymentStore.currentPayment.amount - allocatedAmount.value)


const totalAllocatedBank = computed(() =>
  paymentStore.currentPayment.allocations.reduce((total, allocation) => total + (allocation.amount || 0), 0),
)

const totalAllocatedTds = computed(() =>
  paymentStore.currentPayment.allocations.reduce((total, allocation) => total + (allocation.tds_amount || 0), 0),
)

const totalAllocatedOtherDeduction = computed(() =>
  paymentStore.currentPayment.allocations.reduce((total, allocation) => total + (allocation.other_deduction_amount || 0), 0),
)

const allocatedAmount = computed(() => totalAllocatedBank.value + totalAllocatedTds.value + totalAllocatedOtherDeduction.value)

const selectedInvoicesTotal = computed(() =>
  paymentStore.currentPayment.allocations.reduce(
    (total, allocation) => total + (allocation.invoice_id ? rowInvoiceDue(allocation.invoice_id) : 0),
    0,
  ),
)

const displayTopAmount = computed<number>(() => {
  if (isEdit.value) {
    return paymentStore.currentPayment.amount / 100
  }
  return allocatedAmount.value / 100
})

function syncPaymentAmountFromAllocations(): void {
  if (!isEdit.value) {
    paymentStore.currentPayment.amount = allocatedAmount.value
  }
}

const isLoadingContent = computed(() => paymentStore.isFetchingInitialData)
const isEdit = computed(() => route.name === 'payments.edit')

const customFields = useCustomFields({
  store: paymentStore,
  storeProp: 'currentPayment',
  type: 'Payment',
  isEdit: () => isEdit.value,
})
const pageTitle = computed(() => isEdit.value ? t('payments.edit_payment') : t('payments.new_payment'))

paymentStore.resetCurrentPayment()

if (route.query.customer) paymentStore.currentPayment.customer_id = Number(route.query.customer)

paymentStore.fetchPaymentInitialData(
  isEdit.value,
  { id: isEdit.value ? String(route.params.id) : undefined },
  companyStore.selectedCompanyCurrency ?? undefined,
)

if ((route.params.id || route.query.invoice_id) && !isEdit.value) void setInvoiceFromUrl()

watch(
  () => paymentStore.currentPayment.customer_id,
  (customerId, previousCustomerId) => {
    if (!customerId) return
    if (previousCustomerId && customerId !== previousCustomerId) paymentStore.currentPayment.allocations = []
    void onCustomerChange(customerId)
  },
  { immediate: true },
)

async function setInvoiceFromUrl(): Promise<void> {
  try {
    const invoice = (await invoiceService.get(Number(route.query.invoice_id || route.params.id))).data
    if (!invoiceList.value.some((inv) => inv.id === invoice.id)) {
      invoiceList.value = [...invoiceList.value, invoice]
    }
    paymentStore.currentPayment.customer_id = invoice.customer_id
    if (tdsEnabled) {
      paymentStore.currentPayment.allocations = [{
        invoice_id: invoice.id,
        amount: 0,
        tds_amount: 0,
        other_deduction_amount: 0,
      }]
      syncPaymentAmountFromAllocations()
    } else {
      // Upstream: pre-allocate the full due amount.
      paymentStore.currentPayment.allocations = [{ invoice_id: invoice.id, amount: invoice.due_amount }]
      if (paymentStore.currentPayment.amount === 0) paymentStore.currentPayment.amount = invoice.due_amount
    }
  } catch {
    // The normal form remains usable if the originating invoice no longer exists.
  }
}

async function onCustomerChange(customerId: number): Promise<void> {
  isLoadingInvoices.value = true
  try {
    // HisabKitab feature — only the Transport side pools invoice receipts
    // into the payable list; upstream lists the plain invoices.
    const [plainResponse, receiptResponse, customerResponse] = await Promise.all([
      invoiceService.list({ customer_id: customerId, limit: 'all' } as never),
      ...(tdsEnabled
        ? [invoiceService.list({ customer_id: customerId, type: 'INVOICE_RECEIPT', limit: 'all' } as never)]
        : [Promise.resolve({ data: [] } as never)]),
      customerService.get(customerId),
    ])
    const combined = new Map<number, Invoice>()
    for (const inv of [...(plainResponse.data as unknown as Invoice[]), ...(receiptResponse.data as unknown as Invoice[])]) {
      combined.set(inv.id, inv)
    }
    for (const existing of invoiceList.value) {
      if (existing.customer_id === customerId && !combined.has(existing.id)) {
        combined.set(existing.id, existing)
      }
    }
    invoiceList.value = Array.from(combined.values())
    const customer = customerResponse.data
    paymentStore.currentPayment.customer = customer
    paymentStore.currentPayment.selectedCustomer = customer
    if (customer.currency) {
      paymentStore.currentPayment.currency = customer.currency
      paymentStore.currentPayment.currency_id = customer.currency.id
    }
  } catch {
    invoiceList.value = []
  } finally {
    isLoadingInvoices.value = false
  }
}

function availableInvoices(selectedInvoiceId: number): Array<Invoice & { display_label: string }> {
  const chosenInvoiceIds = paymentStore.currentPayment.allocations
    .map(({ invoice_id }) => invoice_id)
    .filter((id) => id !== selectedInvoiceId)
  return invoiceList.value
    .filter((invoice) => isEligibleInvoice(invoice) || (selectedInvoiceId > 0 && invoice.id === selectedInvoiceId))
    .filter((invoice) => !chosenInvoiceIds.includes(invoice.id))
    .map((invoice) => {
      const dueFormatted = (invoice.due_amount / 100).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      })
      const symbol = invoice.currency?.symbol ?? '₹'
      return {
        ...invoice,
        display_label: `${invoice.invoice_number} (Due: ${symbol}${dueFormatted})`,
      }
    })
}

// Invoices this payment can still be applied to
const eligibleInvoices = computed<Invoice[]>(() => invoiceList.value.filter(isEligibleInvoice))

function isEligibleInvoice(invoice: Invoice): boolean {
  // HisabKitab feature — upstream pays plain invoices only; the Transport
  // side also accepts invoice receipts.
  return tdsEnabled
    ? (invoice.type === 'INVOICE' || invoice.type === 'INVOICE_RECEIPT') && invoice.status !== 'DRAFT' && invoice.due_amount > 0
    : invoice.type === 'INVOICE' && invoice.status !== 'DRAFT' && invoice.due_amount > 0
}

function onManualCustomerSelect(): void {
  paymentStore.currentPayment.allocations = []
  paymentStore.currentPayment.amount = 0
  paymentStore.currentPayment.tds_amount = 0
  paymentStore.currentPayment.other_deduction_amount = 0
  const params: Record<string, unknown> = { userId: paymentStore.currentPayment.customer_id }
  if (route.params.id) params.model_id = route.params.id
  void paymentStore.getNextNumber(params, true)
}

function onInvoiceSelect(index: number, invoiceId: number | null): void {
  const allocation = paymentStore.currentPayment.allocations[index]
  if (!allocation || !invoiceId) return

  allocation.amount = 0
  allocation.tds_amount = 0
  allocation.other_deduction_amount = 0
  syncPaymentAmountFromAllocations()
}

function addAllocation(): void {
  const firstInvoice = availableInvoices(0)[0]
  if (firstInvoice) {
    paymentStore.currentPayment.allocations.push({
      invoice_id: firstInvoice.id,
      amount: 0,
      ...(tdsEnabled ? { tds_amount: 0, other_deduction_amount: 0 } : {}),
    })
    if (tdsEnabled) syncPaymentAmountFromAllocations()
  }
}

function removeAllocation(index: number): void {
  paymentStore.currentPayment.allocations.splice(index, 1)
  if (tdsEnabled) syncPaymentAmountFromAllocations()
}

function setAllocationAmount(index: number, value: number): void {
  const allocation = paymentStore.currentPayment.allocations[index]
  if (!allocation) return

  allocation.amount = Math.max(0, Math.round(value * 100))
  if (tdsEnabled) syncPaymentAmountFromAllocations()
}

function setAllocationTds(index: number, value: number): void {
  const allocation = paymentStore.currentPayment.allocations[index]
  if (!allocation) return

  const newTdsPaise = Math.max(0, Math.round(value * 100))
  const maxSettled = rowInvoiceDue(allocation.invoice_id)

  // If Amount (Bank) was filled with full invoice amount, subtract deductions so Total Settled stays capped at due_amount.
  if (!isEdit.value && maxSettled > 0 && allocation.amount > 0 && allocation.amount + newTdsPaise + (allocation.other_deduction_amount ?? 0) > maxSettled) {
    allocation.amount = Math.max(0, maxSettled - newTdsPaise - (allocation.other_deduction_amount ?? 0))
  }

  allocation.tds_amount = newTdsPaise
  syncPaymentAmountFromAllocations()
}

function setAllocationOtherDeduction(index: number, value: number): void {
  const allocation = paymentStore.currentPayment.allocations[index]
  if (!allocation) return

  const newOtherDeductionPaise = Math.max(0, Math.round(value * 100))
  const maxSettled = rowInvoiceDue(allocation.invoice_id)

  if (!isEdit.value && maxSettled > 0 && allocation.amount > 0 && allocation.amount + (allocation.tds_amount ?? 0) + newOtherDeductionPaise > maxSettled) {
    allocation.amount = Math.max(0, maxSettled - (allocation.tds_amount ?? 0) - newOtherDeductionPaise)
  }

  allocation.other_deduction_amount = newOtherDeductionPaise
  syncPaymentAmountFromAllocations()
}
// Upstream's "allocate oldest first" — vanilla side only.
function allocateOldestFirst(): void {
  let remaining = paymentStore.currentPayment.amount
  const allocations: Array<{ invoice_id: number; amount: number }> = []
  for (const invoice of [...invoiceList.value]
    .filter(isEligibleInvoice)
    .sort((a, b) => (a.due_date ?? '9999-12-31').localeCompare(b.due_date ?? '9999-12-31') || a.id - b.id)) {
    if (remaining <= 0) break
    const allocated = Math.min(remaining, invoice.due_amount)
    allocations.push({ invoice_id: invoice.id, amount: allocated })
    remaining -= allocated
  }
  paymentStore.currentPayment.allocations = allocations
}


async function submitPaymentData(): Promise<void> {
  const current = paymentStore.currentPayment

  // HisabKitab feature — upstream's submission path, byte for byte.
  if (!tdsEnabled) {
    if (unallocatedAmount.value < 0) {
      notificationStore.showNotification({ type: 'error', message: t('payments.allocation_exceeds_amount') })
      return
    }

    isSaving.value = true
    const data = {
      ...(isEdit.value ? { id: current.id } : {}),
      payment_date: current.payment_date,
      payment_number: current.payment_number,
      customer_id: current.customer_id,
      amount: current.amount,
      payment_method_id: current.payment_method_id,
      notes: current.notes,
      currency_id: current.currency_id,
      exchange_rate: current.exchange_rate,
      customFields: current.customFields,
      fields: current.fields,
      allocations: current.allocations.filter(({ invoice_id, amount }) => invoice_id && amount > 0),
    }

    try {
      const response = await (isEdit.value ? paymentStore.updatePayment(data) : paymentStore.addPayment(data))
      await router.push({
        path: `/admin/payments/${response.data.data.id}/view`,
        query: tripReturn.value ? tripReturnQuery(tripReturn.value) : {},
      })
    } catch (error) {
      const normalized = handleApiError(error)
      const translationKey = getErrorTranslationKey(normalized.message)
      notificationStore.showNotification({ type: 'error', message: translationKey ? t(translationKey) : normalized.message })
    } finally {
      isSaving.value = false
    }
    return
  }

  const totalSettled = allocatedAmount.value
  if (!isEdit.value && totalSettled <= 0) {
    notificationStore.showNotification({ type: 'error', message: t('general.check_highlighted_fields') })
    return
  }

  const exceedsInvoiceDue = !isEdit.value && paymentStore.currentPayment.allocations.some((allocation) => {
    const due = rowInvoiceDue(allocation.invoice_id)
    return due > 0 && allocationSettlement(allocation) > due
  })
  if (exceedsInvoiceDue) {
    notificationStore.showNotification({ type: 'error', message: t('payments.allocation_exceeds_amount') })
    return
  }

  isSaving.value = true
  const data = {
    ...(isEdit.value ? { id: current.id } : {}),
    payment_date: current.payment_date,
    payment_number: current.payment_number,
    customer_id: current.customer_id,
    amount: isEdit.value ? Math.max(current.amount, totalSettled) : totalSettled,
    tds_amount: totalAllocatedTds.value,
    other_deduction_amount: totalAllocatedOtherDeduction.value,
    payment_method_id: current.payment_method_id,
    notes: current.notes,
    currency_id: current.currency_id,
    exchange_rate: current.exchange_rate,
    customFields: current.customFields,
    fields: current.fields,
    allocations: current.allocations
      .filter(({ invoice_id, amount, tds_amount, other_deduction_amount }) => invoice_id && (amount > 0 || (tds_amount ?? 0) > 0 || (other_deduction_amount ?? 0) > 0))
      .map(({ invoice_id, amount, tds_amount, other_deduction_amount }) => ({
        invoice_id,
        amount,
        tds_amount: tds_amount ?? 0,
        other_deduction_amount: other_deduction_amount ?? 0,
      })),
  }

  try {
    const response = await (isEdit.value ? paymentStore.updatePayment(data) : paymentStore.addPayment(data))
    await router.push({
      path: `/admin/payments/${response.data.data.id}/view`,
      query: tripReturn.value ? tripReturnQuery(tripReturn.value) : {},
    })
  } catch (error) {
    const normalized = handleApiError(error)
    const translationKey = getErrorTranslationKey(normalized.message)
    notificationStore.showNotification({ type: 'error', message: translationKey ? t(translationKey) : normalized.message })
  } finally {
    isSaving.value = false
  }
}

onBeforeUnmount(() => {
  paymentStore.resetCurrentPayment()
  invoiceList.value = []
})
</script>
