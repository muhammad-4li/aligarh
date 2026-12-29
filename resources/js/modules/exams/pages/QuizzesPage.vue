<script setup lang="ts">
import { EllipsisVertical, ListChecks, Pencil, Plus, Trash2 } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { toast } from 'vue-sonner'
import DataTable from '@/components/app/DataTable.vue'
import DateRangeInput, { type DateRangeValue } from '@/components/app/DateRangeInput.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import FormField from '@/components/app/FormField.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { Button, ChoiceGroup, DropdownMenu, DropdownMenuItem, DropdownMenuSeparator, Select } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { useTable } from '@/composables/useTable'
import { formatDate } from '@/lib/dates'
import { toApiError } from '@/lib/errors'
import { useClassOptions } from '@/lib/lookups/classes'
import { useTeacherOptions } from '@/lib/lookups/teachers'
import { ALL, anyOption, choiceTag, filterSetter, idOptions, tagList } from '@/lib/filters'
import { useAuthStore } from '@/stores/auth'
import { deleteQuiz, listClassSubjects, listQuizzes } from '../api'
import QuizFormDialog from '../components/QuizFormDialog.vue'
import type { IdName, Quiz } from '../types'

const auth = useAuthStore()
const confirm = useConfirm()
const { classes } = useClassOptions()
const table = useTable(listQuizzes, { defaultSort: '-date' })
const { state } = table
const set = filterSetter(state)

const formOpen = ref(false)
const editing = ref<Quiz | null>(null)
function openForm(quiz: Quiz | null): void {
  editing.value = quiz
  formOpen.value = true
}
async function remove(quiz: Quiz): Promise<void> {
  const yes = await confirm({
    title: `Delete ${quiz.title}?`,
    description: quiz.marked ? `The marks of ${quiz.marked} ${quiz.marked === 1 ? 'student are' : 'students are'} deleted too. This cannot be undone.` : 'This cannot be undone.',
    confirmLabel: 'Delete quiz',
    danger: true,
  })
  if (!yes) return
  try {
    await deleteQuiz(quiz.id)
    toast.success('The quiz is deleted.')
    table.load()
  } catch (failure) {
    toast.error(toApiError(failure).message)
  }
}

const { teachers } = useTeacherOptions()
const subjects = ref<IdName[]>([])
watch(() => state.filters.class_id, async (id) => {
  subjects.value = []
  const list = id ? await listClassSubjects(Number(id)).catch(() => []) : []
  // Another class may have been chosen while this one loaded.
  if (state.filters.class_id === id) subjects.value = list
}, { immediate: true })

const classOptions = computed(() => idOptions('All classes', classes.value))
const sectionOptions = computed(() => idOptions('All sections', classes.value.find((item) => String(item.id) === state.filters.class_id)?.sections ?? []))
const subjectOptions = computed(() => idOptions('All subjects', subjects.value))
const teacherOptions = computed(() => idOptions('All teachers', teachers.value))
const markedOptions = [anyOption(), { value: '1', label: 'Entered' }, { value: '0', label: 'Not entered' }]
const tags = computed(() => {
  const on = state.filters
  return tagList(
    choiceTag('section_id', on.section_id, sectionOptions.value, 'Section'),
    choiceTag('subject_id', on.subject_id, subjectOptions.value),
    choiceTag('teacher_id', on.teacher_id, teacherOptions.value),
    choiceTag('marked', on.marked, markedOptions, 'Marks'),
  )
})
const columns: Column[] = [
  { key: 'title', label: 'Quiz', sort: true, primary: true },
  { key: 'date', label: 'Date', sort: true },
  { key: 'class', label: 'Class' },
  { key: 'marked', label: 'Marks', class: 'hidden md:table-cell' },
  { key: 'actions', label: 'Actions', align: 'right' },
]
const rows = computed(() => table.rows.value as unknown as Array<Quiz & Record<string, unknown>>)
const total = computed(() => table.meta.value?.total)
const canEdit = computed(() => auth.can('quizzes.edit'))
const canDelete = computed(() => auth.can('quizzes.delete'))
const canMarks = computed(() => auth.can('quizresult.index'))
</script>

