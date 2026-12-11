<template>
  <!-- Hisabkitabb feature v1 — the Quotation rate card: one row per station,
       one reference rate per vehicle capacity. The billable figures stay at
       zero; the rates are what the customer is quoted. -->
  <BaseCard class="mb-6">
    <template #header>
      <h3 class="text-base font-semibold text-heading">
        {{ $t('quotations.quotation_items') }}
      </h3>
    </template>

    <div
      v-for="(item, index) in items"
      :key="item.id ?? index"
      class="relative p-4 mb-4 border rounded-lg border-line-light last:mb-0"
    >
      <div class="flex items-center justify-between mb-4">
        <span class="text-sm font-semibold text-muted">
          {{ $t('quotations.station_n', index + 1) }}
        </span>

        <button
          v-if="items.length > 1"
          type="button"
          class="rounded focus-visible:outline-2 text-alert-error-text hover:opacity-80"
          :aria-label="$t('quotations.remove_station')"
          @click="removeItem(index)"
        >
          <BaseIcon name="TrashIcon" class="w-5 h-5" />
        </button>
      </div>

      <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        <BaseInputGroup :label="$t('quotations.station_name')" required>
          <BaseInput
            v-model="item.tr_station_name"
            type="text"
            :placeholder="$t('quotations.station_name_placeholder')"
          />
        </BaseInputGroup>

        <BaseInputGroup
          v-for="capacity in capacities"
          :key="capacity.key"
          :label="capacity.label"
        >
          <BaseInput
            :model-value="rateDisplay(item[capacity.key])"
            type="number"
            min="0"
            step="0.01"
            :content-loading="isLoading"
            placeholder="0.00"
            @update:model-value="(value: string | number) => setRate(item, capacity.key, value)"
          />
        </BaseInputGroup>
      </div>
    </div>

    <BaseButton variant="primary-outline" size="sm" type="button" @click="addStation">
      <template #left="slotProps">
        <BaseIcon name="PlusIcon" :class="slotProps.class" />
      </template>
      {{ $t('quotations.add_station') }}
    </BaseButton>
  </BaseCard>
</template>

<script setup lang="ts">
// Hisabkitabb feature v1 — a quotation line is a station of the rate card.
// The host's item validation needs a name, so the station name is mirrored
// into it; the price and total stay at zero, because the rates are reference
// prices, not billable amounts.
import { computed, watch } from 'vue'
import { useEstimateStore } from '../store'
import type { DocumentItem } from '../../shared/document-form/use-document-calculations'

const props = withDefaults(
  defineProps<{
    isLoading?: boolean
  }>(),
  {
    isLoading: false,
  },
)

interface QuotationItem extends DocumentItem {
  tr_station_name?: string | null
  [key: string]: unknown
}

const estimateStore = useEstimateStore()

// One input per vehicle capacity, in metric tons.
const capacities = [
  { key: 'tr_rate_9mt', label: '9 mt' },
  { key: 'tr_rate_10mt', label: '10 mt' },
  { key: 'tr_rate_12mt', label: '12 mt' },
  { key: 'tr_rate_15mt', label: '15 mt' },
  { key: 'tr_rate_18mt', label: '18 mt' },
  { key: 'tr_rate_24mt', label: '24 mt' },
  { key: 'tr_rate_30mt', label: '30 mt' },
] as const

const items = computed<QuotationItem[]>(
  () => estimateStore.newEstimate.items as QuotationItem[],
)

// The rate card displays rupees but stores integer paise like all other money.
function rateDisplay(value: unknown): string {
  if (value === null || value === undefined || value === '') return ''
  const amount = Number(value)
  return Number.isFinite(amount) ? String(amount / 100) : ''
}

function setRate(item: QuotationItem, key: string, value: string | number): void {
  item[key] = value === '' || value === null ? null : Math.round(Number(value) * 100)
}

function syncStationIntoName(list: QuotationItem[]): void {
  list.forEach((item) => {
    item.name = item.tr_station_name || 'Station'
    item.quantity = 1
    item.price = 0
    item.total = 0
    item.tax = 0
  })
}

// Every edit keeps the host-facing name field in lockstep with the station
// name, which is what satisfies the estimate item validation rules.
watch(
  items,
  (list) => {
    if (list) syncStationIntoName(list)
  },
  { deep: true, immediate: true },
)

function addStation(): void {
  estimateStore.addItem()
}

function removeItem(index: number): void {
  estimateStore.removeItem(index)
}
</script>
