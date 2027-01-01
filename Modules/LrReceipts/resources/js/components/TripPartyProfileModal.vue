<template>
  <BaseModal :show="show" size="md" closable @close="$emit('close')">
    <template #header>{{ profile ? 'Edit' : 'Add New Party' }} — {{ kindLabel }}</template>
    <form class="space-y-4 p-6" @submit.prevent="save">
      <p v-if="error" class="rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>
      <BaseInputGroup label="Name" required><BaseInput v-model="form.name" required /></BaseInputGroup>
      <div class="grid gap-4 md:grid-cols-2">
        <BaseInputGroup label="Phone"><BaseInput v-model="form.phone" /></BaseInputGroup>
        <BaseInputGroup label="Code"><BaseInput v-model="form.code" /></BaseInputGroup>
      </div>
      <BaseInputGroup label="Address"><BaseTextarea v-model="form.address" :rows="2" /></BaseInputGroup>
      <div v-if="kind !== 'driver'" class="grid gap-4 md:grid-cols-2">
        <BaseInputGroup label="PAN"><BaseInput v-model="form.pan_number" /></BaseInputGroup>
        <BaseInputGroup label="Bank account"><BaseInput v-model="form.bank_account_no" /></BaseInputGroup>
      </div>
      <template v-if="kind === 'driver'">
        <div class="grid gap-4 md:grid-cols-2">
          <BaseInputGroup label="Licence number"><BaseInput v-model="form.licence_no" /></BaseInputGroup>
          <BaseInputGroup label="Licence date"><BaseInput v-model="form.licence_date" type="date" /></BaseInputGroup>
          <BaseInputGroup label="Licence issued by"><BaseInput v-model="form.licence_issued_by" /></BaseInputGroup>
          <BaseInputGroup label="Valid until"><BaseInput v-model="form.valid_up_to" type="date" /></BaseInputGroup>
        </div>
        <BaseInputGroup label="RTO address"><BaseTextarea v-model="form.rto_address" :rows="2" /></BaseInputGroup>
      </template>
      <BaseInputGroup v-if="kind === 'broker'" label="Advice date"><BaseInput v-model="form.advice_date" type="date" /></BaseInputGroup>
      <div class="flex justify-end gap-2">
        <BaseButton type="button" variant="primary-outline" @click="$emit('close')">Cancel</BaseButton>
        <BaseButton type="submit" :loading="saving">Save &amp; Select</BaseButton>
      </div>
    </form>
  </BaseModal>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import type { AxiosInstance } from 'axios'
import type { LorryPartyProfile } from '../types/transport'

type TripPartyKind = 'owner' | 'driver' | 'broker'

const props = defineProps<{
  show: boolean
  kind: TripPartyKind
  profile?: LorryPartyProfile | null
  initialName?: string
  client: AxiosInstance
}>()
const emit = defineEmits<{ close: [], saved: [profile: LorryPartyProfile] }>()
const saving = ref(false)
const error = ref('')
const form = reactive({
  name: '', phone: '', code: '', address: '', pan_number: '', bank_account_no: '',
  licence_no: '', licence_date: '', licence_issued_by: '', rto_address: '', valid_up_to: '', advice_date: '',
})
const kindLabel = computed(() => props.kind.charAt(0).toUpperCase() + props.kind.slice(1))

function reset(): void {
  error.value = ''
  Object.keys(form).forEach((key) => { form[key as keyof typeof form] = '' })
  if (props.profile) {
    Object.keys(form).forEach((key) => {
      form[key as keyof typeof form] = (props.profile as unknown as Record<string, string | null>)[key] || ''
    })
  } else {
    form.name = props.initialName || ''
  }
}

watch(() => [props.show, props.profile?.id, props.initialName], reset, { immediate: true })

async function save(): Promise<void> {
  saving.value = true
  error.value = ''
  try {
    const payload = { ...form, type: props.kind, customer_id: props.profile?.customer_id || null }
    const response = await (props.profile
      ? props.client.put(`/api/v1/lorry-party-profiles/${props.profile.id}`, payload)
      : props.client.post('/api/v1/lorry-party-profiles', payload))
    emit('saved', response.data.data as LorryPartyProfile)
  } catch (cause: any) {
    error.value = cause?.response?.data?.message || 'Party profile could not be saved.'
  } finally {
    saving.value = false
  }
}
</script>
