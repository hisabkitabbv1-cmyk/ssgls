<template>
  <!-- Hisabkitabb feature v1 changes — Lorry Receipt (challan) fields, laid
       out like the upstream design: the customer beside the challan dates and
       number, then the party pickers and the Trip, Vehicle, Hire Particulars,
       Final Payment, Owner, Driver and Broker Details cards. Replaces
       InvoiceBasicFields in lorry mode; a challan carries no line items. -->
  <div>
    <div class="grid grid-cols-12 gap-4 mt-5 mb-6 md:gap-8">
      <!-- HisabKitab feature — the top picker is the challan's "Select Party":
           it lists the party profiles (Owner / Driver / Broker), not the
           customers, and picking one makes that party the challan's customer.
           z-indexed so its dropdown opens above the cards below. -->
      <div class="relative z-40 col-span-12 lg:col-span-6 pe-0">
        <BaseContactPicker
          :selected="selectedPartyProfile"
          :choices="partyChoices"
          :label="$t('lorry_receipts.party_picker')"
          :placeholder="$t('lorry_receipts.click_to_select')"
          :empty-text="$t('lorry_receipts.no_profiles')"
          required
          :error="v.customer_id.$error && v.customer_id.$errors[0].$message"
          :content-loading="isLoading"
          @search="partySearch = $event"
          @select="selectParty"
          @clear="clearPartySelection"
        />
      </div>

      <BaseInputGrid
        class="col-span-12 p-4 border lg:col-span-6 glass rounded-xl md:p-5 self-start"
      >
        <BaseInputGroup
          :label="$t('lorry_receipts.receipt_date')"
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
          :label="$t('lorry_receipts.receipt_number')"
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

    <!-- Select Party (Owner / Driver / Broker) -->
    <!-- HisabKitab feature — z-indexed so the pickers' dropdown panels open
         above the cards that follow them instead of behind. -->
    <BaseCard class="relative z-30 mb-4">
      <template #header>
        <h3 class="text-base font-semibold text-heading">
          {{ $t('lorry_receipts.select_party') }}
        </h3>
      </template>
      <p class="mb-4 text-sm text-muted">
        {{ $t('lorry_receipts.select_party_hint') }}
      </p>
      <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
        <BaseContactPicker
          :selected="selectedOwnerProfile"
          :choices="ownerProfileChoices"
          :label="$t('lorry_receipts.owner')"
          :placeholder="$t('lorry_receipts.click_to_select')"
          :empty-text="$t('lorry_receipts.no_profiles')"
          :content-loading="isLoading"
          :can-create="true"
          :can-edit="true"
          :create-label="$t('lorry_receipts.add_new_party')"
          :edit-label="$t('general.edit')"
          @search="ownerSearch = $event"
          @select="selectOwnerProfile"
          @clear="clearOwnerProfile"
          @create="openProfileCreateModal('owner', $event)"
          @edit="openProfileEditModal('owner')"
        />
        <BaseContactPicker
          :selected="selectedDriverProfile"
          :choices="driverProfileChoices"
          :label="$t('lorry_receipts.driver')"
          :placeholder="$t('lorry_receipts.click_to_select')"
          :empty-text="$t('lorry_receipts.no_profiles')"
          :content-loading="isLoading"
          :can-create="true"
          :can-edit="true"
          :create-label="$t('lorry_receipts.add_new_party')"
          :edit-label="$t('general.edit')"
          @search="driverSearch = $event"
          @select="selectDriverProfile"
          @clear="clearDriverProfile"
          @create="openProfileCreateModal('driver', $event)"
          @edit="openProfileEditModal('driver')"
        />
        <BaseContactPicker
          :selected="selectedBrokerProfile"
          :choices="brokerProfileChoices"
          :label="$t('lorry_receipts.broker')"
          :placeholder="$t('lorry_receipts.click_to_select')"
          :empty-text="$t('lorry_receipts.no_profiles')"
          :content-loading="isLoading"
          :can-create="true"
          :can-edit="true"
          :create-label="$t('lorry_receipts.add_new_party')"
          :edit-label="$t('general.edit')"
          @search="brokerSearch = $event"
          @select="selectBrokerProfile"
          @clear="clearBrokerProfile"
          @create="openProfileCreateModal('broker', $event)"
          @edit="openProfileEditModal('broker')"
        />
      </div>
    </BaseCard>

    <!-- Trip Details -->
    <BaseCard class="mb-4">
      <template #header>
        <h3 class="text-base font-semibold text-heading">
          {{ $t('lorry_receipts.trip_details') }}
        </h3>
      </template>
      <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
        <BaseInputGroup :label="$t('lorry_receipts.from_station')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_from_name" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.to_station')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_to_name" :content-loading="isLoading" />
        </BaseInputGroup>
        <!-- Hisabkitab feature v1 changes — the LR numbers this lorry carries.
             A number is checked as soon as a separator follows it, or when the
             field loses focus; no Enter is needed. -->
        <BaseInputGroup :label="$t('lorry_receipts.lr_number')" :content-loading="isLoading">
          <div v-if="lrTags.length" class="mb-2 flex flex-wrap gap-1.5">
            <span
              v-for="lrNumber in lrTags"
              :key="lrNumber"
              class="inline-flex items-center gap-1 rounded bg-surface-secondary px-2 py-0.5 text-sm font-medium text-heading"
            >
              {{ lrNumber }}
              <button
                type="button"
                class="text-subtle hover:text-heading"
                :aria-label="$t('lorry_receipts.remove_lr', { lr: lrNumber })"
                @click="removeLr(lrNumber)"
              >
                &times;
              </button>
            </span>
          </div>
          <BaseInput
            :model-value="lrDraft"
            :placeholder="$t('lorry_receipts.lr_number_placeholder')"
            :content-loading="isLoading"
            @update:model-value="onLrTyped"
            @blur="commitLrDraft"
          />
          <p v-if="lrError" class="mt-1 text-xs text-danger">{{ lrError }}</p>
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.no_of_packages')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_no_of_packages" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.actual_weight')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_actual_weight" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.charge_weight')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_charged_weight" :content-loading="isLoading" />
        </BaseInputGroup>
      </div>
    </BaseCard>

    <!-- Vehicle Details -->
    <BaseCard class="mb-4">
      <template #header>
        <h3 class="text-base font-semibold text-heading">
          {{ $t('lorry_receipts.vehicle_details') }}
        </h3>
      </template>
      <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
        <BaseInputGroup :label="$t('lorry_receipts.lorry_no')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_lorry_no" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.regd_at')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_regd_at" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.body_type')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_body_type" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.make')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_make" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.model')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_vehicle_model" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.colour')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_colour" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.chasis_no')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_chasis_no" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.engine_no')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_engine_no" :content-loading="isLoading" />
        </BaseInputGroup>
      </div>
    </BaseCard>

    <!-- Hire Particulars -->
    <!-- HisabKitab feature — z-indexed so the payment-mode dropdown opens
         above the Final Payment card that follows. -->
    <BaseCard class="relative z-20 mb-4">
      <template #header>
        <h3 class="text-base font-semibold text-heading">
          {{ $t('lorry_receipts.hire_particulars') }}
        </h3>
      </template>
      <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
        <BaseInputGroup
          :label="$t('lorry_receipts.paid_to')"
          :content-loading="isLoading"
        >
          <BaseInput
            v-model="invoiceStore.newInvoice.tr_paid_to"
            :placeholder="$t('lorry_receipts.paid_to_hint')"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.lorry_hire_amount')" :content-loading="isLoading">
          <BaseInput v-model="lorryHireRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.add_other_charges')" :content-loading="isLoading">
          <BaseInput v-model="otherChargesRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.advance_payment_method')" :content-loading="isLoading">
          <BaseMultiselect
            v-model="invoiceStore.newInvoice.tr_advance_payment_method_id"
            :content-loading="isLoading"
            label="name"
            value-prop="id"
            track-by="name"
            :options="paymentStore.paymentModes"
            :placeholder="$t('payments.select_payment_mode')"
            searchable
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.advance_on')" :content-loading="isLoading">
          <BaseDatePicker
            v-model="invoiceStore.newInvoice.tr_advance_on"
            :content-loading="isLoading"
            :calendar-button="true"
            calendar-button-icon="calendar"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.bank')" :content-loading="isLoading">
          <BaseInput
            v-model="invoiceStore.newInvoice.tr_advance_bank"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.advance_amount')" :content-loading="isLoading">
          <BaseInput v-model="advanceAmountRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup
          :label="$t('lorry_receipts.balance_remaining')"
          :content-loading="isLoading"
          :tooltip="$t('lorry_receipts.balance_remaining_hint')"
        >
          <BaseInput :model-value="balanceRemainingRupees" readonly :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.balance_payable_at')" :content-loading="isLoading">
          <BaseSelectInput
            v-model="invoiceStore.newInvoice.tr_balance_payable_at"
            :options="branchOptions"
            value-prop="id"
            label-key="label"
            :placeholder="$t('lorry_receipts.select_placeholder')"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.loaded_by')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_loaded_by" :content-loading="isLoading" />
        </BaseInputGroup>
      </div>
    </BaseCard>

    <!-- Final Payment Details -->
    <!-- HisabKitab feature — z-indexed so the payment-mode dropdown opens
         above the Owner Details card that follows. -->
    <BaseCard class="relative z-10 mb-4">
      <template #header>
        <h3 class="text-base font-semibold text-heading">
          {{ $t('lorry_receipts.final_payment_details') }}
        </h3>
      </template>
      <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
        <BaseInputGroup
          :label="$t('lorry_receipts.final_paid_to')"
          :content-loading="isLoading"
        >
          <BaseInput
            v-model="invoiceStore.newInvoice.tr_final_paid_to"
            :placeholder="$t('lorry_receipts.paid_to_hint')"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.add_detention_rs')" :content-loading="isLoading">
          <BaseInput v-model="detentionRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.extra_hire_amount')" :content-loading="isLoading">
          <BaseInput v-model="extraHireRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.final_other_amount')" :content-loading="isLoading">
          <BaseInput v-model="finalOtherRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.less_advance_other_branch')" :content-loading="isLoading">
          <BaseInput v-model="lessAdvanceBranchRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.less_deduction_claims')" :content-loading="isLoading">
          <BaseInput v-model="lessDeductionClaimsRupees" type="number" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.final_balance_paid_at')" :content-loading="isLoading">
          <BaseSelectInput
            v-model="invoiceStore.newInvoice.tr_final_balance_paid_at"
            :options="branchOptions"
            value-prop="id"
            label-key="label"
            :placeholder="$t('lorry_receipts.select_placeholder')"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.final_balance_on')" :content-loading="isLoading">
          <BaseDatePicker
            v-model="invoiceStore.newInvoice.tr_final_balance_on"
            :content-loading="isLoading"
            :calendar-button="true"
            calendar-button-icon="calendar"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.final_payment_method')" :content-loading="isLoading">
          <BaseMultiselect
            v-model="invoiceStore.newInvoice.tr_final_payment_method_id"
            :content-loading="isLoading"
            label="name"
            value-prop="id"
            track-by="name"
            :options="paymentStore.paymentModes"
            :placeholder="$t('payments.select_payment_mode')"
            searchable
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.final_bank')" :content-loading="isLoading">
          <BaseInput
            v-model="invoiceStore.newInvoice.tr_final_bank"
            :placeholder="$t('lorry_receipts.type_bank_name')"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
        <BaseInputGroup
          :label="$t('lorry_receipts.net_amount_payable')"
          :content-loading="isLoading"
          :tooltip="$t('lorry_receipts.net_amount_payable_hint')"
        >
          <BaseInput :model-value="netPayableRupees" readonly :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.final_amount_paid')" :content-loading="isLoading">
          <BaseInput
            v-model="finalPaidRupees"
            type="number"
            :placeholder="$t('lorry_receipts.enter_amount_paid')"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
      </div>
    </BaseCard>

    <!-- Owner Details -->
    <BaseCard class="mb-4">
      <template #header>
        <h3 class="text-base font-semibold text-heading">
          {{ $t('lorry_receipts.owner_details') }}
        </h3>
      </template>
      <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
        <BaseInputGroup :label="$t('lorry_receipts.owner_name')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_owner_name" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.owner_phone_no')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_owner_phone" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.owner_bank_account_no')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_owner_bank_account_no" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.owner_pan_no')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_owner_pan_no" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup
          :label="$t('lorry_receipts.owner_address')"
          :content-loading="isLoading"
          class="md:col-span-2 xl:col-span-3"
        >
          <BaseTextarea
            v-model="invoiceStore.newInvoice.tr_owner_address"
            :rows="2"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
      </div>
    </BaseCard>

    <!-- Driver Details -->
    <BaseCard class="mb-4">
      <template #header>
        <h3 class="text-base font-semibold text-heading">
          {{ $t('lorry_receipts.driver_details') }}
        </h3>
      </template>
      <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
        <BaseInputGroup :label="$t('lorry_receipts.driver_name')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_driver_name" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.driver_licence_no')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_driver_licence_no" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.driver_licence_date')" :content-loading="isLoading">
          <BaseDatePicker
            v-model="invoiceStore.newInvoice.tr_driver_licence_date"
            :content-loading="isLoading"
            :calendar-button="true"
            calendar-button-icon="calendar"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.driver_rto')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_driver_rto_address" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.driver_valid_up_to')" :content-loading="isLoading">
          <BaseDatePicker
            v-model="invoiceStore.newInvoice.tr_driver_valid_up_to"
            :content-loading="isLoading"
            :calendar-button="true"
            calendar-button-icon="calendar"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.driver_bank_account_no')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_driver_bank_account_no" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup
          :label="$t('lorry_receipts.driver_address')"
          :content-loading="isLoading"
          class="md:col-span-2 xl:col-span-3"
        >
          <BaseTextarea
            v-model="invoiceStore.newInvoice.tr_driver_address"
            :rows="2"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
      </div>
    </BaseCard>

    <!-- Broker Details -->
    <BaseCard class="mb-4">
      <template #header>
        <h3 class="text-base font-semibold text-heading">
          {{ $t('lorry_receipts.broker_details') }}
        </h3>
      </template>
      <div class="grid grid-cols-1 gap-x-4 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
        <BaseInputGroup :label="$t('lorry_receipts.broker_name')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_broker_name" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.broker_phone_no')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_broker_phone" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.broker_pan_no')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_broker_pan_no" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.advice_date')" :content-loading="isLoading">
          <BaseDatePicker
            v-model="invoiceStore.newInvoice.tr_advice_date"
            :content-loading="isLoading"
            :calendar-button="true"
            calendar-button-icon="calendar"
          />
        </BaseInputGroup>
        <BaseInputGroup :label="$t('lorry_receipts.broker_bank_account_no')" :content-loading="isLoading">
          <BaseInput v-model="invoiceStore.newInvoice.tr_broker_bank_account_no" :content-loading="isLoading" />
        </BaseInputGroup>
        <BaseInputGroup
          :label="$t('lorry_receipts.broker_address')"
          :content-loading="isLoading"
          class="md:col-span-2 xl:col-span-3"
        >
          <BaseTextarea
            v-model="invoiceStore.newInvoice.tr_broker_address"
            :rows="2"
            :content-loading="isLoading"
          />
        </BaseInputGroup>
      </div>
    </BaseCard>

    <!-- HisabKitab feature — self-showing create/edit modal for the party
         profiles above; it binds to the modal store, like CustomerModal. -->
    <PartyProfileModal />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute } from 'vue-router'
