<script setup lang="ts">
import { computed } from 'vue'
import { cn } from '@/lib/cn'
import { dayjs } from '@/lib/dates'

/** Months as toggle chips grouped by year. A month already invoiced shows its invoice and cannot be picked. */
const props = defineProps<{ months: Array<{ month: string; invoice_id?: number | null }>; label: string }>()
const model = defineModel<string[]>({ default: () => [] })

const years = computed(() => {
  const groups: Record<string, typeof props.months> = {}
  for (const item of props.months) (groups[item.month.slice(0, 4)] ??= []).push(item)
  return Object.entries(groups)
})
function toggle(month: string): void {
  model.value = model.value.includes(month) ? model.value.filter((item) => item !== month) : [...model.value, month].sort()
}
</script>

<template>
  <fieldset class="grid gap-3">
    <legend class="mb-1 text-sm font-medium">{{ label }}</legend>
    <div v-for="[year, items] in years" :key="year" class="grid gap-1.5">
      <p class="text-xs font-semibold text-muted-foreground">{{ year }}</p>
      <div class="flex flex-wrap gap-1.5">
        <button
          v-for="item in items"
          :key="item.month"
          type="button"
          :disabled="!!item.invoice_id"
          :aria-pressed="model.includes(item.month)"
          :title="item.invoice_id ? `On invoice #${item.invoice_id}` : undefined"
          :class="cn(
            'h-8 min-w-16 rounded-md border px-2.5 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-ring disabled:cursor-not-allowed disabled:bg-muted disabled:text-muted-foreground disabled:line-through',
            model.includes(item.month) ? 'border-primary bg-primary text-primary-foreground' : 'bg-background hover:bg-muted',
          )"
          @click="toggle(item.month)"
        >
          {{ dayjs(`${item.month}-01`).format('MMM') }}
        </button>
      </div>
    </div>
  </fieldset>
</template>
