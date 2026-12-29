<script setup lang="ts">
import { vMaska } from 'maska/vue'
import { computed, type HTMLAttributes } from 'vue'
import { fieldClass } from '@/components/ui/variants'
import { cn } from '@/lib/cn'
import { CNIC_MASK } from '@/lib/contact'

/** A CNIC number, typed as digits and shown (and saved) as 42101-1234567-1. With a letter it is a passport or other number, without dashes. */
defineOptions({ inheritAttrs: false })
const props = defineProps<{ class?: HTMLAttributes['class'] }>()
const model = defineModel<string | null>()
const byText = (typed: string): string => (/[a-z]/i.test(typed) ? '*'.repeat(20) : CNIC_MASK)
// An older record may hold something else (AB-123/4): leave that as it is.
const mask = computed(() => (/^([\d\s-]*|[a-z\d]{1,20})$/i.test(model.value ?? '') ? { mask: byText } : undefined))
</script>

<template>
  <input
    v-bind="$attrs"
    v-model="model"
    v-maska="mask"
    autocomplete="off"
    :placeholder="($attrs.placeholder as string | undefined) ?? '42101-1234567-1'"
    :class="cn(fieldClass, 'tabular-nums', props.class)"
  />
</template>
