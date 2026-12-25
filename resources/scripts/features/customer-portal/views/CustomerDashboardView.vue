<template>
  <BasePage>
    <h1 class="sr-only">{{ $t('navigation.dashboard') }}</h1>

    <!-- Stats Cards -->
    <div class="grid gap-6 sm:grid-cols-2 xl:gap-8" :class="store.transportMode ? 'lg:grid-cols-5' : 'lg:grid-cols-4'">
      <router-link
        :to="{ name: 'customer-portal.invoices' }"
        class="p-6 bg-surface border border-line-default rounded-lg hover:shadow-md transition-shadow"
      >
        <p class="text-sm font-medium text-muted">
          {{ $t('dashboard.cards.due_amount') }}
        </p>
        <div class="mt-2 text-2xl font-semibold text-heading">
          <BaseContentPlaceholdersText
            v-if="!store.getDashboardDataLoaded"
            :lines="1"
            class="w-24"
          />
          <BaseFormatMoney
            v-else
            :amount="store.totalDueAmount"
            :currency="store.currency"
          />
        </div>
      </router-link>

      <router-link
        :to="{ name: 'customer-portal.invoices' }"
        class="p-6 bg-surface border border-line-default rounded-lg hover:shadow-md transition-shadow"
      >
        <p class="text-sm font-medium text-muted">
          {{ store.transportMode
            ? $t('invoice_receipts.receipt', store.invoiceCount <= 1 ? 1 : 2)
            : (store.invoiceCount <= 1 ? $t('dashboard.cards.invoices', 1) : $t('dashboard.cards.invoices', 2))
          }}
        </p>
        <div class="mt-2 text-2xl font-semibold text-heading">
          <BaseContentPlaceholdersText
            v-if="!store.getDashboardDataLoaded"
            :lines="1"
            class="w-16"
          />
          <span v-else>{{ store.invoiceCount }}</span>
        </div>
      </router-link>

      <router-link
        :to="{ name: 'customer-portal.estimates' }"
        class="p-6 bg-surface border border-line-default rounded-lg hover:shadow-md transition-shadow"
      >
        <p class="text-sm font-medium text-muted">
          {{ store.transportMode
            ? $t('quotations.quotation', store.estimateCount <= 1 ? 1 : 2)
            : (store.estimateCount <= 1 ? $t('dashboard.cards.estimates', 1) : $t('dashboard.cards.estimates', 2))
          }}
        </p>
        <div class="mt-2 text-2xl font-semibold text-heading">
          <BaseContentPlaceholdersText
            v-if="!store.getDashboardDataLoaded"
            :lines="1"
            class="w-16"
          />
          <span v-else>{{ store.estimateCount }}</span>
        </div>
      </router-link>

      <router-link
        v-if="store.transportMode"
        :to="{ name: 'customer-portal.lr-receipts' }"
        class="p-6 bg-surface border border-line-default rounded-lg hover:shadow-md transition-shadow"
      >
        <p class="text-sm font-medium text-muted">
          {{ $t('lr_receipts.receipt', store.lrReceiptCount <= 1 ? 1 : 2) }}
        </p>
        <div class="mt-2 text-2xl font-semibold text-heading">
          <BaseContentPlaceholdersText
            v-if="!store.getDashboardDataLoaded"
            :lines="1"
            class="w-16"
          />
          <span v-else>{{ store.lrReceiptCount }}</span>
        </div>
      </router-link>

      <router-link
        :to="{ name: 'customer-portal.payments' }"
        class="p-6 bg-surface border border-line-default rounded-lg hover:shadow-md transition-shadow"
      >
        <p class="text-sm font-medium text-muted">
          {{ store.paymentCount <= 1 ? $t('dashboard.cards.payments', 1) : $t('dashboard.cards.payments', 2) }}
        </p>
        <div class="mt-2 text-2xl font-semibold text-heading">
          <BaseContentPlaceholdersText
            v-if="!store.getDashboardDataLoaded"
            :lines="1"
            class="w-16"
          />
          <span v-else>{{ store.paymentCount }}</span>
        </div>
      </router-link>
    </div>

    <CustomerShipmentTracking v-if="store.transportMode" />

    <CustomerPortalChart class="mt-10" />

    <!-- Recent Tables -->
    <div class="grid grid-cols-1 gap-6 mt-10 xl:grid-cols-2">
      <!-- Recent Invoices -->
      <div>
        <div class="relative z-10 flex items-center justify-between mb-3">
          <h2 class="mb-0 text-xl font-semibold leading-normal">
            {{ $t(store.transportMode ? 'customer_portal.due_invoice_receipts' : 'dashboard.recent_invoices_card.title') }}
          </h2>
          <BaseButton
            size="sm"
            variant="primary-outline"
            @click="$router.push({ name: 'customer-portal.invoices' })"
          >
            {{ $t('dashboard.recent_invoices_card.view_all') }}
          </BaseButton>
        </div>

        <BaseTable
          :data="store.recentInvoices"
          :columns="dueInvoiceColumns"
          :loading="!store.getDashboardDataLoaded"
        >
          <template #cell-invoice_number="{ row }">
            <router-link
              :to="`/${store.companySlug}/customer/invoices/${row.data.id}/view`"
              class="font-medium text-primary-500"
            >
              {{ row.data.invoice_number }}
            </router-link>
          </template>

          <template #cell-customer="{ row }">
            {{ row.data.customer?.name }}
          </template>

          <template #cell-paid_status="{ row }">
            <BasePaidStatusBadge :status="row.data.paid_status">
              <BaseInvoiceStatusLabel :status="row.data.paid_status" />
            </BasePaidStatusBadge>
          </template>

          <template #cell-due_amount="{ row }">
            <BaseFormatMoney
              :amount="row.data.due_amount"
              :currency="store.currency"
            />
          </template>
          <template #empty>
            <BaseEmptyPlaceholder
              compact
              art="due"
              :ghost="3"
              :title="$t('dashboard.recent_invoices_card.empty_title')"
              :description="$t('dashboard.recent_invoices_card.portal_empty_description')"
            />
          </template>
        </BaseTable>
      </div>

      <!-- Recent Estimates / LR Receipts -->
      <div>
        <div class="relative z-10 flex items-center justify-between mb-3">
          <h2 class="mb-0 text-xl font-semibold leading-normal">
            {{ $t(store.transportMode ? 'customer_portal.recent_lr_receipts' : 'dashboard.recent_estimate_card.title') }}
          </h2>
          <BaseButton
            variant="primary-outline"
            size="sm"
            @click="$router.push({ name: store.transportMode ? 'customer-portal.lr-receipts' : 'customer-portal.estimates' })"
          >
            {{ $t('dashboard.recent_estimate_card.view_all') }}
          </BaseButton>
        </div>

        <BaseTable
          :data="store.transportMode ? store.recentLrReceipts : store.recentEstimates"
          :columns="store.transportMode ? recentLrReceiptColumns : recentEstimateColumns"
          :loading="!store.getDashboardDataLoaded"
        >
          <template #cell-invoice_date="{ row }">
            {{ row.data.formatted_invoice_date }}
          </template>

          <template #cell-invoice_number="{ row }">
            <router-link
              :to="`/${store.companySlug}/customer/lr-receipts/${row.data.id}/view`"
              class="font-medium text-primary-500"
            >
              {{ row.data.invoice_number }}
            </router-link>
          </template>

          <template #cell-tr_consignee="{ row }">
            {{ row.data.tr_consignee || '-' }}
          </template>

          <template #cell-tr_truck_no="{ row }">
            {{ row.data.tr_truck_no || '-' }}
          </template>

          <template #cell-estimate_number="{ row }">
            <router-link
              :to="`/${store.companySlug}/customer/estimates/${row.data.id}/view`"
              class="font-medium text-primary-500"
            >
              {{ row.data.estimate_number }}
            </router-link>
          </template>

          <template #cell-status="{ row }">
            <BaseInvoiceStatusBadge v-if="store.transportMode" :status="row.data.status" class="px-3 py-1">
              <BaseInvoiceStatusLabel :status="row.data.status" />
            </BaseInvoiceStatusBadge>
            <BaseEstimateStatusBadge v-else :status="row.data.status" class="px-3 py-1">
              <BaseEstimateStatusLabel :status="row.data.status" />
            </BaseEstimateStatusBadge>
          </template>

          <template #cell-total="{ row }">
            <BaseFormatMoney
              :amount="row.data.total"
              :currency="store.currency"
            />
          </template>
          <template #empty>
            <BaseEmptyPlaceholder
              compact
              :art="store.transportMode ? 'invoice' : 'estimate'"
              :ghost="3"
              :title="$t(store.transportMode ? 'lr_receipts.no_receipts' : 'dashboard.recent_estimate_card.empty_title')"
              :description="$t(store.transportMode ? 'lr_receipts.empty_description' : 'dashboard.recent_estimate_card.portal_empty_description')"
            />
          </template>
        </BaseTable>
      </div>
    </div>
  </BasePage>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import CustomerPortalChart from '../components/CustomerPortalChart.vue'
