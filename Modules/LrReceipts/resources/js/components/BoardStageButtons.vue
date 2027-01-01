<template>
  <div class="grid grid-cols-2 gap-1.5 md:hidden" role="group" aria-label="Trip Board stages">
    <button
      v-for="stage in stages"
      :key="stage.key"
      type="button"
      :aria-pressed="modelValue === stage.key"
      class="flex items-center justify-between gap-2 rounded-lg border px-3 py-2 text-left text-xs font-medium transition-colors"
      :class="modelValue === stage.key
        ? 'border-primary-500 bg-primary-50 text-primary-700'
        : 'border-line-default bg-surface-secondary text-heading hover:bg-hover-strong'"
      @click="select(stage.key)"
    >
      <span class="truncate">{{ stage.label }}</span>
      <span
        v-if="counts"
        class="shrink-0 rounded-full px-1.5 py-0.5 text-[11px] font-semibold"
        :class="modelValue === stage.key ? 'bg-primary-100 text-primary-800' : 'bg-surface text-muted'"
      >{{ counts[stage.key] ?? 0 }}</span>
    </button>
  </div>
</template>

<script setup lang="ts">
import type { BoardStatus } from '../types/transport'

const props = withDefaults(defineProps<{
  modelValue: BoardStatus | ''
  counts?: Partial<Record<BoardStatus, number>>
  allowClear?: boolean
}>(), {
  counts: undefined,
  allowClear: false,
})

const emit = defineEmits<{ 'update:modelValue': [value: BoardStatus | ''] }>()

const stages: Array<{ key: BoardStatus, label: string }> = [
  { key: 'BOOKED', label: 'Booked' },
  { key: 'IN_TRANSIT', label: 'In Transit' },
  { key: 'DELIVERED', label: 'Delivered' },
  { key: 'SETTLED', label: 'Settled' },
]

function select(key: BoardStatus): void {
  if (props.allowClear && props.modelValue === key) {
    emit('update:modelValue', '')
    return
  }

  emit('update:modelValue', key)
}
</script>
