<template>
  <!-- Hisabkitabb feature v1 changes — LR Receipt basic fields, laid out like
       the upstream module design: consignor and consignee pickers beside the
       docket dates and number, then the Trip, Consignment and Freight Details
       cards. Shared by the LR and invoice receipt kinds behind their labels. -->
  <div>
    <div class="grid grid-cols-12 gap-4 mt-5 mb-6 md:gap-8">
      <!-- Consignor and consignee, stacked -->
      <div class="col-span-12 space-y-4 lg:col-span-6">
        <BaseCustomerSelectPopup
          class="uppercase"
          :valid="v.customer_id"
          :content-loading="isLoading"
          type="invoice"
        />

        <!-- Consignee: the delivery party. A full customer, but only a
             reference on this document — the money follows the consignor.
             Gets the same create/edit abilities and address cards as the
             customer pickers. -->
        <BaseContactPicker
          class="uppercase"
          :selected="selectedConsignee"
          :choices="consigneeChoices"
          :label="$t(rt('consignee'))"
          :placeholder="$t(rt('select_consignee'))"
          :empty-text="$t('customers.no_customers_found')"
          :content-loading="isLoading"
          :loading="isSearchingConsignee"
          :create-label="$t('customers.add_new_customer')"
          :edit-label="$t('customers.edit_customer')"
          :can-create="userStore.hasAbilities(ABILITIES.CREATE_CUSTOMER)"
          :can-edit="userStore.hasAbilities(ABILITIES.EDIT_CUSTOMER)"
          @search="onSearchConsignee"
          @select="selectConsignee"
          @clear="resetConsignee"
          @create="openConsigneeCreateModal"
          @edit="editConsignee"
        />
      </div>

      <!-- Docket date, due date and number -->
      <BaseInputGrid
        class="col-span-12 p-4 border lg:col-span-6 glass rounded-xl md:p-5 self-start"
      >
        <BaseInputGroup
          :label="$t(rt('receipt_date'))"
          :content-loading="isLoading"
          required
          :error="v.invoice_date.$error && v.invoice_date.$errors[0].$message"
        >
          <BaseDatePicker
            v-model="invoiceStore.newInvoice.invoice_date"
            :content-loading="isLoading"
            :calendar-button="true"
            calendar-button-icon="calendar"
          />
        </BaseInputGroup>

        <BaseInputGroup
          :label="$t('invoices.due_date')"
          :content-loading="isLoading"
        >
          <BaseDatePicker
            v-model="invoiceStore.newInvoice.due_date"
            :content-loading="isLoading"
            :calendar-button="true"
            calendar-button-icon="calendar"
          />
        </BaseInputGroup>

        <BaseInputGroup
          :label="$t(rt('receipt_number'))"
          :content-loading="isLoading"
          :error="v.invoice_number.$error && v.invoice_number.$errors[0].$message"
          required
        >
          <BaseInput
            v-model="invoiceStore.newInvoice.invoice_number"
            :content-loading="isLoading"
            @input="v.invoice_number.$touch()"
          />
        </BaseInputGroup>

        <ExchangeRateConverter
          :store="invoiceStore"
          store-prop="newInvoice"
          :v="v"
          :is-loading="isLoading"
          :is-edit="isEdit"
          :customer-currency="invoiceStore.newInvoice.currency_id"
        />

        <CustomFieldInput
          v-for="field in customFields"
          :key="field.id"
          :custom-field-scope="customFieldScope"
          :field="field"
        />
      </BaseInputGrid>
    </div>

    <!-- Trip Details -->
    <BaseCard class="mb-4">
      <template #header>
        <h3 class="text-base font-semibold text-heading">
          {{ $t(rt('trip_details')) }}
        </h3>
      </template>
      <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
        <BaseInputGroup :label="$t(rt('from_station'))" :content-loading="isLoading">
          <BaseInput
            v-model="invoiceStore.newInvoice.tr_from_name"
            class="uppercase"
            :placeholder="$t(rt('origin'))"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('to_station'))" :content-loading="isLoading">
          <BaseInput
            v-model="invoiceStore.newInvoice.tr_to_name"
            class="uppercase"
            :placeholder="$t(rt('destination'))"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('truck_no'))" :content-loading="isLoading">
          <BaseInput
            v-model="invoiceStore.newInvoice.tr_truck_no"
            class="uppercase"
            :placeholder="$t(rt('vehicle_number'))"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('mode_of_payment'))" :content-loading="isLoading">
          <BaseSelectInput
            v-model="invoiceStore.newInvoice.tr_mode_of_payment"
            :options="paymentOptions"
            :placeholder="$t(rt('select_placeholder'))"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('gst_payable_by'))" :content-loading="isLoading">
          <BaseSelectInput
            v-model="invoiceStore.newInvoice.tr_gst_payable_by"
            :options="gstPayableByOptions"
            value-prop="id"
            label-key="label"
            :placeholder="$t(rt('select_placeholder'))"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('time'))" :content-loading="isLoading">
          <BaseInput
            v-model="invoiceStore.newInvoice.tr_time"
            type="time"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
      </div>
    </BaseCard>

    <!-- Consignment Details -->
    <BaseCard class="mb-4">
      <template #header>
        <h3 class="text-base font-semibold text-heading">
          {{ $t(rt('consignment_details')) }}
        </h3>
      </template>
      <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
        <BaseInputGroup
          :label="$t(rt('description_goods'))"
          :content-loading="isLoading"
          class="md:col-span-2 xl:col-span-3"
        >
          <BaseTextarea
            v-model="invoiceStore.newInvoice.tr_description_goods"
            class="uppercase"
            :rows="2"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('hsn_code'))" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_hsn_code" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('eway_bill_no'))" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_eway_bill_no" class="uppercase" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('actual_weight'))" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_actual_weight" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('charged_weight'))" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_charged_weight" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('party_invoice_no'))" :content-loading="isLoading">
          <BaseInput
            v-model="invoiceStore.newInvoice.tr_party_invoice_no"
            class="uppercase"
            :placeholder="$t(rt('party_invoice_placeholder'))"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('no_of_articles'))" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_no_of_articles" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('packing'))" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_packing" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('delivery_at'))" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_delivery_at" class="uppercase" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('goods_value'))" :content-loading="isLoading">
          <BaseInput v-model="goodsValueInput" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('pod_required'))" :content-loading="isLoading">
          <BaseSelectInput
            v-model="podRequiredValue"
            :options="podOptions"
            :placeholder="$t(rt('select_placeholder'))"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
      </div>
    </BaseCard>

    <!-- Freight Details -->
    <BaseCard class="mb-4">
      <template #header>
        <h3 class="text-base font-semibold text-heading">
          {{ $t(rt('freight_details')) }}
        </h3>
      </template>
      <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
        <BaseInputGroup :label="$t(rt('basic_freight'))" :content-loading="isLoading">
          <BaseInput v-model="basicFreightRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('hamali'))" :content-loading="isLoading">
          <BaseInput v-model="hamaliRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('fov'))" :content-loading="isLoading">
          <BaseInput v-model="fovRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('local_collection'))" :content-loading="isLoading">
          <BaseInput v-model="localCollectionRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('door_delivery'))" :content-loading="isLoading">
          <BaseInput v-model="doorDeliveryRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('docket_charge'))" :content-loading="isLoading">
          <BaseInput v-model="docketChargeRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('other_charge'))" :content-loading="isLoading">
          <BaseInput v-model="otherChargeRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t(rt('net_amount'))" :content-loading="isLoading">
          <BaseInput v-model="netAmountRupees" type="number" readonly :content-loading="isLoading" />
        </BaseInputGroup>
      </div>
    </BaseCard>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute } from 'vue-router'
