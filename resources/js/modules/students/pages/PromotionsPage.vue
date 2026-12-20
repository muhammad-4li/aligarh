<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { ArrowUpRight, RefreshCw, Users } from '@lucide/vue'
import { computed, reactive, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Badge, Button, Card, CardContent, CardHeader, Checkbox, Label, Select, Skeleton } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { toApiError } from '@/lib/errors'
import { useClassOptions } from '@/lib/lookups/classes'
import { useAuthStore } from '@/stores/auth'
import { listPromotionStudents, promoteStudents } from '../api'
import type { PromotionStudent } from '../types'

/**
 * Move a class's students into a new session: up to the next class, or the same class to repeat
 * the year. GR numbers stay as they are.
 */
useHead({ title: 'Promotions' })
const auth = useAuthStore()
const confirm = useConfirm()
const { classes } = useClassOptions()
const sessions = computed(() => [...auth.academicSessions].sort((a, b) => (a.start ?? '').localeCompare(b.start ?? '')))
const sessionOptions = computed(() => sessions.value.map((session) => ({ value: session.id, label: session.title })))
const classOptions = computed(() => classes.value.map((item) => ({ value: item.id, label: item.name })))

const choice = reactive({ from_session: auth.academicSession?.id as number | undefined, to_session: undefined as number | undefined, from_class: undefined as number | undefined, to_class: undefined as number | undefined })
// The session after the one being left, and the next class up, as a starting point.
watch(() => choice.from_session, (from) => {
  const index = sessions.value.findIndex((session) => session.id === from)
  choice.to_session = sessions.value[index + 1]?.id
}, { immediate: true })
watch(() => choice.from_class, (from) => {
  const index = classes.value.findIndex((item) => item.id === from)
  choice.to_class = classes.value[index + 1]?.id ?? from
})

const students = ref<PromotionStudent[]>([])
const rows = reactive<Record<number, { move: boolean; section_id: number | undefined }>>({})
const loading = ref(false)
const loadError = ref<string | null>(null)
const ready = computed(() => !!choice.from_session && !!choice.to_session && !!choice.from_class && choice.from_session !== choice.to_session)

/** Sections to offer each student: those of the next class and of the class they are in now (to repeat). */
const sectionOptions = computed(() => [...new Set([choice.to_class, choice.from_class])]
  .map((id) => classes.value.find((item) => item.id === id))
  .filter((item) => item !== undefined)
  .flatMap((item) => item.sections.map((section) => ({ value: section.id, label: `${item.name} ${section.name}${item.id === choice.from_class && item.id !== choice.to_class ? ' (repeat)' : ''}` }))))
function defaultSection(student: PromotionStudent): number | undefined {
  const target = classes.value.find((item) => item.id === choice.to_class)
  return target?.sections.find((section) => section.name === student.section?.name)?.id ?? target?.sections[0]?.id
}

async function load(): Promise<void> {
  students.value = []
  if (!ready.value) return
  loading.value = true
  loadError.value = null
  try {
    students.value = await listPromotionStudents({ from_session: choice.from_session!, from_class: choice.from_class!, to_session: choice.to_session! })
    for (const key of Object.keys(rows)) delete rows[Number(key)]
    for (const student of students.value) rows[student.id] = { move: !student.moved, section_id: defaultSection(student) }
  } catch (failure) {
    loadError.value = toApiError(failure).message
  } finally {
    loading.value = false
  }
}
watch(() => [choice.from_session, choice.to_session, choice.from_class], load)
watch(() => choice.to_class, () => {
  for (const student of students.value) if (rows[student.id]) rows[student.id]!.section_id = defaultSection(student)
})

const chosen = computed(() => students.value.filter((student) => !student.moved && rows[student.id]?.move))
const problem = computed(() => {
  if (!chosen.value.length) return 'Tick the students to move.'
  if (chosen.value.some((student) => !rows[student.id]?.section_id)) return 'Choose a section for every ticked student.'
  return null
})
function tickAll(on: boolean): void {
  for (const student of students.value) if (!student.moved && rows[student.id]) rows[student.id]!.move = on
}

