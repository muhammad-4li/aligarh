<script setup lang="ts">
import { cn } from '@/lib/cn'
import BrandMark from './BrandMark.vue'

/** The Aligarh lockup: the mark and the lowercase wordmark, whose i is dotted with a gold diamond (docs/brand/BRAND.md). */
const props = withDefaults(defineProps<{ onDark?: boolean; size?: 'sm' | 'md' | 'lg' }>(), { onDark: false, size: 'md' })

const sizes = { sm: { mark: 'size-7', word: 'text-xl' }, md: { mark: 'size-10', word: 'text-[1.75rem]' }, lg: { mark: 'size-14', word: 'text-4xl' } } as const
</script>

<template>
  <span role="img" aria-label="Aligarh" class="inline-flex items-center gap-2.5">
    <BrandMark :variant="props.onDark ? 'on-dark' : 'colour'" :class="sizes[props.size].mark" />
    <span aria-hidden="true" :class="cn('leading-none font-extrabold tracking-tight', sizes[props.size].word, props.onDark ? 'text-white' : 'text-brand')"
      >al<span class="relative inline-block">ı<span class="absolute top-[0.02em] left-1/2 size-[0.17em] -translate-x-1/2 rotate-45 rounded-[0.02em] bg-gold-500" /></span
      >garh</span
    >
  </span>
</template>
