<template>
  <BaseDropdown :label="`Actions for ${tripNumber}`">
    <template #activator>
      <span data-overflow class="inline-flex size-11 items-center justify-center rounded-lg border border-line-default bg-surface text-body hover:bg-hover md:size-9"><BaseIcon name="EllipsisHorizontalIcon" class="size-5" /></span>
    </template>
    <BaseDropdownItem v-if="canAddLrs" @click="emit('addLrs')"><BaseIcon name="PlusIcon" class="me-3 size-5 text-subtle group-hover:text-muted" />Add LR</BaseDropdownItem>
    <BaseDropdownItem v-if="canDeliver" @click="emit('deliver')"><BaseIcon name="CheckCircleIcon" class="me-3 size-5 text-subtle group-hover:text-muted" />Mark As Delivered</BaseDropdownItem>
    <BaseDropdownItem v-if="lrPdfUrl" @click="emit('download', 'lr')"><BaseIcon name="ArrowDownTrayIcon" class="me-3 size-5 text-subtle group-hover:text-muted" />Download LR Receipt</BaseDropdownItem>
    <BaseDropdownItem v-if="invoicePdfUrl && finance?.permissions.revenue" @click="emit('download', 'invoice')"><BaseIcon name="ArrowDownTrayIcon" class="me-3 size-5 text-subtle group-hover:text-muted" />Download Invoice Receipt</BaseDropdownItem>
    <BaseDropdownItem v-if="finance?.permissions.supplier && finance.supplier?.pdf_url" @click="emit('download', 'lorry')"><BaseIcon name="ArrowDownTrayIcon" class="me-3 size-5 text-subtle group-hover:text-muted" />Download Lorry Receipt</BaseDropdownItem>
    <BaseDropdownItem v-if="podDownloadUrl" @click="emit('download', 'pod')"><BaseIcon name="ArrowDownTrayIcon" class="me-3 size-5 text-subtle group-hover:text-muted" />Download POD Receipt</BaseDropdownItem>
    <BaseDropdownItem v-if="hasFinance" @click="emit('download', 'finance')"><BaseIcon name="ArrowDownTrayIcon" class="me-3 size-5 text-subtle group-hover:text-muted" />Download Finance Report</BaseDropdownItem>
  </BaseDropdown>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { TripFinance } from '../types/transport'

const props = defineProps<{
  tripNumber: string
  canAddLrs: boolean
  canDeliver: boolean
  lrPdfUrl?: string | null
  invoicePdfUrl?: string | null
  podDownloadUrl?: string | null
  finance: TripFinance | null
}>()
const emit = defineEmits<{ addLrs: [], deliver: [], download: [kind: 'lr' | 'invoice' | 'lorry' | 'pod' | 'finance'] }>()
const hasFinance = computed(() => !!props.finance && Object.values(props.finance.permissions).some(Boolean))
</script>
