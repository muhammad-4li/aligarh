<script setup lang="ts">
import { computed } from 'vue'
import { Select } from '@/components/ui'
import { useClassOptions } from '@/lib/lookups/classes'

/** One section of the class, or all of them. Hidden when the class has only one. */
const props = defineProps<{ classId: number; sectionId?: number }>()
const emit = defineEmits<{ change: [id: number | undefined] }>()
const ALL = 'all'
const { classes } = useClassOptions()
const sections = computed(() => classes.value.find((item) => item.id === props.classId)?.sections ?? [])
const options = computed(() => [{ value: ALL, label: 'All sections' }, ...sections.value.map((item) => ({ value: String(item.id), label: item.name }))])
</script>

<template>
  <Select v-if="sections.length > 1 || sectionId" :model-value="sectionId ? String(sectionId) : ALL" :options="options" aria-label="Section" class="w-36" @update:model-value="(value) => emit('change', value === ALL ? undefined : Number(value))" />
</template>
