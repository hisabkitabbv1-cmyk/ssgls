<template>
  <!-- Hisabkitabb feature v1 changes — the five facts an LR receipt is judged
       by, at the top of its page: who is billed, the invoice and what is due,
       the lorry, what the owner is owed, and the proof of delivery. Each card
       links to its document, carrying the LR so the document can return here. -->
  <LrPodCard
    v-if="data && podOnly"
    :invoice-id="invoiceId"
    :files="data.pod.files"
    :required="data.pod.required"
    :can-edit="canEdit"
    :can-review="canReview"
    @changed="load"
    @error="showError"
  />
  <div v-else-if="data" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
    <!-- Billed to -->
    <BaseCard container-class="p-4">
      <p class="text-xs font-medium uppercase tracking-wide text-subtle">
        {{ $t('lr_receipts.summary_billed_to') }}
      </p>
      <template v-if="firstReceipt">
        <p class="mt-1 truncate font-semibold text-heading">
          {{ firstReceipt.customer || '-' }}
        </p>
        <p class="mt-1 text-sm text-muted">
          <BaseFormatMoney :amount="firstReceipt.total" :currency="currency" />
          {{ $t('lr_receipts.summary_billed') }}
        </p>
      </template>
      <p v-else class="mt-1 font-semibold text-muted">
        {{ $t('lr_receipts.not_billed_yet') }}
      </p>
    </BaseCard>

    <!-- Invoice receipt and what is due -->
    <BaseCard container-class="p-4">
      <p class="text-xs font-medium uppercase tracking-wide text-subtle">
        {{ $t('lr_receipts.summary_invoice') }}
      </p>
      <template v-if="firstReceipt">
        <div class="mt-1">
          <LrChainLink
            :path="`/admin/invoice-receipts/${firstReceipt.id}/view`"
            :label="firstReceipt.number"
            :query="returnQuery"
          />
        </div>
        <p class="mt-1 text-sm">
          <span v-if="(firstReceipt.due_amount ?? 0) > 0" class="font-medium text-danger">
            {{ $t('lr_receipts.due') }}
            <BaseFormatMoney :amount="firstReceipt.due_amount" :currency="currency" />
          </span>
          <span v-else class="font-medium text-alert-success-text">
            {{ $t('lr_receipts.summary_paid_in_full') }}
          </span>
        </p>
      </template>
      <p v-else class="mt-1 text-sm text-muted">-</p>
    </BaseCard>

    <!-- Lorry -->
    <BaseCard container-class="p-4">
      <p class="text-xs font-medium uppercase tracking-wide text-subtle">
        {{ $t('lr_receipts.summary_lorry') }}
      </p>
      <template v-if="firstLorry">
        <div class="mt-1">
          <LrChainLink
            :path="`/admin/lorry-receipts/${firstLorry.id}/view`"
            :label="firstLorry.lorry_no || firstLorry.number"
            :query="returnQuery"
          />
        </div>
        <p class="mt-1 text-sm text-muted">
          {{ firstLorry.number }}
          <span v-if="data.lorry_receipts.length > 1">
            · {{ $t('lr_receipts.summary_more', { count: data.lorry_receipts.length - 1 }) }}
          </span>
        </p>
      </template>
      <p v-else class="mt-1 font-semibold text-muted">
        {{ $t('lr_receipts.not_on_lorry_yet') }}
      </p>
    </BaseCard>

    <!-- Owner bill -->
    <BaseCard container-class="p-4">
      <p class="text-xs font-medium uppercase tracking-wide text-subtle">
        {{ $t('lr_receipts.summary_owner_bill') }}
      </p>
      <template v-if="firstBill">
        <div class="mt-1">
          <LrChainLink
            :path="`/admin/bills/${firstBill.id}/view`"
            :label="firstBill.number"
            :query="returnQuery"
          />
        </div>
        <p class="mt-1 text-sm">
          <span v-if="firstBill.due > 0" class="font-medium text-danger">
            {{ $t('lr_receipts.due') }}
            <BaseFormatMoney :amount="firstBill.due" :currency="currency" />
          </span>
          <span v-else class="font-medium text-alert-success-text">
            {{ $t('lr_receipts.summary_settled') }}
          </span>
        </p>
      </template>
      <p v-else class="mt-1 text-sm text-muted">{{ $t('lr_receipts.no_owner_bill') }}</p>
    </BaseCard>

    <!-- Proof of delivery -->
    <BaseCard container-class="p-4">
      <p class="text-xs font-medium uppercase tracking-wide text-subtle">
        {{ $t('lr_receipts.pod') }}
      </p>
      <template v-if="data.pod.files.length">
        <p class="mt-1 font-semibold" :class="data.pod.has_approved ? 'text-alert-success-text' : 'text-alert-warning-text'">
          {{ data.pod.has_approved ? $t('lr_receipts.pod_approved') : $t('lr_receipts.pod_pending_review') }}
        </p>
        <p class="mt-1 text-sm text-muted">
          {{ $t('lr_receipts.summary_pod_files', { count: data.pod.files.length }) }}
        </p>
      </template>
      <template v-else>
        <p
          class="mt-1 font-semibold"
          :class="data.pod.required ? 'text-danger' : 'text-muted'"
        >
          {{ data.pod.required ? $t('lr_receipts.pod_missing') : $t('lr_receipts.summary_pod_not_required') }}
        </p>
      </template>
    </BaseCard>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { invoiceService } from '@/scripts/api/services/invoice.service'
import { lrReturnQuery } from '@/scripts/utils/lr-return'
import type { Currency } from '@/scripts/types/domain/currency'
import type { LrRelatedDocuments } from '@/scripts/types/domain/lr-documents'
import LrChainLink from './LrChainLink.vue'
import LrPodCard from './LrPodCard.vue'
import { useNotificationStore } from '@/scripts/stores/notification.store'
import { handleApiError } from '@/scripts/utils/error-handling'

const props = withDefaults(defineProps<{
  invoiceId: number
  currency?: Currency
  podOnly?: boolean
  canEdit?: boolean
  canReview?: boolean
}>(), { currency: undefined, podOnly: false, canEdit: false, canReview: false })

const notificationStore = useNotificationStore()

const data = ref<LrRelatedDocuments | null>(null)

const firstReceipt = computed(() => data.value?.invoice_receipts[0] ?? null)
const firstLorry = computed(() => data.value?.lorry_receipts[0] ?? null)
const firstBill = computed(() => firstLorry.value?.bill ?? null)

const returnQuery = computed(() =>
  data.value ? lrReturnQuery({ id: props.invoiceId, number: data.value.lr.number }) : {},
)

async function load(): Promise<void> {
  try {
    data.value = (await invoiceService.relatedDocuments(props.invoiceId)).data
  } catch {
    // The summary is an aid; the page works without it.
    data.value = null
  }
}

function showError(err: unknown): void {
  notificationStore.showNotification({ type: 'error', message: handleApiError(err).message })
}

onMounted(load)
watch(() => props.invoiceId, load)
</script>
