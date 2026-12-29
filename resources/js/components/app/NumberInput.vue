<script setup lang="ts">
import { computed, type HTMLAttributes } from 'vue'
import { fieldClass } from '@/components/ui/variants'
import { cn } from '@/lib/cn'

/** A plain number (seats, marks, a port): anything else cannot be typed. The model is text, as with Input. */
defineOptions({ inheritAttrs: false })
const props = withDefaults(defineProps<{ decimals?: number; negative?: boolean; class?: HTMLAttributes['class'] }>(), { decimals: 0 })
const model = defineModel<string | number | null>()

const pattern = computed(() => new RegExp(`^${props.negative ? '-?' : ''}\\d*${props.decimals > 0 ? `(\\.\\d{0,${props.decimals}})?` : ''}$`))

function onInput(event: Event): void {
  const input = event.target as HTMLInputElement
  const cleaned = input.value.replace(/[,\s]/g, '')
  if (pattern.value.test(cleaned)) model.value = cleaned
  else input.value = String(model.value ?? '')
}
</script>

<template>
  <input
    v-bind="$attrs"
    :value="model ?? ''"
    :inputmode="negative ? undefined : decimals > 0 ? 'decimal' : 'numeric'"
    autocomplete="off"
    :class="cn(fieldClass, 'tabular-nums', props.class)"
    @input="onInput"
  />
</template>
