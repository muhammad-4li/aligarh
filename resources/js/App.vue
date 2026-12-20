<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { TooltipProvider } from 'reka-ui'
import { computed } from 'vue'
import { RouterView, useRoute } from 'vue-router'
import ConfirmHost from '@/components/app/ConfirmHost.vue'
import ToastHost from '@/components/app/ToastHost.vue'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const auth = useAuthStore()

const schoolName = computed(() => auth.school?.name || 'Aligarh')
useHead({
  title: computed(() => (route.meta.title ? `${route.meta.title} · ${schoolName.value}` : schoolName.value)),
})
</script>

<template>
  <TooltipProvider :delay-duration="300">
    <RouterView />
    <ConfirmHost />
    <ToastHost />
  </TooltipProvider>
</template>
