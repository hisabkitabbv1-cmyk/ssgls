<template>
  <section class="space-y-4" aria-labelledby="track-live-heading">
    <div class="flex flex-col justify-between gap-3 xl:flex-row xl:items-center">
      <div>
        <h2 id="track-live-heading" class="text-lg font-semibold text-heading">{{ $t('lr_tracking.title') }}</h2>
        <p class="text-sm text-muted">{{ $t('lr_tracking.subtitle') }}</p>
        <p v-if="lastUpdated" class="mt-1 text-xs text-subtle">{{ $t('lr_tracking.updated', { time: lastUpdated }) }}</p>
      </div>
      <div class="flex flex-wrap gap-2">
        <button type="button" class="rounded-md border border-line-default px-3 py-2 text-sm text-body" :disabled="loading" @click="refresh">
          {{ $t('lr_dispatch.refresh') }}
        </button>
        <template v-if="live?.capabilities.manage">
          <button type="button" class="rounded-md border border-line-default px-3 py-2 text-sm text-body" @click="openDevices()">{{ $t('lr_tracking.devices') }}</button>
        </template>
      </div>
    </div>

    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 xl:grid-cols-6">
      <button v-for="counter in counters" :key="counter.key" type="button" class="rounded-lg border bg-surface p-3 text-left" :class="statusFilter === counter.key ? 'border-primary-500' : 'border-line-default'" @click="statusFilter = statusFilter === counter.key ? '' : counter.key">
        <span class="block text-xs text-subtle">{{ $t(`lr_tracking.summary.${counter.key}`) }}</span>
        <span class="mt-1 block text-xl font-semibold text-heading">{{ counter.value }}</span>
      </button>
    </div>

    <p v-if="error" role="alert" class="rounded-md bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>

    <div class="flex flex-col gap-2 md:flex-row">
      <label class="flex-1 text-sm text-body">
        <span class="sr-only">{{ $t('lr_tracking.search') }}</span>
        <input v-model="search" type="search" class="w-full" :placeholder="$t('lr_tracking.search')" />
      </label>
      <label class="text-sm text-body">
        <span class="sr-only">{{ $t('lr_tracking.status') }}</span>
        <select v-model="statusFilter" class="w-full md:w-52">
          <option value="">{{ $t('lr_tracking.all_statuses') }}</option>
          <option v-for="status in statuses" :key="status" :value="status">{{ $t(`lr_tracking.statuses.${status}`) }}</option>
        </select>
      </label>
    </div>

    <section class="grid items-start gap-4 xl:grid-cols-2" :aria-label="$t('lr_tracking.trips')">
      <p v-if="loading && !live" class="rounded-lg border border-line-default bg-surface p-5 text-sm text-muted">{{ $t('lr_dispatch.loading') }}</p>
      <p v-else-if="!filteredTrips.length" class="rounded-lg border border-line-default bg-surface p-5 text-sm text-muted">{{ $t('lr_tracking.empty') }}</p>
      <LrTrackingTripCard
        v-for="trip in filteredTrips"
        :key="trip.id"
        v-model="deviceSelections[trip.id]"
        :trip="trip"
        :devices="availableDevices(trip)"
        :can-manage="live?.capabilities.manage === true"
        :busy="savingLorryId === trip.id"
        :refreshing="loading"
        @start="startTrip(trip)"
        @stop="stopTrip(trip)"
        @register="openDevices(trip.id)"
        @refresh="refresh"
      />
    </section>

    <div v-if="modal" class="fixed inset-0 z-[1000] flex items-center justify-center bg-black/40 p-4" role="presentation" @click.self="closeModal">
      <section ref="dialogElement" tabindex="-1" class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-lg border border-line-default bg-surface p-5 shadow-xl" role="dialog" aria-modal="true" aria-labelledby="devices-tracking-title">
        <div class="flex items-center justify-between gap-4">
          <h3 id="devices-tracking-title" class="text-lg font-semibold text-heading">{{ $t('lr_tracking.devices') }}</h3>
          <button type="button" class="rounded-md border border-line-default px-3 py-1 text-sm text-body" :aria-label="$t('general.close')" @click="closeModal">×</button>
        </div>
        <template v-if="modal === 'devices'">
          <p class="mt-4 text-sm text-muted">{{ $t('lr_tracking.device_explanation') }}</p>
          <div class="mt-4 space-y-2">
            <article v-for="device in devices" :key="device.id" class="rounded-md border border-line-default p-3 text-sm">
              <p class="font-medium text-heading">{{ device.label }}</p>
              <p class="text-muted">{{ device.driver_name || '—' }}<span v-if="device.driver_phone"> · {{ device.driver_phone }}</span></p>
              <template v-if="device.setup">
                <p class="mt-2 text-xs text-subtle">{{ $t('lr_tracking.server_url') }}: <code class="break-all text-body">{{ device.setup.server_url || '—' }}</code></p>
                <p class="text-xs text-subtle">{{ $t('lr_tracking.device_id') }}: <code class="break-all text-body">{{ device.setup.device_id }}</code></p>
              </template>
            </article>
          </div>
          <form class="mt-5 space-y-3 border-t border-line-default pt-4" @submit.prevent="registerDevice">
            <h4 class="font-medium text-heading">{{ $t('lr_tracking.add_device') }}</h4>
            <label class="block text-sm text-body"><span class="mb-1 block">{{ $t('lr_tracking.device_label') }}</span><input v-model.trim="deviceForm.label" required maxlength="100" class="w-full" /></label>
            <div class="grid gap-3 md:grid-cols-2">
              <label class="block text-sm text-body"><span class="mb-1 block">{{ $t('lr_tracking.driver_name') }}</span><input v-model.trim="deviceForm.driver_name" class="w-full" /></label>
              <label class="block text-sm text-body"><span class="mb-1 block">{{ $t('lr_tracking.driver_phone') }}</span><input v-model.trim="deviceForm.driver_phone" maxlength="40" class="w-full" /></label>
            </div>
            <button type="submit" class="rounded-md bg-btn-primary px-3 py-2 text-sm text-white" :disabled="saving">{{ $t('lr_tracking.register') }}</button>
          </form>
          <div v-if="lastSetup" class="mt-4 rounded-md bg-alert-success-bg p-3 text-sm text-alert-success-text">
            <p class="font-medium">{{ $t('lr_tracking.setup_created') }}</p>
            <p class="mt-2">{{ $t('lr_tracking.server_url') }}: <code class="break-all">{{ lastSetup.server_url || '—' }}</code></p>
            <p>{{ $t('lr_tracking.device_id') }}: <code class="break-all">{{ lastSetup.device_id }}</code></p>
            <p class="mt-2">{{ $t('lr_tracking.setup_steps') }}</p>
          </div>
          <button v-if="registrationLorryId" type="button" class="mt-4 rounded-md bg-btn-primary px-3 py-2 text-sm text-white" @click="closeModal">{{ $t('lr_tracking.back_to_card') }}</button>
        </template>
        <p v-if="modalError" role="alert" class="mt-4 rounded-md bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ modalError }}</p>
      </section>
    </div>
  </section>
