<template>
  <div class="space-y-5 p-4 md:p-6">
    <header class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
      <div>
        <h1 class="text-2xl font-semibold text-heading">{{ $t('lr_dispatch.title') }}</h1>
        <p class="text-sm text-muted">{{ $t('lr_dispatch.explanation') }}</p>
        <p v-if="lastUpdated" class="text-xs text-subtle">{{ $t('lr_dispatch.last_updated', { time: lastUpdated }) }}</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <BasePeriodPicker
          v-if="view !== 'track-live'"
          v-model="period"
          :presets="periodOptions"
          :summary="periodSummary"
          @update:model-value="changePeriod"
        />
        <BaseButton v-if="view !== 'track-live'" variant="primary-outline" :aria-expanded="showFilters" @click="toggleFilter">
          {{ $t('general.filter') }}
          <template #right="slotProps"><BaseIcon :name="showFilters ? 'XMarkIcon' : 'FunnelIcon'" :class="slotProps.class" /></template>
        </BaseButton>
        <button v-if="view !== 'track-live'" type="button" class="rounded-md border border-line-default px-3 py-2 text-sm text-body" :disabled="loading" @click="load"><BaseIcon name="ArrowPathIcon" class="mr-1 inline size-4" />{{ $t('lr_dispatch.refresh') }}</button>
      </div>
    </header>
    <nav class="flex gap-2 border-b border-line-default"><button v-for="item in views" :key="item" type="button" class="border-b-2 px-4 py-2 text-sm font-medium" :class="view === item ? 'border-primary-500 text-primary-600' : 'border-transparent text-muted'" @click="view = item">{{ $t(`lr_dispatch.views.${item}`) }}</button></nav>
    <p v-if="error && view !== 'track-live'" class="rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>
    <template v-if="workspace && view !== 'track-live'">
      <section class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
        <div v-for="kpi in kpis" :key="kpi.key" class="rounded-lg border border-line-default bg-surface p-3"><p class="text-xs text-subtle">{{ $t(`lr_dispatch.kpis.${kpi.key}`) }}</p><p class="mt-1 text-lg font-semibold" :class="kpi.danger ? 'text-danger' : 'text-heading'">{{ kpi.value }}</p></div>
      </section>
      <BaseFilterWrapper :show="showFilters" :row-on-xl="true" @clear="resetFilters">
        <BaseInputGroup :label="$t('customers.customer', 1)">
          <BaseCustomerSelectInput
            v-model="filters.customerId"
            :placeholder="$t('customers.type_or_click')"
            value-prop="id"
            label="name"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lr_dispatch.lr_number_search')" class="xl:min-w-64 xl:flex-1">
          <BaseInput v-model="filters.lrNumber" type="search">
            <template #left="slotProps"><BaseIcon name="HashtagIcon" :class="slotProps.class" /></template>
          </BaseInput>
        </BaseInputGroup>
      </BaseFilterWrapper>
      <template v-if="view === 'board'">
        <section class="md:hidden">
          <div class="sticky z-10 -mx-4 border-y border-line-default glass px-4 py-2" :style="{ top: 'var(--app-top-inset)' }">
            <div class="flex gap-2 overflow-x-auto [scrollbar-width:none]" role="tablist" :aria-label="$t('lr_dispatch.all_stages')">
              <button
                v-for="column in mobileColumns"
                :id="`dispatch-stage-tab-${column.status}`"
                :key="column.status"
                type="button"
                role="tab"
                class="flex h-9 shrink-0 items-center gap-2 whitespace-nowrap rounded-full border px-3.5 text-sm font-medium focus:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                :class="activeMobileColumn?.status === column.status ? 'border-transparent bg-heading text-surface' : 'border-line-default bg-surface text-body'"
                :aria-selected="activeMobileColumn?.status === column.status"
                aria-controls="dispatch-stage-panel"
                :tabindex="activeMobileColumn?.status === column.status ? 0 : -1"
                @click="activeStage = column.status"
                @keydown.left.prevent="moveMobileStage(-1)"
                @keydown.right.prevent="moveMobileStage(1)"
                @keydown.home.prevent="selectMobileStageEdge(0)"
                @keydown.end.prevent="selectMobileStageEdge(-1)"
              >
                <span class="size-2 rounded-full" :class="statusColor(column.status)" />
                {{ $t(`lr_dispatch.stages.${column.status}`) }}
                <span class="text-xs tabular opacity-70">{{ column.cards.length }}</span>
              </button>
            </div>
          </div>
          <div
            v-if="activeMobileColumn"
            id="dispatch-stage-panel"
            role="tabpanel"
            :aria-labelledby="`dispatch-stage-tab-${activeMobileColumn.status}`"
            class="mt-3 rounded-lg bg-surface-secondary p-2"
          >
            <div class="space-y-2">
              <LrWorkspaceCard v-for="card in activeMobileColumn.cards" :key="card.id" :card="card" />
              <p v-if="!activeMobileColumn.cards.length" class="p-4 text-center text-sm text-subtle">{{ $t('lr_dispatch.empty_stage') }}</p>
            </div>
          </div>
        </section>
        <section class="hidden gap-4 md:grid md:grid-cols-2 xl:grid-cols-4">
          <div v-for="column in filteredColumns" :key="column.status" class="min-w-0 rounded-lg bg-surface-secondary p-2">
            <div class="mb-3 flex items-center justify-between px-1"><h2 class="flex items-center gap-2 font-semibold text-heading"><span class="size-2 rounded-full" :class="statusColor(column.status)" />{{ $t(`lr_dispatch.stages.${column.status}`) }}</h2><span class="rounded-full bg-surface-tertiary px-2 py-0.5 text-xs text-muted">{{ column.cards.length }}</span></div>
            <div class="space-y-2"><LrWorkspaceCard v-for="card in column.cards" :key="card.id" :card="card" /><p v-if="!column.cards.length" class="p-4 text-center text-sm text-subtle">{{ $t('lr_dispatch.empty_stage') }}</p></div>
          </div>
        </section>
      </template>
      <section v-else-if="view === 'trips'" class="grid gap-4 lg:grid-cols-2">
        <article v-for="trip in filteredTrips" :key="trip.id" class="rounded-lg border border-line-default bg-surface p-4" :class="{ 'print-trip': printTripId === trip.id }">
          <div class="flex items-start justify-between gap-3"><div><router-link v-if="workspace.capabilities.view_documents" :to="trip.view_url" class="font-semibold text-primary-600">{{ trip.number }}</router-link><span v-else class="font-semibold text-heading">{{ trip.number }}</span><h3 class="mt-1 text-lg font-semibold text-heading">{{ trip.lorry_no || '-' }}</h3><p class="text-sm text-muted">{{ trip.formatted_date }} · {{ trip.driver || '-' }} · {{ trip.owner || '-' }}</p></div><span class="rounded bg-surface-tertiary px-2 py-1 text-xs font-semibold text-muted">{{ trip.status }}</span></div>
          <div class="mt-3 grid grid-cols-3 gap-2 text-center text-sm"><div class="rounded bg-surface-secondary p-2"><p class="text-xs text-subtle">{{ $t('lr_dispatch.lrs') }}</p><p class="font-semibold text-heading">{{ trip.lr_count }}</p></div><div class="rounded bg-surface-secondary p-2"><p class="text-xs text-subtle">{{ $t('lr_dispatch.pod') }}</p><p class="font-semibold text-heading">{{ trip.pod_count }}/{{ trip.lr_count }}</p></div><div class="rounded bg-surface-secondary p-2"><p class="text-xs text-subtle">{{ $t('lr_dispatch.kpis.attention') }}</p><p class="font-semibold text-heading">{{ trip.attention }}</p></div></div>
          <div class="mt-3 flex flex-wrap gap-2"><router-link v-for="lr in trip.lrs" :key="lr.id" :to="`/admin/modules/lr-receipts/dispatch-board/${lr.id}/related-documents`" class="rounded border border-line-default px-2 py-1 text-xs text-body">{{ lr.number }} · {{ lr.from }} → {{ lr.to }} · {{ lr.has_pod ? 'POD ✓' : lr.pod_pending ? 'POD ?' : 'POD —' }}</router-link></div>
          <div class="mt-3 flex justify-end text-sm"><button type="button" class="text-primary-600" @click="printTrip(trip.id)">{{ $t('lr_dispatch.print_manifest') }}</button></div>
        </article>
      </section>
    </template>
    <LrLiveTracking v-if="view === 'track-live'" :client="props.client" />
  </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type { AxiosInstance } from 'axios'
