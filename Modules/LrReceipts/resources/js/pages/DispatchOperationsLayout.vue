<template>
  <div class="space-y-5 p-4 md:p-6">
    <BasePageHeader title="Trips" phone-actions="inline">
      <template #actions>
        <BasePeriodPicker v-model="period" :presets="dispatchPeriodPresets" :summary="periodSummary" />
        <BaseButton @click="router.push('/admin/modules/lr-receipts/trips/create')">
          <template #left="slotProps">
            <BaseIcon name="PlusIcon" :class="slotProps.class" />
          </template>
          New Trip
        </BaseButton>
      </template>
    </BasePageHeader>
    <p class="-mt-3 text-sm text-muted">Every LR in Sight. Every Action on Time.</p>

    <div class="flex flex-wrap items-end justify-between gap-x-4 gap-y-2 border-b border-line-default">
      <nav class="flex gap-1 overflow-x-auto" aria-label="Transport sections">
        <button
          v-for="item in sections"
          :key="item.id"
          type="button"
          class="shrink-0 border-b-2 px-4 py-2 text-sm font-medium"
          :class="activeSection === item.id ? 'border-primary-500 text-primary-600' : 'border-transparent text-muted hover:text-heading'"
          :aria-current="activeSection === item.id ? 'page' : undefined"
          @click="openSection(item.path)"
        >
          {{ item.label }}
        </button>
      </nav>
      <div v-if="activeSection === 'board'" class="flex shrink-0 flex-wrap gap-2 pb-2">
        <BaseButton v-if="!isPhone" variant="primary-outline" size="sm" @click="view = view === 'board' ? 'list' : 'board'">{{ view === 'board' ? 'List View' : 'Board View' }}</BaseButton>
        <BaseButton variant="primary-outline" size="sm" :aria-expanded="showFilters" @click="showFilters = !showFilters">
          Filter
          <template #right="slotProps"><BaseIcon :name="showFilters ? 'XMarkIcon' : 'FunnelIcon'" :class="slotProps.class" /></template>
        </BaseButton>
      </div>
    </div>

    <DispatchOperationsPage
      v-if="activeSection === 'board'"
      :client="client"
      :router="router"
      :notify="notify"
      :period="period"
      :view="isPhone ? 'board' : view"
      :show-filters="showFilters"
      @period-resolved="resolvedPeriod = $event"
    />
    <TripsIndexPage
      v-else-if="activeSection === 'trips'"
      :client="client"
      :router="router"
      :period="period"
      @period-resolved="resolvedPeriod = $event"
    />
    <PodCenterPage
      v-else
      :client="client"
      :router="router"
      :period="period"
      @period-resolved="resolvedPeriod = $event"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { AxiosInstance } from 'axios'
import type { Router } from 'vue-router'
import DispatchOperationsPage from './DispatchOperationsPage.vue'
import TripsIndexPage from './TripsIndexPage.vue'
import PodCenterPage from './PodCenterPage.vue'
import type { Notify } from '../support/page'
import { useBreakpoints } from '../../../../../resources/scripts/composables/use-breakpoints'
import { dispatchPeriodPresets, dispatchPeriodValue, formatPeriodSummary, periodRouteQuery, readStoredPeriod, saveStoredPeriod } from '../support/period'
import type { PeriodValue, ResolvedPeriod } from '../support/period'

type Section = 'board' | 'trips' | 'pod'

const props = defineProps<{ client: AxiosInstance, router: Router, notify: Notify }>()
const { isPhone } = useBreakpoints()
const client = props.client, router = props.router, notify = props.notify
const sections = [
  { id: 'board', label: 'Trip Board', path: '/admin/modules/lr-receipts/dispatch-board' },
  { id: 'trips', label: 'Trips', path: '/admin/modules/lr-receipts/trips' },
  { id: 'pod', label: 'POD Center', path: '/admin/modules/lr-receipts/pod-center' },
] as const

const activeSection = computed<Section>(() => {
  const path = router.currentRoute.value.path
  if (/\/trips\/?$/.test(path)) return 'trips'
  if (/\/pod-center\/?$/.test(path)) return 'pod'
  return 'board'
})

const initialQuery = router.currentRoute.value.query
const view = ref<'board' | 'list'>(initialQuery.view === 'list' ? 'list' : 'board')
const showFilters = ref(false)
const storedPeriod = readStoredPeriod()
const requestedPreset = typeof initialQuery.period === 'string'
  ? initialQuery.period
  : (storedPeriod?.preset || 'this_month')
const period = ref<PeriodValue>(
  typeof initialQuery.from_date === 'string' && typeof initialQuery.to_date === 'string'
    ? { preset: requestedPreset, from: initialQuery.from_date, to: initialQuery.to_date }
    : (typeof initialQuery.period === 'string'
      ? dispatchPeriodValue(requestedPreset)
      : (storedPeriod || dispatchPeriodValue('this_month'))),
)
saveStoredPeriod(period.value)
const resolvedPeriod = ref<ResolvedPeriod | null>(null)
const periodSummary = computed(() => {
  const range = resolvedPeriod.value || (period.value.from && period.value.to ? { from: period.value.from, to: period.value.to } : null)
  return range ? formatPeriodSummary(range.from, range.to) : ''
})

async function openSection(path: string): Promise<void> {
  saveStoredPeriod(period.value)
  await router.push({ path, query: periodRouteQuery(period.value) })
  showFilters.value = false
}

watch(period, (value) => {
  saveStoredPeriod(value)
  resolvedPeriod.value = null
  const query = { ...router.currentRoute.value.query, ...periodRouteQuery(value) }
  if (JSON.stringify(query) !== JSON.stringify(router.currentRoute.value.query)) {
    void router.replace({ query })
  }
}, { deep: true })
</script>
