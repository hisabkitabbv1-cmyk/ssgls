<template>
  <div class="flex gap-2">
    <BaseInput
      :model-value="phoneParts.dialCode"
      disabled
      container-class="w-24 shrink-0"
      :aria-label="$t('customer_portal.country_code')"
    />
    <BaseInput
      :model-value="phoneParts.nationalNumber"
      type="tel"
      disabled
      container-class="min-w-0 flex-1"
      :placeholder="phoneParts.nationalNumber ? '' : '-'"
      :aria-label="$t('customers.phone_number')"
    />
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(defineProps<{ modelValue?: string | null }>(), {
  modelValue: '',
})

// Country code is not a separate customer column. Derive it only when the
// admin-owned phone value already contains a recognised international prefix.
const dialCodes = [
  '+91', '+1', '+44', '+971', '+966', '+61', '+65', '+60', '+977', '+880',
  '+94', '+92', '+974', '+968', '+965', '+973', '+49', '+33', '+39', '+34',
  '+31', '+27', '+64', '+81', '+86',
]

const phoneParts = computed<{ dialCode: string; nationalNumber: string }>(() => {
  const phone = (props.modelValue || '').trim()
  const dialCode = [...dialCodes]
    .sort((a, b) => b.length - a.length)
    .find((prefix) => phone.startsWith(prefix))

  return {
    dialCode: dialCode ?? '-',
    nationalNumber: dialCode ? phone.slice(dialCode.length).trim() : phone,
  }
})
</script>
