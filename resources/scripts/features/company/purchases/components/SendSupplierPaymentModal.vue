<template>
  <!-- Hisabkitabb feature v1 changes — the supplier payment's receipt email,
       the mirror of the sales SendPaymentModal with the supplier standing in
       for the customer. -->
  <BaseModal
    :show="modalActive"
    closable
    @close="closeModal"
    @open="setInitialData"
  >
    <template #header>
      {{ modalTitle }}
    </template>
    <form v-if="!isPreview" action="">
      <div class="px-8 py-8 sm:p-6">
        <BaseInputGrid layout="one-column" class="col-span-7">
          <BaseInputGroup
            :label="$t('general.from')"
            required
            :error="v$.from.$error && v$.from.$errors[0].$message"
          >
            <BaseInput
              v-model="mailForm.from"
              type="text"
              :invalid="v$.from.$error"
              @input="v$.from.$touch()"
            />
          </BaseInputGroup>
          <BaseInputGroup
            :label="$t('general.to')"
            required
            :error="v$.to.$error && v$.to.$errors[0].$message"
          >
            <BaseInput
              v-model="mailForm.to"
              type="text"
              :invalid="v$.to.$error"
              @input="v$.to.$touch()"
            />
          </BaseInputGroup>
          <BaseInputGroup
            :label="$t('general.cc')"
            :error="v$.cc && v$.cc.$error && v$.cc.$errors[0].$message"
          >
            <BaseInput
              v-model="mailForm.cc"
              type="email"
              :invalid="v$.cc && v$.cc.$error"
              placeholder="Optional: CC recipient"
              @input="v$.cc && v$.cc.$touch()"
            />
          </BaseInputGroup>
          <BaseInputGroup
            :label="$t('general.bcc')"
            :error="v$.bcc && v$.bcc.$error && v$.bcc.$errors[0].$message"
          >
            <BaseInput
              v-model="mailForm.bcc"
              type="email"
              :invalid="v$.bcc && v$.bcc.$error"
              placeholder="Optional: BCC recipient"
              @input="v$.bcc && v$.bcc.$touch()"
            />
          </BaseInputGroup>
          <BaseInputGroup
            :error="v$.subject.$error && v$.subject.$errors[0].$message"
            :label="$t('general.subject')"
            required
          >
            <BaseInput
              v-model="mailForm.subject"
              type="text"
              :invalid="v$.subject.$error"
              @input="v$.subject.$touch()"
            />
          </BaseInputGroup>
          <BaseInputGroup
            :label="$t('general.body')"
            :error="v$.body.$error && v$.body.$errors[0].$message"
            required
          >
            <BaseCustomInput
              v-model="mailForm.body"
              :fields="['company', 'payment']"
            />
          </BaseInputGroup>
        </BaseInputGrid>
      </div>
      <div
        class="z-0 flex justify-end p-4 border-t border-line-default border-solid"
      >
        <BaseButton
          class="me-3"
          variant="primary-outline"
          type="button"
          @click="closeModal"
        >
          {{ $t('general.cancel') }}
        </BaseButton>
        <BaseButton
          :loading="isLoading"
          :disabled="isLoading"
          variant="primary"
          type="button"
          class="me-3"
          @click="sendData"
        >
          <template #left="slotProps">
            <BaseIcon
              v-if="!isLoading"
              :class="slotProps.class"
              name="PhotoIcon"
            />
          </template>
          {{ $t('general.preview') }}
        </BaseButton>
      </div>
    </form>
    <div v-else>
      <div class="my-6 mx-4 border border-line-default relative">
        <BaseButton
          class="absolute top-4 end-4"
          :disabled="isLoading"
          variant="primary-outline"
          @click="cancelPreview"
        >
          <BaseIcon name="PencilIcon" class="h-5 me-2" />
          {{ $t('general.edit') }}
        </BaseButton>

        <iframe
          :src="templateUrl"
          :title="$t('general.email_preview')"
          class="w-full h-[520px]"
          @load="isLoading = false"
        ></iframe>
      </div>
      <div class="flex justify-end p-4">
        <BaseButton
          :loading="isLoading"
          :disabled="isLoading"
          variant="primary"
          @click="sendData"
        >
          <template #left="slotProps">
            <BaseIcon
              v-if="!isLoading"
              :class="slotProps.class"
              name="PaperAirplaneIcon"
            />
          </template>
          {{ $t('payments.send_payment') }}
        </BaseButton>
      </div>
    </div>
  </BaseModal>
