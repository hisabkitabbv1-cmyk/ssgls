<!-- [Hisabkitabb feature v1] The document-type switches: one per kind of sales
     document. Switching one off hides it from the sidebar, the New buttons and
     the search groups for everyone in the company; the data stays, and the
     purchases side (bills, suppliers, supplier payments) is never affected. -->
<script setup lang="ts">
import { computed, reactive, inject } from 'vue'
import { useI18n } from 'vue-i18n'
import { useCompanyStore } from '@/scripts/stores/company.store'

interface Utils {
  mergeSettings: (target: Record<string, unknown>, source: Record<string, unknown>) => void
}

const utils = inject<Utils>('utils')!
const { t } = useI18n()
const companyStore = useCompanyStore()

const documentTypeSettings = reactive<Record<string, string | null>>({
  show_estimates: null,
  // [Hisabkitabb feature v1] the rate-card document kind.
  show_quotations: null,
  show_invoices: null,
  show_invoice_receipts: null,
  show_lr_receipts: null,
  show_lorry_receipts: null,
})

utils.mergeSettings(
  documentTypeSettings as unknown as Record<string, unknown>,
  { ...companyStore.selectedCompanySettings }
)

const types: Array<{ key: string, title: string, description: string }> = [
  {
    key: 'show_estimates',
    title: t('settings.customization.document_types.estimates'),
    description: t('settings.customization.document_types.estimates_description'),
  },
  {
    // [Hisabkitabb feature v1] the rate-card document kind.
    key: 'show_quotations',
    title: t('settings.customization.document_types.quotations'),
    description: t('settings.customization.document_types.quotations_description'),
  },
  {
    key: 'show_invoices',
    title: t('settings.customization.document_types.invoices'),
    description: t('settings.customization.document_types.invoices_description'),
  },
  {
    key: 'show_invoice_receipts',
    title: t('settings.customization.document_types.invoice_receipts'),
    description: t('settings.customization.document_types.invoice_receipts_description'),
  },
  {
    key: 'show_lr_receipts',
    title: t('settings.customization.document_types.lr_receipts'),
    description: t('settings.customization.document_types.lr_receipts_description'),
  },
  {
    key: 'show_lorry_receipts',
    title: t('settings.customization.document_types.lorry_receipts'),
    description: t('settings.customization.document_types.lorry_receipts_description'),
  },
]

function toggle(type: { key: string }) {
  return computed<boolean>({
    get: () => documentTypeSettings[type.key] !== 'NO',
    set: async (newValue: boolean) => {
      const value = newValue ? 'YES' : 'NO'

      documentTypeSettings[type.key] = value

      await companyStore.updateCompanySettings({
        data: {
          settings: {
            [type.key]: value,
          },
        },
        message: 'general.setting_updated',
      })
    },
  })
}

const switches = Object.fromEntries(types.map((type) => [type.key, toggle(type)]))
</script>

<template>
  <div class="divide-y divide-line-default">
    <BaseSwitchSection
      v-for="type in types"
      :key="type.key"
      v-model="switches[type.key]!.value"
      :title="type.title"
      :description="type.description"
    />
  </div>
</template>
