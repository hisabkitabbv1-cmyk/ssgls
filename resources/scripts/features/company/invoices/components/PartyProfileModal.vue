<script setup lang="ts">
// HisabKitab feature — compact create/edit modal for the Lorry Receipt's
// Owner / Driver / Broker party profiles. The profile is (or becomes) a
// real customer on the backend; this form carries only the chosen type's
// card fields and fills them straight back into the challan on save.
import { computed, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useModalStore } from '../../../../stores/modal.store'
import { useNotificationStore } from '../../../../stores/notification.store'
import { client } from '@/scripts/api/client'
import { API } from '@/scripts/api/endpoints'
import { useInvoiceStore } from '../store'

interface PartyProfile {
  id: number
  type: string
  name: string
  customer_id?: number
  address?: string | null
  phone?: string | null
  pan_number?: string | null
  bank_account_no?: string | null
  licence_no?: string | null
  licence_date?: string | null
  rto_address?: string | null
  valid_up_to?: string | null
  advice_date?: string | null
}

type PartyKind = 'owner' | 'driver' | 'broker'

const modalStore = useModalStore()
const notificationStore = useNotificationStore()
const invoiceStore = useInvoiceStore()
const { t } = useI18n()

const isSaving = ref(false)
const isEdit = ref(false)

const form = reactive<{
  name: string
  phone: string
  address: string
  pan_number: string
  bank_account_no: string
  licence_no: string
  licence_date: string
  valid_up_to: string
  rto_address: string
  advice_date: string
  customer_id: number | null
}>({
  name: '',
  phone: '',
  address: '',
  pan_number: '',
  bank_account_no: '',
  licence_no: '',
  licence_date: '',
  valid_up_to: '',
  rto_address: '',
  advice_date: '',
  customer_id: null,
})

const modalActive = computed<boolean>(
  () => modalStore.active && modalStore.componentName === 'PartyProfileModal',
)

const kind = computed<PartyKind>(() => {
  const value = String((modalStore.data as { type?: string } | null)?.type ?? 'owner')

  return value === 'driver' || value === 'broker' ? value : 'owner'
})

// The Driver card carries no phone by design.
const isDriver = computed(() => kind.value === 'driver')

watch(modalActive, (open) => {
  if (open) {
    hydrate()
  }
})

function hydrate(): void {
  isEdit.value = modalStore.isEdit

  const data = (modalStore.data as { profile?: PartyProfile; name?: string } | null) ?? {}
  const profile = data.profile

  form.name = profile?.name ?? data.name ?? ''
  form.phone = profile?.phone ?? ''
  form.address = profile?.address ?? ''
  form.pan_number = profile?.pan_number ?? ''
  form.bank_account_no = profile?.bank_account_no ?? ''
  form.licence_no = profile?.licence_no ?? ''
  form.licence_date = profile?.licence_date ?? ''
  form.valid_up_to = profile?.valid_up_to ?? ''
  form.rto_address = profile?.rto_address ?? ''
  form.advice_date = profile?.advice_date ?? ''
  form.customer_id = profile?.customer_id ?? null
}

function payload(): Record<string, unknown> {
  return {
    type: kind.value,
    name: form.name.trim(),
    phone: form.phone || null,
    address: form.address || null,
    pan_number: form.pan_number || null,
    bank_account_no: form.bank_account_no || null,
    licence_no: form.licence_no || null,
    licence_date: form.licence_date || null,
    valid_up_to: form.valid_up_to || null,
    rto_address: form.rto_address || null,
    advice_date: form.advice_date || null,
    customer_id: form.customer_id,
  }
}

