<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { CalendarRange, Printer, RefreshCw, TriangleAlert } from '@lucide/vue'
import { computed } from 'vue'
import type { RouteLocationRaw } from 'vue-router'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import DateRangeInput, { type DateRangeValue } from '@/components/app/DateRangeInput.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import PrintFooter from '@/components/app/PrintFooter.vue'
import PrintLetterhead from '@/components/app/PrintLetterhead.vue'
import { Button, Card, Skeleton } from '@/components/ui'
import type { ApiError } from '@/lib/errors'
import { periodText } from '../lib'
import type { ReportPeriod } from '../types'

/**
 * The frame every report shares: title, dates and Print on screen; letterhead and footer on paper. The
 * sheet on screen is what prints.
 */
const props = defineProps<{
  title: string
  /** Who or what the report is about, e.g. a student's name. */
  subject?: string
  crumbs?: Array<{ label: string; to?: RouteLocationRaw }>
  loading: boolean
  error: ApiError | null
  period?: ReportPeriod
  landscape?: boolean
  /** The content brings its own letterheads (one per student). */
  ownPages?: boolean
  /** Nothing to print yet. */
  empty?: boolean
}>()
defineEmits<{ retry: [] }>()
const dates = defineModel<DateRangeValue>('dates', { required: true })
useHead({ title: computed(() => (props.subject ? `${props.subject} · ${props.title}` : props.title)) })
const trail = computed(() => [{ label: 'Performance reports', to: { name: 'performance' } }, ...(props.crumbs ?? []), { label: props.subject ?? props.title }])
const print = () => window.print()
</script>

<template>
  <div>
    <PageHeader :title="subject ?? title" :description="period ? `${subject ? `${title} · ` : ''}${period.session} · ${periodText(period)}` : undefined" class="print:hidden">
      <template #breadcrumbs><Breadcrumbs :items="trail" /></template>
      <template #actions>
        <slot name="filters" />
        <DateRangeInput v-model="dates" label="Dates in the report" class="w-56" />
        <Button :disabled="loading || !!error || empty" @click="print"><Printer aria-hidden="true" />Print</Button>
      </template>
    </PageHeader>

    <div v-if="loading" class="grid gap-4" aria-busy="true" aria-label="Working out the figures">
      <Skeleton class="h-32 rounded-lg" /><Skeleton class="h-72 rounded-lg" /><Skeleton class="h-48 rounded-lg" />
    </div>
    <Card v-else-if="error">
      <EmptyState :icon="error.status === 422 ? CalendarRange : TriangleAlert" :title="error.status === 422 ? 'These dates cannot be used' : error.status === 404 ? 'Nothing found' : 'The report could not be loaded'" :description="error.message">
        <Button v-if="error.status !== 422 && error.status !== 404" variant="outline" @click="$emit('retry')"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <div v-else :class="landscape && 'print-landscape'">
      <PrintLetterhead v-if="!ownPages && period" :title="title" :subtitle="subject" :meta="[`Session ${period.session}`, periodText(period)]" />
      <slot />
      <PrintFooter v-if="!ownPages" />
    </div>
  </div>
</template>
