<template>
  <BaseCard container-class="p-4 md:p-5">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-semibold text-section text-heading">{{ $t('lr_receipts.pod') }}</h2>
      <span v-if="required && !files.length" class="text-xs font-medium text-danger">{{ $t('lr_receipts.pod_missing') }}</span>
    </div>

    <p v-if="!files.length" class="text-sm text-muted">{{ $t('lr_receipts.no_pod') }}</p>

    <div v-for="file in files" :key="file.id" class="border-b border-line-light py-3 last:border-b-0">
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" class="min-w-0 flex-1 truncate text-start text-sm text-primary-600" @click="download(file)">{{ file.name }}</button>
        <span class="rounded-full px-2 py-0.5 text-xs font-medium" :class="statusClass(file.status)">{{ statusLabel(file.status) }}</span>
        <button v-if="canEdit" type="button" class="shrink-0 text-sm text-subtle hover:text-heading" @click="removingFile = file">{{ $t('lr_receipts.remove_pod') }}</button>
      </div>
      <p v-if="file.status === 'REJECTED' && file.rejection_reason" class="mt-2 text-sm text-status-red">{{ file.rejection_reason }}</p>
      <div v-if="canReview && file.status !== 'REJECTED'" class="mt-2 flex flex-wrap gap-2">
        <BaseButton v-if="file.status !== 'APPROVED'" size="sm" :loading="reviewingId === file.id" @click="review(file, 'APPROVED')">{{ $t('lr_receipts.approve_pod') }}</BaseButton>
        <BaseButton size="sm" variant="white" :disabled="reviewingId !== null" @click="startRejection(file.id)">{{ $t('lr_receipts.reject_pod') }}</BaseButton>
      </div>
      <div v-if="file.status === 'REJECTED' && canReview" class="mt-2">
        <BaseButton size="sm" :loading="reviewingId === file.id" @click="review(file, 'APPROVED')">{{ $t('lr_receipts.approve_pod') }}</BaseButton>
      </div>
      <div v-if="rejectingId === file.id" class="mt-3 rounded-md bg-surface-secondary p-3">
        <label class="block text-xs font-medium text-body">
          {{ $t('lr_receipts.pod_rejection_reason') }}
          <textarea v-model="rejectionReason" rows="2" class="mt-1 w-full" :placeholder="$t('lr_receipts.pod_rejection_placeholder')" />
        </label>
        <div class="mt-2 flex gap-2">
          <BaseButton size="sm" variant="danger" :loading="reviewingId === file.id" :disabled="!rejectionReason.trim() || reviewingId !== null" @click="review(file, 'REJECTED')">{{ $t('lr_receipts.confirm_reject_pod') }}</BaseButton>
          <BaseButton size="sm" variant="white" @click="rejectingId = null">{{ $t('general.cancel') }}</BaseButton>
        </div>
      </div>
    </div>

    <BaseInputGroup v-if="canEdit && !files.length" :label="$t('lr_receipts.upload_pod')" class="mt-3">
      <BaseFileUploader
        :key="uploadKey"
        :avatar="true"
        :show-default-avatar="false"
        accept=".pdf,.jpg,.jpeg,.png,.webp"
        @change="selectFile"
        @remove="selectedFile = null"
      />
    </BaseInputGroup>
    <BaseButton
      v-if="canEdit && !files.length"
      class="mt-5 w-auto self-start"
      :loading="busy"
      :disabled="!selectedFile || busy"
      @click="uploadSelected"
    >
      {{ $t('lr_receipts.upload_pod') }}
    </BaseButton>

    <p v-if="busy" role="status" class="mt-2 text-sm text-muted">{{ $t('lr_receipts.loading') }}</p>
  </BaseCard>

  <BaseModal :show="!!removingFile" closable size="lg" @close="removingFile = null">
    <template #header>{{ $t('general.are_you_sure') }}</template>
    <div class="p-6">
      <p class="text-sm text-muted">{{ $t('lr_receipts.confirm_remove_pod') }}</p>
      <div class="mt-5 flex justify-end gap-2">
        <BaseButton variant="white" :disabled="busy" @click="removingFile = null">{{ $t('general.cancel') }}</BaseButton>
        <BaseButton variant="danger" :loading="busy" @click="remove">{{ $t('general.ok') }}</BaseButton>
      </div>
    </div>
  </BaseModal>
</template>

<script setup lang="ts">
import { getCurrentInstance, ref } from 'vue'
import type { LrRelatedPodFile } from '../../../../types/domain/lr-documents'

const props = withDefaults(defineProps<{
  files: LrRelatedPodFile[]
  required: boolean
  canEdit: boolean
  canReview?: boolean
  uploadFile: (file: File) => Promise<void>
  reviewFile: (file: LrRelatedPodFile, status: 'APPROVED' | 'REJECTED', reason: string | null) => Promise<void>
  downloadFile: (file: LrRelatedPodFile) => Promise<void>
  removeFile: (file: LrRelatedPodFile) => Promise<void>
}>(), { canReview: false })

const emit = defineEmits<{ changed: [], error: [err: unknown] }>()
const t = getCurrentInstance()?.appContext.config.globalProperties.$t as (key: string) => string
const busy = ref(false), uploadKey = ref(0), selectedFile = ref<File | null>(null)
const reviewingId = ref<number | null>(null), rejectingId = ref<number | null>(null)
const rejectionReason = ref(''), removingFile = ref<LrRelatedPodFile | null>(null)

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
    await props.reviewFile(file, status, status === 'REJECTED' ? reason : null)
    rejectingId.value = null
    rejectionReason.value = ''
    emit('changed')
  } catch (err) {
    emit('error', err)
  } finally {
    reviewingId.value = null
  }
}

function selectFile(_field: string, file: FileList | File | string): void {
  selectedFile.value = file instanceof File ? file : null
}

async function uploadSelected(): Promise<void> {
  if (!selectedFile.value || busy.value) return

  busy.value = true
  try {
    await props.uploadFile(selectedFile.value)
    selectedFile.value = null
    uploadKey.value++
    emit('changed')
  } catch (err) {
    emit('error', err)
  } finally {
    busy.value = false
  }
}

async function download(file: LrRelatedPodFile): Promise<void> {
  try {
    await props.downloadFile(file)
  } catch (err) {
    emit('error', err)
  }
}

async function remove(): Promise<void> {
  if (!removingFile.value || busy.value) return

  busy.value = true
  try {
    await props.removeFile(removingFile.value)
    removingFile.value = null
    emit('changed')
  } catch (err) {
    emit('error', err)
  } finally {
    busy.value = false
  }
}
</script>
