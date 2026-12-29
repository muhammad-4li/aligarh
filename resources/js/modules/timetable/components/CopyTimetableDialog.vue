<script setup lang="ts">
import { Copy } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import FormField from '@/components/app/FormField.vue'
import { Alert, Button, Dialog, Select } from '@/components/ui'
import { toApiError } from '@/lib/errors'
import type { ClassOption } from '@/lib/lookups/classes'
import { copyTimetable } from '../api'

/** Copy a section's week to another section. Teachers are not copied: they teach this section at those times. */
const props = defineProps<{ classes: ClassOption[]; classId: number; section: { id: number; name: string } }>()
const emit = defineEmits<{ copied: [] }>()
const open = defineModel<boolean>('open', { default: false })

const className = computed(() => props.classes.find((item) => item.id === props.classId)?.name ?? '')
/** Sections of the same class first. */
const options = computed(() => [...props.classes].sort((a, b) => Number(b.id === props.classId) - Number(a.id === props.classId))
  .flatMap((item) => item.sections.filter((section) => section.id !== props.section.id).map((section) => ({ value: String(section.id), label: `${item.name} ${section.name}` }))))
const to = ref<string>()
const saving = ref(false)
const problem = ref('')
const skipped = ref<string[]>([])
watch(open, (isOpen) => {
  if (!isOpen) return
  to.value = undefined
  problem.value = ''
  skipped.value = []
}, { immediate: true })

async function copy(): Promise<void> {
  saving.value = true
  problem.value = ''
  try {
    const result = await copyTimetable(props.section.id, Number(to.value))
    toast.success(`${result.made} ${result.made === 1 ? 'period is' : 'periods are'} copied to ${options.value.find((item) => item.value === to.value)?.label}.`)
    emit('copied')
    skipped.value = result.skipped
    if (!result.skipped.length) open.value = false
  } catch (failure) {
    problem.value = toApiError(failure).message
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <Dialog v-model:open="open" :title="`Copy the week of ${className} ${section.name}`" description="Subjects and times are copied. Teachers are left empty, because they teach this section at those times.">
    <Alert v-if="skipped.length" tone="warning" title="Left out"><ul class="max-h-60 list-disc overflow-y-auto pl-4"><li v-for="line in skipped" :key="line">{{ line }}</li></ul></Alert>
    <div v-else class="grid gap-3">
      <FormField v-slot="f" label="To section" hint="In another class, a period goes to the subject with the same name. Periods already there are kept."><Select v-bind="f" v-model="to" :options="options" placeholder="Choose a section" /></FormField>
      <p v-if="problem" role="alert" class="text-sm font-medium text-danger">{{ problem }}</p>
    </div>
    <template #footer>
      <Button variant="outline" @click="open = false">{{ skipped.length ? 'Close' : 'Cancel' }}</Button>
      <Button v-if="!skipped.length" :disabled="!to" :loading="saving" @click="copy"><Copy v-if="!saving" aria-hidden="true" />Copy</Button>
    </template>
  </Dialog>
</template>
