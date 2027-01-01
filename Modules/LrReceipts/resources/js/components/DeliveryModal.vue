<template>
  <BaseModal :show="show" closable @close="emit('close')">
    <template #header>Record Delivery</template>
    <form class="space-y-4 p-6" @submit.prevent="save">
      <p class="text-sm text-muted">{{ description }}</p>
      <BaseInputGroup label="Actual time" required><BaseInput v-model="form.occurred_at" type="datetime-local" required /></BaseInputGroup>
      <BaseInputGroup label="Receiver name" required><BaseInput v-model="form.receiver_name" required /></BaseInputGroup>
      <BaseInputGroup label="Receiver phone"><BaseInput v-model="form.receiver_phone" /></BaseInputGroup>
      <BaseInputGroup label="Notes"><BaseTextarea v-model="form.notes" :rows="3" /></BaseInputGroup>
      <p v-if="error" class="rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>
      <div class="flex justify-end gap-2"><BaseButton type="button" variant="primary-outline" @click="emit('close')">Cancel</BaseButton><BaseButton type="submit" :loading="saving">Save outcome</BaseButton></div>
    </form>
  </BaseModal>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import type { AxiosInstance } from 'axios'
import { transportApi } from '../api/transport'
import type { JourneyLeg } from '../types/transport'
const props = defineProps<{ show: boolean, leg?: JourneyLeg, client: AxiosInstance }>()
const emit = defineEmits<{ close: [], saved: [] }>()
const saving = ref(false)
const error = ref('')
const form = reactive({ occurred_at: '', receiver_name: '', receiver_phone: '', notes: '' })
const description = computed(() => `${props.leg?.lr.number ?? ''} · ${props.leg?.lr.customer ?? ''}`)
watch(() => props.show, (show) => { if (show) { error.value = ''; form.occurred_at = new Date().toISOString().slice(0, 16) } })
async function save(): Promise<void> {
  saving.value = true
  error.value = ''
  try {
    const payload = { ...form, occurred_at: new Date(form.occurred_at).toISOString(), outcome: 'DELIVERED' }
    if (props.leg) await transportApi.deliver(props.client, props.leg.id, payload)
    emit('saved')
    emit('close')
  } catch (reason: any) { error.value = reason?.response?.data?.message || 'The outcome could not be saved.' }
  finally { saving.value = false }
}
</script>
