<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { Plus, RefreshCw, Save, Trash2, TriangleAlert } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { onBeforeRouteLeave, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import Breadcrumbs from '@/components/app/Breadcrumbs.vue'
import DateInput from '@/components/app/DateInput.vue'
import EmptyState from '@/components/app/EmptyState.vue'
import MoneyInput from '@/components/app/MoneyInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, CardContent, CardHeader, Combobox, Input, Label, Select, Skeleton } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { dayjs } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import { allItems, allVendors, getVoucher, saveVoucher } from '../api'
import type { StockItem, Vendor } from '../types'

/** Record a purchase voucher, or change one when `id` is given. Each line adds its quantity to the item's stock. */
const props = defineProps<{ id?: number }>()
const router = useRouter()
const confirm = useConfirm()
const editing = computed(() => props.id !== undefined)
useHead({ title: computed(() => (editing.value ? 'Edit voucher' : 'New voucher')) })

interface Line { item_id: number | undefined; qty: string; rate: string | null }
const vendors = ref<Vendor[]>([])
const items = ref<StockItem[]>([])
const form = ref({ vendor_id: undefined as number | undefined, voucher_no: '', date: dayjs().format('YYYY-MM-DD') as string | null, lines: [{ item_id: undefined, qty: '1', rate: null }] as Line[] })
const loading = ref(true)
const error = ref<ApiError | null>(null)
const saving = ref(false)
const serverErrors = ref<Record<string, string>>({})
const snapshot = ref('')
let saved = false

async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const [vendorList, itemList, voucher] = await Promise.all([allVendors(), allItems(), props.id ? getVoucher(props.id) : Promise.resolve(null)])
    vendors.value = vendorList
    items.value = itemList
    if (voucher) {
      form.value = {
        vendor_id: voucher.vendor?.id, voucher_no: voucher.voucher_no, date: voucher.date,
        lines: voucher.lines.map((line) => ({ item_id: line.item.id, qty: String(line.qty), rate: String(Math.round(Number(line.rate))) })),
      }
    }
    snapshot.value = JSON.stringify(form.value)
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
watch(() => props.id, load, { immediate: true })

const dirty = computed(() => !loading.value && JSON.stringify(form.value) !== snapshot.value)
onBeforeRouteLeave(async () => saved || !dirty.value || confirm({ title: 'Leave without saving?', description: 'The voucher is not saved yet.', confirmLabel: 'Leave', danger: true }))

const vendorOptions = computed(() => vendors.value.map((vendor) => ({ value: vendor.id, label: vendor.name })))
const itemOptions = computed(() => items.value.map((item) => ({ value: item.id, label: `${item.name} (${item.category})` })))
const whole = (value: string | null) => Math.round(Number(value || 0))
const lineAmount = (line: Line) => whole(line.qty) * whole(line.rate)
const total = computed(() => form.value.lines.reduce((sum, line) => sum + lineAmount(line), 0))

const problem = computed(() => {
  if (!form.value.vendor_id) return 'Choose the vendor.'
  if (!form.value.voucher_no.trim()) return 'Enter the voucher number.'
  if (!form.value.date) return 'Enter the date.'
  if (form.value.lines.some((line) => !line.item_id)) return 'Choose an item on every line.'
  if (form.value.lines.some((line) => whole(line.qty) < 1)) return 'Enter how many of each item.'
  const ids = form.value.lines.map((line) => line.item_id)
  if (new Set(ids).size !== ids.length) return 'An item is on the voucher twice.'
  return null
})

async function save(): Promise<void> {
  if (problem.value) return
  saving.value = true
  serverErrors.value = {}
  try {
    const voucher = await saveVoucher(props.id ?? null, {
      vendor_id: form.value.vendor_id!, voucher_no: form.value.voucher_no.trim(), date: form.value.date!,
      lines: form.value.lines.map((line) => ({ item_id: line.item_id!, qty: whole(line.qty), rate: whole(line.rate) })),
    })
    saved = true
    toast.success(`Voucher ${voucher.voucher_no} is saved and the stock is updated.`)
    await router.push({ name: 'voucher', params: { id: voucher.id } })
  } catch (failure) {
    const apiError = toApiError(failure)
    serverErrors.value = apiError.fields
    toast.error(apiError.message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div>
    <PageHeader :title="editing ? 'Edit voucher' : 'New voucher'" description="Saving adds each item's quantity to its stock.">
      <template #breadcrumbs><Breadcrumbs :items="[{ label: 'Vouchers', to: { name: 'vouchers' } }, { label: editing ? 'Edit' : 'New' }]" /></template>
    </PageHeader>

    <Skeleton v-if="loading" class="h-96 rounded-lg" aria-busy="true" />
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The voucher could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <div v-else class="grid gap-4 lg:grid-cols-[1fr_18rem]">
      <div class="grid content-start gap-4">
        <Card>
          <CardContent class="grid gap-4 pt-5 sm:grid-cols-3">
            <div class="grid gap-1.5"><Label for="voucher-vendor">Vendor</Label><Select id="voucher-vendor" v-model="form.vendor_id" :options="vendorOptions" placeholder="Choose" /></div>
            <div class="grid gap-1.5"><Label for="voucher-no">Voucher number</Label><Input id="voucher-no" v-model="form.voucher_no" maxlength="64" autocomplete="off" /></div>
            <div class="grid gap-1.5"><Label for="voucher-date">Date</Label><DateInput id="voucher-date" v-model="form.date" /></div>
            <p v-for="field in ['vendor_id', 'voucher_no', 'date'].filter((key) => serverErrors[key])" :key="field" class="text-sm text-danger sm:col-span-3">{{ serverErrors[field] }}</p>
            <p v-if="!vendors.length" class="text-sm text-muted-foreground sm:col-span-3">Add the vendor on the Vendors page first.</p>
          </CardContent>
        </Card>
        <Card>
          <CardHeader title="Items bought" />
          <CardContent class="grid gap-2">
            <div v-for="(line, index) in form.lines" :key="index" class="grid grid-cols-[1fr_auto] gap-2 rounded-md border p-2 sm:grid-cols-[1fr_6rem_8rem_7rem_auto] sm:items-center">
              <Combobox v-model="line.item_id" :options="itemOptions" placeholder="Choose an item" :aria-label="`Item on line ${index + 1}`" class="col-span-2 sm:col-span-1" />
              <Input v-model="line.qty" type="number" min="1" inputmode="numeric" :aria-label="`How many on line ${index + 1}`" />
              <MoneyInput v-model="line.rate" :decimals="0" :aria-label="`Rate on line ${index + 1}`" />
              <span class="text-right text-sm tabular-nums">{{ formatMoney(lineAmount(line)) }}</span>
              <Button variant="ghost" size="icon-sm" :disabled="form.lines.length === 1" :aria-label="`Remove line ${index + 1}`" @click="form.lines.splice(index, 1)"><Trash2 aria-hidden="true" /></Button>
              <p v-if="serverErrors[`lines.${index}.item_id`] || serverErrors[`lines.${index}.qty`]" class="col-span-full text-xs text-danger">{{ serverErrors[`lines.${index}.item_id`] || serverErrors[`lines.${index}.qty`] }}</p>
            </div>
            <Button v-if="form.lines.length < 100" variant="outline" size="sm" class="justify-self-start" @click="form.lines.push({ item_id: undefined, qty: '1', rate: null })"><Plus aria-hidden="true" />Add an item</Button>
            <p v-if="!items.length" class="text-sm text-muted-foreground">Add the items on the Items page first.</p>
          </CardContent>
        </Card>
      </div>
      <Card class="content-start lg:sticky lg:top-20">
        <CardHeader title="Total" />
        <CardContent class="grid gap-3 text-sm">
          <p class="text-2xl font-semibold tabular-nums">{{ formatMoney(total) }}</p>
          <p v-if="problem" class="text-sm font-medium text-danger" role="alert">{{ problem }}</p>
          <Button :disabled="!!problem || (editing && !dirty)" :loading="saving" @click="save"><Save v-if="!saving" aria-hidden="true" />Save voucher</Button>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
