<script setup lang="ts">
import { Badge } from '@/components/ui'
import type { InvoiceStatus } from '../types'

defineProps<{ status: InvoiceStatus }>()
const look: Record<InvoiceStatus, { label: string; tone: 'success' | 'warning' | 'danger' | 'neutral' }> = {
  paid: { label: 'Paid', tone: 'success' },
  partly_paid: { label: 'Part paid', tone: 'warning' },
  unpaid: { label: 'Not paid', tone: 'neutral' },
  overdue: { label: 'Overdue', tone: 'danger' },
}
</script>

<template>
  <Badge :tone="look[status].tone">{{ look[status].label }}</Badge>
</template>
