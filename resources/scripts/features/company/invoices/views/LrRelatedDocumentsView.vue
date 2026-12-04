<template>
  <!-- Hisabkitabb feature v1 changes — the Related Documents page of one LR
       receipt: the invoice receipts that bill it, the lorry receipts that carry
       it with their bills and payments, and the proof of delivery. Read-only
       except the proof of delivery. -->
  <BasePage>
    <BasePageHeader
      :title="$t('lr_receipts.related_documents')"
      :subtitle="data?.lr.number ?? ''"
      :help="$t('lr_receipts.related_documents_help')"
    >
      <BaseBreadcrumb>
        <BaseBreadcrumbItem :title="$t('lr_receipts.title')" to="/admin/lr-receipts" />
        <BaseBreadcrumbItem :title="data?.lr.number ?? ''" :to="lrViewPath" />
        <BaseBreadcrumbItem :title="$t('lr_receipts.related_documents')" />
      </BaseBreadcrumb>

      <template #actions>
        <BaseButton variant="white" @click="router.push(lrViewPath)">
          <template #left="slotProps">
            <BaseIcon name="ArrowLeftIcon" :class="slotProps.class" />
          </template>
          {{ $t('lr_receipts.back_to_lr') }}
        </BaseButton>
      </template>
    </BasePageHeader>

    <BaseContentPlaceholders v-if="loading && !data">
      <BaseContentPlaceholdersBox class="h-32 w-full" />
    </BaseContentPlaceholders>

    <template v-if="data">
      <BaseStatStrip :columns="4">
        <BaseStat :label="$t('lr_receipts.route')">
          {{ data.lr.from || '-' }} → {{ data.lr.to || '-' }}
        </BaseStat>
        <BaseStat :label="$t('lr_receipts.consignor')">{{ data.lr.consignor || '-' }}</BaseStat>
        <BaseStat :label="$t('lr_receipts.consignee')">{{ data.lr.consignee || '-' }}</BaseStat>
        <BaseStat :label="$t('lr_receipts.freight')" emphasis>
          <BaseFormatMoney :amount="data.lr.total" :currency="lrCurrency" />
        </BaseStat>
      </BaseStatStrip>

      <div class="grid items-start gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
          <!-- Invoice receipts: who is billed for this LR -->
          <BaseCard container-class="p-4 md:p-5">
            <h2 class="mb-3 font-semibold text-section text-heading">
              {{ $t('lr_receipts.billed_to_customer') }}
            </h2>

            <p v-if="!data.invoice_receipts.length" class="text-sm text-muted">
              {{ $t('lr_receipts.not_billed_yet') }}
            </p>

            <div
              v-for="receipt in data.invoice_receipts"
              :key="receipt.id"
              class="border-t border-line-default py-3 first:border-t-0"
            >
              <div class="flex flex-wrap items-center justify-between gap-2">
                <LrChainLink
                  :path="`/admin/invoice-receipts/${receipt.id}/view`"
                  :label="receipt.number"
                  :query="returnQuery"
                />
                <BaseInvoiceStatusBadge :status="receipt.status">
                  <BaseInvoiceStatusLabel :status="receipt.status" />
                </BaseInvoiceStatusBadge>
              </div>
              <p class="mt-1 text-sm text-muted">
                {{ receipt.customer || '-' }} · {{ receipt.date }}
                · {{ $t('lr_receipts.due') }}
                <BaseFormatMoney :amount="receipt.due_amount" :currency="lrCurrency" />
              </p>
              <ul v-if="receipt.payments.length" class="mt-2 space-y-1 text-sm">
                <li
                  v-for="(payment, index) in receipt.payments"
                  :key="`${receipt.id}-${index}`"
                  class="flex justify-between gap-3"
                >
                  <LrChainLink
                    v-if="payment.id"
                    :path="`/admin/payments/${payment.id}/view`"
                    :label="payment.number ?? '-'"
                    :query="returnQuery"
                  />
                  <span v-else>-</span>
                  <span class="text-muted">
                    {{ payment.date }}
                    <BaseFormatMoney :amount="payment.amount" :currency="lrCurrency" />
                  </span>
                </li>
              </ul>
            </div>
          </BaseCard>

          <!-- Lorry receipts: who carries it, what is owed to the owner -->
          <BaseCard container-class="p-4 md:p-5">
            <h2 class="mb-3 font-semibold text-section text-heading">
              {{ $t('lr_receipts.carried_by_lorry') }}
            </h2>

            <p v-if="!data.lorry_receipts.length" class="text-sm text-muted">
              {{ $t('lr_receipts.not_on_lorry_yet') }}
            </p>

            <div
              v-for="lorry in data.lorry_receipts"
              :key="lorry.id"
              class="border-t border-line-default py-3 first:border-t-0"
            >
              <div class="flex flex-wrap items-center justify-between gap-2">
                <LrChainLink
                  :path="`/admin/lorry-receipts/${lorry.id}/view`"
                  :label="lorry.number"
                  :query="returnQuery"
                />
                <span class="text-sm text-muted">{{ lorry.lorry_no || '-' }} · {{ lorry.date }}</span>
              </div>

              <div v-if="lorry.bill" class="mt-2 text-sm">
                <LrChainLink
                  :path="`/admin/bills/${lorry.bill.id}/view`"
                  :label="lorry.bill.number"
                  :query="returnQuery"
                />
                <span class="text-muted">
                  · {{ $t('lr_receipts.owner_bill') }}
                  <BaseFormatMoney :amount="lorry.bill.total" :currency="lrCurrency" />
                  · {{ $t('lr_receipts.paid') }}
                  <BaseFormatMoney :amount="lorry.bill.paid" :currency="lrCurrency" />
                  · {{ $t('lr_receipts.due') }}
                  <BaseFormatMoney :amount="lorry.bill.due" :currency="lrCurrency" />
                </span>
              </div>
              <p v-else class="mt-2 text-sm text-muted">{{ $t('lr_receipts.no_owner_bill') }}</p>

              <ul v-if="lorry.supplier_payments.length" class="mt-2 space-y-1 text-sm">
                <li
                  v-for="(payment, index) in lorry.supplier_payments"
                  :key="`${lorry.id}-${index}`"
                  class="flex justify-between gap-3"
                >
                  <LrChainLink
                    v-if="payment.id"
                    :path="`/admin/supplier-payments/${payment.id}/view`"
                    :label="payment.number ?? '-'"
                    :query="returnQuery"
                  />
                  <span v-else>-</span>
                  <span class="text-muted">
                    {{ payment.date }}
                    <BaseFormatMoney :amount="payment.amount" :currency="lrCurrency" />
                  </span>
                </li>
              </ul>
            </div>
          </BaseCard>
        </div>

        <div class="space-y-5">
          <LrPodCard
            :invoice-id="data.lr.id"
            :files="data.pod.files"
            :required="data.pod.required"
            :can-edit="canEdit"
            @changed="load"
            @error="showError"
          />
        </div>
      </div>
    </template>
  </BasePage>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute, useRouter } from 'vue-router'
