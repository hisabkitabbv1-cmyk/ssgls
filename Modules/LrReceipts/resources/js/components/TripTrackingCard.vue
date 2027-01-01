<template>
  <button
    type="button"
    class="w-full border-t border-line-light px-4 py-4 text-left transition-colors"
    :class="active ? 'bg-primary-50' : 'hover:bg-hover'"
    :aria-pressed="active"
    @click="emit('select')"
  >
    <div class="mb-3 flex items-center justify-between gap-3">
      <div class="flex items-center gap-2">
        <span class="text-sm font-semibold text-heading">Tracking</span>
        <TransportStatusBadge kind="tracking" :status="status" />
      </div>
      <BaseIcon name="ChevronRightIcon" class="size-4 text-subtle" />
    </div>
    <dl class="grid grid-cols-2 gap-x-4 gap-y-3">
      <div>
        <dt class="text-xs text-muted">Driver</dt>
        <dd class="mt-0.5 truncate text-xs font-medium text-heading">{{ driverName }}</dd>
      </div>
      <div>
        <dt class="text-xs text-muted">Phone</dt>
        <dd class="mt-0.5 truncate text-xs font-medium text-heading">{{ driverPhone }}</dd>
      </div>
      <div class="col-span-2">
        <dt class="text-xs text-muted">Location</dt>
        <dd class="mt-0.5 truncate text-xs font-medium text-heading">{{ locationText }}</dd>
      </div>
    </dl>
  </button>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { Trip, TripTracking } from '../types/transport'
import TransportStatusBadge from './TransportStatusBadge.vue'

const props = defineProps<{
  trip: Trip
  tracking: TripTracking | null
  active: boolean
}>()
const emit = defineEmits<{ select: [] }>()

const status = computed(() => props.tracking?.status || (props.trip.selected_device_id ? 'WAITING' : 'UNTRACKED'))
const driverName = computed(() => props.tracking?.driver_name || props.trip.driver_name || props.trip.selected_device?.label || '—')
const driverPhone = computed(() => props.tracking?.driver_phone || props.trip.driver_phone || '—')
const locationText = computed(() => {
  if (props.tracking?.position?.city) return props.tracking.position.city
  if (props.tracking?.position?.address) return props.tracking.position.address
  if (props.tracking?.position) return `${props.tracking.position.latitude.toFixed(4)}, ${props.tracking.position.longitude.toFixed(4)}`
  return props.trip.selected_device_id ? 'Waiting for GPS' : 'Not configured'
})
</script>
