<template>
  <div>
    <p v-if="error" class="mb-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>
    <BaseCard class="relative z-30 mb-4">
      <template #header><h2 class="text-base font-semibold text-heading">Select Party (Owner / Driver / Broker)</h2></template>
      <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
        <BaseContactPicker
          v-for="kind in kinds" :key="kind"
          :selected="selectedProfile(kind)" :choices="choicesFor(kind)" :label="labels[kind]"
          placeholder="Click to select" empty-text="No profiles found" :can-create="true" :can-edit="true"
          create-label="Add New Party" edit-label="Edit"
          @search="searches[kind] = $event" @select="selectProfile(kind, Number($event))"
          @clear="selectProfile(kind, null)" @create="openCreate(kind, $event)" @edit="openEdit(kind)"
        />
      </div>
    </BaseCard>
    <BaseCard class="relative z-20">
      <template #header><h2 class="text-base font-semibold text-heading">Freight Rate Card</h2></template>
      <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-5">
        <BaseInputGroup label="Paid To" required><BaseSelectInput v-model="paidTo" :options="paidToOptions" value-prop="id" label-key="label" placeholder="Select Owner, Driver, or Broker" /></BaseInputGroup>
        <BaseInputGroup label="Lorry Hire" required><BaseInput v-model="lorryHire" type="number" min="0" step="0.01" /></BaseInputGroup>
        <BaseInputGroup label="Advance Paid"><BaseInput v-model="advancePaid" type="number" min="0" step="0.01" /></BaseInputGroup>
        <BaseInputGroup label="Due / Final Paid"><BaseInput v-model="finalPaid" type="number" min="0" step="0.01" /></BaseInputGroup>
        <BaseInputGroup label="Balance Due"><BaseInput :model-value="balanceDue" readonly /></BaseInputGroup>
      </div>
    </BaseCard>
    <TripPartyProfileModal
      :show="modalOpen" :kind="modalKind" :profile="modalProfile" :initial-name="modalInitialName"
      :client="client" @close="modalOpen = false" @saved="profileSaved"
    />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import type { AxiosInstance } from 'axios'
import type { LorryPartyProfile, TripLorryDetails } from '../types/transport'
import TripPartyProfileModal from './TripPartyProfileModal.vue'

type PartyKind = 'owner' | 'driver' | 'broker'
const props = defineProps<{ modelValue: TripLorryDetails, client: AxiosInstance }>()
const emit = defineEmits<{
  'update:modelValue': [value: TripLorryDetails]
  'driver-profile-change': [profile: LorryPartyProfile | null]
}>()
const kinds: PartyKind[] = ['owner', 'driver', 'broker']
const labels = { owner: 'Owner', driver: 'Driver', broker: 'Broker' }
const profiles = ref<LorryPartyProfile[]>([])
const searches = reactive<Record<PartyKind, string>>({ owner: '', driver: '', broker: '' })
const error = ref('')
const modalOpen = ref(false), modalKind = ref<PartyKind>('owner'), modalInitialName = ref('')
const modalProfile = ref<LorryPartyProfile | null>(null)

function update(patch: Partial<TripLorryDetails>): void {
  emit('update:modelValue', { ...props.modelValue, ...patch })
}
function profileFor(kind: PartyKind): LorryPartyProfile | null {
  return profiles.value.find((profile) => profile.id === props.modelValue[`${kind}_profile_id`]) || null
}
function selectedProfile(kind: PartyKind) {
  const profile = profileFor(kind)
  return profile ? { id: profile.id, name: profile.name, subtitle: profile.phone || '', addresses: [] } : null
}
function choicesFor(kind: PartyKind) {
  const query = searches[kind].trim().toLowerCase()
  return profiles.value.filter((profile) => profile.type.toLowerCase() === kind)
    .filter((profile) => !query || profile.name.toLowerCase().includes(query))
    .map((profile) => ({ id: profile.id, name: profile.name, subtitle: profile.phone || profile.code || '' }))
}
function selectProfile(kind: PartyKind, id: number | null): void {
  const previousId = props.modelValue[`${kind}_profile_id`]
  const patch: Partial<TripLorryDetails> = { [`${kind}_profile_id`]: id }
  if (props.modelValue.paid_to_profile_id === previousId && previousId !== id) {
    patch.paid_to_profile_id = null
  }
  update(patch)
}
const selectedProfiles = computed(() => kinds.map(profileFor).filter((profile): profile is LorryPartyProfile => profile !== null))
const paidToOptions = computed(() => selectedProfiles.value.map((profile) => ({ id: profile.id, label: `${profile.name} (${profile.type.toUpperCase()})` })))
const paidTo = computed<number | null>({
  get: () => props.modelValue.paid_to_profile_id,
  set: (value) => {
    if (value !== props.modelValue.paid_to_profile_id) {
      update({ paid_to_profile_id: value })
    }
  },
})
function moneyField(key: 'lorry_hire_amount' | 'advance_amount' | 'final_amount_paid') {
  return computed<number | ''>({
    get: () => props.modelValue[key] ? (props.modelValue[key] || 0) / 100 : '',
    set: (value) => update({ [key]: value === '' ? 0 : Math.round(Number(value) * 100) }),
  })
}
const lorryHire = moneyField('lorry_hire_amount'), advancePaid = moneyField('advance_amount'), finalPaid = moneyField('final_amount_paid')
const balanceDue = computed(() => (Math.max(props.modelValue.lorry_hire_amount - props.modelValue.advance_amount - (props.modelValue.final_amount_paid || 0), 0) / 100).toFixed(2))
function openCreate(kind: PartyKind, query: string): void {
  modalKind.value = kind; modalInitialName.value = query || ''; modalProfile.value = null; modalOpen.value = true
}
function openEdit(kind: PartyKind): void {
  modalKind.value = kind; modalInitialName.value = ''; modalProfile.value = profileFor(kind); modalOpen.value = true
}
function profileSaved(profile: LorryPartyProfile): void {
  profiles.value = [...profiles.value.filter((candidate) => candidate.id !== profile.id), profile]
  selectProfile(profile.type.toLowerCase() as PartyKind, profile.id)
  modalOpen.value = false
}
function validate(): string {
  if (!props.modelValue.paid_to_profile_id) return 'Select Paid To from the selected Owner, Driver, or Broker.'
  if (props.modelValue.advance_amount > props.modelValue.lorry_hire_amount) return 'Advance Paid cannot be greater than Lorry Hire.'
  if ((props.modelValue.advance_amount + (props.modelValue.final_amount_paid || 0)) > props.modelValue.lorry_hire_amount) return 'Advance Paid + Due / Final Paid cannot be greater than Lorry Hire.'
  return ''
}
watch(() => profileFor('driver')?.id, () => emit('driver-profile-change', profileFor('driver')), { immediate: true })
onMounted(async () => {
  try {
    const { data } = await props.client.get('/api/v1/lorry-party-profiles')
    profiles.value = data.data as LorryPartyProfile[]
  } catch (cause: any) {
    error.value = cause?.response?.data?.message || 'Party profiles could not be loaded.'
  }
})
defineExpose({ validate })
</script>