import { ExchangeRateConverter } from '../../../shared/document-form'
import { client } from '@/scripts/api/client'
import { API } from '@/scripts/api/endpoints'
import { useInvoiceStore } from '../store'
import { usePaymentStore } from '@/scripts/features/company/payments/store'
import { useModalStore } from '../../../../stores/modal.store'
import PartyProfileModal from './PartyProfileModal.vue'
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

// Hisabkitab feature v1 changes — the LR numbers on this lorry receipt are
// kept as tags and written to `tr_received_no_bilties` as one comma list. A
// number is checked when a separator follows it, or when the field loses
// focus or stops changing; there is no need to press Enter.
const lrTags = ref<string[]>(splitLrNumbers(invoiceStore.newInvoice.tr_received_no_bilties))
const lrDraft = ref('')
const lrError = ref('')
let lrIdleTimer: ReturnType<typeof setTimeout> | undefined

function splitLrNumbers(value: string | null | undefined): string[] {
  return (value ?? '').split(/[\s,]+/).filter((part) => part !== '')
}

function syncLrField(): void {
  invoiceStore.newInvoice.tr_received_no_bilties = lrTags.value.length ? lrTags.value.join(', ') : null
}

// Edit screens fill the store after setup, so the tags follow the field.
watch(
  () => invoiceStore.newInvoice.tr_received_no_bilties,
  (value) => {
    if ((value ?? '') !== lrTags.value.join(', ')) {
      lrTags.value = splitLrNumbers(value)
    }
  },
)

