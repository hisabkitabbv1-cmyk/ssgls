<template>
  <BasePage>
    <BasePageHeader :title="$t('customer_portal.shipment_tracking.menu')">
      <BaseBreadcrumb>
        <BaseBreadcrumbItem :title="$t('general.home')" :to="`/${store.companySlug}/customer/dashboard`" />
        <BaseBreadcrumbItem :title="$t('customer_portal.shipment_tracking.menu')" to="#" active />
      </BaseBreadcrumb>
    </BasePageHeader>

    <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
      <p class="text-sm text-muted">{{ $t('customer_portal.shipment_tracking.page_description') }}</p>
      <p v-if="lastRefreshed" class="text-xs text-subtle">{{ $t('customer_portal.shipment_tracking.last_refreshed', { time: lastRefreshed }) }}</p>
    </div>

    <p v-if="loadError" role="alert" class="p-3 mb-4 text-sm rounded-lg bg-alert-error-bg text-alert-error-text">
      {{ shipments.length ? $t('customer_portal.shipment_tracking.refresh_failed') : $t('customer_portal.shipment_tracking.load_failed') }}
    </p>
    <BaseContentPlaceholders v-if="loading && !initialized" :rounded="true" class="p-5 border border-line-default">
      <BaseContentPlaceholdersText :lines="2" class="max-w-sm" />
      <BaseContentPlaceholdersBox class="w-full h-24 mt-4" />
    </BaseContentPlaceholders>
    <BaseEmptyPlaceholder
      v-else-if="initialized && !loadError && !shipments.length"
      art="invoice"
      :title="$t('customer_portal.shipment_tracking.empty_title')"
      :description="$t('customer_portal.shipment_tracking.empty_description')"
    />
    <div v-else class="grid items-start grid-cols-1 gap-5 xl:grid-cols-2">
      <CustomerShipmentTrackingCard
        v-for="shipment in shipments"
        :key="shipment.lr_id"
        :shipment="shipment"
        :refreshing="loading"
        :refresh-cooldown="cooldownRemaining"
        @refresh="refresh"
      />
    </div>
  </BasePage>
</template>

<script setup lang="ts">
import CustomerShipmentTrackingCard from '../components/CustomerShipmentTrackingCard.vue'
import { useCustomerShipmentTracking } from '../composables/use-customer-shipment-tracking'
import { useCustomerPortalStore } from '../store'

const store = useCustomerPortalStore()
const {
  shipments,
  loading,
  initialized,
  loadError,
  lastRefreshed,
  cooldownRemaining,
  refresh,
} = useCustomerShipmentTracking()
</script>
