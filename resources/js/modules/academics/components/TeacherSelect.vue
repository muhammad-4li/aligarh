<script setup lang="ts">
import { computed } from 'vue'
import { Combobox } from '@/components/ui'
import { useTeacherOptions } from '@/lib/lookups/teachers'

/** Choose a teacher, or none. */
const model = defineModel<number | null>({ default: null })
const { teachers } = useTeacherOptions()
const NONE = 0
const options = computed(() => [{ value: NONE, label: 'No teacher chosen' }, ...teachers.value.map((item) => ({ value: item.id, label: item.name }))])
const value = computed({
  get: () => model.value ?? NONE,
  set: (chosen: number | undefined) => (model.value = chosen ? chosen : null),
})
</script>

<template>
  <Combobox v-model="value" :options="options" placeholder="Type a teacher's name…" empty-text="No teacher matches." />
</template>
