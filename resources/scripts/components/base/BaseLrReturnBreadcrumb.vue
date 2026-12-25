<template>
  <!-- Dispatch-owned return context replaces the normal document breadcrumb. -->
  <BaseBreadcrumb
    v-if="lr"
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
import { lrRelatedDocumentsPath, readLrReturn } from '@/scripts/utils/lr-return'

withDefaults(defineProps<{ title?: string }>(), { title: '' })

const route = useRoute()
const lr = computed(() => readLrReturn(route.query))
const returnPath = computed(() => lr.value ? lrRelatedDocumentsPath(lr.value.id) : '')
const dispatchBoardPath = '/admin/modules/lr-receipts/dispatch-board'
</script>
