<template>
  <BaseModal
    :show="modalActive"
    closable
    @close="closeModal"
    @open="setInitialData"
  >
    <template #header>
      {{ modalTitle }}
    </template>

    <form v-if="!isPreview" @submit.prevent>
      <div class="px-4 py-4 sm:p-6">
        <dl v-if="documentDetails" class="mb-5 grid grid-cols-1 gap-3 rounded-lg border border-line-default p-4 text-sm sm:grid-cols-3">
          <div>
            <dt class="text-muted">{{ $t('invoices.invoice_number') }}</dt>
            <dd class="wrap-anywhere font-medium">{{ documentDetails.number }}</dd>
          </div>
          <div>
            <dt class="text-muted">{{ $t('invoices.amount_due') }}</dt>
            <dd class="font-medium">{{ documentDetails.balance }}</dd>
          </div>
          <div>
            <dt class="text-muted">{{ $t('invoices.due_date') }}</dt>
            <dd class="font-medium">{{ documentDetails.dueDate || '—' }}</dd>
          </div>
          <div v-if="paymentLabel || documentDetails.attachPdf" class="flex flex-wrap gap-2 sm:col-span-3">
            <span v-if="paymentLabel" class="rounded-md bg-surface-secondary px-2 py-1">{{ paymentLabel }}</span>
            <span class="rounded-md bg-surface-secondary px-2 py-1">PDF</span>
          </div>
        </dl>
        <BaseInputGrid layout="one-column" class="col-span-7">
          <BaseInputGroup
            :label="$t('general.from')"
            required
            :error="
              v$.from.$error ? (v$.from.$errors[0]?.$message as string) : undefined
            "
          >
            <BaseInput
              v-model="form.from"
              type="text"
              :invalid="v$.from.$error"
              @input="v$.from.$touch()"
            />
          </BaseInputGroup>

          <BaseInputGroup
            :label="$t('general.to')"
            required
            :error="
              v$.to.$error ? (v$.to.$errors[0]?.$message as string) : undefined
            "
          >
            <BaseInput
              v-model="form.to"
              type="text"
              :invalid="v$.to.$error"
              @input="v$.to.$touch()"
            />
          </BaseInputGroup>

          <BaseInputGroup
            :label="$t('general.cc')"
            :error="
              v$.cc.$error ? (v$.cc.$errors[0]?.$message as string) : undefined
            "
          >
            <BaseInput
              v-model="form.cc"
              type="text"
              :invalid="v$.cc.$error"
              @input="v$.cc.$touch()"
            />
          </BaseInputGroup>

          <BaseInputGroup
            :label="$t('general.bcc')"
            :error="
              v$.bcc.$error ? (v$.bcc.$errors[0]?.$message as string) : undefined
            "
          >
            <BaseInput
              v-model="form.bcc"
              type="text"
              :invalid="v$.bcc.$error"
              @input="v$.bcc.$touch()"
            />
          </BaseInputGroup>

          <BaseInputGroup
            :label="$t('general.subject')"
            required
            :error="
              v$.subject.$error
                ? (v$.subject.$errors[0]?.$message as string)
                : undefined
            "
          >
            <BaseInput
              v-model="form.subject"
              type="text"
              :invalid="v$.subject.$error"
              @input="v$.subject.$touch()"
            />
          </BaseInputGroup>

          <BaseInputGroup
            :label="$t('general.body')"
            required
            :error="
              v$.body.$error ? (v$.body.$errors[0]?.$message as string) : undefined
            "
          >
            <BaseCustomInput
              v-model="form.body"
              :fields="invoiceMailFields"
            />
          </BaseInputGroup>
        </BaseInputGrid>
      </div>

      <div
        class="z-0 flex flex-wrap justify-end gap-2 p-4 border-t border-line-default border-solid"
      >
        <BaseButton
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
          @click="submitForm"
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
      <div class="mx-4 mt-4 flex flex-wrap items-start justify-between gap-2">
        <dl class="min-w-0 wrap-anywhere text-sm">
          <dt class="text-muted">{{ $t('general.to') }}</dt>
          <dd>{{ form.to }}</dd>
          <dt class="mt-2 text-muted">{{ $t('general.subject') }}</dt>
          <dd>{{ form.subject }}</dd>
        </dl>
        <BaseButton
          :disabled="isLoading"
          variant="primary-outline"
          @click="cancelPreview"
        >
          <BaseIcon name="PencilIcon" class="h-5 me-2" />
          {{ $t('general.edit') }}
        </BaseButton>

      </div>

      <div class="m-4 border border-line-default">
        <iframe
          :src="templateUrl"
          :title="$t('general.email_preview')"
          frameborder="0"
          class="block h-[min(50dvh,34rem)] w-full"
        />
      </div>

      <div
        class="z-0 flex flex-wrap justify-end gap-2 p-4 border-t border-line-default border-solid"
      >
        <BaseButton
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
          @click="submitForm"
        >
          <BaseIcon
            v-if="!isLoading"
            name="PaperAirplaneIcon"
            class="h-5 me-2"
          />
          {{ $t('general.send') }}
        </BaseButton>
      </div>
    </div>
  </BaseModal>