function onLrTyped(value: string | number): void {
  const text = String(value ?? '')
  const parts = text.split(/[\s,]+/)
  const endsWithSeparator = /[\s,]$/.test(text)
  const complete = endsWithSeparator ? parts : parts.slice(0, -1)
  const trailing = endsWithSeparator ? '' : (parts[parts.length - 1] ?? '')

  lrError.value = ''
  lrDraft.value = trailing
  clearTimeout(lrIdleTimer)

  if (complete.some((part) => part !== '')) {
    void addLrNumbers(complete)
  }

  if (trailing !== '') {
    lrIdleTimer = setTimeout(() => void commitLrDraft(), 800)
  }
}

async function commitLrDraft(): Promise<void> {
  clearTimeout(lrIdleTimer)

  const pending = lrDraft.value.trim()
  lrDraft.value = ''

  if (pending !== '') {
    await addLrNumbers([pending])
  }
}

async function addLrNumbers(numbers: string[]): Promise<void> {
  for (const raw of numbers) {
    const number = raw.trim()

    if (number !== '') {
      await addLr(number)
    }
  }
}

async function addLr(number: string): Promise<void> {
  if (lrTags.value.some((listed) => listed.toLowerCase() === number.toLowerCase())) {
    lrError.value = t('lorry_receipts.lr_already_listed')
    return
  }

  try {
    const { data } = await client.get(API.CONSIGNMENT_LOOKUP, {
      params: { number, exclude_lorry: invoiceStore.newInvoice.id ?? undefined },
    })

    if (data.status === 'not_found') {
      lrError.value = t('lorry_receipts.lr_not_found_named', { lr: number })
      return
    }

    lrTags.value = [...lrTags.value, number]
    syncLrField()
  } catch {
    lrError.value = t('lorry_receipts.lr_check_failed')
  }
}

