<script setup lang="ts">
import { Save } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { toast } from 'vue-sonner'
import { Button, Checkbox, ChoiceGroup, Combobox, Dialog, Input, Label, Select, Switch } from '@/components/ui'
import { toApiError, type FieldErrors } from '@/lib/errors'
import { useAuthStore } from '@/stores/auth'
import { addUser, updateUser } from '../api'
import type { StaffUser, StaffUserOptions } from '../types'
import EmailInput from '@/components/app/EmailInput.vue'
import { cleanEmail, isEmail } from '@/lib/contact'

/** Give a teacher or employee a sign-in, or change one when `user` is given. */
const props = defineProps<{ user?: StaffUser | null; options: StaffUserOptions | null }>()
const emit = defineEmits<{ saved: [user: StaffUser] }>()
const open = defineModel<boolean>('open', { default: false })
const auth = useAuthStore()
const canSetPassword = computed(() => !props.user || auth.can('users.update.update_password'))

const blank = () => ({
  type: 'teacher' as 'teacher' | 'employee', person_id: undefined as number | undefined, name: '', email: '', password: '', password_confirmation: '',
  active: true, role_id: undefined as number | undefined, allow_session: [] as number[],
})
const form = ref(blank())
const errors = ref<FieldErrors>({})
const saving = ref(false)
watch(open, (isOpen) => {
  if (!isOpen) return
  errors.value = {}
  const user = props.user
  form.value = user
    ? { ...blank(), type: user.type, active: user.active, role_id: user.role?.id, allow_session: [...user.allow_session] }
    : { ...blank(), allow_session: props.options?.sessions.at(-1) ? [props.options.sessions.at(-1)!.id] : [] }
})

const people = computed(() => (form.value.type === 'teacher' ? props.options?.teachers : props.options?.employees) ?? [])
const personOptions = computed(() => people.value.map((person) => ({ value: person.id, label: person.name })))
const roleOptions = computed(() => (props.options?.roles ?? []).map((role) => ({ value: role.id, label: role.name })))
const typeOptions = [{ value: 'teacher' as const, label: 'Teacher' }, { value: 'employee' as const, label: 'Employee' }]
watch(() => form.value.type, () => (form.value.person_id = undefined))
// Suggest a sign-in name and email from the person chosen.
watch(() => form.value.person_id, (id) => {
  const person = people.value.find((item) => item.id === id)
  if (!person || props.user) return
  if (!form.value.name) form.value.name = person.name.split(/\s+/)[0]!.toLowerCase().replace(/[^a-z0-9._-]/g, '')
  if (!form.value.email && person.email) form.value.email = person.email
})
function toggleSession(id: number, on: boolean | 'indeterminate'): void {
  form.value.allow_session = on === true ? [...new Set([...form.value.allow_session, id])] : form.value.allow_session.filter((item) => item !== id)
}

function check(): FieldErrors {
  const found: FieldErrors = {}
  const value = form.value
  if (!props.user) {
    if (!value.person_id) found.person_id = `Choose the ${value.type}.`
    if (!/^\S+$/.test(value.name)) found.name = 'Use one word with no spaces, e.g. ayesha.'
    if (!isEmail(cleanEmail(value.email))) found.email = 'Enter a valid email address, e.g. name@example.com.'
    if (value.password.length < 6) found.password = 'Use at least 6 characters.'
  } else if (value.password && value.password.length < 6) found.password = 'Use at least 6 characters.'
  if (value.password && value.password !== value.password_confirmation) found.password_confirmation = 'The two passwords are not the same.'
  if (!value.role_id) found.role_id = 'Choose a role.'
  if (!value.allow_session.length) found.allow_session = 'Tick at least one session.'
  return found
}

function checkEmail(): void {
  if (form.value.email && !isEmail(cleanEmail(form.value.email))) errors.value = { ...errors.value, email: 'Enter a valid email address, e.g. name@example.com.' }
  else if (errors.value.email) errors.value = { ...errors.value, email: '' }
}

