<script setup lang="ts">
import { AvatarFallback, AvatarImage, AvatarRoot } from 'reka-ui'
import { computed, type HTMLAttributes } from 'vue'
import { cn } from '@/lib/cn'
import { avatarTone, initialsOf } from '@/lib/initials'

/** A photo, or the name's initials on a soft colour (the same name always gets the same colour). */
const props = defineProps<{ name: string; src?: string | null; class?: HTMLAttributes['class'] }>()

const initials = computed(() => initialsOf(props.name))
const tone = computed(() => avatarTone(props.name))
</script>

<template>
  <AvatarRoot :class="cn('relative inline-flex size-9 shrink-0 overflow-hidden rounded-full select-none', tone, props.class)" :title="name || undefined">
    <AvatarImage v-if="src" :src="src" :alt="name" class="size-full object-cover" />
    <AvatarFallback class="grid size-full place-items-center text-xs font-semibold tracking-wide" :delay-ms="src ? 300 : 0" :aria-label="name || undefined">
      {{ initials }}
    </AvatarFallback>
  </AvatarRoot>
</template>
