<template>
  <router-link
    :to="card.links.related || `/admin/modules/lr-receipts/dispatch-board/${card.id}/related-documents`"
    class="block w-full rounded-lg border border-line-default bg-surface p-3 text-left shadow-sm transition hover:border-primary-300 hover:shadow focus:outline-none focus:ring-2 focus:ring-primary-500"
  >
    <div class="flex items-start justify-between gap-2">
      <div class="min-w-0">
        <p class="font-semibold text-heading">{{ card.number }}</p>
        <p class="text-xs text-subtle">{{ card.formatted_date }}</p>
      </div>
      <span class="shrink-0 rounded bg-surface-tertiary px-1.5 py-0.5 text-[10px] font-semibold text-muted">
        {{ $t('lr_dispatch.days_in_stage', { count: card.days_in_stage }) }}
      </span>
    </div>
    <div class="mt-2 flex items-center gap-1 text-sm font-medium text-body">
      <span class="truncate">{{ card.from || '-' }}</span>
      <BaseIcon name="ArrowRightIcon" class="size-4 shrink-0 text-subtle" />
      <span class="truncate">{{ card.to || '-' }}</span>
    </div>
    <p class="mt-1 truncate text-xs text-muted">{{ card.consignor || card.consignee || '-' }}</p>
    <p class="mt-1 truncate text-xs text-muted">{{ card.lorry_numbers.join(', ') || $t('lr_dispatch.not_on_lorry_yet') }}</p>
    <div v-if="card.follow_up" class="mt-2 rounded bg-surface-secondary p-2 text-xs text-muted">
      <p v-if="card.follow_up.due_date">{{ $t('lr_dispatch.follow_up_due') }}: {{ card.follow_up.formatted_due_date || card.follow_up.due_date }}</p>
      <p v-if="card.follow_up.notes" class="mt-1">{{ card.follow_up.notes }}</p>
    </div>
    <div v-if="visibleFlags.length" class="mt-2 flex flex-wrap gap-1">
      <span v-for="flag in visibleFlags" :key="flag" class="rounded bg-alert-error-bg px-1.5 py-0.5 text-[10px] font-medium text-alert-error-text">
        {{ $t(`lr_dispatch.flags.${flag}`) }}
      </span>
    </div>
  </router-link>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { LrDispatchCard } from '../types/lr-dispatch'

const props = defineProps<{ card: LrDispatchCard }>()
const visibleFlags = computed(() => props.card.flags.filter(flag => flag !== 'no_lorry'))
</script>
