<script setup lang="ts">
import { computed } from 'vue'
import FilterBar from '@/components/app/FilterBar.vue'
import FormField from '@/components/app/FormField.vue'
import { ChoiceGroup, Select } from '@/components/ui'
import type { useTable } from '@/composables/useTable'
import { ALL, anyOption, choiceTag, filterSetter, idOptions, tagList } from '@/lib/filters'
import { useClassOptions } from '@/lib/lookups/classes'
import { useAuthStore } from '@/stores/auth'
import type { GuardianListItem } from '../types'

/** The guardian list's search and filters, the same above the table and above the cards. */
const props = defineProps<{ table: ReturnType<typeof useTable<GuardianListItem>> }>()
const state = props.table.state
const set = filterSetter(state)
const auth = useAuthStore()
const { classes } = useClassOptions()
const canSeeFees = computed(() => auth.can('fee.index'))

const studyingOptions = [anyOption('All guardians'), { value: '1', label: 'With a child studying' }, { value: '0', label: 'No child studying now' }]
const classOptions = computed(() => idOptions('Any class', classes.value))
const siblingOptions = [anyOption(), { value: '1', label: 'Two or more' }]
const feeOptions = [anyOption(), { value: 'unpaid', label: 'Unpaid' }]
const missingOptions = [anyOption(), { value: 'phone', label: 'No phone' }]

const tags = computed(() => {
  const on = state.filters
  return tagList(
    choiceTag('class_id', on.class_id, classOptions.value, 'Child in'),
    choiceTag('siblings', on.siblings, [{ value: '1', label: 'Two or more children' }]),
    canSeeFees.value && choiceTag('fee', on.fee, [{ value: 'unpaid', label: 'Unpaid fees' }]),
    choiceTag('missing', on.missing, missingOptions),
  )
})
</script>

<template>
  <FilterBar
    v-model:search="state.search"
    placeholder="Name, phone, email or occupation"
    :active="table.hasFilters.value"
    :tags="tags"
    @clear="table.clearFilters"
    @remove="table.removeFilters"
  >
    <Select :model-value="state.filters.studying ?? ALL" :options="studyingOptions" class="w-52" aria-label="Children" @update:model-value="(value) => set({ studying: value })" />

    <template #more>
      <FormField v-slot="f" label="Child's class">
        <Select v-bind="f" :model-value="state.filters.class_id ?? ALL" :options="classOptions" @update:model-value="(value) => set({ class_id: value })" />
      </FormField>
      <FormField v-slot="f" label="Children studying">
        <ChoiceGroup v-bind="f" :model-value="state.filters.siblings ?? ALL" :options="siblingOptions" aria-label="Children studying" @update:model-value="(value) => set({ siblings: value })" />
      </FormField>
      <FormField v-if="canSeeFees" v-slot="f" label="Latest fee invoice">
        <ChoiceGroup v-bind="f" :model-value="state.filters.fee ?? ALL" :options="feeOptions" aria-label="Latest fee invoice" @update:model-value="(value) => set({ fee: value })" />
      </FormField>
      <FormField v-slot="f" label="Missing details">
        <ChoiceGroup v-bind="f" :model-value="state.filters.missing ?? ALL" :options="missingOptions" aria-label="Missing details" @update:model-value="(value) => set({ missing: value })" />
      </FormField>
    </template>
  </FilterBar>
</template>
