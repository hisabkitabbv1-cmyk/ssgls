<template>
  <!-- Hisabkitabb feature v1 changes — the invoice receipt's consignment
       lines as cards: each item is one consignment with its number, dates,
       route, package, weight, rate and the LR/DD/other charges that make up
       the line amount. Typing a consignment number already booked on an LR
       receipt auto-fills the card from that receipt's line. -->
  <div class="mt-5 border glass rounded-xl md:mt-6">
    <div
      class="flex flex-wrap items-center justify-between gap-2 px-4 py-4 border-b border-line-light md:px-5"
    >
      <h3 class="text-base font-semibold text-heading">
        {{ $t(rt('consignment_items')) }}
      </h3>
      <span class="text-xs text-muted">{{ $t(rt('autofill_hint')) }}</span>
    </div>

    <div class="p-4 space-y-4 md:p-5">
      <div
        v-for="(item, index) in formData.items"
        :key="item.id"
        class="p-4 border rounded-xl border-line-light bg-surface-secondary/50"
      >
        <div class="flex items-center justify-between mb-4">
          <h4 class="text-sm font-semibold text-heading">
            {{ $t(rt('item')) }} {{ index + 1 }}
          </h4>
          <button
            type="button"
            class="p-1 rounded transition-colors text-danger hover:bg-hover"
            :aria-label="$t('general.delete')"
            @click="store.removeItem(index)"
          >
            <BaseIcon name="TrashIcon" class="w-5 h-5" />
          </button>
        </div>

        <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
          <BaseInputGroup
            :label="$t(rt('consignment_number'))"
            :content-loading="isLoading"
            required
          >
            <BaseInput
              v-model="item.tr_consignment_number"
              :placeholder="$t(rt('consignment_number_placeholder'))"
              :content-loading="isLoading"
              @blur="lookupConsignment(item, index)"
              @update:model-value="onConsignmentTyped(item, index, $event)"
            />
            <p v-if="lrNotice(index)" class="mt-1 text-xs text-danger">
              {{ lrNotice(index) }}
            </p>
          </BaseInputGroup>

          <BaseInputGroup :label="$t(rt('consignment_date'))" :content-loading="isLoading">
            <BaseDatePicker
              v-model="item.tr_consignment_date"
              :content-loading="isLoading"
              :calendar-button="true"
              calendar-button-icon="calendar"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t(rt('party_invoice_no'))" :content-loading="isLoading">
            <BaseInput
              v-model="item.tr_party_inv_no"
              class="uppercase"
              :placeholder="$t(rt('party_invoice_placeholder'))"
              :content-loading="isLoading"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t(rt('from_station'))" :content-loading="isLoading">
            <BaseInput
              v-model="item.tr_from_name"
              class="uppercase"
              :placeholder="$t(rt('origin'))"
              :content-loading="isLoading"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t(rt('destination'))" :content-loading="isLoading">
            <BaseInput
              v-model="item.tr_to_name"
              class="uppercase"
              :placeholder="$t(rt('destination'))"
              :content-loading="isLoading"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t(rt('vehicle_no'))" :content-loading="isLoading">
            <BaseInput
              v-model="item.tr_truck_no"
              class="uppercase"
              :placeholder="$t(rt('vehicle_number'))"
              :content-loading="isLoading"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t(rt('pkg'))" :content-loading="isLoading">
            <BaseInput
              v-model="item.tr_pkg"
              :placeholder="$t(rt('pkg_placeholder'))"
              :content-loading="isLoading"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t(rt('weight'))" :content-loading="isLoading">
            <BaseInput
              v-model="item.tr_pkg_weight"
              :placeholder="$t(rt('weight_placeholder'))"
              :content-loading="isLoading"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t(rt('rate'))" :content-loading="isLoading">
            <BaseInput
              :model-value="rateDisplay(item.tr_rate)"
              type="number"
              :placeholder="$t(rt('rate_placeholder'))"
              :content-loading="isLoading"
              @update:model-value="(value: string | number) => setRate(item, value)"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t(rt('other_charge'))" :content-loading="isLoading">
            <BaseInput
              :model-value="chargeDisplay(item.tr_other_charge)"
              type="number"
              :content-loading="isLoading"
              @update:model-value="(value: string | number) => setCharge(item, 'tr_other_charge', value)"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t(rt('lr_charge'))" :content-loading="isLoading">
            <BaseInput
              :model-value="chargeDisplay(item.tr_lr_charge)"
              type="number"
              :content-loading="isLoading"
              @update:model-value="(value: string | number) => setCharge(item, 'tr_lr_charge', value)"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t(rt('dd_charge'))" :content-loading="isLoading">
            <BaseInput
              :model-value="chargeDisplay(item.tr_dd_charge)"
              type="number"
              :content-loading="isLoading"
              @update:model-value="(value: string | number) => setCharge(item, 'tr_dd_charge', value)"
            />
          </BaseInputGroup>

          <BaseInputGroup :label="$t('invoices.amount')" :content-loading="isLoading">
            <BaseInput
              :model-value="amountDisplay(item)"
              disabled
              :content-loading="isLoading"
            />
          </BaseInputGroup>
        </div>
      </div>
    </div>

    <button
      type="button"
      class="
        flex items-center justify-center w-full h-12 gap-2 px-6 text-sm font-medium
        transition-colors border-t border-dashed rounded-b-xl text-primary-600
        border-line-light hover:bg-primary-50/60
      "
      @click="addItem"
    >
      <BaseIcon name="PlusIcon" class="w-5 h-5" />
      {{ $t(rt('add_item')) }}
    </button>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute } from 'vue-router'
