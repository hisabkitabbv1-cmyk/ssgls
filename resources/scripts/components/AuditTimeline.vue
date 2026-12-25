<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { client } from '@/scripts/api/client'
import BaseButton from '@/scripts/components/base/BaseButton.vue'
import BaseCard from '@/scripts/components/base/BaseCard.vue'
import BaseFormatMoney from '@/scripts/components/base/BaseFormatMoney.vue'
import type { CurrencyConfig } from '@/scripts/utils/format-money'

interface AuditChange {
  path: string
  field: string
  label: string
  kind: 'text' | 'money' | 'date' | 'boolean'
  from: unknown
  to: unknown
  currency?: CurrencyConfig | null
}
interface AuditEvent {
  id: number
  action: string
  actor: { type: string; id: number | null; name: string | null }
  source: string
  occurred_at: string
  changes: AuditChange[]
  metadata: Record<string, unknown>
}

const props = defineProps<{ endpoint: string }>()
const { t, te } = useI18n()
const events = ref<AuditEvent[]>([])
const nextCursor = ref<string | null>(null)
const loading = ref(false)
const failed = ref(false)
const expanded = ref(new Set<number>())

function humanize(value: string): string {
  const part = value.split('.').pop() || value
  return part.replaceAll('_', ' ').replace(/\b\w/g, letter => letter.toUpperCase())
}
function translated(key: string, fallback: string): string {
  return te(key) ? t(key) : humanize(fallback)
}
function displayValue(change: AuditChange, value: unknown): string {
  if (value === null || value === undefined || value === '') return t('audit.no_value')
  if (change.kind === 'boolean') return value ? t('general.yes') : t('general.no')
  if (change.kind === 'date') {
    const date = new Date(String(value))
    if (!Number.isNaN(date.getTime())) return new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' }).format(date)
  }
  if (Array.isArray(value)) return value.join(', ')
  if (typeof value === 'object') return JSON.stringify(value)
  return String(value)
}
function formatTime(value: string): string {
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium', timeStyle: 'short',
  }).format(date)
}
function visibleChanges(event: AuditEvent): AuditChange[] {
  return expanded.value.has(event.id) ? event.changes : event.changes.slice(0, 6)
}
function toggleExpanded(id: number): void {
  const next = new Set(expanded.value)
  if (next.has(id)) next.delete(id)
  else next.add(id)
  expanded.value = next
}
async function load(reset = true): Promise<void> {
  if (loading.value) return
  loading.value = true
  failed.value = false
  try {
    const response = await client.get(props.endpoint, {
      params: { per_page: 20, ...(reset || !nextCursor.value ? {} : { cursor: nextCursor.value }) },
    })
    events.value = reset ? response.data.data : [...events.value, ...response.data.data]
    nextCursor.value = response.data.next_cursor
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}
watch(() => props.endpoint, () => {
  expanded.value = new Set()
  load()
}, { immediate: true })
</script>


<template>
  <BaseCard class="mt-6">
    <div class="mb-5">
      <h2 class="text-lg font-semibold text-heading">{{ t('audit.title') }}</h2>
      <p class="mt-1 text-sm text-muted">{{ t('audit.description') }}</p>
    </div>
    <div v-if="failed" class="rounded-md bg-alert-error-bg p-4 text-sm text-alert-error-text" role="alert">
      {{ t('audit.load_error') }}
      <button type="button" class="ml-2 font-semibold underline" @click="load(events.length === 0)">
        {{ t('audit.retry') }}
      </button>
    </div>
    <p v-else-if="!loading && events.length === 0" class="py-4 text-sm text-muted">{{ t('audit.empty') }}</p>
    <ol v-else class="divide-y divide-line-light">
      <li v-for="event in events" :key="event.id" class="py-4 first:pt-0 last:pb-0">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
          <div>
            <h3 class="font-medium text-heading">{{ translated(`audit.actions.${event.action}`, event.action) }}</h3>
            <p class="mt-1 text-xs text-muted">
              {{ t('audit.actor_line', {
                actor: event.actor.name || t('audit.system_actor'),
                source: translated(`audit.sources.${event.source}`, event.source),
              }) }}
            </p>
            <p v-if="event.metadata?.file_name" class="mt-1 break-all text-xs text-muted">{{ event.metadata.file_name }}</p>
            <p v-if="event.metadata?.rejection_reason" class="mt-1 text-xs text-status-red">
              {{ t('audit.rejection_reason') }}: {{ event.metadata.rejection_reason }}
            </p>
          </div>
          <time class="shrink-0 text-xs text-muted" :datetime="event.occurred_at">{{ formatTime(event.occurred_at) }}</time>
        </div>
        <ul v-if="event.changes.length" class="mt-3 space-y-2 rounded-md bg-surface-secondary p-3 text-sm">
          <li v-for="change in visibleChanges(event)" :key="change.path" class="grid gap-1 md:grid-cols-[minmax(10rem,1fr)_2fr]">
            <span class="text-muted">{{ translated(change.label, change.path) }}</span>
            <span class="min-w-0 break-words text-body">
              <BaseFormatMoney v-if="change.kind === 'money' && change.from !== null" :amount="Number(change.from)" :currency="change.currency" />
              <span v-else>{{ displayValue(change, change.from) }}</span>
              <span class="mx-2 text-subtle" aria-hidden="true">→</span>
              <BaseFormatMoney v-if="change.kind === 'money' && change.to !== null" :amount="Number(change.to)" :currency="change.currency" />
              <strong v-else class="font-medium">{{ displayValue(change, change.to) }}</strong>
            </span>
          </li>
        </ul>
        <button
          v-if="event.changes.length > 6"
          type="button"
          class="mt-2 text-xs font-medium text-primary-600 hover:text-primary-700"
          :aria-expanded="expanded.has(event.id)"
          @click="toggleExpanded(event.id)"
        >
          {{ expanded.has(event.id) ? t('audit.show_less') : t('audit.show_all', { count: event.changes.length }) }}
        </button>
      </li>
    </ol>
    <div v-if="loading" class="py-4 text-center text-sm text-muted" aria-live="polite">{{ t('general.loading') }}</div>
    <div v-if="nextCursor && !loading" class="mt-5 text-center">
      <BaseButton variant="secondary" @click="load(false)">{{ t('audit.load_more') }}</BaseButton>
    </div>
  </BaseCard>
</template>
