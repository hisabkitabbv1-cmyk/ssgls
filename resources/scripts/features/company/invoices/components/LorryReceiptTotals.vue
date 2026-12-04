<template>
  <!-- Hisabkitabb feature v1 changes — the challan's totals: no line items, no
       taxes — the lorry hire amount it starts from, and the total money the
       settlement adds up to (the advance plus the net amount payable, never
       less than the advance alone). -->
  <div
    class="w-full px-5 py-4 mt-5 border glass rounded-xl lg:w-auto lg:min-w-[390px] lg:mt-7"
  >
    <!-- Lorry Hire Amount -->
    <div class="flex items-center justify-between w-full">
      <BaseContentPlaceholders v-if="isLoading">
        <BaseContentPlaceholdersText :lines="1" class="w-16 h-5" />
      </BaseContentPlaceholders>
      <span v-else class="text-sm leading-5 text-muted">
        {{ $t('lorry_receipts.lorry_hire_amount') }}
      </span>

      <BaseContentPlaceholders v-if="isLoading">
        <BaseContentPlaceholdersText :lines="1" class="w-16 h-5" />
      </BaseContentPlaceholders>
      <span
        v-else
        class="flex items-center justify-center m-0 text-base font-medium text-heading"
      >
        <BaseFormatMoney
          :amount="lorryHireAmount"
          :currency="invoiceStore.newInvoice.selectedCurrency"
        />
      </span>
    </div>

    <!-- Total Amount -->
    <div
      class="flex items-center justify-between w-full mt-4 pt-4 border-t border-line-light"
    >
      <BaseContentPlaceholders v-if="isLoading">
        <BaseContentPlaceholdersText :lines="1" class="w-16 h-5" />
      </BaseContentPlaceholders>
      <span v-else class="text-base font-semibold text-heading">
        {{ $t('lorry_receipts.total_amount') }}
      </span>

      <BaseContentPlaceholders v-if="isLoading">
        <BaseContentPlaceholdersText :lines="1" class="w-20 h-6" />
      </BaseContentPlaceholders>
      <span v-else class="flex items-center justify-center m-0 text-lg font-semibold text-primary-600">
        <BaseFormatMoney
          :amount="totalAmount"
          :currency="invoiceStore.newInvoice.selectedCurrency"
        />
      </span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useInvoiceStore } from '../store'

interface Props {
  isLoading?: boolean
}

const props = withDefaults(defineProps<Props>(), {
  isLoading: false,
})

const invoiceStore = useInvoiceStore()

// Minor units, straight off the challan's own figures.
function field(key: string): number {
  const value = (invoiceStore.newInvoice as unknown as Record<string, number | null>)[key]
  return typeof value === 'number' ? value : 0
}

// Section C: what the trip costs before the settlement is settled in.
const lorryHireAmount = computed(() => field('tr_lorry_hire_amount'))

// The money the settlement adds up to: the advance plus the net amount
// payable — never less than the advance alone — the same figure the Total
// Amount column shows on the challans list.
const totalAmount = computed(() =>
  Math.max(field('tr_advance_amount') + field('tr_net_amount_payable'), field('tr_advance_amount')),
)
</script>
