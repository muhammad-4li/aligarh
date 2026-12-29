<script setup lang="ts">
import { EllipsisVertical, Eye, GraduationCap, Pencil, Trash2 } from '@lucide/vue'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { Button, DropdownMenu, DropdownMenuItem, DropdownMenuSeparator } from '@/components/ui'
import { useAuthStore } from '@/stores/auth'
import { admitPermissions } from '../api'
import type { Enquiry } from '../types'

const props = defineProps<{ enquiry: Enquiry }>()
defineEmits<{ edit: []; delete: [] }>()
const auth = useAuthStore()
/** What this person may do here; with nothing to offer the menu is not shown. */
const can = computed(() => ({
  view: auth.can('visitors.profile'),
  edit: auth.can('visitors.edit'),
  admit: !props.enquiry.student && auth.can(admitPermissions),
  delete: auth.can('visitors.delete'),
}))
</script>

<template>
  <DropdownMenu v-if="Object.values(can).some(Boolean)">
    <template #trigger>
      <Button variant="ghost" size="icon-sm" :aria-label="`Actions for ${enquiry.name}`"><EllipsisVertical aria-hidden="true" /></Button>
    </template>
    <DropdownMenuItem v-if="can.view" as-child>
      <RouterLink :to="{ name: 'enquiry', params: { id: enquiry.id } }"><Eye aria-hidden="true" />View</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="can.edit" @select="$emit('edit')"><Pencil aria-hidden="true" />Edit</DropdownMenuItem>
    <DropdownMenuItem v-if="can.admit" as-child>
      <RouterLink :to="{ name: 'student-new', query: { enquiry: enquiry.id } }"><GraduationCap aria-hidden="true" />Admit</RouterLink>
    </DropdownMenuItem>
    <template v-if="can.delete">
      <DropdownMenuSeparator v-if="can.view || can.edit || can.admit" />
      <DropdownMenuItem class="text-danger" @select="$emit('delete')"><Trash2 aria-hidden="true" />Delete</DropdownMenuItem>
    </template>
  </DropdownMenu>
</template>