import { client } from '@/scripts/api/client'
import { API } from '@/scripts/api/endpoints'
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
  isLoading?: boolean
}

const { t } = useI18n()

const props = withDefaults(defineProps<Props>(), {
  isLoading: false,
})

const route = useRoute()

// Hisabkitabb feature v1 changes — this card serves the invoice receipt
// kind only, so the labels always come from its own group.
function rt(key: string): string {
  return `invoice_receipts.${key}`
}

const formData = computed<DocumentFormData>(
  () => props.store[props.storeProp] as DocumentFormData,
)

// ----------------------------------------------------------------
// Line amount — the charge sum; quantity stays 1 so the shared
// document totals follow without any special casing.
// ----------------------------------------------------------------

// Rate and LR/DD/Other charges are stored as integer minor units; inputs display major units.
function rateDisplay(value: number | null | undefined): string {
  if (value === null || value === undefined || value === 0) return ''
  return String(value / 100)
}

function setRate(item: DocumentItem, value: string | number): void {
  if (value === '' || value === null) {
    item.tr_rate = null
    recomputeAmount(item)
    return
  }

  const numeric = Number(String(value).replace(/,/g, ''))
  item.tr_rate = Number.isFinite(numeric) ? Math.round(numeric * 100) : null
  recomputeAmount(item)
}

function chargeDisplay(value: number | null | undefined): string {
  return value === null || value === undefined || value === 0
    ? ''
    : String(value / 100)
}

function setCharge(
  item: DocumentItem,
  field: 'tr_lr_charge' | 'tr_dd_charge' | 'tr_other_charge',
  value: string | number,
): void {
  item[field] = value === '' || value === null ? null : Math.round(Number(value) * 100)
  recomputeAmount(item)
}

function recomputeAmount(item: DocumentItem): void {
  const rate = Number(item.tr_rate)
  const rateMinor = Number.isFinite(rate) ? rate : 0
  const minorUnits = Math.round(
    rateMinor +
    Number(item.tr_lr_charge ?? 0) +
    Number(item.tr_dd_charge ?? 0) +
    Number(item.tr_other_charge ?? 0),
  )
  item.price = minorUnits
  item.total = Math.round(minorUnits * (item.quantity || 1))
}

function amountDisplay(item: DocumentItem): string {
  const amount = (item.total ?? 0) / 100

  return Number.isInteger(amount) ? String(amount) : amount.toFixed(2)
}

// ----------------------------------------------------------------
// The line's name is what validation requires and what the PDF shows
// — keep it riding the consignment number.
// ----------------------------------------------------------------

