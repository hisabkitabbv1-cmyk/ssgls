<template>
  <!-- Hisabkitabb feature v1 changes — the proof of delivery filed against one
       LR receipt. Mirrors the purchase documents card: list, download,
       upload; removal asks first. -->
  <BaseCard container-class="p-4 md:p-5">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-semibold text-section text-heading">
        {{ $t('lr_receipts.pod') }}
      </h2>
      <span
        v-if="required && !files.length"
        class="text-xs font-medium text-danger"
      >
        {{ $t('lr_receipts.pod_missing') }}
      </span>
    </div>

    <p v-if="!files.length" class="text-sm text-muted">
      {{ $t('lr_receipts.no_pod') }}
    </p>

    <div
      v-for="file in files"
      :key="file.id"
      class="border-b border-line-light py-3 last:border-b-0"
    >
      <div class="flex flex-wrap items-center gap-2">
        <button
          type="button"
          class="min-w-0 flex-1 truncate text-start text-sm text-primary-600"
          @click="download(file)"
        >
          {{ file.name }}
        </button>
        <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="statusClass(file.status)">
          {{ statusLabel(file.status) }}
        </span>
        <button
          v-if="canEdit"
          type="button"
          class="shrink-0 text-sm text-subtle hover:text-heading"
          @click="remove(file)"
        >
          {{ $t('lr_receipts.remove_pod') }}
        </button>
      </div>
      <p v-if="file.status === 'REJECTED' && file.rejection_reason" class="mt-2 text-sm text-status-red">
        {{ file.rejection_reason }}
      </p>
      <div v-if="canReview && file.status !== 'REJECTED'" class="mt-2 flex flex-wrap gap-2">
        <BaseButton v-if="file.status !== 'APPROVED'" size="sm" :loading="reviewingId === file.id" @click="review(file, 'APPROVED')">
          {{ $t('lr_receipts.approve_pod') }}
        </BaseButton>
        <BaseButton size="sm" variant="white" :disabled="reviewingId !== null" @click="startRejection(file.id)">
          {{ $t('lr_receipts.reject_pod') }}
        </BaseButton>
      </div>
      <div v-if="file.status === 'REJECTED' && canReview" class="mt-2">
        <BaseButton size="sm" :loading="reviewingId === file.id" @click="review(file, 'APPROVED')">
          {{ $t('lr_receipts.approve_pod') }}
        </BaseButton>
      </div>
      <div v-if="rejectingId === file.id" class="mt-3 rounded-md bg-surface-secondary p-3">
        <label class="block text-xs font-medium text-body">
          {{ $t('lr_receipts.pod_rejection_reason') }}
          <textarea v-model="rejectionReason" rows="2" class="mt-1 w-full" :placeholder="$t('lr_receipts.pod_rejection_placeholder')" />
        </label>
        <div class="mt-2 flex gap-2">
          <BaseButton size="sm" variant="danger" :loading="reviewingId === file.id" :disabled="!rejectionReason.trim() || reviewingId !== null" @click="review(file, 'REJECTED')">
            {{ $t('lr_receipts.confirm_reject_pod') }}
          </BaseButton>
          <BaseButton size="sm" variant="white" @click="rejectingId = null">
            {{ $t('general.cancel') }}
          </BaseButton>
        </div>
      </div>
    </div>

    <BaseInputGroup
      v-if="canEdit"
      :label="$t(files.length ? 'lr_receipts.replace_pod' : 'lr_receipts.upload_pod')"
      class="mt-3"
    >
      <BaseFileUploader
        :key="uploadKey"
        accept=".pdf,.jpg,.jpeg,.png,.webp"
        @change="upload"
      />
    </BaseInputGroup>

    <p v-if="busy" role="status" class="mt-2 text-sm text-muted">
      {{ $t('lr_receipts.loading') }}
    </p>
  </BaseCard>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { invoiceService } from '@/scripts/api/services/invoice.service'
import { useDialogStore } from '@/scripts/stores/dialog.store'
import type { LrRelatedPodFile } from '@/scripts/types/domain/lr-documents'

const props = withDefaults(defineProps<{
  invoiceId: number
  files: LrRelatedPodFile[]
  required: boolean
  canEdit: boolean
  canReview?: boolean
}>(), { canReview: false })

const emit = defineEmits<{
  changed: []
  error: [err: unknown]
}>()

const { t } = useI18n()
const dialogStore = useDialogStore()
const busy = ref<boolean>(false)
const uploadKey = ref<number>(0)
const reviewingId = ref<number | null>(null)
const rejectingId = ref<number | null>(null)
const rejectionReason = ref<string>('')

function statusLabel(status: LrRelatedPodFile['status']): string {
  return t(status === 'APPROVED' ? 'lr_receipts.pod_approved' : status === 'REJECTED' ? 'lr_receipts.pod_rejected' : 'lr_receipts.pod_pending_review')
}

function statusClass(status: LrRelatedPodFile['status']): string {
  if (status === 'APPROVED') return 'bg-alert-success-bg text-alert-success-text'
  if (status === 'REJECTED') return 'bg-alert-error-bg text-alert-error-text'
  return 'bg-alert-warning-bg text-alert-warning-text'
}

function startRejection(mediaId: number): void {
  rejectingId.value = mediaId
  rejectionReason.value = ''
}

async function review(file: LrRelatedPodFile, status: 'APPROVED' | 'REJECTED'): Promise<void> {
  if (reviewingId.value !== null) return
  const reason = rejectionReason.value.trim()
  if (status === 'REJECTED' && !reason) return

  reviewingId.value = file.id
  try {
    await invoiceService.reviewPod(props.invoiceId, file.id, status, status === 'REJECTED' ? reason : null)
    rejectingId.value = null
    rejectionReason.value = ''
    emit('changed')
  } catch (err) {
    emit('error', err)
  } finally {
    reviewingId.value = null
  }
}

async function upload(_field: string, file: FileList | File | string): Promise<void> {
  if (!(file instanceof File) || busy.value) {
    return
  }

  busy.value = true

  try {
    await invoiceService.uploadPod(props.invoiceId, file)
    emit('changed')
  } catch (err) {
    emit('error', err)
  } finally {
    busy.value = false
    uploadKey.value++
  }
}

async function download(file: LrRelatedPodFile): Promise<void> {
  try {
    await invoiceService.downloadPod(file.url, file.name)
  } catch (err) {
    emit('error', err)
  }
}

function remove(file: LrRelatedPodFile): void {
  dialogStore
    .openDialog({
      title: t('general.are_you_sure'),
      message: t('lr_receipts.confirm_remove_pod'),
      yesLabel: t('general.ok'),
      noLabel: t('general.cancel'),
      variant: 'danger',
      hideNoButton: false,
      size: 'lg',
    })
    .then(async (confirmed: boolean) => {
      if (!confirmed) {
        return
      }

      try {
        await invoiceService.deletePod(props.invoiceId, file.id)
        emit('changed')
      } catch (err) {
        emit('error', err)
      }
    })
}
</script>
