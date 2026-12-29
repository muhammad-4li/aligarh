<script setup lang="ts">
import { Save, UserPlus } from '@lucide/vue'
import { watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import FormField from '@/components/app/FormField.vue'
import { Button, Dialog, Input, Textarea } from '@/components/ui'
import { useServerForm } from '@/lib/form'
import type { GuardianOption } from '@/lib/lookups/guardians'
import { addGuardian, updateGuardian } from '../api'
import type { Guardian } from '../types'
import MoneyInput from '@/components/app/MoneyInput.vue'
import PhoneInput from '@/components/app/PhoneInput.vue'
import EmailInput from '@/components/app/EmailInput.vue'
import { emailField, isPersonName, NAME_PROBLEM, phoneField } from '@/lib/contact'

/** Add a guardian, or change one when `guardian` is given. */
const props = defineProps<{ guardian?: Guardian | null }>()
const emit = defineEmits<{ added: [guardian: GuardianOption]; saved: [guardian: Guardian] }>()
const open = defineModel<boolean>('open', { default: false })

const optional = (max: number) => z.string().trim().max(max, `Keep this under ${max} characters.`).transform((value) => value || null).nullable()
const schema = z.object({
  name: z.string({ error: "Enter the guardian's name." }).trim().min(1, "Enter the guardian's name.").max(255).refine(isPersonName, NAME_PROBLEM),
  phone: phoneField(),
  email: emailField(),
  profession: optional(255),
  address: optional(2048),
  income: z.string().trim().regex(/^\d*$/, 'Enter whole rupees.').nullable().transform((value) => (value ? Number(value) : null)),
})

function valuesFrom(guardian?: Guardian | null) {
  return {
    name: guardian?.name ?? '',
    phone: guardian?.phone ?? '',
    email: guardian?.email ?? '',
    profession: guardian?.profession ?? '',
    address: guardian?.address ?? '',
    income: guardian?.income ? String(Math.round(Number(guardian.income))) : '',
  }
}

const { form, submit, submitting } = useServerForm(schema, { initialValues: valuesFrom(props.guardian) }, async (values) => {
  if (props.guardian) {
    const saved = await updateGuardian(props.guardian.id, values)
    toast.success(`${saved.name}'s details are saved.`)
    open.value = false
    emit('saved', saved)
    return
  }
  const guardian = await addGuardian(values)
  toast.success(`${guardian.name} is added as a guardian.`)
  open.value = false
  emit('added', guardian)
})

// Start from the guardian's current details (or an empty form) each time the dialog opens.
watch(open, (isOpen) => isOpen && form.resetForm({ values: valuesFrom(props.guardian) }))

const [name, nameAttrs] = form.defineField('name')
const [phone, phoneAttrs] = form.defineField('phone')
const [email, emailAttrs] = form.defineField('email')
const [profession, professionAttrs] = form.defineField('profession')
const [income, incomeAttrs] = form.defineField('income')
const [address, addressAttrs] = form.defineField('address')
const errors = form.errors
</script>

<template>
  <Dialog
    v-model:open="open"
    :title="guardian ? `Edit ${guardian.name}` : 'Add a guardian'"
    :description="guardian ? undefined : 'The parent or relative who looks after the student and pays the fees.'"
  >
    <form id="guardian-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="field" label="Name" required :error="errors.name" class="sm:col-span-2">
        <Input v-model="name" v-bind="{ ...field, ...nameAttrs }" autocomplete="off" />
      </FormField>
      <FormField v-slot="field" label="Phone" :error="errors.phone">
        <PhoneInput v-model="phone" v-bind="{ ...field, ...phoneAttrs }" />
      </FormField>
      <FormField v-slot="field" label="Email" :error="errors.email">
        <EmailInput v-model="email" v-bind="{ ...field, ...emailAttrs }" />
      </FormField>
      <FormField v-slot="field" label="Occupation" :error="errors.profession">
        <Input v-model="profession" v-bind="{ ...field, ...professionAttrs }" placeholder="e.g. Teacher" />
      </FormField>
      <FormField v-slot="field" label="Monthly income (Rs)" :error="errors.income">
        <MoneyInput v-model="income" v-bind="{ ...field, ...incomeAttrs }" />
      </FormField>
      <FormField v-slot="field" label="Address" :error="errors.address" class="sm:col-span-2">
        <Textarea v-model="address" v-bind="{ ...field, ...addressAttrs }" rows="2" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="guardian-form" :loading="submitting">
        <template v-if="!submitting"><Save v-if="guardian" aria-hidden="true" /><UserPlus v-else aria-hidden="true" /></template>
        {{ guardian ? 'Save changes' : 'Add guardian' }}
      </Button>
    </template>
  </Dialog>
</template>
