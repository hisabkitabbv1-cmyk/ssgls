<template>
  <div class="space-y-4">
    <BaseFilterWrapper :show="showFilters" :row-on-xl="true" @clear="reset">
      <div class="grid flex-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
        <BaseInputGroup label="LR, party, or route"><BaseInput v-model="filters.search" type="search" @keyup.enter="refresh()" /></BaseInputGroup>
        <BaseInputGroup label="Operational state"><BaseSelectInput v-model="filters.dispatch_status" :options="states" value-prop="id" label-key="label" placeholder="All states" /></BaseInputGroup>
        <BaseInputGroup label="Vehicle"><BaseInput v-model="filters.vehicle" /></BaseInputGroup>
        <BaseInputGroup label="Route / destination"><BaseInput v-model="filters.route" /></BaseInputGroup>
        <template v-if="advanced">
          <BaseInputGroup label="Trip ID"><BaseInput v-model="filters.trip_id" type="number" /></BaseInputGroup>
          <BaseInputGroup label="POD"><BaseSelectInput v-model="filters.pod_status" :options="podStates" value-prop="id" label-key="label" placeholder="Any POD state" /></BaseInputGroup>
        </template>
      </div>
      <div class="flex shrink-0 flex-wrap gap-2">
        <BaseButton @click="refresh()">Apply filters</BaseButton>
        <BaseButton variant="primary-outline" @click="advanced = !advanced">{{ advanced ? 'Fewer filters' : 'Advanced filters' }}</BaseButton>
      </div>
    </BaseFilterWrapper>
    <p v-if="error" class="rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>
    <template v-if="view === 'board'">
      <BaseCard v-if="loading"><p class="text-sm text-muted">Loading outstanding work…</p></BaseCard>
      <DispatchBoard v-else :cards="cards" :initial-stage="boardStage" @stage-change="boardStage = $event" @open-trip="openCardTrip" />
      <div class="flex items-center justify-between text-sm text-muted"><span>{{ meta.total }} LRs</span><div class="flex gap-2"><BaseButton variant="primary-outline" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">Previous</BaseButton><BaseButton variant="primary-outline" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">Next</BaseButton></div></div>
    </template>
    <div v-else class="space-y-3">
      <BoardStageButtons :model-value="listStage" :allow-clear="true" @update:model-value="selectMobileStage" />
      <BaseTable
        ref="listTableRef"
        :data="fetchList"
        :columns="listColumns"
        :row-to="cardTripLocation"
        :selected-count="selectedLrIds.length"
        :placeholder-count="7"
        :sort-by="initialSort.fieldName"
        :sort-order="initialSort.order"
        :initial-page="initialPage"
        no-results-message="No LRs match these filters."
        caption="Trip Board LRs"
      >
        <template #bulk-actions>
          <BaseButton size="xs" variant="white" @click="selectedLrIds = []">Clear selection</BaseButton>
        </template>
        <template #header>
          <div class="absolute items-center start-6 top-3.5 z-10 select-none">
            <BaseCheckbox v-model="selectAllFieldStatus" aria-label="Select all LRs on this page" variant="primary" />
          </div>
        </template>
        <template #cell-checkbox="{ row }">
          <BaseCheckbox :id="row.data.id" v-model="selectedLrIds" :aria-label="`Select ${row.data.number}`" :value="row.data.id" />
        </template>
        <template #cell-invoice_date="{ row }">{{ formatDate(row.data.date) }}</template>
        <template #cell-invoice_number="{ row }">
          <span class="font-medium text-heading">{{ row.data.number }}</span>
        </template>
        <template #cell-parties="{ row }">
          <span class="font-medium text-heading md:block">{{ row.data.consignor || '-' }}</span>
          <span class="text-xs text-muted md:mt-0.5 md:block"><span class="md:hidden"> → </span>{{ row.data.consignee || '-' }}</span>
        </template>
        <template #cell-route="{ row }"><span class="text-body">{{ row.data.from || '—' }} → {{ row.data.to || '—' }}</span></template>
        <template #cell-current_trip="{ row }">
          <button v-if="row.data.current_trip" type="button" class="font-medium text-primary-600 hover:text-primary-700" :aria-label="`Open Trip ${row.data.current_trip.number}`" @click="openTrip(row.data.current_trip.id, row.data.id)">{{ row.data.current_trip.number }}</button>
          <span v-else>Unassigned</span>
          <span class="text-xs text-muted md:mt-0.5 md:block"><span class="md:hidden"> · </span>{{ row.data.vehicle || 'No vehicle' }}</span>
        </template>
        <template #cell-status_summary="{ row }">
          <div class="flex flex-wrap justify-end gap-1.5 md:justify-start">
            <TransportStatusBadge kind="operation" :status="row.data.board_status" />
            <TransportStatusBadge kind="billing" :status="row.data.billing_status" :overdue="row.data.billing_overdue" label="Billing" />
            <TransportStatusBadge v-if="row.data.lorry_receipt_status" kind="transporter" :status="row.data.lorry_receipt_status" label="Lorry" />
            <TransportStatusBadge v-if="row.data.pod_status" kind="pod" :status="row.data.pod_status" label="POD" />
          </div>
        </template>
      </BaseTable>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import type { AxiosInstance } from 'axios'
