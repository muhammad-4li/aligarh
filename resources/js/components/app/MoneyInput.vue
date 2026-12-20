<script setup lang="ts">
import { computed, type HTMLAttributes } from 'vue'
import { fieldClass } from '@/components/ui/variants'
import { cn } from '@/lib/cn'

/**
 * Amount in rupees. Keeps the value as a string ("1500" or "1500.50") so it goes to big.js and the
 * API untouched; only digits and one decimal point can be typed.
 */
defineOptions({ inheritAttrs: false })
const props = withDefaults(defineProps<{ currency?: string; decimals?: number; class?: HTMLAttributes['class'] }>(), {
  currency: 'Rs',
  decimals: 0,
})
const model = defineModel<string | null>()

const pattern = computed(() => (props.decimals > 0 ? new RegExp(`^\\d*(\\.\\d{0,${props.decimals}})?$`) : /^\d*$/))

function onInput(event: Event): void {
  const input = event.target as HTMLInputElement
  const cleaned = input.value.replace(/[,\s]/g, '')
  if (pattern.value.test(cleaned)) {
    model.value = cleaned === '' ? null : cleaned
  } else {
    input.value = model.value ?? ''
  }
}
</script>

<template>
  <div class="relative">
    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted-foreground">{{ currency }}</span>
    <input
      v-bind="$attrs"
      :value="model ?? ''"
      :inputmode="decimals > 0 ? 'decimal' : 'numeric'"
      autocomplete="off"
      :class="cn(fieldClass, 'pl-10 text-right tabular-nums', props.class)"
      @input="onInput"
    />
  </div>
</template>
