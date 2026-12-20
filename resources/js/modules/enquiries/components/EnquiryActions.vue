<script setup lang="ts">
import { EllipsisVertical, Eye, GraduationCap, Pencil, Trash2 } from '@lucide/vue'
import { RouterLink } from 'vue-router'
import { Button, DropdownMenu, DropdownMenuItem, DropdownMenuSeparator } from '@/components/ui'
import { useAuthStore } from '@/stores/auth'
import { admitPermissions } from '../api'
import type { Enquiry } from '../types'

defineProps<{ enquiry: Enquiry }>()
defineEmits<{ edit: []; delete: [] }>()
const auth = useAuthStore()
</script>

<template>
  <DropdownMenu>
    <template #trigger>
      <Button variant="ghost" size="icon-sm" :aria-label="`Actions for ${enquiry.name}`"><EllipsisVertical aria-hidden="true" /></Button>
    </template>
    <DropdownMenuItem v-if="auth.can('visitors.profile')" as-child>
      <RouterLink :to="{ name: 'enquiry', params: { id: enquiry.id } }"><Eye aria-hidden="true" />View</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="auth.can('visitors.edit')" @select="$emit('edit')"><Pencil aria-hidden="true" />Edit</DropdownMenuItem>
    <DropdownMenuItem v-if="!enquiry.student && auth.can(admitPermissions)" as-child>
      <RouterLink :to="{ name: 'student-new', query: { enquiry: enquiry.id } }"><GraduationCap aria-hidden="true" />Admit</RouterLink>
    </DropdownMenuItem>
    <template v-if="auth.can('visitors.delete')">
      <DropdownMenuSeparator />
      <DropdownMenuItem class="text-danger" @select="$emit('delete')"><Trash2 aria-hidden="true" />Delete</DropdownMenuItem>
    </template>
  </DropdownMenu>
</template>
