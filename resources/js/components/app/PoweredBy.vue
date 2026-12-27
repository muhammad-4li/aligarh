<script setup lang="ts">
import { cn } from '@/lib/cn'

/** "Powered by HashManagement" sign-off, shown on sign-in and in the sidebar (docs/brand/BRAND.md, name family). */
defineProps<{ onDark?: boolean }>()
</script>

<template>
  <p :class="cn('text-xs', onDark ? 'text-navy-200' : 'text-muted-foreground')">
    Powered by
    <a
      href="https://hashmanagement.com"
      target="_blank"
      rel="noopener"
      :class="cn('font-semibold underline-offset-2 hover:underline', onDark ? 'text-gold-400' : 'text-foreground')"
      >HashManagement</a
    >
  </p>
</template>
