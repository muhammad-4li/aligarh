<script setup lang="ts">
import { EllipsisVertical, IdCard, Pencil, ReceiptText, UserRound, Users } from '@lucide/vue'
import { computed } from 'vue'
import { Button, DropdownMenu, DropdownMenuItem } from '@/components/ui'
import { useAuthStore } from '@/stores/auth'
import type { StudentListItem } from '../types'

const props = defineProps<{ student: StudentListItem }>()
const auth = useAuthStore()
const s = computed(() => props.student)
/** What this person may do here; with nothing to offer the menu is not shown. */
const can = computed(() => ({
  profile: auth.can('students.profile'),
  edit: auth.can('students.edit'),
  card: auth.can('students.card'),
  firstInvoice: s.value.fee_status === 'none' && auth.can('fee.create'),
  guardian: !!s.value.guardian && auth.can('guardian.profile'),
}))
</script>

<template>
  <DropdownMenu v-if="Object.values(can).some(Boolean)" class="w-52">
    <template #trigger>
      <Button variant="ghost" size="icon-sm" :aria-label="`Actions for ${student.name}`"><EllipsisVertical aria-hidden="true" /></Button>
    </template>
    <DropdownMenuItem v-if="can.profile" as-child>
      <RouterLink :to="{ name: 'student', params: { id: s.id } }"><UserRound aria-hidden="true" />Profile</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="can.edit" as-child>
      <RouterLink :to="{ name: 'student-edit', params: { id: s.id } }"><Pencil aria-hidden="true" />Edit details</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="can.card" as-child>
      <RouterLink :to="{ name: 'student-id-card', params: { id: s.id } }"><IdCard aria-hidden="true" />ID card</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="can.firstInvoice" as-child>
      <RouterLink :to="{ name: 'invoice-new', query: { student: s.id } }"><ReceiptText aria-hidden="true" />Create first invoice</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="can.guardian && s.guardian" as-child>
      <RouterLink :to="{ name: 'guardian', params: { id: s.guardian.id } }"><Users aria-hidden="true" />Guardian: {{ s.guardian.name }}</RouterLink>
    </DropdownMenuItem>
  </DropdownMenu>
</template>
