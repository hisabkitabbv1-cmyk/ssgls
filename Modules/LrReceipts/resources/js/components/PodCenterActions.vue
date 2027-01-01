<template>
  <BaseDropdown :label="`Actions for ${card.number}`">
    <template #activator>
      <span data-overflow class="inline-flex size-11 items-center justify-center rounded-lg border border-line-default bg-surface text-body hover:bg-hover md:size-9">
        <BaseIcon name="EllipsisHorizontalIcon" class="size-5" />
      </span>
    </template>
    <BaseDropdownItem @click="emit('upload', card)">
      <BaseIcon name="ArrowUpTrayIcon" class="me-3 size-5 text-subtle group-hover:text-muted" />Upload POD
    </BaseDropdownItem>
    <BaseDropdownItem v-if="card.pdf_url" @click="emit('download', card)">
      <BaseIcon name="ArrowDownTrayIcon" class="me-3 size-5 text-subtle group-hover:text-muted" />Download LR
    </BaseDropdownItem>
    <BaseDropdownItem v-if="card.current_trip" @click="emit('viewTrip', card)">
      <BaseIcon name="TruckIcon" class="me-3 size-5 text-subtle group-hover:text-muted" />View Trip
    </BaseDropdownItem>
  </BaseDropdown>
</template>

<script setup lang="ts">
import type { DispatchCard } from '../types/transport'

defineProps<{ card: DispatchCard }>()
const emit = defineEmits<{
  upload: [card: DispatchCard]
  download: [card: DispatchCard]
  viewTrip: [card: DispatchCard]
}>()
</script>