function removeLr(number: string): void {
  lrTags.value = lrTags.value.filter((listed) => listed !== number)
  syncLrField()
}
const paymentStore = usePaymentStore()
const modalStore = useModalStore()
const { t } = useI18n()


const customFieldScope = 'newInvoice'

const customFields = useCustomFields({
  store: invoiceStore,
  storeProp: 'newInvoice',
  type: 'Invoice',
  isEdit: () => props.isEdit === true,
})

// The advance and final payment methods pick from the company's payment modes.
paymentStore.fetchPaymentModes({ limit: 'all' })

// ----------------------------------------------------------------
// The branches the Balance Payable / Final Balance settlement can be
// paid at.
// ----------------------------------------------------------------

const branchOptions = computed(() => [
  { label: 'VAPI', id: 'VAPI' },
  { label: 'UMB', id: 'UMB' },
])

// ----------------------------------------------------------------
// Party profiles: the Owner, Driver and Broker pickers auto-fill the
// matching details cards. Profiles are fetched per selected customer.
// ----------------------------------------------------------------

interface PartyProfile {
  id: number
  type: string
  name: string
  code?: string | null
  address?: string | null
  phone?: string | null
  pan_number?: string | null
  bank_account_no?: string | null
  licence_no?: string | null
  licence_date?: string | null
  licence_issued_by?: string | null
  rto_address?: string | null
  valid_up_to?: string | null
  advice_date?: string | null
}

