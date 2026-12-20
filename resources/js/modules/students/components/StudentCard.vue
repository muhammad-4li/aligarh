<script setup lang="ts">
import { Card } from '@/components/ui'
import Badge from '@/components/ui/Badge.vue'
import { formatMoney } from '@/lib/money'
import { useAuthStore } from '@/stores/auth'
import type { StudentListItem } from '../types'
import FeeStatusBadge from './FeeStatusBadge.vue'
import StudentActions from './StudentActions.vue'
import StudentAvatar from './StudentAvatar.vue'

defineProps<{ student: StudentListItem }>()
const auth = useAuthStore()
</script>

<template>
  <Card class="flex flex-col">
    <div class="flex items-start gap-3 p-4">
      <StudentAvatar :name="student.name" :photo-url="student.photo_url" class="size-12" />
      <div class="min-w-0 flex-1">
        <RouterLink v-if="auth.can('students.profile')" :to="{ name: 'student', params: { id: student.id } }" class="block truncate font-medium hover:underline">{{ student.name }}</RouterLink>
        <p v-else class="truncate font-medium">{{ student.name }}</p>
        <p class="truncate text-sm text-muted-foreground">{{ student.gr_no }}</p>
      </div>
      <StudentActions :student="student" />
    </div>
    <dl class="grid grid-cols-2 gap-x-3 gap-y-2 border-t px-4 py-3 text-sm">
      <div>
        <dt class="text-xs text-muted-foreground">Class</dt>
        <dd>{{ student.class?.name ?? '–' }}<span v-if="student.section"> · {{ student.section.name }}</span></dd>
      </div>
      <div>
        <dt class="text-xs text-muted-foreground">Father</dt>
        <dd class="truncate">{{ student.father_name || '–' }}</dd>
      </div>
      <div v-if="student.fee_status" class="col-span-2 flex items-center justify-between">
        <span><span class="text-xs text-muted-foreground">Monthly fee</span> {{ formatMoney(student.monthly_fee) }}</span>
        <FeeStatusBadge :status="student.fee_status" />
      </div>
    </dl>
    <div v-if="!student.active" class="border-t px-4 py-2"><Badge tone="warning">Left the school</Badge></div>
  </Card>
</template>
