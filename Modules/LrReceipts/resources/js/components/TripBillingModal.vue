<template>
  <BaseModal :show="show" size="lg" closable @close="emit('close')">
    <template #header>Create Invoice Receipt</template>
    <div class="space-y-4 p-6">
      <p class="text-sm text-muted">
        Select the billing party and remaining unbilled LRs for this Invoice Receipt. You will enter the rate manually on the next screen.
      </p>

      <div>
        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-subtle">Billing Party</p>
        <div class="grid gap-2 md:grid-cols-2">
          <button
            v-for="party in partyOptions"
            :key="party.customerId"
            type="button"
            class="flex items-start justify-between rounded-lg border px-3 py-2.5 text-left transition-colors"
            :class="selectedCustomerId === party.customerId
              ? 'border-primary-500 bg-primary-50'
              : 'border-line-default hover:bg-hover'"
            @click="selectParty(party.customerId)"
          >
            <div class="min-w-0">
              <p class="truncate text-sm font-semibold text-heading">{{ party.customerName }}</p>
              <p class="mt-0.5 text-xs text-muted">
                {{ party.roles.join(' / ') }} · {{ party.lrNumbers.length }} LR{{ party.lrNumbers.length === 1 ? '' : 's' }} ({{ party.lrNumbers.join(', ') }})
              </p>
            </div>
          </button>
        </div>
      </div>

      <div v-if="matchingLrs.length">
        <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-subtle">Unbilled LRs for Selected Party</p>
        <div class="divide-y divide-line-light rounded-lg border border-line-default">
          <label
            v-for="lr in matchingLrs"
            :key="lr.id"
            class="flex cursor-pointer items-center justify-between gap-3 px-3 py-2.5 hover:bg-hover"
          >
            <div class="flex items-center gap-3 min-w-0">
              <BaseCheckbox v-model="selectedLrIds" :value="lr.id" :aria-label="`Select LR ${lr.number}`" />
              <div class="min-w-0">
                <p class="text-sm font-medium text-heading">LR #{{ lr.number }}</p>
                <p class="truncate text-xs text-muted">{{ lr.from || '-' }} → {{ lr.to || '-' }}</p>
              </div>
            </div>
            <span class="shrink-0 text-xs text-subtle">
              {{ lr.tr_gst_payable_by ? `GST: ${lr.tr_gst_payable_by}` : 'Consignor / Consignee' }}
            </span>
          </label>
        </div>
      </div>

      <p v-if="error" class="rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>

      <div class="flex justify-end gap-2">
        <BaseButton type="button" variant="primary-outline" @click="emit('close')">Cancel</BaseButton>
        <BaseButton type="button" variant="primary" :disabled="!selectedCustomerId || !selectedLrIds.length" @click="proceed">
          Continue
        </BaseButton>
      </div>
    </div>
  </BaseModal>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import type { TripFinance } from '../types/transport'

type UnbilledLr = NonNullable<TripFinance['unbilled_lrs']>[number]

const props = defineProps<{
  show: boolean
  unbilledLrs: UnbilledLr[]
}>()

const emit = defineEmits<{
  close: []
  proceed: [payload: { customerId: number, lrIds: number[] }]
}>()

const selectedCustomerId = ref<number | null>(null)
const selectedLrIds = ref<number[]>([])
const error = ref('')

const partyOptions = computed(() => {
  const map = new Map<number, { customerId: number, customerName: string, roles: Set<string>, lrIds: Set<number>, lrNumbers: string[] }>()

  const add = (id: number | null, name: string | null, role: string, lr: UnbilledLr) => {
    if (!id) return
    const existing = map.get(id) || {
      customerId: id,
      customerName: name || `Customer #${id}`,
      roles: new Set<string>(),
      lrIds: new Set<number>(),
      lrNumbers: [],
    }
    existing.roles.add(role)
    if (!existing.lrIds.has(lr.id)) {
      existing.lrIds.add(lr.id)
      existing.lrNumbers.push(lr.number)
    }
    map.set(id, existing)
  }

  for (const lr of props.unbilledLrs) {
    if (lr.tr_gst_payable_by === 'CONSIGNOR' && lr.consignor_id) {
      add(lr.consignor_id, lr.consignor_name, 'Consignor', lr)
    } else if (lr.tr_gst_payable_by === 'CONSIGNEE' && lr.consignee_id) {
      add(lr.consignee_id, lr.consignee_name, 'Consignee', lr)
    } else {
      add(lr.consignor_id, lr.consignor_name, 'Consignor', lr)
      if (lr.consignee_id && lr.consignee_id !== lr.consignor_id) {
        add(lr.consignee_id, lr.consignee_name, 'Consignee', lr)
      }
    }
  }

  return [...map.values()].map((entry) => ({
    customerId: entry.customerId,
    customerName: entry.customerName,
    roles: [...entry.roles],
    lrIds: [...entry.lrIds],
    lrNumbers: entry.lrNumbers,
  }))
})

const matchingLrs = computed(() => {
  if (!selectedCustomerId.value) return []
  return props.unbilledLrs.filter((lr) => lr.consignor_id === selectedCustomerId.value || lr.consignee_id === selectedCustomerId.value)
})

function selectParty(customerId: number): void {
  selectedCustomerId.value = customerId
  error.value = ''
  selectedLrIds.value = matchingLrs.value.map((lr) => lr.id)
}

watch(() => props.show, (open) => {
  if (!open) return
  error.value = ''
  const first = partyOptions.value[0]
  if (first) selectParty(first.customerId)
  else {
    selectedCustomerId.value = null
    selectedLrIds.value = []
  }
})

function proceed(): void {
  if (!selectedCustomerId.value || !selectedLrIds.value.length) {
    error.value = 'Select a billing party and at least one LR.'
    return
  }
  emit('proceed', { customerId: selectedCustomerId.value, lrIds: selectedLrIds.value })
}
</script>
