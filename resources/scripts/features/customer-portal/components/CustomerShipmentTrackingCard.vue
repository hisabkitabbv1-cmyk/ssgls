<template>
  <article class="p-5 border rounded-xl border-line-default bg-surface">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <router-link :to="lrUrl" class="text-base font-semibold text-primary-600 hover:underline">{{ shipment.lr_number }}</router-link>
        <p class="mt-1 text-sm text-body">{{ shipment.route_from || '—' }} → {{ shipment.route_to || '—' }}</p>
      </div>
      <div class="flex flex-col items-end gap-1 shrink-0">
        <span class="text-xs font-medium uppercase text-muted">{{ $t('customer_portal.shipment_tracking.in_transit') }}</span>
        <span class="px-2 py-1 text-xs font-medium rounded-full" :class="statusBadge">
          {{ $t(`customer_portal.shipment_tracking.status.${shipment.tracking_status}`) }}
        </span>
      </div>
    </div>
    <p v-if="shipment.vehicle_number" class="mt-3 text-sm text-muted">
      {{ $t('customer_portal.shipment_tracking.vehicle') }}: <span class="font-medium text-heading">{{ shipment.vehicle_number }}</span>
    </p>

    <section class="p-4 mt-4 rounded-lg bg-surface-secondary" :aria-label="$t('customer_portal.shipment_tracking.location')">
      <template v-if="shipment.position">
        <div class="flex items-start gap-2">
          <BaseIcon name="MapPinIcon" class="w-5 h-5 mt-0.5 shrink-0 text-primary-600" />
          <div class="min-w-0">
            <p class="text-xs font-medium text-subtle">
              {{ $t(['OFFLINE', 'STALE'].includes(shipment.tracking_status) ? 'customer_portal.shipment_tracking.last_known_location' : 'customer_portal.shipment_tracking.current_location') }}
            </p>
            <p class="mt-1 text-sm font-medium break-words text-heading">
              {{ shipment.position.address || $t('customer_portal.shipment_tracking.address_unavailable') }}
            </p>
          </div>
        </div>
        <p class="mt-2 text-xs text-muted">
          {{ $t('customer_portal.shipment_tracking.coordinates') }}:
          {{ shipment.position.latitude.toFixed(6) }}, {{ shipment.position.longitude.toFixed(6) }}
        </p>
        <p class="mt-2 text-xs text-muted" :title="fullDate(shipment.position.fix_time)">
          {{ $t('customer_portal.shipment_tracking.gps_updated', { time: relativeTime(shipment.position.fix_time) }) }}
        </p>
        <div class="flex flex-wrap items-center gap-4 mt-3">
          <a :href="mapsUrl" target="_blank" rel="noopener noreferrer" class="text-sm font-medium text-primary-600 hover:underline">
            {{ $t('customer_portal.shipment_tracking.open_maps') }}
          </a>
          <a v-if="shipment.position.address" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer" class="text-xs text-muted hover:underline">
            {{ $t('customer_portal.shipment_tracking.osm_attribution') }}
          </a>
        </div>
      </template>
      <p v-else class="text-sm text-muted">
        {{ $t(shipment.tracking_status === 'UNTRACKED' ? 'customer_portal.shipment_tracking.tracking_unavailable' : 'customer_portal.shipment_tracking.waiting_for_position') }}
      </p>
    </section>
    <div class="flex flex-wrap items-center justify-between gap-3 mt-4">
      <router-link :to="lrUrl" class="text-sm font-medium text-primary-600 hover:underline">{{ $t('customer_portal.shipment_tracking.view_lr') }}</router-link>
      <button
        type="button"
        class="inline-flex items-center gap-1.5 px-2 py-1 text-sm font-medium rounded-md text-primary-600 hover:bg-hover focus:outline-hidden focus-visible:ring-2 focus-visible:ring-focus disabled:opacity-55 disabled:cursor-not-allowed"
        :disabled="refreshing || refreshCooldown > 0"
        :aria-label="$t('customer_portal.shipment_tracking.refresh_label')"
        @click="$emit('refresh')"
      >
        <BaseIcon name="ArrowPathIcon" class="w-4 h-4" :class="refreshing ? 'animate-spin motion-reduce:animate-none' : ''" />
        {{ refreshCooldown > 0 ? $t('customer_portal.shipment_tracking.refresh_wait', { seconds: refreshCooldown }) : $t('general.refresh') }}
      </button>
    </div>
  </article>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { relativeTime } from '@/scripts/utils/format-date'
import { useCustomerPortalStore } from '../store'
import type { CustomerShipment } from '../store'

const props = withDefaults(defineProps<{
  shipment: CustomerShipment
  refreshing?: boolean
  refreshCooldown?: number
}>(), {
  refreshing: false,
  refreshCooldown: 0,
})
defineEmits<{ refresh: [] }>()
const store = useCustomerPortalStore()
const lrUrl = computed(() => `/${store.companySlug}/customer/lr-receipts/${props.shipment.lr_id}/view`)
const mapsUrl = computed(() => {
  if (!props.shipment.position) return ''
  const { latitude, longitude } = props.shipment.position
  return `https://www.google.com/maps/search/?api=1&query=${latitude},${longitude}`
})
const statusBadge = computed(() => {
  const status = props.shipment.tracking_status
  if (status === 'LIVE') return 'bg-alert-success-bg text-alert-success-text'
  if (status === 'OFFLINE') return 'bg-alert-error-bg text-alert-error-text'
  if (status === 'UNTRACKED') return 'bg-surface-tertiary text-muted'
  return 'bg-alert-warning-bg text-alert-warning-text'
})

function fullDate(value: string): string {
  return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
}
</script>
