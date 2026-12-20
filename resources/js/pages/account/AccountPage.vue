<script setup lang="ts">
import { KeyRound } from '@lucide/vue'
import { z } from 'zod'
import FormField from '@/components/app/FormField.vue'
import PageHeader from '@/components/app/PageHeader.vue'
import { Badge, Button, Card, CardContent, CardFooter, CardHeader, Input } from '@/components/ui'
import { formatDate } from '@/lib/dates'
import { useServerForm } from '@/lib/form'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const canChangePassword = auth.can('user-settings.password.update')

const schema = z
  .object({
    current_password: z.string().min(1, 'Enter your current password.'),
    password: z.string().min(8, 'Use at least 8 characters.').max(255),
    password_confirmation: z.string(),
  })
  .refine((values) => values.password === values.password_confirmation, {
    path: ['password_confirmation'],
    message: 'The two passwords are not the same.',
  })
  .refine((values) => values.password !== values.current_password, {
    path: ['password'],
    message: 'Choose a password that is different from the current one.',
  })

const { form, submit, submitting } = useServerForm(
  schema,
  { initialValues: { current_password: '', password: '', password_confirmation: '' }, successMessage: 'Your password is changed.' },
  async (values) => {
    await auth.changePassword(values)
    form.resetForm()
  },
)
const [current, currentAttrs] = form.defineField('current_password')
const [password, passwordAttrs] = form.defineField('password')
const [confirmation, confirmationAttrs] = form.defineField('password_confirmation')
</script>

<template>
  <div class="grid gap-6">
    <PageHeader title="My account" description="Your sign-in details and password." />

    <div class="grid gap-6 lg:grid-cols-[1fr_1.4fr]">
      <Card>
        <CardHeader title="Profile" />
        <CardContent>
          <dl class="grid gap-4 text-sm">
            <div><dt class="text-muted-foreground">User name</dt><dd class="font-medium">{{ auth.user?.name }}</dd></div>
            <div><dt class="text-muted-foreground">Email</dt><dd class="font-medium">{{ auth.user?.email }}</dd></div>
            <div>
              <dt class="text-muted-foreground">Account type</dt>
              <dd class="mt-1 flex gap-2">
                <Badge tone="primary" class="capitalize">{{ auth.user?.type }}</Badge>
                <Badge v-if="auth.user?.is_developer" tone="accent">Developer</Badge>
              </dd>
            </div>
            <div v-if="auth.academicSession">
              <dt class="text-muted-foreground">Working in session</dt>
              <dd class="font-medium">
                {{ auth.academicSession.title }}
                <span class="font-normal text-muted-foreground">({{ formatDate(auth.academicSession.start) }} – {{ formatDate(auth.academicSession.end) }})</span>
              </dd>
            </div>
          </dl>
        </CardContent>
      </Card>

      <Card v-if="!canChangePassword">
        <CardHeader title="Change password" />
        <CardContent class="text-sm text-muted-foreground">Your role does not include changing the password here. Ask your school's administrator if you need a new one.</CardContent>
      </Card>
      <Card v-else>
        <form novalidate @submit="submit">
          <CardHeader title="Change password" description="Use at least 8 characters. A short sentence is easy to remember and hard to guess." />
          <CardContent class="grid gap-5">
            <FormField v-slot="field" label="Current password" :error="form.errors.value.current_password">
              <Input v-model="current" v-bind="{ ...field, ...currentAttrs }" type="password" autocomplete="current-password" />
            </FormField>
            <FormField v-slot="field" label="New password" :error="form.errors.value.password">
              <Input v-model="password" v-bind="{ ...field, ...passwordAttrs }" type="password" autocomplete="new-password" />
            </FormField>
            <FormField v-slot="field" label="New password again" :error="form.errors.value.password_confirmation">
              <Input v-model="confirmation" v-bind="{ ...field, ...confirmationAttrs }" type="password" autocomplete="new-password" />
            </FormField>
          </CardContent>
          <CardFooter>
            <Button type="submit" :loading="submitting"><KeyRound v-if="!submitting" aria-hidden="true" />Change password</Button>
          </CardFooter>
        </form>
      </Card>
    </div>
  </div>
</template>
