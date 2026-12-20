<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { computed, ref } from 'vue'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import DataTable from '@/components/app/DataTable.vue'
import DateInput from '@/components/app/DateInput.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import type { Column } from '@/components/app/types'
import { Badge, Select, Tabs } from '@/components/ui'
import { useTable } from '@/composables/useTable'
import { dayjs } from '@/lib/dates'
import { useAuthStore } from '@/stores/auth'
import type { Paginated } from '@/types/api'
import { listMessageLogs, listSmsHistory } from '../api'
import type { MessageLogEntry, SmsHistoryEntry } from '../types'

/** What was sent: each SMS and email with whether it went, and the older SMS history. */
useHead({ title: 'Message log' })
const auth = useAuthStore()
const canLog = auth.can('msg-notifications.msg.log')
const canHistory = auth.can('smsnotifications.history')
const tab = ref<'log' | 'history'>(canLog ? 'log' : 'history')
const tabs = [canLog && { value: 'log', label: 'Messages' }, canHistory && { value: 'history', label: 'Older SMS' }].filter(Boolean) as Array<{ value: string; label: string }>

const none = <T,>(): Paginated<T> => ({ data: [], links: { first: null, last: null, prev: null, next: null }, meta: { current_page: 1, last_page: 1, per_page: 25, total: 0, from: null, to: null, path: '' } })
const logs = useTable((params) => (canLog ? listMessageLogs(params) : Promise.resolve(none<MessageLogEntry>())), { defaultSort: '-sent_at', syncWithUrl: canLog })
const history = useTable((params) => (canHistory ? listSmsHistory(params) : Promise.resolve(none<SmsHistoryEntry>())), { defaultSort: '-sent_at', syncWithUrl: false })

const ALL = 'all'
const typeOptions = [{ value: ALL, label: 'SMS and email' }, { value: 'sms', label: 'SMS' }, { value: 'mail', label: 'Email' }]
const statusOptions = [{ value: ALL, label: 'Sent or not' }, { value: 'sent', label: 'Sent' }, { value: 'failed', label: 'Not sent' }]
function setFilter(table: { state: { filters: Record<string, string | undefined> } }, key: string, value: string | null | undefined): void {
  table.state.filters = { ...table.state.filters, [key]: !value || value === ALL ? undefined : value }
}
const when = (value: string | null) => (value ? dayjs(value).format('D MMM YYYY, h:mm A') : '–')

const logColumns: Column[] = [
  { key: 'to', label: 'To', primary: true },
  { key: 'message', label: 'Message', class: 'hidden md:table-cell' },
  { key: 'sent', label: 'Result' },
  { key: 'sent_at', label: 'When', sort: true, class: 'hidden lg:table-cell' },
]
const historyColumns: Column[] = [
  { key: 'message', label: 'Message', primary: true },
  { key: 'recipients', label: 'To' },
  { key: 'cost', label: 'SMS used', align: 'right' },
  { key: 'sent_at', label: 'When', sort: true, class: 'hidden lg:table-cell' },
]
const logRows = computed(() => logs.rows.value as unknown as Array<MessageLogEntry & Record<string, unknown>>)
const historyRows = computed(() => history.rows.value as unknown as Array<SmsHistoryEntry & Record<string, unknown>>)
</script>