import type { Router } from 'vue-router'
import BoardStageButtons from '../components/BoardStageButtons.vue'
import DispatchBoard from '../components/DispatchBoard.vue'
import TransportStatusBadge from '../components/TransportStatusBadge.vue'
import { transportApi } from '../api/transport'
import type { BoardStatus, DispatchCard } from '../types/transport'
import type { Notify } from '../support/page'
import { periodParams, periodRouteQuery } from '../support/period'
import type { PeriodValue, ResolvedPeriod } from '../support/period'
import { formatTableDate as formatDate, orderParams, tablePagination } from '../support/table'
import type { ServerTable, TableColumn, TableFetchParams } from '../support/table'

const props = defineProps<{
  client: AxiosInstance
  router: Router
  notify: Notify
  period: PeriodValue
  view: 'board' | 'list'
  showFilters: boolean
}>()
const emit = defineEmits<{ 'period-resolved': [period: ResolvedPeriod | null] }>()
const router = props.router
const initialQuery = router.currentRoute.value.query
const view = computed(() => props.view)
const showFilters = computed(() => props.showFilters)
const cards = ref<DispatchCard[]>([]), loading = ref(false), error = ref(''), advanced = ref(false)
const queryPage = Number(initialQuery.page)
const initialPage = Number.isInteger(queryPage) && queryPage > 0 ? queryPage : 1
const initialOrder = initialQuery.order === 'asc' || initialQuery.order === 'desc' ? initialQuery.order : ''
const initialSort = {
  fieldName: ['invoice_date', 'invoice_number', 'dispatch_status'].includes(String(initialQuery.orderByField)) ? String(initialQuery.orderByField) : '',
  order: initialOrder,
}
const listSort = reactive({ ...initialSort })
const listTableRef = ref<ServerTable | null>(null)
const listCards = ref<DispatchCard[]>([])
const selectedLrIds = ref<number[]>([])
const meta = reactive({ current_page: 1, last_page: 1, total: 0 })
const blankFilters = () => ({ search: '', dispatch_status: '', vehicle: '', route: '', trip_id: '', pod_status: '' })
const filters = reactive(blankFilters())
for (const key of Object.keys(filters) as Array<keyof typeof filters>) {
  if (typeof initialQuery[key] === 'string') filters[key] = initialQuery[key]
}
const states = ['BOOKED', 'IN_TRANSIT', 'DELIVERED', 'SETTLED'].map((id) => ({ id, label: id.replaceAll('_', ' ') }))
const initialBoardStage = ['BOOKED', 'IN_TRANSIT', 'DELIVERED', 'SETTLED'].includes(String(initialQuery.stage))
  ? initialQuery.stage as BoardStatus
  : 'BOOKED'
