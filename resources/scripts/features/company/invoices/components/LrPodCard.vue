<template>
  <LrPodPanel
    :files="files"
    :required="required"
    :can-edit="canEdit"
    :can-review="canReview"
    :upload-file="uploadFile"
    :review-file="reviewFile"
    :download-file="downloadFile"
    :remove-file="removeFile"
    @changed="emit('changed')"
    @error="emit('error', $event)"
  />
</template>

<script setup lang="ts">
import { invoiceService } from '@/scripts/api/services/invoice.service'
import type { LrRelatedPodFile } from '@/scripts/types/domain/lr-documents'
import LrPodPanel from './LrPodPanel.vue'

const props = withDefaults(defineProps<{
  invoiceId: number
  files: LrRelatedPodFile[]
  required: boolean
  canEdit: boolean
  canReview?: boolean
}>(), { canReview: false })

const emit = defineEmits<{ changed: [], error: [err: unknown] }>()

async function uploadFile(file: File): Promise<void> {
  await invoiceService.uploadPod(props.invoiceId, file)
}

async function reviewFile(file: LrRelatedPodFile, status: 'APPROVED' | 'REJECTED', reason: string | null): Promise<void> {
  await invoiceService.reviewPod(props.invoiceId, file.id, status, reason)
}

async function downloadFile(file: LrRelatedPodFile): Promise<void> {
  await invoiceService.downloadPod(file.url, file.name)
}

async function removeFile(file: LrRelatedPodFile): Promise<void> {
  await invoiceService.deletePod(props.invoiceId, file.id)
}
</script>
