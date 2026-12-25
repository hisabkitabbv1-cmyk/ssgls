<template>
  <article class="rounded-lg border border-line-default bg-surface p-4">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <router-link :to="trip.view_url" class="text-sm font-semibold text-primary-600">{{ trip.number }}</router-link>
        <h3 class="mt-1 break-words text-lg font-semibold text-heading">{{ trip.lorry_no || trip.number }}</h3>
        <p class="text-sm text-muted">{{ trip.driver || $t('lr_tracking.no_driver') }}<span v-if="trip.driver_phone"> · {{ trip.driver_phone }}</span></p>
      </div>
      <span class="shrink-0 rounded-full px-2 py-1 text-xs font-medium" :class="statusBadge">{{ $t(`lr_tracking.statuses.${trip.status}`) }}</span>
    </div>
    <div class="mt-3 flex flex-wrap gap-2">
      <span v-for="lr in trip.lrs" :key="lr.id" class="rounded border border-line-default px-2 py-1 text-xs text-body">{{ lr.number }}<span v-if="lr.from || lr.to"> · {{ lr.from || '—' }} → {{ lr.to || '—' }}</span></span>
    </div>

    <section class="mt-4 rounded-md bg-surface-secondary p-3" :aria-label="$t('lr_tracking.location')">
      <template v-if="trip.position">
        <p class="font-medium text-heading">{{ trip.position.address || $t('lr_tracking.address_unavailable') }}</p>
        <p class="mt-1 text-xs text-muted">{{ $t('lr_tracking.coordinates') }}: {{ trip.position.latitude.toFixed(6) }}, {{ trip.position.longitude.toFixed(6) }}</p>
        <div class="mt-2 flex flex-wrap items-center gap-3 text-sm">
          <a :href="mapsUrl" target="_blank" rel="noopener noreferrer" class="font-medium text-primary-600">{{ $t('lr_tracking.open_maps') }}</a>
          <a v-if="trip.position.address" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer" class="text-xs text-muted">{{ $t('lr_tracking.osm_attribution') }}</a>
        </div>
        <dl class="mt-3 grid grid-cols-3 gap-2 text-sm">
          <div><dt class="text-xs text-subtle">{{ $t('lr_tracking.last_gps') }}</dt><dd class="mt-1 text-body" :title="formatDate(trip.position.fix_time)">{{ relativeTime(trip.position.server_time) }}</dd></div>
          <div><dt class="text-xs text-subtle">{{ $t('lr_tracking.speed') }}</dt><dd class="mt-1 text-body">{{ trip.position.speed_kmh ?? '—' }}<span v-if="trip.position.speed_kmh != null"> km/h</span></dd></div>
          <div><dt class="text-xs text-subtle">{{ $t('lr_tracking.accuracy') }}</dt><dd class="mt-1 text-body">{{ trip.position.accuracy ?? '—' }}<span v-if="trip.position.accuracy != null"> m</span></dd></div>
        </dl>
      </template>
      <p v-else class="text-sm text-muted">{{ trip.assignment ? $t('lr_tracking.no_position') : $t('lr_tracking.not_started') }}</p>
    </section>

    <div class="mt-4 border-t border-line-default pt-4">
      <p class="text-sm text-body"><span class="font-medium">{{ $t('lr_tracking.device') }}:</span> {{ trip.assignment?.device.label || $t('lr_tracking.no_device') }}</p>
      <template v-if="canManage">
        <label class="mt-3 block text-sm text-body"><span class="mb-1 block">{{ trip.assignment ? $t('lr_tracking.change_phone') : $t('lr_tracking.choose_device') }}</span>
          <select v-model.number="selectedDeviceId" class="w-full" :disabled="busy"><option :value="0" disabled>{{ $t('lr_tracking.choose_device') }}</option><option v-for="device in devices" :key="device.id" :value="device.id">{{ device.label }} · {{ device.driver_name || '—' }}</option></select>
        </label>
        <div class="mt-3 flex flex-wrap gap-2">
          <button type="button" class="rounded-md bg-btn-primary px-3 py-2 text-sm text-white" :disabled="busy || !selectedDeviceId || !devices.length || selectedDeviceId === trip.assignment?.device.id" @click="$emit('start')">{{ trip.assignment ? $t('lr_tracking.change_device_action') : $t('lr_tracking.start') }}</button>
          <button type="button" class="rounded-md border border-line-default px-3 py-2 text-sm text-body" :disabled="busy" @click="$emit('register')">{{ $t('lr_tracking.register_first') }}</button>
          <button v-if="trip.assignment" type="button" class="rounded-md border border-danger px-3 py-2 text-sm text-danger" :disabled="busy" @click="$emit('stop')">{{ $t('lr_tracking.stop') }}</button>
        </div>
        <p v-if="!devices.length && !trip.assignment" class="mt-2 text-sm text-muted">{{ $t('lr_tracking.no_devices') }}</p>
      </template>
    </div>
    <div class="mt-4 flex justify-end border-t border-line-default pt-3"><button type="button" class="text-sm text-primary-600" :disabled="refreshing" @click="$emit('refresh')">{{ $t('lr_dispatch.refresh') }}</button></div>
  </article>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import type { TrackingDevice, TrackingTrip } from '../types/lr-tracking'

const props = defineProps<{
  trip: TrackingTrip
  devices: TrackingDevice[]
  canManage: boolean
  busy: boolean
  refreshing: boolean
}>()
defineEmits<{ start: [], stop: [], register: [], refresh: [] }>()
const selectedDeviceId = defineModel<number>({ required: true })
const { t } = useI18n()

const mapsUrl = computed(() => {
  if (!props.trip.position) return ''
  return `https://www.google.com/maps/search/?api=1&query=${props.trip.position.latitude},${props.trip.position.longitude}`
})
const statusBadge = computed(() => ({
  'bg-alert-success-bg text-alert-success-text': props.trip.status === 'LIVE',
  'bg-alert-warning-bg text-alert-warning-text': ['DELAYED', 'STALE', 'WAITING'].includes(props.trip.status),
  'bg-alert-error-bg text-alert-error-text': props.trip.status === 'OFFLINE',
  'bg-surface-tertiary text-muted': props.trip.status === 'UNTRACKED',
}))
function relativeTime(value: string): string {
  const seconds = Math.max(0, Math.floor((Date.now() - new Date(value).getTime()) / 1000))
  if (seconds < 60) return t('lr_tracking.seconds_ago', { count: seconds })
  const minutes = Math.floor(seconds / 60)
  if (minutes < 60) return t('lr_tracking.minutes_ago', { count: minutes })
  return formatDate(value)
}
function formatDate(value: string): string {
  return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
}
</script>
