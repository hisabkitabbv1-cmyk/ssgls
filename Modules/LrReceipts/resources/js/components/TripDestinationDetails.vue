<template>
  <div class="space-y-4">
    <BaseCard v-for="lr in lrs" :key="lr.id">
      <template #header>
        <div>
          <h2 class="font-semibold text-heading">Trip Details</h2>
          <p class="mt-1 text-sm text-muted">{{ lr.customer || 'No customer' }}<span v-if="lr.consignee"> · {{ lr.consignee }}</span></p>
        </div>
      </template>
      <div class="grid gap-4 md:grid-cols-3">
        <BaseInputGroup label="From">
          <BaseInput :model-value="detail(lr).from_name" @update:model-value="update(lr.id, 'from_name', $event)" />
        </BaseInputGroup>
        <BaseInputGroup label="To" required>
          <BaseInput :model-value="detail(lr).to_name" required @update:model-value="update(lr.id, 'to_name', $event)" />
        </BaseInputGroup>
        <BaseInputGroup label="LR Number">
          <BaseInput :model-value="lr.number" readonly />
        </BaseInputGroup>
        <BaseInputGroup label="No. of Packages">
          <BaseInput :model-value="detail(lr).no_of_packages" @update:model-value="update(lr.id, 'no_of_packages', $event)" />
        </BaseInputGroup>
        <BaseInputGroup label="Actual Weight">
          <BaseInput :model-value="detail(lr).actual_weight" @update:model-value="update(lr.id, 'actual_weight', $event)" />
        </BaseInputGroup>
        <BaseInputGroup label="Charge Weight">
          <BaseInput :model-value="detail(lr).charged_weight" @update:model-value="update(lr.id, 'charged_weight', $event)" />
        </BaseInputGroup>
      </div>
    </BaseCard>
  </div>
</template>

<script setup lang="ts">
import type { EligibleLr, TripLrDetail, TripLrDetailField } from '../types/transport'
import { defaultTripDetails } from '../support/trip-details'

const props = defineProps<{ lrs: EligibleLr[], details: Record<number, TripLrDetail> }>()
const emit = defineEmits<{ change: [lrId: number, field: TripLrDetailField, value: string] }>()

function detail(lr: EligibleLr): TripLrDetail {
  return props.details[lr.id] || defaultTripDetails(lr)
}

function update(lrId: number, field: TripLrDetailField, value: string | number | null): void {
  emit('change', lrId, field, value === null || value === undefined ? '' : String(value))
}
</script>