import { useDebounceFn } from '@vueuse/core'
import { ExchangeRateConverter } from '../../../shared/document-form'
import { useInvoiceStore } from '../store'
import { useCustomerStore } from '@/scripts/features/company/customers/store'
// HisabKitab feature
import { useUserStore } from '@/scripts/stores/user.store'
import { useModalStore } from '@/scripts/stores/modal.store'
import { ABILITIES } from '@/scripts/config/abilities'
import CustomFieldInput from '@/scripts/features/shared/custom-fields/CustomFieldInput.vue'
import { useCustomFields } from '@/scripts/features/shared/custom-fields/use-custom-fields'

interface ValidationField {
  $error: boolean
  $errors: Array<{ $message: string }>
  $touch: () => void
}

interface Props {
  v: Record<string, ValidationField>
  isLoading?: boolean
  isEdit?: boolean
  companySettings?: Record<string, string>
}

const props = withDefaults(defineProps<Props>(), {
  isLoading: false,
  isEdit: false,
  companySettings: () => ({}),
})

const invoiceStore = useInvoiceStore()
const customerStore = useCustomerStore()
// HisabKitab feature
const userStore = useUserStore()
const modalStore = useModalStore()
const { t } = useI18n()
const route = useRoute()
const customFieldScope = 'newInvoice'

// Hisabkitabb feature v1 changes — the receipt kind's label group: the LR
// and invoice receipts share this field set behind their own labels.
function rt(key: string): string {
  const group = route.meta.documentType === 'INVOICE_RECEIPT'
    ? 'invoice_receipts'
    : 'lr_receipts'
  return `${group}.${key}`
}

const customFields = useCustomFields({
  store: invoiceStore,
  storeProp: 'newInvoice',
  type: 'Invoice',
  isEdit: () => props.isEdit === true,
})

