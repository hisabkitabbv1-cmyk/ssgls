<template>
  <!-- Hisabkitabb feature v1 changes — LR Receipt consignment lines. Each row
       is one consignment (number, date, weight, rate); its LR/DD/other charges
       make up the line amount, so the shared document-total machinery keeps
       working off item.price / item.total unchanged. -->
  <div class="mt-5 border glass rounded-xl md:mt-6">
    <div class="overflow-x-auto">
      <table class="min-w-full text-sm item-table">
        <thead class="border-b bg-surface-secondary/70 border-line-light">
          <tr>
            <th class="px-4 py-3 text-sm font-medium text-start text-muted whitespace-nowrap">
              {{ $t(rt('item_description')) }}
            </th>
            <th class="px-4 py-3 text-sm font-medium text-start text-muted whitespace-nowrap">
              {{ $t(rt('consignment_number')) }}
            </th>
            <th class="px-4 py-3 text-sm font-medium text-start text-muted whitespace-nowrap">
              {{ $t(rt('consignment_date')) }}
            </th>
            <th class="px-4 py-3 text-sm font-medium text-start text-muted whitespace-nowrap">
              {{ $t(rt('pkg_weight')) }}
            </th>
            <th class="px-4 py-3 text-sm font-medium text-start text-muted whitespace-nowrap">
              {{ $t(rt('rate')) }}
            </th>
            <th class="px-4 py-3 text-sm font-medium text-start text-muted whitespace-nowrap">
              {{ $t(rt('lr_charge')) }}
            </th>
            <th class="px-4 py-3 text-sm font-medium text-start text-muted whitespace-nowrap">
              {{ $t(rt('dd_charge')) }}
            </th>
            <th class="px-4 py-3 text-sm font-medium text-start text-muted whitespace-nowrap">
              {{ $t(rt('other_charge')) }}
            </th>
            <th class="px-4 py-3 text-sm font-medium text-end text-muted whitespace-nowrap">
              {{ $t('invoices.amount') }}
            </th>
            <th class="w-10" />
          </tr>
        </thead>
        <tbody class="divide-y divide-line-light">
          <tr v-for="(item, index) in formData.items" :key="item.id">
            <td class="px-2 py-1.5 min-w-[180px]">
              <BaseInput
                v-model="item.name"
                :content-loading="isLoading"
                :placeholder="$t(rt('item_description'))"
              />
            </td>
            <td class="px-2 py-1.5 min-w-[130px]">
              <BaseInput
                v-model="item.tr_consignment_number"
                :content-loading="isLoading"
              />
            </td>
            <td class="px-2 py-1.5 min-w-[120px]">
              <BaseInput
                v-model="item.tr_consignment_date"
                :content-loading="isLoading"
                :placeholder="$t('general.date')"
              />
            </td>
            <td class="px-2 py-1.5 min-w-[100px]">
              <BaseInput v-model="item.tr_pkg_weight" :content-loading="isLoading" />
            </td>
            <td class="px-2 py-1.5 min-w-[90px]">
              <BaseInput
                :model-value="toRupees(item.tr_rate)"
                type="number"
                :content-loading="isLoading"
                @update:model-value="(value: string | number) => setRate(item, value)"
              />
            </td>
            <td class="px-2 py-1.5 min-w-[120px]">
              <BaseInput
                :model-value="toRupees(item.tr_lr_charge)"
                type="number"
                :content-loading="isLoading"
                @update:model-value="(value: string | number) => setCharge(item, 'tr_lr_charge', value)"
              />
            </td>
            <td class="px-2 py-1.5 min-w-[120px]">
              <BaseInput
                :model-value="toRupees(item.tr_dd_charge)"
                type="number"
                :content-loading="isLoading"
                @update:model-value="(value: string | number) => setCharge(item, 'tr_dd_charge', value)"
              />
            </td>
            <td class="px-2 py-1.5 min-w-[120px]">
              <BaseInput
                :model-value="toRupees(item.tr_other_charge)"
                type="number"
                :content-loading="isLoading"
                @update:model-value="(value: string | number) => setCharge(item, 'tr_other_charge', value)"
              />
            </td>
            <td class="px-4 py-2 text-sm font-medium text-end whitespace-nowrap text-heading">
              <BaseFormatMoney :amount="item.total ?? 0" :currency="moneyCurrency" />
            </td>
            <td class="px-2 text-center">
              <button
                type="button"
                class="p-1 rounded transition-colors text-danger hover:bg-hover"
                :aria-label="$t('general.delete')"
                @click="store.removeItem(index)"
              >
                <BaseIcon name="TrashIcon" class="w-5 h-5" />
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <button
      type="button"
      class="
        flex items-center justify-center w-full h-12 gap-2 px-6 text-sm font-medium transition-colors
        rounded-b-xl text-primary-600 hover:bg-primary-50/60
      "
      @click="store.addItem()"
    >
      <BaseIcon name="PlusCircleIcon" class="w-5 h-5" />
      {{ $t(rt('add_consignment')) }}
    </button>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import type { CurrencyConfig } from '@/scripts/utils/format-money'
import type {
  DocumentFormData,
  DocumentItem,
} from '../../../shared/document-form/use-document-calculations'

interface Props {
  store: Record<string, unknown> & {
    addItem: () => void
    removeItem: (index: number) => void
  }
  storeProp: string
  currency?: object | string | null
  isLoading?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  currency: null,
  isLoading: false,
})

const route = useRoute()

// Hisabkitabb feature v1 changes — the receipt kind's label group: the LR
// and invoice receipts share these consignment lines behind their own labels.
function rt(key: string): string {
  const group = route.meta.documentType === 'INVOICE_RECEIPT'
    ? 'invoice_receipts'
    : 'lr_receipts'
  return `${group}.${key}`
}

const formData = computed<DocumentFormData>(
  () => props.store[props.storeProp] as DocumentFormData,
)

// The form holds the document currency as an object (a Currency record) or a
// plain code; only the object carries the formatting config.
const moneyCurrency = computed<CurrencyConfig | null>(() => {
  return props.currency && typeof props.currency === 'object'
    ? (props.currency as CurrencyConfig)
    : null
})

// Charges and rates are stored as integer minor units (paise) and shown in rupees.
function toRupees(value: number | null | undefined): string {
  return value === null || value === undefined || value === 0
    ? ''
    : String(value / 100)
}

function setRate(item: DocumentItem, value: string | number): void {
  item.tr_rate = value === '' || value === null ? null : Math.round(Number(value) * 100)
}

function setCharge(
  item: DocumentItem,
  field: 'tr_lr_charge' | 'tr_dd_charge' | 'tr_other_charge',
  value: string | number,
): void {
  item[field] = value === '' || value === null ? null : Math.round(Number(value) * 100)

  // The line amount is the charge sum; quantity stays 1 so the shared
  // document totals follow without any special casing.
  const charges =
    (item.tr_lr_charge ?? 0) + (item.tr_dd_charge ?? 0) + (item.tr_other_charge ?? 0)
  item.price = charges
  item.total = Math.round(charges * (item.quantity || 1))
}
</script>
