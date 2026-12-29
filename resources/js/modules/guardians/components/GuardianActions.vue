<script setup lang="ts">
import { EllipsisVertical, Pencil, Printer, ReceiptText, UserRound } from '@lucide/vue'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { Button, DropdownMenu, DropdownMenuItem } from '@/components/ui'
import { printLinks } from '@/modules/fees/api'
import { useAuthStore } from '@/stores/auth'
import type { GuardianListItem } from '../types'

const props = defineProps<{ guardian: GuardianListItem }>()
const auth = useAuthStore()
const g = computed(() => props.guardian)
/** What this person may do here; with nothing to offer the menu is not shown. */
const can = computed(() => ({
  profile: auth.can('guardian.profile'),
  edit: auth.can('guardian.profile') && auth.can('guardian.edit'),
  invoices: auth.can('fee.index') && g.value.children > 0,
  voucher: auth.can('fee.group.chalan.print') && g.value.children_studying > 0,
}))
</script>

<template>
  <DropdownMenu v-if="Object.values(can).some(Boolean)" class="w-52">
    <template #trigger>
      <Button variant="ghost" size="icon-sm" :aria-label="`Actions for ${guardian.name}`"><EllipsisVertical aria-hidden="true" /></Button>
    </template>
    <DropdownMenuItem v-if="can.profile" as-child>
      <RouterLink :to="{ name: 'guardian', params: { id: g.id } }"><UserRound aria-hidden="true" />Profile</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="can.edit" as-child>
      <RouterLink :to="{ name: 'guardian', params: { id: g.id }, query: { edit: '1' } }"><Pencil aria-hidden="true" />Edit details</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="can.invoices" as-child>
      <RouterLink :to="{ name: 'fees', query: { 'filter.guardian_id': String(g.id) } }"><ReceiptText aria-hidden="true" />Fee invoices</RouterLink>
    </DropdownMenuItem>
    <DropdownMenuItem v-if="can.voucher" as-child>
      <a :href="printLinks.familyChallan(g.id)" target="_blank" rel="noopener"><Printer aria-hidden="true" />Family Fee Voucher</a>
    </DropdownMenuItem>
  </DropdownMenu>
</template>
