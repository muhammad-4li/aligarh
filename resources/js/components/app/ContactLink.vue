<script setup lang="ts">
import { Mail, Phone, TriangleAlert } from '@lucide/vue'
import { computed } from 'vue'
import { formatPhone } from '@/lib/contact'
import { reach } from '@/lib/reach'

/**
 * A saved phone or email in the text of a page: a link when it can work, yellow with the reason when it
 * cannot, and nothing (or `empty`) when none is saved.
 */
const props = defineProps<{ kind: 'phone' | 'email'; value?: string | null; icon?: boolean; empty?: string }>()
const to = computed(() => reach(props.kind, props.value))
const text = computed(() => (props.kind === 'phone' ? formatPhone(props.value) : props.value))
</script>

<template>
  <a v-if="to.state === 'ready'" :href="to.href" :class="['hover:underline', icon && 'inline-flex items-center gap-1.5', kind === 'phone' && 'tabular-nums']">
    <component :is="kind === 'phone' ? Phone : Mail" v-if="icon" class="size-3.5" aria-hidden="true" />{{ text }}
  </a>
  <span v-else-if="to.state === 'wrong'" :title="to.reason" class="inline-flex items-center gap-1.5 text-warning">
    <TriangleAlert class="size-3.5 shrink-0" aria-hidden="true" />{{ text }}<span class="sr-only"> ({{ to.reason }})</span>
  </span>
  <span v-else-if="empty">{{ empty }}</span>
</template>
