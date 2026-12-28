<script setup lang="ts">
import { useHead } from '@unhead/vue'
import { History, Send } from '@lucide/vue'
import { watchDebounced } from '@vueuse/core'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import { toast } from 'vue-sonner'
import PageHeader from '@/components/app/PageHeader.vue'
import { Alert, Button, Card, CardContent, CardHeader, ChoiceGroup, Combobox, Label, Select, Textarea } from '@/components/ui'
import { useConfirm } from '@/composables/useConfirm'
import { toApiError } from '@/lib/errors'
import { useClassOptions } from '@/lib/lookups/classes'
import { useAuthStore } from '@/stores/auth'
import { getMessageSetup, listRecipients, previewMessage, sendMessage, type RecipientOption } from '../api'
import type { Audience, MessageInput, MessagePreview, MessageSetup } from '../types'

/** Send a message to families or staff. Each person gets it with their own details filled in. */
useHead({ title: 'Messages' })
const auth = useAuthStore()
const confirm = useConfirm()
const { classes } = useClassOptions()

const setup = ref<MessageSetup | null>(null)
const setupError = ref<string | null>(null)
onMounted(async () => {
  try {
    setup.value = await getMessageSetup()
  } catch (failure) {
    setupError.value = toApiError(failure).message
  }
})
const channels = computed(() => {
  const on = setup.value?.channels
  return on ? [on.sms && 'SMS', on.mail && 'email'].filter(Boolean).join(' and ') : ''
})

const audiences: Array<{ value: Audience; label: string; one: string; lookup: 'student' | 'guardian' | 'teacher' | 'employee' }> = [
  { value: 'students', label: "Students' families", one: 'student', lookup: 'student' },
  { value: 'guardians', label: 'Guardians', one: 'guardian', lookup: 'guardian' },
  { value: 'teachers', label: 'Teachers', one: 'teacher', lookup: 'teacher' },
  { value: 'employees', label: 'Employees', one: 'employee', lookup: 'employee' },
]
const form = reactive({ audience: 'students' as Audience, scope: 'all' as 'all' | 'one', class_id: undefined as number | undefined, person_id: undefined as number | undefined, message: '' })
const current = computed(() => audiences.find((item) => item.value === form.audience)!)
const people = ref<RecipientOption[]>([])
watch(() => form.audience, async () => {
  form.person_id = undefined
  form.scope = 'all'
  people.value = []
  people.value = await listRecipients(current.value.lookup).catch(() => [])
}, { immediate: true })

const scopeOptions = computed(() => form.audience === 'students'
  ? [{ value: 'all', label: 'A whole class' }, { value: 'one', label: 'One student' }]
  : [{ value: 'all', label: `All ${current.value.label.toLowerCase()}` }, { value: 'one', label: `One ${current.value.one}` }])
const classOptions = computed(() => classes.value.map((item) => ({ value: item.id, label: item.name })))
const personOptions = computed(() => people.value.map((person) => ({ value: person.id, label: person.detail ? `${person.name} (${person.detail})` : person.name })))
const tokens = computed(() => setup.value?.tokens[form.audience] ?? [])

const textarea = ref<InstanceType<typeof Textarea> | null>(null)
function insert(token: string): void {
  const field = (textarea.value?.$el as HTMLTextAreaElement | undefined) ?? null
  const text = `{${token}}`
  const at = field ? field.selectionStart : form.message.length
  form.message = form.message.slice(0, at) + text + form.message.slice(field ? field.selectionEnd : at)
  requestAnimationFrame(() => {
    field?.focus()
    field?.setSelectionRange(at + text.length, at + text.length)
  })
}

const payload = computed<MessageInput | null>(() => {
  if (form.scope === 'one' && !form.person_id) return null
  if (form.audience === 'students' && form.scope === 'all' && !form.class_id) return null
  return {
    audience: form.audience,
    class_id: form.audience === 'students' && form.scope === 'all' ? form.class_id : null,
    person_id: form.scope === 'one' ? form.person_id : null,
    message: form.message.trim(),
  }
})
const preview = ref<MessagePreview | null>(null)
const previewing = ref(false)
watchDebounced(payload, async (value) => {
  preview.value = null
  if (!value) return
  previewing.value = true
  try {
    preview.value = await previewMessage(value)
  } catch {
    preview.value = null
  } finally {
    previewing.value = false
  }
}, { debounce: 350, deep: true, immediate: true })

