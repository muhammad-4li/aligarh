<script setup lang="ts">
import { CalendarRange, Plus, RefreshCw, TriangleAlert } from '@lucide/vue'
import { onMounted, ref } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import DateInput from '@/components/app/DateInput.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import FormField from '@/components/app/FormField.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Badge, Button, Card, Dialog, Skeleton } from '@/components/ui'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { useServerForm } from '@/lib/form'
import { useAuthStore } from '@/stores/auth'
import { addAcademicSession, listAcademicSessions } from '../api'
import type { AcademicSessionRow } from '../types'

/** School years. Only developers add them, as in the classic screens. */
const auth = useAuthStore()
const sessions = ref<AcademicSessionRow[]>([])
const loading = ref(true)
const error = ref<ApiError | null>(null)
const open = ref(false)

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    sessions.value = await listAcademicSessions()
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

const schema = z
  .object({
    start: z.string({ error: 'Choose the first day.' }).min(1, 'Choose the first day.'),
    end: z.string({ error: 'Choose the last day.' }).min(1, 'Choose the last day.'),
  })
  .refine((v) => v.end > v.start, { path: ['end'], message: 'The session must end after it starts.' })

function nextYear() {
  const latest = sessions.value[0]
  const start = latest?.end ? dayjs(latest.end).add(1, 'day') : dayjs().month(3).date(1)
  return { start: start.format('YYYY-MM-DD'), end: start.add(1, 'year').subtract(1, 'day').format('YYYY-MM-DD') }
}

const { form, submit, submitting } = useServerForm(schema, { initialValues: { start: '', end: '' } }, async (values) => {
  const added = await addAcademicSession(values)
  toast.success(`Session ${added.title} is added. Users who should work in it need it allowed on their account.`)
  open.value = false
  await load()
})
const [start, startAttrs] = form.defineField('start')
const [end, endAttrs] = form.defineField('end')

function openAdd(): void {
  form.resetForm({ values: nextYear() })
  open.value = true
}
</script>

<template>
  <div>
    <PageHeader title="Academic sessions" description="School years. Students, fees and attendance belong to a session.">
      <template #actions><Button @click="openAdd"><Plus aria-hidden="true" />Add a session</Button></template>
    </PageHeader>

    <div v-if="loading" aria-busy="true" aria-label="Loading sessions"><Skeleton class="h-48 rounded-lg" /></div>

    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The sessions could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>

    <Card v-else-if="sessions.length === 0"><EmptyState :icon="CalendarRange" title="No sessions yet" /></Card>

    <Card v-else>
      <ul class="divide-y">
        <li v-for="session in sessions" :key="session.id" class="flex items-center justify-between gap-4 px-5 py-3">
          <div>
            <p class="font-medium">{{ session.title }}</p>
            <p class="text-sm text-muted-foreground">{{ formatDate(session.start) }} to {{ formatDate(session.end) }}</p>
          </div>
          <Badge v-if="auth.academicSession?.id === session.id" tone="success">You are working in this one</Badge>
        </li>
      </ul>
    </Card>

    <Dialog v-model:open="open" title="Add an academic session" description="The title is made from the years, e.g. 2026-2027. Dates may not overlap another session.">
      <form id="session-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
        <FormField v-slot="f" label="First day" required :error="form.errors.value.start">
          <DateInput v-model="start" v-bind="{ ...f, ...startAttrs }" />
        </FormField>
        <FormField v-slot="f" label="Last day" required :error="form.errors.value.end">
          <DateInput v-model="end" v-bind="{ ...f, ...endAttrs }" />
        </FormField>
      </form>
      <template #footer>
        <Button variant="outline" @click="open = false">Cancel</Button>
        <Button type="submit" form="session-form" :loading="submitting"><Plus v-if="!submitting" aria-hidden="true" />Add session</Button>
      </template>
    </Dialog>
  </div>
</template>
