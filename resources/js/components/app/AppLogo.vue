<script setup lang="ts">
import { computed, ref } from 'vue'

/** The school's own logo when it has one; otherwise the Aligarh crest (public/img/aligarh-crest.png). */

const props = defineProps<{ src?: string | null; name?: string | null; compact?: boolean }>()
const failed = ref(false)
const showImage = computed(() => Boolean(props.src) && !failed.value)
</script>

<template>
  <div class="flex min-w-0 items-center gap-3">
    <span class="grid size-9 shrink-0 place-items-center overflow-hidden rounded-lg bg-white ring-1 ring-gold-500/60">
      <img v-if="showImage" :src="src!" alt="" class="size-full object-contain p-0.5" @error="failed = true" />
      <img v-else src="/img/aligarh-crest.png" alt="" class="size-full object-contain p-0.5" data-testid="aligarh-crest" />
    </span>
    <span v-if="!compact" class="min-w-0">
      <span class="block truncate text-sm font-semibold text-white">{{ name || 'Aligarh' }}</span>
      <span class="block truncate text-xs text-sidebar-muted">School management</span>
    </span>
  </div>
</template>