const boardStage = ref<BoardStatus>(initialBoardStage)
const listStage = computed<BoardStatus | ''>(() => (['BOOKED', 'IN_TRANSIT', 'DELIVERED', 'SETTLED'].includes(filters.dispatch_status) ? filters.dispatch_status as BoardStatus : ''))
const podStates = ['MISSING', 'PENDING', 'APPROVED', 'REJECTED'].map((id) => ({ id, label: id }))
const listColumns: TableColumn[] = [
  { key: 'checkbox', thClass: 'extra w-10', placeholderClass: 'w-10', sortable: false },
  { key: 'invoice_date', label: 'Date', thClass: 'extra', sortable: true, mobile: 'subtitle' },
  { key: 'current_trip', label: 'Trips', sortable: false, mobile: 'subtitle' },
  { key: 'parties', label: 'Consignor / Consignee', sortable: false, mobile: 'subtitle' },
  { key: 'route', label: 'Route', sortable: false, mobile: 'subtitle' },
  { key: 'invoice_number', label: 'LR Number', sortable: true, mobile: 'title' },
  { key: 'status_summary', label: 'Status', sortable: false, mobile: 'trailing-sub' },
]
const selectAllFieldStatus = computed<boolean>({
  get: () => listCards.value.length > 0 && listCards.value.every((card) => selectedLrIds.value.includes(card.id)),
  set: (selected) => {
    selectedLrIds.value = selected ? listCards.value.map((card) => card.id) : []
  },
})
let latestRequest = 0
function applyBoardResponse(response: Awaited<ReturnType<typeof transportApi.board>>): void {
  emit('period-resolved', response.meta.period)
  Object.assign(meta, { current_page: response.meta.current_page, last_page: response.meta.last_page, total: response.meta.total })
}
async function load(page = 1): Promise<void> {
  const request = ++latestRequest
  loading.value = true; error.value = ''
  try {
    const response = await transportApi.board(props.client, { ...filters, ...periodParams(props.period), page, per_page: 100 })
    if (request !== latestRequest) return
    cards.value = response.data
    applyBoardResponse(response)
  } catch (cause: any) {
    if (request === latestRequest) error.value = cause?.response?.data?.message || 'The Trip Board could not be loaded.'
  } finally {
    if (request === latestRequest) loading.value = false
  }
}
async function fetchList({ page, sort }: TableFetchParams) {
  Object.assign(listSort, sort)
  const request = ++latestRequest
  error.value = ''
  try {
    const response = await transportApi.board(props.client, { ...filters, ...periodParams(props.period), ...orderParams(sort), page, per_page: 7 })
    if (request !== latestRequest) {
      return { data: listCards.value, pagination: tablePagination(meta, listCards.value.length, 7) }
    }
    listCards.value = response.data
    selectedLrIds.value = []
    applyBoardResponse(response)
    return { data: response.data, pagination: tablePagination(response.meta, response.data.length, 7) }
  } catch (cause: any) {
    if (request === latestRequest) error.value = cause?.response?.data?.message || 'The Trip Board could not be loaded.'
    throw cause
  }
}
function refresh(page = 1): void {
  if (view.value === 'list') void listTableRef.value?.refresh(page > 1)
  else void load(page)
}
function selectMobileStage(status: BoardStatus | ''): void {
  filters.dispatch_status = status
  refresh()
}
function reset(): void { Object.assign(filters, blankFilters()); refresh() }
function tripRouteLocation(id: number, lrId?: number) {
  const query: Record<string, string | undefined> = {
    ...periodRouteQuery(props.period),
    view: view.value,
    stage: view.value === 'board' ? boardStage.value : undefined,
    page: String(meta.current_page || initialPage),
    orderByField: listSort.fieldName || undefined,
    order: listSort.order || undefined,
  }
  for (const [key, value] of Object.entries(filters)) {
    if (value) query[key] = value
  }
  const dispatchReturn = router.resolve({ path: router.currentRoute.value.path, query }).fullPath
  return {
    path: `/admin/modules/lr-receipts/trips/${id}`,
    query: { from_dispatch: '1', dispatch_return: dispatchReturn, lr: lrId ? String(lrId) : undefined },
  }
}
function cardTripLocation(card: DispatchCard) {
  const trip = card.current_trip || card.associated_trip
  return trip ? tripRouteLocation(trip.id, card.id) : null
}
function openTrip(id: number, lrId?: number): void {
  void router.push(tripRouteLocation(id, lrId))
}
function openCardTrip(card: DispatchCard): void {
  const trip = card.current_trip || card.associated_trip
  if (trip) openTrip(trip.id, card.id)
}
watch(() => props.showFilters, (visible, wasVisible) => {
  if (wasVisible && !visible) reset()
})
watch(() => props.period, () => refresh(), { deep: true })
watch(view, (value) => { if (value === 'board') void load(1) })
onMounted(() => { if (view.value === 'board') void load(initialPage) })
</script>

