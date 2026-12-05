<template>
  <!-- Reka UI's menus, selects and tabs follow the reading direction -->
  <ConfigProvider :dir="direction">
    <router-view />
    <BaseDialog />
  </ConfigProvider>
</template>

<script setup lang="ts">
import { ConfigProvider } from 'reka-ui'
import { useTheme } from '@/scripts/composables/use-theme'
import { direction } from '@/scripts/utils/direction'

useTheme()
</script>
