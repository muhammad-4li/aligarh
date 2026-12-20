<script setup lang="ts">
import { MessageSquareText, RefreshCw, Save, TriangleAlert } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import EmptyState from '@/components/app/EmptyState.vue'
import { Button, Card, Skeleton, Textarea } from '@/components/ui'
import { toApiError, type ApiError } from '@/lib/errors'
import { getRemarks, saveRemarks } from '../api'
import type { ExamRemarks } from '../types'

/** Each student's total and a remark for the result card. Only students with marks are listed. */
const props = defineProps<{ examId: number; classId: number }>()
const dirty = defineModel<boolean>('dirty', { default: false })

const data = ref<ExamRemarks | null>(null)
const drafts = ref<Record<number, string>>({})
const loading = ref(false)
const saving = ref(false)
const error = ref<ApiError | null>(null)

function take(result: ExamRemarks): void {
  data.value = result
  drafts.value = Object.fromEntries(result.students.map((row) => [row.id, row.remarks ?? '']))
}
async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    take(await getRemarks(props.examId, props.classId))
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch(() => [props.examId, props.classId], load, { immediate: true })

const changed = computed(() => data.value?.students.filter((row) => (drafts.value[row.id] ?? '').trim() !== (row.remarks ?? '')) ?? [])
watch(changed, (list) => (dirty.value = list.length > 0), { immediate: true })

async function save(): Promise<void> {
  saving.value = true
  try {
    take(await saveRemarks(props.examId, props.classId, changed.value.map((row) => ({ student_id: row.id, remarks: drafts.value[row.id]?.trim() || null }))))
    toast.success('The remarks are saved.')
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="grid gap-4">
    <Skeleton v-if="loading && !data" class="h-64 rounded-lg" aria-busy="true" />
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The remarks could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <Card v-else-if="data && !data.students.length">
      <EmptyState :icon="MessageSquareText" title="No marks yet" description="Enter marks first; then you can write a remark for each student." />
    </Card>
    <template v-else-if="data">
      <Card>
        <ul class="divide-y">
          <li v-for="row in data.students" :key="row.id" class="grid gap-2 px-4 py-3 md:grid-cols-[14rem_1fr]">
            <div>
              <p class="font-medium">{{ row.name }}</p>
              <p class="text-sm text-muted-foreground tabular-nums">
                {{ row.gr_no ? `${row.gr_no} · ` : '' }}{{ row.obtained }} of {{ data.total_marks }}<template v-if="row.percentage !== null"> ({{ row.percentage }}%)</template>
              </p>
            </div>
            <Textarea v-model="drafts[row.id]" rows="2" maxlength="4096" :aria-label="`Remarks for ${row.name}`" placeholder="e.g. Good progress in Mathematics; needs to read more." />
          </li>
        </ul>
      </Card>
      <div class="sticky bottom-0 z-30 -mx-4 -mb-6 border-t bg-background/95 backdrop-blur lg:-mx-8 lg:-mb-8">
        <div class="flex items-center justify-end gap-2 px-4 py-3 lg:px-8">
          <p class="mr-auto text-sm text-muted-foreground" role="status">{{ changed.length ? `${changed.length} not saved` : 'All saved' }}</p>
          <Button :disabled="!changed.length" :loading="saving" @click="save"><Save v-if="!saving" aria-hidden="true" />Save remarks</Button>
        </div>
      </div>
    </template>
  </div>
</template>
