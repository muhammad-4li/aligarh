<script setup lang="ts">
import { Star } from '@lucide/vue'
import { cn } from '@/lib/cn'

/**
 * A rating from 1 to 5. Click a star, or type the number (which also asks to move to the next rating);
 * arrows change it, 0, Delete or Backspace clears it.
 */
const props = defineProps<{ label: string; disabled?: boolean }>()
const emit = defineEmits<{ typed: [] }>()
const model = defineModel<number | undefined>()

const WORDS = ['', 'Poor', 'Below average', 'Average', 'Good', 'Excellent']

function onKey(event: KeyboardEvent): void {
  if (props.disabled || event.ctrlKey || event.metaKey || event.altKey) return
  const value = model.value ?? 0
  if (/^[1-5]$/.test(event.key)) {
    model.value = Number(event.key)
    emit('typed')
  } else if (['0', 'Delete', 'Backspace'].includes(event.key)) model.value = undefined
  else if (['ArrowRight', 'ArrowUp'].includes(event.key)) model.value = Math.min(5, value + 1)
  else if (['ArrowLeft', 'ArrowDown'].includes(event.key)) model.value = Math.max(1, value - 1)
  else return
  event.preventDefault()
}
</script>

<template>
  <div
    role="slider"
    :tabindex="disabled ? -1 : 0"
    :aria-label="label"
    aria-valuemin="1"
    aria-valuemax="5"
    :aria-valuenow="model ?? undefined"
    :aria-valuetext="model ? `${model} of 5, ${WORDS[model]}` : 'Not rated'"
    :aria-disabled="disabled || undefined"
    data-rating
    class="inline-flex rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
    @keydown="onKey"
  >
    <span
      v-for="star in 5"
      :key="star"
      :data-star="star"
      :title="`${star}: ${WORDS[star]}`"
      :class="cn('grid size-6 place-items-center', disabled ? 'cursor-not-allowed opacity-60' : 'cursor-pointer')"
      @click="!disabled && (model = model === star ? undefined : star)"
    >
      <Star :class="cn('size-5 transition-colors', model && star <= model ? 'fill-gold-500 text-gold-600' : 'text-muted-foreground/60')" aria-hidden="true" />
    </span>
  </div>
</template>
