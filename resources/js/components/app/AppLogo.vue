<script setup lang="ts">
import { GraduationCap } from '@lucide/vue'
import { computed, ref } from 'vue'

const props = defineProps<{ src?: string | null; name?: string | null; compact?: boolean }>()
const failed = ref(false)
const showImage = computed(() => Boolean(props.src) && !failed.value)
</script>

<template>
  <div class="flex min-w-0 items-center gap-3">
    <span class="grid size-9 shrink-0 place-items-center overflow-hidden rounded-lg bg-white/10 ring-1 ring-gold-500/60">
      <img v-if="showImage" :src="src!" alt="" class="size-full object-contain p-0.5" @error="failed = true" />
      <GraduationCap v-else class="size-5 text-gold-400" aria-hidden="true" />
    </span>
    <span v-if="!compact" class="min-w-0">
      <span class="block truncate text-sm font-semibold text-white">{{ name || 'Aligarh' }}</span>
      <span class="block truncate text-xs text-sidebar-muted">School management</span>
    </span>
  </div>
</template>
