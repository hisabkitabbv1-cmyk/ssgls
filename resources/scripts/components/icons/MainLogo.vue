<!-- [Hisabkitabb feature v1] -->
<script setup lang="ts">
import { computed } from 'vue'
import LogoTile from './LogoTile.vue'

/**
 * The HisabKitabb lockup: the mark in its tile, then the wordmark.
 *
 * [Hisabkitabb feature v1] The wordmark is Geologica at weight 600 as a text
 * element — the app's own base font — taking its colour from the surrounding
 * text colour (a text-heading class, say). `lightColor` still sets it directly
 * for callers that pass one; `darkColor` is kept for compatibility and unused.
 */
interface Props {
  darkColor?: string
  lightColor?: string
}

const props = withDefaults(defineProps<Props>(), {
  darkColor: undefined,
  lightColor: undefined,
})

const style = computed(() => (props.lightColor ? { color: props.lightColor } : undefined))
</script>

<template>
  <svg
    viewBox="0 0 238 48"
    xmlns="http://www.w3.org/2000/svg"
    fill="none"
    :style="style"
    role="img"
    aria-label="HisabKitabb"
  >
    <LogoTile />
    <text
      x="66.56"
      y="34.5"
      fill="currentColor"
      font-family="'Geologica Variable', Geologica, ui-sans-serif, system-ui, sans-serif"
      font-size="24"
      font-weight="600"
      letter-spacing="-0.3"
    >
      HisabKitabb
    </text>
  </svg>
</template>
