<template>
  <div class="grid grid-cols-5 gap-4 mb-8">
    <h2 class="col-span-5 font-semibold text-start text-section text-heading lg:col-span-1">
      {{ $t('customers.portal_access') }}
    </h2>

    <BaseInputGrid class="col-span-5 lg:col-span-4">
      <div class="md:col-span-2">
        <p class="text-sm text-muted">
          {{ $t('customers.portal_access_text') }}
        </p>
        <BaseSwitch
          v-model="customerStore.currentCustomer.enable_portal"
          class="mt-1 flex"
        />
      </div>

      <BaseInputGroup
        v-if="customerStore.currentCustomer.enable_portal"
        :content-loading="contentLoading"
        :label="$t('customers.portal_access_url')"
        class="md:col-span-2"
        :help-text="$t('customers.portal_access_url_help')"
      >
        <CopyInputField :token="portalUrl" />
      </BaseInputGroup>

      <BaseInputGroup
        v-if="customerStore.currentCustomer.enable_portal"
        :content-loading="contentLoading"
        :error="passwordError"
        :label="$t('customers.password')"
      >
        <BaseInput
          v-model.trim="customerStore.currentCustomer.password"
          :content-loading="contentLoading"
          type="password"
          revealable
          name="password"
          :invalid="passwordInvalid"
          @input="emit('touchPassword')"
        />
      </BaseInputGroup>

      <BaseInputGroup
        v-if="customerStore.currentCustomer.enable_portal"
        :error="confirmPasswordError"
        :content-loading="contentLoading"
        :label="$t('customers.confirm_password')"
      >
        <BaseInput
          v-model.trim="customerStore.currentCustomer.confirm_password"
          :content-loading="contentLoading"
          type="password"
          revealable
          name="confirm_password"
          :invalid="confirmPasswordInvalid"
          @input="emit('touchConfirmPassword')"
        />
      </BaseInputGroup>
    </BaseInputGrid>
  </div>
</template>

<script setup lang="ts">
import { useCustomerStore } from '../store'
import CopyInputField from './CopyInputField.vue'

withDefaults(
  defineProps<{
    portalUrl: string
    contentLoading?: boolean
    passwordError?: string
    confirmPasswordError?: string
    passwordInvalid?: boolean
    confirmPasswordInvalid?: boolean
  }>(),
  {
    contentLoading: false,
    passwordError: undefined,
    confirmPasswordError: undefined,
    passwordInvalid: false,
    confirmPasswordInvalid: false,
  },
)

const emit = defineEmits<{
  touchPassword: []
  touchConfirmPassword: []
}>()

const customerStore = useCustomerStore()
</script>
