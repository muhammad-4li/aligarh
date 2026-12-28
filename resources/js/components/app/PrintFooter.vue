<script setup lang="ts">
import { formatDateTime } from '@/lib/dates'
import { useAuthStore } from '@/stores/auth'

/** The foot of a printed page: when and by whom it was printed, and the Powered by line. */
defineProps<{ note?: string; screen?: boolean }>()
const auth = useAuthStore()
const printedAt = formatDateTime(new Date())
</script>

<template>
  <footer :class="[screen ? 'flex' : 'hidden print:flex', 'mt-4 items-end justify-between gap-4 border-t border-neutral-400 pt-1.5 text-[8pt] text-neutral-600']">
    <span>{{ note ?? '' }}{{ note ? ' · ' : '' }}Printed {{ printedAt }}<template v-if="auth.user?.name"> by {{ auth.user.name }}</template></span>
    <span>Powered by <strong class="text-[#0B2A4A]">HashManagement</strong></span>
  </footer>
</template>