</template>

<script setup lang="ts">
import { ref, computed, reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import { useVuelidate } from '@vuelidate/core'
import { required, email, helpers } from '@vuelidate/validators'
import { useModalStore } from '../../../../stores/modal.store'
import { invoiceService, type InvoiceMailDefaults } from '@/scripts/api/services/invoice.service'
import { useNotificationStore } from '../../../../stores/notification.store'
import { useInvoiceStore } from '../store'
import { emailPreviewUrl } from '@/scripts/utils/email-preview'

interface InvoiceMailForm {
  id: number | string | null
  from: string | null
  to: string | null
  cc: string | null
  bcc: string | null
  subject: string
  body: string | null
}

type FieldType = 'customer' | 'customerCustom' | 'invoice' | 'invoiceCustom' | 'company'

const modalStore = useModalStore()
const notificationStore = useNotificationStore()
const invoiceStore = useInvoiceStore()
const { t } = useI18n()

const isLoading = ref<boolean>(false)
const templateUrl = ref<string>('')
const isPreview = ref<boolean>(false)
const documentDetails = ref<InvoiceMailDefaults['document'] | null>(null)
const paymentLabel = computed(() => {
  if (form.cc?.trim() || form.bcc?.trim()) return null

  const recipient = form.to?.trim().toLowerCase()
  return Object.entries(documentDetails.value?.paymentRecipients ?? {}).find(
    ([address]) => address.trim().toLowerCase() === recipient,
  )?.[1] ?? null
})

const invoiceMailFields = ref<FieldType[]>([
  'customer',
  'customerCustom',
  'invoice',
  'invoiceCustom',
  'company',
])

const form = reactive<InvoiceMailForm>({
  id: null,
  from: null,
  to: null,
  cc: null,
  bcc: null,
  subject: '',
  body: null,
})

const modalActive = computed<boolean>(() => {
  return modalStore.active && modalStore.componentName === 'SendInvoiceModal'
})

const modalTitle = computed<string>(() => {
  return modalStore.title
})

const rules = computed(() => ({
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
}))

const v$ = useVuelidate(rules, form)

function cancelPreview(): void {
  isPreview.value = false
}

async function setInitialData(): Promise<void> {
  const id = Number(modalStore.id)
  documentDetails.value = null
  Object.assign(form, { id, from: null, to: null, cc: null, bcc: null, subject: '', body: null })
  isLoading.value = true
  try {
    const defaults = await invoiceService.sendDefaults(id)
    if (modalActive.value && form.id === id) {
      const { document, ...envelope } = defaults
      documentDetails.value = document
      Object.assign(form, envelope)
    }
  } catch {
    notificationStore.showNotification({
      type: 'error',
      message: t('invoices.something_went_wrong'),
    })
  } finally {
    isLoading.value = false
  }
}

async function submitForm(): Promise<void> {
  v$.value.$touch()

  if (v$.value.$invalid) {
    return
  }

  try {
    isLoading.value = true

    if (!isPreview.value) {
      const previewResponse = await invoiceStore.previewInvoice({
        id: form.id as number,
        from: form.from,
        to: form.to,
        cc: form.cc,
        bcc: form.bcc,
        subject: form.subject,
        body: form.body,
      })
      isLoading.value = false

      isPreview.value = true
      templateUrl.value = emailPreviewUrl(previewResponse)
      return
    }

    await invoiceStore.sendInvoice({
      id: form.id as number,
      from: form.from,
      to: form.to,
      cc: form.cc,
      bcc: form.bcc,
      subject: form.subject,
      body: form.body,
    })

    isLoading.value = false

    notificationStore.showNotification({
      type: 'success',
      message: 'invoices.invoice_sent_successfully',
    })

    if (modalStore.refreshData) {
      modalStore.refreshData()
    }

    closeModal()
  } catch {
    isLoading.value = false
    notificationStore.showNotification({
      type: 'error',
      message: t('invoices.something_went_wrong'),
    })
  }
}

function closeModal(): void {
  modalStore.closeModal()
  setTimeout(() => {
    v$.value.$reset()
    isPreview.value = false
    templateUrl.value = ''
  }, 300)
}
</script>
