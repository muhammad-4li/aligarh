<script setup lang="ts">
import { Eye, EyeOff, LogIn } from '@lucide/vue'
import { ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { z } from 'zod'
import FormField from '@/components/app/FormField.vue'
import { Alert, Button, Checkbox, Input, Label } from '@/components/ui'
import { useServerForm } from '@/lib/form'
import { safeRedirect } from '@/router/guards'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const showPassword = ref(false)

const schema = z.object({
  login: z.string().trim().min(1, 'Enter your user name or email.'),
  password: z.string().min(1, 'Enter your password.'),
  remember: z.boolean(),
})

const { form, submit, submitting } = useServerForm(schema, { initialValues: { login: '', password: '', remember: true } }, async (values) => {
  await auth.login(values)
  await router.replace(safeRedirect(route.query.redirect))
})

const [login, loginAttrs] = form.defineField('login')
const [password, passwordAttrs] = form.defineField('password')
const [remember] = form.defineField('remember')
</script>

<template>
  <div>
    <h1 class="text-2xl font-semibold tracking-tight">Sign in</h1>
    <p class="mt-1 text-sm text-muted-foreground">Use the user name or email your school gave you.</p>

    <Alert v-if="route.query.redirect" tone="info" class="mt-6">Please sign in to continue.</Alert>

    <form class="mt-8 grid gap-5" novalidate @submit="submit">
      <FormField v-slot="field" label="User name or email" :error="form.errors.value.login">
        <Input v-model="login" v-bind="{ ...field, ...loginAttrs }" autocomplete="username" autofocus />
      </FormField>

      <FormField v-slot="field" label="Password" :error="form.errors.value.password">
        <div class="relative">
          <Input
            v-model="password"
            v-bind="{ ...field, ...passwordAttrs }"
            :type="showPassword ? 'text' : 'password'"
            autocomplete="current-password"
            class="pr-10"
          />
          <button
            type="button"
            class="absolute inset-y-0 right-0 grid w-10 place-items-center text-muted-foreground hover:text-foreground"
            :aria-label="showPassword ? 'Hide password' : 'Show password'"
            :aria-pressed="showPassword"
            @click="showPassword = !showPassword"
          >
            <EyeOff v-if="showPassword" class="size-4" aria-hidden="true" />
            <Eye v-else class="size-4" aria-hidden="true" />
          </button>
        </div>
      </FormField>

      <div class="flex items-center justify-between">
        <div class="flex items-center gap-2">
          <Checkbox id="remember" v-model="remember" />
          <Label for="remember" class="font-normal">Keep me signed in</Label>
        </div>
        <RouterLink :to="{ name: 'forgot-password' }" class="text-sm font-medium text-primary hover:underline">Forgot password?</RouterLink>
      </div>

      <Button type="submit" size="lg" :loading="submitting">
        <LogIn v-if="!submitting" aria-hidden="true" />
        Sign in
      </Button>
    </form>
  </div>
</template>
