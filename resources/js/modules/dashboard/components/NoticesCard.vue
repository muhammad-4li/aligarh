<script setup lang="ts">
import { Megaphone } from '@lucide/vue'
import EmptyState from '@/components/app/EmptyState.vue'
import { Card, CardContent, CardHeader } from '@/components/ui'
import { dayjs, formatDate } from '@/lib/dates'
import { useAuthStore } from '@/stores/auth'

defineProps<{ notices: Array<{ id: number; title: string; notice: string | null; till_date: string }>; today: string }>()
const auth = useAuthStore()

function daysLeft(till: string, today: string): string {
  const days = dayjs(till).diff(dayjs(today), 'day')
  return days === 0 ? 'Ends today' : days === 1 ? 'Ends tomorrow' : `Until ${formatDate(till)}`
}
</script>

<template>
  <Card>
    <CardHeader title="Notice board">
      <template v-if="auth.can('noticeboard.index')" #actions><RouterLink :to="{ name: 'notices' }" class="text-sm font-medium text-primary hover:underline">All notices</RouterLink></template>
    </CardHeader>
    <CardContent>
      <EmptyState v-if="notices.length === 0" :icon="Megaphone" title="No notices running" />
      <ol v-else class="relative grid gap-5 border-l pl-5">
        <li v-for="notice in notices" :key="notice.id" class="relative">
          <span class="absolute top-1.5 -left-[25px] size-2.5 rounded-full bg-accent ring-4 ring-card" aria-hidden="true" />
          <p class="font-medium">{{ notice.title }}</p>
          <p v-if="notice.notice" class="mt-0.5 line-clamp-2 text-sm text-muted-foreground">{{ notice.notice }}</p>
          <p class="mt-1 text-xs text-muted-foreground">{{ daysLeft(notice.till_date, today) }}</p>
        </li>
      </ol>
    </CardContent>
  </Card>
</template>