const partyProfiles = ref<PartyProfile[]>([])

// The company's whole party pool: a profile is tied to its own customer
// record, not to the challan's consignor, so the pickers must not be
// filtered by the selected customer.
async function fetchPartyProfiles(): Promise<void> {
  const { data } = await client.get(API.LORRY_PARTY_PROFILES)

  partyProfiles.value = (data.data ?? []) as PartyProfile[]

  // On an existing challan, re-resolve the top picker's selection from the
  // saved customer: the party whose customer record is the challan's customer.
  if (!selectedParty.value && invoiceStore.newInvoice.customer_id) {
    selectedParty.value =
      partyProfiles.value.find(
        (profile) => profile.customer_id === invoiceStore.newInvoice.customer_id,
      ) ?? null
  }
}

void fetchPartyProfiles().then(() => applyTripPrefill())

// The pickers carry their own search box; each keeps its query here.
const ownerSearch = ref('')
const driverSearch = ref('')
const brokerSearch = ref('')
const partySearch = ref('')

// The database stores the party kind in capitals (OWNER / DRIVER / BROKER),
// so the match is case-insensitive.
function choicesFor(type: string, search: string) {
  const query = search.trim().toLowerCase()

  return partyProfiles.value
    .filter((profile) => (profile.type ?? '').toLowerCase() === type)
    .filter(
      (profile) => query === '' || (profile.name ?? '').toLowerCase().includes(query),
    )
    .map((profile) => ({
      id: profile.id,
      name: profile.name || '',
      subtitle: profile.phone || profile.code || '',
    }))
}

const ownerProfileChoices = computed(() => choicesFor('owner', ownerSearch.value))
const driverProfileChoices = computed(() => choicesFor('driver', driverSearch.value))
const brokerProfileChoices = computed(() => choicesFor('broker', brokerSearch.value))

// ----------------------------------------------------------------
// The top "Select Party" picker: all three kinds in one list, each
// choice tagged with its kind. Picking one makes that party's own
// customer record the challan's customer and auto-fills its details.
// ----------------------------------------------------------------

const selectedParty = ref<PartyProfile | null>(null)

