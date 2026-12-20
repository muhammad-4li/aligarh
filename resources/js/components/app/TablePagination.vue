<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue'
import {
  PaginationEllipsis, PaginationList, PaginationListItem, PaginationNext, PaginationPrev, PaginationRoot,
} from 'reka-ui'
import Select from '@/components/ui/Select.vue'
import type { PaginationMeta } from '@/types/api'

defineProps<{ meta: PaginationMeta }>()
const page = defineModel<number>('page', { required: true })
const perPage = defineModel<number>('perPage', { required: true })

const sizes = [10, 25, 50, 100].map((value) => ({ value, label: `${value} per page` }))
const button =
  'grid h-8 min-w-8 place-items-center rounded-md px-2 text-sm hover:bg-muted disabled:pointer-events-none disabled:opacity-40 focus-visible:outline-2 focus-visible:outline-ring data-[selected]:bg-primary data-[selected]:text-primary-foreground'
</script>

<template>
  <div class="flex flex-col items-center justify-between gap-3 border-t px-4 py-3 text-sm sm:flex-row">
    <p class="text-muted-foreground" aria-live="polite">
      <template v-if="meta.total > 0">Showing <strong class="font-medium text-foreground">{{ meta.from }}–{{ meta.to }}</strong> of <strong class="font-medium text-foreground">{{ meta.total.toLocaleString() }}</strong></template>
      <template v-else>No results</template>
    </p>
    <div class="flex items-center gap-3">
      <Select v-model="perPage" :options="sizes" class="h-8 w-36" aria-label="Rows per page" />
      <PaginationRoot v-if="meta.last_page > 1" v-model:page="page" :total="meta.total" :items-per-page="meta.per_page" :sibling-count="1" show-edges>
        <PaginationList v-slot="{ items }" class="flex items-center gap-1">
          <PaginationPrev :class="button" aria-label="Previous page"><ChevronLeft class="size-4" /></PaginationPrev>
          <template v-for="(item, index) in items" :key="index">
            <PaginationListItem v-if="item.type === 'page'" :value="item.value" :class="button" class="hidden sm:grid">{{ item.value }}</PaginationListItem>
            <PaginationEllipsis v-else :index="index" class="hidden px-1 text-muted-foreground sm:block">…</PaginationEllipsis>
          </template>
          <span class="px-2 sm:hidden">{{ page }} / {{ meta.last_page }}</span>
          <PaginationNext :class="button" aria-label="Next page"><ChevronRight class="size-4" /></PaginationNext>
        </PaginationList>
      </PaginationRoot>
    </div>
  </div>
</template>
