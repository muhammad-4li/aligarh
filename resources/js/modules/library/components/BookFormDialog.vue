<script setup lang="ts">
import { Save } from '@lucide/vue'
import { watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import FormField from '@/components/app/FormField.vue'
import MoneyInput from '@/components/app/MoneyInput.vue'
import { Button, Dialog, Input, Textarea } from '@/components/ui'
import { useServerForm } from '@/lib/form'
import { saveBook } from '../api'
import type { Book } from '../types'

/** Add a book to the library, or change one when `book` is given. */
const props = defineProps<{ book?: Book | null }>()
const emit = defineEmits<{ saved: [book: Book] }>()
const open = defineModel<boolean>('open', { default: false })

const optional = (max: number) => z.string().trim().max(max, `Keep this under ${max} characters.`).transform((value) => value || null).nullable()
const schema = z.object({
  title: z.string({ error: 'Enter the title.' }).trim().min(1, 'Enter the title.').max(2048),
  author: optional(1024),
  edition: optional(1024),
  publisher: optional(1024),
  description: optional(20000),
  qty: z.union([z.string(), z.number()], { error: 'Enter how many copies the library has.' }).refine((value) => value !== '' && Number.isInteger(Number(value)) && Number(value) >= 0, 'Enter how many copies the library has.').transform(Number),
  rate: z.string().nullable().transform((value) => (value ? Number(value) : null)),
})

function valuesFrom(book?: Book | null) {
  return {
    title: book?.title ?? '', author: book?.author ?? '', edition: book?.edition ?? '', publisher: book?.publisher ?? '', description: book?.description ?? '',
    qty: book?.qty ?? '', rate: book?.rate ? String(Math.round(Number(book.rate))) : null,
  }
}

const { form, submit, submitting } = useServerForm(schema, { initialValues: valuesFrom(props.book) as never }, async (values) => {
  const saved = await saveBook(props.book?.id ?? null, values)
  toast.success(props.book ? `${saved.title} is saved.` : `${saved.title} is added to the library.`)
  open.value = false
  emit('saved', saved)
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: valuesFrom(props.book) as never }))

const errors = form.errors
const [title, titleAttrs] = form.defineField('title')
const [author, authorAttrs] = form.defineField('author')
const [edition, editionAttrs] = form.defineField('edition')
const [publisher, publisherAttrs] = form.defineField('publisher')
const [qty, qtyAttrs] = form.defineField('qty')
const [rate, rateAttrs] = form.defineField('rate')
const [description, descriptionAttrs] = form.defineField('description')
</script>

<template>
  <Dialog v-model:open="open" description="How many copies the library has and what one costs." :title="book ? `Edit ${book.title}` : 'Add a book'">
    <form id="book-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="f" label="Title" required :error="errors.title" class="sm:col-span-2">
        <Input v-model="title" v-bind="{ ...f, ...titleAttrs }" autocomplete="off" />
      </FormField>
      <FormField v-slot="f" label="Author" :error="errors.author">
        <Input v-model="author" v-bind="{ ...f, ...authorAttrs }" />
      </FormField>
      <FormField v-slot="f" label="Publisher" :error="errors.publisher">
        <Input v-model="publisher" v-bind="{ ...f, ...publisherAttrs }" />
      </FormField>
      <FormField v-slot="f" label="Edition" :error="errors.edition">
        <Input v-model="edition" v-bind="{ ...f, ...editionAttrs }" placeholder="e.g. 2nd" />
      </FormField>
      <div class="grid grid-cols-2 gap-4">
        <FormField v-slot="f" label="Copies" required :error="errors.qty">
          <Input v-model="qty" v-bind="{ ...f, ...qtyAttrs }" type="number" min="0" inputmode="numeric" />
        </FormField>
        <FormField v-slot="f" label="Price of one" :error="errors.rate">
          <MoneyInput v-model="rate" v-bind="{ ...f, ...rateAttrs }" :decimals="0" />
        </FormField>
      </div>
      <FormField v-slot="f" label="Notes" :error="errors.description" class="sm:col-span-2">
        <Textarea v-model="description" v-bind="{ ...f, ...descriptionAttrs }" rows="2" placeholder="e.g. For Class 5 English" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="book-form" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />{{ book ? 'Save changes' : 'Add book' }}</Button>
    </template>
  </Dialog>
</template>