const partyChoices = computed(() => {
  const query = partySearch.value.trim().toLowerCase()

  return partyProfiles.value
    .filter(
      (profile) => query === '' || (profile.name ?? '').toLowerCase().includes(query),
    )
    .map((profile) => {
      const kind = (profile.type ?? '').toUpperCase()
      const contact = profile.phone || profile.code || ''

      return {
        id: profile.id,
        name: profile.name || '',
        subtitle: contact ? `${kind} · ${contact}` : kind,
      }
    })
})

const selectedPartyProfile = computed(() => {
  const profile = selectedParty.value

  if (!profile) return null

  const kind = (profile.type ?? '').toUpperCase()
  const contact = profile.phone || profile.code || ''

  return {
    id: profile.id,
    name: profile.name || '',
    subtitle: contact ? `${kind} · ${contact}` : kind,
    addresses: [],
  }
})

async function selectParty(id: number): Promise<void> {
  const profile = partyProfiles.value.find((candidate) => candidate.id === id)
  if (!profile || !profile.customer_id) return

  const type = (profile.type ?? '').toLowerCase()
  if (type !== 'owner' && type !== 'driver' && type !== 'broker') return

  // The party's own customer record becomes the challan's customer, which
  // also brings its currency into the exchange-rate converter, and the
  // customer watcher fills Paid To / Final Paid To with the party's name.
  await invoiceStore.selectCustomer(profile.customer_id)

  selectedParty.value = profile
  fill(type, profile)
}

function clearPartySelection(): void {
  if (selectedParty.value) {
    const type = (selectedParty.value.type ?? '').toLowerCase()

    if (type === 'owner' || type === 'driver' || type === 'broker') {
      clearParty(type)
    }
  }

  selectedParty.value = null
  invoiceStore.resetSelectedCustomer()

  // HisabKitab feature — Paid To / Final Paid To auto-fill from the party's
  // customer name; when the party is deselected, wipe them only while they
  // still hold the auto-filled value, never a hand-typed one.
  const fields = invoiceStore.newInvoice as unknown as Record<string, string | null>

  if (fields.tr_paid_to && fields.tr_paid_to === lastAutoFilledName.value) {
    fields.tr_paid_to = null
  }

  if (fields.tr_final_paid_to && fields.tr_final_paid_to === lastAutoFilledName.value) {
    fields.tr_final_paid_to = null
  }

  lastAutoFilledName.value = null
}

function selectedProfile(type: string) {
  const idKey = `tr_${type}_profile_id`
  const id = (invoiceStore.newInvoice as unknown as Record<string, number | null>)[idKey]

  const profile = partyProfiles.value.find((candidate) => candidate.id === id)

  return profile
    ? { id: profile.id, name: profile.name || '', subtitle: profile.phone || '', addresses: [] }
    : null
}

const selectedOwnerProfile = computed(() => selectedProfile('owner'))
const selectedDriverProfile = computed(() => selectedProfile('driver'))
const selectedBrokerProfile = computed(() => selectedProfile('broker'))

function fill(type: 'owner' | 'driver' | 'broker', profile: PartyProfile): void {
  const fields = invoiceStore.newInvoice as unknown as Record<string, unknown>

  fields[`tr_${type}_profile_id`] = profile.id
  fields[`tr_${type}_name`] = profile.name ?? null
  fields[`tr_${type}_phone`] = profile.phone ?? null
  fields[`tr_${type}_address`] = profile.address ?? null
  fields[`tr_${type}_bank_account_no`] = profile.bank_account_no ?? null

  if (type === 'owner') {
    fields.tr_owner_pan_no = profile.pan_number ?? null
  }

  if (type === 'driver') {
    fields.tr_driver_licence_no = profile.licence_no ?? null
    fields.tr_driver_licence_date = profile.licence_date ?? null
    fields.tr_driver_rto_address = profile.rto_address ?? null
    fields.tr_driver_valid_up_to = profile.valid_up_to ?? null
  }

  if (type === 'broker') {
    fields.tr_broker_pan_no = profile.pan_number ?? null
    fields.tr_advice_date = profile.advice_date ?? null
  }
}

function selectOwnerProfile(id: number): void {
  const profile = partyProfiles.value.find((candidate) => candidate.id === id)
  if (profile) fill('owner', profile)
}

function selectDriverProfile(id: number): void {
  const profile = partyProfiles.value.find((candidate) => candidate.id === id)
  if (profile) fill('driver', profile)
}

function selectBrokerProfile(id: number): void {
  const profile = partyProfiles.value.find((candidate) => candidate.id === id)
  if (profile) fill('broker', profile)
}

