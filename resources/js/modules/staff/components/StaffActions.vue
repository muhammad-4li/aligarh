<script setup lang="ts">
import { CalendarClock, EllipsisVertical, Pencil, UserRound } from '@lucide/vue'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { Button, DropdownMenu, DropdownMenuItem } from '@/components/ui'
import { useAuthStore } from '@/stores/auth'
import { staffKinds, type StaffKind } from '../kinds'
import type { StaffMember } from '../types'

const props = defineProps<{ person: StaffMember; kind: StaffKind }>()
const auth = useAuthStore()
const p = computed(() => staffKinds[props.kind].permission)
</script>

<template>
  <DropdownMenu class="w-52">
    <template #trigger><Button variant="ghost" size="icon-sm" :aria-label="`Actions for ${person.name}`"><EllipsisVertical aria-hidden="true" /></Button></template>
    <DropdownMenuItem v-if="auth.can(`${p}.profile`)" as-child>
      <RouterLink :to="{ name: kind, params: { id: person.id } }"><UserRound aria-hidden="true" />Profile</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="auth.can(`${p}.edit`)" as-child>
      <RouterLink :to="{ name: `${kind}-edit`, params: { id: person.id } }"><Pencil aria-hidden="true" />Edit details</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="kind === 'teacher' && auth.can('routines.index')" as-child>
      <RouterLink :to="{ name: 'timetable', query: { view: 'teacher', teacher: person.id } }"><CalendarClock aria-hidden="true" />Timetable</RouterLink>
    </DropdownMenuItem>
  </DropdownMenu>
</template>