import { lrWorkspace } from '../api'
import LrWorkspaceCard from '../components/LrWorkspaceCard.vue'
import LrLiveTracking from '../components/LrLiveTracking.vue'
import { periodPresets, periodRange } from '../support/period'
import type { PeriodValue } from '../support/period'
import type { LrDispatchCard, LrDispatchStatus, LrWorkspace } from '../types/lr-dispatch'

interface Filters { customerId: string | number, lrNumber: string }
const { t } = useI18n()
const props = defineProps<{ client: AxiosInstance }>()
const workspace = ref<LrWorkspace | null>(null)
const loading = ref(false)
const error = ref('')
const lastUpdated = ref('')
const printTripId = ref<number | null>(null)
const view = ref('board')
const activeStage = ref<LrDispatchStatus>('BOOKED')
const views = computed(() => ['board', 'trips', ...(workspace.value?.capabilities.view_tracking ? ['track-live'] : [])])
const filters = reactive<Filters>({ customerId: '', lrNumber: '' })
const period = ref<PeriodValue>({ preset: 'month', ...periodRange('month') })
const showFilters = ref(false)
let timer: ReturnType<typeof setInterval> | undefined
let loadSequence = 0

const kpis = computed(() => {
  const s = workspace.value?.summary
  return s ? [
    { key: 'total_lrs', value: s.total_lrs },
    { key: 'in_transit', value: s.in_transit },
    { key: 'attention', value: s.attention, danger: s.attention > 0 },
    { key: 'pod_missing', value: s.pod_missing, danger: s.pod_missing > 0 },
    { key: 'not_invoiced', value: s.not_invoiced },
  ] : []
})
const periodOptions = computed(() => periodPresets(t))
const periodSummary = computed(() => {
  const from = workspace.value?.period.from || period.value.from
  const to = workspace.value?.period.to || period.value.to
  return from && to ? `${from} – ${to}` : ''
})
function matches(card: LrDispatchCard): boolean {
  const query = filters.lrNumber.trim().toLowerCase()
  return (!filters.customerId || card.consignor_id === Number(filters.customerId))
    && (!query || card.number.toLowerCase().includes(query))
}
const filteredColumns = computed(() => workspace.value?.columns.map(column => ({ ...column, cards: column.cards.filter(matches) })) || [])
const visibleCards = computed(() => filteredColumns.value.flatMap(column => column.cards))
const visibleCardById = computed(() => new Map(visibleCards.value.map(card => [card.id, card])))
const mobileColumns = computed(() => filteredColumns.value)
const activeMobileColumn = computed(() => mobileColumns.value.find(column => column.status === activeStage.value) ?? mobileColumns.value[0])
function focusMobileStage(status: LrDispatchStatus): void {
  activeStage.value = status
  void nextTick(() => document.getElementById(`dispatch-stage-tab-${status}`)?.focus())
}
function moveMobileStage(direction: number): void {
  const current = mobileColumns.value.findIndex(column => column.status === activeMobileColumn.value?.status)
  const next = (current + direction + mobileColumns.value.length) % mobileColumns.value.length
  const column = mobileColumns.value[next]
  if (column) focusMobileStage(column.status)
}
function selectMobileStageEdge(index: number): void {
  const column = index < 0 ? mobileColumns.value.at(-1) : mobileColumns.value[0]
  if (column) focusMobileStage(column.status)
}
const filteredTrips = computed(() => {
  return workspace.value?.trips.map((trip) => {
    const lrs = trip.lrs.filter(lr => visibleCardById.value.has(lr.id))
    return {
      ...trip,
      lrs,
      lr_count: lrs.length,
      pod_count: lrs.filter(lr => lr.has_pod).length,
      pod_pending_count: lrs.filter(lr => lr.pod_pending).length,
      attention: lrs.filter(lr => visibleCardById.value.get(lr.id)?.needs_attention).length,
    }
  }).filter(trip => trip.lrs.length > 0) || []
})
function changePeriod(): void {
  void load()
}
async function load(): Promise<void> {
  const sequence = ++loadSequence
  loading.value = true
  try {
    const response = await lrWorkspace(props.client, { from: period.value.from || '', to: period.value.to || '' })
    if (sequence !== loadSequence) return
    workspace.value = response.data
    lastUpdated.value = new Date().toLocaleTimeString()
    error.value = ''
  } catch {
    if (sequence === loadSequence) error.value = t('lr_dispatch.load_error')
  } finally {
    if (sequence === loadSequence) loading.value = false
  }
}
function toggleFilter(): void {
  if (showFilters.value) resetFilters()
  showFilters.value = !showFilters.value
}
function resetFilters(): void {
  Object.assign(filters, { customerId: '', lrNumber: '' })
}
function statusColor(status: string): string {
  return ({ BOOKED: 'bg-status-blue', IN_TRANSIT: 'bg-status-yellow', DELIVERED: 'bg-status-green', SETTLED: 'bg-status-purple' } as Record<string, string>)[status]
}
async function printTrip(id: number): Promise<void> {
  printTripId.value = id
  await nextTick()
  window.print()
  printTripId.value = null
}
onMounted(() => {
  try {
    const stored = JSON.parse(sessionStorage.getItem('lr-dispatch.filters') || 'null')
    if (stored?.period && typeof stored.period.preset === 'string') {
      period.value = {
        preset: stored.period.preset,
        from: stored.period.from || null,
        to: stored.period.to || null,
      }
    }
    Object.assign(filters, {
      customerId: stored?.filters?.customerId || '',
      lrNumber: stored?.filters?.lrNumber || '',
    })
  } catch { /* Use the default period and empty filters when storage is unavailable. */ }
  void load()
  timer = setInterval(() => { if (document.visibilityState === 'visible' && view.value !== 'track-live') void load() }, 60000)
})
onBeforeUnmount(() => {
  sessionStorage.setItem('lr-dispatch.filters', JSON.stringify({ period: period.value, filters }))
  if (timer) clearInterval(timer)
})
</script>

<style>
@media print {
  body * { visibility: hidden; }
  .print-trip, .print-trip * { visibility: visible; }
  .print-trip { position: absolute; inset: 0 auto auto 0; width: 100%; border: 0; }
}
</style>
