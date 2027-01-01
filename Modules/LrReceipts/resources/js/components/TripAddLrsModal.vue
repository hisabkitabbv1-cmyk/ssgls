<template>
  <BaseModal :show="show" closable size="lg" @close="emit('close')">
    <template #header>Add LRs to {{ trip.trip_number }}</template>
    <div class="space-y-5 p-6">
      <p class="text-sm text-muted">Select additional LRs and enter their Trip Details. Existing LRs and delivery history will not change.</p>
      <p v-if="trip.status === 'DISPATCHED'" class="rounded bg-alert-info-bg p-3 text-sm text-alert-info-text">This Trip is already dispatched. Added LRs will immediately become In Transit and use its current tracking phone.</p>
      <TripLrSelector :model-value="selected" :client="client" @update:model-value="selectLrs" />
      <TripDestinationDetails v-if="selected.length" :lrs="selected" :details="details" @change="updateDetail" />
      <p v-if="error" class="rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>
      <div class="flex justify-end gap-2">
        <BaseButton variant="primary-outline" @click="emit('close')">Cancel</BaseButton>
        <BaseButton :loading="saving" :disabled="!selected.length" @click="save">Add {{ selected.length || '' }} LR{{ selected.length === 1 ? '' : 's' }} to Trip</BaseButton>
      </div>
    </div>
  </BaseModal>
</template>

<script setup lang="ts">
import { reactive, ref, watch } from 'vue'
import type { AxiosInstance } from 'axios'
import { transportApi } from '../api/transport'
import type { EligibleLr, Trip, TripLrDetail, TripLrDetailField } from '../types/transport'
import TripLrSelector from './TripLrSelector.vue'
import TripDestinationDetails from './TripDestinationDetails.vue'
import { defaultTripDetails, tripDetailsPayload } from '../support/trip-details'

const props = defineProps<{ show: boolean, trip: Trip, client: AxiosInstance }>()
const emit = defineEmits<{ close: [], saved: [] }>()
const selected = ref<EligibleLr[]>([]), details = reactive<Record<number, TripLrDetail>>({})
const saving = ref(false), error = ref('')

function selectLrs(lrs: EligibleLr[]): void {
  selected.value = lrs
  const ids = new Set(lrs.map((lr) => lr.id))
  Object.keys(details).forEach((key) => { if (!ids.has(Number(key))) delete details[Number(key)] })
  lrs.forEach((lr) => { if (!details[lr.id]) details[lr.id] = defaultTripDetails(lr) })
}
function updateDetail(lrId: number, field: TripLrDetailField, value: string): void {
  const lr = selected.value.find((candidate) => candidate.id === lrId)
  if (!lr) return
  if (!details[lrId]) details[lrId] = defaultTripDetails(lr)
  details[lrId][field] = value
}
async function save(): Promise<void> {
  const missing = selected.value.find((lr) => !details[lr.id]?.to_name.trim())
  if (missing) { error.value = `Enter To Station for ${missing.number}.`; return }
  saving.value = true
  error.value = ''
  try {
    await transportApi.addLrs(props.client, props.trip.id, {
      lr_ids: selected.value.map((lr) => lr.id),
      trip_details: tripDetailsPayload(selected.value, details),
    })
    emit('saved')
    emit('close')
  } catch (cause: any) {
    error.value = cause?.response?.data?.message || 'The LRs could not be added to this Trip.'
  } finally {
    saving.value = false
  }
}
watch(() => props.show, (show) => { if (show) { selectLrs([]); error.value = '' } })
</script>