async function save(): Promise<void> {
  errors.value = check()
  if (Object.keys(errors.value).length) return
  saving.value = true
  try {
    const value = form.value
    const saved = props.user
      ? await updateUser(props.user.id, { active: value.active, role_id: value.role_id!, allow_session: value.allow_session, ...(value.password ? { password: value.password, password_confirmation: value.password_confirmation } : {}) })
      : await addUser({ ...value, person_id: value.person_id!, role_id: value.role_id! })
    toast.success(props.user ? `${saved.name}'s sign-in is saved.` : `${saved.person?.name ?? saved.name} can sign in as ${saved.name} now.`)
    open.value = false
    emit('saved', saved)
  } catch (failure) {
    const error = toApiError(failure)
    errors.value = error.fields
    if (!error.isValidation) toast.error(error.message)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <Dialog v-model:open="open" size="lg" :title="user ? `Sign-in of ${user.person?.name ?? user.name}` : 'Give someone a sign-in'" :description="user ? `Signs in as ${user.name} (${user.email}).` : 'For a teacher or employee who does not have one yet.'">
    <form id="user-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit.prevent="save">
      <template v-if="!user">
        <div class="grid gap-1.5"><Label for="user-type">Teacher or employee</Label><ChoiceGroup id="user-type" v-model="form.type" :options="typeOptions" /></div>
        <div class="grid gap-1.5">
          <Label for="user-person">Who</Label>
          <Combobox id="user-person" v-model="form.person_id" :options="personOptions" placeholder="Type a name" :invalid="!!errors.person_id" :empty-text="`Every ${form.type} has a sign-in already.`" />
          <p v-if="errors.person_id" class="text-xs text-danger">{{ errors.person_id }}</p>
        </div>
        <div class="grid gap-1.5">
          <Label for="user-name">Sign-in name</Label><Input id="user-name" v-model="form.name" autocomplete="off" autocapitalize="off" :aria-invalid="!!errors.name" />
          <p v-if="errors.name" class="text-xs text-danger">{{ errors.name }}</p>
        </div>
        <div class="grid gap-1.5">
          <Label for="user-email">Email</Label><EmailInput id="user-email" v-model="form.email" @blur="checkEmail" autocomplete="off" :aria-invalid="!!errors.email" />
          <p v-if="errors.email" class="text-xs text-danger">{{ errors.email }}</p>
        </div>
      </template>
      <template v-if="canSetPassword">
        <div class="grid gap-1.5">
          <Label for="user-password">{{ user ? 'New password (leave empty to keep it)' : 'Password' }}</Label><Input id="user-password" v-model="form.password" type="password" autocomplete="new-password" :aria-invalid="!!errors.password" />
          <p v-if="errors.password" class="text-xs text-danger">{{ errors.password }}</p>
        </div>
        <div class="grid gap-1.5">
          <Label for="user-password-again">Password again</Label><Input id="user-password-again" v-model="form.password_confirmation" type="password" autocomplete="new-password" :aria-invalid="!!errors.password_confirmation" />
          <p v-if="errors.password_confirmation" class="text-xs text-danger">{{ errors.password_confirmation }}</p>
        </div>
      </template>
      <div class="grid gap-1.5">
        <Label for="user-role">Role</Label><Select id="user-role" v-model="form.role_id" :options="roleOptions" placeholder="Choose" :invalid="!!errors.role_id" />
        <p v-if="errors.role_id" class="text-xs text-danger">{{ errors.role_id }}</p>
      </div>
      <label class="flex items-center gap-2 self-end pb-2 text-sm"><Switch v-model="form.active" aria-label="Sign-in is on" />{{ form.active ? 'Can sign in' : 'Switched off' }}</label>
      <fieldset class="grid gap-2 sm:col-span-2">
        <legend class="mb-1 text-sm font-medium">Sessions they may open</legend>
        <div class="flex flex-wrap gap-x-5 gap-y-2">
          <label v-for="session in options?.sessions ?? []" :key="session.id" class="flex items-center gap-2 text-sm">
            <Checkbox :model-value="form.allow_session.includes(session.id)" @update:model-value="(on) => toggleSession(session.id, on)" />{{ session.title }}
          </label>
        </div>
        <p v-if="errors.allow_session" class="text-xs text-danger">{{ errors.allow_session }}</p>
      </fieldset>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="user-form" :loading="saving"><Save v-if="!saving" aria-hidden="true" />{{ user ? 'Save changes' : 'Give sign-in' }}</Button>
    </template>
  </Dialog>
</template>
