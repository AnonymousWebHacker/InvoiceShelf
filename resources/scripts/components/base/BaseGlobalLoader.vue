<template>
  <div class="flex flex-col items-center justify-center h-screen" role="status">
    <img v-if="logo" :src="logo" alt="" class="mb-6 h-12 max-w-48 object-contain" />
    <p v-if="serviceName && !themedLogo" class="mb-6 text-lg font-semibold text-heading">{{ serviceName }}</p>
    <MainLogo v-else-if="!logo" class="w-auto h-10 mb-6 text-heading" aria-hidden="true" />
    <span class="sr-only">{{ $t('general.loading') }}</span>
    <div class="flex space-x-1.5" aria-hidden="true">
      <span class="loader-dot" />
      <span class="loader-dot delay-150" />
      <span class="loader-dot delay-300" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { assetUrl } from '@/scripts/config/runtime'
import { useGlobalStore } from '@/scripts/stores/global.store'
import { useServiceLogo } from '@/scripts/composables/use-service-logo'
import MainLogo from '@/scripts/components/icons/MainLogo.vue'

const globalStore = useGlobalStore()
const serviceName = computed(() => globalStore.globalSettings?.admin_page_title || window.service_name)
const themedLogo = useServiceLogo()
const logo = computed(() => {
  const path = globalStore.globalSettings?.admin_portal_logo

  return themedLogo.value || (path ? assetUrl('/storage/' + path) : window.login_page_logo)
})
</script>

<style>
.loader-dot {
  width: 0.625rem;
  height: 0.625rem;
  border-radius: 9999px;
  background-color: oklch(0.585 0.233 277.117);
  animation: loader-bounce 1.4s infinite ease-in-out both;
}

.loader-dot.delay-150 {
  animation-delay: 0.15s;
}

.loader-dot.delay-300 {
  animation-delay: 0.3s;
}

@keyframes loader-bounce {
  0%, 80%, 100% {
    transform: scale(0.4);
    opacity: 0.4;
  }
  40% {
    transform: scale(1);
    opacity: 1;
  }
}
</style>
