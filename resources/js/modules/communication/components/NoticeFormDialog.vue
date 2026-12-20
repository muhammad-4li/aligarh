<script setup lang="ts">
import { Megaphone } from '@lucide/vue'
import { watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import DateInput from '@/components/app/DateInput.vue'
import FormField from '@/components/app/FormField.vue'
import { Button, Dialog, Input, Textarea } from '@/components/ui'
import { dayjs } from '@/lib/dates'
import { useServerForm } from '@/lib/form'
import { addNotice } from '../api'
import type { Notice } from '../types'

/** Put up a notice. It shows on the dashboard and in the guardian app until its last day. */
const emit = defineEmits<{ saved: [notice: Notice] }>()
const open = defineModel<boolean>('open', { default: false })
const today = dayjs().format('YYYY-MM-DD')
const blank = () => ({ title: '', notice: '', till_date: dayjs().add(7, 'day').format('YYYY-MM-DD') })

const schema = z.object({
  title: z.string({ error: 'Enter a title.' }).trim().min(1, 'Enter a title, e.g. Winter uniform.').max(1024),
  notice: z.string({ error: 'Write the notice.' }).trim().min(1, 'Write the notice.').max(9999, 'Keep the notice under 10,000 characters.'),
  till_date: z.string({ error: 'Choose the last day it shows.' }).min(1, 'Choose the last day it shows.').refine((date) => date >= today, 'The last day cannot be in the past.'),
})

const { form, submit, submitting } = useServerForm(schema, { initialValues: blank() }, async (values) => {
  const saved = await addNotice(values)
  toast.success(`"${saved.title}" is on the notice board.`)
  open.value = false
  emit('saved', saved)
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: blank() }))

const errors = form.errors
const [title, titleAttrs] = form.defineField('title')
const [notice, noticeAttrs] = form.defineField('notice')
const [till, tillAttrs] = form.defineField('till_date')
</script>

<template>
  <Dialog v-model:open="open" title="Put up a notice" description="It shows on the dashboard and in the guardian app until its last day.">
    <form id="notice-form" class="grid gap-4" novalidate @submit="submit">
      <FormField v-slot="f" label="Title" required :error="errors.title">
        <Input v-model="title" v-bind="{ ...f, ...titleAttrs }" autocomplete="off" />
      </FormField>
      <FormField v-slot="f" label="Notice" required :error="errors.notice">
        <Textarea v-model="notice" v-bind="{ ...f, ...noticeAttrs }" rows="5" maxlength="9999" />
      </FormField>
      <FormField v-slot="f" label="Show until" required :error="errors.till_date">
        <DateInput v-model="till" v-bind="{ ...f, ...tillAttrs }" :min="today" class="w-44" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="notice-form" :loading="submitting"><Megaphone v-if="!submitting" aria-hidden="true" />Put up notice</Button>
    </template>
  </Dialog>
</template>