<template>
  <div>
    <PageHeader title="Message log" description="Every message sent, and whether it went.">
      <template #breadcrumbs><Breadcrumbs v-if="auth.can('msg-notifications.index')" :items="[{ label: 'Messages', to: { name: 'messages' } }, { label: 'Log' }]" /></template>
    </PageHeader>

    <Tabs v-if="tabs.length > 1" :model-value="tab" :tabs="tabs" class="mb-4" @update:model-value="(value) => (tab = value === 'history' ? 'history' : 'log')" />

    <DataTable
      v-if="tab === 'log'"
      v-model:page="logs.state.page"
      v-model:per-page="logs.state.perPage"
      caption="Messages sent"
      row-key="id"
      :columns="logColumns"
      :rows="logRows"
      :meta="logs.meta.value"
      :loading="logs.loading.value"
      :error="logs.error.value"
      :sort-direction="logs.sortDirection"
      :filtered="logs.hasFilters.value"
      empty-title="Nothing sent yet"
      empty-description="Messages, and attendance alerts if they are on, show here once they are sent."
      @sort="logs.toggleSort"
      @retry="logs.load"
      @clear-filters="logs.clearFilters"
    >
      <template #toolbar>
        <FilterBar v-model:search="logs.state.search" placeholder="Phone, email or words in the message" :active="logs.hasFilters.value" @clear="logs.clearFilters">
          <Select :model-value="logs.state.filters.type ?? ALL" :options="typeOptions" class="w-36" aria-label="Kind" @update:model-value="(v) => setFilter(logs, 'type', v)" />
          <Select :model-value="logs.state.filters.status ?? ALL" :options="statusOptions" class="w-36" aria-label="Result" @update:model-value="(v) => setFilter(logs, 'status', v)" />
        </FilterBar>
      </template>
      <template #cell-to="{ row }">
        <span class="block truncate font-medium tabular-nums">{{ row.to || '–' }}</span>
        <span class="block text-xs text-muted-foreground">{{ row.type === 'mail' ? 'Email' : row.type === 'sms' ? 'SMS' : 'WhatsApp' }}<template v-if="row.sent_by"> · by {{ row.sent_by }}</template></span>
      </template>
      <template #cell-message="{ row }"><span class="line-clamp-2 max-w-md">{{ row.message || '–' }}</span></template>
      <template #cell-sent="{ row }">
        <Badge :tone="row.sent ? 'success' : 'danger'">{{ row.sent ? 'Sent' : 'Not sent' }}</Badge>
        <span v-if="!row.sent && row.detail" class="mt-1 block max-w-xs truncate text-xs text-muted-foreground" :title="row.detail">{{ row.detail }}</span>
      </template>
      <template #cell-sent_at="{ row }"><span class="whitespace-nowrap">{{ when(row.sent_at) }}</span></template>
    </DataTable>

    <DataTable
      v-else
      v-model:page="history.state.page"
      v-model:per-page="history.state.perPage"
      caption="Older SMS"
      row-key="id"
      :columns="historyColumns"
      :rows="historyRows"
      :meta="history.meta.value"
      :loading="history.loading.value"
      :error="history.error.value"
      :sort-direction="history.sortDirection"
      :filtered="history.hasFilters.value"
      empty-title="No older SMS"
      empty-description="SMS sent from the classic SMS screen show here."
      @sort="history.toggleSort"
      @retry="history.load"
      @clear-filters="history.clearFilters"
    >
      <template #toolbar>
        <div class="flex flex-wrap items-center gap-2">
          <DateInput :model-value="history.state.filters.from ?? null" aria-label="From" class="w-40" @update:model-value="(v) => setFilter(history, 'from', v)" />
          <DateInput :model-value="history.state.filters.to ?? null" aria-label="To" class="w-40" @update:model-value="(v) => setFilter(history, 'to', v)" />
        </div>
      </template>
      <template #cell-message="{ row }"><span class="line-clamp-2 max-w-md">{{ row.message }}</span></template>
      <template #cell-recipients="{ row }">
        <span class="block max-w-xs truncate">{{ row.recipients.slice(0, 3).join(', ') }}<template v-if="row.recipients.length > 3"> and {{ row.recipients.length - 3 }} more</template></span>
      </template>
      <template #cell-cost="{ row }"><span class="tabular-nums">{{ row.cost }}</span></template>
      <template #cell-sent_at="{ row }"><span class="whitespace-nowrap">{{ when(row.sent_at) }}</span></template>
    </DataTable>
  </div>
</template>
