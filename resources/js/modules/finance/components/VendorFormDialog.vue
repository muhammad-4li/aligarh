<script setup lang="ts">
import { Save } from '@lucide/vue'
import { watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import FormField from '@/components/app/FormField.vue'
import { Button, Dialog, Input, Textarea } from '@/components/ui'
import { useServerForm } from '@/lib/form'
import { saveVendor } from '../api'
import type { Vendor } from '../types'
import PhoneInput from '@/components/app/PhoneInput.vue'
import EmailInput from '@/components/app/EmailInput.vue'
import { emailField, isPersonName, NAME_PROBLEM, phoneField } from '@/lib/contact'

/** Add a vendor, or change one when `vendor` is given. */
const props = defineProps<{ vendor?: Vendor | null }>()
const emit = defineEmits<{ saved: [vendor: Vendor] }>()
const open = defineModel<boolean>('open', { default: false })

const optional = (max: number) => z.string().trim().max(max, `Keep this under ${max} characters.`).transform((value) => value || null).nullable()
const schema = z.object({
  name: z.string({ error: "Enter the vendor's name." }).trim().min(1, "Enter the vendor's name.").max(255),
  contact_person: z.string({ error: 'Enter the name of the person you deal with.' }).trim().min(1, 'Enter the name of the person you deal with.').max(255).refine(isPersonName, NAME_PROBLEM),
  phone: phoneField(),
  email: emailField(),
  address: optional(2048),
})

function valuesFrom(vendor?: Vendor | null) {
  return { name: vendor?.name ?? '', contact_person: vendor?.contact_person ?? '', phone: vendor?.phone ?? '', email: vendor?.email ?? '', address: vendor?.address ?? '' }
}

const { form, submit, submitting } = useServerForm(schema, { initialValues: valuesFrom(props.vendor) as never }, async (values) => {
  const saved = await saveVendor(props.vendor?.id ?? null, values)
  toast.success(props.vendor ? `${saved.name} is saved.` : `${saved.name} is added.`)
  open.value = false
  emit('saved', saved)
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: valuesFrom(props.vendor) as never }))

const errors = form.errors
const [name, nameAttrs] = form.defineField('name')
const [contact, contactAttrs] = form.defineField('contact_person')
const [phone, phoneAttrs] = form.defineField('phone')
const [email, emailAttrs] = form.defineField('email')
const [address, addressAttrs] = form.defineField('address')
</script>

<template>
  <Dialog v-model:open="open" description="A shop or supplier you buy from." :title="vendor ? `Edit ${vendor.name}` : 'Add a vendor'">
    <form id="vendor-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="f" label="Vendor" required :error="errors.name">
        <Input v-model="name" v-bind="{ ...f, ...nameAttrs }" autocomplete="off" placeholder="e.g. Karachi Stationers" />
      </FormField>
      <FormField v-slot="f" label="Contact person" required :error="errors.contact_person">
        <Input v-model="contact" v-bind="{ ...f, ...contactAttrs }" autocomplete="off" />
      </FormField>
      <FormField v-slot="f" label="Phone" :error="errors.phone">
        <PhoneInput v-model="phone" v-bind="{ ...f, ...phoneAttrs }" />
      </FormField>
      <FormField v-slot="f" label="Email" :error="errors.email">
        <EmailInput v-model="email" v-bind="{ ...f, ...emailAttrs }" />
      </FormField>
      <FormField v-slot="f" label="Address" :error="errors.address" class="sm:col-span-2">
        <Textarea v-model="address" v-bind="{ ...f, ...addressAttrs }" rows="2" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="vendor-form" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />{{ vendor ? 'Save changes' : 'Add vendor' }}</Button>
    </template>
  </Dialog>
</template>
