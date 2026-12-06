import { computed } from 'vue'
import { assetUrl } from '@/scripts/config/runtime'
import { useGlobalStore } from '@/scripts/stores/global.store'
import { isDarkTheme } from './use-theme'

export function useServiceLogo(surface: 'theme' | 'dark' = 'theme') {
  const store = useGlobalStore()

  return computed(() => {
    const settings = store.globalSettings
    const light = settings ? settings.service_logo_light && assetUrl('/storage/' + settings.service_logo_light) : window.service_logo_light
    const dark = settings ? settings.service_logo_dark && assetUrl('/storage/' + settings.service_logo_dark) : window.service_logo_dark

    if (surface === 'dark') return dark || null

    return (isDarkTheme.value ? dark || light : light) || null
  })
}
