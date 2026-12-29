<script setup lang="ts">
import NumberInput from '@/components/app/NumberInput.vue'
import { Mail, MessageCircle, MessageSquareText, Save } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import FormField from '@/components/app/FormField.vue'
import { Badge, Button, Card, CardContent, CardHeader, ChoiceGroup, Input, Select } from '@/components/ui'
import { toApiError } from '@/lib/errors'
import { saveIntegrations } from '../../api'
import type { IntegrationSettings, SchoolSettings } from '../../types'

/**
 * Email, SMS and WhatsApp connections. Saved passwords, tokens and secrets are never shown:
 * a field left empty keeps the one saved.
 */
const props = defineProps<{ integrations: IntegrationSettings; canSave: boolean }>()
const emit = defineEmits<{ saved: [settings: SchoolSettings]; dirty: [dirty: boolean] }>()

const NONE = 'none'
function toForm(saved: IntegrationSettings) {
  return {
    smtp: { mailer: saved.smtp.mailer ?? 'smtp', host: saved.smtp.host ?? '', port: saved.smtp.port ? String(saved.smtp.port) : '', from_address: saved.smtp.from_address ?? '', username: saved.smtp.username ?? '', password: '', encryption: saved.smtp.encryption ?? NONE },
    sms: { provider: saved.sms.provider ?? NONE, url: saved.sms.url ?? '', api_token: '', api_secret: '', sender: saved.sms.sender ?? '' },
    whatsapp: { provider: saved.whatsapp.provider ?? NONE, url: saved.whatsapp.url ?? '', api_token: '', phone_id: saved.whatsapp.phone_id ?? '', type: saved.whatsapp.type ?? '' },
  }
}
const form = ref(toForm(props.integrations))
const snapshot = ref(JSON.stringify(form.value))
watch(() => props.integrations, (saved) => {
  form.value = toForm(saved)
  snapshot.value = JSON.stringify(form.value)
})
const dirty = computed(() => JSON.stringify(form.value) !== snapshot.value)
watch(dirty, (value) => emit('dirty', value), { immediate: true })

const encryptions = [{ value: NONE, label: 'None' }, { value: 'tls', label: 'TLS (usually port 587)' }, { value: 'ssl', label: 'SSL (usually port 465)' }]
const smsProviders = [{ value: NONE, label: 'Not set up' }, { value: 'lifetimesms', label: 'LifetimeSMS' }]
const whatsappProviders = [{ value: NONE, label: 'Not set up' }, { value: 'whatsapp business', label: 'WhatsApp Business' }]
const keep = (saved: boolean) => (saved ? 'Saved. Leave empty to keep it.' : undefined)
const text = (value: string) => value.trim() || null

