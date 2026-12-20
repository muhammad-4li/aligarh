<script setup lang="ts">
import { BookOpen, Pencil, Plus, RefreshCw, TriangleAlert } from '@lucide/vue'
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Badge, Button, Card, Select, Skeleton } from '@/components/ui'
import { toApiError, type ApiError } from '@/lib/errors'
import { useClassOptions } from '@/lib/lookups/classes'
import { useAuthStore } from '@/stores/auth'
import { listSubjects } from '../api'
import SubjectFormDialog from '../components/SubjectFormDialog.vue'
import type { Subject } from '../types'

const auth = useAuthStore()
const { classes, ready } = useClassOptions()
const route = useRoute()
const router = useRouter()
/** The chosen class is kept in the address (?class=2), so a refresh or a shared link shows the same class. */
const classParam = computed<string | undefined>({
  get: () => (typeof route.query.class === 'string' ? route.query.class : undefined),
  set: (value) => void router.replace({ query: { ...route.query, class: value } }),
})
const classId = computed(() => (classParam.value ? Number(classParam.value) : undefined))

const subjects = ref<Subject[]>([])
const loading = ref(true)
const error = ref<ApiError | null>(null)
const dialogOpen = ref(false)
const editing = ref<Subject | null>(null)

async function load(): Promise<void> {
  if (!classId.value) return
  loading.value = true
  error.value = null
  try {
    subjects.value = await listSubjects(classId.value)
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  await ready.catch(() => undefined)
  // Start on the first class, so the page is never empty.
  if (!classId.value && classes.value.length) classParam.value = String(classes.value[0]!.id)
  else await load()
  if (!classes.value.length) loading.value = false
})
watch(classId, load)

const classOptions = computed(() => classes.value.map((item) => ({ value: String(item.id), label: item.name })))
const className = computed(() => classes.value.find((item) => item.id === classId.value)?.name ?? '')

function open(subject: Subject | null): void {
  editing.value = subject
  dialogOpen.value = true
}
function onSaved(saved: Subject): void {
  if (saved.class_id !== classId.value) classParam.value = String(saved.class_id)
  else load()
}
</script>

<template>
  <div>
    <PageHeader title="Subjects" description="What each class studies, the book used and who teaches it.">
      <template #actions>
        <Select :model-value="classParam" :options="classOptions" class="w-44" aria-label="Class" @update:model-value="(value) => (classParam = value)" />
        <Button v-if="auth.can('manage-subjects.add')" @click="open(null)"><Plus aria-hidden="true" />Add a subject</Button>
      </template>
    </PageHeader>

    <div v-if="loading" class="grid gap-3" aria-busy="true" aria-label="Loading subjects"><Skeleton v-for="n in 4" :key="n" class="h-16 rounded-lg" /></div>

    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The subjects could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>

    <Card v-else-if="subjects.length === 0">
      <EmptyState :icon="BookOpen" :title="classes.length ? `No subjects for ${className} yet` : 'Add a class first'" :description="classes.length ? 'Add the subjects this class studies.' : 'Subjects belong to a class.'">
        <Button v-if="classes.length && auth.can('manage-subjects.add')" @click="open(null)"><Plus aria-hidden="true" />Add a subject</Button>
      </EmptyState>
    </Card>

    <Card v-else>
      <ul class="divide-y">
        <li v-for="subject in subjects" :key="subject.id" class="flex items-start gap-4 px-5 py-4">
          <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-navy-50 text-primary dark:bg-navy-800/60"><BookOpen class="size-5" aria-hidden="true" /></span>
          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
              <p class="font-medium">{{ subject.name }}</p>
              <Badge v-if="!subject.examinable">No exams</Badge>
              <Badge v-for="part in subject.mark_parts" :key="part.name" tone="info">{{ part.name }} {{ part.marks }}</Badge>
            </div>
            <p class="truncate text-sm text-muted-foreground">{{ subject.book }}</p>
            <p class="text-xs text-muted-foreground">{{ subject.teacher?.name ?? 'No subject teacher' }}</p>
          </div>
          <Button v-if="auth.can('manage-subjects.edit')" variant="ghost" size="icon-sm" :aria-label="`Edit ${subject.name}`" @click="open(subject)"><Pencil aria-hidden="true" /></Button>
        </li>
      </ul>
    </Card>

    <SubjectFormDialog v-model:open="dialogOpen" :classes="classes" :class-id="classId" :subject="editing" @saved="onSaved" />
  </div>
</template>
