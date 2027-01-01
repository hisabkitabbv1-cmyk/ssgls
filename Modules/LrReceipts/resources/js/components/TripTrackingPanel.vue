<template>
  <div class="mt-4 space-y-4">
    <BaseCard>
      <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="flex flex-wrap items-center gap-2.5">
          <h2 class="font-semibold text-section text-heading">Tracking Details</h2>
          <TransportStatusBadge kind="tracking" :status="tracking?.status || (trip.selected_device_id ? 'WAITING' : 'UNTRACKED')" />
        </div>
        <div class="flex flex-wrap gap-2">
          <BaseButton variant="white" size="sm" :loading="loading" :disabled="loading" @click="emit('refresh')">
            Refresh
          </BaseButton>
          <BaseButton v-if="canEdit" variant="primary-outline" size="sm" @click="emit('editTracking')">
            {{ trip.selected_device_id ? 'Edit Tracking' : 'Register Tracking' }}
          </BaseButton>
          <a
            v-if="tracking?.position?.maps_url"
            :href="tracking.position.maps_url"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center rounded-lg border border-line-default bg-surface px-3 py-1.5 text-xs font-medium text-heading hover:bg-hover"
          >
            Open in Maps
          </a>
        </div>
      </div>

      <p v-if="error" class="mt-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>
      <p v-else-if="tracking?.traccar_unavailable" class="mt-4 rounded bg-alert-warning-bg p-3 text-sm text-alert-warning-text">
        The live tracking service is temporarily unreachable. Showing saved Trip driver details.
      </p>

      <dl class="mt-5 grid grid-cols-2 gap-4 text-sm md:grid-cols-3">
        <div>
          <dt class="text-subtle">From</dt>
          <dd class="mt-1 font-medium text-heading">{{ tracking?.from || '-' }}</dd>
        </div>
        <div>
          <dt class="text-subtle">To</dt>
          <dd class="mt-1 font-medium text-heading">{{ tracking?.to || '-' }}</dd>
        </div>
        <div>
          <dt class="text-subtle">Driver Name</dt>
          <dd class="mt-1 font-medium text-heading">{{ tracking?.driver_name || trip.driver_name || '-' }}</dd>
        </div>
        <div>
          <dt class="text-subtle">Phone Number</dt>
          <dd class="mt-1 font-medium text-heading">{{ tracking?.driver_phone || trip.driver_phone || '-' }}</dd>
        </div>
        <div>
          <dt class="text-subtle">Driver Location (City)</dt>
          <dd class="mt-1 font-medium text-heading">{{ cityText }}</dd>
        </div>
        <div>
          <dt class="text-subtle">Last GPS Fix</dt>
          <dd class="mt-1 font-medium text-heading">{{ fixTimeText }}</dd>
        </div>
        <div class="col-span-2 md:col-span-3">
          <dt class="text-subtle">Full Address</dt>
          <dd class="mt-1 font-medium text-heading">{{ addressText }}</dd>
        </div>
      </dl>
    </BaseCard>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { Trip, TripTracking } from '../types/transport'
import TransportStatusBadge from './TransportStatusBadge.vue'

const props = defineProps<{
  trip: Trip
  tracking: TripTracking | null
  loading: boolean
  error: string
  canEdit: boolean
}>()

const emit = defineEmits<{ refresh: [], editTracking: [] }>()

const cityText = computed(() => {
  const pos = props.tracking?.position
  if (!pos) return '-'
  return pos.city || pos.address || `${pos.latitude.toFixed(5)}, ${pos.longitude.toFixed(5)}`
})

const addressText = computed(() => {
  const pos = props.tracking?.position
  if (!pos) {
    return props.trip.selected_device_id ? 'Waiting for GPS position from Traccar Client' : 'No tracking device registered for this Trip.'
  }
  return pos.address || `${pos.latitude.toFixed(5)}, ${pos.longitude.toFixed(5)}`
})

const fixTimeText = computed(() => {
  const fix = props.tracking?.position?.fix_time
  if (!fix) return '-'
  const date = new Date(fix)
  return Number.isNaN(date.getTime())
    ? fix
    : new Intl.DateTimeFormat('en-IN', { dateStyle: 'medium', timeStyle: 'short' }).format(date)
})
</script>
