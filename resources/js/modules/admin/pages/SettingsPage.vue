<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { Printer, RefreshCw, TriangleAlert } from '@lucide/vue'
import { computed, onMounted, reactive, ref } from 'vue'
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router'
import EmptyState from '@/components/app/EmptyState.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Badge, Button, Card, CardContent, CardHeader, Skeleton, Tabs } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { formatDate } from '@/lib/dates'
import { toApiError, type ApiError } from '@/lib/errors'
import { formatMoney } from '@/lib/money'
import { useAuthStore } from '@/stores/auth'
import { getSettings } from '../api'
import AlertsForm from '../components/settings/AlertsForm.vue'
import DisplaySettingsForm from '../components/settings/DisplaySettingsForm.vue'
import GeneralSettingsForm from '../components/settings/GeneralSettingsForm.vue'
import IntegrationsForm from '../components/settings/IntegrationsForm.vue'
import ModulesForm from '../components/settings/ModulesForm.vue'
import PerformanceForm from '../components/settings/PerformanceForm.vue'
import type { SchoolSettings } from '../types'

/** The school's own settings, one tab each: details, connections, alerts, modules and the app's bills. */
useHead({ title: 'System settings' })
const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const confirm = useConfirm()
const canSave = computed(() => auth.can('system-setting.update'))

const tabs = computed(() => [
  { value: 'school', label: 'School' },
  { value: 'display', label: 'Dates and times' },
  { value: 'connections', label: 'Connections' },
  ...(auth.can('system-setting.notification.settings') ? [{ value: 'alerts', label: 'Alerts' }] : []),
  ...(auth.can('system-setting.module.permissions') ? [{ value: 'modules', label: 'Modules' }] : []),
  { value: 'performance', label: 'Performance' },
  { value: 'plan', label: 'Plan and bills' },
])
const tab = computed({
  get: () => {
    const wanted = String(route.query.tab ?? '')
    return tabs.value.some((item) => item.value === wanted) ? wanted : 'school'
  },
  set: async (value: string) => {
    if (value === tab.value) return
    if (dirty[tab.value] && !(await confirm({ title: 'Leave this tab without saving?', description: 'Your changes on this tab are not saved yet.', confirmLabel: 'Leave', danger: true }))) return
    dirty[tab.value] = false
    void router.replace({ query: { ...route.query, tab: value === 'school' ? undefined : value } })
  },
})

const settings = ref<SchoolSettings | null>(null)
const loading = ref(true)
const error = ref<ApiError | null>(null)
const dirty = reactive<Record<string, boolean>>({})
async function load(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    settings.value = await getSettings()
  } catch (failure) {
    error.value = toApiError(failure)
  } finally {
    loading.value = false
  }
}
onMounted(load)
onBeforeRouteLeave(async (to) => {
  if (to.name === route.name) return true
  return !Object.values(dirty).some(Boolean) || confirm({ title: 'Leave without saving?', description: 'Some settings are not saved yet.', confirmLabel: 'Leave', danger: true })
})

const canPrintBills = computed(() => auth.can('system-setting.print.invoice.history'))
const plan = computed(() => settings.value?.plan)
const month = (value: string) => formatDate(`${value}-01`, 'MMMM YYYY')
</script>

<template>
  <div>
    <PageHeader title="System settings" description="The school's details, how alerts are sent and which parts of the app are in use." />

    <Skeleton v-if="loading" class="h-96 rounded-lg" aria-busy="true" />
    <Card v-else-if="error">
      <EmptyState :icon="TriangleAlert" title="The settings could not be loaded" :description="error.message">
        <Button variant="outline" @click="load"><RefreshCw aria-hidden="true" />Try again</Button>
      </EmptyState>
    </Card>
    <Tabs v-else-if="settings" v-model="tab" :tabs="tabs">
      <template #school>
        <GeneralSettingsForm :general="settings.general" :can-save="canSave" @saved="settings = $event" @dirty="dirty.school = $event" />
      </template>
      <template #display>
        <DisplaySettingsForm :display="settings.display" :can-save="canSave" @saved="settings = $event" @dirty="dirty.display = $event" />
      </template>
      <template #connections>
        <IntegrationsForm :integrations="settings.integrations" :can-save="canSave" @saved="settings = $event" @dirty="dirty.connections = $event" />
      </template>
      <template #alerts>
        <AlertsForm :alerts="settings.alerts" :integrations="settings.integrations" can-save @saved="settings = $event" @dirty="dirty.alerts = $event" />
      </template>
      <template #modules>
        <ModulesForm @dirty="dirty.modules = $event" />
      </template>
      <template #performance>
        <PerformanceForm :can-save="canSave" @dirty="dirty.performance = $event" />
      </template>
      <template #plan>
        <div class="grid gap-4 lg:grid-cols-[20rem_1fr]">
          <Card class="self-start">
            <CardHeader title="Your plan" description="Read only. It follows the school's subscription." />
            <CardContent>
              <dl class="grid gap-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-muted-foreground">Students allowed</dt><dd class="font-medium">{{ plan?.student_capacity?.toLocaleString() ?? 'Not set' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted-foreground">Plan valid until</dt><dd class="font-medium">{{ plan?.validity ? formatDate(plan.validity) : 'Not set' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted-foreground">SMS left</dt><dd class="font-medium">{{ plan?.available_sms?.toLocaleString() ?? 'Not set' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-muted-foreground">SMS valid until</dt><dd class="font-medium">{{ plan?.sms_validity ? formatDate(plan.sms_validity) : 'Not set' }}</dd></div>
              </dl>
            </CardContent>
          </Card>
          <Card>
            <CardHeader title="Bills" description="What the school has been billed for the app each month." />
            <CardContent class="grid gap-3">
              <EmptyState v-if="!settings.invoices.length" title="No bills yet" description="Monthly bills for the app show here." />
              <div v-else class="overflow-x-auto">
                <table class="w-full text-sm">
                  <thead>
                    <tr class="border-b text-left text-muted-foreground">
                      <th scope="col" class="py-2 pr-4 font-medium">Month</th>
                      <th scope="col" class="py-2 pr-4 text-right font-medium">Amount</th>
                      <th scope="col" class="py-2 pr-4 font-medium">Status</th>
                      <th scope="col" class="py-2 font-medium">Paid on</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="bill in settings.invoices" :key="bill.id" class="border-b last:border-0">
                      <td class="py-2 pr-4">{{ month(bill.month) }}</td>
                      <td class="py-2 pr-4 text-right tabular-nums">{{ formatMoney(bill.amount) }}</td>
                      <td class="py-2 pr-4"><Badge :tone="bill.status.toLowerCase() === 'paid' ? 'success' : 'warning'" class="capitalize">{{ bill.status }}</Badge></td>
                      <td class="py-2">{{ bill.paid_on ? formatDate(bill.paid_on) : '—' }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div v-if="canPrintBills && settings.invoices.length" class="flex justify-end">
                <Button as="a" href="/print/system-invoices" target="_blank" rel="noopener" variant="outline"><Printer aria-hidden="true" />Print bills</Button>
              </div>
            </CardContent>
          </Card>
        </div>
      </template>
    </Tabs>
  </div>
</template>
