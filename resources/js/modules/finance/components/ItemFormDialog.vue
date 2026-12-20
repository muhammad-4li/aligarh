<script setup lang="ts">
import { Save } from '@lucide/vue'
import { watch } from 'vue'
import { toast } from 'vue-sonner'
import { z } from 'zod'
import FormField from '@/components/app/FormField.vue'
import { Button, Dialog, Input } from '@/components/ui'
import { useServerForm } from '@/lib/form'
import { saveItem } from '../api'
import type { StockItem } from '../types'

/** Add a stock item, or change one when `item` is given. Vouchers add to the quantity by themselves. */
const props = defineProps<{ item?: StockItem | null; categories?: string[] }>()
const emit = defineEmits<{ saved: [item: StockItem] }>()
const open = defineModel<boolean>('open', { default: false })

const count = z.union([z.string(), z.number()]).nullable().transform((value) => (value === null || value === '' ? null : Number(value)))
  .refine((value) => value === null || (Number.isInteger(value) && value >= 0), 'Enter a whole number, 0 or more.')
const schema = z.object({
  name: z.string({ error: 'Enter the item.' }).trim().min(1, 'Enter the item, e.g. Whiteboard marker.').max(255),
  category: z.string({ error: 'Enter a category.' }).trim().min(1, 'Enter a category, e.g. Stationery.').max(255),
  qty: count,
  reorder_level: count,
  location: z.string().trim().max(64, 'Keep this under 64 characters.').transform((value) => value || null).nullable(),
})

function valuesFrom(item?: StockItem | null) {
  return { name: item?.name ?? '', category: item?.category ?? '', qty: item?.qty ?? '', reorder_level: item?.reorder_level ?? '', location: item?.location ?? '' }
}

const { form, submit, submitting } = useServerForm(schema, { initialValues: valuesFrom(props.item) as never }, async (values) => {
  const saved = await saveItem(props.item?.id ?? null, values)
  toast.success(props.item ? `${saved.name} is saved.` : `${saved.name} is added.`)
  open.value = false
  emit('saved', saved)
})
watch(open, (isOpen) => isOpen && form.resetForm({ values: valuesFrom(props.item) as never }))

const errors = form.errors
const [name, nameAttrs] = form.defineField('name')
const [category, categoryAttrs] = form.defineField('category')
const [qty, qtyAttrs] = form.defineField('qty')
const [level, levelAttrs] = form.defineField('reorder_level')
const [location, locationAttrs] = form.defineField('location')
</script>

<template>
  <Dialog v-model:open="open" description="Something the school keeps in stock." :title="item ? `Edit ${item.name}` : 'Add an item'">
    <form id="item-form" class="grid gap-4 sm:grid-cols-2" novalidate @submit="submit">
      <FormField v-slot="f" label="Item" required :error="errors.name">
        <Input v-model="name" v-bind="{ ...f, ...nameAttrs }" autocomplete="off" />
      </FormField>
      <FormField v-slot="f" label="Category" required :error="errors.category">
        <Input v-model="category" v-bind="{ ...f, ...categoryAttrs }" list="item-categories" autocomplete="off" />
      </FormField>
      <datalist id="item-categories"><option v-for="name in categories ?? []" :key="name" :value="name" /></datalist>
      <FormField v-slot="f" label="In stock" :hint="item ? 'Correct it only after a count; vouchers add to it' : undefined" :error="errors.qty">
        <Input v-model="qty" v-bind="{ ...f, ...qtyAttrs }" type="number" min="0" inputmode="numeric" />
      </FormField>
      <FormField v-slot="f" label="Reorder at" hint="Shown as low at or below this" :error="errors.reorder_level">
        <Input v-model="level" v-bind="{ ...f, ...levelAttrs }" type="number" min="0" inputmode="numeric" />
      </FormField>
      <FormField v-slot="f" label="Kept in" :error="errors.location" class="sm:col-span-2">
        <Input v-model="location" v-bind="{ ...f, ...locationAttrs }" placeholder="e.g. Store room" maxlength="64" />
      </FormField>
    </form>
    <template #footer>
      <Button variant="outline" @click="open = false">Cancel</Button>
      <Button type="submit" form="item-form" :loading="submitting"><Save v-if="!submitting" aria-hidden="true" />{{ item ? 'Save changes' : 'Add item' }}</Button>
    </template>
  </Dialog>
</template>
