<template>
  <div class="flex min-h-full">
    <!--
      The customer's other payments (wide screens only). The portal publishes
      no top inset, so the pane is sized below its fixed header here.
    -->

    <BasePage class="min-w-0">
      <BasePageHeader :title="pageTitle">
        <BaseBreadcrumb>
          <BaseBreadcrumbItem
            :title="$t('payments.payment', 2)"
            :to="`/${store.companySlug}/customer/payments`"
          />
        </BaseBreadcrumb>

        <template #actions>
          <BaseButton
            :disabled="isSendingEmail"
            variant="white"
            tag="a"
            download
            :href="downloadLink"
          >
            <template #left="slotProps">
              <BaseIcon name="ArrowDownTrayIcon" :class="slotProps.class" />
            </template>
            {{ $t('general.download') }}
          </BaseButton>
        </template>
      </BasePageHeader>

      <!-- What the receipt says, without opening it -->
      <BaseStatStrip v-if="currentPayment" :columns="allocatedInvoices.length ? 4 : 3">
        <BaseStat :label="$t('payments.amount')" emphasis>
          <BaseFormatMoney :amount="currentPayment.amount" :currency="currentPayment.currency" />
          <div v-if="store.transportMode && (currentPayment.tds_amount || currentPayment.other_deduction_amount)" class="text-xs font-normal text-muted mt-0.5">
            Bank: <BaseFormatMoney
              :amount="currentPayment.bank_amount"
              :currency="currentPayment.currency"
            />
            <span v-if="currentPayment.tds_amount"> | TDS: <BaseFormatMoney :amount="currentPayment.tds_amount" :currency="currentPayment.currency" /></span>
            <span v-if="currentPayment.other_deduction_amount"> | Other: <BaseFormatMoney :amount="currentPayment.other_deduction_amount" :currency="currentPayment.currency" /></span>
          </div>
        </BaseStat>
        <BaseStat :label="$t('payments.date')">
          {{ currentPayment.formatted_payment_date }}
        </BaseStat>
        <BaseStat :label="$t('payments.payment_mode')">
          {{ currentPayment.payment_method?.name || '-' }}
        </BaseStat>
        <BaseStat v-if="allocatedInvoices.length" :label="$t('payments.invoice')" wide>
          <template v-for="(inv, index) in allocatedInvoices" :key="inv.id">
            <span v-if="index > 0">, </span>
            <router-link
              :to="`/${store.companySlug}/customer/invoices/${inv.id}/view`"
              class="hover:text-primary-600"
            >
              {{ inv.invoice_number }}
            </router-link>
          </template>
        </BaseStat>
      </BaseStatStrip>

      <BaseCard v-if="store.transportMode && currentPayment">
        <h2 class="mb-3 font-semibold text-section text-heading">Payment Details</h2>
        <div v-if="paymentAllocations.length" class="overflow-x-auto">
          <table class="w-full min-w-[900px] border-collapse text-sm">
            <thead>
              <tr class="border-b border-line-light text-left text-xs font-medium uppercase tracking-wide text-muted">
                <th scope="col" class="px-3 py-2 whitespace-nowrap">Date</th>
                <th scope="col" class="px-3 py-2 whitespace-nowrap">Invoice No</th>
                <th scope="col" class="px-3 py-2 text-right whitespace-nowrap">Invoice Amount</th>
                <th scope="col" class="px-3 py-2 text-right whitespace-nowrap">Amount Received (Bank)</th>
                <th scope="col" class="px-3 py-2 text-right whitespace-nowrap">TDS Deduction</th>
                <th scope="col" class="px-3 py-2 text-right whitespace-nowrap">Other Deductions</th>
                <th scope="col" class="px-3 py-2 text-right whitespace-nowrap">Due Amount</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-line-light">
              <tr v-for="allocation in paymentAllocations" :key="allocation.id ?? allocation.invoice_id">
                <td class="px-3 py-3 whitespace-nowrap text-body">{{ currentPayment.formatted_payment_date }}</td>
                <td class="px-3 py-3 whitespace-nowrap">
                  <router-link
                    v-if="allocation.invoice"
                    :to="`/${store.companySlug}/customer/invoices/${allocation.invoice.id}/view`"
                    class="font-medium text-primary-600 hover:text-primary-700"
                  >
                    {{ allocation.invoice.invoice_number }}
                  </router-link>
                  <span v-else>-</span>
                </td>
                <td class="px-3 py-3 text-right whitespace-nowrap text-heading">
                  <BaseFormatMoney
                    :amount="allocation.invoice?.total ?? 0"
                    :currency="allocation.invoice?.currency ?? currentPayment.currency"
                  />
                </td>
                <td class="px-3 py-3 text-right whitespace-nowrap text-heading">
                  <BaseFormatMoney :amount="allocation.amount" :currency="currentPayment.currency" />
                </td>
                <td class="px-3 py-3 text-right whitespace-nowrap text-heading">
                  <BaseFormatMoney :amount="allocation.tds_amount ?? 0" :currency="currentPayment.currency" />
                </td>
                <td class="px-3 py-3 text-right whitespace-nowrap text-heading">
                  <BaseFormatMoney :amount="allocation.other_deduction_amount ?? 0" :currency="currentPayment.currency" />
                </td>
                <td class="px-3 py-3 text-right whitespace-nowrap font-medium text-heading">
                  <BaseFormatMoney
                    :amount="allocation.invoice?.due_amount ?? 0"
                    :currency="allocation.invoice?.currency ?? currentPayment.currency"
                  />
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-else class="py-2 text-sm text-muted">{{ $t('payments.no_allocations') }}</p>
      </BaseCard>

      <BasePdfPreview
        :src="shareableLink"
        :title="currentPayment ? `${currentPayment.payment_number}.pdf` : ''"
      />
    </BasePage>

    <RecordListPane
      ref="listPane"
      class="!h-[calc(100dvh-5.5rem)]"
      :search="searchData.payment_number"
      :sort-options="sortOptions"
      :sort-field="searchData.orderByField"
      :ascending="isAscending"
      :empty="!store.payments.length"
      :empty-text="$t('payments.no_matching_payments')"
      @update:search="onSearchText"
      @update:sort-field="setSortField"
      @toggle-order="sortData"
    >
      <RecordListItem
        v-for="pmt in store.payments"
        :id="'payment-' + pmt.id"
        :key="pmt.id"
        :to="`/${store.companySlug}/customer/payments/${pmt.id}/view`"
        :active="hasActiveUrl(pmt.id)"
        :title="pmt.payment_number"
        :meta="pmt.formatted_payment_date"
      >
        <template #amount>
          <BaseFormatMoney :amount="pmt.amount" :currency="pmt.currency" />
          <div v-if="store.transportMode && (pmt.tds_amount || pmt.other_deduction_amount)" class="text-[11px] text-muted">
            Bank: <BaseFormatMoney
              :amount="pmt.bank_amount"
              :currency="pmt.currency"
            />
            <span v-if="pmt.tds_amount"> | TDS: <BaseFormatMoney :amount="pmt.tds_amount" :currency="pmt.currency" /></span>
            <span v-if="pmt.other_deduction_amount"> | Other: <BaseFormatMoney :amount="pmt.other_deduction_amount" :currency="pmt.currency" /></span>
          </div>
        </template>
      </RecordListItem>
    </RecordListPane>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import { useDebounceFn } from '@vueuse/core'
