<template>
  <!-- A document on an LR's Related Documents page. The link carries the LR, so
       the document can offer a way back; the icon opens it in a new tab and
       keeps this page where it is. -->
  <span class="inline-flex items-center gap-2">
    <router-link
      :to="{ path, query }"
      class="font-medium text-primary-600 hover:underline"
    >
      {{ label }}
    </router-link>
    <button
      type="button"
      class="shrink-0 text-subtle hover:text-heading"
      :aria-label="$t('lr_receipts.open_in_new_tab')"
      :title="$t('lr_receipts.open_in_new_tab')"
      @click="openInNewTab"
    >
      <BaseIcon name="ArrowTopRightOnSquareIcon" class="h-4 w-4" />
    </button>
  </span>
</template>

<script setup lang="ts">
import type { LocationQueryRaw } from 'vue-router'
import { useRouter } from 'vue-router'

const props = defineProps<{
  path: string
  label: string
  query: LocationQueryRaw
}>()

const router = useRouter()

function openInNewTab(): void {
  window.open(router.resolve({ path: props.path, query: props.query }).href, '_blank', 'noopener')
}
</script>
