<template>
  <BaseModal :show="show" size="md" closable @close="emit('close')">
    <template #header>Tracking Device Registration</template>
    <form class="space-y-4 p-6" @submit.prevent="save">
      <div class="grid gap-4 md:grid-cols-2">
        <BaseInputGroup label="Driver Name"><BaseInput v-model="form.driver_name" /></BaseInputGroup>
        <BaseInputGroup label="Driver Phone"><BaseInput v-model="form.driver_phone" /></BaseInputGroup>
      </div>
      <p class="text-sm text-muted">The registered device remains reusable even if Trip planning is cancelled. It does not start a Trip assignment by itself.</p>
      <p v-if="error" class="rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>
      <div class="flex justify-end gap-2">
        <BaseButton type="button" variant="primary-outline" @click="emit('close')">Cancel</BaseButton>
        <BaseButton type="submit" :loading="saving">Register Device</BaseButton>
      </div>
    </form>
  </BaseModal>
</template>

<script setup lang="ts">
import { reactive, ref, watch } from 'vue'
import type { AxiosInstance } from 'axios'
import { transportApi } from '../api/transport'
import type { LorryPartyProfile, TrackingDevice } from '../types/transport'

const props = defineProps<{ show: boolean, client: AxiosInstance, driverProfile: LorryPartyProfile | null }>()
const emit = defineEmits<{ close: [], saved: [device: TrackingDevice] }>()
const form = reactive({ driver_name: '', driver_phone: '' })
const saving = ref(false), error = ref('')

watch(() => props.show, (show) => {
  if (!show) return
  form.driver_name = props.driverProfile?.name || ''
  form.driver_phone = props.driverProfile?.phone || ''
  error.value = ''
})

async function save(): Promise<void> {
  saving.value = true
  error.value = ''
  try {
    const response = await transportApi.registerDevice(props.client, {
      ...form,
      driver_profile_id: props.driverProfile?.id || null,
    })
    emit('saved', response.data)
  } catch (cause: any) {
    error.value = cause?.response?.data?.message || 'The tracking device could not be registered.'
  } finally {
    saving.value = false
  }
}
</script>
