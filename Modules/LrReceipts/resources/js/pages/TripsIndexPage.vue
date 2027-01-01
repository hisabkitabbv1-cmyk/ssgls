<template>
  <div class="space-y-5">
    <nav class="flex gap-1 overflow-x-auto border-b border-line-default" aria-label="Trip status">
      <button
        v-for="item in statusTabs"
        :key="item.id || 'ALL'"
        type="button"
        class="border-b-2 px-4 py-2 text-sm font-medium whitespace-nowrap"
        :class="filters.status === item.id ? 'border-primary-500 text-primary-600' : 'border-transparent text-muted'"
        :aria-current="filters.status === item.id ? 'page' : undefined"
        @click="selectStatus(item.id)"
      >{{ item.label }}</button>
    </nav>
    <BaseTable
      ref="tableRef"
      :data="fetchTrips"
      :columns="tripColumns"
      :row-to="tripPath"
      :selected-count="selectedTripIds.length"
      :placeholder-count="8"
      no-results-message="No Trips match these filters."
      caption="Trips"
    >
      <template #bulk-actions>
        <BaseButton size="xs" variant="white" @click="selectedTripIds = []">Clear selection</BaseButton>
      </template>
      <template #header>
        <div class="absolute items-center start-6 top-3.5 z-10 select-none">
          <BaseCheckbox v-model="selectAllFieldStatus" aria-label="Select all Trips on this page" variant="primary" />
        </div>
      </template>
      <template #cell-checkbox="{ row }">
        <div class="relative block">
          <BaseCheckbox
            :id="row.data.id"
            v-model="selectedTripIds"
            :aria-label="`Select ${row.data.trip_number}`"
            :value="row.data.id"
          />
        </div>
      </template>
      <template #cell-planned_dispatch_at="{ row }">
        {{ formatDate(row.data.planned_dispatch_at) }}
      </template>
      <template #cell-trip_number="{ row }">
        <a
          :href="tripPath(row.data)"
          class="font-medium text-primary-600 hover:text-primary-700"
          @click.prevent="openTrip(row.data)"
        >{{ row.data.trip_number }}</a>
      </template>
      <template #cell-vehicle_registration_number="{ row }">
        <span class="font-medium text-heading">{{ row.data.vehicle_registration_number }}</span>
      </template>
      <template #cell-route="{ row }">
        <span class="text-body">{{ formatRoute(row.data.route) }}</span>
      </template>
      <template #cell-manifest="{ row }">
        <span class="font-medium text-heading">{{ row.data.legs_count ?? 0 }}</span>
        <span class="text-muted"> LRs · {{ row.data.stops_count ?? 0 }} stops</span>
      </template>
      <template #cell-status="{ row }">
        <TransportStatusBadge kind="operation" :status="row.data.status" />
      </template>
      <template #cell-tracking_status="{ row }">
        <TransportStatusBadge v-if="row.data.tracking_status" kind="tracking" :status="row.data.tracking_status" />
        <span v-else class="hidden md:inline text-muted">—</span>
      </template>
      <template #cell-transporter_document_status="{ row }">
        <TransportStatusBadge kind="transporter" :status="row.data.transporter_document_status" />
      </template>
      <template #cell-actions="{ row }">
        <BaseDropdown :label="`Actions for ${row.data.trip_number}`">
          <template #activator>
            <span class="inline-flex size-9 items-center justify-center rounded-lg text-muted hover:bg-hover-strong hover:text-heading">
              <BaseIcon name="EllipsisHorizontalIcon" class="size-5" />
            </span>
          </template>
          <BaseDropdownItem @click="openTrip(row.data)">
            <BaseIcon name="EyeIcon" class="size-5 me-3 text-body" />View Trip
          </BaseDropdownItem>
          <BaseDropdownItem v-if="row.data.status === 'PLANNED'" @click="openDispatch(row.data)">
            <BaseIcon name="TruckIcon" class="size-5 me-3 text-body" />Dispatch Trip
          </BaseDropdownItem>
          <BaseDropdownItem v-if="['PLANNED', 'DISPATCHED'].includes(row.data.status)" @click="editTrip(row.data)">
            <BaseIcon name="PencilIcon" class="size-5 me-3 text-body" />Edit Trip
          </BaseDropdownItem>
          <BaseDropdownItem v-if="!row.data.lorry_receipt_id" @click="createLorry(row.data)">
            <BaseIcon name="DocumentTextIcon" class="size-5 me-3 text-body" />Create Lorry Receipt
          </BaseDropdownItem>
          <BaseDropdownItem v-else @click="viewLorry(row.data)">
            <BaseIcon name="DocumentTextIcon" class="size-5 me-3 text-body" />View Lorry Receipt
          </BaseDropdownItem>
        </BaseDropdown>
      </template>
    </BaseTable>
    <BaseModal :show="!!dispatchTrip" closable @close="dispatchTrip = null">
      <template #header>Dispatch {{ dispatchTrip?.trip_number }}</template>
      <div v-if="dispatchTrip" class="space-y-4 p-6">
        <p class="text-sm text-muted">Confirm vehicle, driver, manifest, stops, and phone. A pending Lorry Receipt does not block dispatch.</p>
        <dl class="grid grid-cols-2 gap-3 text-sm">
          <div><dt class="text-xs text-subtle">Vehicle / driver</dt><dd>{{ dispatchTrip.vehicle_registration_number || 'None' }} · {{ dispatchTrip.driver_name || 'None' }}</dd></div>
          <div><dt class="text-xs text-subtle">LRs / stops</dt><dd>{{ dispatchTrip.legs_count || 0 }} / {{ dispatchTrip.stops_count || 0 }}</dd></div>
          <div><dt class="text-xs text-subtle">Tracking phone</dt><dd>{{ dispatchTrip.selected_device?.label || 'None — start later' }}</dd></div>
          <div><dt class="text-xs text-subtle">Lorry Receipt</dt><dd>{{ dispatchTrip.lorry_receipt_id ? 'Linked' : 'DOCUMENT PENDING' }}</dd></div>
        </dl>
        <p v-if="dispatchError" class="rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ dispatchError }}</p>
        <div class="flex justify-end gap-2"><BaseButton variant="primary-outline" @click="dispatchTrip = null">Review again</BaseButton><BaseButton :loading="dispatching" @click="dispatch">Dispatch Trip</BaseButton></div>
      </div>
    </BaseModal>
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import type { AxiosInstance } from 'axios'
import type { Router } from 'vue-router'
import { transportApi } from '../api/transport'
import TransportStatusBadge from '../components/TransportStatusBadge.vue'
import type { Trip } from '../types/transport'
import { orderParams, tablePagination } from '../support/table'
import type { ServerTable, TableColumn, TableFetchParams } from '../support/table'
import { periodParams } from '../support/period'
import type { PeriodValue, ResolvedPeriod } from '../support/period'

