<script setup lang="ts">
import { computed } from 'vue'
import { formatPhone } from '@/lib/contact'
import { useAuthStore } from '@/stores/auth'
import BrandMark from './BrandMark.vue'

/**
 * The top of every printed page made in the browser: the school's logo, name and address on the
 * left, and what the page is (title, subtitle such as the class or session) on the right.
 * Only on paper unless `screen` is set (for a print preview).
 */
const props = defineProps<{ title: string; subtitle?: string; meta?: string[]; screen?: boolean }>()
const auth = useAuthStore()
const school = computed(() => auth.school)
const contact = computed(() => [formatPhone(school.value?.phone), school.value?.email].filter(Boolean).join(' · '))
const lines = computed(() => (props.meta ?? []).filter(Boolean))
</script>

<template>
  <header :class="[screen ? 'flex' : 'hidden print:flex', 'mb-4 items-start justify-between gap-6 border-b-2 border-[#0B2A4A] pb-3 text-black']">
    <div class="flex min-w-0 items-center gap-3">
      <img v-if="school?.logo_url" :src="school.logo_url" alt="" class="size-14 shrink-0 object-contain" />
      <BrandMark v-else class="size-12 shrink-0" />
      <div class="min-w-0">
        <p class="text-lg leading-tight font-bold text-[#0B2A4A]">{{ school?.name ?? 'School' }}</p>
        <p v-if="school?.address" class="text-xs leading-snug text-neutral-700">{{ school.address }}</p>
        <p v-if="contact" class="text-xs text-neutral-700 tabular-nums">{{ contact }}</p>
      </div>
    </div>
    <div class="shrink-0 text-right">
      <p class="text-base leading-tight font-bold tracking-wide text-[#0B2A4A] uppercase">{{ title }}</p>
      <p v-if="subtitle" class="text-sm font-semibold">{{ subtitle }}</p>
      <p v-for="line in lines" :key="line" class="text-xs text-neutral-700">{{ line }}</p>
    </div>
  </header>
</template>
