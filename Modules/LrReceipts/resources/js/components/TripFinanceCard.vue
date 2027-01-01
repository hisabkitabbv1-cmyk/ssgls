<template>
  <button
    type="button"
    class="w-full border-t border-line-light px-4 py-4 text-left transition-colors"
    :class="active ? 'bg-primary-50' : 'hover:bg-hover'"
    :aria-pressed="active"
    @click="emit('select')"
  >
    <div class="mb-3 flex items-center justify-between gap-3">
      <span class="text-sm font-semibold text-heading">Finance</span>
      <BaseIcon name="ChevronRightIcon" class="size-4 text-subtle" />
    </div>
    <dl class="grid grid-cols-2 gap-x-4 gap-y-3">
      <div v-if="finance.permissions.supplier">
        <dt class="text-xs text-muted">Supplier Payment</dt>
        <dd class="mt-0.5 text-xs font-medium text-heading">{{ supplierPayment }}</dd>
      </div>
      <div v-if="finance.permissions.revenue">
        <dt class="text-xs text-muted">Invoice Receipt</dt>
        <dd class="mt-0.5 text-xs font-medium text-heading">{{ money(invoiceReceiptTotal) }}</dd>
      </div>
      <div v-if="finance.permissions.revenue">
        <dt class="text-xs text-muted">Payment Received</dt>
        <dd class="mt-0.5 text-xs font-medium text-heading">{{ money(paymentReceived) }}</dd>
      </div>
      <div v-if="finance.profit_loss">
        <dt class="text-xs text-muted">Profit &amp; Loss</dt>
        <dd
          class="mt-0.5 text-xs font-semibold"
          :class="finance.profit_loss.contribution === null ? 'text-muted' : (finance.profit_loss.contribution < 0 ? 'text-status-red' : 'text-status-green')"
        >
          {{ finance.profit_loss.contribution === null ? '—' : money(finance.profit_loss.contribution) }}
        </dd>
      </div>
    </dl>
  </button>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { TripFinance } from '../types/transport'

const props = defineProps<{ finance: TripFinance, active: boolean }>()
const emit = defineEmits<{ select: [] }>()

const invoiceReceiptTotal = computed(() => props.finance.invoice_receipts.reduce((sum, invoice) => sum + invoice.total_amount, 0))
const paymentReceived = computed(() => props.finance.customer_payments.reduce((sum, payment) => sum + payment.amount, 0))
const supplierPayment = computed(() => props.finance.supplier ? money(props.finance.supplier.total) : '—')

function money(amount: number): string {
  return `₹${(amount / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`
}
</script>
