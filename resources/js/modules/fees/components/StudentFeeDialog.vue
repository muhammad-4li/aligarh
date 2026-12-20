<script setup lang="ts">
import { Plus, Save, Trash2 } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import MoneyInput from '@/components/app/MoneyInput.vue'
import { Button, Dialog, Input, Label, Skeleton, Switch } from '@/components/ui'
import { toApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import { getStudentFee, saveStudentFee } from '../api'
import type { StudentFee } from '../types'

/** Change a student's monthly fee. It applies to invoices made from now on. */
const props = defineProps<{ studentId: number; studentName: string }>()
const emit = defineEmits<{ saved: [fee: StudentFee] }>()
const open = defineModel<boolean>('open', { default: false })

interface Other { id: number | null; name: string; amount: string | null; one_time: boolean; active: boolean }
const tuition = ref<string | null>(null)
const lateFee = ref<string | null>(null)
const discount = ref<string | null>(null)
const others = ref<Other[]>([])
const loading = ref(false)
const saving = ref(false)
const error = ref<string | null>(null)

const whole = (value: string | number | null) => Math.round(Number(value || 0))
watch(open, async (isOpen) => {
  if (!isOpen) return
  loading.value = true
  error.value = null
  try {
    const fee = await getStudentFee(props.studentId)
    tuition.value = String(whole(fee.tuition_fee))
    lateFee.value = String(whole(fee.late_fee))
    discount.value = String(whole(fee.discount))
    others.value = fee.additional_fees.map((item) => ({ id: item.id, name: item.name, amount: String(whole(item.amount)), one_time: item.one_time, active: item.active }))
  } catch (failure) {
    error.value = toApiError(failure).message
  } finally {
    loading.value = false
  }
}, { immediate: true })

const total = computed(() => whole(tuition.value) + others.value.reduce((sum, item) => sum + (item.active ? whole(item.amount) : 0), 0))
const net = computed(() => total.value - whole(discount.value))
const problem = computed(() => {
  if (others.value.some((item) => !item.name.trim())) return 'Name every other fee, e.g. Transport.'
  const names = others.value.map((item) => item.name.trim().toLowerCase())
  if (new Set(names).size !== names.length) return 'Two fees have the same name.'
  if (net.value < 0) return 'The discount cannot be more than the monthly total.'
  return null
})

async function save(): Promise<void> {
  if (problem.value) return
  saving.value = true
  try {
    const fee = await saveStudentFee(props.studentId, {
      tuition_fee: whole(tuition.value), late_fee: whole(lateFee.value), discount: whole(discount.value),
      additional_fees: others.value.map((item) => ({ id: item.id, name: item.name.trim(), amount: whole(item.amount), one_time: item.one_time, active: item.active })),
    })
    toast.success(`${props.studentName}'s monthly fee is saved.`)
    open.value = false
    emit('saved', fee)
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <Dialog v-model:open="open" size="lg" :title="`Monthly fee of ${studentName}`" description="Changes apply to invoices made from now on.">
    <Skeleton v-if="loading" class="h-48 rounded-md" />
    <p v-else-if="error" class="text-sm text-danger" role="alert">{{ error }}</p>
    <div v-else class="grid gap-5">
      <div class="grid gap-4 sm:grid-cols-3">
        <div class="grid gap-1.5"><Label for="fee-tuition">Tuition each month</Label><MoneyInput id="fee-tuition" v-model="tuition" :decimals="0" /></div>
        <div class="grid gap-1.5"><Label for="fee-discount">Discount each month</Label><MoneyInput id="fee-discount" v-model="discount" :decimals="0" /></div>
        <div class="grid gap-1.5"><Label for="fee-late">Late fee</Label><MoneyInput id="fee-late" v-model="lateFee" :decimals="0" /></div>
      </div>
      <fieldset class="grid gap-2">
        <legend class="mb-1 text-sm font-medium">Other fees</legend>
        <p v-if="!others.length" class="text-sm text-muted-foreground">None, e.g. transport or computer lab.</p>
        <div v-for="(item, index) in others" :key="index" class="flex flex-wrap items-center gap-2 rounded-md border p-2">
          <Input v-model="item.name" :aria-label="`Name of fee ${index + 1}`" placeholder="e.g. Transport" class="min-w-36 flex-1" />
          <MoneyInput v-model="item.amount" :decimals="0" :aria-label="`Amount of ${item.name || `fee ${index + 1}`}`" class="w-32" />
          <label class="flex items-center gap-1.5 text-sm"><Switch v-model="item.one_time" :aria-label="`${item.name || 'This fee'} is charged once`" />Once</label>
          <label class="flex items-center gap-1.5 text-sm"><Switch v-model="item.active" :aria-label="`${item.name || 'This fee'} is on`" />On</label>
          <Button variant="ghost" size="icon-sm" :aria-label="`Remove ${item.name || `fee ${index + 1}`}`" @click="others.splice(index, 1)"><Trash2 aria-hidden="true" /></Button>
        </div>
        <Button v-if="others.length < 20" variant="outline" size="sm" class="justify-self-start" @click="others.push({ id: null, name: '', amount: '0', one_time: false, active: true })"><Plus aria-hidden="true" />Add a fee</Button>
      </fieldset>
      <div class="flex flex-wrap justify-between gap-2 rounded-md bg-muted/50 px-3 py-2 text-sm">
        <span>Monthly total <b class="tabular-nums">{{ formatMoney(total) }}</b></span>
        <span>After discount <b class="tabular-nums">{{ formatMoney(net) }}</b></span>
      </div>
      <p v-if="problem" class="text-sm font-medium text-danger" role="alert">{{ problem }}</p>
    </div>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button :disabled="loading || !!error || !!problem" :loading="saving" @click="save"><Save v-if="!saving" aria-hidden="true" />Save fee</Button>
    </template>
  </Dialog>
</template>