import CustomerShipmentTracking from '../components/CustomerShipmentTracking.vue'
import { useCustomerPortalStore } from '../store'

const store = useCustomerPortalStore()
const { t } = useI18n()

interface TableColumn {
  key: string
  label: string
  mobile?: 'title' | 'subtitle' | 'trailing' | 'badge'
}

const dueInvoiceColumns = computed<TableColumn[]>(() => [
  {
    key: 'formattedDueDate',
    label: t('dashboard.recent_invoices_card.due_on'),
    mobile: 'subtitle',
  },
  {
    key: 'invoice_number',
    label: t('invoices.number'),
    mobile: 'title',
  },
  {
    key: 'customer',
    label: t('dashboard.recent_invoices_card.customer'),
    mobile: 'subtitle',
  },
  {
    key: 'paid_status',
    label: t('invoices.status'),
    mobile: 'badge',
  },
  {
    key: 'due_amount',
    label: t('dashboard.recent_invoices_card.amount_due'),
    mobile: 'trailing',
  },
])

const recentLrReceiptColumns = computed<TableColumn[]>(() => [
  { key: 'invoice_date', label: t('lr_receipts.lr_date'), mobile: 'subtitle' },
  { key: 'invoice_number', label: t('lr_receipts.receipt_number'), mobile: 'title' },
  { key: 'tr_consignee', label: t('lr_receipts.consignee'), mobile: 'subtitle' },
  { key: 'tr_truck_no', label: t('lr_receipts.truck_no') },
  { key: 'status', label: t('invoices.status'), mobile: 'badge' },
])

const recentEstimateColumns = computed<TableColumn[]>(() => [
  {
    key: 'formattedEstimateDate',
    label: t('dashboard.recent_estimate_card.date'),
  },
  {
    key: 'estimate_number',
    label: t('estimates.number'),
  },
  { key: 'status', label: t('estimates.status') },
  {
    key: 'total',
    label: t('dashboard.recent_estimate_card.amount_due'),
  },
])
</script>
