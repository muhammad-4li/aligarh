<script setup lang="ts">
import { ArrowLeft, MailCheck } from '@lucide/vue'
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { z } from 'zod'
import FormField from '@/components/app/FormField.vue'
import { Alert, Button, Input } from '@/components/ui'
import { useServerForm } from '@/lib/form'
import { http } from '@/lib/http'
import type { Message } from '@/types/api'

const sentMessage = ref<string | null>(null)

const schema = z.object({ email: z.email('Enter a valid email address.') })

const { form, submit, submitting } = useServerForm(schema, { initialValues: { email: '' } }, async (values) => {
  const { data } = await http.post<Message>('/auth/forgot-password', values)
  sentMessage.value = data.message
})
const [email, emailAttrs] = form.defineField('email')
</script>

<template>
  <div>
    <RouterLink :to="{ name: 'login' }" class="mb-8 inline-flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground">
      <ArrowLeft class="size-4" aria-hidden="true" />Back to sign in
    </RouterLink>

    <h1 class="text-2xl font-semibold tracking-tight">Forgotten password</h1>
    <p class="mt-1 text-sm text-muted-foreground">We'll email you a link to set a new password.</p>

    <Alert v-if="sentMessage" tone="success" title="Check your email" class="mt-8">
      <p>{{ sentMessage }} If no email comes in a few minutes, check the spam folder or ask your school office.</p>
    </Alert>

    <form v-else class="mt-8 grid gap-5" novalidate @submit="submit">
      <FormField v-slot="field" label="Email" :error="form.errors.value.email">
        <Input v-model="email" v-bind="{ ...field, ...emailAttrs }" type="email" autocomplete="email" autofocus />
      </FormField>
      <Button type="submit" size="lg" :loading="submitting">
        <MailCheck v-if="!submitting" aria-hidden="true" />
        Send the link
      </Button>
    </form>
  </div>
</template>
