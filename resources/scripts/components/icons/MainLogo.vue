<script setup lang="ts">
import lightLogo from '$images/logo-full.svg'
import darkLogo from '$images/logo-horizontal-white.png'
import { isDarkTheme } from '@/scripts/composables/use-theme'

defineProps<{
  onDark?: boolean
}>()
</script>

<template>
  <img :src="onDark || isDarkTheme ? darkLogo : lightLogo" alt="Saldar" />
</template>