const errors = ref<Record<string, string>>({})
const saving = ref(false)
async function save(): Promise<void> {
  const { smtp, sms, whatsapp } = form.value
  saving.value = true
  errors.value = {}
  try {
    emit('saved', await saveIntegrations({
      smtp: { mailer: text(smtp.mailer), host: text(smtp.host), port: smtp.port ? Number(smtp.port) : null, from_address: text(smtp.from_address), username: text(smtp.username), password: text(smtp.password), encryption: smtp.encryption === NONE ? null : (smtp.encryption as 'tls' | 'ssl') },
      sms: { provider: sms.provider === NONE ? null : 'lifetimesms', url: text(sms.url), api_token: text(sms.api_token), api_secret: text(sms.api_secret), sender: text(sms.sender) },
      whatsapp: { provider: whatsapp.provider === NONE ? null : 'whatsapp business', url: text(whatsapp.url), api_token: text(whatsapp.api_token), phone_id: text(whatsapp.phone_id), type: text(whatsapp.type) },
    }))
    toast.success('The connections are saved.')
  } catch (failure) {
    const error = toApiError(failure)
    errors.value = error.fields
    toast.error(error.message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <form class="grid gap-4" autocomplete="off" @submit.prevent="save">
    <Card>
      <CardHeader title="Email" description="The mail server used to send alerts and messages by email." />
      <CardContent>
        <fieldset class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" :disabled="!canSave">
          <legend class="sr-only">Email</legend>
          <FormField v-slot="f" label="Mail server" :error="errors['smtp.host']"><Input v-bind="f" v-model="form.smtp.host" placeholder="e.g. smtp.gmail.com" /></FormField>
          <FormField v-slot="f" label="Port" :error="errors['smtp.port']"><NumberInput v-bind="f" v-model="form.smtp.port" maxlength="5" placeholder="e.g. 587" /></FormField>
          <FormField v-slot="f" label="Encryption" :error="errors['smtp.encryption']"><ChoiceGroup v-bind="f" v-model="form.smtp.encryption" :options="encryptions" /></FormField>
          <FormField v-slot="f" label="Send from" :error="errors['smtp.from_address']"><Input v-bind="f" v-model="form.smtp.from_address" type="email" placeholder="e.g. office@school.pk" /></FormField>
          <FormField v-slot="f" label="User name" :error="errors['smtp.username']"><Input v-bind="f" v-model="form.smtp.username" autocomplete="off" /></FormField>
          <FormField v-slot="f" label="Password" :error="errors['smtp.password']" :hint="keep(integrations.smtp.has_password)">
            <Input v-bind="f" v-model="form.smtp.password" type="password" autocomplete="new-password" :placeholder="integrations.smtp.has_password ? '••••••••' : ''" />
          </FormField>
        </fieldset>
      </CardContent>
    </Card>

    <Card>
      <CardHeader title="SMS" description="The SMS company used for alerts and messages." />
      <CardContent>
        <fieldset class="grid gap-4 sm:grid-cols-2" :disabled="!canSave">
          <legend class="sr-only">SMS</legend>
          <FormField v-slot="f" label="Company" :error="errors['sms.provider']"><Select v-bind="f" v-model="form.sms.provider" :options="smsProviders" /></FormField>
          <FormField v-slot="f" label="Sender name" :error="errors['sms.sender']" hint="3 to 11 letters or numbers, no spaces. e.g. AligarhSch"><Input v-bind="f" v-model="form.sms.sender" maxlength="11" /></FormField>
          <div class="sm:col-span-2"><FormField v-slot="f" label="Web address" :error="errors['sms.url']"><Input v-bind="f" v-model="form.sms.url" type="url" placeholder="https://" /></FormField></div>
          <FormField v-slot="f" label="API token" :error="errors['sms.api_token']" :hint="keep(integrations.sms.has_api_token)">
            <Input v-bind="f" v-model="form.sms.api_token" type="password" autocomplete="new-password" :placeholder="integrations.sms.has_api_token ? '••••••••' : ''" />
          </FormField>
          <FormField v-slot="f" label="API secret" :error="errors['sms.api_secret']" :hint="keep(integrations.sms.has_api_secret)">
            <Input v-bind="f" v-model="form.sms.api_secret" type="password" autocomplete="new-password" :placeholder="integrations.sms.has_api_secret ? '••••••••' : ''" />
          </FormField>
        </fieldset>
      </CardContent>
    </Card>

    <Card>
      <CardHeader title="WhatsApp" description="The WhatsApp Business number used for alerts and messages." />
      <CardContent>
        <fieldset class="grid gap-4 sm:grid-cols-2" :disabled="!canSave">
          <legend class="sr-only">WhatsApp</legend>
          <FormField v-slot="f" label="Company" :error="errors['whatsapp.provider']"><Select v-bind="f" v-model="form.whatsapp.provider" :options="whatsappProviders" /></FormField>
          <FormField v-slot="f" label="Phone number ID" :error="errors['whatsapp.phone_id']"><Input v-bind="f" v-model="form.whatsapp.phone_id" /></FormField>
          <FormField v-slot="f" label="Web address" :error="errors['whatsapp.url']"><Input v-bind="f" v-model="form.whatsapp.url" type="url" placeholder="https://" /></FormField>
          <FormField v-slot="f" label="Message type" :error="errors['whatsapp.type']" hint="e.g. text or template"><Input v-bind="f" v-model="form.whatsapp.type" /></FormField>
          <div class="sm:col-span-2">
            <FormField v-slot="f" label="Access token" :error="errors['whatsapp.api_token']" :hint="keep(integrations.whatsapp.has_api_token)">
              <Input v-bind="f" v-model="form.whatsapp.api_token" type="password" autocomplete="new-password" :placeholder="integrations.whatsapp.has_api_token ? '••••••••' : ''" />
            </FormField>
          </div>
        </fieldset>
      </CardContent>
    </Card>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap gap-2 text-xs" aria-label="Which connections are set up">
        <Badge :tone="integrations.smtp.host ? 'success' : 'neutral'"><Mail aria-hidden="true" />Email {{ integrations.smtp.host ? 'set up' : 'not set up' }}</Badge>
        <Badge :tone="integrations.sms.provider ? 'success' : 'neutral'"><MessageSquareText aria-hidden="true" />SMS {{ integrations.sms.provider ? 'set up' : 'not set up' }}</Badge>
        <Badge :tone="integrations.whatsapp.provider ? 'success' : 'neutral'"><MessageCircle aria-hidden="true" />WhatsApp {{ integrations.whatsapp.provider ? 'set up' : 'not set up' }}</Badge>
      </div>
      <Button v-if="canSave" type="submit" :loading="saving" :disabled="!dirty"><Save aria-hidden="true" />Save connections</Button>
    </div>
  </form>
</template>
