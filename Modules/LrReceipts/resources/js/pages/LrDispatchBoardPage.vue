<template>
  <!-- HisabKitab feature — the LR dispatch board, module page. Each LR sits in
       the stage its records give it: booked, in transit, delivered or settled.
       Nothing is moved by hand; a card opens its LR. One search box and one
       switch narrow the cards shown. -->
  <BasePage>
    <BasePageHeader :title="$t('lr_dispatch.title')" :subtitle="$t('lr_dispatch.subtitle')">
      <BaseBreadcrumb>
        <BaseBreadcrumbItem :title="$t('lr_receipts.title')" to="/admin/lr-receipts" />
        <BaseBreadcrumbItem :title="$t('lr_dispatch.title')" />
      </BaseBreadcrumb>

      <template #actions>
        <BaseButton variant="white" :disabled="loading" @click="load(true)">
          <template #left="slotProps">
            <BaseIcon name="ArrowPathIcon" :class="[slotProps.class, { 'animate-spin': loading }]" />
          </template>
          {{ $t('lr_dispatch.refresh') }}
        </BaseButton>
        <BaseButton variant="white" @click="router.push('/admin/lr-receipts')">
          <template #left="slotProps">
            <BaseIcon name="ArrowLeftIcon" :class="slotProps.class" />
          </template>
          {{ $t('lr_dispatch.back_to_lr_list') }}
        </BaseButton>
      </template>
    </BasePageHeader>

    <div class="mb-4 flex flex-wrap items-end gap-3">
      <div class="min-w-64 flex-1">
        <BaseInputGroup :label="$t('lr_dispatch.search')">
          <BaseInput
            v-model="search"
            :placeholder="$t('lr_dispatch.search_placeholder')"
          />
        </BaseInputGroup>
      </div>

      <button
        type="button"
        class="h-10 rounded-md border border-line-default px-3 text-sm font-medium"
        :class="attentionOnly ? 'bg-primary-600 text-white' : 'bg-surface text-heading'"
        :aria-pressed="attentionOnly"
        @click="attentionOnly = !attentionOnly"
      >
        {{ $t('lr_dispatch.attention_only') }}
      </button>

      <BaseButton v-if="search || attentionOnly" variant="white" @click="clearFilters">
        {{ $t('lr_dispatch.filter_clear') }}
      </BaseButton>
    </div>

    <p class="mb-4 text-sm text-muted" aria-live="polite">
      {{ $t('lr_dispatch.attention_count', { count: attentionTotal }) }}
      <span v-if="lastLoadedAt" class="ms-2">
        · {{ $t('lr_dispatch.last_updated', { time: lastLoadedAt.toLocaleTimeString() }) }}
      </span>
      <span v-if="search || attentionOnly" class="ms-2">
        · {{ $t('lr_dispatch.showing', { shown: shownTotal, total: allTotal }) }}
      </span>
    </p>

    <div class="flex gap-4 overflow-x-auto pb-4">
      <BaseCard
        v-for="column in shownColumns"
        :key="column.status"
        container-class="flex w-72 shrink-0 flex-col p-3 bg-surface-secondary"
      >
        <div class="mb-3 flex items-center justify-between">
          <h2 class="font-semibold text-section text-heading">
            {{ $t(`lr_dispatch.stage_${column.status}`) }}
          </h2>
          <span class="text-xs font-medium text-muted">{{ column.cards.length }}</span>
        </div>

        <div class="flex-1 space-y-2">
          <LrDispatchCard v-for="card in column.cards" :key="card.id" :card="card" />
        </div>

        <p v-if="!column.cards.length" class="py-6 text-center text-sm text-muted">
          {{ $t('lr_dispatch.empty_stage') }}
        </p>
      </BaseCard>
    </div>
  </BasePage>
</template>

<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import type { AxiosInstance } from 'axios'
import type { Router } from 'vue-router'
import { board } from '@/api/lr-dispatch'
import type { LrDispatchColumn } from '@/types/lr-dispatch'
import LrDispatchCard from '@/components/LrDispatchCard.vue'
import { useTranslate } from '@/support/i18n'
import type { Notify } from '@/support/page'

// The host services a module page cannot reach on its own arrive as props
// (see support/page.ts); the translator comes off the host's globalProperties.
const props = defineProps<{
  client: AxiosInstance
  notify: Notify
  router: Router
}>()

const t = useTranslate()

const columns = ref<LrDispatchColumn[]>([])
const search = ref<string>('')
const attentionOnly = ref<boolean>(false)
const loading = ref<boolean>(false)
const lastLoadedAt = ref<Date | null>(null)
let pollTimer: ReturnType<typeof setInterval> | undefined

/** Whether a card matches the search: LR number, consignor, consignee, lorry number or invoice receipt number. */
function matchesSearch(card: LrDispatchColumn['cards'][number], term: string): boolean {
  if (term === '') {
    return true
  }

  return [card.number, card.consignor, card.consignee, card.billed_on, ...card.lorry_numbers]
    .filter(Boolean)
    .some((value) => String(value).toLowerCase().includes(term))
}

const term = computed<string>(() => search.value.trim().toLowerCase())

const shownColumns = computed<LrDispatchColumn[]>(() =>
  columns.value.map((column) => ({
    status: column.status,
    cards: column.cards.filter(
      (card) => matchesSearch(card, term.value) && (!attentionOnly.value || card.needs_attention),
    ),
  })),
)

const allTotal = computed<number>(() => columns.value.reduce((sum, column) => sum + column.cards.length, 0))
const shownTotal = computed<number>(() => shownColumns.value.reduce((sum, column) => sum + column.cards.length, 0))
const attentionTotal = computed<number>(() =>
  shownColumns.value.reduce((sum, column) => sum + column.cards.filter((card) => card.needs_attention).length, 0),
)

function clearFilters(): void {
  search.value = ''
  attentionOnly.value = false
}

async function load(notifyOnError = false): Promise<void> {
  if (loading.value) {
    return
  }

  loading.value = true

  try {
    columns.value = await board(props.client)
    lastLoadedAt.value = new Date()
  } catch (error) {
    if (notifyOnError) {
      props.notify('error', t('lr_dispatch.load_failed'))
    }
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  void load(true)
  pollTimer = setInterval(() => {
    if (!document.hidden) {
      void load()
    }
  }, 60_000)
})

onBeforeUnmount(() => {
  if (pollTimer !== undefined) {
    clearInterval(pollTimer)
  }
})
</script>
