<template>
  <div class="space-y-5 p-4 md:p-6">
    <header class="flex flex-col justify-between gap-3 lg:flex-row lg:items-start">
      <div>
        <button type="button" class="text-sm text-primary-600" @click="router.push('/admin/modules/lr-receipts/trips')">← Trips</button>
        <h1 class="mt-1 text-2xl font-semibold text-heading">{{ id ? 'Edit Trip' : 'New Trip' }}</h1>
        <p class="text-sm text-muted">{{ tripStatus === 'DISPATCHED' ? 'Update Lorry Details, station details, or tracking device for this Dispatched Trip.' : 'Plan the manifest and Lorry Details first. Saving creates the Planned Trip and its linked Lorry Receipt without dispatching it.' }}</p>
      </div>
    </header>
    <nav class="grid grid-cols-2 gap-2 md:grid-cols-4" aria-label="Trip planning steps"><button v-for="(label, index) in stepLabels" :key="label" type="button" class="rounded-lg border px-3 py-2 text-sm" :class="step === index + 1 ? 'border-primary-500 bg-primary-50 text-primary-700' : 'border-line-default text-muted'" @click="goTo(index + 1)">{{ index + 1 }}. {{ label }}</button></nav>
    <p v-if="error" class="rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>

    <TripLorryDetails
      v-show="step === 2" ref="lorryDetailsRef" v-model="lorryDetails" :client="props.client"
      @driver-profile-change="driverProfile = $event"
    />

    <TripLrSelector
      v-if="step === 1" :model-value="selectedLrs" :client="props.client" :allow-new-lr="true"
      @update:model-value="selectLrs" @create-lr="router.push({ path: '/admin/lr-receipts/create', query: { from: 'trip-create' } })"
    />
    <TripDestinationDetails v-if="step === 3" :lrs="selectedLrs" :details="tripDetails" @change="updateTripDetail" />

    <TripTrackingSelector v-if="step === 4" v-model="form.selected_device_id" :client="props.client" :driver-profile="driverProfile" />
    <div class="flex justify-between"><BaseButton variant="primary-outline" :disabled="step === 1" @click="step--">Previous</BaseButton><BaseButton v-if="step < 4" @click="goTo(step + 1)">Continue</BaseButton><BaseButton v-else :loading="saving" @click="save">Done</BaseButton></div>
  </div>
</template>
<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import type { AxiosInstance } from 'axios'
import type { Router } from 'vue-router'
import { transportApi } from '../api/transport'
import type { EligibleLr, LorryPartyProfile, TripLorryDetails as TripLorryDetailsPayload, TripLrDetail, TripLrDetailField, TripPayload } from '../types/transport'
import TripLorryDetails from '../components/TripLorryDetails.vue'
import TripLrSelector from '../components/TripLrSelector.vue'
import TripDestinationDetails from '../components/TripDestinationDetails.vue'
import TripTrackingSelector from '../components/TripTrackingSelector.vue'
import type { Notify } from '../support/page'
import { defaultTripDetails, tripDetailsPayload } from '../support/trip-details'

