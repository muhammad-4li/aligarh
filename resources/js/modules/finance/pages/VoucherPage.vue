<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { Pencil, RefreshCw, TriangleAlert } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, Skeleton } from '@/components/ui'
import { formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import { useAuthStore } from '@/stores/auth'
import { getVoucher } from '../api'
import type { PurchaseVoucher } from '../types'

/** One purchase voucher with its items. */
const props = defineProps<{ id: number }>()
const auth = useAuthStore()
const voucher = ref<PurchaseVoucher | null>(null)
const loading = ref(true)
const error = ref<ApiError | null>(null)
useHead({ title: computed(() => (voucher.value ? `Voucher ${voucher.value.voucher_no}` : 'Voucher')) })

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    voucher.value = await getVoucher(props.id)
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch(() => props.id, load, { immediate: true })
</script>

<template>
  <div>
    <PageHeader :title="voucher ? `Voucher ${voucher.voucher_no}` : 'Voucher'" :description="voucher ? `${voucher.vendor?.name ?? 'Removed vendor'} · ${formatDate(voucher.date)}` : undefined">
      <template #breadcrumbs><Breadcrumbs :items="[{ label: 'Vouchers', to: { name: 'vouchers' } }, { label: voucher?.voucher_no ?? `#${id}` }]" /></template>
      <template v-if="voucher && auth.can('vouchers.edit')" #actions>
        <Button as-child variant="outline"><RouterLink :to="{ name: 'voucher-edit', params: { id: voucher.id } }"><Pencil aria-hidden="true" />Edit</RouterLink></Button>
      </template>
    </PageHeader>

    <Skeleton v-if="loading" class="h-64 rounded-lg" aria-busy="true" />
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" :title="error.status === 404 ? 'This voucher does not exist' : 'The voucher could not be loaded'" :description="error.message">
        <Button v-if="error.status !== 404" variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <Card v-else-if="voucher" class="overflow-x-auto">
      <table class="w-full text-sm">
        <caption class="sr-only">Items on voucher {{ voucher.voucher_no }}</caption>
        <thead class="border-b text-left text-xs text-muted-foreground">
          <tr><th class="px-5 py-3 font-medium">Item</th><th class="px-5 py-3 text-right font-medium">Quantity</th><th class="px-5 py-3 text-right font-medium">Rate</th><th class="px-5 py-3 text-right font-medium">Amount</th></tr>
        </thead>
        <tbody>
          <tr v-for="(line, index) in voucher.lines" :key="index" class="border-b last:border-0">
            <td class="px-5 py-3">{{ line.item.name }}</td>
            <td class="px-5 py-3 text-right tabular-nums">{{ line.qty.toLocaleString() }}</td>
            <td class="px-5 py-3 text-right tabular-nums">{{ formatMoney(line.rate) }}</td>
            <td class="px-5 py-3 text-right tabular-nums">{{ formatMoney(line.amount) }}</td>
          </tr>
        </tbody>
        <tfoot class="border-t font-semibold">
          <tr><td class="px-5 py-3" colspan="3">Total</td><td class="px-5 py-3 text-right tabular-nums">{{ formatMoney(voucher.amount) }}</td></tr>
        </tfoot>
      </table>
    </Card>
  </div>
</template>