// ----------------------------------------------------------------
// Consignee picker — the same customer list the consignor picks from
// ----------------------------------------------------------------

interface ConsigneeAddressLike {
  name?: string | null
  city?: string | null
  state?: string | null
  zip?: string | null
}

// HisabKitab feature — the same billing/shipping address cards the
// customer pickers show under the selected name.
function consigneeAddressLines(address: ConsigneeAddressLike | null | undefined): string[] {
  if (!address) {
    return []
  }

  const place = [address.city, address.state].filter(Boolean).join(', ')

  return [address.name, place, address.zip].filter(
    (line): line is string => !!line,
  )
}

const selectedConsignee = computed(() => {
  const consignee = invoiceStore.newInvoice.consignee as (Record<string, unknown> & {
    billing?: ConsigneeAddressLike
    shipping?: ConsigneeAddressLike
  }) | null

  if (!consignee) {
    return null
  }

  const addressBlocks = [
    {
      key: 'billing',
      label: t('general.bill_to'),
      lines: consigneeAddressLines(consignee.billing),
    },
    {
      key: 'shipping',
      label: t('general.ship_to'),
      lines: consigneeAddressLines(consignee.shipping),
    },
  ].filter((block) => block.lines.length > 0)

  return {
    id: consignee.id,
    name: consignee.name || '',
    subtitle: consignee.contact_name || '',
    addresses: addressBlocks,
  }
})

const consigneeChoices = computed(() =>
  customerStore.customers.map((customer) => ({
    id: customer.id,
    name: customer.name || '',
    subtitle: customer.contact_name || '',
  })),
)

const isSearchingConsignee = ref<boolean>(false)

async function fetchConsigneeChoices(search?: string): Promise<void> {
  try {
    await customerStore.fetchCustomers({
      ...(search ? { display_name: search, page: 1 } : { orderByField: '', orderBy: '' }),
    })
  } finally {
    isSearchingConsignee.value = false
  }
}

const debounceSearchConsignee = useDebounceFn((search: string) => {
  isSearchingConsignee.value = true
  fetchConsigneeChoices(search)
}, 500)

function onSearchConsignee(value: string): void {
  debounceSearchConsignee(value)
}

function selectConsignee(id: number): void {
  invoiceStore.selectConsignee(id)
}

function resetConsignee(): void {
  invoiceStore.resetSelectedConsignee()
}

// HisabKitab feature — the consignee picker shares the customer pickers'
// create/edit behavior: the modal is the shared CustomerModal (the consignor
// popup already renders one on this page), and whoever is saved lands
// straight back in the consignee slot via the modal store's refreshData hook.
function consigneeModalSaved(data: unknown): void {
  const customer = data as { id?: number } | null

  if (customer?.id) {
    invoiceStore.selectConsignee(customer.id)
  }
}

function openConsigneeCreateModal(): void {
  customerStore.resetCurrentCustomer()
  modalStore.openModal({
    title: t('customers.add_new_customer'),
    componentName: 'CustomerModal',
    variant: 'md',
    refreshData: consigneeModalSaved,
  })
}

async function editConsignee(): Promise<void> {
  const consignee = invoiceStore.newInvoice.consignee

  if (!consignee) {
    return
  }

  await customerStore.fetchCustomer(consignee.id)
  modalStore.openModal({
    title: t('customers.edit_customer'),
    componentName: 'CustomerModal',
    variant: 'md',
    refreshData: consigneeModalSaved,
  })
}

fetchConsigneeChoices()

// ----------------------------------------------------------------
// Trip, consignment and freight option lists
// ----------------------------------------------------------------

const paymentOptions = computed(() => [
  t(rt('to_pay')),
  t(rt('to_be_billed')),
  t(rt('paid')),
])

const gstPayableByOptions = computed(() => [
  { label: t(rt('consignor_pays')), id: 'CONSIGNOR' },
  { label: t(rt('consignee_pays')), id: 'CONSIGNEE' },
])

const podOptions = computed(() => [t('general.yes'), t('general.no')])

const podRequiredValue = computed<string>({
  get: () => (invoiceStore.newInvoice.tr_pod_required ? t('general.yes') : t('general.no')),
  set: (value: string) => {
    invoiceStore.newInvoice.tr_pod_required = value === t('general.yes')
  },
})

// ----------------------------------------------------------------
// Goods value & freight fields: shown in rupees, stored as integer
// minor units (paise) like every other monetary value.
// ----------------------------------------------------------------

function rupeeField(key: string) {
  return computed<number | string>({
    get: () => {
      const value = (invoiceStore.newInvoice as unknown as Record<string, number | null>)[key]
      if (value === null || value === undefined || value === 0) return ''
      return typeof value === 'number' ? value / 100 : value
    },
    set: (value) => {
      const parsed = value === '' || value === null ? null : Math.round(Number(value) * 100)
      ;(invoiceStore.newInvoice as unknown as Record<string, number | null>)[key] = parsed
    },
  })
}

