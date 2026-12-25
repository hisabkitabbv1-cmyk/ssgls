<template>
  <div class="flex items-start justify-between gap-4 py-1.5 text-sm">
    <dt class="text-muted">{{ label }}</dt>
    <dd class="text-right font-medium text-heading">
      <BaseFormatMoney v-if="amount !== undefined" :amount="amount" :currency="currency" />
      <span v-else>{{ value || '-' }}</span>
    </dd>
  </div>
</template>

<script setup lang="ts">
import type { Currency } from '@/scripts/types/domain/currency'

withDefaults(defineProps<{
  label: string
  value?: string | null
  amount?: number
  currency?: Currency | null
}>(), {
  value: null,
  amount: undefined,
  currency: null,
})
</script>