async function submitProfile(): Promise<void> {
  if (!form.name.trim()) {
    notificationStore.showNotification({
      type: 'error',
      message: t('validation.required'),
    })

    return
  }

  isSaving.value = true

  try {
    const { data } = isEdit.value
      ? await client.put(`${API.LORRY_PARTY_PROFILES}/${modalStore.id}`, payload())
      : await client.post(API.LORRY_PARTY_PROFILES, payload())

    const profile = (data?.data ?? null) as PartyProfile | null

    modalStore.refreshData?.(profile)
    modalStore.closeModal()

    notificationStore.showNotification({
      type: 'success',
      message: isEdit.value
        ? t('lorry_receipts.profile_updated_message')
        : t('lorry_receipts.profile_created_message'),
    })
  } finally {
    isSaving.value = false
  }
}

function closeModal(): void {
  modalStore.closeModal()
}
</script>

<template>
  <BaseModal :show="modalActive" closable @close="closeModal">
    <template #header>
      {{ modalStore.title }}
    </template>

    <form action="" @submit.prevent="submitProfile">
      <div class="px-6 pb-3 max-h-[calc(80vh-8rem)] overflow-y-auto">
        <BaseInputGrid>
          <BaseInputGroup :label="$t('lorry_receipts.profile_name')" required>
            <BaseInput v-model.trim="form.name" type="text" name="name" />
          </BaseInputGroup>

          <BaseInputGroup v-if="!isDriver" :label="$t('lorry_receipts.profile_phone')">
            <BaseInput v-model.trim="form.phone" type="text" name="phone" />
          </BaseInputGroup>

          <BaseInputGroup :label="$t('lorry_receipts.profile_address')">
            <BaseTextarea v-model.trim="form.address" :rows="2" name="address" />
          </BaseInputGroup>

          <BaseInputGroup v-if="!isDriver" :label="$t('lorry_receipts.profile_pan_no')">
            <BaseInput v-model.trim="form.pan_number" type="text" name="pan_number" />
          </BaseInputGroup>

          <BaseInputGroup
            v-if="!isDriver"
            :label="$t('lorry_receipts.profile_bank_account_no')"
          >
            <BaseInput
              v-model.trim="form.bank_account_no"
              type="text"
              name="bank_account_no"
            />
          </BaseInputGroup>

          <BaseInputGroup v-if="isDriver" :label="$t('lorry_receipts.profile_licence_no')">
            <BaseInput v-model.trim="form.licence_no" type="text" name="licence_no" />
          </BaseInputGroup>

          <BaseInputGroup v-if="isDriver" :label="$t('lorry_receipts.profile_licence_date')">
            <BaseDatePicker
              v-model="form.licence_date"
              :calendar-button="true"
              calendar-button-icon="calendar"
            />
          </BaseInputGroup>

          <BaseInputGroup v-if="isDriver" :label="$t('lorry_receipts.profile_valid_up_to')">
            <BaseDatePicker
              v-model="form.valid_up_to"
              :calendar-button="true"
              calendar-button-icon="calendar"
            />
          </BaseInputGroup>

          <BaseInputGroup v-if="isDriver" :label="$t('lorry_receipts.profile_rto_address')">
            <BaseTextarea v-model.trim="form.rto_address" :rows="2" name="rto_address" />
          </BaseInputGroup>

          <BaseInputGroup
            v-if="kind === 'broker'"
            :label="$t('lorry_receipts.profile_advice_date')"
          >
            <BaseDatePicker
              v-model="form.advice_date"
              :calendar-button="true"
              calendar-button-icon="calendar"
            />
          </BaseInputGroup>
        </BaseInputGrid>
      </div>

      <div class="z-0 flex justify-end p-4 border-t border-line-default border-solid">
        <BaseButton class="me-3 text-sm" type="button" variant="primary-outline" @click="closeModal">
          {{ $t('general.cancel') }}
        </BaseButton>

        <BaseButton :loading="isSaving" variant="primary" type="submit">
          <template #left="slotProps">
            <BaseIcon v-if="!isSaving" name="ArrowDownOnSquareIcon" :class="slotProps.class" />
          </template>
          {{ $t('general.save') }}
        </BaseButton>
      </div>
    </form>
  </BaseModal>
</template>