// Goods value accepts either an integer (minor units, edited in rupees)
// or a descriptive string (e.g. "Copper wire", "As per invoice").
const goodsValueInput = computed<string>({
  get: () => {
    const value = (invoiceStore.newInvoice as unknown as Record<string, string | number | null>).tr_goods_value
    if (value === null || value === undefined || value === '' || value === 0 || value === '0') return ''
    if (typeof value === 'number') return String(value / 100)
    const trimmed = String(value).trim()
    return /^-?\d+$/.test(trimmed) ? String(Number(trimmed) / 100) : String(value)
  },
  set: (value) => {
    const raw = String(value ?? '').trim()
    const target = invoiceStore.newInvoice as unknown as Record<string, string | number | null>
    if (raw === '') {
      target.tr_goods_value = null
      return
    }
    const normalized = raw.replace(/,/g, '')
    target.tr_goods_value = /^-?\d+(?:\.\d+)?$/.test(normalized)
      ? Math.round(Number(normalized) * 100)
      : raw
  },
})

const basicFreightRupees = rupeeField('tr_basic_freight')
const hamaliRupees = rupeeField('tr_hamali')
const fovRupees = rupeeField('tr_fov')
const localCollectionRupees = rupeeField('tr_local_collection')
const doorDeliveryRupees = rupeeField('tr_door_delivery')
const docketChargeRupees = rupeeField('tr_docket_charge')
const otherChargeRupees = rupeeField('tr_other_charge')
const netAmountRupees = rupeeField('tr_net_amount')

// ----------------------------------------------------------------
// Net amount: the sum of the seven freight charges, recalculated live
// and read-only on the form. Hisabkitabb feature v1 changes.
// ----------------------------------------------------------------

const chargeKeys = [
  'tr_basic_freight',
  'tr_hamali',
  'tr_fov',
  'tr_local_collection',
  'tr_door_delivery',
  'tr_docket_charge',
  'tr_other_charge',
] as const

// Only an LR Receipt hides its line items: the freight sum, already in
// minor units/paise, is mirrored into a single "Freight" item so the
// document's Sub Total and Total equal the Net Amount.
const isLrReceiptKind = computed<boolean>(() => route.meta.documentType === 'LR_RECEIPT')

function syncNetAmountToItems(netMinor: number): void {
  if (!isLrReceiptKind.value) return

  const items = invoiceStore.newInvoice.items
  if (!Array.isArray(items)) return

  if (items.length > 0) {
    const firstItem = items[0]
    firstItem.name = firstItem.name || 'Freight'
    firstItem.quantity = 1
    firstItem.price = netMinor
    firstItem.total = netMinor
    return
  }

  items.push({
    id: `tr-freight-${Date.now()}`,
    invoice_id: null,
    item_id: null,
    name: 'Freight',
    description: null,
    quantity: 1,
    price: netMinor,
    discount_type: 'fixed',
    discount_val: 0,
    discount: 0,
    total: netMinor,
    totalTax: 0,
    totalSimpleTax: 0,
    totalCompoundTax: 0,
    tax: 0,
    taxes: [],
    unit_name: null,
  })
}

watch(
  () => chargeKeys.map(
    (key) => (invoiceStore.newInvoice as unknown as Record<string, number | null>)[key],
  ),
  () => {
    const sum = chargeKeys.reduce(
      (acc, key) =>
        acc + ((invoiceStore.newInvoice as unknown as Record<string, number | null>)[key] ?? 0),
      0,
    )
    invoiceStore.newInvoice.tr_net_amount = sum
    syncNetAmountToItems(sum)
  },
)

// A new receipt starts with a docket charge of ₹100 (10,000 paise) — never
// re-applied to an existing receipt being edited, and never while the settings
// or the receipt content are still loading.
const initializedInvoices = new WeakSet<object>()

function initDefaultCharges(): void {
  const data = invoiceStore.newInvoice as unknown as object
  if (!data || initializedInvoices.has(data)) return

  if (invoiceStore.isFetchingInitialSettings || invoiceStore.isFetchingInvoice) return

  const isEditMode
    = props.isEdit === true
      || !!(invoiceStore.newInvoice as unknown as { id?: number }).id

  if (!isEditMode) {
    const charges = invoiceStore.newInvoice as unknown as Record<string, number | null>

    if (charges.tr_docket_charge === null || charges.tr_docket_charge === undefined) {
      charges.tr_docket_charge = 10000
    }
  }

  initializedInvoices.add(data)
}

watch(
  () => [
    invoiceStore.newInvoice,
    invoiceStore.isFetchingInitialSettings,
    invoiceStore.isFetchingInvoice,
  ] as const,
  () => initDefaultCharges(),
  { immediate: true },
)
</script>
