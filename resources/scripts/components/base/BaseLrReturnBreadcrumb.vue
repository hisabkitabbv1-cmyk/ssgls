<template>
  <!-- Dispatch-owned return context replaces the normal document breadcrumb. -->
  <BaseBreadcrumb
    v-if="fromTripCreate"
    :back-to="tripCreatePath"
    :back-label="$t('lr_receipts.back_to_trip_creation')"
  >
    <BaseBreadcrumbItem :title="$t('lr_receipts.trips')" :to="tripsPath" />
    <BaseBreadcrumbItem :title="$t('lr_receipts.new_trip')" :to="tripCreatePath" />
    <BaseBreadcrumbItem v-if="title" :title="title" />
  </BaseBreadcrumb>
  <BaseBreadcrumb
    v-else-if="trip"
    :back-to="tripReturnPath"
    back-label="Back to Trip"
  >
    <BaseBreadcrumbItem :title="$t('lr_receipts.trips')" :to="tripsPath" />
    <BaseBreadcrumbItem :title="trip.number" :to="tripReturnPath" />
    <BaseBreadcrumbItem v-if="title" :title="title" />
  </BaseBreadcrumb>
  <BaseBreadcrumb
    v-else-if="lr"
    :back-to="returnPath"
    :back-label="$t('lr_receipts.back_to_lr_documents')"
  >
    <BaseBreadcrumbItem :title="$t('lr_receipts.dispatch_board')" :to="dispatchBoardPath" />
    <BaseBreadcrumbItem :title="lr.number" :to="returnPath" />
    <BaseBreadcrumbItem v-if="title" :title="title" />
  </BaseBreadcrumb>
  <slot v-else />
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { lrRelatedDocumentsPath, readLrReturn, readTripReturn, tripDetailPath } from '@/scripts/utils/lr-return'

withDefaults(defineProps<{ title?: string }>(), { title: '' })

const route = useRoute()
const fromTripCreate = computed(() => route.query.from === 'trip-create')
const tripsPath = '/admin/modules/lr-receipts/trips'
const tripCreatePath = '/admin/modules/lr-receipts/trips/create'
const trip = computed(() => readTripReturn(route.query))
const tripReturnPath = computed(() => trip.value ? tripDetailPath(trip.value) : '')
const lr = computed(() => readLrReturn(route.query))
const returnPath = computed(() => lr.value ? lrRelatedDocumentsPath(lr.value.id) : '')
const dispatchBoardPath = '/admin/modules/lr-receipts/dispatch-board'
</script>
