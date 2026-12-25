<template>
  <!-- HisabKitab feature — one LR on the dispatch board. The card opens the LR's
       related documents, which stay on the host receipt screens for now. -->
  <router-link
    :to="`/admin/modules/lr-receipts/dispatch-board/${card.id}/related-documents`"
    class="block rounded-lg border border-line-default bg-surface p-3 hover:border-line-strong"
  >
    <div class="flex items-center justify-between gap-2">
      <span class="font-semibold text-primary-600">{{ card.number }}</span>
      <span class="text-xs text-muted">{{ $t('lr_dispatch.days_in_stage', { days: card.days_in_stage }) }}</span>
    </div>

    <p class="mt-1 text-sm text-body">
      {{ card.from || '-' }} → {{ card.to || '-' }}
    </p>
    <p class="mt-1 truncate text-xs text-muted">
      {{ card.consignor || '-' }}
      <span v-if="card.consignee"> → {{ card.consignee }}</span>
    </p>

    <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
      <span class="rounded bg-surface-secondary px-1.5 py-0.5 text-heading">
        {{ card.lorry_numbers.length ? card.lorry_numbers.join(', ') : $t('lr_dispatch.no_lorry') }}
      </span>
      <span v-if="card.billed_on" class="rounded bg-surface-secondary px-1.5 py-0.5 text-muted">
        {{ $t('lr_dispatch.billed_on', { receipt: card.billed_on }) }}
      </span>
      <span v-if="card.has_pod" class="rounded px-1.5 py-0.5 font-medium text-alert-success-text">
        {{ $t('lr_dispatch.pod_uploaded') }}
      </span>
      <span v-else-if="card.pod_pending" class="rounded bg-alert-warning-bg px-1.5 py-0.5 font-medium text-alert-warning-text">
        {{ $t('lr_dispatch.pod_pending') }}
      </span>
    </div>

    <!-- What needs chasing today, worked out from the records. -->
    <div v-if="card.flags.length" class="mt-2 flex flex-wrap gap-1.5 text-xs">
      <span
        v-for="flag in card.flags"
        :key="flag"
        class="rounded px-1.5 py-0.5 font-medium"
        :class="URGENT.includes(flag) ? 'bg-alert-error-bg text-alert-error-text' : 'bg-alert-warning-bg text-alert-warning-text'"
      >
        {{ $t(`lr_dispatch.flag_${flag}`) }}
      </span>
    </div>
  </router-link>
</template>

<script setup lang="ts">
import type { LrDispatchCard, LrDispatchFlag } from '@/types/lr-dispatch'

defineProps<{ card: LrDispatchCard }>()

// Flags that cost money if left: they are shown in the error colour.
const URGENT: LrDispatchFlag[] = ['pod_missing', 'invoice_overdue', 'owner_due']
</script>
