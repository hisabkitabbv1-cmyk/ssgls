<template>
  <div class="fixed inset-0 z-50 flex justify-end bg-black/30">
    <section class="h-full w-full max-w-2xl overflow-y-auto bg-surface shadow-xl" aria-label="LR workspace">
      <header class="sticky top-0 z-10 flex items-center justify-between border-b border-line-default bg-surface px-5 py-4">
        <div><p class="text-xs uppercase text-subtle">{{ detail?.card.status }}</p><h2 class="text-xl font-semibold text-heading">{{ detail?.card.number || $t('lr_dispatch.loading') }}</h2><p v-if="detail" class="text-sm text-muted">{{ detail.card.from || '-' }} → {{ detail.card.to || '-' }}</p></div>
        <button type="button" class="rounded p-2 text-muted hover:bg-hover" :aria-label="$t('general.close')" @click="$emit('close')"><BaseIcon name="XMarkIcon" class="size-6" /></button>
      </header>
      <p v-if="error" class="m-4 rounded bg-alert-error-bg p-3 text-sm text-alert-error-text">{{ error }}</p>
      <template v-if="detail">
        <nav class="flex gap-1 overflow-x-auto border-b border-line-default px-4 pt-3">
          <button v-for="item in tabs" :key="item" type="button" class="border-b-2 px-3 py-2 text-sm font-medium" :class="tab === item ? 'border-primary-500 text-primary-600' : 'border-transparent text-muted'" @click="tab = item">{{ $t(`lr_dispatch.tabs.${item}`) }}</button>
        </nav>
        <div v-if="tab === 'overview'" class="space-y-5 p-5">
          <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <div v-for="metric in metrics" :key="metric.label" class="rounded-lg border border-line-default p-3"><p class="text-xs text-subtle">{{ $t(`lr_dispatch.${metric.label}`) }}</p><p class="mt-1 font-semibold" :class="metric.danger ? 'text-danger' : 'text-heading'">{{ money(metric.value, currency) }}</p></div>
          </div>
          <div class="rounded-lg border border-line-default p-4">
            <h3 class="font-semibold text-heading">{{ $t('lr_dispatch.next_action') }}</h3><p class="mt-1 text-sm text-muted">{{ $t(`lr_dispatch.actions.${detail.card.next_action}`) }}</p>
            <router-link v-if="actionLink" :to="actionLink" class="mt-3 inline-flex rounded-md bg-btn-primary px-3 py-2 text-sm font-medium text-white">{{ $t('lr_dispatch.open_next_action') }}</router-link>
            <label v-if="capabilities.manage_pod" class="mt-3 inline-flex cursor-pointer rounded-md bg-btn-primary px-3 py-2 text-sm font-medium text-white">{{ $t('lr_dispatch.upload_pod') }}<input type="file" class="hidden" accept="image/*,.pdf" @change="upload" /></label>
          </div>
          <div class="flex flex-wrap gap-2"><router-link v-if="detail.card.links.related" :to="detail.card.links.related" class="rounded-md border border-line-default px-3 py-2 text-sm text-body">{{ $t('lr_dispatch.related_documents') }}</router-link><router-link v-if="detail.card.links.edit_lr" :to="detail.card.links.edit_lr" class="rounded-md border border-line-default px-3 py-2 text-sm text-body">{{ $t('lr_dispatch.edit_lr') }}</router-link></div>
        </div>
        <div v-else-if="tab === 'documents'" class="space-y-5 p-5">
          <section><h3 class="font-semibold text-heading">{{ $t('lr_dispatch.invoice_receipts') }}</h3><component :is="capabilities.view_invoice_receipts ? 'router-link' : 'div'" v-for="receipt in detail.chain.invoice_receipts" :key="receipt.id" :to="`/admin/invoice-receipts/${receipt.id}/view`" class="mt-2 flex justify-between rounded border border-line-default p-3 text-sm"><span>{{ receipt.number }} · {{ receipt.customer }}</span><span v-if="capabilities.view_revenue">{{ money(receipt.due_amount, currency) }}</span></component><p v-if="!detail.chain.invoice_receipts.length" class="mt-2 text-sm text-muted">{{ $t('lr_dispatch.not_invoiced') }}</p></section>
          <section><h3 class="font-semibold text-heading">{{ $t('lr_dispatch.lorry_receipts') }}</h3><component :is="capabilities.view_lorry_receipts ? 'router-link' : 'div'" v-for="lorry in detail.chain.lorry_receipts" :key="lorry.id" :to="`/admin/lorry-receipts/${lorry.id}/view`" class="mt-2 block rounded border border-line-default p-3 text-sm">{{ lorry.number }} · {{ lorry.lorry_no || '-' }}</component></section>
          <section><h3 class="font-semibold text-heading">{{ $t('lr_dispatch.pod') }}</h3><a v-for="file in detail.chain.pod.files" :key="file.id" :href="file.url" target="_blank" rel="noopener" class="mt-2 block rounded border border-line-default p-3 text-sm text-primary-600">{{ file.name }}</a><p v-if="!detail.chain.pod.files.length" class="mt-2 text-sm text-danger">{{ $t('lr_dispatch.flags.pod_missing') }}</p></section>
        </div>
        <div v-else-if="tab === 'timeline'" class="p-5">
          <ol class="border-l border-line-default pl-5"><li v-for="event in detail.timeline" :key="event.id" class="relative mb-6"><span class="absolute -left-[1.65rem] top-1 size-2 rounded-full bg-primary-500" /><p class="font-medium text-heading">{{ event.from_status || $t('lr_dispatch.created') }} → {{ event.to_status }}</p><p class="text-sm text-muted">{{ event.changed_at }}</p><p class="text-xs text-subtle">{{ event.actor || $t('lr_dispatch.system') }} · {{ event.source }}</p></li></ol>
        </div>
        <form v-else class="space-y-4 p-5" @submit.prevent="save">
          <div><label for="lr-followup-assignee" class="mb-1 block text-sm font-medium text-body">{{ $t('lr_dispatch.assignee') }}</label><select id="lr-followup-assignee" v-model="follow.assigned_to" class="w-full rounded-md"><option :value="null">-</option><option v-for="user in detail.assignees" :key="user.id" :value="user.id">{{ user.name }}</option></select></div>
          <div><label for="lr-followup-due-date" class="mb-1 block text-sm font-medium text-body">{{ $t('lr_dispatch.due_date') }}</label><input id="lr-followup-due-date" v-model="follow.due_date" type="date" class="w-full rounded-md" /></div>
          <div><label for="lr-followup-notes" class="mb-1 block text-sm font-medium text-body">{{ $t('lr_dispatch.notes') }}</label><textarea id="lr-followup-notes" v-model="follow.notes" rows="5" maxlength="2000" class="w-full rounded-md" /></div>
          <label class="flex items-center gap-2 text-sm text-body"><input v-model="follow.resolved" type="checkbox" />{{ $t('lr_dispatch.resolved') }}</label>
          <button type="submit" class="rounded-md bg-btn-primary px-4 py-2 text-sm font-medium text-white" :disabled="saving">{{ $t('general.save') }}</button>
        </form>
      </template>
    </section>
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import type { AxiosInstance } from 'axios'
import { lrWorkspaceDetail, saveLrFollowUp, uploadLrPod } from '../api'
import { money } from '../support/format'
import type { LrWorkspaceCapabilities, LrWorkspaceDetail } from '../types/lr-dispatch'

