<script setup lang="ts">
import { UserPlus } from '@lucide/vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import FormField from '@/components/app/FormField.vue'
import { Button, Dialog, Input, Textarea } from '@/components/ui'
import { useServerForm } from '@/lib/form'
import type { GuardianOption } from '@/lib/lookups/guardians'
import { addGuardian } from '@/modules/guardians/api'

const emit = defineEmits<{ added: [guardian: GuardianOption] }>()
const open = defineModel<boolean>('open', { default: false })

const optional = z.string().trim().max(255).transform((value) => value || null).nullable()
const schema = z.object({
  name: z.string({ error: 'Enter the guardian\'s name.' }).trim().min(1, 'Enter the guardian\'s name.').max(255),
  phone: optional,
  email: z.string().trim().max(255).refine((value) => value === '' || z.email().safeParse(value).success, 'Enter a valid email address.').transform((value) => value || null).nullable(),
  profession: optional,
  address: z.string().trim().max(2048).transform((value) => value || null).nullable(),
  income: z.string().trim().regex(/^\d*$/, 'Enter whole rupees.').transform((value) => (value ? Number(value) : null)).nullable(),
})

const empty = { name: '', phone: '', email: '', profession: '', address: '', income: '' }
const { form, submit, submitting } = useServerForm(schema, { initialValues: empty }, async (values) => {
  const guardian = await addGuardian(values)
  toast.success(`${guardian.name} is added as a guardian.`)
  form.resetForm({ values: empty })
  open.value = false
  emit('added', guardian)
})
const [name, nameAttrs] = form.defineField('name')
const [phone, phoneAttrs] = form.defineField('phone')
const [email, emailAttrs] = form.defineField('email')
const [profession, professionAttrs] = form.defineField('profession')
const [income, incomeAttrs] = form.defineField('income')
const [address, addressAttrs] = form.defineField('address')
const errors = form.errors
</script>

<template>
  <Dialog v-model:open="open" title="Add a guardian" description="The parent or relative who looks after the student and pays the fees.">
    <form id="guardian-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="field" label="Name" required :error="errors.name" class="sm:col-span-2">
        <Input v-model="name" v-bind="{ ...field, ...nameAttrs }" autocomplete="off" />
      </FormField>
      <FormField v-slot="field" label="Phone" :error="errors.phone">
        <Input v-model="phone" v-bind="{ ...field, ...phoneAttrs }" type="tel" inputmode="tel" placeholder="0300 1234567" />
      </FormField>
      <FormField v-slot="field" label="Email" :error="errors.email">
        <Input v-model="email" v-bind="{ ...field, ...emailAttrs }" type="email" />
      </FormField>
      <FormField v-slot="field" label="Occupation" :error="errors.profession">
        <Input v-model="profession" v-bind="{ ...field, ...professionAttrs }" placeholder="e.g. Teacher" />
      </FormField>
      <FormField v-slot="field" label="Monthly income (Rs)" :error="errors.income">
        <Input v-model="income" v-bind="{ ...field, ...incomeAttrs }" inputmode="numeric" />
      </FormField>
      <FormField v-slot="field" label="Address" :error="errors.address" class="sm:col-span-2">
        <Textarea v-model="address" v-bind="{ ...field, ...addressAttrs }" rows="2" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="guardian-form" :loading="submitting"><UserPlus v-if="!submitting" aria-hidden="true" />Add guardian</Button>
    </template>
  </Dialog>
</template>
