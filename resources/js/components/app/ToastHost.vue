<script setup lang="ts">
import { Toaster } from 'vue-sonner'
import 'vue-sonner/style.css'
import { useUiStore } from '@/stores/ui'

const ui = useUiStore()
</script>

<template>
  <Toaster
    position="top-right"
    rich-colors
    close-button
    :theme="ui.themeChoice === 'auto' ? 'system' : ui.themeChoice"
    :toast-options="{ class: 'font-sans' }"
  />
</template>
