<script setup lang="ts">
/**
 * The Aligarh mark ("The Learning Door"): a pointed arch doorway, an open book and a spark of light.
 * Brand guide: docs/brand/BRAND.md. Colours are the brand tokens, not the theme, so the mark looks the same in light and dark mode.
 */
withDefaults(defineProps<{ variant?: 'colour' | 'on-dark' | 'mono'; spark?: boolean; title?: string }>(), {
  variant: 'colour',
  spark: true,
  title: undefined,
})

const palettes = {
  colour: { arch: '#0B2A4A', door: '#E3A83B', book: '#F7F4EC' },
  'on-dark': { arch: '#FFFFFF', door: '#E3A83B', book: '#071B31' },
  mono: { arch: 'currentColor', door: 'transparent', book: 'currentColor' },
} as const
</script>

<template>
  <svg viewBox="0 0 100 100" :role="title ? 'img' : undefined" :aria-label="title" :aria-hidden="title ? undefined : 'true'" data-testid="brand-mark">
    <path d="M50 4 C56 14 70 20 78 30 C84 37 86 44 86 52 V96 H14 V52 C14 44 16 37 22 30 C30 20 44 14 50 4 Z" :fill="palettes[variant].arch" />
    <path d="M50 22 C54 29 62 33 67 39 C70 43 71 47 71 53 V96 H29 V53 C29 47 30 43 33 39 C38 33 46 29 50 22 Z" :fill="palettes[variant].door" />
    <path d="M29 78 C36 75 44 76 50 83 V96 H29 Z" :fill="palettes[variant].book" />
    <path d="M71 78 C64 75 56 76 50 83 V96 H71 Z" :fill="palettes[variant].book" />
    <path d="M50 83 V96" :stroke="palettes[variant].arch" stroke-width="2.2" />
    <path v-if="spark" d="M50 43 L52.4 49.6 L59 52 L52.4 54.4 L50 61 L47.6 54.4 L41 52 L47.6 49.6 Z" :fill="palettes[variant].book" />
  </svg>
</template>
