<template>
  <div
    class="
      flex min-h-screen items-center justify-center bg-surface-tertiary px-4 py-12
      sm:px-6 lg:px-8
    "
  >
    <NotificationRoot />

    <div class="w-full max-w-md">
      <div class="mb-10 flex justify-center">
        <MainLogo
          v-if="!customerLogo && !logoLoadFailed"
          class="block w-auto max-w-full h-11 text-heading"
        />

        <img
          v-else-if="customerLogo && !logoLoadFailed"
          :src="customerLogo"
          :alt="companyName"
          class="block h-auto w-44 max-w-full"
          @error="logoLoadFailed = true"
        />
        <span v-else class="text-xl font-semibold text-heading">
          {{ companyName }}
        </span>
      </div>

      <div class="rounded-2xl border border-line-default bg-surface px-6 py-8 shadow-sm sm:px-8">
        <div class="mb-8 text-start">
          <h1 class="text-2xl font-semibold tracking-tight text-heading">
            {{ pageTitle }}
          </h1>
          <p class="mt-2 text-sm leading-6 text-muted">
            {{ pageDescription }}
          </p>
        </div>

        <router-view />
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useI18n } from 'vue-i18n'
import NotificationRoot from '@/scripts/components/notifications/NotificationRoot.vue'
import MainLogo from '@/scripts/components/icons/MainLogo.vue'

declare global {
  interface Window {
    customer_logo?: string
    customer_company_name?: string
    customer_page_title?: string
  }
}

const route = useRoute()
const { t } = useI18n()

const customerLogo = computed<string | false>(() => {
  return window.customer_logo || false
})
const logoLoadFailed = ref(false)
const companyName = window.customer_company_name || ''

const pageTitle = computed<string>(() => {
  if (route.name === 'customer-portal.forgot-password') {
    return t('login.forgot_password')
  }

  if (route.name === 'customer-portal.reset-password') {
    return t('login.reset_password')
  }

  if (route.name === 'customer-portal.login' && companyName) {
    return t('login.welcome_to_company', { company: companyName })
  }

  return window.customer_page_title || t('customers.portal_access')
})

const pageDescription = computed<string>(() => {
  if (route.name === 'customer-portal.forgot-password') {
    return t('login.enter_email')
  }

  if (route.name === 'customer-portal.reset-password') {
    return t('customers.portal_access_text')
  }

  if (route.name === 'customer-portal.login') {
    return t('login.sign_in_to_continue')
  }

  return t('customers.portal_access_text')
})
</script>
