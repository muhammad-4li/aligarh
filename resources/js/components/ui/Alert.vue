<script setup lang="ts">
import { CircleAlert, CircleCheck, Info, TriangleAlert } from '@lucide/vue'
import { computed, type HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'
import { alertVariants, type AlertVariants } from './variants'

const props = defineProps<{ tone?: AlertVariants['tone']; title?: string; class?: HTMLAttributes['class'] }>()
const icon = computed(() => ({ info: Info, success: CircleCheck, warning: TriangleAlert, danger: CircleAlert })[props.tone ?? 'info'])
</script>

<template>
  <div :role="tone === 'danger' ? 'alert' : 'status'" :class="cn(alertVariants({ tone }), props.class)">
    <component :is="icon" aria-hidden="true" />
    <div class="grid gap-1">
      <p v-if="title" class="font-medium">{{ title }}</p>
      <div class="text-muted-foreground [&_p]:leading-relaxed"><slot /></div>
    </div>
  </div>
</template>
