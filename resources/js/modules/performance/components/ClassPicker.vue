<script setup lang="ts">
import { computed } from 'vue'
import { Select } from '@/components/ui'
import { useClassOptions } from '@/lib/lookups/classes'

/** One class, or the whole school. */
defineProps<{ classId?: number }>()
const emit = defineEmits<{ change: [id: number | undefined] }>()
const ALL = 'all'
const { classes } = useClassOptions()
const options = computed(() => [{ value: ALL, label: 'All classes' }, ...classes.value.map((item) => ({ value: String(item.id), label: item.name }))])
</script>

<template>
  <Select :model-value="classId ? String(classId) : ALL" :options="options" aria-label="Class" class="w-44" @update:model-value="(value) => emit('change', value === ALL ? undefined : Number(value))" />
</template>
