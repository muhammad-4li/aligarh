<script setup lang="ts">
import Avatar from '@/components/ui/Avatar.vue'
import { cn } from '@/lib/cn'

defineProps<{ name: string; photoUrl: string | null; class?: string }>()
</script>

<template>
  <Avatar :name="name" :src="photoUrl" :class="cn('size-9', $props.class)" />
</template>
