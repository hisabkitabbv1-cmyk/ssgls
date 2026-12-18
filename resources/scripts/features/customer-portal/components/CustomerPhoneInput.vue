<template>
  <div class="flex gap-2">
    <select
      v-model="selectedCountry"
      :aria-label="$t('general.country')"
      class="h-[38px] shrink-0 rounded-lg border field-border bg-surface px-2 text-sm text-heading focus:border-focus focus:outline-hidden focus:ring-1 focus:ring-focus"
      @change="emitPhone"
    >
      <option
        v-for="country in countries"
        :key="country.code"
        :value="country.code"
      >
        {{ country.flag }} {{ country.dialCode }}
      </option>
    </select>

    <BaseInput
      v-model="nationalNumber"
      type="tel"
      inputmode="tel"
      autocomplete="tel-national"
      container-class="min-w-0 flex-1"
      placeholder="98765 43210"
      @update:model-value="emitPhone"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'

interface Country {
  code: string
  dialCode: string
  flag: string
}

const props = withDefaults(defineProps<{ modelValue?: string | null }>(), {
  modelValue: '',
})
const emit = defineEmits<{ 'update:modelValue': [value: string] }>()

function countryFlag(code: string): string {
  return String.fromCodePoint(...code.toUpperCase().split('').map((c) => 0x1f1e6 + c.charCodeAt(0) - 65))
}

const countries: Country[] = [
  ['IN', '+91'],
  ['US', '+1'],
  ['GB', '+44'],
  ['AE', '+971'],
  ['SA', '+966'],
  ['AU', '+61'],
  ['CA', '+1'],
  ['SG', '+65'],
  ['MY', '+60'],
  ['NP', '+977'],
  ['BD', '+880'],
  ['LK', '+94'],
  ['PK', '+92'],
  ['QA', '+974'],
  ['OM', '+968'],
  ['KW', '+965'],
  ['BH', '+973'],
  ['DE', '+49'],
  ['FR', '+33'],
  ['IT', '+39'],
  ['ES', '+34'],
  ['NL', '+31'],
  ['ZA', '+27'],
  ['NZ', '+64'],
  ['JP', '+81'],
  ['CN', '+86'],
].map(([code, dialCode]) => ({ code, dialCode, flag: countryFlag(code) }))

const selectedCountry = ref('IN')
const nationalNumber = ref('')

function selectedDialCode(): string {
  return countries.find((country) => country.code === selectedCountry.value)?.dialCode || '+91'
}

function emitPhone(): void {
  const number = nationalNumber.value.trim()
  emit('update:modelValue', number ? `${selectedDialCode()}${number.replace(/[^0-9]/g, '')}` : '')
}

watch(
  () => props.modelValue,
  (value) => {
    const phone = (value || '').trim()
    const country = [...countries]
      .sort((a, b) => b.dialCode.length - a.dialCode.length)
      .find((item) => phone.startsWith(item.dialCode))

    if (country) {
      selectedCountry.value = country.code
      nationalNumber.value = phone.slice(country.dialCode.length)
    } else {
      nationalNumber.value = phone
    }
  },
  { immediate: true },
)
</script>