import { useCustomerPortalStore } from '../store'
import RecordListPane from '@/scripts/components/layout/RecordListPane.vue'
import RecordListItem from '@/scripts/components/layout/RecordListItem.vue'
import type { Payment, PaymentAllocation } from '../../../types/domain/payment'
import type { Invoice } from '../../../types/domain/invoice'
import { scrollBehavior } from '@/scripts/utils/motion'

const store = useCustomerPortalStore()
const route = useRoute()
const { t } = useI18n()

const payment = ref<Partial<Payment>>({})
const isSendingEmail = ref<boolean>(false)
const listPane = ref<InstanceType<typeof RecordListPane> | null>(null)

const searchData = reactive<{
  orderBy: string
  orderByField: string
  payment_number: string
}>({
  orderBy: '',
  orderByField: '',
  payment_number: '',
})

const pageTitle = computed<string>(() => {
  return store.selectedViewPayment?.payment_number ?? ''
})

const currentPayment = computed<Payment | null>(() => store.selectedViewPayment)

const paymentAllocations = computed<PaymentAllocation[]>(() => currentPayment.value?.allocations ?? [])

// The invoices this payment settles, if it was allocated to any
const allocatedInvoices = computed<Invoice[]>(() => {
  return paymentAllocations.value
    .map((allocation) => allocation.invoice)
    .filter((inv): inv is Invoice => !!inv)
})

const sortOptions = computed(() => [
  { value: 'invoice_number', label: t('invoices.title') },
  { value: 'payment_date', label: t('payments.date') },
  { value: 'payment_number', label: t('payments.payment_number') },
])

const isAscending = computed<boolean>(() => {
  return searchData.orderBy === 'asc' || !searchData.orderBy
})

const shareableLink = computed<string | false>(() => {
  return payment.value.unique_hash
    ? `/payments/pdf/${payment.value.unique_hash}`
    : false
})

const downloadLink = computed<string>(() => {
  return `/payments/pdf/${payment.value.unique_hash ?? ''}`
})

watch(() => route.params.id, () => {
  loadPayment()
})

onMounted(() => {
  loadPayments()
  loadPayment()
})

function hasActiveUrl(id: number): boolean {
  return Number(route.params.id) === id
}

async function loadPayments(): Promise<void> {
  await store.fetchPayments({ limit: 'all' })
  setTimeout(() => scrollToPayment(), 500)
}

async function loadPayment(): Promise<void> {
  const id = route.params.id
  if (!id) return
  const response = await store.fetchViewPayment(id as string)
  if (response.data?.data) {
    payment.value = response.data.data
  }
}

function scrollToPayment(): void {
  const el = document.getElementById(`payment-${route.params.id}`)
  const list = listPane.value?.listEl
  if (el && list) {
    // Scroll the list pane alone; scrollIntoView would also move the page
    list.scrollTo({ top: el.offsetTop - list.offsetTop - 8, behavior: scrollBehavior() })
    el.classList.add('shake')
  }
}

async function onSearch(): Promise<void> {
  const params: Record<string, string> = {}
  if (searchData.payment_number) params.payment_number = searchData.payment_number
  if (searchData.orderBy) params.orderBy = searchData.orderBy
  if (searchData.orderByField) params.orderByField = searchData.orderByField
  await store.searchPayments(params)
}

const onSearchDebounced = useDebounceFn(onSearch, 500)

function onSearchText(value: string): void {
  searchData.payment_number = value
  onSearchDebounced()
}

function setSortField(field: string): void {
  searchData.orderByField = field
  onSearchDebounced()
}

function sortData(): void {
  searchData.orderBy = searchData.orderBy === 'asc' ? 'desc' : 'asc'
  onSearch()
}
</script>
