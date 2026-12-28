<script setup lang="ts">
import { computed } from 'vue'
import DateRangeInput, { type DateRangeValue } from '@/components/app/DateRangeInput.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import FormField from '@/components/app/FormField.vue'
import NumberRangeInput, { type NumberRangeValue } from '@/components/app/NumberRangeInput.vue'
import { ChoiceGroup, Select } from '@/components/ui'
import type { useTable } from '@/composables/useTable'
import { choiceTag, dateTag, numberTag, tagList } from '@/lib/filters'
import { useClassOptions } from '@/lib/lookups/classes'
import { useAuthStore } from '@/stores/auth'
import type { StudentListItem } from '../types'

/** The student list's search and filters, the same above the table and above the cards. */
const props = defineProps<{ table: ReturnType<typeof useTable<StudentListItem>> }>()
const state = props.table.state
const auth = useAuthStore()
const { classes } = useClassOptions()
const canSeeFees = computed(() => auth.can('fee.index'))

// Select items cannot use an empty value, so "all" stands for "no filter".
const ALL = 'all'
const any = (label: string) => ({ value: ALL, label })
const classOptions = computed(() => [any('All classes'), ...classes.value.map((item) => ({ value: String(item.id), label: item.name }))])
const sectionOptions = computed(() => {
  const selected = classes.value.find((item) => String(item.id) === state.filters.class_id)
  return [any('All sections'), ...(selected?.sections ?? []).map((item) => ({ value: String(item.id), label: item.name }))]
})
const statusOptions = [
  { value: '1', label: 'Studying' },
  { value: '0', label: 'Left the school' },
  { value: '0,1', label: 'Everyone' },
]
const genderOptions = [any('Any'), { value: 'Male', label: 'Boys' }, { value: 'Female', label: 'Girls' }]
const missingOptions = [any('Any'), { value: 'phone', label: 'No phone' }, { value: 'photo', label: 'No photo' }]
const feeOptions = [any('Any'), { value: 'unpaid', label: 'Unpaid' }, { value: 'paid', label: 'Paid' }, { value: 'none', label: 'No invoice' }]
const discountOptions = [any('Any'), { value: '1', label: 'With discount' }, { value: '0', label: 'Without' }]

function set(patch: Record<string, string | null | undefined>): void {
  const clean = Object.entries(patch).map(([key, value]) => [key, value === ALL || !value ? undefined : value])
  state.filters = { ...state.filters, ...Object.fromEntries(clean) }
}

const tags = computed(() => {
  const on = state.filters
  return tagList(
    choiceTag('gender', on.gender, genderOptions),
    dateTag('Admitted', ['admitted_from', 'admitted_to'], on.admitted_from, on.admitted_to),
    numberTag('Age', ['age_from', 'age_to'], on.age_from, on.age_to),
    choiceTag('missing', on.missing, missingOptions),
    canSeeFees.value && choiceTag('fee', on.fee, feeOptions, 'Latest fee'),
    canSeeFees.value && choiceTag('discount', on.discount, [discountOptions[1]!, { value: '0', label: 'Without discount' }]),
  )
})
</script>

<template>
  <FilterBar
    v-model:search="state.search"
    placeholder="Name, father, GR no. or phone"
    :active="table.hasFilters.value"
    :tags="tags"
    :total="table.meta.value?.total"
    @clear="table.clearFilters"
    @remove="table.removeFilters"
  >
    <Select :model-value="state.filters.class_id ?? ALL" :options="classOptions" class="w-40" aria-label="Class" @update:model-value="(value) => set({ class_id: value, section_id: undefined })" />
    <Select v-if="state.filters.class_id" :model-value="state.filters.section_id ?? ALL" :options="sectionOptions" class="w-36" aria-label="Section" @update:model-value="(value) => set({ section_id: value })" />
    <ChoiceGroup v-model="state.filters.active" :block="false" :options="statusOptions" aria-label="Status" />

    <template #more>
      <FormField v-slot="f" label="Gender">
        <ChoiceGroup v-bind="f" :model-value="state.filters.gender ?? ALL" :options="genderOptions" aria-label="Gender" @update:model-value="(value) => set({ gender: value })" />
      </FormField>
      <FormField v-slot="f" label="Admitted">
        <DateRangeInput :id="f.id" :model-value="{ from: state.filters.admitted_from, to: state.filters.admitted_to }" label="Admitted" @update:model-value="(range: DateRangeValue) => set({ admitted_from: range.from, admitted_to: range.to })" />
      </FormField>
      <FormField v-slot="f" label="Age in years">
        <NumberRangeInput :id="f.id" :model-value="{ from: state.filters.age_from, to: state.filters.age_to }" label="Age in years" :maxlength="2" @update:model-value="(range: NumberRangeValue) => set({ age_from: range.from, age_to: range.to })" />
      </FormField>
      <FormField v-slot="f" label="Missing details">
        <ChoiceGroup v-bind="f" :model-value="state.filters.missing ?? ALL" :options="missingOptions" aria-label="Missing details" @update:model-value="(value) => set({ missing: value })" />
      </FormField>
      <template v-if="canSeeFees">
        <FormField v-slot="f" label="Latest fee invoice">
          <ChoiceGroup v-bind="f" :model-value="state.filters.fee ?? ALL" :options="feeOptions" aria-label="Latest fee invoice" @update:model-value="(value) => set({ fee: value })" />
        </FormField>
        <FormField v-slot="f" label="Monthly discount">
          <ChoiceGroup v-bind="f" :model-value="state.filters.discount ?? ALL" :options="discountOptions" aria-label="Monthly discount" @update:model-value="(value) => set({ discount: value })" />
        </FormField>
      </template>
    </template>
  </FilterBar>
</template>
