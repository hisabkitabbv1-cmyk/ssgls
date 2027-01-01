<template>
  <div>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
      <p class="text-sm text-muted">{{ modelValue.length }} LR{{ modelValue.length === 1 ? '' : 's' }} selected. Selections persist across filters and pages.</p>
      <div class="flex flex-wrap gap-2">
        <BaseButton variant="primary-outline" :aria-expanded="showFilters" @click="toggleLrFilters">
          Filter
          <template #right="slotProps"><BaseIcon :name="showFilters ? 'XMarkIcon' : 'FunnelIcon'" :class="slotProps.class" /></template>
        </BaseButton>
        <BaseButton v-if="allowNewLr" @click="emit('create-lr')">
          <template #left="slotProps"><BaseIcon name="PlusIcon" :class="slotProps.class" /></template>
          New LR
        </BaseButton>
      </div>
    </div>
    <BaseFilterWrapper :show="showFilters" :row-on-xl="true" @clear="clearLrFilters">
      <BaseInputGroup label="Customer"><BaseCustomerSelectInput v-model="filters.customer_id" value-prop="id" label="name" placeholder="All Customers" /></BaseInputGroup>
      <BaseInputGroup label="Status"><BaseSelectInput v-model="filters.status" :options="eligibleStatuses" value-prop="id" label-key="label" placeholder="Booked and Awaiting Transfer" /></BaseInputGroup>
      <BaseInputGroup label="From"><BaseDatePicker v-model="filters.from_date" :calendar-button="true" calendar-button-icon="calendar" /></BaseInputGroup>
      <BaseInputGroup label="To"><BaseDatePicker v-model="filters.to_date" :calendar-button="true" calendar-button-icon="calendar" /></BaseInputGroup>
      <BaseInputGroup label="LR / Route"><BaseInput v-model="filters.search" type="search" placeholder="LR number, origin, or destination" /></BaseInputGroup>
    </BaseFilterWrapper>
    <p v-if="error" class="mb-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>
    <BaseCard>
      <template #header><h2 class="font-semibold text-heading">Select LRs</h2></template>
      <BaseTable
        ref="tableRef" class="mt-4" :data="fetchEligible" :columns="columns" :placeholder-count="5"
        no-results-message="No eligible Booked or Awaiting Transfer LRs match these filters." caption="Eligible LR Receipts"
      >
        <template #header>
          <div class="absolute items-center start-6 top-3.5 z-10 select-none">
            <BaseCheckbox v-model="selectAllVisible" aria-label="Select all LRs on this page" variant="primary" />
          </div>
        </template>
        <template #cell-checkbox="{ row }">
          <BaseCheckbox :model-value="modelValue.some((lr) => lr.id === row.data.id)" :aria-label="`Select ${row.data.number}`" @update:model-value="toggleLr(row.data)" />
        </template>
        <template #cell-number="{ row }"><p class="text-body">{{ row.data.customer || '—' }}</p><p class="font-medium text-heading">{{ row.data.number }}</p></template>
        <template #cell-route="{ row }">{{ row.data.from }} → {{ row.data.to }}</template>
        <template #cell-consignee="{ row }">{{ row.data.consignee || '—' }}</template>
        <template #cell-truck_no="{ row }">{{ row.data.truck_no || '—' }}</template>
      </BaseTable>
    </BaseCard>
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { debouncedWatch } from '@vueuse/core'
import type { AxiosInstance } from 'axios'
import { transportApi } from '../api/transport'
import type { EligibleLr } from '../types/transport'
import { orderParams, tablePagination } from '../support/table'
import type { ServerTable, TableColumn, TableFetchParams } from '../support/table'

const props = defineProps<{ modelValue: EligibleLr[], client: AxiosInstance, allowNewLr?: boolean }>()
const emit = defineEmits<{ 'update:modelValue': [lrs: EligibleLr[]], 'create-lr': [] }>()
const tableRef = ref<ServerTable | null>(null), eligible = ref<EligibleLr[]>([]), showFilters = ref(false), error = ref('')
const meta = reactive({ current_page: 1, last_page: 1, total: 0 })
const filters = reactive({ customer_id: null as number | null, status: '', from_date: '', to_date: '', search: '' })
let latestRequest = 0
const eligibleStatuses = [{ id: 'BOOKED', label: 'Booked' }, { id: 'AWAITING_TRANSFER', label: 'Awaiting Transfer' }]
const columns: TableColumn[] = [
  { key: 'checkbox', thClass: 'extra w-10', placeholderClass: 'w-10', sortable: false },
  { key: 'number', label: 'Customer / LR', sortable: true, mobile: 'title' },
  { key: 'route', label: 'Route', sortable: false, mobile: 'subtitle' },
  { key: 'consignee', label: 'Consignee', sortable: false, mobile: 'trailing-sub' },
  { key: 'truck_no', label: 'Truck No', sortable: true, mobile: 'trailing' },
]
const selectAllVisible = computed<boolean>({
  get: () => eligible.value.length > 0 && eligible.value.every((lr) => props.modelValue.some((selected) => selected.id === lr.id)),
  set: (checked) => checked ? selectVisible() : clearVisible(),
})

function toggleLr(lr: EligibleLr): void {
  const selected = props.modelValue.some((candidate) => candidate.id === lr.id)
  emit('update:modelValue', selected ? props.modelValue.filter((candidate) => candidate.id !== lr.id) : [...props.modelValue, lr])
}
function selectVisible(): void {
  const additions = eligible.value.filter((lr) => !props.modelValue.some((selected) => selected.id === lr.id))
  if (additions.length) emit('update:modelValue', [...props.modelValue, ...additions])
}
function clearVisible(): void {
  const visibleIds = new Set(eligible.value.map((lr) => lr.id))
  emit('update:modelValue', props.modelValue.filter((lr) => !visibleIds.has(lr.id)))
}
async function fetchEligible({ page, sort }: TableFetchParams) {
  const request = ++latestRequest
  error.value = ''
  try {
    const response = await transportApi.eligible(props.client, {
      customer_id: filters.customer_id || undefined, status: filters.status || undefined,
      from_date: filters.from_date || undefined, to_date: filters.to_date || undefined,
      search: filters.search || undefined, ...orderParams(sort), page, per_page: 5,
    })
    if (request !== latestRequest) return { data: eligible.value, pagination: tablePagination(meta, eligible.value.length, 5) }
    eligible.value = response.data
    Object.assign(meta, response.meta)
    return { data: response.data, pagination: tablePagination(response.meta, response.data.length, 5) }
  } catch (cause: any) {
    error.value = cause?.response?.data?.message || 'Eligible LRs could not be loaded.'
    throw cause
  }
}
function clearLrFilters(): void {
  Object.assign(filters, { customer_id: null, status: '', from_date: '', to_date: '', search: '' })
}
function toggleLrFilters(): void {
  if (showFilters.value) clearLrFilters()
  showFilters.value = !showFilters.value
}
debouncedWatch(filters, () => void tableRef.value?.refresh(), { debounce: 500 })
</script>
