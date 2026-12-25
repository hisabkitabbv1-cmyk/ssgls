<template>
  <!--
    A back trail above the page title. Home and the current page drop out
    (BaseBreadcrumbItem hides them), so a top-level page shows nothing here
    and a nested one shows the way back, for example "‹ Invoices".
  -->
  <nav
    class="order-first mb-1.5 [&:not(:has(li.crumb))]:hidden"
    :aria-label="$t('general.breadcrumb')"
  >
    <ol class="flex flex-wrap items-center text-sm text-muted">
      <li v-if="backTo" class="flex items-center -ms-2 me-0.5">
        <router-link
          :to="backTo"
          :aria-label="backLabel || $t('general.back')"
          class="flex h-8 w-8 items-center justify-center rounded-md text-muted hover:bg-hover hover:text-heading focus-visible:outline-2"
        >
          <BaseIcon name="ChevronLeftIcon" class="w-4 h-4" />
        </router-link>
      </li>
      <li v-else aria-hidden="true" class="flex items-center -ms-1 me-0.5">
        <BaseIcon name="ChevronLeftIcon" class="w-4 h-4" />
      </li>
      <slot />
    </ol>
  </nav>
</template>

<script setup lang="ts">
interface Props {
  backTo?: string
  backLabel?: string
}

withDefaults(defineProps<Props>(), { backTo: '', backLabel: '' })
</script>