function syncName(item: DocumentItem, value: string | number): void {
  const number = String(value ?? '').trim()

  if (number !== '') {
    item.name = number
  }
}

function addItem(): void {
  props.store.addItem()

  const items = formData.value.items
  const added = items[items.length - 1]

  if (added && !added.name) {
    added.name = `Consignment ${items.length}`
  }
}

// ----------------------------------------------------------------
// Consignment-number autofill — the first LR receipt line booked with
// this number fills the card's remaining fields.
// ----------------------------------------------------------------

interface ConsignmentMatch {
  customer_id?: number | null
  consignee_customer_id?: number | null
  tr_gst_payable_by?: string | null
  tr_consignment_date?: string | null
  tr_party_inv_no?: string | null
  tr_from_name?: string | null
  tr_to_name?: string | null
  tr_truck_no?: string | null
  tr_pkg?: string | null
  tr_pkg_weight?: string | null
  tr_rate?: number | null
  tr_lr_charge?: number | null
  tr_dd_charge?: number | null
  tr_other_charge?: number | null
}

// Hisabkitab feature v1 changes — the LR number is checked as it is typed
// away from. Each line keeps its own notice; the save repeats the checks.
const lrNotices = ref<Record<number, string>>({})

function lrNotice(index: number): string {
  return lrNotices.value[index] ?? ''
}

// The number is looked up once typing pauses, so no Enter is needed.
const consignmentTimers: Record<number, ReturnType<typeof setTimeout>> = {}

function onConsignmentTyped(item: DocumentItem, index: number, value: string | number): void {
  syncName(item, value)
  clearTimeout(consignmentTimers[index])
  consignmentTimers[index] = setTimeout(() => void lookupConsignment(item, index), 600)
}

async function lookupConsignment(item: DocumentItem, index: number): Promise<void> {
  clearTimeout(consignmentTimers[index])

  const number = (item.tr_consignment_number ?? '').trim()

  delete lrNotices.value[index]

  if (number === '') {
    return
  }

  try {
    const { data } = await client.get(API.CONSIGNMENT_LOOKUP, {
      params: { number },
    })

    const match = (data.data ?? [])[0] as ConsignmentMatch | undefined

    if (!match || data.status === 'not_found') {
      lrNotices.value[index] = t('invoice_receipts.lr_number_not_found_notice')
      return
    }

    if (data.status === 'billed') {
      lrNotices.value[index] = t('invoice_receipts.lr_billed_on', { receipt: data.billed_on ?? '' })
    }

    item.tr_consignment_date = match.tr_consignment_date ?? null
    item.tr_party_inv_no = match.tr_party_inv_no ?? null
    item.tr_from_name = match.tr_from_name ?? null
    item.tr_to_name = match.tr_to_name ?? null
    item.tr_truck_no = match.tr_truck_no ?? null
    item.tr_pkg = match.tr_pkg ?? null
    item.tr_pkg_weight = match.tr_pkg_weight ?? null
    item.tr_rate = match.tr_rate ?? null
    item.tr_lr_charge = match.tr_lr_charge ?? null
    item.tr_dd_charge = match.tr_dd_charge ?? null
    item.tr_other_charge = match.tr_other_charge ?? null
    recomputeAmount(item)

    // Hisabkitabb feature v1 changes — the invoice receipt's customer follows
    // the LR receipt's GST Payable By: the consignor (the LR receipt's own
    // customer) or the consignee (its delivery party), whoever carries the
    // GST. A customer picked by hand is never overwritten.
    const payableBy = String(match.tr_gst_payable_by ?? '').toUpperCase()
    const partyId =
      payableBy === 'CONSIGNOR'
        ? match.customer_id
        : payableBy === 'CONSIGNEE'
          ? match.consignee_customer_id
          : null

    if (partyId && !formData.value.customer_id) {
      const store = props.store as unknown as {
        selectCustomer: (id: number) => Promise<unknown>
      }

      await store.selectCustomer(partyId)
    }
  } catch {
    // A failed lookup never blocks typing the consignment in.
  }
}
</script>
