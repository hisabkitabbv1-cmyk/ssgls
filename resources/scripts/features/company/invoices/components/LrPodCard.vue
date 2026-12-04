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
      class="flex items-center justify-between gap-3 py-2"
    >
      <button
        type="button"
        class="truncate text-sm text-primary-600"
        @click="download(file)"
      >
        {{ file.name }}
      </button>
      <button
        v-if="canEdit"
        type="button"
        class="shrink-0 text-sm text-subtle hover:text-heading"
        @click="remove(file)"
      >
        {{ $t('lr_receipts.remove_pod') }}
      </button>
    </div>

    <BaseInputGroup
      v-if="canEdit"
      :label="$t('lr_receipts.upload_pod')"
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

const props = defineProps<{
  invoiceId: number
  files: LrRelatedPodFile[]
  required: boolean
  canEdit: boolean
}>()

const emit = defineEmits<{
  changed: []
  error: [err: unknown]
}>()

const { t } = useI18n()
const dialogStore = useDialogStore()
const busy = ref<boolean>(false)
const uploadKey = ref<number>(0)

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
