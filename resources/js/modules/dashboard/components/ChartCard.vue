<script setup lang="ts">
import { BarChart3 } from '@lucide/vue'
import EmptyState from '@/components/app/EmptyState.vue'
import { Card, CardContent, CardHeader } from '@/components/ui'

/** Card around a chart, with a text summary for screen readers and an empty state. */
defineProps<{ title: string; description?: string; summary: string; empty?: boolean; emptyText?: string }>()
</script>

<template>
  <Card>
    <CardHeader :title="title" :description="description"><template v-if="$slots.actions" #actions><slot name="actions" /></template></CardHeader>
    <CardContent>
      <EmptyState v-if="empty" :icon="BarChart3" :title="emptyText ?? 'Nothing recorded in this session yet'" />
      <figure v-else>
        <div class="relative h-64"><slot /></div>
        <figcaption class="sr-only">{{ summary }}</figcaption>
      </figure>
    </CardContent>
  </Card>
</template>
