<script setup lang="ts">
import type { MaskaDetail } from 'maska'
import { vMaska } from 'maska/vue'
import { computed, ref, watch, type HTMLAttributes } from 'vue'
import { fieldClass } from '@/components/ui/variants'
import { cn } from '@/lib/cn'
import { cleanPhone, formatPhone, phoneMask, typedPhone } from '@/lib/contact'

/**
 * A phone number, grouped as it is typed (0300-1234567, 021-34567890, +92 300-1234567). A mobile typed
 * without its 0 gets it. The model
 * gets digits only (and a leading + for a number abroad), so the SMS service can use it as it is.
 */
defineOptions({ inheritAttrs: false })
const props = defineProps<{
  /** Keep the grouping in the saved value (e.g. the school's own number, printed as typed). */
  formatted?: boolean
  class?: HTMLAttributes['class']
}>()
const model = defineModel<string | null>()

const shown = ref(formatPhone(model.value))
watch(model, (value) => {
  if (cleanPhone(value) !== cleanPhone(shown.value)) shown.value = formatPhone(value)
})
const options = computed(() => ({
  mask: phoneMask,
  preProcess: typedPhone,
  onMaska: (detail: MaskaDetail) => {
    shown.value = detail.masked
    const clean = cleanPhone(detail.masked)
    // Only a change of digits counts, so opening a form never marks it as changed.
    if (clean !== cleanPhone(model.value)) model.value = props.formatted && clean ? detail.masked : clean
  },
}))
</script>

<template>
  <input
    v-bind="$attrs"
    v-maska="options"
    :value="shown"
    type="tel"
    inputmode="tel"
    autocomplete="tel"
    :placeholder="($attrs.placeholder as string | undefined) ?? '0300-1234567'"
    :class="cn(fieldClass, 'tabular-nums', props.class)"
  />
</template>
