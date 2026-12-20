<script setup lang="ts">
import { useRoute, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import FormField from '@/components/app/FormField.vue'
import { Button, Input } from '@/components/ui'
import { useServerForm } from '@/lib/form'
import { http } from '@/lib/http'

const route = useRoute()
const router = useRouter()

const schema = z
  .object({
    email: z.email('Enter a valid email address.'),
    password: z.string().min(8, 'Use at least 8 characters.').max(255),
    password_confirmation: z.string(),
  })
  .refine((values) => values.password === values.password_confirmation, {
    path: ['password_confirmation'],
    message: 'The two passwords are not the same.',
  })

const { form, submit, submitting } = useServerForm(
  schema,
  { initialValues: { email: typeof route.query.email === 'string' ? route.query.email : '', password: '', password_confirmation: '' } },
  async (values) => {
    await http.post('/auth/reset-password', { ...values, token: route.params.token })
    toast.success('Your password is changed. Please sign in.')
    await router.replace({ name: 'login' })
  },
)
const [email, emailAttrs] = form.defineField('email')
const [password, passwordAttrs] = form.defineField('password')
const [confirmation, confirmationAttrs] = form.defineField('password_confirmation')
</script>

<template>
  <div>
    <h1 class="text-2xl font-semibold tracking-tight">Set a new password</h1>
    <p class="mt-1 text-sm text-muted-foreground">Use at least 8 characters. A short sentence is easy to remember and hard to guess.</p>

    <form class="mt-8 grid gap-5" novalidate @submit="submit">
      <FormField v-slot="field" label="Email" :error="form.errors.value.email">
        <Input v-model="email" v-bind="{ ...field, ...emailAttrs }" type="email" autocomplete="email" />
      </FormField>
      <FormField v-slot="field" label="New password" :error="form.errors.value.password">
        <Input v-model="password" v-bind="{ ...field, ...passwordAttrs }" type="password" autocomplete="new-password" />
      </FormField>
      <FormField v-slot="field" label="New password again" :error="form.errors.value.password_confirmation">
        <Input v-model="confirmation" v-bind="{ ...field, ...confirmationAttrs }" type="password" autocomplete="new-password" />
      </FormField>
      <Button type="submit" size="lg" :loading="submitting">Save new password</Button>
    </form>
  </div>
</template>