</template>


<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import type { AxiosInstance } from 'axios'
import { lrTrackingDevices, lrTrackingLive, registerLrTrackingDevice, startLrTracking, stopLrTracking } from '../api'
import type { TrackingDevice, TrackingLive, TrackingStatus, TrackingTrip } from '../types/lr-tracking'
import LrTrackingTripCard from './LrTrackingTripCard.vue'

const props = defineProps<{ client: AxiosInstance }>()
const { t } = useI18n()
const live = ref<TrackingLive | null>(null)
const devices = ref<TrackingDevice[]>([])
const loading = ref(false)
const error = ref('')
const lastUpdated = ref('')
const search = ref('')
const statusFilter = ref('')
const dialogElement = ref<HTMLElement | null>(null)
const modal = ref<'devices' | null>(null)
const modalError = ref('')
const saving = ref(false)
const savingLorryId = ref<number | null>(null)
const registrationLorryId = ref<number | null>(null)
const lastSetup = ref<TrackingDevice['setup'] | null>(null)
const deviceForm = reactive({ label: '', driver_name: '', driver_phone: '' })
const deviceSelections = reactive<Record<number, number>>({})
const statuses: TrackingStatus[] = ['LIVE', 'DELAYED', 'STALE', 'OFFLINE', 'WAITING', 'UNTRACKED']
let previousFocus: HTMLElement | null = null
let timer: ReturnType<typeof setInterval> | undefined
let loadSequence = 0

const counters = computed(() => {
  const summary = live.value?.summary
  return ['active', 'live', 'delayed', 'stale', 'offline', 'untracked'].map(key => ({
    key, value: summary?.[key as keyof TrackingLive['summary']] ?? 0,
  }))
})
const activeDevices = computed(() => devices.value.filter(device => device.status === 'ACTIVE'))
const filteredTrips = computed(() => {
  const query = search.value.trim().toLowerCase()
  return live.value?.trips.filter((trip) => {
    const matchesStatus = !statusFilter.value
      || (statusFilter.value === 'active' ? trip.assignment !== null : trip.status.toLowerCase() === statusFilter.value.toLowerCase())
    const haystack = [trip.number, trip.lorry_no, trip.driver, trip.driver_phone, ...trip.lrs.flatMap(lr => [lr.number, lr.from, lr.to])]
      .filter(Boolean).join(' ').toLowerCase()
    return matchesStatus && (!query || haystack.includes(query))
  }) || []
})
function availableDevices(trip: TrackingTrip): TrackingDevice[] {
  const busyIds = new Set((live.value?.trips || [])
    .filter(other => other.id !== trip.id)
    .map(other => other.assignment?.device.id)
    .filter((id): id is number => typeof id === 'number'))
  return activeDevices.value.filter(device => !busyIds.has(device.id))
}