const props = defineProps<{ lrId: number, currency: string, client: AxiosInstance, capabilities: LrWorkspaceCapabilities }>()
const emit = defineEmits<{ close: [], refresh: [] }>()
const { t } = useI18n()
const detail = ref<LrWorkspaceDetail | null>(null)
const tab = ref('overview')
const tabs = computed(() => props.capabilities.manage_dispatch ? ['overview', 'documents', 'timeline', 'followup'] : ['overview', 'documents', 'timeline'])
const error = ref('')
const saving = ref(false)
const follow = reactive<{ assigned_to: number | null, due_date: string | null, notes: string | null, resolved: boolean }>({ assigned_to: null, due_date: null, notes: null, resolved: false })
const metrics = computed(() => detail.value && props.capabilities.view_financials ? [
  { label: 'recognized_revenue', value: detail.value.card.recognized_revenue },
  { label: 'customer_due', value: detail.value.card.customer_due, danger: (detail.value.card.customer_due ?? 0) > 0 },
  { label: 'owner_due', value: detail.value.card.owner_due, danger: (detail.value.card.owner_due ?? 0) > 0 },
  { label: 'owner_cost', value: detail.value.card.owner_cost },
  { label: 'contribution', value: detail.value.card.contribution, danger: (detail.value.card.contribution ?? 0) < 0 },
  { label: 'unbilled_forecast', value: detail.value.card.unbilled_forecast },
] : [])
const actionLink = computed(() => {
  const card = detail.value?.card
  if (!card) return null
  return ({ assign_lorry: card.links.create_lorry, create_receipt: card.links.create_receipt, customer_payment: card.links.customer_payment || card.links.receipt, review_owner_bill: card.links.owner_bill || card.links.related, owner_payment: card.links.owner_payment || card.links.owner_bill || card.links.related, view_chain: card.links.related } as Record<string, string | undefined>)[card.next_action] || null
})

async function load(): Promise<void> {
  detail.value = null
  error.value = ''
  tab.value = 'overview'
  try {
    detail.value = (await lrWorkspaceDetail(props.client, props.lrId)).data
    Object.assign(follow, { assigned_to: detail.value.follow_up?.assigned_to ?? null, due_date: detail.value.follow_up?.due_date ?? null, notes: detail.value.follow_up?.notes ?? null, resolved: !!detail.value.follow_up?.resolved_at })
  } catch { error.value = t('lr_dispatch.detail_error') }
}
async function save(): Promise<void> {
  saving.value = true
  try { await saveLrFollowUp(props.client, props.lrId, follow); emit('refresh'); await load() }
  catch { error.value = t('lr_dispatch.save_error') }
  finally { saving.value = false }
}
async function upload(event: Event): Promise<void> {
  const file = (event.target as HTMLInputElement).files?.[0]
  if (!file) return
  try { await uploadLrPod(props.client, props.lrId, file); emit('refresh'); await load() }
  catch { error.value = t('lr_dispatch.upload_error') }
}
watch(() => props.lrId, load, { immediate: true })
</script>
