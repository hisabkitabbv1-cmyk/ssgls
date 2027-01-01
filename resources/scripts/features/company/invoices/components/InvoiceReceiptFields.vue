<template>
  <!-- Hisabkitabb feature v1 changes — the invoice receipt's lean basic
       fields: the customer picker beside the receipt dates and number card.
       An invoice receipt has none of the LR receipt's trip, consignment and
       freight cards; its consignment lines live in the items card below. -->
  <div>
    <div class="grid grid-cols-12 gap-4 mt-5 mb-6 md:gap-8">
      <!-- Customer, stacked on phones, beside the dates card on desktops -->
      <div class="col-span-12 lg:col-span-6">
        <BaseCustomerSelectPopup
          :valid="v.customer_id"
          :content-loading="isLoading"
          type="invoice"
        />
      </div>

      <!-- Receipt date, due date and receipt number -->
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
  </div>
</template>

<script setup lang="ts">
import { useRoute } from 'vue-router'
import { onMounted } from 'vue'
import { client } from '@/scripts/api/client'
import { API } from '@/scripts/api/endpoints'
import { ExchangeRateConverter } from '../../../shared/document-form'
import { useInvoiceStore } from '../store'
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
}

const props = withDefaults(defineProps<Props>(), {
  isLoading: false,
  isEdit: false,
})

const invoiceStore = useInvoiceStore()
const route = useRoute()

const customFieldScope = 'newInvoice'

// Hisabkitabb feature v1 changes — this form serves the invoice receipt
// kind only, so the labels always come from its own group.
function rt(key: string): string {
  return `invoice_receipts.${key}`
}

const customFields = useCustomFields({
  store: invoiceStore,
  storeProp: 'newInvoice',
  type: 'Invoice',
  isEdit: () => props.isEdit === true,
})

onMounted(async () => {
  const lrId = Number(route.query.lr_id)
  if (props.isEdit || !Number.isInteger(lrId) || lrId < 1) return

  const { data } = await client.get(`invoices/${lrId}`)
  const lr = data.data
  if (!lr?.invoice_number) return
  await invoiceStore.selectCustomer(lr.customer_id)
  const lookup = await client.get(API.CONSIGNMENT_LOOKUP, { params: { number: lr.invoice_number } })
  const consignment = lookup.data.data?.[0]
  if (!consignment) return
  if (!invoiceStore.newInvoice.items.length) invoiceStore.addItem()
  const item = invoiceStore.newInvoice.items[0] as unknown as Record<string, unknown>
  Object.assign(item, consignment, {
    name: consignment.tr_consignment_number,
    quantity: 1,
    price: Number(consignment.tr_rate || 0) + Number(consignment.tr_lr_charge || 0) + Number(consignment.tr_dd_charge || 0) + Number(consignment.tr_other_charge || 0),
  })
  item.total = item.price
})
</script>
