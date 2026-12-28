<script setup lang="ts">
import { computed, ref, type HTMLAttributes } from 'vue'
import { fieldClass } from '@/components/ui/variants'
import { cn } from '@/lib/cn'
import { cleanEmail, emailSuggestion } from '@/lib/contact'

/**
 * An email address: no spaces, saved in lower case, and a one-click fix for a likely slip in a
 * well-known domain ("ali@gmial.com" → "Did you mean ali@gmail.com?").
 */
defineOptions({ inheritAttrs: false })
const props = defineProps<{ class?: HTMLAttributes['class'] }>()
const model = defineModel<string | null>()
const touched = ref(false)
const suggestion = computed(() => (touched.value ? emailSuggestion(model.value) : null))

function onInput(event: Event): void {
  const input = event.target as HTMLInputElement
  const value = input.value.replace(/\s+/g, '')
  if (value !== input.value) input.value = value
  model.value = value
}
function onBlur(): void {
  touched.value = true
  const clean = cleanEmail(model.value)
  if (clean !== (model.value ?? '')) model.value = clean
}
function useSuggestion(): void {
  if (suggestion.value) model.value = suggestion.value
}
</script>

<template>
  <div class="grid gap-1">
    <input
      v-bind="$attrs"
      :value="model ?? ''"
      type="email"
      inputmode="email"
      autocapitalize="off"
      spellcheck="false"
      :autocomplete="($attrs.autocomplete as string | undefined) ?? 'email'"
      :placeholder="($attrs.placeholder as string | undefined) ?? 'name@example.com'"
      :class="cn(fieldClass, props.class)"
      @input="onInput"
      @blur="onBlur"
    />
    <p v-if="suggestion" class="text-xs text-muted-foreground" aria-live="polite">
      Did you mean
      <button type="button" class="font-medium text-primary underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-ring" @click="useSuggestion">{{ suggestion }}</button>?
    </p>
  </div>
</template>