const saving = ref(false)
async function save(): Promise<void> {
  if (problem.value) return
  const to = sessions.value.find((session) => session.id === choice.to_session)?.title
  const count = chosen.value.length
  const ok = await confirm({
    title: `Move ${count} ${count === 1 ? 'student' : 'students'} into ${to}?`,
    description: 'Each one goes into the class and section shown. Their GR numbers stay the same. A move cannot be undone from this page.',
    confirmLabel: 'Move students',
  })
  if (!ok) return
  saving.value = true
  try {
    const result = await promoteStudents({
      from_session: choice.from_session!, to_session: choice.to_session!, from_class: choice.from_class!,
      moves: chosen.value.map((student) => ({ student_id: student.id, section_id: rows[student.id]!.section_id! })),
    })
    toast.success(`${result.moved} ${result.moved === 1 ? 'student is' : 'students are'} in ${to} now.`)
    await load()
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div>
    <PageHeader title="Promotions" description="Move a class's students into the next session: up to the next class, or the same class to repeat the year. GR numbers stay the same." />

    <Card class="mb-4">
      <CardContent class="grid gap-4 pt-5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="grid gap-1.5"><Label for="promote-from-session">From session</Label><Select id="promote-from-session" v-model="choice.from_session" :options="sessionOptions" placeholder="Choose" /></div>
        <div class="grid gap-1.5"><Label for="promote-from-class">Class</Label><Select id="promote-from-class" v-model="choice.from_class" :options="classOptions" placeholder="Choose a class" /></div>
        <div class="grid gap-1.5"><Label for="promote-to-session">Into session</Label><Select id="promote-to-session" v-model="choice.to_session" :options="sessionOptions" placeholder="Choose" /></div>
        <div class="grid gap-1.5"><Label for="promote-to-class">Up to class</Label><Select id="promote-to-class" v-model="choice.to_class" :options="classOptions" placeholder="Choose a class" /></div>
        <p v-if="choice.from_session && choice.from_session === choice.to_session" class="text-sm text-danger sm:col-span-4">Choose a different session to move into.</p>
        <p v-else-if="sessionOptions.length < 2" class="text-sm text-muted-foreground sm:col-span-4">Only one session is open to you. Add the next session under Academic sessions first.</p>
      </CardContent>
    </Card>

    <Skeleton v-if="loading" class="h-64 rounded-lg" aria-busy="true" />
    <Card v-else-if="loadError">
      <EmptyState :icon="RefreshCw" title="The students could not be loaded" :description="loadError"><Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button></EmptyState>
    </Card>
    <Card v-else-if="ready && !students.length"><EmptyState :icon="Users" title="No studying students" description="Nobody in this class is studying in the chosen session." /></Card>
    <Card v-else-if="students.length">
      <CardHeader :title="`${students.length} ${students.length === 1 ? 'student' : 'students'}`">
        <template #actions>
          <Button variant="ghost" size="sm" @click="tickAll(true)">Tick all</Button>
          <Button variant="ghost" size="sm" @click="tickAll(false)">Untick all</Button>
        </template>
      </CardHeader>
      <ul class="divide-y">
        <li v-for="student in students" :key="student.id" class="flex flex-wrap items-center gap-3 px-5 py-3">
          <Checkbox :model-value="!student.moved && rows[student.id]?.move" :disabled="student.moved" :aria-label="`Move ${student.name}`" @update:model-value="(on) => rows[student.id] && (rows[student.id]!.move = on === true)" />
          <span class="min-w-0 flex-1">
            <span class="block truncate font-medium">{{ student.name }}</span>
            <span class="block truncate text-xs text-muted-foreground">{{ [student.gr_no, student.section && `now in ${student.section.name}`].filter(Boolean).join(' · ') }}</span>
          </span>
          <Badge v-if="student.moved" tone="success">Already moved</Badge>
          <Select v-else-if="rows[student.id]" v-model="rows[student.id]!.section_id" :options="sectionOptions" :disabled="!rows[student.id]!.move" :aria-label="`Class for ${student.name}`" class="w-48" />
        </li>
      </ul>
      <div v-if="auth.can('student-migrations.create')" class="flex flex-wrap items-center justify-end gap-3 border-t px-5 py-3">
        <p v-if="problem" class="text-sm text-muted-foreground">{{ problem }}</p>
        <Button :disabled="!!problem" :loading="saving" @click="save"><ArrowUpRight v-if="!saving" aria-hidden="true" />Move {{ chosen.length }} {{ chosen.length === 1 ? 'student' : 'students' }}</Button>
      </div>
    </Card>
  </div>
</template>