import { invoiceService } from '@/scripts/api/services/invoice.service'
import { useUserStore } from '@/scripts/stores/user.store'
import { useNotificationStore } from '@/scripts/stores/notification.store'
import {
  handleApiError,
  getErrorTranslationKey,
} from '@/scripts/utils/error-handling'
import type { Currency } from '@/scripts/types/domain/currency'
import type { LrRelatedDocuments } from '@/scripts/types/domain/lr-documents'
import LrPodCard from '../components/LrPodCard.vue'
import LrChainLink from '../components/LrChainLink.vue'
import { lrReturnQuery } from '@/scripts/utils/lr-return'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const user = useUserStore()
const notificationStore = useNotificationStore()

const id = Number(route.params.id)
const data = ref<LrRelatedDocuments | null>(null)
const lrCurrency = ref<Currency | undefined>(undefined)
const loading = ref<boolean>(false)

const lrViewPath = computed<string>(() => `/admin/lr-receipts/${id}/view`)

// The context every chain link carries, so each document can return here.
const returnQuery = computed(() =>
  data.value ? lrReturnQuery({ id: data.value.lr.id, number: data.value.lr.number }) : {},
)
const canEdit = computed<boolean>(() => user.hasAbilities('edit-invoice'))

async function load(): Promise<void> {
  loading.value = true

  try {
    const [documents, lr] = await Promise.all([
      invoiceService.relatedDocuments(id),
      invoiceService.get(id),
    ])

    data.value = documents.data
    lrCurrency.value = lr.data.currency
  } catch (err) {
    showError(err)
  } finally {
    loading.value = false
  }
}

function showError(err: unknown): void {
  const normalized = handleApiError(err)
  const translationKey = getErrorTranslationKey(normalized.message)

  notificationStore.showNotification({
    type: 'error',
    message: translationKey ? t(translationKey) : normalized.message,
  })
}

onMounted(load)
</script>