const noChannel = computed(() => !!setup.value && !setup.value.channels.sms && !setup.value.channels.mail)
const problem = computed(() => {
  if (!payload.value) return form.audience === 'students' && form.scope === 'all' ? 'Choose a class.' : `Choose the ${current.value.one}.`
  if (!form.message.trim()) return 'Write the message.'
  if (preview.value && preview.value.recipients === 0) return 'None of these people has a phone number or email saved.'
  return null
})
const sending = ref(false)
async function send(): Promise<void> {
  if (!payload.value || problem.value || !preview.value) return
  const count = preview.value.recipients
  const ok = await confirm({
    title: `Send this message to ${count.toLocaleString()} ${count === 1 ? 'person' : 'people'}?`,
    description: `It goes by ${channels.value}${form.audience === 'students' ? " to each student's guardian" : ''}, with each person's own details filled in. A sent message cannot be taken back.`,
    confirmLabel: 'Send message',
  })
  if (!ok) return
  sending.value = true
  try {
    const result = await sendMessage(payload.value)
    toast.success(`The message is on its way to ${result.queued.toLocaleString()} ${result.queued === 1 ? 'person' : 'people'}.`)
    form.message = ''
  } catch (failure) {
    toast.error(toApiError(failure).message)
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <div>
    <PageHeader title="Messages" description="Send a message to families or staff. Each person gets it with their own details filled in.">
      <template v-if="auth.can(['msg-notifications.msg.log', 'smsnotifications.history'])" #actions>
        <Button as-child variant="outline"><RouterLink :to="{ name: 'message-log' }"><History aria-hidden="true" />What was sent</RouterLink></Button>
      </template>
    </PageHeader>

    <Alert v-if="setupError" tone="danger" class="mb-4">{{ setupError }}</Alert>
    <Alert v-else-if="noChannel" tone="warning" title="No way of sending is turned on" class="mb-4">
      <p>Turn on SMS or email for messages in System settings before sending.</p>
    </Alert>
    <p v-else-if="channels" class="mb-4 text-sm text-muted-foreground">Messages go by {{ channels }}.</p>

    <div class="grid gap-4 lg:grid-cols-[1fr_22rem]">
      <Card>
        <CardContent class="grid gap-5 pt-5">
          <div class="grid gap-4 sm:grid-cols-3">
            <div class="grid gap-1.5"><Label for="message-audience">Send to</Label><Select id="message-audience" v-model="form.audience" :options="audiences" /></div>
            <div class="grid gap-1.5"><Label for="message-scope">Who</Label><ChoiceGroup id="message-scope" v-model="form.scope" :options="scopeOptions" /></div>
            <div v-if="form.audience === 'students' && form.scope === 'all'" class="grid gap-1.5">
              <Label for="message-class">Class</Label><Select id="message-class" v-model="form.class_id" :options="classOptions" placeholder="Choose a class" />
            </div>
            <div v-else-if="form.scope === 'one'" class="grid gap-1.5">
              <Label for="message-person">{{ current.one[0]!.toUpperCase() + current.one.slice(1) }}</Label>
              <Combobox id="message-person" v-model="form.person_id" :options="personOptions" placeholder="Type a name" />
            </div>
          </div>
          <div class="grid gap-1.5">
            <Label for="message-text">Message</Label>
            <Textarea id="message-text" ref="textarea" v-model="form.message" rows="6" maxlength="2000" placeholder="e.g. Dear parent, {student_name} has a test on Monday." />
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
              <span class="text-muted-foreground">Fill in:</span>
              <Button v-for="token in tokens" :key="token" variant="outline" size="sm" type="button" class="h-7" @click="insert(token)">{{ token.replace(/_/g, ' ') }}</Button>
            </div>
            <p class="text-xs text-muted-foreground">{{ form.message.length.toLocaleString() }} of 2,000 characters. An SMS holds about 160, so a longer one may cost more than one SMS.</p>
          </div>
        </CardContent>
      </Card>

      <Card class="content-start lg:sticky lg:top-20">
        <CardHeader title="Before you send" />
        <CardContent class="grid gap-3 text-sm" aria-live="polite">
          <p v-if="previewing" class="text-muted-foreground">Counting who gets it…</p>
          <template v-else-if="preview">
            <p><b class="tabular-nums">{{ preview.recipients.toLocaleString() }}</b> {{ preview.recipients === 1 ? 'person gets' : 'people get' }} this message.</p>
            <p v-if="preview.without_contact" class="text-warning">{{ preview.without_contact.toLocaleString() }} left out: no phone or email saved.</p>
            <div v-if="preview.sample && form.message.trim()" class="rounded-md border bg-muted/40 p-3">
              <p class="mb-1 text-xs font-medium text-muted-foreground">How it reads for {{ preview.sample.name }}</p>
              <p class="whitespace-pre-line">{{ preview.sample.message }}</p>
            </div>
          </template>
          <p v-if="problem && !previewing" class="text-muted-foreground">{{ problem }}</p>
          <Button v-if="auth.can('msg-notifications.send')" :disabled="!!problem || previewing || noChannel || !preview" :loading="sending" @click="send"><Send v-if="!sending" aria-hidden="true" />Send message</Button>
        </CardContent>
      </Card>
    </div>
  </div>
</template>
