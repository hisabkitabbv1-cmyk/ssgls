<template>
  <BaseCard class="relative z-20">
    <template #header><h2 class="font-semibold text-heading">Register Tracking Device</h2></template>
    <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2">
      <BaseInputGroup label="Driver Name" required>
        <BaseInput v-model="driverName" placeholder="Enter driver name" />
      </BaseInputGroup>
      <BaseInputGroup label="Mobile Number" required>
        <BaseInput v-model="driverPhone" type="tel" placeholder="Enter driver mobile number" />
      </BaseInputGroup>
    </div>
    <div class="mt-4 flex flex-wrap items-center gap-2">
      <BaseButton type="button" :loading="saving" :disabled="saving" @click="registerDevice">
        {{ modelValue ? 'Register New Device' : 'Register Device' }}
      </BaseButton>
      <BaseButton v-if="modelValue" type="button" variant="primary-outline" :disabled="saving" @click="clearDevice">
        Remove Tracking
      </BaseButton>
    </div>
    <p class="mt-3 text-sm text-muted">Enter Driver Name and Mobile Number to generate a Device ID for the Traccar Client APK. You can skip this now and register later via Edit Trip.</p>
    <p v-if="error" class="mt-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>

    <div v-if="visibleSetup" class="mt-5 rounded-lg bg-alert-info-bg p-4 text-alert-info-text">
      <h3 class="font-semibold">Traccar Client Setup</h3>
      <p class="mt-1 text-sm">Enter these two values in the Traccar Client mobile APK on the driver’s phone.</p>
      <div class="mt-4 grid gap-4 md:grid-cols-2">
        <BaseInputGroup label="Server URL">
          <div class="flex gap-2">
            <BaseInput :model-value="visibleSetup.server_url || 'Not configured'" readonly class="flex-1" />
            <BaseButton type="button" variant="primary-outline" :disabled="!visibleSetup.server_url" @click="copy(visibleSetup.server_url, 'server')">{{ copied === 'server' ? 'Copied' : 'Copy' }}</BaseButton>
          </div>
        </BaseInputGroup>
        <BaseInputGroup label="Device Identifier">
          <div class="flex gap-2">
            <BaseInput :model-value="visibleSetup.device_id" readonly class="flex-1" />
            <BaseButton type="button" variant="primary-outline" @click="copy(visibleSetup.device_id, 'device')">{{ copied === 'device' ? 'Copied' : 'Copy' }}</BaseButton>
          </div>
        </BaseInputGroup>
      </div>
    </div>
  </BaseCard>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import type { AxiosInstance } from 'axios'
import { transportApi } from '../api/transport'
import type { LorryPartyProfile, TrackingDevice } from '../types/transport'

const props = defineProps<{ modelValue: number | null, client: AxiosInstance, driverProfile: LorryPartyProfile | null }>()
const emit = defineEmits<{ 'update:modelValue': [id: number | null] }>()

const driverName = ref('')
const driverPhone = ref('')
const saving = ref(false)
const error = ref('')
const copied = ref('')
const clearedByUser = ref(false)
const activeDevice = ref<TrackingDevice | null>(null)

const visibleSetup = computed(() => (activeDevice.value?.id === props.modelValue ? activeDevice.value?.setup || null : null))

watch(() => props.driverProfile, (profile) => {
  if (!profile || clearedByUser.value) return
  if (!driverName.value.trim() && profile.name) driverName.value = profile.name
  if (!driverPhone.value.trim() && profile.phone) driverPhone.value = profile.phone
}, { immediate: true })

async function registerDevice(): Promise<void> {
  error.value = ''
  const name = driverName.value.trim()
  const phone = driverPhone.value.trim()
  if (!name) {
    error.value = 'Enter Driver Name.'
    return
  }
  if (!phone) {
    error.value = 'Enter Mobile Number.'
    return
  }

  saving.value = true
  try {
    const response = await transportApi.registerDevice(props.client, {
      label: name,
      driver_name: name,
      driver_phone: phone,
      driver_profile_id: props.driverProfile?.id || null,
    })
    activeDevice.value = response.data
    clearedByUser.value = false
    copied.value = ''
    emit('update:modelValue', response.data.id)
  } catch (cause: any) {
    error.value = cause?.response?.data?.message || 'The tracking device could not be registered.'
  } finally {
    saving.value = false
  }
}

function clearDevice(): void {
  activeDevice.value = null
  driverName.value = ''
  driverPhone.value = ''
  clearedByUser.value = true
  copied.value = ''
  emit('update:modelValue', null)
}

async function copy(value: string | null, field: string): Promise<void> {
  if (!value) return
  if (navigator.clipboard && window.isSecureContext) await navigator.clipboard.writeText(value)
  else {
    const textarea = document.createElement('textarea')
    textarea.value = value
    textarea.style.position = 'fixed'
    textarea.style.opacity = '0'
    document.body.appendChild(textarea)
    textarea.focus()
    textarea.select()
    document.execCommand('copy')
    document.body.removeChild(textarea)
  }
  copied.value = field
}

onMounted(async () => {
  if (!props.modelValue) return
  try {
    const list = (await transportApi.devices(props.client)).data
    const found = list.find((candidate) => candidate.id === props.modelValue) || null
    if (found) {
      activeDevice.value = found
      if (found.driver_name) driverName.value = found.driver_name
      if (found.driver_phone) driverPhone.value = found.driver_phone
    }
  } catch (cause: any) {
    error.value = cause?.response?.data?.message || 'Tracking device details could not be loaded.'
  }
})
</script>
