<script setup lang="ts">
import { X } from '@lucide/vue'
import Button from '@/components/ui/Button.vue'
import SearchInput from './SearchInput.vue'

/** Search box, filter controls (default slot) and "Clear" when something is set. Goes in DataTable's #toolbar. */
defineProps<{ placeholder?: string; active?: boolean }>()
defineEmits<{ clear: [] }>()
const search = defineModel<string>('search', { default: '' })
</script>

<template>
  <div class="flex w-full flex-wrap items-center gap-2">
    <SearchInput v-model="search" :placeholder="placeholder" />
    <slot />
    <Button v-if="active" variant="ghost" size="sm" @click="$emit('clear')"><X aria-hidden="true" />Clear</Button>
    <div v-if="$slots.end" class="ml-auto flex items-center gap-2"><slot name="end" /></div>
  </div>
</template>
