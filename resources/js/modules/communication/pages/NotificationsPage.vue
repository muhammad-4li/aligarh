<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { Bell, CheckCheck, RefreshCw, TriangleAlert } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import TablePagination from '@/components/app/TablePagination.vue'
import { Button, Card, Skeleton, Tabs } from '@/components/ui'
import { dayjs } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import type { PaginationMeta } from '@/types/api'
import { listNotifications, readAllNotifications, readNotification, unreadNotifications } from '../api'
import type { NotificationItem } from '../types'

/** The signed-in user's own notifications. */
useHead({ title: 'Notifications' })
const tab = ref<'unread' | 'all'>('unread')
const page = ref(1)
const perPage = ref(20)
const items = ref<NotificationItem[]>([])
const meta = ref<PaginationMeta | null>(null)
const loading = ref(true)
const error = ref<ApiError | null>(null)

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await listNotifications({ page: page.value, per_page: perPage.value, filter: { unread: tab.value === 'unread' ? 1 : undefined } })
    items.value = result.data
    meta.value = result.meta
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch([tab, perPage], () => (page.value === 1 ? load() : (page.value = 1)))
watch(page, load, { immediate: true })

async function open(item: NotificationItem): Promise<void> {
  if (!item.read) {
    await readNotification(item.id).catch(() => undefined)
    item.read = true
    unreadNotifications.value = Math.max(0, unreadNotifications.value - 1)
  }
  if (item.link) window.location.assign(item.link)
}
async function readAll(): Promise<void> {
  try {
    await readAllNotifications()
    unreadNotifications.value = 0
    toast.success('All notifications are marked as read.')
    await load()
  } catch (failure) {
    toast.error(toApiError(failure).message)
  }
}
const tabs = computed(() => [{ value: 'unread', label: `Unread${unreadNotifications.value ? ` (${unreadNotifications.value})` : ''}` }, { value: 'all', label: 'All' }])
</script>

<template>
  <div>
    <PageHeader title="Notifications" description="Notices for you from the system.">
      <template v-if="unreadNotifications" #actions>
        <Button variant="outline" @click="readAll"><CheckCheck aria-hidden="true" />Mark all as read</Button>
      </template>
    </PageHeader>

    <Tabs :model-value="tab" :tabs="tabs" class="mb-4" @update:model-value="(value) => (tab = value === 'all' ? 'all' : 'unread')" />

    <div v-if="loading" class="grid gap-2"><Skeleton v-for="n in 4" :key="n" class="h-14 rounded-lg" /></div>
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="Your notifications could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <Card v-else-if="!items.length"><EmptyState :icon="Bell" :title="tab === 'unread' ? 'Nothing new' : 'No notifications yet'" /></Card>
    <Card v-else>
      <ul class="divide-y">
        <li v-for="item in items" :key="item.id">
          <button type="button" class="flex w-full items-start gap-3 px-5 py-3 text-left hover:bg-muted/50" @click="open(item)">
            <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="item.read ? 'bg-transparent' : 'bg-primary'" aria-hidden="true" />
            <span class="min-w-0 flex-1">
              <span class="block" :class="!item.read && 'font-medium'">{{ item.text }}</span>
              <span class="block text-xs text-muted-foreground">{{ item.created_at ? dayjs(item.created_at).format('D MMM YYYY, h:mm A') : '' }}<template v-if="!item.read"> · Unread</template></span>
            </span>
          </button>
        </li>
      </ul>
      <TablePagination v-if="meta && meta.last_page > 1" v-model:page="page" v-model:per-page="perPage" :meta="meta" class="border-t px-5 py-3" />
    </Card>
  </div>
</template>
