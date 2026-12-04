<template>
  <!-- Hisabkitabb v1 — the LR dispatch board. Each LR sits in the stage its
       records give it: booked, in transit, delivered or settled. Nothing is
       moved by hand; a card opens its LR. One search box and one switch narrow
       the cards shown. -->
  <BasePage>
    <BasePageHeader :title="$t('lr_dispatch.title')" :subtitle="$t('lr_dispatch.subtitle')">
      <BaseBreadcrumb>
        <BaseBreadcrumbItem :title="$t('lr_receipts.title')" to="/admin/lr-receipts" />
        <BaseBreadcrumbItem :title="$t('lr_dispatch.title')" />
      </BaseBreadcrumb>

      <template #actions>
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

    <p class="mb-4 text-sm text-muted">
      {{ $t('lr_dispatch.attention_count', { count: attentionTotal }) }}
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
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import { lrDispatchService } from '@/scripts/api/services/lr-dispatch.service'
import { useNotificationStore } from '@/scripts/stores/notification.store'
import { handleApiError, getErrorTranslationKey } from '@/scripts/utils/error-handling'
import type { LrDispatchCard as Card, LrDispatchColumn } from '@/scripts/types/domain/lr-dispatch'
import LrDispatchCard from '../components/LrDispatchCard.vue'

const router = useRouter()
const { t } = useI18n()
const notificationStore = useNotificationStore()

const columns = ref<LrDispatchColumn[]>([])
const search = ref<string>('')
const attentionOnly = ref<boolean>(false)

/** Whether a card matches the search: LR number, consignor, consignee, lorry number or invoice receipt number. */
function matchesSearch(card: Card, term: string): boolean {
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

async function load(): Promise<void> {
  try {
    columns.value = await lrDispatchService.board()
  } catch (err) {
    const normalized = handleApiError(err)
    const translationKey = getErrorTranslationKey(normalized.message)

    notificationStore.showNotification({
      type: 'error',
      message: translationKey ? t(translationKey) : normalized.message,
    })
  }
}

onMounted(load)
</script>
