<script setup lang="ts">
import { ImageDown, Printer, RefreshCw, TriangleAlert } from '@lucide/vue'
import { useHead } from '@unhead/vue'
import { toPng } from 'html-to-image'
import fileDownload from 'js-file-download'
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, Skeleton } from '@/components/ui'
import { toApiError, type ApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import { getIdCard } from '../api'
import StudentIdCard from '../components/StudentIdCard.vue'
import type { IdCard } from '../types'

const props = defineProps<{ studentId: number }>()
const auth = useAuthStore()
const card = ref<IdCard | null>(null)
const loading = ref(true)
const saving = ref(false)
const error = ref<ApiError | null>(null)
const sheet = ref<HTMLElement | null>(null)

useHead({ title: computed(() => (card.value ? `ID card · ${card.value.student.name}` : 'ID card')) })

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    card.value = await getIdCard(props.studentId)
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

function print(): void {
  window.print()
}

/** A picture of both sides, for card printers or sending on WhatsApp. */
async function downloadPicture(): Promise<void> {
  if (!sheet.value || !card.value) return
  saving.value = true
  try {
    const url = await toPng(sheet.value, { pixelRatio: 3, backgroundColor: '#ffffff' })
    const blob = await (await fetch(url)).blob()
    fileDownload(blob, `ID card ${card.value.student.gr_no ?? card.value.student.name}.png`)
  } catch {
    toast.error('The picture could not be made. Try Print instead.')
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div>
    <div v-if="loading" class="grid gap-6" aria-busy="true" aria-label="Loading the ID card">
      <Skeleton class="h-16 rounded-lg" /><Skeleton class="h-56 w-96 rounded-lg" />
    </div>

    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" :title="error.status === 404 ? 'Student not found' : 'The ID card could not be loaded'" :description="error.message">
        <Button v-if="error.status !== 404" variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
        <Button as-child variant="outline"><RouterLink :to="{ name: 'students' }">Back to students</RouterLink></Button>
      </EmptyState>
    </Card>

    <template v-else-if="card">
      <PageHeader class="print:hidden" :title="`ID card: ${card.student.name}`" description="Print on card paper, or download a picture for a card printer.">
        <template #breadcrumbs>
          <Breadcrumbs
            :items="[
              { label: 'Students', to: { name: 'students' } },
              ...(auth.can('students.profile') ? [{ label: card.student.name, to: { name: 'student', params: { id: card.student.id } } }] : [{ label: card.student.name }]),
              { label: 'ID card' },
            ]"
          />
        </template>
        <template #actions>
          <Button variant="outline" :loading="saving" @click="downloadPicture"><ImageDown v-if="!saving" aria-hidden="true" />Download picture</Button>
          <Button @click="print"><Printer aria-hidden="true" />Print</Button>
        </template>
      </PageHeader>
      <p v-if="!card.student.photo_url" class="mb-4 text-sm text-warning print:hidden">This student has no photo yet. Add one on the edit page before printing.</p>
      <div ref="sheet" class="inline-block bg-white p-4 print:p-0"><StudentIdCard :card="card" /></div>
    </template>
  </div>
</template>