<template>
  <div>
    <PageHeader title="Quizzes" :description="total === undefined ? undefined : `${total.toLocaleString()} ${total === 1 ? 'quiz' : 'quizzes'} in this session`">
      <template #actions>
        <Button v-if="auth.can('quizzes.create')" @click="openForm(null)"><Plus aria-hidden="true" />Add a quiz</Button>
      </template>
    </PageHeader>

    <DataTable
      v-model:page="state.page"
      v-model:per-page="state.perPage"
      caption="Quizzes"
      row-key="id"
      :columns="columns"
      :rows="rows"
      :meta="table.meta.value"
      :loading="table.loading.value"
      :error="table.error.value"
      :sort-direction="table.sortDirection"
      :filtered="table.hasFilters.value"
      empty-title="No quizzes yet"
      empty-description="Add a short class test here, then enter each student's marks."
      @sort="table.toggleSort"
      @retry="table.load"
      @clear-filters="table.clearFilters"
    >
      <template #toolbar>
        <FilterBar
          v-model:search="state.search"
          placeholder="Quiz title"
          :active="table.hasFilters.value"
          :tags="tags"
          @clear="table.clearFilters"
          @remove="table.removeFilters"
        >
          <Select :model-value="state.filters.class_id ?? ALL" :options="classOptions" class="w-40" aria-label="Class" @update:model-value="(value) => set({ class_id: value, section_id: undefined, subject_id: undefined })" />
          <DateRangeInput :model-value="{ from: state.filters.from, to: state.filters.to }" label="Quiz dates" class="w-56" @update:model-value="(range: DateRangeValue) => set({ from: range.from, to: range.to })" />

          <template #more>
            <FormField v-slot="f" label="Section" :hint="state.filters.class_id ? undefined : 'Choose a class first.'">
              <Select v-bind="f" :model-value="state.filters.section_id ?? ALL" :options="sectionOptions" :disabled="!state.filters.class_id" @update:model-value="(value) => set({ section_id: value })" />
            </FormField>
            <FormField v-slot="f" label="Subject" :hint="state.filters.class_id ? undefined : 'Choose a class first.'">
              <Select v-bind="f" :model-value="state.filters.subject_id ?? ALL" :options="subjectOptions" :disabled="!state.filters.class_id" @update:model-value="(value) => set({ subject_id: value })" />
            </FormField>
            <FormField v-slot="f" label="Teacher">
              <Select v-bind="f" :model-value="state.filters.teacher_id ?? ALL" :options="teacherOptions" @update:model-value="(value) => set({ teacher_id: value })" />
            </FormField>
            <FormField v-slot="f" label="Marks">
              <ChoiceGroup v-bind="f" :model-value="state.filters.marked ?? ALL" :options="markedOptions" aria-label="Marks" @update:model-value="(value) => set({ marked: value })" />
            </FormField>
          </template>
        </FilterBar>
      </template>
      <template #cell-title="{ row }">
        <RouterLink v-if="canMarks" :to="{ name: 'quiz-marks', params: { id: row.id } }" class="block truncate font-medium hover:underline">{{ row.title }}</RouterLink>
        <span v-else class="block truncate font-medium">{{ row.title }}</span>
        <span class="block truncate text-xs text-muted-foreground"><template v-if="row.subject">{{ row.subject.name }} · </template>Out of {{ row.total_marks }}<template v-if="row.teacher"> · {{ row.teacher.name }}</template></span>
      </template>
      <template #cell-date="{ row }"><span class="whitespace-nowrap">{{ formatDate(row.date) }}</span></template>
      <template #cell-class="{ row }">{{ row.class?.name ?? '–' }}{{ row.section ? ` ${row.section.name}` : '' }}</template>
      <template #cell-marked="{ row }">{{ row.marked ? `${row.marked} entered` : 'Not entered' }}</template>
      <template #cell-actions="{ row }">
        <DropdownMenu v-if="canMarks || canEdit || canDelete">
          <template #trigger>
            <Button variant="ghost" size="icon-sm" :aria-label="`Actions for ${row.title}`"><EllipsisVertical aria-hidden="true" /></Button>
          </template>
          <DropdownMenuItem v-if="canMarks" as-child>
            <RouterLink :to="{ name: 'quiz-marks', params: { id: row.id } }"><ListChecks aria-hidden="true" />Marks</RouterLink>
          </DropdownMenuItem>
          <DropdownMenuItem v-if="canEdit" @select="openForm(row)"><Pencil aria-hidden="true" />Edit</DropdownMenuItem>
          <template v-if="canDelete">
            <DropdownMenuSeparator v-if="canMarks || canEdit" />
            <DropdownMenuItem class="text-danger" @select="remove(row)"><Trash2 aria-hidden="true" />Delete</DropdownMenuItem>
          </template>
        </DropdownMenu>
      </template>
    </DataTable>

    <QuizFormDialog v-model:open="formOpen" :quiz="editing" @saved="table.load" />
  </div>
</template>
