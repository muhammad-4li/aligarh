<script setup lang="ts">
import { ChevronRight } from '@lucide/vue'
import type { RouteLocationRaw } from 'vue-router'

/** Put in PageHeader's #breadcrumbs slot. The last item is the current page. */
defineProps<{ items: Array<{ label: string; to?: RouteLocationRaw }> }>()
</script>

<template>
  <nav aria-label="Breadcrumb" class="mb-1.5">
    <ol class="flex flex-wrap items-center gap-1 text-sm text-muted-foreground">
      <li v-for="(item, index) in items" :key="index" class="flex items-center gap-1">
        <ChevronRight v-if="index > 0" class="size-3.5" aria-hidden="true" />
        <RouterLink v-if="item.to && index < items.length - 1" :to="item.to" class="hover:text-foreground hover:underline">{{ item.label }}</RouterLink>
        <span v-else :aria-current="index === items.length - 1 ? 'page' : undefined">{{ item.label }}</span>
      </li>
    </ol>
  </nav>
</template>
