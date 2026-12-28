<script setup lang="ts">
import { EllipsisVertical, Pencil, Printer, ReceiptText, UserRound } from '@lucide/vue'
import { RouterLink } from 'vue-router'
import { Button, DropdownMenu, DropdownMenuItem } from '@/components/ui'
import { printLinks } from '@/modules/fees/api'
import { useAuthStore } from '@/stores/auth'
import type { GuardianListItem } from '../types'

const props = defineProps<{ guardian: GuardianListItem }>()
const auth = useAuthStore()
const g = props.guardian
</script>

<template>
  <DropdownMenu class="w-52">
    <template #trigger>
      <Button variant="ghost" size="icon-sm" :aria-label="`Actions for ${guardian.name}`"><EllipsisVertical aria-hidden="true" /></Button>
    </template>
    <DropdownMenuItem v-if="auth.can('guardian.profile')" as-child>
      <RouterLink :to="{ name: 'guardian', params: { id: g.id } }"><UserRound aria-hidden="true" />Profile</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="auth.can('guardian.profile') && auth.can('guardian.edit')" as-child>
      <RouterLink :to="{ name: 'guardian', params: { id: g.id }, query: { edit: '1' } }"><Pencil aria-hidden="true" />Edit details</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="auth.can('fee.index') && g.children" as-child>
      <RouterLink :to="{ name: 'fees', query: { 'filter.guardian_id': String(g.id) } }"><ReceiptText aria-hidden="true" />Fee invoices</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="auth.can('fee.group.chalan.print') && g.children_studying > 0" as-child>
      <a :href="printLinks.familyChallan(g.id)" target="_blank" rel="noopener"><Printer aria-hidden="true" />Family Fee Voucher</a>
    </DropdownMenuItem>
  </DropdownMenu>
</template>
