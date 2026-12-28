<script setup lang="ts">
import { computed } from 'vue'
import DateRangeInput, { type DateRangeValue } from '@/components/app/DateRangeInput.vue'
import FilterBar from '@/components/app/FilterBar.vue'
import FormField from '@/components/app/FormField.vue'
import { ChoiceGroup, Select } from '@/components/ui'
import type { useTable } from '@/composables/useTable'
import { ALL, anyOption, choiceTag, dateTag, filterSetter, tagList, textOptions, textTag } from '@/lib/filters'
import { staffJobs } from '../api'
import { staffKinds, type StaffKind } from '../kinds'
import type { StaffMember } from '../types'

/** Search and filters of the teacher and employee lists, the same above the table and above the cards. */
const props = defineProps<{ table: ReturnType<typeof useTable<StaffMember>>; kind: StaffKind }>()
const state = props.table.state
const set = filterSetter(state)
const isTeacher = computed(() => props.kind === 'teacher')
const jobLabel = computed(() => staffKinds[props.kind].jobLabel)

const genderOptions = [anyOption('Men and women'), { value: 'Male', label: 'Men' }, { value: 'Female', label: 'Women' }]
const loginOptions = [anyOption('With or without sign-in'), { value: '1', label: 'Has a sign-in' }, { value: '0', label: 'No sign-in' }]
const jobOptions = computed(() => textOptions('Any', staffJobs.value))
const classTeacherOptions = [anyOption(), { value: '1', label: 'Yes' }, { value: '0', label: 'No' }]
const missingOptions = [anyOption(), { value: 'phone', label: 'No phone' }]

const tags = computed(() => {
  const on = state.filters
  return tagList(
    textTag('job', on.job, jobLabel.value),
    isTeacher.value && choiceTag('class_teacher', on.class_teacher, [{ value: '1', label: 'Class teachers' }, { value: '0', label: 'Not a class teacher' }]),
    dateTag('Joined', ['joined_from', 'joined_to'], on.joined_from, on.joined_to),
    choiceTag('missing', on.missing, missingOptions),
  )
})
</script>

<template>
  <FilterBar
    v-model:search="state.search"
    :placeholder="isTeacher ? 'Name, phone, subject, qualification or ID card' : 'Name, phone, job or ID card'"
    :active="table.hasFilters.value"
    :tags="tags"
    @clear="table.clearFilters"
    @remove="table.removeFilters"
  >
    <Select :model-value="state.filters.gender ?? ALL" :options="genderOptions" class="w-40" aria-label="Gender" @update:model-value="(value) => set({ gender: value })" />
    <Select :model-value="state.filters.login ?? ALL" :options="loginOptions" class="w-52" aria-label="Sign-in" @update:model-value="(value) => set({ login: value })" />

    <template #more>
      <FormField v-slot="f" :label="jobLabel">
        <Select v-bind="f" :model-value="state.filters.job ?? ALL" :options="jobOptions" @update:model-value="(value) => set({ job: value })" />
      </FormField>
      <FormField v-if="isTeacher" v-slot="f" label="Class teacher">
        <ChoiceGroup v-bind="f" :model-value="state.filters.class_teacher ?? ALL" :options="classTeacherOptions" aria-label="Class teacher" @update:model-value="(value) => set({ class_teacher: value })" />
      </FormField>
      <FormField v-slot="f" label="Joined">
        <DateRangeInput :id="f.id" :model-value="{ from: state.filters.joined_from, to: state.filters.joined_to }" label="Joined" @update:model-value="(range: DateRangeValue) => set({ joined_from: range.from, joined_to: range.to })" />
      </FormField>
      <FormField v-slot="f" label="Missing details">
        <ChoiceGroup v-bind="f" :model-value="state.filters.missing ?? ALL" :options="missingOptions" aria-label="Missing details" @update:model-value="(value) => set({ missing: value })" />
      </FormField>
    </template>
  </FilterBar>
</template>
