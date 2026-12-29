<script setup lang="ts">
import { Copy } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import FormField from '@/components/app/FormField.vue'
import { Alert, Button, Checkbox, Dialog, Select, Skeleton } from '@/components/ui'
import { toApiError } from '@/lib/errors'
import type { ClassOption } from '@/lib/lookups/classes'
import { copySubjects, listSubjects, type CopyResult } from '../api'
import type { Subject } from '../types'

/** Give a class the subjects of another class, with their books and marks. */
const props = defineProps<{ classes: ClassOption[]; classId: number; className: string; existing: Subject[] }>()
const emit = defineEmits<{ copied: [] }>()
const open = defineModel<boolean>('open', { default: false })

const from = ref<string>()
const subjects = ref<Subject[]>([])
const chosen = ref<Set<number>>(new Set())
const teachers = ref(false)
const loading = ref(false)
const saving = ref(false)
const problem = ref('')
const result = ref<CopyResult | null>(null)

const classOptions = computed(() => props.classes.filter((item) => item.id !== props.classId).map((item) => ({ value: String(item.id), label: item.name })))
const taken = computed(() => new Set(props.existing.map((subject) => subject.name.trim().toLowerCase())))
const isTaken = (subject: Subject) => taken.value.has(subject.name.trim().toLowerCase())

watch(open, (isOpen) => {
  if (!isOpen) return
  from.value = undefined
  subjects.value = []
  chosen.value = new Set()
  teachers.value = false
  problem.value = ''
  result.value = null
})
watch(from, async (id) => {
  if (!id) return
  loading.value = true
  problem.value = ''
  try {
    const list = await listSubjects(Number(id))
    if (id !== from.value) return
    subjects.value = list
    chosen.value = new Set(list.filter((subject) => !isTaken(subject)).map((subject) => subject.id))
  } catch (failure) {
    problem.value = toApiError(failure).message
  } finally {
    if (id === from.value) loading.value = false
  }
})
function toggle(id: number, on: boolean): void {
  const next = new Set(chosen.value)
  if (on) next.add(id)
  else next.delete(id)
  chosen.value = next
}
async function copy(): Promise<void> {
  saving.value = true
  problem.value = ''
  try {
    const done = await copySubjects({ from_class_id: Number(from.value), to_class_id: props.classId, subject_ids: [...chosen.value], teachers: teachers.value })
    toast.success(`${done.made} ${done.made === 1 ? 'subject is' : 'subjects are'} copied to ${props.className}.`)
    emit('copied')
    if (done.skipped.length) result.value = done
    else open.value = false
  } catch (failure) {
    problem.value = toApiError(failure).message
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <Dialog v-model:open="open" :title="`Copy subjects to ${className}`" description="With the book and the marks of each subject.">
    <Alert v-if="result" tone="warning" title="Left out"><ul class="list-disc pl-4"><li v-for="line in result.skipped" :key="line">{{ line }}</li></ul></Alert>
    <div v-else class="grid gap-4">
      <FormField v-slot="f" label="From class"><Select v-bind="f" v-model="from" :options="classOptions" placeholder="Choose a class" /></FormField>
      <Skeleton v-if="loading" class="h-32 rounded-lg" />
      <p v-else-if="from && !subjects.length && !problem" class="text-sm text-muted-foreground">This class has no subjects.</p>
      <template v-else-if="subjects.length">
        <ul class="grid max-h-72 gap-1 overflow-y-auto rounded-md border p-2">
          <li v-for="subject in subjects" :key="subject.id">
            <label class="flex items-center gap-2.5 rounded px-2 py-1.5 text-sm hover:bg-muted">
              <Checkbox :model-value="chosen.has(subject.id)" :disabled="isTaken(subject)" @update:model-value="(on) => toggle(subject.id, on === true)" />
              <span class="font-medium">{{ subject.name }}</span>
              <span class="truncate text-xs text-muted-foreground">{{ isTaken(subject) ? 'already there' : subject.book }}</span>
            </label>
          </li>
        </ul>
        <label class="flex items-center gap-2.5 text-sm"><Checkbox v-model="teachers" />Also copy the subject teachers</label>
      </template>
      <p v-if="problem" role="alert" class="text-sm font-medium text-danger">{{ problem }}</p>
    </div>
    <template #footer>
      <Button variant="outline" @click="open = false">{{ result ? 'Close' : 'Cancel' }}</Button>
      <Button v-if="!result" :disabled="!chosen.size || loading" :loading="saving" @click="copy"><Copy v-if="!saving" aria-hidden="true" />Copy {{ chosen.size || '' }} {{ chosen.size === 1 ? 'subject' : 'subjects' }}</Button>
    </template>
  </Dialog>
</template>
