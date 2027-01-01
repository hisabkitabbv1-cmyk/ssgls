<template>
  <BaseCard class="mt-4">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
      <div>
        <h2 class="font-semibold text-section text-heading">Finance Actions</h2>
        <p class="mt-1 text-xs text-muted">
          {{ unbilledCount > 0 ? `${unbilledCount} unbilled LR${unbilledCount === 1 ? '' : 's'} remaining on this Trip.` : 'All LRs on this Trip have Invoice Receipts.' }}
          <span v-if="lrNumber"> · Selected: {{ lrNumber }}</span>
        </p>
      </div>
      <div class="flex flex-wrap gap-2">
        <BaseButton variant="white" size="sm" :disabled="!canCreateInvoice" @click="emit('createInvoice')">
          Create Invoice Receipt
        </BaseButton>
        <BaseButton variant="white" size="sm" :disabled="!canEditLorry" @click="emit('editLorry')">
          Edit Lorry Receipt
        </BaseButton>
        <BaseButton variant="white" size="sm" :disabled="!canEditLr" @click="emit('editLr')">
          Edit LR
        </BaseButton>
      </div>
    </div>
  </BaseCard>
</template>

<script setup lang="ts">
defineProps<{
  lrNumber: string | null
  unbilledCount: number
  canCreateInvoice: boolean
  canEditLorry: boolean
  canEditLr: boolean
}>()

const emit = defineEmits<{
  createInvoice: []
  editLorry: []
  editLr: []
}>()
</script>
