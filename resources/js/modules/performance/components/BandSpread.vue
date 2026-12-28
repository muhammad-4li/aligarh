<script setup lang="ts">
import { computed } from 'vue'
import { bands } from '../lib'
import type { ClassReport } from '../types'

/** How many students are in each band, as one bar and in words. */
const props = defineProps<{ counts: ClassReport['bands'] }>()
const total = computed(() => props.counts.reduce((sum, band) => sum + band.count, 0))
</script>

<template>
  <div>
    <div class="flex h-2 gap-0.5 overflow-hidden rounded-full" aria-hidden="true">
      <span v-for="band in counts.filter((item) => item.count)" :key="band.key" class="bg-current" :class="bands[band.key].text" :style="{ flex: band.count }" />
      <span v-if="!total" class="flex-1 bg-muted" />
    </div>
    <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 text-sm sm:grid-cols-4">
      <div v-for="band in counts" :key="band.key" class="flex items-baseline gap-2">
        <span class="size-2 shrink-0 self-center rounded-full bg-current" :class="bands[band.key].text" aria-hidden="true" />
        <dt>{{ band.label }}</dt>
        <dd class="font-semibold tabular-nums">{{ band.count }}</dd>
      </div>
    </dl>
  </div>
</template>
