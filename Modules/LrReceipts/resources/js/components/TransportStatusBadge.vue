<template>
  <BaseStatusPill :tone="tone">
    <slot>{{ text }}</slot>
  </BaseStatusPill>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import {
  formatTransportStatus,
  transportStatusTone,
  type TransportStatusKind,
  type TransportStatusTone,
} from '../support/status'

const props = withDefaults(defineProps<{
  kind: TransportStatusKind
  status: string
  label?: string
  overdue?: boolean
}>(), {
  label: '',
  overdue: false,
})

const tone = computed<TransportStatusTone>(() => transportStatusTone(props.kind, props.status, props.overdue))
const text = computed(() => `${props.label ? `${props.label} ` : ''}${formatTransportStatus(props.status)}`)
</script>