function clearParty(type: 'owner' | 'driver' | 'broker'): void {
  const fields = invoiceStore.newInvoice as unknown as Record<string, unknown>

  fields[`tr_${type}_profile_id`] = null
  fields[`tr_${type}_name`] = null
  fields[`tr_${type}_phone`] = null
  fields[`tr_${type}_address`] = null
  fields[`tr_${type}_bank_account_no`] = null

  // HisabKitab feature — clear every field fill() wrote for the kind, so
  // deselecting a party leaves no stale details on the card.
  if (type === 'owner') {
    fields.tr_owner_pan_no = null
  }

  if (type === 'driver') {
    fields.tr_driver_licence_no = null
    fields.tr_driver_licence_date = null
    fields.tr_driver_rto_address = null
    fields.tr_driver_valid_up_to = null
  }

  if (type === 'broker') {
    fields.tr_broker_pan_no = null
    fields.tr_advice_date = null
  }
}

function clearOwnerProfile(): void {
  clearParty('owner')
}

function clearDriverProfile(): void {
  clearParty('driver')
}

function clearBrokerProfile(): void {
  clearParty('broker')
}

// ----------------------------------------------------------------
// HisabKitab feature — create/edit a party profile straight from a
// picker. The modal (PartyProfileModal) posts/puts to the profiles
// endpoint, which links (or creates) the real customer behind the
// party; the saved profile lands back in the challan via the modal
// store's refreshData hook.
// ----------------------------------------------------------------

type PartyKind = 'owner' | 'driver' | 'broker'

function partyModalSaved(kind: PartyKind, saved: unknown): void {
  const profile = saved as PartyProfile | null

  if (!profile?.id) {
    return
  }

  partyProfiles.value = [
    ...partyProfiles.value.filter((candidate) => candidate.id !== profile.id),
    { ...profile, type: (profile.type ?? kind).toUpperCase() },
  ]

  fill(kind, profile)
}

function openProfileCreateModal(kind: PartyKind, query: string): void {
  modalStore.openModal({
    title: `${t('lorry_receipts.add_new_party')} — ${t(`lorry_receipts.${kind}`)}`,
    componentName: 'PartyProfileModal',
    size: 'md',
    data: { type: kind, name: query },
    refreshData: (saved: unknown) => partyModalSaved(kind, saved),
  })
}

function openProfileEditModal(kind: PartyKind): void {
  const id = (invoiceStore.newInvoice as unknown as Record<string, number | null>)[
    `tr_${kind}_profile_id`
  ]
  const profile = partyProfiles.value.find((candidate) => candidate.id === id)

  if (!profile) {
    return
  }

  modalStore.openModal({
    title: `${t('general.edit')} — ${t(`lorry_receipts.${kind}`)}`,
    componentName: 'PartyProfileModal',
    size: 'md',
    data: { type: kind, profile },
    refreshData: (saved: unknown) => partyModalSaved(kind, saved),
  })
}

async function applyTripPrefill(): Promise<void> {
  const tripId = Number(route.query.trip_id)
  if (props.isEdit || !Number.isInteger(tripId) || tripId < 1) return

  const { data } = await client.get(`lr-receipts/trips/${tripId}/lorry-prefill`)
  const prefill = data.data as Record<string, unknown>
  if (prefill.customer_id) {
    await invoiceStore.selectCustomer(Number(prefill.customer_id))
  }
  Object.assign(invoiceStore.newInvoice, prefill)
  lrTags.value = splitLrNumbers(invoiceStore.newInvoice.tr_received_no_bilties)
  selectedParty.value =
    partyProfiles.value.find((profile) => profile.customer_id === invoiceStore.newInvoice.customer_id) ?? null
}

// ----------------------------------------------------------------
// Paid To / Final Paid To auto-fill from the customer selection
// ----------------------------------------------------------------

const lastAutoFilledName = ref<string | null>(null)

watch(
  () => invoiceStore.newInvoice.customer?.name,
  (name) => {
    if (!name) return

    const fields = invoiceStore.newInvoice as unknown as Record<string, string | null>

    if (!fields.tr_paid_to || fields.tr_paid_to === lastAutoFilledName.value) {
      fields.tr_paid_to = name
    }

    if (!fields.tr_final_paid_to || fields.tr_final_paid_to === lastAutoFilledName.value) {
      fields.tr_final_paid_to = name
    }

    lastAutoFilledName.value = name
  },
)

// ----------------------------------------------------------------
// Money fields: shown in major units, stored as integer minor units
// ----------------------------------------------------------------

