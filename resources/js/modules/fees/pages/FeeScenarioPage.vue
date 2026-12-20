<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { Plus, RefreshCw, Save, Trash2, TriangleAlert, Users } from '@lucide/vue'
import { computed, onMounted, ref } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'
import { toast } from 'vue-sonner'
import EmptyState from '@/components/app/EmptyState.vue'
import MoneyInput from '@/components/app/MoneyInput.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Button, Card, CardContent, CardHeader, Input, Label, Skeleton, Switch } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { toApiError, type ApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import { useAuthStore } from '@/stores/auth'
import { getFeeScenario, saveFeeScenario } from '../api'
import type { FeeScenario } from '../types'

/** The school's default fees: what the admission form starts with, and optionally every studying student now. */
useHead({ title: 'Default fees' })
const auth = useAuthStore()
const confirm = useConfirm()
const canSave = computed(() => auth.can('fee-scenario.update.scenario'))

interface Row { name: string; amount: string | null; one_time: boolean; active: boolean }
const scenario = ref<FeeScenario | null>(null)
const tuition = ref<string | null>(null)
const lateFee = ref<string | null>(null)
const others = ref<Row[]>([])
const loading = ref(true)
const error = ref<ApiError | null>(null)
const saving = ref<'new' | 'all' | null>(null)
const snapshot = ref('')

const whole = (value: string | number | null) => Math.round(Number(value || 0))
const current = () => JSON.stringify([tuition.value, lateFee.value, others.value])
function fill(fees: FeeScenario): void {
  scenario.value = fees
  tuition.value = String(fees.tuition_fee)
  lateFee.value = String(fees.late_fee)
  others.value = fees.additional_fees.map((fee) => ({ ...fee, amount: String(fee.amount) }))
  snapshot.value = current()
}
async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    fill(await getFeeScenario())
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)

const dirty = computed(() => !!scenario.value && current() !== snapshot.value)
onBeforeRouteLeave(async () => !dirty.value || confirm({ title: 'Leave without saving?', description: 'Your changes to the default fees are not saved yet.', confirmLabel: 'Leave', danger: true }))

const total = computed(() => whole(tuition.value) + others.value.reduce((sum, fee) => sum + (fee.active ? whole(fee.amount) : 0), 0))
const problem = computed(() => {
  if (others.value.some((fee) => !fee.name.trim())) return 'Name every other fee, e.g. Transport.'
  const names = others.value.map((fee) => fee.name.trim().toLowerCase())
  if (new Set(names).size !== names.length) return 'Two fees have the same name.'
  return null
})

async function save(applyTo: 'new' | 'all'): Promise<void> {
  if (problem.value || !scenario.value) return
  if (applyTo === 'all') {
    const studying = scenario.value.studying
    const ok = await confirm({
      title: `Change the fees of all ${studying.toLocaleString()} studying students?`,
      description: `Each studying student gets tuition of ${formatMoney(whole(tuition.value))}, a late fee of ${formatMoney(whole(lateFee.value))} and exactly these other fees, replacing their own. Their discounts stay. Invoices already made do not change. This cannot be undone.`,
      confirmLabel: 'Change all students',
      danger: true,
    })
    if (!ok) return
  }
  saving.value = applyTo
  try {
    const { scenario: saved, studentsUpdated } = await saveFeeScenario({
      apply_to: applyTo,
      tuition_fee: whole(tuition.value),
      late_fee: whole(lateFee.value),
      additional_fees: others.value.map((fee) => ({ name: fee.name.trim(), amount: whole(fee.amount), one_time: fee.one_time, active: fee.active })),
    })
    if (applyTo === 'new') {
      fill(saved)
      toast.success('The default fees for new students are saved.')
    } else {
      snapshot.value = current()
      toast.success(`${(studentsUpdated ?? 0).toLocaleString()} students now have these fees.`)
    }
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = null
  }
}
</script>

<template>
  <div>
    <PageHeader title="Default fees" description="The fees a new student starts with on the admission form. You can also give them to every studying student." />

    <Skeleton v-if="loading" class="h-96 rounded-lg" aria-busy="true" />
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The default fees could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <div v-else-if="scenario" class="grid gap-4 lg:grid-cols-[1fr_20rem]">
      <Card>
        <CardContent class="grid gap-5 pt-5">
          <div class="grid max-w-md gap-4 sm:grid-cols-2">
            <div class="grid gap-1.5"><Label for="scenario-tuition">Tuition each month</Label><MoneyInput id="scenario-tuition" v-model="tuition" :decimals="0" :disabled="!canSave" /></div>
            <div class="grid gap-1.5"><Label for="scenario-late">Late fee</Label><MoneyInput id="scenario-late" v-model="lateFee" :decimals="0" :disabled="!canSave" /></div>
          </div>
          <fieldset class="grid gap-2" :disabled="!canSave">
            <legend class="mb-1 text-sm font-medium">Other fees</legend>
            <p v-if="!others.length" class="text-sm text-muted-foreground">None, e.g. admission or transport.</p>
            <div v-for="(fee, index) in others" :key="index" class="flex flex-wrap items-center gap-2 rounded-md border p-2">
              <Input v-model="fee.name" :aria-label="`Name of fee ${index + 1}`" placeholder="e.g. Admission fee" class="min-w-36 flex-1" />
              <MoneyInput v-model="fee.amount" :decimals="0" :aria-label="`Amount of ${fee.name || `fee ${index + 1}`}`" class="w-32" />
              <label class="flex items-center gap-1.5 text-sm"><Switch v-model="fee.one_time" :aria-label="`${fee.name || 'This fee'} is charged once`" />Once</label>
              <label class="flex items-center gap-1.5 text-sm"><Switch v-model="fee.active" :aria-label="`${fee.name || 'This fee'} is on`" />On</label>
              <Button v-if="canSave" variant="ghost" size="icon-sm" :aria-label="`Remove ${fee.name || `fee ${index + 1}`}`" @click="others.splice(index, 1)"><Trash2 aria-hidden="true" /></Button>
            </div>
            <Button v-if="canSave && others.length < 20" variant="outline" size="sm" class="justify-self-start" @click="others.push({ name: '', amount: '0', one_time: false, active: true })"><Plus aria-hidden="true" />Add a fee</Button>
          </fieldset>
          <p class="text-xs text-muted-foreground">"Once" fees go on a student's first invoice only. Fees that are off are kept but not charged.</p>
        </CardContent>
      </Card>
      <Card class="content-start lg:sticky lg:top-20">
        <CardHeader title="Each month" />
        <CardContent class="grid gap-3 text-sm">
          <div class="flex justify-between"><span>Total before discount</span><b class="tabular-nums">{{ formatMoney(total) }}</b></div>
          <p v-if="problem" class="text-sm font-medium text-danger" role="alert">{{ problem }}</p>
          <template v-if="canSave">
            <Button :disabled="!dirty || !!problem" :loading="saving === 'new'" @click="save('new')"><Save v-if="saving !== 'new'" aria-hidden="true" />Save for new students</Button>
            <Button variant="outline" :disabled="!!problem || scenario.studying === 0" :loading="saving === 'all'" @click="save('all')"><Users v-if="saving !== 'all'" aria-hidden="true" />Give to all {{ scenario.studying.toLocaleString() }} students</Button>
            <p class="text-xs text-muted-foreground">Giving the fees to all students changes each student's own fees now. It does not change the defaults for new students.</p>
          </template>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
