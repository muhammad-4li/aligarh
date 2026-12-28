<script lang="ts">
/** Two whole numbers as text, both included; either may be empty. */
export interface NumberRangeValue {
  from?: string
  to?: string
}
</script>

<script setup lang="ts">
import { useDebounceFn } from '@vueuse/core'
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { fieldClass } from '@/components/ui/variants'
import { cn } from '@/lib/cn'

/**
 * "From" and "to" for an amount or an age. The value is sent once typing stops, so a list does not load
 * for every digit, and only while the range makes sense.
 */
const props = withDefaults(defineProps<{ label: string; id?: string; prefix?: string; maxlength?: number }>(), { maxlength: 9 })
const model = defineModel<NumberRangeValue>({ default: () => ({}) })

const from = ref(model.value.from ?? '')
const to = ref(model.value.to ?? '')
watch(model, (value) => {
  from.value = value.from ?? ''
  to.value = value.to ?? ''
})
const backwards = computed(() => from.value !== '' && to.value !== '' && Number(from.value) > Number(to.value))

function send(): void {
  if (backwards.value || (from.value === (model.value.from ?? '') && to.value === (model.value.to ?? ''))) return
  model.value = { from: from.value || undefined, to: to.value || undefined }
}
const sendSoon = useDebounceFn(send, 500)
// Closing the panel straight after typing must not lose the number.
onBeforeUnmount(send)

function onInput(which: 'from' | 'to', event: Event): void {
  const input = event.target as HTMLInputElement
  const digits = input.value.replace(/\D/g, '').slice(0, props.maxlength)
  input.value = digits
  if (which === 'from') from.value = digits
  else to.value = digits
  void sendSoon()
}
</script>

<template>
  <div>
    <div class="flex items-center gap-2" role="group" :aria-label="label">
      <template v-for="which in ['from', 'to'] as const" :key="which">
        <span v-if="which === 'to'" class="text-sm text-muted-foreground" aria-hidden="true">to</span>
        <div class="relative min-w-0 flex-1">
          <span v-if="prefix" class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted-foreground" aria-hidden="true">{{ prefix }}</span>
          <input
            :id="which === 'from' ? id : undefined"
            :value="which === 'from' ? from : to"
            inputmode="numeric"
            autocomplete="off"
            placeholder="Any"
            :aria-label="`${label}, ${which === 'from' ? 'at least' : 'at most'}`"
            :aria-invalid="backwards || undefined"
            :class="cn(fieldClass, 'text-right tabular-nums', prefix && 'pl-9')"
            @input="(event) => onInput(which, event)"
            @change="send"
          />
        </div>
      </template>
    </div>
    <p v-if="backwards" class="mt-1.5 text-xs font-medium text-danger" role="alert">The second number is smaller than the first.</p>
  </div>
</template>