const props = defineProps<{ client: AxiosInstance, router: Router, period: PeriodValue }>()
const emit = defineEmits<{ 'period-resolved': [period: ResolvedPeriod | null] }>()
const router = props.router
const tableRef = ref<ServerTable | null>(null)
const trips = ref<Trip[]>([])
const dispatchTrip = ref<Trip | null>(null), dispatching = ref(false), dispatchError = ref('')
const selectedTripIds = ref<number[]>([])
const filters = reactive({ status: '' })
const statusTabs = [
  { id: '', label: 'All' },
  { id: 'PLANNED', label: 'Planned' },
  { id: 'DISPATCHED', label: 'Dispatched' },
  { id: 'COMPLETED', label: 'Completed' },
  { id: 'CANCELLED', label: 'Cancelled' },
]
const tripColumns: TableColumn[] = [
  { key: 'checkbox', thClass: 'extra w-10', placeholderClass: 'w-10', sortable: false },
  { key: 'planned_dispatch_at', label: 'Date', thClass: 'extra', sortable: true, mobile: 'subtitle' },
  { key: 'trip_number', label: 'Trip Number', sortable: true, mobile: 'title' },
  { key: 'vehicle_registration_number', label: 'Vehicle', sortable: true, mobile: 'subtitle' },
  { key: 'route', label: 'Route', sortable: false, mobile: 'subtitle' },
  { key: 'manifest', label: 'LRs / Stops', sortable: false, mobile: 'trailing' },
  { key: 'status', label: 'Status', sortable: true, mobile: 'badge' },
  { key: 'tracking_status', label: 'Tracking', sortable: false, mobile: 'trailing-sub' },
  { key: 'transporter_document_status', label: 'Document', sortable: false, mobile: 'trailing-sub' },
  { key: 'actions', tdClass: 'text-end text-sm font-medium w-12', thClass: 'text-end', sortable: false, mobile: 'actions' },
]

const selectAllFieldStatus = computed<boolean>({
  get: () => trips.value.length > 0 && trips.value.every((trip) => selectedTripIds.value.includes(trip.id)),
  set: (selected) => {
    selectedTripIds.value = selected ? trips.value.map((trip) => trip.id) : []
  },
})

async function fetchTrips({ page, sort }: TableFetchParams) {
  const response = await transportApi.trips(props.client, { ...filters, ...periodParams(props.period), ...orderParams(sort), page, per_page: 8 })
  trips.value = response.data
  emit('period-resolved', response.meta.period || null)
  selectedTripIds.value = []

  return {
    data: response.data,
    pagination: tablePagination(response.meta, response.data.length, 8),
  }
}

function selectStatus(status: string): void {
  if (filters.status === status) return
  filters.status = status
  refresh()
}

function refresh(): void {
  void tableRef.value?.refresh()
}

watch(() => props.period, refresh, { deep: true })

function tripPath(trip: Trip): string {
  return `/admin/modules/lr-receipts/trips/${trip.id}`
}

function openTrip(trip: Trip): void {
  router.push(tripPath(trip))
}

function editTrip(trip: Trip): void {
  router.push(`${tripPath(trip)}/edit`)
}

function createLorry(trip: Trip): void {
  router.push(`/admin/lorry-receipts/create?trip_id=${trip.id}`)
}

function viewLorry(trip: Trip): void {
  if (trip.lorry_receipt_id) router.push(`/admin/lorry-receipts/${trip.lorry_receipt_id}/view`)
}

function openDispatch(trip: Trip): void {
  dispatchError.value = ''
  dispatchTrip.value = trip
}

async function dispatch(): Promise<void> {
  if (!dispatchTrip.value) return
  dispatching.value = true
  dispatchError.value = ''
  try {
    await transportApi.transition(props.client, dispatchTrip.value.id, 'dispatch')
    dispatchTrip.value = null
    refresh()
  } catch (cause: any) {
    dispatchError.value = cause?.response?.data?.message || 'Dispatch failed.'
  } finally {
    dispatching.value = false
  }
}

function formatRoute(route: Trip['route']): string {
  if (route?.from && route?.to) return `${route.from} → ${route.to}`
  return route?.from || route?.to || '—'
}

function formatDate(value: string | null): string {
  if (!value) return 'Unscheduled'
  const date = new Date(value)
  return Number.isNaN(date.getTime())
    ? value
    : new Intl.DateTimeFormat('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }).format(date)
}

</script>
