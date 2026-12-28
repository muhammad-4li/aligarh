<script setup lang="ts">
import { ChevronDown, SlidersHorizontal, X } from '@lucide/vue'
import { ref, useId } from 'vue'
import Badge from '@/components/ui/Badge.vue'
import Button from '@/components/ui/Button.vue'
import type { FilterTag } from '@/lib/filters'
import SearchInput from './SearchInput.vue'

/**
 * Search box, the two or three filters used most (default slot) and "Clear" when something is set. Goes in
 * DataTable's #toolbar. The rest of the filters go in the #more slot: "More filters" shows them in the same
 * form, under the first row. While they are hidden, `tags` lists those that are on, so none works unseen.
 */
defineProps<{ placeholder?: string; active?: boolean; tags?: FilterTag[] }>()
defineEmits<{ clear: []; remove: [keys: string[]] }>()
const search = defineModel<string>('search', { default: '' })
const open = ref(false)
const panelId = useId()
</script>

<template>
  <div class="grid w-full min-w-0 gap-2">
    <div class="flex w-full flex-wrap items-center gap-2">
      <SearchInput v-model="search" :placeholder="placeholder" />
      <slot />
      <Button v-if="$slots.more" variant="outline" :aria-expanded="open" :aria-controls="panelId" @click="open = !open">
        <SlidersHorizontal aria-hidden="true" />{{ open ? 'Fewer filters' : 'More filters' }}
        <Badge v-if="tags?.length" tone="primary">{{ tags.length }}<span class="sr-only"> on</span></Badge>
        <ChevronDown :class="['transition-transform', open && 'rotate-180']" aria-hidden="true" />
      </Button>
      <Button v-if="active" variant="ghost" size="sm" @click="$emit('clear')"><X aria-hidden="true" />Clear</Button>
      <div v-if="$slots.end" class="ml-auto flex items-center gap-2"><slot name="end" /></div>
    </div>

    <div v-if="$slots.more" v-show="open" :id="panelId" role="group" aria-label="More filters" class="grid min-w-0 items-start gap-x-4 gap-y-3 border-t pt-3 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 [&>*]:min-w-0">
      <slot v-if="open" name="more" />
    </div>

    <ul v-if="!open && tags?.length" class="flex flex-wrap gap-1.5" aria-label="More filters that are on">
      <li v-for="tag in tags" :key="tag.keys.join()" class="inline-flex items-center gap-1 rounded-full border bg-muted py-0.5 pr-1 pl-2.5 text-xs font-medium">
        {{ tag.label }}
        <button
          type="button"
          :aria-label="`Remove filter ${tag.label}`"
          class="inline-flex size-5 items-center justify-center rounded-full text-muted-foreground hover:bg-card hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring"
          @click="$emit('remove', tag.keys)"
        >
          <X class="size-3" aria-hidden="true" />
        </button>
      </li>
    </ul>
  </div>
</template>
