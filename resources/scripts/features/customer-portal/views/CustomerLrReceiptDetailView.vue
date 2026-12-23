<template>
  <BasePage>
    <BasePageHeader :title="receipt?.invoice_number || $t('lr_receipts.receipt', 1)">
      <BaseBreadcrumb>
        <BaseBreadcrumbItem :title="$t('lr_receipts.receipt', 2)" :to="`/${store.companySlug}/customer/lr-receipts`" />
      </BaseBreadcrumb>
      <div v-if="receipt" class="flex flex-wrap items-center gap-1.5 mt-2">
        <BaseInvoiceStatusBadge :status="receipt.status">
          <BaseInvoiceStatusLabel :status="receipt.status" />
        </BaseInvoiceStatusBadge>
      </div>
      <template #actions>
        <BaseButton v-if="receipt?.unique_hash" variant="white" tag="a" :href="`/invoices/pdf/${receipt.unique_hash}`" download>
          {{ $t('lr_receipts.download_receipt') }}
        </BaseButton>
      </template>
    </BasePageHeader>

    <BaseStatStrip v-if="receipt" :columns="4">
      <BaseStat :label="$t('lr_receipts.lr_date')">{{ receipt.formatted_invoice_date }}</BaseStat>
      <BaseStat :label="$t('lr_receipts.truck_no')">{{ receipt.tr_truck_no || '-' }}</BaseStat>
      <BaseStat :label="$t('lr_receipts.delivery_at')">{{ receipt.tr_delivery_at || '-' }}</BaseStat>
      <BaseStat :label="$t('lr_receipts.eway_bill_no')">{{ receipt.tr_eway_bill_no || '-' }}</BaseStat>
    </BaseStatStrip>

    <div v-if="receipt" class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
      <div class="p-6 bg-surface border border-line-default rounded-lg">
        <h3 class="text-sm font-medium text-muted mb-2">{{ $t('lr_receipts.consignor') }}</h3>
        <p class="whitespace-pre-line text-heading">{{ receipt.tr_consignor || '-' }}</p>
      </div>
      <div class="p-6 bg-surface border border-line-default rounded-lg">
        <h3 class="text-sm font-medium text-muted mb-2">{{ $t('lr_receipts.consignee') }}</h3>
        <p class="whitespace-pre-line text-heading">{{ receipt.tr_consignee || '-' }}</p>
      </div>
    </div>

    <div v-if="receipt" id="pod" class="p-6 mb-6 bg-surface border border-line-default rounded-lg scroll-mt-24">
      <div class="flex items-center justify-between gap-3 mb-4">
        <h2 class="text-lg font-semibold text-heading">{{ $t('lr_receipts.pod') }}</h2>
        <span
          class="rounded px-2 py-1 text-xs font-semibold"
          :class="receipt.has_pod ? 'text-alert-success-text bg-alert-success-bg' : 'text-status-red bg-status-red-bg'"
        >
          {{ receipt.has_pod ? $t('general.yes') : $t('general.no') }}
        </span>
      </div>

      <p v-if="!receipt.pod_files?.length" class="text-sm text-muted mb-3">
        {{ $t('lr_receipts.no_pod') }}
      </p>
      <div v-for="file in receipt.pod_files" :key="file.id" class="flex items-center justify-between py-2 border-b border-line-default last:border-0">
        <a :href="file.url" class="truncate text-sm text-primary-600 hover:text-primary-700" download>
          {{ file.name }}
        </a>
      </div>

      <BaseInputGroup :label="$t('lr_receipts.upload_pod')" class="mt-4">
        <BaseFileUploader
          :key="uploadKey"
          accept=".pdf,.jpg,.jpeg,.png,.webp"
          @change="upload"
        />
      </BaseInputGroup>
      <p v-if="busy" role="status" class="mt-2 text-sm text-muted">{{ $t('lr_receipts.loading') }}</p>
      <p v-if="uploadError" role="alert" class="mt-2 text-sm text-status-red">{{ uploadError }}</p>
    </div>

    <BasePdfPreview
      v-if="receipt?.unique_hash"
      :src="`/invoices/pdf/${receipt.unique_hash}`"
      :title="`${receipt.invoice_number}.pdf`"
    />
  </BasePage>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useCustomerPortalStore } from '../store'

const store = useCustomerPortalStore()
const route = useRoute()
const receipt = computed(() => store.selectedViewLrReceipt)
const busy = ref(false)
const uploadKey = ref(0)
const uploadError = ref('')

async function upload(_field: string, file: FileList | File | string): Promise<void> {
  if (!(file instanceof File) || busy.value || !receipt.value) return
  busy.value = true
  uploadError.value = ''
  try {
    await store.uploadLrPod(receipt.value.id, file)
  } catch (err: unknown) {
    uploadError.value = (err as { response?: { data?: { message?: string } } })?.response?.data?.message || 'POD upload failed'
  } finally {
    busy.value = false
    uploadKey.value++
  }
}

async function loadReceipt(): Promise<void> {
  if (route.params.id) await store.fetchViewLrReceipt(route.params.id as string)
}
onMounted(loadReceipt)
watch(() => route.params.id, loadReceipt)
</script>
