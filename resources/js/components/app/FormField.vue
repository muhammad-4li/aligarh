<script setup lang="ts">
import { computed, useId } from 'vue'
import Label from '@/components/ui/Label.vue'

/**
 * Label above, field in the slot, hint or error below, all wired for screen readers.
 * The slot receives the ids to put on the control:
 *   <FormField label="Name" :error="errors.name" v-slot="field"><Input v-bind="field" v-model="name" /></FormField>
 */
const props = defineProps<{ label: string; error?: string; hint?: string; required?: boolean; id?: string }>()
const generated = useId()
const inputId = computed(() => props.id ?? `field-${generated}`)
const describedBy = computed(() => (props.error ? `${inputId.value}-error` : props.hint ? `${inputId.value}-hint` : undefined))

/** Attributes for the control; written out so the aria-* names reach the element unchanged. */
const control = computed(() => ({
  id: inputId.value,
  'aria-invalid': props.error ? true : undefined,
  'aria-describedby': describedBy.value,
  'aria-required': props.required || undefined,
}))
</script>

<template>
  <div class="grid content-start gap-1.5">
    <Label :for="inputId" :required="required">{{ label }}</Label>
    <slot v-bind="control" />
    <p v-if="error" :id="`${inputId}-error`" class="text-xs font-medium text-danger">{{ error }}</p>
    <p v-else-if="hint" :id="`${inputId}-hint`" class="text-xs text-muted-foreground">{{ hint }}</p>
  </div>
</template>
