<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { Megaphone, Plus, RefreshCw, Trash2, TriangleAlert } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Badge, Button, Card, CardContent, Skeleton, Tabs } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { dayjs, formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import { deleteNotice, listNotices } from '../api'
import NoticeFormDialog from '../components/NoticeFormDialog.vue'
import type { Notice } from '../types'

/** The notice board: notices that are up now, and ones that have ended. */
useHead({ title: 'Notice board' })
const auth = useAuthStore()
const confirm = useConfirm()
const tab = ref<'running' | 'ended'>('running')
const notices = ref<Notice[]>([])
const loading = ref(true)
const error = ref<ApiError | null>(null)
const formOpen = ref(false)

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    notices.value = await listNotices(tab.value)
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch(tab, load, { immediate: true })

function untilText(notice: Notice): string {
  const days = dayjs(notice.till_date).diff(dayjs().startOf('day'), 'day')
  if (!notice.running) return `Ended ${formatDate(notice.till_date)}`
  if (days === 0) return 'Last day today'
  return `Until ${formatDate(notice.till_date)}`
}

async function remove(notice: Notice): Promise<void> {
  const ok = await confirm({
    title: `Take down "${notice.title}"?`,
    description: 'It goes from the notice board, the dashboard and the guardian app. This cannot be undone.',
    confirmLabel: 'Take down',
    danger: true,
  })
  if (!ok) return
  try {
    await deleteNotice(notice.id)
    notices.value = notices.value.filter((item) => item.id !== notice.id)
    toast.success(`"${notice.title}" is taken down.`)
  } catch (failure) {
    toast.error(toApiError(failure).message)
  }
}
function onSaved(): void {
  if (tab.value === 'running') void load()
  else tab.value = 'running'
}
const tabs = [{ value: 'running', label: 'Up now' }, { value: 'ended', label: 'Ended' }]
const emptyText = computed(() => (tab.value === 'running' ? 'No notices are up now.' : 'No notices have ended yet.'))
</script>

<template>
  <div>
    <PageHeader title="Notice board" description="Notices show on the dashboard and in the guardian app until their last day.">
      <template #actions>
        <Button v-if="auth.can('noticeboard.create')" @click="formOpen = true"><Plus aria-hidden="true" />Put up a notice</Button>
      </template>
    </PageHeader>

    <Tabs :model-value="tab" :tabs="tabs" class="mb-4" @update:model-value="(value) => (tab = value === 'ended' ? 'ended' : 'running')" />

    <div v-if="loading" class="grid gap-3"><Skeleton v-for="n in 3" :key="n" class="h-28 rounded-lg" /></div>
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The notices could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <Card v-else-if="!notices.length"><EmptyState :icon="Megaphone" :title="emptyText" /></Card>
    <div v-else class="grid gap-3">
      <Card v-for="notice in notices" :key="notice.id">
        <CardContent class="grid gap-2 py-4">
          <div class="flex flex-wrap items-start gap-2">
            <h2 class="min-w-0 flex-1 font-semibold">{{ notice.title }}</h2>
            <Badge :tone="notice.running ? 'success' : 'neutral'">{{ untilText(notice) }}</Badge>
            <Button v-if="auth.can('noticeboard.delete')" variant="ghost" size="icon-sm" :aria-label="`Take down ${notice.title}`" @click="remove(notice)"><Trash2 aria-hidden="true" /></Button>
          </div>
          <p class="text-sm whitespace-pre-line">{{ notice.notice }}</p>
          <p v-if="notice.posted_on || notice.posted_by" class="text-xs text-muted-foreground">
            Put up {{ [notice.posted_on && formatDate(notice.posted_on), notice.posted_by && `by ${notice.posted_by}`].filter(Boolean).join(' ') }}
          </p>
        </CardContent>
      </Card>
    </div>

    <NoticeFormDialog v-model:open="formOpen" @saved="onSaved" />
  </div>
</template>