const props = defineProps<{ id?: string | number, client: AxiosInstance, router: Router, notify: Notify }>()
const router = props.router, id = props.id ? Number(props.id) : null
const step = ref(1), saving = ref(false), error = ref(''), tripStatus = ref('PLANNED')
const selected = ref(new Map<number, EligibleLr>())
const tripDetails = reactive<Record<number, TripLrDetail>>({})
const stepLabels = ['Select LRs', 'Lorry Details', 'Destination', 'Track']
const form = reactive({ selected_device_id: null as number | null })
const lorryDetails = ref<TripLorryDetailsPayload>({ owner_profile_id: null, driver_profile_id: null, broker_profile_id: null, paid_to_profile_id: null, lorry_hire_amount: 0, advance_amount: 0, final_amount_paid: 0 })
const lorryDetailsRef = ref<{ validate: () => string } | null>(null)
const driverProfile = ref<LorryPartyProfile | null>(null)
const selectedLrs = computed(() => [...selected.value.values()])
const originValues = computed(() => [...new Set(selectedLrs.value.map((lr) => tripDetails[lr.id]?.from_name.trim() || '').filter(Boolean))])
function selectLrs(lrs: EligibleLr[]): void {
  selected.value = new Map(lrs.map((lr) => [lr.id, lr]))
  const selectedIds = new Set(lrs.map((lr) => lr.id))
  Object.keys(tripDetails).forEach((key) => { if (!selectedIds.has(Number(key))) delete tripDetails[Number(key)] })
  lrs.forEach((lr) => { if (!tripDetails[lr.id]) tripDetails[lr.id] = defaultTripDetails(lr) })
}
function updateTripDetail(lrId: number, field: TripLrDetailField, value: string): void {
  const lr = selected.value.get(lrId)
  if (!lr) return
  if (!tripDetails[lrId]) tripDetails[lrId] = defaultTripDetails(lr)
  tripDetails[lrId][field] = value
}
function validateLorryDetails(): string {
  if (lorryDetailsRef.value) return lorryDetailsRef.value.validate()
  if (!lorryDetails.value.paid_to_profile_id) return 'Select Paid To from the selected Owner, Driver, or Broker.'
  if (lorryDetails.value.advance_amount > lorryDetails.value.lorry_hire_amount) return 'Advance Paid cannot be greater than Lorry Hire.'
  if ((lorryDetails.value.advance_amount + (lorryDetails.value.final_amount_paid || 0)) > lorryDetails.value.lorry_hire_amount) return 'Advance Paid + Due / Final Paid cannot be greater than Lorry Hire.'
  return ''
}
function goTo(next: number): void {
  error.value = ''
  if (next > 2) {
    const detailsError = validateLorryDetails()
    if (detailsError) { error.value = detailsError; step.value = 2; return }
  }
  if (next > 3) {
    const destinationError = validateDestinations()
    if (destinationError) { error.value = destinationError; step.value = 3; return }
  }
  step.value = next
}
function validateDestinations(): string {
  const missing = selectedLrs.value.find((lr) => !tripDetails[lr.id]?.to_name.trim())
  return missing ? `Enter To Station for ${missing.number}.` : ''
}
async function loadTrip(tripId: number): Promise<void> {
  const [{ data: trip }, { data: details }] = await Promise.all([
    transportApi.trip(props.client, tripId), transportApi.lorryDetails(props.client, tripId),
  ])
  tripStatus.value = trip.status
  Object.assign(form, { selected_device_id: trip.selected_device_id })
  lorryDetails.value = details
  const lrs: EligibleLr[] = []
  trip.stops.forEach((stop) => stop.legs.filter((leg) => leg.active).forEach((leg) => {
    lrs.push({
      id: leg.lr.id, number: leg.lr.number, date: '', customer_id: leg.lr.customer_id, customer: leg.lr.customer,
      truck_no: null, consignee: leg.lr.consignee, from: leg.lr.from, to: leg.lr.to,
      packages: leg.lr.packages, actual_weight: leg.trip_details?.actual_weight || null,
      charged_weight: leg.trip_details?.charged_weight || null, weight: null,
    })
  }))
  selectLrs(lrs)
  trip.stops.forEach((stop) => stop.legs.filter((leg) => leg.active).forEach((leg) => {
    if (leg.trip_details) tripDetails[leg.lr.id] = { ...leg.trip_details }
  }))
}
async function save(): Promise<void> {
  error.value = ''
  const detailsError = validateLorryDetails()
  if (detailsError) { error.value = detailsError; step.value = 2; return }
  const destinationError = validateDestinations()
  if (destinationError) { error.value = destinationError; step.value = 3; return }
  saving.value = true
  try {
    const payload: TripPayload = {
      ...form, ...lorryDetails.value,
      origin_name: originValues.value.length === 1 ? originValues.value[0] : null,
      origin_address: null,
      lr_ids: [...selected.value.keys()],
      trip_details: tripDetailsPayload(selectedLrs.value, tripDetails),
    }
    const response = await transportApi.saveTrip(props.client, payload, id || undefined)
    props.notify('success', 'Trip and its linked Lorry Receipt saved successfully.')
    await router.push(`/admin/modules/lr-receipts/trips/${response.data.id}`)
  } catch (cause: any) { error.value = cause?.response?.data?.message || 'Trip could not be saved.' }
  finally { saving.value = false }
}
onMounted(async () => {
  try {
    if (id) {
      await loadTrip(id)
      const requestedStep = Number(router.currentRoute.value.query.step)
      if (Number.isInteger(requestedStep) && requestedStep >= 1 && requestedStep <= 4) {
        step.value = requestedStep
      }
    } else {
      const lrId = Number(router.currentRoute.value.query.lr_id)
      if (lrId) { const response = await transportApi.eligible(props.client, { lr_id: lrId, per_page: 1 }); selectLrs(response.data) }
    }
  } catch (cause: any) { error.value = cause?.response?.data?.message || 'Trip planning data could not be loaded.' }
})

</script>

