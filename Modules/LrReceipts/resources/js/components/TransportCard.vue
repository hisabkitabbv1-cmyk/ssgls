<template>
  <BaseCard
    container-class="p-0"
    :class="[{ 'border-alert-warning-text': card.billing_overdue }, trip ? 'cursor-pointer hover:border-primary-500 active:bg-hover' : '']"
  >
    <component
      :is="trip ? 'a' : 'div'"
      :href="trip ? tripHref : undefined"
      :aria-label="trip ? `Open Trip ${trip.number} for LR ${card.number}` : undefined"
      class="block px-3 py-2"
      :class="trip ? 'rounded-xl focus:outline-hidden focus-visible:ring-2 focus-visible:ring-focus' : ''"
      @click="trip && onCardClick($event)"
    >
      <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
          <span class="text-sm font-semibold" :class="trip ? 'text-primary-600' : 'text-heading'">{{ card.number }}</span>
          <p class="mt-0.5 truncate text-xs font-medium text-heading" :title="`${card.from || '—'} → ${card.to || '—'}`">{{ card.from || '—' }} → {{ card.to || '—' }}</p>
        </div>
        <TransportStatusBadge kind="operation" :status="card.board_status" />
      </div>
      <div class="mt-2 space-y-0.5 text-xs text-body">
        <p v-if="trip">Trip: <span class="font-medium">{{ trip.number }}</span><span v-if="card.current_trip"> · {{ card.vehicle || 'No vehicle' }}</span></p>
        <p v-else>Unassigned</p>
      </div>
      <div class="mt-2 flex flex-wrap gap-1">
        <TransportStatusBadge v-if="card.pod_status" kind="pod" :status="card.pod_status" label="POD" />
        <TransportStatusBadge kind="billing" :status="card.billing_status" :overdue="card.billing_overdue" label="Billing" />
        <TransportStatusBadge v-if="card.lorry_receipt_status" kind="transporter" :status="card.lorry_receipt_status" label="Transporter" />
        <TransportStatusBadge v-if="card.tracking_status" kind="tracking" :status="card.tracking_status" label="Tracking" />
      </div>
      <p v-if="card.follow_up && !card.follow_up.resolved_at" class="mt-2 text-xs text-status-yellow">Follow-up {{ card.follow_up.due_date || 'required' }}</p>
    </component>
  </BaseCard>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { DispatchCard } from '../types/transport'
import TransportStatusBadge from './TransportStatusBadge.vue'

const props = defineProps<{ card: DispatchCard }>()
const emit = defineEmits<{ 'open-trip': [card: DispatchCard] }>()
const trip = computed(() => props.card.current_trip || props.card.associated_trip)
const tripHref = computed(() => (trip.value ? `/admin/modules/lr-receipts/trips/${trip.value.id}` : undefined))

function onCardClick(event: MouseEvent): void {
  if (!trip.value) return
  event.preventDefault()
  emit('open-trip', props.card)
}
</script>
