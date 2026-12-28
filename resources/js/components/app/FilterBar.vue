<script setup lang="ts">
import { SlidersHorizontal, X } from '@lucide/vue'
import { ref } from 'vue'
import Badge from '@/components/ui/Badge.vue'
import Button from '@/components/ui/Button.vue'
import Sheet from '@/components/ui/Sheet.vue'
import type { FilterTag } from '@/lib/filters'
import SearchInput from './SearchInput.vue'

/**
 * Search box, the two or three filters used most (default slot) and "Clear" when something is set. Goes in
 * DataTable's #toolbar. The rest of the filters go in the #more slot: they open in a side panel from
 * "More filters", and `tags` lists those that are on, so none works unseen.
 */
defineProps<{ placeholder?: string; active?: boolean; tags?: FilterTag[]; total?: number }>()
defineEmits<{ clear: []; remove: [keys: string[]] }>()
const search = defineModel<string>('search', { default: '' })
const open = ref(false)
</script>

<template>
  <div class="grid w-full gap-2">
    <div class="flex w-full flex-wrap items-center gap-2">
      <SearchInput v-model="search" :placeholder="placeholder" />
      <slot />
      <Button v-if="$slots.more" variant="outline" aria-haspopup="dialog" :aria-expanded="open" @click="open = true">
        <SlidersHorizontal aria-hidden="true" />More filters
        <Badge v-if="tags?.length" tone="primary">{{ tags.length }}<span class="sr-only"> on</span></Badge>
      </Button>
      <Button v-if="active" variant="ghost" size="sm" @click="$emit('clear')"><X aria-hidden="true" />Clear</Button>
      <div v-if="$slots.end" class="ml-auto flex items-center gap-2"><slot name="end" /></div>
    </div>

    <ul v-if="tags?.length" class="flex flex-wrap gap-1.5" aria-label="More filters that are on">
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

    <Sheet v-if="$slots.more" v-model:open="open" title="More filters" description="The list changes as you choose.">
      <div class="flex min-h-full flex-col">
        <div class="grid flex-1 content-start gap-5 p-5"><slot name="more" /></div>
        <div class="sticky bottom-0 flex items-center gap-2 border-t bg-popover p-4">
          <Button v-if="tags?.length" variant="ghost" @click="$emit('remove', tags.flatMap((tag) => tag.keys))">Clear these</Button>
          <Button class="ml-auto" @click="open = false">{{ total === undefined ? 'Done' : `Show ${total.toLocaleString()}` }}</Button>
        </div>
      </div>
    </Sheet>
  </div>
</template>
