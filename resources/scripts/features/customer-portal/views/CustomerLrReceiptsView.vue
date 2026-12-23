<template>
  <BasePage>
    <BasePageHeader :title="$t('lr_receipts.title')">
      <BaseBreadcrumb>
        <BaseBreadcrumbItem :title="$t('general.home')" :to="`/${store.companySlug}/customer/dashboard`" />
        <BaseBreadcrumbItem :title="$t('lr_receipts.receipt', 2)" to="#" active />
      </BaseBreadcrumb>
      <template #actions>
        <BaseButton v-show="store.totalLrReceipts" variant="primary-outline" @click="toggleFilter">
          {{ $t('general.filter') }}
        </BaseButton>
      </template>
    </BasePageHeader>

    <BaseFilterWrapper v-show="showFilters" @clear="clearFilter">
      <BaseInputGroup :label="$t('invoices.status')" class="px-3">
        <BaseSelectInput v-model="filters.status" :options="statusOptions" searchable :allow-empty="false" />
      </BaseInputGroup>
      <BaseInputGroup :label="$t('lr_receipts.filter_number')" class="px-3">
        <BaseInput v-model="filters.invoice_number" />
      </BaseInputGroup>
      <BaseInputGroup :label="$t('lr_receipts.consignee')" class="px-3">
        <BaseInput v-model="filters.consignee_name" />
      </BaseInputGroup>
      <BaseInputGroup :label="$t('general.from')" class="px-3">
        <BaseDatePicker v-model="filters.from_date" :calendar-button="true" />
      </BaseInputGroup>
      <BaseInputGroup :label="$t('general.to')" class="px-3">
        <BaseDatePicker v-model="filters.to_date" :calendar-button="true" />
      </BaseInputGroup>
    </BaseFilterWrapper>

    <BaseEmptyPlaceholder
      v-if="showEmptyScreen"
      art="invoice"
      :title="$t('lr_receipts.no_receipts')"
      :description="$t('lr_receipts.empty_description')"
    />

    <div v-show="!showEmptyScreen" class="relative table-container">
      <BaseTable ref="tableRef" :data="fetchData" :columns="receiptColumns" :row-to="receiptLink">
        <template #cell-invoice_date="{ row }">{{ row.data.formatted_invoice_date }}</template>
        <template #cell-invoice_number="{ row }">
          <router-link :to="`lr-receipts/${row.data.id}/view`" class="font-medium text-primary-600">
            {{ row.data.invoice_number }}
          </router-link>
        </template>
        <template #cell-tr_consignee="{ row }">{{ row.data.tr_consignee || '-' }}</template>
        <template #cell-tr_truck_no="{ row }">{{ row.data.tr_truck_no || '-' }}</template>
        <template #cell-status="{ row }">
          <BaseInvoiceStatusBadge :status="row.data.status" class="px-3 py-1">
            <BaseInvoiceStatusLabel :status="row.data.status" />
          </BaseInvoiceStatusBadge>
        </template>
        <template #cell-pod="{ row }">
          <router-link
            :to="`/${store.companySlug}/customer/lr-receipts/${row.data.id}/view#pod`"
            class="inline-flex rounded px-2 py-1 text-xs font-semibold"
            :class="row.data.has_pod ? 'text-alert-success-text bg-alert-success-bg' : 'text-status-red bg-status-red-bg'"
          >
            {{ row.data.has_pod ? $t('general.yes') : $t('general.no') }}
          </router-link>
        </template>
        <template #cell-actions="{ row }">
          <BaseDropdown>
            <template #activator><BaseIcon name="EllipsisHorizontalIcon" class="h-5 text-muted" /></template>
            <BaseDropdownItem :to="`lr-receipts/${row.data.id}/view`">
              <BaseIcon name="EyeIcon" class="h-5 me-3 text-body" />
              {{ $t('general.view') }}
            </BaseDropdownItem>
          </BaseDropdown>
        </template>
      </BaseTable>
    </div>
  </BasePage>
</template>

<script setup lang="ts">
import type { ColumnDef } from '@/scripts/components/table/DataTable.vue'
import { ref, computed, reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import { debouncedWatch } from '@vueuse/core'
import { useCustomerPortalStore } from '../store'

const store = useCustomerPortalStore()
const { t } = useI18n()
const tableRef = ref<{ refresh: () => void } | null>(null)
const isFetchingInitialData = ref(true)
const showFilters = ref(false)
const statusOptions = [
  { label: t('general.due'), value: 'DUE' },
  { label: t('general.sent'), value: 'SENT' },
  { label: t('invoices.viewed'), value: 'VIEWED' },
  { label: t('invoices.completed'), value: 'COMPLETED' },
]
const filters = reactive({ status: '', from_date: '', to_date: '', invoice_number: '', consignee_name: '' })
const showEmptyScreen = computed(() => !store.totalLrReceipts && !isFetchingInitialData.value)

type TableColumn = Omit<ColumnDef, 'label'> & { label?: string }
const receiptColumns = computed<TableColumn[]>(() => [
  { key: 'invoice_date', label: t('lr_receipts.lr_date'), mobile: 'subtitle' },
  { key: 'invoice_number', label: t('lr_receipts.receipt_number'), mobile: 'subtitle' },
  { key: 'tr_consignee', label: t('lr_receipts.consignee'), mobile: 'title' },
  { key: 'tr_truck_no', label: t('lr_receipts.truck_no') },
  { key: 'status', label: t('invoices.status'), mobile: 'badge' },
  { key: 'pod', label: t('lr_receipts.pod') },
  { key: 'actions', sortable: false, mobile: 'actions' },
])

function receiptLink(row: { id?: number | string }): string {
  return `/${store.companySlug}/customer/lr-receipts/${row.id}/view`
}
debouncedWatch(filters, () => tableRef.value?.refresh(), { debounce: 500 })

async function fetchData({ page, sort }: { page: number; sort: { fieldName?: string; order?: string } }) {
  isFetchingInitialData.value = true
  const response = await store.fetchLrReceipts({
    status: filters.status || undefined,
    invoice_number: filters.invoice_number || undefined,
    consignee_name: filters.consignee_name || undefined,
    from_date: filters.from_date || undefined,
    to_date: filters.to_date || undefined,
    orderByField: sort.fieldName || 'created_at',
    orderBy: sort.order || 'desc',
    page,
  })
  isFetchingInitialData.value = false
  return {
    data: response.data.data,
    pagination: {
      totalPages: response.data.meta.last_page,
      currentPage: page,
      totalCount: response.data.meta.total,
      limit: 10,
    },
  }
}
function clearFilter(): void {
  filters.status = ''
  filters.from_date = ''
  filters.to_date = ''
  filters.invoice_number = ''
  filters.consignee_name = ''
}
function toggleFilter(): void {
  if (showFilters.value) clearFilter()
  showFilters.value = !showFilters.value
}
</script>
