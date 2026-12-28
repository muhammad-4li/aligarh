<script setup lang="ts">
import { vMaska } from 'maska/vue'
import { computed, type HTMLAttributes } from 'vue'
import { fieldClass } from '@/components/ui/variants'
import { cn } from '@/lib/cn'
import { CNIC_MASK } from '@/lib/contact'

/** A CNIC number, typed as digits and shown (and saved) as 42101-1234567-1. */
defineOptions({ inheritAttrs: false })
const props = defineProps<{ class?: HTMLAttributes['class'] }>()
const model = defineModel<string | null>()
// An older record may hold a passport or other number with letters: leave that as it is.
const mask = computed(() => (/[^\d\s-]/.test(model.value ?? '') ? undefined : CNIC_MASK))
</script>

<template>
  <input
    v-bind="$attrs"
    v-model="model"
    v-maska="mask"
    inputmode="numeric"
    autocomplete="off"
    :placeholder="($attrs.placeholder as string | undefined) ?? '42101-1234567-1'"
    :class="cn(fieldClass, 'tabular-nums', props.class)"
  />
</template>
