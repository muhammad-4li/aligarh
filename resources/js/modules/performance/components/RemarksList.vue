<script setup lang="ts">
import { CircleCheck, Lightbulb, TriangleAlert } from '@lucide/vue'
import { computed } from 'vue'
import type { Remarks } from '../types'

/** What the system noticed, by its rules: strengths, what needs attention, and what to do. */
const props = defineProps<{ remarks: Remarks }>()
const groups = computed(() => [
  { title: 'Strengths', icon: CircleCheck, tone: 'text-success', items: props.remarks.strengths, none: 'Nothing stands out yet.' },
  { title: 'Needs attention', icon: TriangleAlert, tone: 'text-danger', items: props.remarks.concerns, none: 'Nothing to worry about.' },
  { title: 'Suggestions', icon: Lightbulb, tone: 'text-warning', items: props.remarks.suggestions, none: 'No suggestions yet.' },
])
</script>

<template>
  <div class="grid gap-5 sm:grid-cols-3 print:gap-4">
    <div v-for="group in groups" :key="group.title" class="min-w-0">
      <h3 class="flex items-center gap-1.5 text-sm font-semibold"><component :is="group.icon" class="size-4 shrink-0" :class="group.tone" aria-hidden="true" />{{ group.title }}</h3>
      <ul v-if="group.items.length" class="mt-2 grid list-disc gap-1.5 pl-4 text-sm marker:text-muted-foreground print:mt-1 print:gap-1">
        <li v-for="item in group.items" :key="item.text">{{ item.text }}</li>
      </ul>
      <p v-else class="mt-2 text-sm text-muted-foreground">{{ group.none }}</p>
    </div>
  </div>
</template>
