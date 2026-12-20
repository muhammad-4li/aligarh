<script setup lang="ts">
import { Save } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import EmptyState from '@/components/app/EmptyState.vue'
import { Button, Card, CardContent, CardHeader, Switch } from '@/components/ui'
import { toApiError } from '@/lib/errors'
import { saveAlerts } from '../../api'
import type { AlertSetting, IntegrationSettings, SchoolSettings } from '../../types'

/** Which alerts go out by email, SMS or WhatsApp. */
const props = defineProps<{ alerts: AlertSetting[]; integrations: IntegrationSettings; canSave: boolean }>()
const emit = defineEmits<{ saved: [settings: SchoolSettings]; dirty: [dirty: boolean] }>()

const rows = ref<AlertSetting[]>(props.alerts.map((alert) => ({ ...alert })))
const snapshot = ref(JSON.stringify(rows.value))
watch(() => props.alerts, (alerts) => {
  rows.value = alerts.map((alert) => ({ ...alert }))
  snapshot.value = JSON.stringify(rows.value)
})
const dirty = computed(() => JSON.stringify(rows.value) !== snapshot.value)
watch(dirty, (value) => emit('dirty', value), { immediate: true })

const channels = computed(() => [
  { key: 'mail' as const, label: 'Email', ready: !!props.integrations.smtp.host },
  { key: 'sms' as const, label: 'SMS', ready: !!props.integrations.sms.provider },
  { key: 'whatsapp' as const, label: 'WhatsApp', ready: !!props.integrations.whatsapp.provider },
])
const notReady = computed(() => channels.value.filter((channel) => !channel.ready && rows.value.some((row) => row[channel.key])).map((channel) => channel.label))

const saving = ref(false)
async function save(): Promise<void> {
  saving.value = true
  try {
    emit('saved', await saveAlerts(rows.value.map(({ id, mail, sms, whatsapp }) => ({ id, mail, sms, whatsapp }))))
    toast.success('The alert choices are saved.')
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <Card>
    <CardHeader title="Alerts" description="Choose how each alert reaches parents and staff, e.g. send absence alerts by SMS." />
    <CardContent class="grid gap-4">
      <EmptyState v-if="!rows.length" title="No alerts to set up" description="This school has no alerts yet." />
      <div v-else class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead>
            <tr class="border-b text-left text-muted-foreground">
              <th scope="col" class="py-2 pr-4 font-medium">Alert</th>
              <th v-for="channel in channels" :key="channel.key" scope="col" class="w-24 py-2 text-center font-medium">{{ channel.label }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in rows" :key="row.id" class="border-b last:border-0">
              <th scope="row" class="py-2.5 pr-4 text-left font-medium">{{ row.label }}</th>
              <td v-for="channel in channels" :key="channel.key" class="py-2.5 text-center">
                <Switch v-model="row[channel.key]" :disabled="!canSave" :aria-label="`${row.label} by ${channel.label}`" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="notReady.length" role="status" class="text-xs text-warning">
        {{ notReady.join(' and ') }} {{ notReady.length > 1 ? 'are' : 'is' }} not set up yet, so those alerts will not go out. Set {{ notReady.length > 1 ? 'them' : 'it' }} up under Connections.
      </p>
      <div v-if="canSave && rows.length" class="flex justify-end">
        <Button :loading="saving" :disabled="!dirty" @click="save"><Save aria-hidden="true" />Save alerts</Button>
      </div>
    </CardContent>
  </Card>
</template>
