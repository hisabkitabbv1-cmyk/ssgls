<template>
  <div class="space-y-5">
    <nav class="flex gap-1 overflow-x-auto border-b border-line-default" aria-label="POD queues">
      <button
        v-for="item in queues"
        :key="item.id"
        type="button"
        class="border-b-2 px-4 py-2 text-sm font-medium whitespace-nowrap"
        :class="queue === item.id ? 'border-primary-500 text-primary-600' : 'border-transparent text-muted'"
        :aria-current="queue === item.id ? 'page' : undefined"
        @click="selectQueue(item.id)"
      >{{ item.label }}</button>
    </nav>
    <p v-if="error" class="rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>
    <BaseTable
      ref="tableRef"
      :data="fetchCards"
      :columns="cardColumns"
      :placeholder-count="8"
      no-results-message="No records in this queue."
      caption="POD Center records"
    >
      <template #cell-invoice_number="{ row }">
        <span class="font-medium text-heading">{{ row.data.number }}</span>
      </template>
      <template #cell-parties="{ row }">
        <span class="text-body">{{ row.data.consignor || '—' }} / {{ row.data.consignee || '—' }}</span>
      </template>
      <template #cell-current_trip="{ row }">
        <button
          v-if="row.data.current_trip"
          type="button"
          class="font-medium text-primary-600 hover:text-primary-700"
          :aria-label="`Open Trip ${row.data.current_trip.number}`"
          @click="openTrip(row.data)"
        >{{ row.data.current_trip.number }}</button>
        <span v-else>No current Trip</span>
        <span class="mt-0.5 block text-xs text-muted">{{ row.data.status.replaceAll('_', ' ') }}</span>
      </template>
      <template #cell-pod_status="{ row }">
        <TransportStatusBadge v-if="row.data.pod_status" kind="pod" :status="row.data.pod_status" />
        <span v-else>—</span>
      </template>
      <template #cell-actions="{ row }">
        <PodCenterActions :card="row.data" @upload="openPod" @download="downloadLr" @view-trip="openTrip" />
      </template>
    </BaseTable>

    <BaseModal :show="!!podCard" closable size="sm" @close="closePod">
      <template #header>Proof of Delivery · {{ podCard?.number }}</template>
      <div class="p-5">
        <div v-if="podLoading" class="flex justify-center py-10" role="status">
          <BaseSpinner class="size-7 text-subtle" />
          <span class="sr-only">Loading proof of delivery</span>
        </div>
        <template v-else-if="podCard">
          <p v-if="podError" class="mb-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ podError }}</p>
          <BaseButton v-if="!podLoaded" variant="white" size="sm" @click="loadPod(true)">Retry</BaseButton>
          <LrPodPanel
            v-else
            :key="podCard.id"
            :files="podFiles"
            :required="podRequired"
            :can-edit="podCapabilities.edit"
            :can-review="podCapabilities.review"
            :upload-file="uploadPodFile"
            :review-file="reviewPodFile"
            :download-file="downloadPodFile"
            :remove-file="removePodFile"
            @changed="podChanged"
            @error="showPodError"
          />
        </template>
      </div>
    </BaseModal>
  </div>
</template>

<script setup lang="ts">
import { reactive, ref, watch } from 'vue'
import type { AxiosInstance } from 'axios'
import type { Router } from 'vue-router'
import { transportApi } from '../api/transport'
import TransportStatusBadge from '../components/TransportStatusBadge.vue'
import PodCenterActions from '../components/PodCenterActions.vue'
import type { DispatchCard } from '../types/transport'
import { orderParams, tablePagination } from '../support/table'
import type { ServerTable, TableColumn, TableFetchParams } from '../support/table'
import { downloadFile } from '../support/download'
import LrPodPanel from '../../../../../resources/scripts/features/company/invoices/components/LrPodPanel.vue'
import type { LrRelatedPodFile } from '../../../../../resources/scripts/types/domain/lr-documents'
import { periodParams } from '../support/period'
import type { PeriodValue, ResolvedPeriod } from '../support/period'

const PAGE_SIZE = 8
const props = defineProps<{ client: AxiosInstance, router: Router, period: PeriodValue }>()
const emit = defineEmits<{ 'period-resolved': [period: ResolvedPeriod | null] }>()
const router = props.router
const tableRef = ref<ServerTable | null>(null)
const queue = ref('MISSING')
const cards = ref<DispatchCard[]>([])
const meta = reactive({ current_page: 1, last_page: 1, total: 0 })
const error = ref(''), downloadingLrId = ref<number | null>(null)
const podCard = ref<DispatchCard | null>(null), podFiles = ref<LrRelatedPodFile[]>([])
const podLoading = ref(false), podLoaded = ref(false), podError = ref(''), podRequired = ref(false)
const podCapabilities = reactive({ edit: false, review: false })
let latestRequest = 0, podRequest = 0

