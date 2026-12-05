<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { assetUrl } from '@/scripts/config/runtime'
import { useGlobalStore } from '@/scripts/stores/global.store'

const { t } = useI18n()
const globalStore = useGlobalStore()

const serviceName = ref(globalStore.globalSettings?.admin_page_title ?? '')
const logo = ref<File | null>(null)
const removeLogo = ref(false)
const saving = ref(false)
const fileInput = ref<HTMLInputElement | null>(null)
const currentLogo = computed(() => {
  const path = globalStore.globalSettings?.admin_portal_logo
  return path && !removeLogo.value ? assetUrl('/storage/' + path) : null
})

function selectLogo(event: Event): void {
  logo.value = (event.target as HTMLInputElement).files?.[0] ?? null
  if (logo.value) removeLogo.value = false
}

async function saveBranding(): Promise<void> {
  saving.value = true

  const settings: Record<string, string | null> = {
    admin_page_title: serviceName.value.trim() || null,
  }

  let data: { settings: typeof settings } | FormData = { settings }
  if (logo.value) {
    data = new FormData()
    data.append('settings[admin_page_title]', serviceName.value.trim())
    data.append('service_logo', logo.value)
  } else if (removeLogo.value) {
    settings.admin_portal_logo = null
    settings.login_page_logo = null
  }

  try {
    await globalStore.updateGlobalSettings({ data, message: t('general.setting_updated') })
    document.title = settings.admin_page_title || 'InvoiceShelf'
    logo.value = null
    removeLogo.value = false
    if (fileInput.value) fileInput.value.value = ''
  } catch {
    // The store reports the error. Keep the form values for a retry.
  } finally {
    saving.value = false
  }
}

const showSidebarGroupLabels = computed<boolean>({
  get: () => globalStore.globalSettings?.show_sidebar_group_labels === 'YES',
  set: async (enabled) => {
    await globalStore.updateGlobalSettings({
      data: {
        settings: {
          show_sidebar_group_labels: enabled ? 'YES' : 'NO',
        },
      },
      message: t('general.setting_updated'),
    })
  },
})
</script>

<template>
  <BaseSettingCard
    :title="$t('settings.appearance.title')"
    :description="$t('settings.appearance.description')"
  >
    <form class="mt-8 max-w-lg space-y-5" @submit.prevent="saveBranding">
      <BaseInputGroup :label="$t('settings.appearance.service_name')">
        <BaseInput v-model="serviceName" type="text" maxlength="100" placeholder="InvoiceShelf" />
      </BaseInputGroup>
      <label class="block space-y-2">
        <span class="block text-sm font-medium">{{ $t('settings.appearance.service_logo') }}</span>
        <span class="block text-xs text-muted">{{ $t('settings.appearance.logo_requirements') }}</span>
        <img v-if="currentLogo" :src="currentLogo" alt="" class="h-10 max-w-full object-contain" />
        <input ref="fileInput" type="file" accept="image/png,image/jpeg,image/webp" class="block max-w-full text-sm" @change="selectLogo" />
      </label>
      <div class="flex flex-wrap gap-3">
        <BaseButton v-if="currentLogo && !logo" type="button" variant="primary-outline" @click="removeLogo = true">
          {{ $t('settings.appearance.restore_logo') }}
        </BaseButton>
        <BaseButton type="submit" variant="primary" :loading="saving" :disabled="saving">
          {{ $t('general.save') }}
        </BaseButton>
      </div>
    </form>

    <div class="mt-8">
      <BaseSwitchSection
        v-model="showSidebarGroupLabels"
        :title="$t('settings.appearance.sidebar_group_labels')"
        :description="$t('settings.appearance.sidebar_group_labels_desc')"
      />
    </div>
  </BaseSettingCard>
</template>