</template>

<script setup lang="ts">
import { ref, computed, reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import { required, email, helpers } from '@vuelidate/validators'
import { useVuelidate } from '@vuelidate/core'
import { useModalStore } from '@/scripts/stores/modal.store'
import { useCompanyStore } from '@/scripts/stores/company.store'
import { useNotificationStore } from '@/scripts/stores/notification.store'
import { purchaseService } from '@/scripts/api/services/purchase.service'
import { emailPreviewUrl } from '@/scripts/utils/email-preview'

const modalStore = useModalStore()
const companyStore = useCompanyStore()
const notificationStore = useNotificationStore()

const { t } = useI18n()
const isLoading = ref(false)
const templateUrl = ref<string>('')
const isPreview = ref(false)

const mailForm = reactive({
  id: null as number | null,
  from: null as string | null,
  to: null as string | null,
  cc: null as string | null,
  bcc: null as string | null,
  subject: t('payments.new_payment'),
  body: null as string | null,
})

const modalActive = computed(
  () => modalStore.active && modalStore.componentName === 'SendSupplierPaymentModal',
)

const modalTitle = computed(() => modalStore.title)

const modalData = computed(
  () => modalStore.data as Record<string, unknown> | null,
)

const rules = {
  from: {
    required: helpers.withMessage(t('validation.required'), required),
    email: helpers.withMessage(t('validation.email_incorrect'), email),
  },
  to: {
    required: helpers.withMessage(t('validation.required'), required),
    email: helpers.withMessage(t('validation.email_incorrect'), email),
  },
  cc: {
    email: helpers.withMessage(t('validation.email_incorrect'), email),
  },
  bcc: {
    email: helpers.withMessage(t('validation.email_incorrect'), email),
  },
  subject: {
    required: helpers.withMessage(t('validation.required'), required),
  },
  body: {
    required: helpers.withMessage(t('validation.required'), required),
  },
}

const v$ = useVuelidate(rules, mailForm)

function cancelPreview() {
  isPreview.value = false
}

async function setInitialData() {
  const admin = await companyStore.fetchBasicMailConfig()
  mailForm.id = modalStore.id as number

  if (admin.from_mail) {
    mailForm.from = admin.from_mail as string
  }

  if (modalData.value) {
    const supplier = modalData.value.supplier as
      | Record<string, string>
      | undefined
    if (supplier) {
      mailForm.to = supplier.email
    }
  }

  mailForm.body = companyStore.selectedCompanySettings.payment_mail_body
  mailForm.subject = t('payments.new_payment')
}

async function sendData() {
  v$.value.$touch()
  if (v$.value.$invalid) {
    return true
  }

  try {
    isLoading.value = true

    if (!isPreview.value) {
      const previewResponse = await purchaseService.sendSupplierPaymentEmailPreview(
        mailForm.id as number,
        mailForm as unknown as Record<string, unknown>,
      )
      isLoading.value = false

      isPreview.value = true
      templateUrl.value = emailPreviewUrl(previewResponse)

      return
    }

    await purchaseService.sendSupplierPaymentEmail(
      mailForm.id as number,
      mailForm as unknown as Record<string, unknown>,
    )

    isLoading.value = false

    notificationStore.showNotification({
      type: 'success',
      message: 'payments.payment_sent_successfully',
    })

    if (modalStore.refreshData) {
      modalStore.refreshData()
    }

    closeModal()
  } catch (error) {
    console.error(error)
    isLoading.value = false
    notificationStore.showNotification({
      type: 'error',
      message: 'payments.something_went_wrong',
    })
  }
}

function closeModal() {
  modalStore.closeModal()

  setTimeout(() => {
    v$.value.$reset()
    isPreview.value = false
    templateUrl.value = ''
  }, 300)
}
</script>