const queues = [
  { id: 'ALL', label: 'All' },
  { id: 'MISSING', label: 'Missing' },
  { id: 'PENDING', label: 'Pending Approval' },
  { id: 'REJECTED', label: 'Rejected' },
]
const cardColumns: TableColumn[] = [
  { key: 'invoice_number', label: 'LR Number', sortable: true, mobile: 'title' },
  { key: 'parties', label: 'Consignor / Consignee', sortable: false, mobile: 'subtitle' },
  { key: 'current_trip', label: 'Trip / Delivery', sortable: false, mobile: 'trailing-sub' },
  { key: 'pod_status', label: 'POD', sortable: false, mobile: 'badge' },
  { key: 'actions', label: 'Actions', tdClass: 'text-end text-sm font-medium', thClass: 'text-end', sortable: false, mobile: 'actions' },
]

async function fetchCards({ page, sort }: TableFetchParams) {
  const request = ++latestRequest
  error.value = ''
  const params: Record<string, unknown> = {
    ...orderParams(sort), ...periodParams(props.period), page, per_page: PAGE_SIZE, include_closed: 1,
  }
  if (['MISSING', 'PENDING', 'REJECTED'].includes(queue.value)) params.pod_status = queue.value

  try {
    const response = await transportApi.board(props.client, params)
    if (request !== latestRequest) {
      return { data: cards.value, pagination: tablePagination(meta, cards.value.length, PAGE_SIZE) }
    }
    cards.value = response.data
    emit('period-resolved', response.meta.period)
    Object.assign(meta, response.meta)
    return { data: response.data, pagination: tablePagination(response.meta, response.data.length, PAGE_SIZE) }
  } catch (cause: any) {
    error.value = cause?.response?.data?.message || 'Could not load POD records.'
    throw cause
  }
}

function refresh(): void {
  void tableRef.value?.refresh()
}

watch(() => props.period, refresh, { deep: true })

function selectQueue(value: string): void {
  if (queue.value === value) return
  queue.value = value
  refresh()
}

function openTrip(card: DispatchCard): void {
  if (card.current_trip) router.push(`/admin/modules/lr-receipts/trips/${card.current_trip.id}`)
}

async function downloadLr(card: DispatchCard): Promise<void> {
  if (!card.pdf_url || downloadingLrId.value !== null) return
  downloadingLrId.value = card.id
  error.value = ''
  try {
    await downloadFile(props.client, card.pdf_url, `${card.number}.pdf`)
  } catch (cause: any) {
    error.value = cause?.response?.data?.message || 'The LR Receipt could not be downloaded.'
  } finally {
    downloadingLrId.value = null
  }
}
async function openPod(card: DispatchCard): Promise<void> {
  podCard.value = card
  podFiles.value = []
  podLoaded.value = false
  podRequired.value = false
  podCapabilities.edit = false
  podCapabilities.review = false
  await loadPod(true)
}

function closePod(): void {
  podRequest++
  podCard.value = null
  podFiles.value = []
  podLoading.value = false
  podLoaded.value = false
  podError.value = ''
}

async function loadPod(showLoader = false): Promise<void> {
  if (!podCard.value) return
  const request = ++podRequest
  if (showLoader) podLoading.value = true
  podError.value = ''

  try {
    const response = await props.client.get(`/api/v1/invoices/${podCard.value.id}/related-documents`)
    if (request !== podRequest || !podCard.value) return
    const documents = response.data.data
    podFiles.value = documents?.pod?.files || []
    podRequired.value = !!documents?.pod?.required
    podCapabilities.edit = !!documents?.capabilities?.manage_pod
    podCapabilities.review = !!documents?.capabilities?.review_pod
    podLoaded.value = true
  } catch (cause: any) {
    if (request === podRequest) {
      podError.value = cause?.response?.data?.message || 'Could not load proof of delivery.'
      if (showLoader) podLoaded.value = false
    }
  } finally {
    if (request === podRequest) podLoading.value = false
  }
}

async function podChanged(): Promise<void> {
  await loadPod()
  refresh()
}

function showPodError(cause: any): void {
  podError.value = cause?.response?.data?.message || 'The POD action could not be completed.'
}

async function uploadPodFile(file: File): Promise<void> {
  if (!podCard.value) return
  podError.value = ''
  await transportApi.uploadPod(props.client, podCard.value.id, file)
}

async function reviewPodFile(file: LrRelatedPodFile, status: 'APPROVED' | 'REJECTED', reason: string | null): Promise<void> {
  if (!podCard.value) return
  podError.value = ''
  await props.client.post(`/api/v1/invoices/${podCard.value.id}/pod/${file.id}/review`, {
    status, rejection_reason: reason,
  })
}

async function downloadPodFile(file: LrRelatedPodFile): Promise<void> {
  podError.value = ''
  await downloadFile(props.client, file.url, file.name)
}

async function removePodFile(file: LrRelatedPodFile): Promise<void> {
  if (!podCard.value) return
  podError.value = ''
  await props.client.delete(`/api/v1/invoices/${podCard.value.id}/pod/${file.id}`)
}
</script>
