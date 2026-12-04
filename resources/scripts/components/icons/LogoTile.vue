<!-- [Hisabkitabb feature v1] -->
<template>
  <!--
    [Hisabkitabb feature v1] The HisabKitabb mark in its indigo tile, drawn
    into a 48 x 48 area of the parent <svg>: the open ledger book in white,
    and the check on a solid white badge. The same art as the phone app icon
    and the favicon.
  -->
  <defs>
    <linearGradient :id="gradientId" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" style="stop-color: var(--color-hero-to)" />
      <stop offset="1" style="stop-color: var(--color-hero-from)" />
    </linearGradient>
  </defs>
  <rect width="48" height="48" rx="11" :fill="`url(#${gradientId})`" />
  <g transform="translate(23 24) scale(0.8) translate(-24 -24)" fill="none">
    <!-- The open ledger book: two pages meeting at a spine that dips at the
         top and the bottom, the way a book lying open does. -->
    <path
      d="M24 15.5 Q19 11.5 12.5 12.3 L12.5 31.8 Q19 31 24 34.2 Q29 31 35.5 31.8 L35.5 12.3 Q29 11.5 24 15.5 Z"
      stroke="#fff"
      stroke-width="3"
      stroke-linejoin="round"
    />
    <path d="M24 15.5 V34.2" stroke="#fff" stroke-width="3" stroke-linecap="round" />
    <path d="M16.8 18.6h4.4 M26.8 18.6h4.4" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity="0.7" />
    <!-- A ring in the tile's own colour keeps the badge clear of the book -->
    <circle cx="33" cy="33" r="11.4" style="fill: color-mix(in srgb, var(--color-hero-from) 63%, var(--color-hero-to))" />
    <circle cx="33" cy="33" r="9" fill="#fff" />
    <path
      d="M29.2 33.2 l2.6 2.7 l4.6 -5.6"
      stroke-width="3"
      stroke-linecap="round"
      stroke-linejoin="round"
      style="stroke: var(--color-hero-to)"
    />
  </g>
</template>

<script setup lang="ts">
import { useId } from 'vue'

// Each logo on the page gets its own gradient, so hiding one never blanks another
const gradientId = `logo-tile-${useId()}`
</script>
