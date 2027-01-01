<template>
  <div class="space-y-3">
    <BoardStageButtons v-model="activeKey" :counts="counts" />

    <section class="grid gap-2 md:grid-cols-2 xl:grid-cols-4">
      <div
        v-for="group in groups"
        :key="group.key"
        class="min-w-0 rounded-lg bg-surface-secondary p-1.5"
        :class="activeKey === group.key ? 'block' : 'hidden md:block'"
      >
        <div class="mb-1.5 flex items-center justify-between px-1">
          <h2 class="font-semibold text-heading">{{ group.label }}</h2>
          <span class="rounded-full bg-surface px-2 py-0.5 text-xs text-muted">{{ group.cards.length }}</span>
        </div>
        <div class="space-y-1">
          <TransportCard v-for="card in group.cards" :key="card.id" :card="card" @open-trip="emit('open-trip', $event)" />
          <p v-if="!group.cards.length" class="p-4 text-center text-sm text-subtle">No LRs in this group.</p>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import BoardStageButtons from './BoardStageButtons.vue'
import TransportCard from './TransportCard.vue'
import type { BoardStatus, DispatchCard } from '../types/transport'
const props = defineProps<{ cards: DispatchCard[], initialStage?: BoardStatus }>()
const emit = defineEmits<{ 'open-trip': [card: DispatchCard], 'stage-change': [stage: BoardStatus] }>()
const activeKey = ref<BoardStatus>(props.initialStage || 'BOOKED')
watch(activeKey, (stage) => emit('stage-change', stage))
const groups = computed(() => [
  { key: 'BOOKED' as const, label: 'Booked', cards: props.cards.filter((card) => card.board_status === 'BOOKED') },
  { key: 'IN_TRANSIT' as const, label: 'In Transit', cards: props.cards.filter((card) => card.board_status === 'IN_TRANSIT') },
  { key: 'DELIVERED' as const, label: 'Delivered', cards: props.cards.filter((card) => card.board_status === 'DELIVERED') },
  { key: 'SETTLED' as const, label: 'Settled', cards: props.cards.filter((card) => card.board_status === 'SETTLED') },
])
const counts = computed(() => ({
  BOOKED: groups.value[0].cards.length,
  IN_TRANSIT: groups.value[1].cards.length,
  DELIVERED: groups.value[2].cards.length,
  SETTLED: groups.value[3].cards.length,
}))
</script>
