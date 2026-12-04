<script setup lang="ts">
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useNotificationStore } from '@/scripts/stores/notification.store'

interface ContactRecord {
  tel?: string[]
  name?: string[]
}

interface ContactsManager {
  select: (
    properties: string[],
    options?: { multiple?: boolean }
  ) => Promise<ContactRecord[]>
}

const props = withDefaults(
  defineProps<{
    disabled?: boolean
  }>(),
  {
    disabled: false,
  }
)

const emit = defineEmits<{
  (e: 'select', phone: string): void
}>()

const { t } = useI18n()
const notificationStore = useNotificationStore()
const isPicking = ref<boolean>(false)

async function pickContact(): Promise<void> {
  if (props.disabled || isPicking.value) {
    return
  }

  const nav = navigator as Navigator & { contacts?: ContactsManager }
  if (
    typeof navigator === 'undefined' ||
    !('contacts' in navigator) ||
    typeof nav.contacts?.select !== 'function'
  ) {
    notificationStore.showNotification({
      type: 'info',
      message: t('customers.contacts_picker_unsupported'),
    })
    return
  }

  isPicking.value = true
  try {
    const contacts = await nav.contacts.select(['tel', 'name'], {
      multiple: false,
    })
    if (!contacts?.length) {
      return
    }

    const rawPhone = contacts[0]?.tel?.find(
      (entry) => typeof entry === 'string' && entry.trim().length > 0
    )

    if (!rawPhone) {
      notificationStore.showNotification({
        type: 'error',
        message: t('customers.contact_no_phone'),
      })
      return
    }

    emit('select', rawPhone.replace(/\s+/g, ' ').trim())
  } catch (error: unknown) {
    if ((error as { name?: string })?.name === 'AbortError') {
      return
    }

    notificationStore.showNotification({
      type: 'error',
      message: t('customers.contacts_picker_failed'),
    })
  } finally {
    isPicking.value = false
  }
}
</script>

<template>
  <button
    type="button"
    :disabled="disabled || isPicking"
    :title="$t('customers.pick_from_contacts')"
    :aria-label="$t('customers.pick_from_contacts')"
    class="flex items-center justify-center w-6 h-6 -me-1 rounded-md text-subtle hover:text-primary-600 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-focus transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
    @click="pickContact"
  >
    <BaseIcon name="IdentificationIcon" class="w-4 h-4" />
  </button>
</template>
