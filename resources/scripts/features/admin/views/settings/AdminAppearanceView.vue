<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { assetUrl } from '@/scripts/config/runtime'
import { useGlobalStore } from '@/scripts/stores/global.store'

const { t } = useI18n()
const globalStore = useGlobalStore()

const serviceName = ref(globalStore.globalSettings?.admin_page_title ?? '')
const iconBackground = ref(globalStore.globalSettings?.install_icon_background ?? '')
const logo = ref<File | null>(null)
const removeLogo = ref(false)
const saving = ref(false)
const fileInput = ref<HTMLInputElement | null>(null)
const currentLogo = computed(() => {
  const path = globalStore.globalSettings?.admin_portal_logo
  return path && !removeLogo.value ? assetUrl('/storage/' + path) : null
})

const logoVariants = ['light', 'dark', 'sidebar'] as const
type LogoVariant = typeof logoVariants[number]
const themeFiles = ref<Partial<Record<LogoVariant, File>>>({})
const resetThemes = ref<Partial<Record<LogoVariant, boolean>>>({})
const uploadFields = ref(0)

function selectThemeLogo(theme: LogoVariant, event: Event): void {
  themeFiles.value[theme] = (event.target as HTMLInputElement).files?.[0]
  if (themeFiles.value[theme]) resetThemes.value[theme] = false
}

function storedThemeLogo(theme: LogoVariant): string | null {
  const path = globalStore.globalSettings?.[`service_logo_${theme}`]
  return path && !resetThemes.value[theme] ? assetUrl('/storage/' + path) : null
}

function selectLogo(event: Event): void {
  logo.value = (event.target as HTMLInputElement).files?.[0] ?? null
  if (logo.value) removeLogo.value = false
}

async function saveBranding(): Promise<void> {
  saving.value = true

  const settings: Record<string, string | null> = {
    admin_page_title: serviceName.value.trim() || null,
    install_icon_background: iconBackground.value || null,
  }

  if (removeLogo.value) {
    settings.admin_portal_logo = null
    settings.login_page_logo = null
  }
  for (const theme of logoVariants) {
    if (resetThemes.value[theme]) settings[`service_logo_${theme}`] = null
  }

  const uploads = new FormData()
  if (logo.value) uploads.append('service_logo', logo.value)
  for (const theme of logoVariants) {
    const file = themeFiles.value[theme]
    if (file) uploads.append(`logo_${theme}`, file)
  }

  let data: { settings: typeof settings } | FormData = { settings }
  if ([...uploads.keys()].length) {
    for (const [key, value] of Object.entries(settings)) {
      uploads.append(`settings[${key}]`, value ?? '')
    }
    data = uploads
  }

  try {
    await globalStore.updateGlobalSettings({ data, message: t('general.setting_updated') })
    document.title = settings.admin_page_title || 'InvoiceShelf'
    themeFiles.value = {}
    resetThemes.value = {}
    uploadFields.value++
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
      <BaseInputGroup :label="$t('settings.appearance.install_icon_background')">
        <BaseInput v-model="iconBackground" type="text" maxlength="7" pattern="#[0-9a-fA-F]{6}" placeholder="#1B3659" />
        <p class="mt-1 text-xs text-muted">{{ $t('settings.appearance.install_icon_background_help') }}</p>
      </BaseInputGroup>
      <p class="text-xs text-muted">{{ $t('settings.appearance.theme_logo_help') }}</p>
      <div :key="uploadFields" class="grid gap-4 sm:grid-cols-2">
        <div v-for="theme in logoVariants" :key="theme" class="min-w-0 space-y-2">
          <label class="block space-y-2">
            <span class="block text-sm font-medium">{{ $t(`settings.appearance.logo_${theme}`) }}</span>
            <img v-if="storedThemeLogo(theme)" :src="storedThemeLogo(theme) ?? undefined" alt="" class="h-12 w-full rounded-md object-contain p-1" :class="theme === 'light' ? 'bg-chrome-fg' : 'bg-chrome-lit'" />
            <input type="file" accept="image/png,image/jpeg,image/webp" class="block w-full text-sm" @change="selectThemeLogo(theme, $event)" />
          </label>
          <BaseButton v-if="storedThemeLogo(theme) && !themeFiles[theme]" type="button" variant="primary-outline" @click="resetThemes[theme] = true">
            {{ $t('settings.appearance.restore_logo') }}
          </BaseButton>
        </div>
      </div>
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
