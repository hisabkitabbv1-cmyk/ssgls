<template>
  <!-- A document opened from an LR's Related Documents page offers a way back
       to that page. Shown only when the link carries the LR context. -->
  <div
    v-if="lr"
    class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-md border border-line-default bg-surface-secondary px-4 py-2.5"
  >
    <p class="text-sm text-body">
      {{ $t('lr_receipts.opened_from_lr', { lr: lr.number }) }}
    </p>
    <router-link
      :to="lrRelatedDocumentsPath(lr.id)"
      class="inline-flex items-center gap-1.5 text-sm font-medium text-primary-600 hover:underline"
    >
      <BaseIcon name="ArrowLeftIcon" class="h-4 w-4" />
      {{ $t('lr_receipts.back_to_lr_documents') }}
    </router-link>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { lrRelatedDocumentsPath, readLrReturn } from '@/scripts/utils/lr-return'

const route = useRoute()
const lr = computed(() => readLrReturn(route.query))
</script>