function moneyField(key: string) {
  return computed<number | ''>({
    get: () => {
      const value = (invoiceStore.newInvoice as unknown as Record<string, number | null>)[key]
      return value === null || value === undefined || value === 0 ? '' : value / 100
    },
    set: (value) => {
      const parsed = value === '' || value === null ? null : Math.round(Number(value) * 100)
      ;(invoiceStore.newInvoice as unknown as Record<string, number | null>)[key] = parsed
    },
  })
}

const lorryHireRupees = moneyField('tr_lorry_hire_amount')
const otherChargesRupees = moneyField('tr_other_charges_amount')
const detentionRupees = moneyField('tr_detention_amount')
const extraHireRupees = moneyField('tr_extra_hire_amount')
const finalOtherRupees = moneyField('tr_final_other_amount')
const lessAdvanceBranchRupees = moneyField('tr_less_advance_other_branch_amount')
const lessDeductionClaimsRupees = moneyField('tr_less_deduction_claims_amount')
const finalPaidRupees = moneyField('tr_final_amount_paid')
const advanceAmountRupees = moneyField('tr_advance_amount')

// ----------------------------------------------------------------
// Balance / Remaining Amount: derived, never typed — the gross hire
// (lorry hire + other charges) less the advance paid.
// ----------------------------------------------------------------

const computedBalanceRemaining = computed<number>(() => {
  const toMinor = (key: string) => {
    const value = (invoiceStore.newInvoice as unknown as Record<string, number | null>)[key]
    return typeof value === 'number' ? value : 0
  }

  return (
    toMinor('tr_lorry_hire_amount') + toMinor('tr_other_charges_amount') - toMinor('tr_advance_amount')
  )
})

const balanceRemainingRupees = computed<number | ''>(() =>
  computedBalanceRemaining.value === 0 ? '' : computedBalanceRemaining.value / 100,
)

// Keep the stored figure in step so the save payload always carries it.
watch(
  computedBalanceRemaining,
  (value) => {
    ;(invoiceStore.newInvoice as unknown as Record<string, number | null>).tr_balance_amount = value
  },
  { immediate: true },
)

// ----------------------------------------------------------------
// Net Amount Payable: derived, never typed — the sum of the hire
// particulars and final payment charges (Lorry Hire + Add Other
// Charges + Detention + Extra Hire + Other), less the two "Less"
// deductions, like the LR receipt's charge sum.
// ----------------------------------------------------------------

const computedNetPayable = computed<number>(() => {
  const toMinor = (key: string) => {
    const value = (invoiceStore.newInvoice as unknown as Record<string, number | null>)[key]
    return typeof value === 'number' ? value : 0
  }
  const charges =
    toMinor('tr_lorry_hire_amount') +
    toMinor('tr_other_charges_amount') +
    toMinor('tr_detention_amount') +
    toMinor('tr_extra_hire_amount') +
    toMinor('tr_final_other_amount')

  return Math.max(
    charges - toMinor('tr_less_advance_other_branch_amount') - toMinor('tr_less_deduction_claims_amount'),
    0,
  )
})

const netPayableRupees = computed<number | ''>(() =>
  computedNetPayable.value === 0 ? '' : computedNetPayable.value / 100,
)

// Keep the stored figure in step so the save payload always carries the
// recomputed value, even when every input is untouched.
watch(
  computedNetPayable,
  (value) => {
    ;(invoiceStore.newInvoice as unknown as Record<string, number | null>).tr_net_amount_payable = value
  },
  { immediate: true },
)

// ----------------------------------------------------------------
// The challan carries no visible line items: the Net Amount Payable is
// mirrored into a single "Lorry Hire" item so the document's Sub Total and
// Total equal it. HisabKitab feature.
// ----------------------------------------------------------------

function syncNetPayableToItems(netMinor: number): void {
  const items = invoiceStore.newInvoice.items
  if (!Array.isArray(items)) return

  if (items.length > 0) {
    const firstItem = items[0]
    firstItem.name = firstItem.name || 'Lorry Hire'
    firstItem.quantity = 1
    firstItem.price = netMinor
    firstItem.total = netMinor
    return
  }

  items.push({
    id: `tr-hire-${Date.now()}`,
    invoice_id: null,
    item_id: null,
    name: 'Lorry Hire',
    description: null,
    quantity: 1,
    price: netMinor,
    discount_type: 'fixed',
    discount_val: 0,
    discount: 0,
    total: netMinor,
    totalTax: 0,
    totalSimpleTax: 0,
    totalCompoundTax: 0,
    tax: 0,
    taxes: [],
    unit_name: null,
  })
}

watch(
  computedNetPayable,
  (value) => {
    syncNetPayableToItems(value)
  },
  { immediate: true },
)
</script>
