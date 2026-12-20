<script setup lang="ts">
import Badge from '@/components/ui/Badge.vue'

defineProps<{ status: 'paid' | 'unpaid' | 'none' }>()
</script>

<template>
  <Badge v-if="status === 'paid'" tone="success">Paid</Badge>
  <Badge v-else-if="status === 'unpaid'" tone="danger">Unpaid</Badge>
  <Badge v-else tone="neutral">No invoice</Badge>
</template>
