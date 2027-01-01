<template>
  <RecordListPane
    label="Trip LRs"
    :search="search"
    search-placeholder="Search LRs"
    :sort-options="sortOptions"
    :sort-field="sortField"
    :ascending="ascending"
    :empty="!filteredCards.length"
    :empty-text="cards.length ? 'No matching LRs.' : 'No LRs are assigned to this Trip.'"
    @update:search="search = $event"
    @update:sort-field="sortField = $event"
    @toggle-order="ascending = !ascending"
  >
    <RecordListItem
      v-for="card in filteredCards"
      :id="`trip-lr-${card.id}`"
      :key="card.id"
      :to="{}"
      :active="selectedId === card.id"
      :title="card.number"
      :subtitle="`${card.consignor || 'No consignor'} · ${card.from} → ${card.to}`"
      :meta="card.date?.slice(0, 10)"
      @click.prevent="emit('select', card.id)"
    >
      <template #badges>
        <TransportStatusBadge v-if="card.pod_status" kind="pod" :status="card.pod_status" label="POD" />
        <TransportStatusBadge kind="billing" :status="card.billing_status" :overdue="card.billing_overdue" label="Billing" />
      </template>
    </RecordListItem>
    <TripTrackingCard
      v-if="trackingAvailable && trip"
      :trip="trip"
      :tracking="tracking"
      :active="trackingSelected"
      @select="emit('selectTracking')"
    />
    <TripFinanceCard
      v-if="finance"
      :finance="finance"
      :active="financeSelected"
      @select="emit('selectFinance')"
    />
  </RecordListPane>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import RecordListPane from '../../../../../resources/scripts/components/layout/RecordListPane.vue'
import RecordListItem from '../../../../../resources/scripts/components/layout/RecordListItem.vue'
import type { DispatchCard, Trip, TripFinance, TripTracking } from '../types/transport'
import TransportStatusBadge from './TransportStatusBadge.vue'
import TripFinanceCard from './TripFinanceCard.vue'
import TripTrackingCard from './TripTrackingCard.vue'

const props = defineProps<{
  trip: Trip | null
  cards: DispatchCard[]
  selectedId: number | null
  tracking: TripTracking | null
  trackingAvailable: boolean
  trackingSelected: boolean
  finance: TripFinance | null
  financeSelected: boolean
}>()
const emit = defineEmits<{ select: [id: number], selectTracking: [], selectFinance: [] }>()
const search = ref(''), sortField = ref('invoice_number'), ascending = ref(true)
const sortOptions = [
  { value: 'invoice_number', label: 'LR Number' },
  { value: 'invoice_date', label: 'LR Date' },
  { value: 'status', label: 'Status' },
]
const filteredCards = computed(() => {
  const term = search.value.trim().toLowerCase()
  const direction = ascending.value ? 1 : -1
  return props.cards.filter((card) => !term || [card.number, card.consignor, card.consignee, card.from, card.to]
    .some((value) => value?.toLowerCase().includes(term))).slice().sort((a, b) => {
    if (sortField.value === 'invoice_date') return direction * (a.date.localeCompare(b.date) || a.number.localeCompare(b.number))
    if (sortField.value === 'status') return direction * (`${a.status}:${a.pod_status}:${a.billing_status}`.localeCompare(`${b.status}:${b.pod_status}:${b.billing_status}`) || a.number.localeCompare(b.number))
    return direction * a.number.localeCompare(b.number, undefined, { numeric: true })
  })
})
</script>

