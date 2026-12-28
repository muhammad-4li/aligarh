<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { computed, ref } from 'vue'
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router'
import DateInput from '@/components/app/DateInput.vue'
import MonthInput from '@/components/app/MonthInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Label, Select, Tabs } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { dayjs } from '@/lib/dates'
import { useClassOptions } from '@/lib/lookups/classes'
import { useAuthStore } from '@/stores/auth'
import DayMarker from '../components/DayMarker.vue'
import MonthSheet from '../components/MonthSheet.vue'
import { attendanceKinds, type AttendanceKind } from '../kinds'

/**
 * Take a day's attendance, or see a month. The choices (view, date, month, class, section) live in the
 * address, so a page can be bookmarked or shared and the back button works.
 */
const props = defineProps<{ kind: AttendanceKind }>()
const config = computed(() => attendanceKinds[props.kind])
const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const confirm = useConfirm()
const { classes } = useClassOptions()
useHead({ title: computed(() => config.value.title) })

const today = dayjs().format('YYYY-MM-DD')
const canMark = computed(() => auth.can(`${config.value.permission}.make`))
const canReport = computed(() => auth.can(`${config.value.permission}.report`))
const tabs = computed(() => [
  ...(canMark.value ? [{ value: 'day', label: 'Take attendance' }] : []),
  ...(canReport.value ? [{ value: 'month', label: 'Month sheet' }] : []),
])

const text = (key: string) => (typeof route.query[key] === 'string' ? (route.query[key] as string) : undefined)
const number = (key: string) => (/^\d+$/.test(text(key) ?? '') ? Number(text(key)) : undefined)

const view = computed(() => (text('view') === 'month' || !canMark.value ? 'month' : 'day'))
const date = computed(() => (/^\d{4}-\d{2}-\d{2}$/.test(text('date') ?? '') ? text('date')! : today))
const month = computed(() => (/^\d{4}-\d{2}$/.test(text('month') ?? '') ? text('month')! : today.slice(0, 7)))
const classId = computed(() => number('class'))
const sectionId = computed(() => number('section'))

const dirty = ref(false)
async function change(patch: Record<string, string | number | undefined>): Promise<void> {
  if (dirty.value && !(await leaveUnsaved())) return
  const query = { ...route.query, ...patch }
  for (const key of Object.keys(query)) if (query[key] === undefined || query[key] === '') delete query[key]
  await router.replace({ query: query as Record<string, string> })
}
function leaveUnsaved(): Promise<boolean> {
  return confirm({ title: 'Leave without saving?', description: 'The attendance you marked is not saved yet.', confirmLabel: 'Leave', cancelLabel: 'Keep marking', danger: true })
}
onBeforeRouteLeave(async () => (dirty.value ? leaveUnsaved() : true))

const NONE = 'all'
const classOptions = computed(() => classes.value.map((item) => ({ value: String(item.id), label: item.name })))
const sectionOptions = computed(() => [
  { value: NONE, label: 'All sections' },
  ...(classes.value.find((item) => item.id === classId.value)?.sections ?? []).map((section) => ({ value: String(section.id), label: section.name })),
])

const classQuery = computed(() => (config.value.byClass ? { class_id: classId.value, section_id: sectionId.value } : {}))
const ready = computed(() => !config.value.byClass || classId.value !== undefined)
const dayQuery = computed(() => (ready.value ? { date: date.value, ...classQuery.value } : null))
const monthQuery = computed(() => (ready.value ? { month: month.value, ...classQuery.value } : null))
const heading = computed(() => {
  if (!config.value.byClass) return config.value.title
  const chosen = classes.value.find((item) => item.id === classId.value)
  const section = chosen?.sections.find((item) => item.id === sectionId.value)
  return [config.value.title, chosen?.name, section ? `Section ${section.name}` : null].filter(Boolean).join(', ')
})
const weekendNote = computed(() => config.value.byClass && view.value === 'day' && [0, 6].includes(dayjs(date.value).day()))
</script>

<template>
  <div>
    <PageHeader :title="config.title" :description="config.byClass ? 'Class by class, Monday to Friday.' : undefined" />

    <p v-if="!tabs.length" class="text-sm text-muted-foreground">You can open this page, but you may not take attendance or see the month sheet. Ask an administrator if you need to.</p>

    <Tabs v-else :model-value="view" :tabs="tabs" @update:model-value="(value) => change({ view: value === 'month' ? 'month' : undefined })">
      <template v-for="tab in ['day', 'month']" :key="tab" #[tab]>
        <div class="grid gap-4">
          <div class="flex flex-wrap items-end gap-3 print:hidden">
            <div v-if="tab === 'day'" class="grid gap-1.5">
              <Label for="attendance-date">Day</Label>
              <DateInput id="attendance-date" :model-value="date" :max="today" class="w-44" @update:model-value="(value) => value && change({ date: value === today ? undefined : value })" />
            </div>
            <div v-else class="grid gap-1.5">
              <Label for="attendance-month">Month</Label>
              <MonthInput id="attendance-month" :model-value="month" :max="today.slice(0, 7)" class="w-44" @update:model-value="(value) => value && change({ month: value })" />
            </div>
            <template v-if="config.byClass">
              <div class="grid gap-1.5">
                <Label for="attendance-class">Class</Label>
                <Select id="attendance-class" :model-value="classId !== undefined ? String(classId) : undefined" :options="classOptions" placeholder="Choose a class" class="w-44" @update:model-value="(value) => change({ class: value, section: undefined })" />
              </div>
              <div class="grid gap-1.5">
                <Label for="attendance-section">Section</Label>
                <Select id="attendance-section" :model-value="sectionId !== undefined ? String(sectionId) : NONE" :options="sectionOptions" :disabled="classId === undefined" class="w-40" @update:model-value="(value) => change({ section: value === NONE ? undefined : value })" />
              </div>
            </template>
          </div>

          <template v-if="tab === 'day'">
            <p v-if="weekendNote" class="text-sm text-muted-foreground">{{ dayjs(date).format('dddd') }} is a weekend day. Choose a weekday.</p>
            <DayMarker v-else v-model:dirty="dirty" :config="config" :query="dayQuery" :can-save="canMark" />
          </template>
          <MonthSheet v-else :config="config" :query="monthQuery" :heading="heading" />
        </div>
      </template>
    </Tabs>
  </div>
</template>
