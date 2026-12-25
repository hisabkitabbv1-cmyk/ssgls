<template>
  <section v-if="!initialized || loadError || shipments.length" class="mt-10" aria-labelledby="customer-shipment-tracking-title">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
      <div>
        <div class="flex items-center gap-2">
          <h2 id="customer-shipment-tracking-title" class="text-xl font-semibold text-heading">
            {{ $t('customer_portal.shipment_tracking.title') }}
          </h2>
          <span v-if="shipments.length" class="px-2 py-0.5 text-xs font-medium rounded-full bg-primary-50 text-primary-700">{{ shipments.length }}</span>
        </div>
        <p v-if="lastRefreshed" class="mt-1 text-xs text-subtle">
          {{ $t('customer_portal.shipment_tracking.last_refreshed', { time: lastRefreshed }) }}
        </p>
      </div>
      <BaseButton size="sm" variant="primary-outline" @click="$router.push({ name: 'customer-portal.shipment-tracking' })">
        {{ $t('customer_portal.shipment_tracking.view_all') }}
      </BaseButton>
    </div>

    <p v-if="loadError" role="alert" class="p-3 mb-4 text-sm rounded-lg bg-alert-error-bg text-alert-error-text">
      {{ shipments.length ? $t('customer_portal.shipment_tracking.refresh_failed') : $t('customer_portal.shipment_tracking.load_failed') }}
    </p>
    <BaseContentPlaceholders v-if="loading && !initialized" :rounded="true" class="p-5 border border-line-default">
      <BaseContentPlaceholdersText :lines="2" class="max-w-sm" />
      <BaseContentPlaceholdersBox class="w-full h-24 mt-4" />
    </BaseContentPlaceholders>

    <div v-else class="grid items-start grid-cols-1 gap-5 xl:grid-cols-2">
      <CustomerShipmentTrackingCard
        v-for="shipment in previewShipments"
        :key="shipment.lr_id"
        :shipment="shipment"
        :refreshing="loading"
        :refresh-cooldown="cooldownRemaining"
        @refresh="refresh"
      />
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import CustomerShipmentTrackingCard from './CustomerShipmentTrackingCard.vue'
import { useCustomerShipmentTracking } from '../composables/use-customer-shipment-tracking'

const {
  shipments,
  loading,
  initialized,
  loadError,
  lastRefreshed,
  cooldownRemaining,
  refresh,
} = useCustomerShipmentTracking()
const previewShipments = computed(() => shipments.value.slice(0, 2))
</script>