async function load(): Promise<void> {
  const sequence = ++loadSequence
  loading.value = true
  try {
    const response = await lrTrackingLive(props.client)
    if (sequence !== loadSequence) return
    live.value = response.data
    lastUpdated.value = new Date().toLocaleTimeString()
    error.value = ''
    for (const trip of live.value.trips) {
      const available = availableDevices(trip)
      const current = trip.assignment?.device.id
      if (!deviceSelections[trip.id] || !available.some(device => device.id === deviceSelections[trip.id])) {
        deviceSelections[trip.id] = current ?? available[0]?.id ?? 0
      }
    }
  } catch (cause) {
    if (sequence === loadSequence) error.value = messageFor(cause, t('lr_tracking.load_error'))
  } finally {
    if (sequence === loadSequence) loading.value = false
  }
}
async function refresh(): Promise<void> {
  await Promise.all([load(), loadDevices()])
}
function messageFor(cause: unknown, fallback: string): string {
  const response = (cause as { response?: { data?: { message?: string } } })?.response
  return response?.data?.message || fallback
}
async function loadDevices(): Promise<void> {
  try {
    devices.value = (await lrTrackingDevices(props.client)).data
    for (const trip of live.value?.trips || []) {
      if (!deviceSelections[trip.id]) deviceSelections[trip.id] = trip.assignment?.device.id ?? availableDevices(trip)[0]?.id ?? 0
    }
  } catch (cause) {
    modalError.value = messageFor(cause, t('lr_tracking.devices_error'))
  }
}
async function openDevices(lorryId?: number): Promise<void> {
  registrationLorryId.value = lorryId ?? null
  modal.value = 'devices'
  modalError.value = ''
  await loadDevices()
}
function closeModal(): void {
  modal.value = null
  modalError.value = ''
  registrationLorryId.value = null
  lastSetup.value = null
}
watch(modal, async (value) => {
  if (value) {
    previousFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null
    await nextTick()
    dialogElement.value?.querySelector<HTMLElement>('button')?.focus()
  } else {
    previousFocus?.focus()
    previousFocus = null
  }
})
function handleDialogKeydown(event: KeyboardEvent): void {
  if (!modal.value) return
  if (event.key === 'Escape') {
    event.preventDefault()
    closeModal()
    return
  }
  if (event.key !== 'Tab' || !dialogElement.value) return
  const focusable = Array.from(dialogElement.value.querySelectorAll<HTMLElement>('button, a[href], input, select, textarea, [tabindex]:not([tabindex="-1"])'))
    .filter(element => !element.hasAttribute('disabled'))
  if (!focusable.length) return
  const first = focusable[0]
  const last = focusable[focusable.length - 1]
  if (event.shiftKey && document.activeElement === first) {
    event.preventDefault()
    last.focus()
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault()
    first.focus()
  }
}
async function registerDevice(): Promise<void> {
  saving.value = true
  modalError.value = ''
  try {
    const response = await registerLrTrackingDevice(props.client, {
      label: deviceForm.label,
      driver_name: deviceForm.driver_name || null,
      driver_phone: deviceForm.driver_phone || null,
    })
    lastSetup.value = response.data.setup || null
    if (registrationLorryId.value) deviceSelections[registrationLorryId.value] = response.data.id
    Object.assign(deviceForm, { label: '', driver_name: '', driver_phone: '' })
    await loadDevices()
  } catch (cause) {
    modalError.value = messageFor(cause, t('lr_tracking.register_error'))
  } finally {
    saving.value = false
  }
}
async function startTrip(trip: TrackingTrip): Promise<void> {
  const deviceId = deviceSelections[trip.id]
  if (!deviceId) return
  savingLorryId.value = trip.id
  error.value = ''
  try {
    await startLrTracking(props.client, trip.id, deviceId)
    await load()
  } catch (cause) {
    error.value = messageFor(cause, t('lr_tracking.start_error'))
  } finally {
    savingLorryId.value = null
  }
}
async function stopTrip(trip: TrackingTrip): Promise<void> {
  if (!window.confirm(t('lr_tracking.stop_confirm'))) return
  savingLorryId.value = trip.id
  error.value = ''
  try {
    await stopLrTracking(props.client, trip.id)
    deviceSelections[trip.id] = 0
    await load()
  } catch (cause) {
    error.value = messageFor(cause, t('lr_tracking.stop_error'))
  } finally {
    savingLorryId.value = null
  }
}
onMounted(async () => {
  document.addEventListener('keydown', handleDialogKeydown)
  await Promise.all([load(), loadDevices()])
  const seconds = Math.max(10, live.value?.refresh_seconds || 25)
  timer = setInterval(() => {
    if (document.visibilityState === 'visible' && !modal.value) void load()
  }, seconds * 1000)
})
onBeforeUnmount(() => {
  document.removeEventListener('keydown', handleDialogKeydown)
  if (timer) clearInterval(timer)
})
</script>
